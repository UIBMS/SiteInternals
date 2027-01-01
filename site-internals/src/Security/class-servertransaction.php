<?php
/**
 * Coordinate verified server changes and security option persistence.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Security;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use UIBMS\WPInternals\Support\RequestInput;

require_once __DIR__ . '/interface-serverintegration.php';
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';

/** Run only inside the existing site settings lock after authorization and validation. */
final class ServerTransaction {

	/**
	 * Prevent an option hook from starting a second change over a pending one.
	 *
	 * @var bool
	 */
	private static $running = false;

	/**
	 * The existing writer determines its own availability. Hosts without a
	 * supported writer stay observation-only, regardless of probe results.
	 *
	 * @param array $state Existing site ownership.
	 * @return ServerIntegration
	 */
	public static function integration( array $state = array() ): ServerIntegration {
		require_once dirname( __DIR__ ) . '/Support/class-serverdetection.php';
		if ( isset( $state['provider'] ) || '' !== \UIBMS\WPInternals\Support\ServerDetection::routed() ) {
			require_once __DIR__ . '/class-routedintegration.php';
			return new RoutedIntegration();
		}
		require_once __DIR__ . '/class-htaccessintegration.php';
		return new HtaccessIntegration();
	}

	/** Catch up missed work on an authorized visit to Security, never on a public request. */
	public static function catch_up(): void {
		if ( ! is_admin() || wp_doing_ajax() || ! Policy::allowed() || Policy::bypass()
			|| 'GET' !== RequestInput::server( 'REQUEST_METHOD', '' )
			|| 'wp-internals' !== RequestInput::get( 'page', '' ) || 'security' !== RequestInput::get( 'wpi_view', '' ) ) {
			return;
		}
		$state = Policy::confirmed();
		if ( ! Policy::valid( $state ) ) {
			return;
		}
		$ini = $state['upload_ini'] ?? array();
		if ( isset( $ini['due'] ) && time() >= $ini['due'] ) {
			require_once __DIR__ . '/class-uploadini.php';
			$event = wp_next_scheduled( UploadIni::HOOK, array( $ini['token'] ) );
			if ( ! $event || $event <= time() ) {
				UploadIni::confirm( $ini['token'] );
				$current = Policy::confirmed();
				if ( ! isset( $current['upload_ini']['due'] ) || $current['upload_ini']['token'] !== $ini['token'] ) {
					UploadIni::cancel( $ini );
				}
			}
		}
		if ( isset( $state['sensitive_modes'] ) ) {
			require_once __DIR__ . '/class-sensitivepermissions.php';
			SensitivePermissions::catch_up();
		}
	}

	/**
	 * Retain existing feedback for known failures. Do not expose paths,
	 * exception messages, response bodies or arbitrary provider strings.
	 *
	 * @param string $result Provider response.
	 * @return string
	 */
	private static function failure( string $result ): string {
		$known = array(
			'restricted',
			'drift',
			'asset_layout',
			'probe_preflight',
			'rule_write',
			'control_unverified',
			'alias_network',
			'alias_not_found',
			'alias_denied',
			'alias_unverified',
			'asset_discovery',
			'asset_original_unverified',
			'alias_preflight_network',
			'alias_preflight_claimed',
			'upload_network',
			'upload_probe',
			'upload_served',
			'nginx_upload_served',
			'nginx_backup_served',
			'upload_check_error',
			'recovery',
		);
		return in_array( $result, $known, true ) || preg_match( '/\Aupload_http_[1-5][0-9]{2}\z/', $result ) ? $result : 'verification_failed';
	}

	/**
	 * One transaction for host rules, shared aliases and individual plugin paths.
	 * Staging and activation remain separate so a failed activation keeps its draft.
	 *
	 * @param ServerIntegration $integration Reversible server operation.
	 * @param array             $old         Committed policy.
	 * @param array             $next        Validated candidate.
	 * @param string            $id          Control or plugin identifier.
	 * @param bool              $enable      Verify a newly enabled public route.
	 * @param callable          $persist     Write and confirm one policy, returning true on success.
	 * @return string
	 */
	public static function run( ServerIntegration $integration, array $old, array $next, string $id, bool $enable, callable $persist ): string {
		if ( self::$running ) {
			return 'busy';
		}
		require_once __DIR__ . '/class-uploadini.php';
		self::$running = true;
		// Register ahead of the provider's shutdown rollback. If an option hook
		// exits after the DB write, keep only a fully verified, persisted candidate.
		$interrupted = null;
		register_shutdown_function(
			static function () use ( &$interrupted ) {
				if ( null === $interrupted ) {
					return;
				}
				list( $provider, $candidate ) = $interrupted;
				try {
					if ( Policy::fresh( Policy::OPTION ) === $candidate && UploadIni::verified() && $provider->verify( $candidate ) ) {
						$provider->commit();
						UploadIni::commit();
						wp_cache_delete( Policy::OPTION, 'options' );
						wp_cache_delete( 'alloptions', 'options' );
					}
				} catch ( \Throwable $error ) {
					// Leave the existing guarded rollback callbacks armed.
					unset( $error );
				}
			}
		);
		$exception = 'restricted';
		try {
			$ownership = $integration->ownership( $old );
			if ( ServerIntegration::AMBIGUOUS === $ownership ) {
				return 'drift';
			}
			// Explicit saves may recreate a missing block or refresh a uniquely
			// owned section. No other ownership state grants write permission.
			if ( ! in_array( $ownership, array( ServerIntegration::ABSENT, ServerIntegration::MATCHED, ServerIntegration::CHANGED ), true ) ) {
				return 'restricted';
			}
			$exception = 'recovery';
			$attempted = false;
			$failure   = 'verification_failed';
			try {
				$result = $integration->apply( $old, $next, $id, $enable );
				if ( 'saved' !== $result ) {
					$failure = self::failure( $result );
				} elseif ( $integration instanceof RoutedIntegration && ! $integration->prepare( $old, $next ) ) {
					$failure = 'sensitive_permissions';
				} elseif ( ! UploadIni::prepare( $old, $next ) || ! $integration->verify( $next ) ) {
					$failure = 'rule_write';
				} else {
					// Even a throwing hook can run after the option has changed.
					$interrupted = array( $integration, $next );
					$attempted   = true;
					$failure     = 'unconfirmed';
					if ( true === $persist( $next ) ) {
						$failure = 'rule_write';
						if ( UploadIni::verified() && $integration->verify( $next ) ) {
							$failure = 'recovery';
							$integration->commit();
							UploadIni::commit();
							return 'saved';
						}
					}
				}
			} catch ( \Throwable $error ) {
				// Restore both resources below. Keep the failing phase's safe code.
				unset( $error );
			}
			$interrupted = null;
			$restored    = false;
			try {
				$restored = $integration->rollback();
			} catch ( \Throwable $error ) {
				// Still attempt option restoration even if server recovery failed.
				unset( $error );
			}
			$restored = UploadIni::rollback() && $restored;
			if ( $attempted && true !== $persist( $old ) ) {
				return 'recovery';
			}
			return $restored ? $failure : 'recovery';
		} catch ( \Throwable $error ) {
			return $exception;
		} finally {
			$interrupted   = null;
			self::$running = false;
		}
	}
}
