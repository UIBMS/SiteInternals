<?php
/**
 * Core cron probe definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

use UIBMS\WPInternals\Modules\State as ModuleState;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }
require_once dirname( __DIR__ ) . '/Modules/class-state.php';
require_once __DIR__ . '/class-corereportstore.php';

/**
 * Explicit isolated one-shot event. One site-local record, independent lock.
 * No global Cron execution, HTTP, recurring observer or arbitrary hook/args.
 */
final class CoreCronProbe {

	const HOOK   = 'uibms_wpi_cron_probe';
	const DELAY  = 15;
	const WINDOW = 600;
	/**
	 * Allowed.
	 *
	 * @return bool
	 */
	public static function allowed(): bool {
		return current_user_can( 'manage_options' ) && ( ! is_multisite() || is_super_admin() ); }
	/**
	 * Context.
	 *
	 * @return bool
	 */
	private static function context(): bool {
		return ( defined( 'DOING_CRON' ) && DOING_CRON ) || ( defined( 'WP_CLI' ) && WP_CLI ); }
	/**
	 * Valid token.
	 *
	 * @param mixed $id Id.
	 * @return bool
	 */
	private static function valid_token( $id ): bool {
		return is_string( $id ) && preg_match( '/\A[a-f0-9]{32}\z/D', $id ) === 1; }
	/**
	 * Valid.
	 *
	 * @param array|null $r R.
	 * @return bool
	 */
	public static function valid( ?array $r ): bool {
		if ( null === $r || ( $r['format'] ?? null ) !== 1 || ! self::valid_token( $r['id'] ?? null ) || ! in_array( $r['state'] ?? '', array( 'pending', 'observed', 'cancelled', 'schedule_failed' ), true ) ) {
			return false;
		}
		foreach ( array( 'requested_at', 'scheduled_at', 'deadline' ) as $k ) {
			if ( ! isset( $r[ $k ] ) || ! is_int( $r[ $k ] ) || $r[ $k ] <= 0 ) {
				return false;
			}
		}
		if ( $r['scheduled_at'] !== $r['requested_at'] + self::DELAY || $r['deadline'] !== $r['scheduled_at'] + self::WINDOW ) {
			return false;
		}
		if ( 'observed' === $r['state'] ) {
			return isset( $r['executed_at'] ) && is_int( $r['executed_at'] ) && $r['executed_at'] >= $r['scheduled_at'];
		}
		return ! isset( $r['executed_at'] );
	}
	/**
	 * Status.
	 *
	 * @param array|null $r R.
	 * @param int        $now Now.
	 * @return string
	 */
	public static function status( ?array $r, int $now ): string {
		if ( ! self::valid( $r ) ) {
			return 'not_verified';
		}
		if ( 'pending' === $r['state'] && $now > $r['deadline'] ) {
			return 'not_observed';
		}
		if ( 'observed' === $r['state'] && $r['executed_at'] > $r['deadline'] ) {
			return 'observed_late';
		}
		return $r['state'];
	}
	/**
	 * Admin GET reads the existing slot only; no schema initialization or event lookup.
	 *
	 * @return array|null
	 */
	public static function read(): ?array {
		if ( ! self::allowed() ) {
			return null;
		}
		try {
			global $wpdb;
			$r = ( new CoreReportStore( $wpdb, true ) )->get( 'cron_test' );
			if ( ! self::valid( $r ) ) {
				return null;
			}
			return array(
				'id'           => $r['id'],
				'status'       => self::status( $r, time() ),
				'requested_at' => $r['requested_at'],
				'scheduled_at' => $r['scheduled_at'],
				'deadline'     => $r['deadline'],
				'executed_at'  => $r['executed_at'] ?? null,
			);
		} catch ( \Throwable $e ) {
			return null;}
	}
	/**
	 * Remove only the previous exact plugin-owned event, never another hook or args.
	 *
	 * @param array $r R.
	 * @return bool
	 */
	private static function remove( array $r ): bool {
		if ( ! self::valid( $r ) ) {
			return false;
		}
		$args = array( $r['id'] );
		$at   = wp_next_scheduled( self::HOOK, $args );
		if ( false === $at ) {
			return true;
		}
		if ( ! is_int( $at ) || $at <= 0 ) {
			return false;
		}
		return wp_unschedule_event( $at, self::HOOK, $args, true ) === true && wp_next_scheduled( self::HOOK, $args ) === false;
	}
	/**
	 * Start.
	 *
	 * @return string
	 */
	public static function start(): string {
		if ( ! \UIBMS\WPInternals\Modules\State::allows( 'job', self::HOOK ) || ! self::allowed() ) {
			return 'restricted';
		}
		try {
			global $wpdb;
			return ( new CoreReportStore( $wpdb, true ) )->exclusive(
				static function ( CoreReportStore $store ) {
					ModuleState::refresh();
					if ( ! ModuleState::allows( 'job', self::HOOK ) ) {
						return 'restricted';
					}
					$old = $store->get( 'cron_test' );
					$now = time();
					if ( null === $old && $store->cron_slot_exists() ) {
						return 'restricted';
					}
					if ( null !== $old ) {
						if ( ! self::valid( $old ) ) {
							return 'restricted';
						}
						if ( self::status( $old, $now ) === 'pending' ) {
							return 'busy';
						}
						if ( ! self::remove( $old ) ) {
							return 'restricted';
						}
					}
					$r = array(
						'format'       => 1,
						'id'           => bin2hex( random_bytes( 16 ) ),
						'state'        => 'pending',
						'requested_at' => $now,
						'scheduled_at' => $now + self::DELAY,
						'deadline'     => $now + self::DELAY + self::WINDOW,
					);
					// Persist correlation before scheduling; the event cannot
					// complete without matching this exact current record.
					$store->put( 'cron_test', $r );
					$args = array( $r['id'] );
					$ok   = wp_schedule_single_event( $r['scheduled_at'], self::HOOK, $args, true );
					if ( true !== $ok || wp_next_scheduled( self::HOOK, $args ) !== $r['scheduled_at'] ) {
						$r['state'] = 'schedule_failed';
						$store->put( 'cron_test', $r );
						self::remove( $r );
						return 'restricted';
					}
					return 'saved';
				}
			);
		} catch ( \Throwable $e ) {
			return 'restricted';}
	}
	/**
	 * Cancel.
	 *
	 * @param string $id Id.
	 * @return string
	 */
	public static function cancel( string $id ): string {
		if ( ! self::allowed() || ! self::valid_token( $id ) ) {
			return 'restricted';
		}
		try {
			global $wpdb;
			return ( new CoreReportStore( $wpdb, true ) )->exclusive(
				static function ( CoreReportStore $store ) use ( $id ) {
					$r = $store->get( 'cron_test' );
					if ( ! self::valid( $r ) || $r['id'] !== $id || 'pending' !== $r['state'] ) {
						return 'restricted';
					}
					if ( ! self::remove( $r ) ) {
						return 'restricted';
					}
					$r['state'] = 'cancelled';
					$store->put( 'cron_test', $r );
					return 'saved';
				}
			);
		} catch ( \Throwable $e ) {
			return 'restricted';}
	}
	/**
	 * Cancel the recorded probe without deleting the slot or creating a table.
	 *
	 * @return bool
	 */
	public static function suspend(): bool {
		global $wpdb;
		return 'saved' === ( new CoreReportStore( $wpdb, true ) )->exclusive(
			static function ( CoreReportStore $store ): string {
				$r = $store->get( 'cron_test' );
				if ( null === $r && ! $store->cron_slot_exists() ) {
					return 'saved';
				}
				if ( ! self::valid( $r ) || ! self::remove( $r ) ) {
					return 'restricted';
				}
				if ( 'pending' === $r['state'] ) {
					$r['state'] = 'cancelled';
					$store->put( 'cron_test', $r );
				}
				return 'saved';
			},
			true
		);
	}

	/**
	 * Native callback only; no actor/account identities, payloads, or output.
	 *
	 * @param mixed $id Id.
	 */
	public static function observe( $id ): void {
		if ( ! self::context() || ! self::valid_token( $id ) || ! \UIBMS\WPInternals\Modules\State::allows( 'job', self::HOOK ) ) {
			return;
		}
		try {
			global $wpdb;
			$store = new CoreReportStore( $wpdb, true );
			// Reject stale/unmatched callbacks before schema initialization.
			$r = $store->get( 'cron_test' );
			if ( ! self::valid( $r ) || $r['id'] !== $id || 'pending' !== $r['state'] || time() < $r['scheduled_at'] ) {
				return;
			}
			$store->exclusive(
				static function ( CoreReportStore $locked ) use ( $id ) {
					ModuleState::refresh();
					if ( ! ModuleState::allows( 'job', self::HOOK ) ) {
						return 'restricted';
					}
					$r   = $locked->get( 'cron_test' );
					$now = time();
					if ( ! self::valid( $r ) || $r['id'] !== $id || 'pending' !== $r['state'] || $now < $r['scheduled_at'] ) {
						return 'restricted';
					}
					$r['state']       = 'observed';
					$r['executed_at'] = $now;
					$locked->put( 'cron_test', $r );
					return 'saved';
				}
			);
		} catch ( \Throwable $e ) {
			/* A missing observation is not a successful execution. */ unset( $e ); }
	}
}
