<?php
/**
 * Scheduler definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Automation;

use UIBMS\WPInternals\Modules\Registry;
use UIBMS\WPInternals\Modules\State as ModuleState;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }
require_once dirname( __DIR__ ) . '/Modules/class-state.php';
require_once __DIR__ . '/class-store.php';
require_once __DIR__ . '/class-collector.php';
require_once __DIR__ . '/class-notifications.php';

/** One site-local native dispatcher and one optional digest. No public run endpoint. */
final class Scheduler {

	const HOOK                 = 'uibms_wpi_automation_dispatch';
	const DIGEST               = 'uibms_wpi_automation_digest';
	const MAX_CALLBACK_QUERIES = 200;
	const MAX_CALLBACK_MS      = 2000;
	const MAX_CALLBACK_MEMORY  = 8388608;
	/**
	 * Store.
	 *
	 * @return Store
	 */
	private static function store(): Store {
		global $wpdb;
		return new Store( $wpdb ); }
	/**
	 * Hook.
	 *
	 * @param string $kind Kind.
	 * @return string
	 */
	private static function hook( string $kind ): string {
		return 'event' === $kind ? self::HOOK : self::DIGEST;}
	/**
	 * Retired.
	 *
	 * @param string $kind Kind.
	 * @return string
	 */
	private static function retired( string $kind ): string {
		return 'event' === $kind ? 'retired' : 'retired_digest';}
	/**
	 * Permitted.
	 *
	 * @return bool
	 */
	private static function permitted(): bool {
		return current_user_can( 'manage_options' ) && \UIBMS\WPInternals\Modules\State::allows( 'view', 'automation' );}

	/**
	 * Omit unavailable profiles from timing decisions without changing saved grants.
	 *
	 * @param array $state Persisted schedule.
	 * @return array
	 */
	private static function runnable( array $state ): array {
		foreach ( array_keys( $state['profiles'] ) as $id ) {
			if ( ! \UIBMS\WPInternals\Modules\State::allows( 'profile', $id ) ) {
				unset( $state['profiles'][ $id ] );
			}
		}
		return $state;
	}

	/**
	 * Keep disabled producers out of the inbox and mail claims.
	 *
	 * @param array $rows Notifications.
	 * @return array
	 */
	private static function visible_alerts( array $rows ): array {
		$profiles = self::runnable( array( 'profiles' => State::PROFILES ) )['profiles'];
		return array_values(
			array_filter(
				$rows,
				static function ( $row ) use ( $profiles ) {
					return isset( $profiles[ $row['profile'] ] );
				}
			)
		);
	}

	/**
	 * Invalidate before touching the native event. Retain failed cleanup correlation.
	 *
	 * @param Store  $store Store.
	 * @param array  $s S.
	 * @param string $kind Kind.
	 * @return bool
	 */
	private static function retire( Store $store, array &$s, string $kind ): bool {
		$key = self::retired( $kind );
		if ( null !== $s[ $kind ] ) {
			if ( null !== $s[ $key ] ) {
				return false;
			}
			$s[ $key ]  = $s[ $kind ];
			$s[ $kind ] = null;
			$store->save( $s );
		}
		if ( null === $s[ $key ] ) {
			return true;
		}
		$event = $s[ $key ];
		$hook  = self::hook( $kind );
		$args  = array( $event['token'] );
		$at    = wp_next_scheduled( $hook, $args );
		if ( false !== $at && ( ! is_int( $at ) || wp_unschedule_event( $at, $hook, $args, true ) !== true ) ) {
			return false;
		}
		if ( wp_next_scheduled( $hook, $args ) !== false ) {
			return false;
		}
		$s[ $key ] = null;
		$store->save( $s );
		return true;
	}
	/**
	 * Arm.
	 *
	 * @param Store    $store Store.
	 * @param array    $s S.
	 * @param string   $kind Kind.
	 * @param int|null $at At.
	 * @return bool
	 */
	private static function arm( Store $store, array &$s, string $kind, ?int $at ): bool {
		if ( null !== $at && ! \UIBMS\WPInternals\Modules\State::allows( 'job', self::hook( $kind ) ) ) {
			return false;
		}
		if ( ! self::retire( $store, $s, $kind ) ) {
			return false;
		}
		if ( null === $at ) {
			return true;
		}
		if ( ! $store->owns() ) {
			return false;
		}
		$event      = array(
			'token' => State::token(),
			'at'    => $at,
		);
		$s[ $kind ] = $event;
		$store->save( $s );
		$hook = self::hook( $kind );
		$args = array( $event['token'] );
		if ( wp_schedule_single_event( $at, $hook, $args, true ) === true && wp_next_scheduled( $hook, $args ) === $at ) {
			return true;
		}
		self::retire( $store, $s, $kind );
		return false;
	}
	/**
	 * Next digest.
	 *
	 * @param array $s S.
	 * @param int   $now Now.
	 * @return int|null
	 */
	private static function next_digest( array $s, int $now ): ?int {
		if ( ! $s['mail']['enabled'] ) {
			return null;
		}
		return max( $now + State::MAIL_GAP, $s['mail']['last_attempt'] + State::MAIL_GAP );
	}
	/**
	 * Matches.
	 *
	 * @param array  $s S.
	 * @param string $kind Kind.
	 * @param string $token Token.
	 * @param int    $now Now.
	 * @return bool
	 */
	private static function matches( array $s, string $kind, string $token, int $now ): bool {
		$e = $s[ $kind ];
		return null !== $e && hash_equals( $e['token'], $token ) && $e['at'] <= $now;
	}
	/**
	 * Revoke.
	 *
	 * @param array  $p P.
	 * @param string $outcome Outcome.
	 */
	private static function revoke( array &$p, string $outcome ): void {
		$p['enabled']    = false;
		$p['actor']      = 0;
		$p['life']       = '';
		$p['network']    = '';
		$p['generation'] = '';
		$p['due']        = 0;
		$p['outcome']    = $outcome;
	}
	/**
	 * Revoke mail.
	 *
	 * @param array  $m M.
	 * @param string $outcome Outcome.
	 */
	private static function revoke_mail( array &$m, string $outcome ): void {
		$m['enabled']     = false;
		$m['actor']       = 0;
		$m['life']        = '';
		$m['network']     = '';
		$m['generation']  = '';
		$m['fingerprint'] = '';
		$m['outcome']     = $outcome;
	}
	/**
	 * Explicit configuration; disabled profiles never create a native event.
	 *
	 * @param string   $profile Profile.
	 * @param bool     $enabled Enabled.
	 * @param int      $hours Hours.
	 * @param int|null $first First.
	 * @return string
	 */
	public static function configure( string $profile, bool $enabled, int $hours, ?int $first = null ): string {
		if ( ! self::permitted() || ( $enabled && ! \UIBMS\WPInternals\Modules\State::allows( 'profile', $profile ) ) || ! isset( State::PROFILES[ $profile ] ) || ! State::valid_hours( $hours ) ) {
			return 'restricted';
		}
		$now = time();
		if ( null !== $first && ( $first <= $now || $first > $now + 31536000 ) ) {
			return 'restricted';
		}
		try {
			if ( ! $enabled && ! Store::initialized() ) {
				return 'saved';
			}
			return self::store()->exclusive(
				static function ( Store $store ) use ( $profile, $enabled, $hours, $first, $now ) {
					if ( $enabled ) {
						ModuleState::refresh();
					}
					if ( $enabled && ! ModuleState::allows( 'profile', $profile ) ) {
						return 'restricted';
					}
					$s          = $store->load();
					$p          =&$s['profiles'][ $profile ];
					$p['hours'] = $hours;
					if ( $enabled ) {
						$grant = Grant::issue( get_current_user_id() );
						if ( null === $grant ) {
							return 'restricted';
						}
						foreach ( $grant as $k => $v ) {
							$p[ $k ] = $v;
						}
						$p['enabled'] = true;
						$p['due']     = $first ?? State::next( $now, $hours );
						$p['outcome'] = 'pending';
					} else {
						self::revoke( $p, 'disabled' );
					}
					unset( $p );
					$store->save( $s );
					return self::arm( $store, $s, 'event', State::next_due( self::runnable( $s ), $now ) ) ? 'saved' : 'restricted';
				},
				$enabled
			);
		} catch ( \Throwable $e ) {
			return 'restricted';}
	}
	/**
	 * Severity.
	 *
	 * @param string $severity Severity.
	 * @return string
	 */
	public static function severity( string $severity ): string {
		if ( ! self::permitted() || ! in_array( $severity, State::ALERT_SEVERITIES, true ) ) {
			return 'restricted';
		}
		try {
			return self::store()->exclusive(
				static function ( Store $store ) use ( $severity ) {
					$s             = $store->load();
					$s['severity'] = $severity;
					$store->save( $s );
					return 'saved';
				},
				true
			);
		} catch ( \Throwable $e ) {
			return 'restricted';}
	}
	/**
	 * Configure mail.
	 *
	 * @param bool   $enabled Enabled.
	 * @param string $confirmation Confirmation.
	 * @return string
	 */
	public static function configure_mail( bool $enabled, string $confirmation = '' ): string {
		if ( ! self::permitted() ) {
			return 'restricted';
		}
		try {
			if ( ! $enabled && ! Store::initialized() ) {
				return 'saved';
			}
			return self::store()->exclusive(
				static function ( Store $store ) use ( $enabled, $confirmation ) {
					if ( $enabled ) {
						ModuleState::refresh();
					}
					if ( $enabled && ! ModuleState::allows( 'job', self::DIGEST ) ) {
						return 'restricted';
					}
					$s = $store->load();
					$m =&$s['mail'];
					if ( $enabled ) {
						$u  = wp_get_current_user();
						$fp = Grant::fingerprint( (string) $u->user_email );
						if ( null === $fp || ! hash_equals( $fp, $confirmation ) ) {
							return 'restricted';
						}
						$grant = Grant::issue( (int) $u->ID );
						if ( null === $grant ) {
							return 'restricted';
						}
						foreach ( $grant as $k => $v ) {
							$m[ $k ] = $v;
						}
						$m['fingerprint'] = $fp;
						$m['enabled']     = true;
						$m['outcome']     = 'suppressed';
					} else {
						self::revoke_mail( $m, 'disabled' );
					}
					unset( $m );
					$store->atomic(
						static function () use ( $store, &$s ) {
							Notifications::suppress( $store );
							$store->save( $s );
						}
					);
					return self::arm( $store, $s, 'digest', self::next_digest( $s, time() ) ) ? 'saved' : 'restricted';
				},
				$enabled
			);
		} catch ( \Throwable $e ) {
			return 'restricted';}
	}
	/**
	 * Mark.
	 *
	 * @param string $id Id.
	 * @param string $state State.
	 * @return string
	 */
	public static function mark( string $id, string $state ): string {
		if ( ! self::permitted() || ! State::valid_token( $id ) || ! in_array( $state, array( 'read', 'dismissed' ), true ) ) {
			return 'restricted';
		}
		try {
			return self::store()->exclusive(
				static function ( Store $store ) use ( $id, $state ) {
					$store->mark( $id, $state );
					$store->prune( time() );
					return 'saved';
				}
			);} catch ( \Throwable $e ) {
			return 'restricted';}
	}
	/**
	 * Recovery is explicit. Never reauthorize a revoked account or replay a claimed occurrence.
	 *
	 * @return string
	 */
	public static function reconcile(): string {
		if ( ! self::permitted() ) {
			return 'restricted';
		}
		try {
			if ( ! Store::initialized() ) {
				return 'saved';
			}
			return self::store()->exclusive(
				static function ( Store $store ) {
					$s   = $store->load();
					$now = time();
					foreach ( $s['profiles'] as &$p ) {
						if ( $p['enabled'] && ! Grant::valid( $p ) ) {
							self::revoke( $p, 'restricted' );
						} elseif ( 'running' === $p['outcome'] ) {
							$p['outcome'] = 'indeterminate';
							$p['due']     = max( $p['due'], State::next( $now, $p['hours'] ) );}
					}
					unset( $p );
					if ( $s['mail']['enabled'] && Grant::address( $s['mail'] ) === null ) {
						self::revoke_mail( $s['mail'], 'suppressed' );
					}
					$store->atomic(
						static function () use ( $store, &$s ) {
							if ( ! $s['mail']['enabled'] ) {
								Notifications::suppress( $store );
							} elseif ( 'pending' === $s['mail']['outcome'] && null === $s['digest'] ) {
								$claimed = array();
								foreach ( $store->inbox() as $row ) {
									if ( 'claimed' === $row['delivery'] ) {
										$claimed[] = $row['id'];
									}
								}
								$store->delivery( $claimed, 'claimed', 'unknown' );
								$s['mail']['outcome'] = 'unknown';
							}
							$store->prune( time() );
							$store->save( $s );
						}
					);
					$a = self::arm( $store, $s, 'event', State::next_due( self::runnable( $s ), $now ) );
					// Do not defer a valid existing digest simply because a diagnostic schedule is reconciled.
					$b = $s['mail']['enabled'] && null !== $s['digest'] && wp_next_scheduled( self::DIGEST, array( $s['digest']['token'] ) ) === $s['digest']['at']
					? true : self::arm( $store, $s, 'digest', self::next_digest( $s, $now ) );
					return $a && $b ? 'saved' : 'restricted';
				}
			);
		} catch ( \Throwable $e ) {
			return 'restricted';}
	}
	/**
	 * Native callback only, exact persisted event, no current-user impersonation.
	 *
	 * @param mixed $token Token.
	 * @throws \RuntimeException On failure.
	 * @return string
	 */
	public static function dispatch( $token ): string {
		if ( ! \UIBMS\WPInternals\Modules\State::allows( 'job', 'uibms_wpi_automation_dispatch' ) ) {
			return 'restricted';
		}
		$context = Collector::context();
		global $wpdb;
		$started       = hrtime( true );
		$queries       = $wpdb->num_queries;
		$memory        = memory_get_usage();
		$within_budget = static function ( int $reserve_queries = 0, int $reserve_ms = 0, int $reserve_memory = 0 ) use ( $wpdb, $started, $queries, $memory ) {
			return ( hrtime( true ) - $started ) / 1000000 + $reserve_ms < self::MAX_CALLBACK_MS
				&& $wpdb->num_queries - $queries + $reserve_queries < self::MAX_CALLBACK_QUERIES
				&& memory_get_usage() - $memory + $reserve_memory < self::MAX_CALLBACK_MEMORY;
		};
		if ( null === $context || ! State::valid_token( $token ) ) {
			return 'restricted';
		}
		try {
			if ( ! Store::initialized() ) {
				return 'restricted';
			}
			return self::store()->exclusive(
				static function ( Store $store ) use ( $token, $context, $within_budget ) {
					ModuleState::refresh();
					if ( ! ModuleState::allows( 'job', self::HOOK ) ) {
						return 'restricted';
					}
					$s   = $store->load();
					$now = time();
					if ( ! self::matches( $s, 'event', $token, $now ) || ! self::retire( $store, $s, 'event' ) ) {
						return 'restricted';
					}
					$id = State::due( self::runnable( $s ), $now );
					if ( null === $id ) {
						return self::arm( $store, $s, 'event', State::next_due( self::runnable( $s ), $now ) ) ? 'saved' : 'restricted';
					}
					$p                  =&$s['profiles'][ $id ];
					$s['last_dispatch'] = $now;
					if ( ! Grant::valid( $p ) ) {
						self::revoke( $p, 'restricted' );
						unset( $p );
						$store->save( $s );
						self::arm( $store, $s, 'event', State::next_due( self::runnable( $s ), $now ) );
						return 'restricted';
					}
					$was_deferred = 'deferred' === $p['outcome'];
					$p['started'] = $now;
					$p['due']     = State::next( $now, $p['hours'] );
					$p['outcome'] = 'running';
					$store->save( $s );
					$grant = $p;
					global $wpdb;
					$result = Collector::exclusive(
						$wpdb,
						static function ( callable $owned ) use ( $wpdb, $store, &$s, $id, $grant, $context, $now, $within_budget ) {
							if ( ! $within_budget() ) {
								return 'failed';
							}
							if ( ! $owned() || ! $store->owns() || ! \UIBMS\WPInternals\Modules\State::allows( 'profile', $id ) || ! Grant::valid( $grant ) ) {
								return 'restricted';
							}
							try {
								$rows = Collector::collect( $wpdb, $id, $grant );
							} catch ( \Throwable $e ) {
								return 'failed';}
							if ( ! $within_budget() ) {
								return 'failed';
							}
							ModuleState::refresh();
							if ( ! $owned() || ! $store->owns() || ! \UIBMS\WPInternals\Modules\State::allows( 'profile', $id ) || ! Grant::valid( $grant ) ) {
								return 'restricted';
							}
							$snapshot = array(
								'run'      => State::token(),
								'context'  => $context,
								'at'       => time(),
								'findings' => $rows,
							);
							if ( ! State::snapshot( $snapshot, $id ) ) {
								return 'failed';
							}
							$complete = true;
							foreach ( $rows as $row ) {
								if ( in_array( $row['status'], array( 'restricted', 'not_verified' ), true ) ) {
									$complete = false;
								}
							}
							$retained = $s['profiles'][ $id ]['snapshot'];
							if ( ! State::fits_snapshots( $complete || null === $retained ? $snapshot : $retained, $complete || null === $retained ? null : $snapshot ) ) {
								return 'failed';
							}
							// Snapshot + deduplication + notifications are committed together.
							$store->atomic(
								static function () use ( $store, &$s, $id, $snapshot, $complete, $grant, $owned ) {
									if ( ! $owned() || ! \UIBMS\WPInternals\Modules\State::allows( 'profile', $id ) || ! Grant::valid( $grant ) ) {
										throw new \RuntimeException( 'Grant or lock lost' );
									}
									$p =&$s['profiles'][ $id ];
									if ( $complete || null === $p['snapshot'] ) {
										$p['snapshot'] = $snapshot;
										$p['attempt']  = null;
									} else {
										$p['attempt'] = $snapshot;
									}
									$p['finished'] = time();
									$p['outcome']  = $complete ? 'saved' : 'partial';
									unset( $p );
									Notifications::record( $store, $s, $id, $snapshot, $complete );
									if ( ! $owned() || ! \UIBMS\WPInternals\Modules\State::allows( 'profile', $id ) || ! Grant::valid( $grant ) ) {
										throw new \RuntimeException( 'Grant or lock lost' );
									}
									$store->save( $s );
								}
							);
							// Preserve the already committed snapshot/alerts on any
							// optional history failure. Reserve budget for capture
							// including first-use DDL and subsequent dispatcher work.
							if ( $within_budget( 48, 1200, 1572864 ) && \UIBMS\WPInternals\Modules\State::allows( 'runtime', 'scheduled_history' ) ) {
								try {
									require_once dirname( __DIR__ ) . '/History/class-service.php';
									\UIBMS\WPInternals\History\Service::scheduled( $wpdb, $store, $id, $snapshot, $complete, $grant );
								} catch ( \Throwable $history_error ) {
									/* Authoritative snapshot remains. */ unset( $history_error ); }
							}
							return 'saved';
						}
					);
					if ( ! $store->owns() ) {
						return 'restricted';
					}
					if ( 'saved' !== $result ) {
						$p['finished'] = time();
						if ( 'busy' === $result ) {
							$p['outcome'] = 'deferred';
							if ( ! $was_deferred ) {
								$p['due'] = $now + State::GAP;
							}
						} elseif ( ! Grant::valid( $p ) ) {
							self::revoke( $p, 'restricted' );
						} else {
							$p['outcome'] = 'failed' === $result ? 'failed' : 'restricted';
						}
						$store->save( $s );
					}
					unset( $p );
					$armed = self::arm( $store, $s, 'event', State::next_due( self::runnable( $s ), time() ) );
					return $armed ? $result : 'restricted';
				}
			);
		} catch ( \Throwable $e ) {
			return 'restricted';}
	}
	/**
	 * Claim once, release SQL locks before transport, then record observed outcome.
	 *
	 * @param mixed $token Token.
	 * @return string
	 */
	public static function digest( $token ): string {
		if ( ! \UIBMS\WPInternals\Modules\State::allows( 'job', 'uibms_wpi_automation_digest' ) ) {
			return 'restricted';
		}
		if ( Collector::context() === null || ! State::valid_token( $token ) ) {
			return 'restricted';
		}
		try {
			if ( ! Store::initialized() ) {
				return 'restricted';
			}
			$claim = self::store()->exclusive(
				static function ( Store $store ) use ( $token ) {
					ModuleState::refresh();
					if ( ! ModuleState::allows( 'job', self::DIGEST ) ) {
						return 'restricted';
					}
					$s   = $store->load();
					$now = time();
					if ( ! self::matches( $s, 'digest', $token, $now ) || ! self::retire( $store, $s, 'digest' ) ) {
						return 'restricted';
					}
					if ( Grant::address( $s['mail'] ) === null ) {
						self::revoke_mail( $s['mail'], 'suppressed' );
						$store->atomic(
							static function () use ( $store, &$s ) {
								Notifications::suppress( $store );
								$store->save( $s );
							}
						);
						return 'restricted';
					}
					if ( $now - $s['mail']['last_attempt'] < State::MAIL_GAP ) {
						return self::arm( $store, $s, 'digest', self::next_digest( $s, $now ) ) ? 'saved' : 'restricted';
					}
					$store->prune( $now );
					$rows = self::visible_alerts( Notifications::pending( $store ) );
					if ( ! $rows ) {
						$s['mail']['outcome'] = 'suppressed';
						$store->save( $s );
						return self::arm( $store, $s, 'digest', self::next_digest( $s, $now ) ) ? 'saved' : 'restricted';
					}
					$ids                       = array_column( $rows, 'id' );
					$s['mail']['last_attempt'] = $now;
					$s['mail']['outcome']      = 'pending';
					$store->atomic(
						static function () use ( $store, &$s, $ids ) {
							$store->delivery( $ids, 'pending', 'claimed' );
							$store->save( $s );
						}
					);
					return array(
						'ids'        => $ids,
						'producers'  => array_unique( array_column( $rows, 'profile' ) ),
						'generation' => $s['mail']['generation'],
						'at'         => $now,
					);
				}
			);
			if ( ! is_array( $claim ) ) {
				return $claim;
			}
			$outcome = 'unknown';
			// No SQL advisory or diagnostic lock across native transport.
			// A revocation observed before submission suppresses the claim.
			ModuleState::refresh();
			$s = self::store()->load();
			if ( array_diff( $claim['producers'], array_keys( self::runnable( $s )['profiles'] ) ) || $s['mail']['generation'] !== $claim['generation'] || $s['mail']['last_attempt'] !== $claim['at'] || 'pending' !== $s['mail']['outcome'] ) {
				$outcome = 'suppressed';
			} else {
				$address = Grant::address( $s['mail'] );
				if ( null === $address ) {
					$outcome = 'suppressed';
				} else {
					$subject = 'Site Internals: diagnostic notifications';
					$body    = sprintf( 'Site Internals has recorded %d new diagnostic notifications. Review the saved findings in your WordPress administration.', count( $claim['ids'] ) )
						. "\n\n" . admin_url( 'admin.php?page=wp-internals&wpi_view=settings&wpi_settings_category=automation&wpi_tab=notifications' );
					try {
						$outcome = wp_mail( $address, $subject, $body, array( 'Content-Type: text/plain; charset=UTF-8' ) ) === true ? 'accepted' : 'failed';} catch ( \Throwable $e ) {
						$outcome = 'unknown';}
				}
			}
			return self::store()->exclusive(
				static function ( Store $store ) use ( $claim, $outcome ) {
					$s       = $store->load();
					$current = $s['mail']['generation'] === $claim['generation'] && $s['mail']['last_attempt'] === $claim['at'] && 'pending' === $s['mail']['outcome'];
					$store->atomic(
						static function () use ( $store, &$s, $claim, $outcome, $current ) {
							$store->delivery( $claim['ids'], 'claimed', $outcome );
							if ( $current ) {
								$s['mail']['outcome'] = $outcome;
								if ( Grant::address( $s['mail'] ) === null ) {
									self::revoke_mail( $s['mail'], $outcome );
								}
							}
							$store->save( $s );
						}
					);
					if ( ! $current ) {
						return 'restricted';
					}
					return self::arm( $store, $s, 'digest', self::next_digest( $s, time() ) ) ? 'saved' : 'restricted';
				}
			);
		} catch ( \Throwable $e ) {
			return 'restricted';}
	}
	/**
	 * Read-only admin snapshot. Invalid or missing events are displayed, never repaired on GET.
	 *
	 * @return array
	 */
	public static function read(): array {
		if ( ! self::permitted() ) {
			return array( 'storage' => 'restricted' );
		}
		try {
			$store     = self::store();
			$s         = $store->load();
			$now       = time();
			$event_ok  = null !== $s['event'] && wp_next_scheduled( self::HOOK, array( $s['event']['token'] ) ) === $s['event']['at'];
			$digest_ok = null !== $s['digest'] && wp_next_scheduled( self::DIGEST, array( $s['digest']['token'] ) ) === $s['digest']['at'];
			$s         = self::runnable( $s );
			$states    = array();
			foreach ( $s['profiles'] as $id => $p ) {
				$state = $p['outcome'];
				if ( $p['enabled'] ) {
					if ( ! Grant::valid( $p ) ) {
						$state = 'restricted';
					} elseif ( ! $event_ok ) {
						$state = 'running' === $state ? 'indeterminate' : 'missing';
					} elseif ( $p['due'] < $now ) {
						$state = 'overdue';
					}
				}
				$states[ $id ] = $state;
			}
			$mail_status = $s['mail']['outcome'];
			if ( $s['mail']['enabled'] ) {
				if ( Grant::address( $s['mail'] ) === null ) {
					$mail_status = 'restricted';
				} elseif ( ! $digest_ok ) {
					$mail_status = 'pending' === $mail_status ? 'unknown' : 'missing';
				} elseif ( $s['digest']['at'] < $now ) {
					$mail_status = 'overdue';
				}
			}
			return array(
				'storage'     => Store::initialized() ? 'ready' : 'uninitialized',
				'state'       => $s,
				'profiles'    => $states,
				'mail_status' => $mail_status,
				'alerts'      => self::visible_alerts( $store->inbox() ),
			);
		} catch ( \Throwable $e ) {
			return array( 'storage' => 'restricted' );}
	}
	/**
	 * Revoke affected schedule grants while preserving history and unrelated configuration.
	 *
	 * @param array $modules Modules being disabled.
	 * @return bool Whether the saved grants and owned events were settled.
	 */
	public static function suspend_modules( array $modules ): bool {
		if ( ! Store::initialized() ) {
			return true;
		}
		$all      = in_array( 'automation', $modules, true );
		$profiles = array();
		foreach ( array_keys( State::PROFILES ) as $id ) {
			if ( $all || array_intersect( $modules, Registry::owners( 'profile', $id ) ) ) {
				$profiles[] = $id;
			}
		}
		return 'saved' === self::store()->exclusive(
			static function ( Store $store ) use ( $all, $profiles ): string {
				$s = $store->load();
				foreach ( $profiles as $id ) {
					if ( $s['profiles'][ $id ]['enabled'] ) {
						self::revoke( $s['profiles'][ $id ], 'disabled' );
					}
				}
				if ( $all ) {
					self::revoke_mail( $s['mail'], 'disabled' );
				}
				$store->atomic(
					static function () use ( $store, &$s, $profiles, $all ) {
						Notifications::suppress( $store, $all ? null : $profiles );
						$store->save( $s );
					}
				);
				if ( $all || null === State::next_due( self::runnable( $s ), time() ) ) {
					if ( ! self::retire( $store, $s, 'event' ) ) {
						return 'restricted';
					}
				}
				if ( $all && ! self::retire( $store, $s, 'digest' ) ) {
					return 'restricted';
				}
				return 'saved';
			}
		);
	}

	/**
	 * Native activation/deactivation: invalidate without creating tables or enumerating sites.
	 *
	 * @param bool $network_wide Network wide.
	 */
	public static function lifecycle( bool $network_wide ): void {
		try {
			if ( ! Grant::rotate( $network_wide ) ) {
				return;
			}
			if ( $network_wide || ! Store::initialized() ) {
				return;
			}
			self::store()->exclusive(
				static function ( Store $store ) {
					$s = $store->load();
					foreach ( $s['profiles'] as &$p ) {
						self::revoke( $p, 'disabled' );
					}
					unset( $p );
					self::revoke_mail( $s['mail'], 'disabled' );
					$store->atomic(
						static function () use ( $store, &$s ) {
							Notifications::suppress( $store );
							$store->save( $s );
						}
					);
					self::retire( $store, $s, 'event' );
					self::retire( $store, $s, 'digest' );
					return 'saved';
				}
			);
		} catch ( \Throwable $e ) {
			/* A revoked generation cannot authorize another callback. */ unset( $e ); }
	}
}
