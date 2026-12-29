<?php
/**
 * Administrator-initiated observations of the site's public request handling.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Security;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-serverrules.php';

/** Observations never authorize a rule, asset mapping or settings write. */
final class ServerCapabilities {

	/**
	 * Keep at most one short-lived result per administrator and site.
	 *
	 * @param string $revision Submitted security revision.
	 * @return string Opaque result reference, or a failure code.
	 */
	public static function check( string $revision ): string {
		if ( ! Policy::allowed() || Policy::bypass() ) {
			return 'restricted';
		}
		$result = Policy::locked(
			'settings',
			static function () use ( $revision ) {
				require_once dirname( __DIR__ ) . '/Modules/class-state.php';
				\UIBMS\WPInternals\Modules\State::refresh();
				if ( ! \UIBMS\WPInternals\Modules\State::allows( 'action', 'wpi_security' ) ) {
					return 'restricted';
				}
				$raw = Policy::fresh( Policy::OPTION );
				if ( ! is_array( $raw ) || ! hash_equals( Policy::revision( Policy::normalize( $raw ) ), $revision ) ) {
					return 'stale';
				}
				if ( ! self::eligible() ) {
					return 'layout';
				}
				$report = array(
					'id'       => bin2hex( random_bytes( 12 ) ),
					'revision' => $revision,
					'context'  => Policy::context(),
					'results'  => self::observe(),
				);
				return set_transient( 'uibms_wpi_srv_' . get_current_user_id(), $report, 300 ) ? $report['id'] : 'expired';
			}
		);
		return is_string( $result ) ? $result : 'busy';
	}

	/**
	 * Return observations only to the requesting user on the same settings.
	 *
	 * @param string $id    Result reference.
	 * @param array  $state Current settings.
	 * @return array
	 */
	public static function report( string $id, array $state ): array {
		if ( ! preg_match( '/\A[a-f0-9]{24}\z/', $id ) || ! Policy::allowed() || Policy::bypass() ) {
			return array();
		}
		$data = get_transient( 'uibms_wpi_srv_' . get_current_user_id() );
		if ( ! is_array( $data ) || ( $data['id'] ?? null ) !== $id || Policy::revision( $state ) !== ( $data['revision'] ?? null ) ||
			Policy::context() !== ( $data['context'] ?? null ) || ! is_array( $data['results'] ?? null ) ) {
			return array();
		}
		return $data['results'];
	}

	/**
	 * Require a known, same-origin HTTPS root, independently of server family.
	 *
	 * @return bool
	 */
	private static function eligible(): bool {
		$document = \UIBMS\WPInternals\Support\RequestInput::server( 'DOCUMENT_ROOT', '' );
		$root     = realpath( ABSPATH );
		$home     = rtrim( (string) get_option( 'home' ), '/' );
		return Policy::root_layout() && Policy::https() && rtrim( home_url(), '/' ) === $home
			&& is_string( $document ) && '' !== $document && false !== $root && realpath( $document ) === $root
			&& ! is_link( rtrim( ABSPATH, '/' ) ) && ! wp_parse_url( $home, PHP_URL_USER )
			&& ! wp_parse_url( $home, PHP_URL_QUERY ) && ! wp_parse_url( $home, PHP_URL_FRAGMENT );
	}

	/**
	 * Only internally generated paths. No credentials, redirects or response storage.
	 *
	 * @param string $path Relative test path.
	 * @return array
	 */
	private static function request( string $path ): array {
		$response = wp_safe_remote_get(
			rtrim( (string) get_option( 'home' ), '/' ) . '/' . $path,
			array(
				'timeout'             => 2,
				'redirection'         => 0,
				'sslverify'           => true,
				'cookies'             => array(),
				'limit_response_size' => 16384,
				'headers'             => array( 'Cache-Control' => 'no-store, no-cache' ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return array( 0, '' );
		}
		return array( (int) wp_remote_retrieve_response_code( $response ), (string) wp_remote_retrieve_body( $response ) );
	}

	/**
	 * A missing synthetic path must reach the site's own WordPress REST index.
	 * A redirect, disabled REST API or custom response is inconclusive.
	 *
	 * @param string $path Random nonexistent path.
	 * @return string
	 */
	private static function routing( string $path ): string {
		list( $code, $body ) = self::request( $path . '?rest_route=/&_fields=home,url' );
		$json                = 200 === $code ? json_decode( $body, true, 4 ) : null;
		return is_array( $json ) && home_url() === ( $json['home'] ?? null ) && site_url() === ( $json['url'] ?? null ) ? 'reached' : 'unknown';
	}

	/**
	 * Use an exclusive file containing CSS only. Verify identity before removal.
	 *
	 * @param string $path     Random relative filename.
	 * @param string $body     Inert marker.
	 * @param bool   $listing  Request the containing directory after its control.
	 * @return string
	 */
	private static function sample( string $path, string $body, bool $listing = false ): string {
		$file = realpath( ABSPATH ) . '/' . $path;
		if ( realpath( dirname( $file ) ) !== dirname( $file ) || is_link( $file ) ) {
			return 'unknown';
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen, WordPress.PHP.NoSilencedErrors.Discouraged -- Exclusive creation prevents overwriting any existing file. Restricted hosts yield unknown.
		$handle = @fopen( $file, 'xb' );
		if ( ! $handle ) {
			return 'unknown';
		}
		$identity = fstat( $handle );
		$result   = 'unknown';
		try {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite, PluginCheck.CodeAnalysis.WriteFile.ABSPATHDetected -- Fixed random test path, exclusively created, inert CSS only.
			$ok = fwrite( $handle, $body ) === strlen( $body ) && fflush( $handle );
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close exclusive descriptor before anonymous read.
			fclose( $handle );
			if ( $ok ) {
				list( $code, $content ) = self::request( $path );
				if ( $listing && 200 === $code && $body === $content ) {
					list( $code, $content ) = self::request( dirname( $path ) . '/' );
					if ( 200 === $code && false !== strpos( $content, basename( $path ) ) ) {
						$result = 'listed';
					} elseif ( in_array( $code, array( 403, 404 ), true ) && false === strpos( $content, basename( $path ) ) ) {
						$result = 'blocked';
					}
				} elseif ( ! $listing ) {
					if ( 200 === $code && $body === $content ) {
						$result = 'served';
					} elseif ( in_array( $code, array( 403, 404 ), true ) && false === strpos( $content, $body ) ) {
						$result = 'blocked';
					}
				}
			}
		} finally {
			if ( is_resource( $handle ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Release on exception.
				fclose( $handle );
			}
			clearstatcache( true, $file );
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A host may quarantine a temporary file. Do not expose server paths.
			$now = @lstat( $file );
			if ( ! $now || ! $identity || $now['dev'] !== $identity['dev'] || $now['ino'] !== $identity['ino'] || realpath( $file ) !== $file || is_link( $file ) ) {
				$result = 'unknown';
			} else {
				if ( strlen( $body ) !== $now['size'] ) {
					$result = 'unknown';
				}
				// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink, WordPress.PHP.NoSilencedErrors.Discouraged -- Remove only the owned temporary file without path-changing filters.
				if ( ! @unlink( $file ) ) {
					$result = 'cleanup';
				}
			}
		}
		return $result;
	}

	/**
	 * At most eight same-origin GETs. No dependency on .htaccess or a server name.
	 *
	 * @return array Fixed status codes only.
	 */
	private static function observe(): array {
		$token = bin2hex( random_bytes( 12 ) );
		$name  = 'wpi-probe-' . $token;
		$body  = '.wpi-probe-' . $token . '{color:inherit}';
		$out   = array(
			'permalink' => self::routing( $name . '-route/' ),
			'asset'     => self::routing( $name . '-route.css' ),
			'root'      => self::sample( $name . '.css', $body ),
		);
		if ( 'served' === $out['root'] ) {
			$out['sensitive_files'] = self::sample( 'wp-config.wpi-' . $token . '.bak', $body );
			$dir                    = realpath( ABSPATH ) . '/' . $name;
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir, WordPress.PHP.NoSilencedErrors.Discouraged -- Exclusive, random, disposable directory. Never use a pre-existing directory.
			if ( @mkdir( $dir, 0755 ) ) {
				try {
					$out['directory_listing'] = self::sample( $name . '/marker-' . $token . '.css', $body, true );
				} finally {
					// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir, WordPress.PHP.NoSilencedErrors.Discouraged -- Only remove this exact empty test directory.
					if ( ! @rmdir( $dir ) ) {
						$out['directory_listing'] = 'cleanup';
					}
				}
			}
		}
		if ( ServerRules::standard( 'upload_execution', array() ) ) {
			$base           = 'wp-content/uploads/' . $name;
			$out['uploads'] = self::sample( $base . '.css', $body );
			if ( 'served' === $out['uploads'] ) {
				$out['upload_execution'] = self::sample( $base . '.php', $body );
			}
		}
		return $out;
	}
}
