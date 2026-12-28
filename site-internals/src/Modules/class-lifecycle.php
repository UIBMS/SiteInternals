<?php
/**
 * Site-local activation, deactivation and recovery.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Modules;

use UIBMS\WPInternals\Automation\Scheduler;
use UIBMS\WPInternals\Diagnostics\CoreCronProbe;
use UIBMS\WPInternals\Monitoring\PhpStats;
use UIBMS\WPInternals\Optimization\PolicySettings;
use UIBMS\WPInternals\Security\Policy;
use UIBMS\WPInternals\Security\ServerRules;
use UIBMS\WPInternals\Support\RequestInput;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-state.php';
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';

/** Internal API. The module manager will supply explicit confirmation and a request nonce. */
final class Lifecycle {

	/**
	 * Authorize one explicitly confirmed operation. Bind the nonce to the exact
	 * action, module and revision when rendering a form.
	 *
	 * @param string $operation activate, deactivate or recover.
	 * @param string $id        Module ID, or empty for recovery.
	 * @param int    $revision  Revision presented to the administrator (zero before first change).
	 * @param string $nonce     WordPress nonce.
	 * @return string Transition result.
	 */
	public static function submit( string $operation, string $id, int $revision, string $nonce ): string {
		$recover = 'recover' === $operation;
		$valid   = $recover
			? '' === $id
			: in_array( $operation, array( 'activate', 'deactivate' ), true ) && 'shell' !== $id && isset( Registry::DEPENDENCIES[ $id ] );
		if ( ! $valid || ! State::permitted() || $revision < 0 ||
			'POST' !== RequestInput::server( 'REQUEST_METHOD' ) ||
			! wp_verify_nonce( $nonce, self::nonce_action( $operation, $id, $revision ) ) ) {
			return 'restricted';
		}
		return self::locked(
			static function ( callable $owned ) use ( $operation, $id, $revision ): string {
				$record = State::record();
				if ( null === $record ) {
					return 'invalid_state';
				}
				if ( ( $record['revision'] ?? 0 ) !== $revision ) {
					return 'stale';
				}
				if ( 'recover' === $operation ) {
					return self::finish( $record, $owned );
				}
				if ( isset( $record['cleanup'] ) ) {
					return 'recovery_required';
				}
				return self::transition( $id, 'activate' === $operation, $record, $owned );
			}
		);
	}

	/**
	 * Nonce action for a specific confirmed choice.
	 *
	 * @param string $operation Operation.
	 * @param string $id        Module ID.
	 * @param int    $revision  Current state revision.
	 * @return string
	 */
	public static function nonce_action( string $operation, string $id, int $revision ): string {
		return 'wpi_module_' . $operation . ':' . $id . ':' . $revision;
	}

	/**
	 * Serialize an existing policy write with module transitions.
	 *
	 * @param string   $surface Registry surface.
	 * @param string   $key     Exact operation.
	 * @param callable $write   Previously authorized write.
	 * @return bool
	 */
	public static function write_if_available( string $surface, string $key, callable $write ): bool {
		return 'saved' === self::locked(
			static function ( callable $owned ) use ( $surface, $key, $write ): string {
				return $owned() && State::allows( $surface, $key ) && $write() ? 'saved' : 'restricted';
			}
		);
	}

	/**
	 * Serialize confirmed transitions for the current site.
	 *
	 * @param callable $work Transition callback.
	 * @return string Transition result.
	 */
	private static function locked( callable $work ): string {
		if ( ! State::permitted() ) {
			return 'restricted';
		}
		global $wpdb;
		if ( ! defined( 'DB_NAME' ) || ! defined( 'WP_CONTENT_DIR' ) || is_file( WP_CONTENT_DIR . '/db.php' ) ) {
			return 'unavailable';
		}
		$site     = get_current_blog_id();
		$name     = 'wpi-mod:' . substr( hash( 'sha256', DB_NAME . '|' . $wpdb->prefix ), 0, 56 );
		$previous = $wpdb->suppress_errors( true );
		$held     = false;
		try {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Site-scoped connection lock for explicit lifecycle operations.
			$held = '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s,0)', $name ) );
			if ( ! $held ) {
				return '' === $wpdb->last_error ? 'busy' : 'unavailable';
			}
			$owned = static function () use ( $wpdb, $name, $site ): bool {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Detect a reconnected database or switched site before writing lifecycle state.
				return get_current_blog_id() === $site && '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT IS_USED_LOCK(%s)=CONNECTION_ID()', $name ) );
			};
			State::refresh();
			return $work( $owned );
		} catch ( \Throwable $error ) {
			return 'unavailable';
		} finally {
			try {
				if ( $held ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Release the same connection lock.
					$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $name ) );
				}
			} catch ( \Throwable $error ) {
				// Connection teardown releases the lock if the database is unavailable.
				unset( $error );
			} finally {
				$wpdb->suppress_errors( $previous );
			}
		}
	}

	/**
	 * Validate one choice and record the cutoff before running cleanup.
	 *
	 * @param string   $id     Module ID.
	 * @param bool     $enable Whether to enable.
	 * @param array    $record Confirmed state.
	 * @param callable $owned  Current lock ownership check.
	 * @return string Transition result.
	 */
	private static function transition( string $id, bool $enable, array $record, callable $owned ): string {
		$current = $record['disabled'];
		$before  = Registry::snapshot( $current, is_multisite() );
		if ( 'unsupported' === $before[ $id ] ) {
			return 'unsupported';
		}
		if ( $enable ) {
			$next = array_values( array_diff( $current, array( $id ) ) );
			if ( 'available' !== Registry::snapshot( $next, is_multisite() )[ $id ] ) {
				return 'dependency';
			}
			return $owned() && State::persist( $next ) ? 'saved' : 'unavailable';
		}
		if ( in_array( $id, $current, true ) ) {
			return 'saved';
		}

		$after    = Registry::snapshot( array_merge( $current, array( $id ) ), is_multisite() );
		$affected = array_keys( array_diff_assoc( $before, $after ) );
		$cleanup  = array_values( array_unique( array_merge( array( $id ), $affected ) ) );
		$disabled = array_values( array_unique( array_merge( $current, $cleanup ) ) );

		$result = self::security_guard(
			$cleanup,
			static function () use ( $owned, $disabled, $cleanup ): string {
				return $owned() && State::persist( $disabled, $cleanup ) ? 'saved' : 'unavailable';
			}
		);
		return 'saved' === $result ? self::finish( State::record(), $owned ) : $result;
	}

	/**
	 * Keep the existing controls reachable until the administrator explicitly
	 * restores active security settings or server-side aliases.
	 *
	 * @param array    $cleanup Affected module IDs.
	 * @param callable $stage   Callback to persist the disabled state.
	 * @return string Transition result.
	 */
	private static function security_guard( array $cleanup, callable $stage ): string {
		if ( is_multisite() || ! array_intersect( array( 'security', 'plugins' ), $cleanup ) ) {
			return $stage();
		}
		require_once dirname( __DIR__ ) . '/Security/class-policy.php';
		return Policy::locked(
			'settings',
			static function () use ( $cleanup, $stage ): string {
				$raw = Policy::fresh( Policy::OPTION );
				if ( ! is_array( $raw ) ) {
					return 'security_review';
				}
				if ( in_array( 'security', $cleanup, true ) ) {
					require_once dirname( __DIR__ ) . '/Security/class-serverrules.php';
					if ( ! empty( $raw['rules'] ) || ! empty( $raw['managed'] ) || ! empty( $raw['alias_path_staged'] )
						|| ! empty( $raw['plugin_paths'] ) || ! ServerRules::module_can_stop() ) {
						return 'security_review';
					}
				} elseif ( ! empty( $raw['plugin_paths'] ) ) {
					return 'security_review';
				}
				return $stage();
			}
		) ?? 'busy';
	}

	/**
	 * Quiesce persistent work. Every operation can be repeated after interruption.
	 *
	 * @param array    $record Saved choice and cleanup receipt.
	 * @param callable $owned  Current lock ownership check.
	 * @return string Transition result.
	 */
	private static function finish( array $record, callable $owned ): string {
		$ids = $record['cleanup'] ?? array();
		if ( ! $ids ) {
			return 'saved';
		}
		try {
			if ( ! $owned() ) {
				return 'recovery_required';
			}
			if ( array_intersect( array( 'automation', 'core', 'database', 'php' ), $ids ) ) {
				require_once dirname( __DIR__ ) . '/Automation/class-scheduler.php';
				if ( ! Scheduler::suspend_modules( $ids ) ) {
					return 'recovery_required';
				}
			}
			if ( in_array( 'core', $ids, true ) ) {
				require_once dirname( __DIR__ ) . '/Diagnostics/class-corecronprobe.php';
				if ( ! CoreCronProbe::suspend() ) {
					return 'recovery_required';
				}
			}
			if ( array_intersect( array( 'monitoring', 'optimization' ), $ids ) ) {
				// Runtime bootstrap may have read the former autoloaded values.
				wp_cache_delete( 'alloptions', 'options' );
			}
			if ( ! is_multisite() && in_array( 'monitoring', $ids, true ) ) {
				require_once dirname( __DIR__ ) . '/Monitoring/class-phpstats.php';
				PhpStats::lifecycle();
				if ( false !== get_option( PhpStats::OPTION, false ) ) {
					return 'recovery_required';
				}
			}
			if ( in_array( 'optimization', $ids, true ) ) {
				require_once dirname( __DIR__ ) . '/Optimization/class-policysettings.php';
				if ( ! PolicySettings::pause_for_module( $record['revision'] ) ) {
					return 'recovery_required';
				}
			}
			return $owned() && State::persist( $record['disabled'] ) ? 'saved' : 'recovery_required';
		} catch ( \Throwable $error ) {
			return 'recovery_required';
		}
	}
}
