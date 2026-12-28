<?php
/**
 * Service definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\History;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }
require_once dirname( __DIR__ ) . '/Modules/class-state.php';
require_once __DIR__ . '/class-store.php';

use UIBMS\WPInternals\Automation\Grant;
use UIBMS\WPInternals\Automation\Store as AutomationStore;
use UIBMS\WPInternals\Automation\State;

/** Only the existing trusted writers call capture, after their source commit. */
final class Service {

	/**
	 * Manual.
	 *
	 * @param mixed  $db Db.
	 * @param string $prefix Prefix.
	 * @param int    $site Site.
	 * @param string $run Run.
	 * @param string $producer Producer.
	 * @param array  $findings Findings.
	 * @return string
	 */
	public static function manual( $db, string $prefix, int $site, string $run, string $producer, array $findings ): string {
		try {
			if ( ! \UIBMS\WPInternals\Modules\State::allows( 'runtime', 'manual_history' ) || $db->prefix !== $prefix || (int) get_current_blog_id() !== $site || ! current_user_can( 'manage_options' ) ) {
				return 'restricted';
			}
			return ( new Store( $db ) )->capture(
				'manual',
				$run,
				$producer,
				Contract::manual_lane(),
				$findings,
				true,
				static function () use ( $db, $prefix, $site ): bool {
					return $db->prefix === $prefix && (int) get_current_blog_id() === $site && current_user_can( 'manage_options' ) && \UIBMS\WPInternals\Modules\State::allows( 'runtime', 'manual_history' );
				}
			);
		} catch ( \Throwable $error ) {
			return 'restricted';}
	}
	/**
	 * Scheduled.
	 *
	 * @param mixed           $db Db.
	 * @param AutomationStore $source Source.
	 * @param string          $profile Profile.
	 * @param array           $snapshot Snapshot.
	 * @param bool            $complete Complete.
	 * @param array           $grant Grant.
	 * @return string
	 */
	public static function scheduled( $db, AutomationStore $source, string $profile, array $snapshot, bool $complete, array $grant ): string {
		try {
			$prefix = $db->prefix;
			$site   = (int) get_current_blog_id();
			if ( ! \UIBMS\WPInternals\Modules\State::allows( 'runtime', 'scheduled_history' ) || ! \UIBMS\WPInternals\Modules\State::allows( 'profile', $profile ) || ! $source->owns() || ! Grant::valid( $grant ) || ! State::snapshot( $snapshot, $profile ) ) {
				return 'restricted';
			}
			$s = $source->load();
			$p = $s['profiles'][ $profile ];
			if ( $p['generation'] !== $grant['generation'] ||
				( $p['snapshot'] !== $snapshot && $p['attempt'] !== $snapshot ) ) {
				return 'restricted';
			}
			return ( new Store( $db ) )->capture(
				'scheduled',
				$snapshot['run'],
				$profile,
				'scheduled_' . $snapshot['context'],
				$snapshot['findings'],
				$complete,
				static function () use ( $db, $prefix, $site, $grant, $profile ): bool {
					return $db->prefix === $prefix && (int) get_current_blog_id() === $site && Grant::valid( $grant ) && \UIBMS\WPInternals\Modules\State::allows( 'runtime', 'scheduled_history' ) && \UIBMS\WPInternals\Modules\State::allows( 'profile', $profile );
				}
			);
		} catch ( \Throwable $error ) {
			return 'restricted';}
	}

	/**
	 * Source slots from v0.0.36 retain actual Cron/CLI labels but lack method/SAPI provenance.
	 * Never create a history record, or invent an insertion identity, from a GET.
	 *
	 * @param mixed  $db Db.
	 * @param string $id Id.
	 * @param string $lane Lane.
	 * @param array  $known Known.
	 * @return array
	 */
	private static function retained_scheduled( $db, string $id, string $lane, array $known ): array {
		require_once dirname( __DIR__ ) . '/Automation/class-store.php';
		$s   = ( new AutomationStore( $db ) )->load();
		$p   = $s['profiles'][ Contract::profile( $id ) ] ?? null;
		$out = array();
		if ( null === $p ) {
			return $out;
		}
		foreach ( array( 'attempt', 'snapshot' ) as $slot ) {
			$snap = $p[ $slot ];
			if ( null === $snap || 'scheduled_' . $snap['context'] !== $lane || isset( $known[ $snap['run'] ] ) ) {
				continue;
			}
			foreach ( $snap['findings'] as $row ) {
				if ( $row['check_id'] !== $id || ! Store::visible( $row ) ) {
					continue;
				}
				// This sentinel is deliberately incomparable (revision zero).
				$out[]                 = Contract::point( $row, $snap['run'], '1', $lane, 'unknown', 'unknown', 0, false );
				$known[ $snap['run'] ] = true;
			}
		}
		return $out;
	}

	/**
	 * No new measurements, events, writes, pruning, backfill, or outbound work.
	 *
	 * @param string $id Id.
	 * @param string $lane Lane.
	 * @param string $range Range.
	 * @param string $before Before.
	 * @param string $after After.
	 * @return array
	 */
	public static function read( string $id, string $lane, string $range, string $before = '', string $after = '' ): array {
		$v         = array(
			'state'      => 'restricted',
			'points'     => array(),
			'older'      => null,
			'comparison' => array(
				'state'   => 'none',
				'changes' => array(),
			),
			'before'     => null,
			'after'      => null,
			'usable'     => null,
			'uncaptured' => false,
			'selection'  => '',
			'range'      => $range,
		);
		$available = \UIBMS\WPInternals\Modules\State::availability();
		if ( 'available' !== $available['history'] || ! \UIBMS\WPInternals\Modules\State::evidence( $available, $id )
			|| ( 0 === strpos( $lane, 'scheduled_' ) && 'available' !== $available['automation'] ) ) {
			return $v;
		}
		if ( ! Store::allowed( $id ) || ! in_array( $lane, Contract::LANES, true ) || ! isset( Contract::RANGES[ $range ] ) ) {
			return $v;
		}
		try {
			global $wpdb;
			$started    = hrtime( true );
			$queries    = $wpdb->num_queries;
			$memory     = memory_get_usage();
			$store      = new Store( $wpdb );
			$scheduled  = strpos( $lane, 'scheduled_' ) === 0;
			$read       = $scheduled ? $store->scheduled( $id, $lane ) : $store->manual( $id, $lane );
			$points     = $read['points'];
			$v['state'] = $read['state'];
			if ( $scheduled && Contract::eligible( $id ) ) {
				$known = array_fill_keys( array_column( $points, 'run' ), true );
				try {
					$retained        = self::retained_scheduled( $wpdb, $id, $lane, $known );
					$v['uncaptured'] = ! empty( $retained );
					$points          = array_merge( $points, $retained );
				} catch ( \Throwable $error ) {
					$v['state'] = 'restricted';}
			} elseif ( 'legacy' === $lane && $points ) {
				$v['uncaptured'] = true;
			}
			if ( $wpdb->num_queries - $queries > 10 || ( hrtime( true ) - $started ) / 1000000 > 500 || memory_get_usage() - $memory > 2097152 ) {
				$v['state'] = 'restricted';
				return $v;
			}
			// Ledger/source identity is authoritative for order; unmatched legacy
			// slots have no comparable insertion order and are only dated observations.
			usort(
				$points,
				static function ( $a, $b ) {
					if ( 0 !== $a['revision'] && 0 !== $b['revision'] ) {
						return Contract::order( $b['sequence'], $a['sequence'] );
					}
					$time = strcmp( $b['finding']['measured_at'], $a['finding']['measured_at'] );
					return 0 !== $time ? $time : Contract::order( $b['sequence'], $a['sequence'] );
				}
			);
			$seen     = array();
			$filtered = array();
			$period   = Contract::RANGES[ $range ];
			$cutoff   = $period ? gmdate( 'Y-m-d H:i:s', time() - $period ) : '';
			foreach ( $points as $p ) {
				if ( isset( $seen[ $p['run'] ] ) ) {
					continue;
				}$seen[ $p['run'] ] = true;
				$row                = $p['finding'];
				if ( '' !== $cutoff && $row['measured_at'] < $cutoff ) {
					if ( null === $v['older'] && ! in_array( $row['status'], array( 'restricted', 'not_verified' ), true ) ) {
						$v['older'] = $p;
					}
					continue;
				}
				$filtered[] = $p;
			}
			$v['points'] = $filtered;
			foreach ( $filtered as $p ) {
				if ( ! in_array( $p['finding']['status'], array( 'restricted', 'not_verified' ), true ) ) {
					$v['usable'] = $p;
					break;}
			}
			if ( ! $filtered ) {
				return $v;
			}
			$by_run = array();
			foreach ( $filtered as $p ) {
				$by_run[ $p['run'] ] = $p;
			}
			if ( '' !== $after || '' !== $before ) {
				if ( ! Contract::token( $after ) || ! Contract::token( $before ) || ! isset( $by_run[ $after ], $by_run[ $before ] ) || $after === $before ) {
					$v['selection'] = 'unavailable';
					return $v;
				}
				$v['after']      = $by_run[ $after ];
				$v['before']     = $by_run[ $before ];
				$v['comparison'] = Contract::compare( $v['before'], $v['after'] );
				return $v;
			}
			$v['after'] = $filtered[0];
			// Find the latest preceding comparable observation, never skip an
			// unavailable latest attempt to manufacture a healthy comparison.
			$first_prior = null;
			foreach ( array_slice( $filtered, 1 ) as $p ) {
				if ( null === $first_prior ) {
					$first_prior = $p;
				}
				$comparison = Contract::compare( $p, $v['after'] );
				if ( ! in_array( $comparison['state'], array( 'chronology', 'incompatible', 'coverage', 'unverified' ), true ) ) {
					$v['before']     = $p;
					$v['comparison'] = $comparison;
					return $v;
				}
			}
			if ( null !== $first_prior ) {
				$v['before']     = $first_prior;
				$v['comparison'] = Contract::compare( $first_prior, $v['after'] );
			} elseif ( ! $v['after']['complete'] ) {
				$v['comparison'] = array(
					'state'   => 'unverified',
					'changes' => array(),
				);
			}
			return $v;
		} catch ( \Throwable $error ) {
			$v['state'] = 'restricted';
			return $v;}
	}

	/**
	 * Chart data uses only consecutive comparable finite observations, no interpolation.
	 *
	 * @param array  $points Points.
	 * @param string $metric Metric.
	 * @return array
	 */
	public static function trend( array $points, string $metric ): array {
		$out      = array();
		$previous = null;
		$anchor   = null;
		foreach ( $points as $p ) {
			if ( $p['complete'] && Contract::REVISION === $p['revision'] && 'unknown' !== $p['sapi'] && Contract::metric( $p['finding'], $metric ) !== null ) {
				$anchor = $p;
				break;}
		}
		if ( null === $anchor ) {
			return array();
		}
		foreach ( array_reverse( $points ) as $p ) {
			$row        = $p['finding'];
			$value      = Contract::metric( $row, $metric );
			$at         = strtotime( $row['measured_at'] . ' UTC' );
			$numeric    = ( is_int( $value ) || is_float( $value ) ) && is_finite( (float) $value ) && $value >= 0 && $value <= 9007199254740991.0;
			$compatible = $p['run'] === $anchor['run'] || ! in_array( Contract::compare( $p, $anchor )['state'], array( 'chronology', 'incompatible', 'coverage', 'unverified' ), true );
			// Plot only continuous eligible segments for an approved numeric metric.
			if ( ! in_array( $metric, Contract::trend_metrics( $row['check_id'] ), true ) || ! $p['complete'] || ! $compatible || ! $numeric || false === $at ) {
				$out[]    = null;
				$previous = null;
				continue;
			}
			if ( null !== $previous ) {
				$state = Contract::compare( $previous, $p )['state'];
				if ( in_array( $state, array( 'chronology', 'incompatible', 'coverage', 'unverified' ), true ) ) {
					$out[] = null;
				}
			}
			$out[]    = array(
				'at'    => $at,
				'value' => (float) $value,
			);
			$previous = $p;
		}
		return $out;
	}
}
