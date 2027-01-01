<?php
/**
 * WordPress-routed guards and Nginx internal static delivery.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Security;

use UIBMS\WPInternals\Support\RequestInput;
use UIBMS\WPInternals\Support\ServerDetection;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/interface-serverintegration.php';
require_once __DIR__ . '/class-serverrules.php';
require_once dirname( __DIR__ ) . '/Support/class-serverdetection.php';

/** No global server edits. The verified site policy owns the complete mapping. */
final class RoutedIntegration implements ServerIntegration {
	/**
	 * Verified owner ID.
	 *
	 * @var int|null
	 */
	private $owner;
	/**
	 * Staged permission changes.
	 *
	 * @var SensitivePermissions|null
	 */
	private $permissions;

	/** Require an explicit server identity and the canonical single-site layout. */
	public static function supported(): bool {
		$document = RequestInput::server( 'DOCUMENT_ROOT', '' );
		$root     = realpath( ABSPATH );
		return '' !== ServerDetection::routed() && Policy::root_layout() && Policy::https()
			&& get_option( 'permalink_structure' ) && is_string( $document ) && '' !== $document
			&& false !== $root && realpath( $document ) === $root && ! is_link( rtrim( ABSPATH, '/' ) );
	}

	/**
	 * Never adopt another provider's settings.
	 *
	 * @param array $state Security policy.
	 * @return string
	 */
	public function ownership( array $state ): string {
		if ( ! Policy::has_server_block( $state ) ) {
			return self::ABSENT;
		}
		if ( ! isset( $state['provider'] ) ) {
			return self::UNAVAILABLE;
		}
		return self::supported() && ServerDetection::current() === $state['provider'] ? self::MATCHED : self::CHANGED;
	}

	/**
	 * Test a draft before committing it to public traffic.
	 *
	 * @param array  $old    Previous state.
	 * @param array  $next   Proposed state.
	 * @param string $id     Control identifier.
	 * @param bool   $enable Whether activating.
	 * @return string
	 */
	public function apply( array $old, array $next, string $id, bool $enable ): string {
		if ( ! in_array( $id, Policy::HOST, true ) && '' !== $id && 'nginx' !== ServerDetection::current() && Policy::has_server_block( $next ) ) {
			return 'restricted';
		}
		if ( Policy::has_server_block( $next ) && self::MATCHED !== $this->ownership( $next ) ) {
			return 'restricted';
		}
		return $enable ? ServerRules::verify_routed( $id, $next, $this->owner ) : 'saved';
	}

	/**
	 * The transaction confirms the exact stored option on write.
	 *
	 * @param array $state Proposed policy.
	 * @return bool
	 */
	public function verify( array $state ): bool {
		if ( null !== $this->owner && ( ! isset( $state['sensitive_modes'] ) || ! SensitivePermissions::intact( $state['sensitive_modes'] ) ) ) {
			return false;
		}
		return ! Policy::has_server_block( $state ) || ( self::supported() && self::MATCHED === $this->ownership( $state ) );
	}

	/**
	 * Stage only verified local changes under the existing settings lock.
	 *
	 * @param array $old  Previously committed policy.
	 * @param array $next Proposed policy with staged ownership data.
	 */
	public function prepare( array $old, array &$next ): bool {
		if ( null !== $this->owner ) {
			require_once __DIR__ . '/class-sensitivepermissions.php';
			$this->permissions = new SensitivePermissions();
			return $this->permissions->protect( $this->owner, $next ) && $this->permissions->schedule();
		}
		if ( isset( $old['sensitive_modes'] ) && ! isset( $next['rules']['sensitive_files'] ) ) {
			require_once __DIR__ . '/class-sensitivepermissions.php';
			$this->permissions = new SensitivePermissions();
			unset( $next['sensitive_modes'] );
			return $this->permissions->restore( $old['sensitive_modes'] );
		}
		return true;
	}

	/**
	 * Finalize the staged changes after the settings write succeeds.
	 */
	public function commit(): void {
		if ( $this->permissions ) {
			$this->permissions->commit();
		}
	}

	/**
	 * Revert staged changes that still match the recorded identity.
	 */
	public function rollback(): bool {
		return ! $this->permissions || $this->permissions->rollback();
	}

	/**
	 * Authorize just the exact synthetic request for the current minute.
	 *
	 * @param string $relative Inert sample path and existing query.
	 * @param string $id       Candidate identifier.
	 * @return string
	 */
	public static function preview( string $relative, string $id ): string {
		$path  = '/' . explode( '?', $relative )[0];
		$proof = wp_hash( 'wpi-preview|' . (int) floor( time() / 60 ) . '|' . $id . '|' . $path );
		return $relative . ( false === strpos( $relative, '?' ) ? '?' : '&' ) . 'wpi_preview=' . rawurlencode( $id ) . '&wpi_proof=' . $proof;
	}

	/**
	 * Only enable an already prepared mapping, for one signed request.
	 *
	 * @param array  $state Current site policy.
	 * @param string $path Exact request path.
	 * @return array
	 */
	private static function candidate( array $state, string $path ): array {
		$id    = RequestInput::get( 'wpi_preview', '' );
		$proof = RequestInput::get( 'wpi_proof', '' );
		if ( ! is_string( $id ) || ! is_string( $proof ) || '' === $id || strlen( $id ) > 90 ) {
			return $state;
		}
		$now = (int) floor( time() / 60 );
		foreach ( array( $now, $now - 1 ) as $minute ) {
			if ( ! hash_equals( wp_hash( 'wpi-preview|' . $minute . '|' . $id . '|' . $path ), $proof ) ) {
				continue;
			}
			if ( in_array( $id, Policy::HOST, true ) || in_array( $id, $state['alias_path_staged'], true ) ) {
				$state['managed'][]    = $id;
				$state['rules'][ $id ] = '1';
			} elseif ( 0 === strpos( $id, 'plugin:' ) ) {
				$folder = substr( $id, 7 );
				if ( isset( $state['plugin_path_drafts'][ $folder ] ) ) {
					$state['plugin_paths'][ $folder ] = $state['plugin_path_drafts'][ $folder ];
				}
			}
			$state['context'] = Policy::context();
			break;
		}
		return $state;
	}

	/**
	 * Resolve only existing, canonical static assets. No PHP file reads or proxy.
	 *
	 * @param string $path  Absolute URI path.
	 * @param array  $state Validated policy.
	 * @return string
	 */
	public static function target( string $path, array $state ): string {
		if ( '' === Policy::source( 'content' ) ) {
			return '';
		}
		$parts = explode( '/', ltrim( $path, '/' ), 2 );
		if ( count( $parts ) !== 2 || ! Policy::slug( $parts[0] ) ) {
			return '';
		}
		list( $slug, $tail ) = $parts;
		$source              = '';
		foreach ( $state['plugin_paths'] as $folder => $entry ) {
			if ( $slug === $entry['path'] ) {
				$source = Policy::source( 'plugins' ) . '/' . $folder;
				break;
			}
		}
		if ( '' === $source ) {
			$id = array_search( $slug, $state['paths'], true );
			if ( ! isset( Policy::ALIASES[ $id ], $state['rules'][ $id ] ) || ! in_array( $id, $state['managed'], true ) ) {
				return '';
			}
			if ( 'content' === $id && preg_match( '~^(plugins|themes|uploads)/~i', $tail ) ) {
				return '';
			}
			$source = Policy::source( $id );
		}
		if ( ! preg_match( '~\A(?:[a-z0-9_-]+(?:\.[a-z0-9_-]+)*/)*[a-z0-9_-]+(?:\.[a-z0-9_-]+)*\.(?:css|js|mjs|png|jpe?g|gif|webp|avif|ico|woff2?|ttf|otf|svg|pdf|mp4|webm|mp3|ogg|wav)\z~i', $tail )
			|| preg_match( '~\.(?:php[0-9]*|phtml|phar|cgi|pl|asp[x]?)(?:[./]|$)~i', $tail ) ) {
			return '';
		}
		$uri  = '/' . $source . '/' . $tail;
		$root = realpath( ABSPATH );
		$file = $root . $uri;
		return false !== $root && ! file_exists( $root . '/' . $slug ) && ! is_link( $root . '/' . $slug )
			&& realpath( $file ) === $file && is_file( $file ) && is_readable( $file ) ? $uri : '';
	}

	/** Run only on an explicit trial or while a verified routed policy is active. */
	public static function dispatch(): void {
		$path = RequestInput::request_path();
		if ( null === $path || '//' === substr( $path, 0, 2 ) || headers_sent() || ! self::supported() || Policy::bypass() ) {
			return;
		}
		$state = Policy::read();
		if ( Policy::has_server_block( $state ) && ServerDetection::current() !== ( $state['provider'] ?? '' ) ) {
			return;
		}
		$state = self::candidate( $state, $path );
		if ( ! Policy::valid( $state ) ) {
			return;
		}
		$enabled = array_intersect( $state['managed'], array_keys( $state['rules'] ) );
		$decoded = rawurldecode( $path );
		$deny    = in_array( 'upload_execution', $enabled, true ) && preg_match( '~^/' . preg_quote( Policy::source( 'uploads' ), '~' ) . '/.*\.(?:php[0-9]*|phtml|phar|cgi|pl|asp[x]?)(?:[./]|$)~i', $decoded );
		$deny    = $deny || ( in_array( 'sensitive_files', $enabled, true ) && preg_match( '~/(?:\.git|\.svn|\.hg|\.env(?:\.[a-z0-9_-]+)*|\.htpasswd|wp-config\.php(?:\.[a-z0-9_-]+)*|wp-config(?:\.[a-z0-9_-]+)*\.(?:bak|old|save|sql|zip|tar|gz)|debug\.log(?:\.[a-z0-9_-]+)*)(?:/|$)~i', $decoded ) );
		if ( ! $deny && in_array( 'directory_listing', $enabled, true ) && preg_match( '~\A/(?:[a-z0-9_-]+/)+\z~i', $path ) ) {
			$dir  = realpath( ABSPATH ) . str_replace( '/', DIRECTORY_SEPARATOR, rtrim( $path, '/' ) );
			$deny = realpath( $dir ) === $dir && is_dir( $dir ) && ! is_file( $dir . '/index.php' ) && ! is_file( $dir . '/index.html' ) && ! is_file( $dir . '/index.htm' );
		}
		if ( $deny ) {
			status_header( 403 );
			nocache_headers();
			exit;
		}
		if ( 'nginx' !== ServerDetection::current() || ! in_array( RequestInput::server( 'REQUEST_METHOD', '' ), array( 'GET', 'HEAD' ), true ) || is_admin() ) {
			return;
		}
		$target = self::target( $path, $state );
		if ( '' !== $target ) {
			// Nginx retains the FastCGI Content-Type across an internal redirect.
			$types = array(
				'css'      => 'text/css',
				'js|mjs'   => 'application/javascript',
				'png'      => 'image/png',
				'jpg|jpeg' => 'image/jpeg',
				'gif'      => 'image/gif',
				'webp'     => 'image/webp',
				'avif'     => 'image/avif',
				'ico'      => 'image/x-icon',
				'svg'      => 'image/svg+xml',
				'woff'     => 'font/woff',
				'woff2'    => 'font/woff2',
				'ttf'      => 'font/ttf',
				'otf'      => 'font/otf',
				'pdf'      => 'application/pdf',
				'mp4'      => 'video/mp4',
				'webm'     => 'video/webm',
				'mp3'      => 'audio/mpeg',
				'ogg'      => 'audio/ogg',
				'wav'      => 'audio/wav',
			);
			$type  = wp_check_filetype( $target, $types );
			if ( ! $type['type'] || ! in_array( $type['type'], $types, true ) ) {
				return;
			}
			header( 'Content-Type: ' . $type['type'] );
			header( 'X-Content-Type-Options: nosniff' );
			header( 'X-Accel-Redirect: ' . $target );
			exit;
		}
	}
}
