<?php
/**
 * Redesigned Findings & History view matching findings-page-redesign.html.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-datedisplay.php';
require_once __DIR__ . '/class-monitoringpreferences.php';
require_once __DIR__ . '/class-moduleaccess.php';
require_once __DIR__ . '/class-coretext.php';
require_once __DIR__ . '/class-databasetext.php';
require_once __DIR__ . '/class-runtimetext.php';
require_once __DIR__ . '/class-healthtext.php';
require_once __DIR__ . '/class-evidencetext.php';
require_once __DIR__ . '/class-history.php';
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';
require_once dirname( __DIR__ ) . '/History/class-service.php';

use UIBMS\WPInternals\History\Contract;
use UIBMS\WPInternals\History\Service;
use UIBMS\WPInternals\History\Store;
use UIBMS\WPInternals\Support\RequestInput;

/**
 * Renders Latest findings and History & changes with transparent #f0f0f1
 * workspace wrapper, floating cards, single-chevron selects, and light-theme
 * full-width Developer Evidence JSON viewer.
 */
final class FindingsRedesignView {

	const AREA_LABELS = array(
		'core'     => 'WordPress Core',
		'database' => 'Database',
		'runtime'  => 'PHP',
		'health'   => 'Site Health',
	);

	const LANES = array(
		'manual_web'     => 'Manual web',
		'manual_cli'     => 'Manual WP-CLI',
		'scheduled_cron' => 'Scheduled WP-Cron',
		'scheduled_cli'  => 'Scheduled WP-CLI',
		'legacy'         => 'Legacy / unclassified',
	);

	/**
	 * Determine finding area key from check_id.
	 *
	 * @param string $id Check ID.
	 * @return string
	 */
	private static function area_of( string $id ): string {
		if ( 0 === strpos( $id, 'health.' ) ) {
			return 'health';
		}
		if ( 0 === strpos( $id, 'database.' ) || 'runtime.database_advisor' === $id ) {
			return 'database';
		}
		if ( 0 === strpos( $id, 'runtime.' ) ) {
			return 'runtime';
		}
		return 'core';
	}

	/**
	 * Human title for a finding record.
	 *
	 * @param array $finding Finding row.
	 * @return string
	 */
	private static function title_of( array $finding ): string {
		$id = (string) ( $finding['check_id'] ?? '' );
		if ( 0 === strpos( $id, 'runtime.' ) ) {
			return RuntimeText::title( $id );
		}
		if ( 0 === strpos( $id, 'health.' ) ) {
			return HealthText::title( $id );
		}
		return 0 === strpos( $id, 'database.' ) ? DatabaseText::title( $id ) : CoreText::title( $id );
	}

	/**
	 * Human explanation for a finding record.
	 *
	 * @param array $finding Finding row.
	 * @return string
	 */
	private static function explanation_of( array $finding ): string {
		$id   = (string) ( $finding['check_id'] ?? '' );
		$code = (string) ( $finding['code'] ?? '' );
		if ( 0 === strpos( $id, 'health.' ) ) {
			$desc = HealthText::description( $finding );
		} elseif ( 0 === strpos( $id, 'runtime.' ) ) {
			$desc = RuntimeText::description( $finding );
		} elseif ( 0 === strpos( $id, 'database.' ) ) {
			$desc = DatabaseText::description( $finding );
		} else {
			$desc = CoreText::description( $code );
		}
		if ( '' !== $desc ) {
			return $desc;
		}
		if ( 'budget_exhausted' === $code ) {
			return __( 'The diagnostic limit was reached before this check could be verified.', 'site-internals' );
		}
		return '';
	}

	/**
	 * Status display label and UIBMS tone.
	 *
	 * @param string $status Status code.
	 * @return array{label:string,tone:string,rank:int}
	 */
	private static function status_meta( string $status ): array {
		$map = array(
			'critical'     => array(
				'label' => __( 'Critical', 'site-internals' ),
				'tone'  => 'danger',
				'rank'  => 0,
			),
			'warning'      => array(
				'label' => __( 'Needs attention', 'site-internals' ),
				'tone'  => 'warning',
				'rank'  => 1,
			),
			'optimization' => array(
				'label' => __( 'Opportunity', 'site-internals' ),
				'tone'  => 'warning',
				'rank'  => 2,
			),
			'not_verified' => array(
				'label' => __( 'Not verified', 'site-internals' ),
				'tone'  => 'danger',
				'rank'  => 3,
			),
			'restricted'   => array(
				'label' => __( 'Restricted', 'site-internals' ),
				'tone'  => 'danger',
				'rank'  => 4,
			),
			'healthy'      => array(
				'label' => __( 'Healthy', 'site-internals' ),
				'tone'  => 'success',
				'rank'  => 5,
			),
			'information'  => array(
				'label' => __( 'Information', 'site-internals' ),
				'tone'  => 'info',
				'rank'  => 6,
			),
		);
		return $map[ $status ] ?? $map['not_verified'];
	}

	/**
	 * Comparison state description.
	 *
	 * @param string $state State code.
	 * @return string
	 */
	private static function comparison_state_label( string $state ): string {
		$map = array(
			'none'         => __( 'No preceding comparable observation', 'site-internals' ),
			'changed'      => __( 'Recorded change', 'site-internals' ),
			'unchanged'    => __( 'No change among compared fields', 'site-internals' ),
			'issue'        => __( 'New observed issue', 'site-internals' ),
			'escalated'    => __( 'Observed escalation', 'site-internals' ),
			'recovery'     => __( 'Observed recovery of the compared condition', 'site-internals' ),
			'chronology'   => __( 'Source order or measurement chronology is incompatible', 'site-internals' ),
			'incompatible' => __( 'Context, method or provenance is incompatible', 'site-internals' ),
			'coverage'     => __( 'Measurement coverage or reference differs', 'site-internals' ),
			'unverified'   => __( 'Comparable evidence unavailable or incomplete', 'site-internals' ),
		);
		return $map[ $state ] ?? __( 'Not verified', 'site-internals' );
	}

	/**
	 * Build permitted checks map for cascading Area -> Check dropdowns.
	 *
	 * @return array{areas:array<string,string>,checks:array<string,array<string,string>>,jsMap:array<string,array<int,array{id:string,label:string}>>}
	 */
	private static function history_catalog(): array {
		$areas  = array();
		$checks = array();
		$js_map = array();
		foreach ( Contract::GROUPS as $area => $ids ) {
			if ( ! ModuleAccess::allows( 'view', $area ) ) {
				continue;
			}
			foreach ( $ids as $id ) {
				if ( Store::allowed( $id ) ) {
					$title                  = History::title( $id );
					$checks[ $area ][ $id ] = $title . ' (' . $id . ')';
					$js_map[ $area ][]      = array(
						'id'    => $id,
						'label' => $title . ' (' . $id . ')',
					);
				}
			}
			if ( ! empty( $checks[ $area ] ) ) {
				$areas[ $area ] = TextCatalog::get( self::AREA_LABELS[ $area ] ?? ucfirst( $area ) );
			}
		}
		return array(
			'areas'  => $areas,
			'checks' => $checks,
			'jsMap'  => $js_map,
		);
	}

	/**
	 * Render the Findings & History screen.
	 *
	 * @param array  $records Latest finding records.
	 * @param string $tab     'latest' or 'history'.
	 */
	public static function render( array $records, string $tab = 'latest' ): void {
		$tab = 'history' === $tab ? 'history' : 'latest';

		// Sort records by priority then newest first.
		usort(
			$records,
			static function ( $a, $b ) {
				$ra = self::status_meta( (string) ( $a['status'] ?? '' ) )['rank'];
				$rb = self::status_meta( (string) ( $b['status'] ?? '' ) )['rank'];
				if ( $ra !== $rb ) {
					return $ra <=> $rb;
				}
				return strcmp( (string) ( $b['measured_at'] ?? '' ), (string) ( $a['measured_at'] ?? '' ) );
			}
		);

		$total         = count( $records );
		$counts_status = array(
			'warning'      => 0,
			'not_verified' => 0,
			'healthy'      => 0,
			'information'  => 0,
		);
		$counts_area   = array(
			'core'     => array(
				'warning'      => 0,
				'not_verified' => 0,
				'healthy'      => 0,
				'information'  => 0,
				'total'        => 0,
			),
			'database' => array(
				'warning'      => 0,
				'not_verified' => 0,
				'healthy'      => 0,
				'information'  => 0,
				'total'        => 0,
			),
			'runtime'  => array(
				'warning'      => 0,
				'not_verified' => 0,
				'healthy'      => 0,
				'information'  => 0,
				'total'        => 0,
			),
			'health'   => array(
				'warning'      => 0,
				'not_verified' => 0,
				'healthy'      => 0,
				'information'  => 0,
				'total'        => 0,
			),
		);
		$priority      = array();
		$js_items      = array();
		$min_date      = '';
		$max_date      = '';

		foreach ( $records as $r ) {
			$id     = (string) ( $r['check_id'] ?? '' );
			$area   = self::area_of( $id );
			$status = (string) ( $r['status'] ?? 'information' );
			$bucket = in_array( $status, array( 'critical', 'warning', 'optimization' ), true )
				? 'warning'
				: ( in_array( $status, array( 'not_verified', 'restricted' ), true )
					? 'not_verified'
					: ( 'healthy' === $status ? 'healthy' : 'information' ) );
			++$counts_status[ $bucket ];
			++$counts_area[ $area ][ $bucket ];
			++$counts_area[ $area ]['total'];
			$at = (string) ( $r['measured_at'] ?? '' );
			if ( '' !== $at ) {
				if ( '' === $min_date || $at < $min_date ) {
					$min_date = $at;
				}
				if ( '' === $max_date || $at > $max_date ) {
					$max_date = $at;
				}
			}
			$title = self::title_of( $r );
			$ev    = json_decode( (string) ( $r['evidence'] ?? '{}' ), true );
			$ev    = is_array( $ev ) ? $ev : array();
			if ( 'warning' === $bucket || 'not_verified' === $bucket ) {
				$priority[] = array(
					'id'     => $id,
					'area'   => $area,
					'title'  => $title,
					'status' => $status,
					'date'   => '' !== $at ? DateDisplay::format( $at ) : '—',
				);
			}
			$js_items[] = array(
				'id'         => $id,
				'area'       => $area,
				'status'     => $status,
				'title'      => $title,
				'code'       => (string) ( $r['code'] ?? '' ),
				'source'     => (string) ( $r['source'] ?? '' ),
				'scope'      => (string) ( $r['scope'] ?? '' ),
				'confidence' => (string) ( $r['confidence'] ?? '' ),
				'date'       => $at,
				'evidence'   => $ev,
			);
		}

		$max_area = max( 1, $counts_area['core']['total'], $counts_area['database']['total'], $counts_area['runtime']['total'], $counts_area['health']['total'] );
		$catalog  = self::history_catalog();

		// History selection with smart default (avoids empty Legacy / 7d landing when Manual web exists).
		$areas    = $catalog['areas'];
		$area_sel = '';
		$id_sel   = '';
		$lane_sel = 'manual_web';
		$rng_sel  = 'retained';
		$hist_v   = array(
			'points'     => array(),
			'state'      => 'ok',
			'uncaptured' => false,
			'selection'  => 'ok',
			'comparison' => array(
				'state'   => 'none',
				'changes' => array(),
			),
			'before'     => null,
			'after'      => null,
		);
		$hist_cnt = 0;

		if ( $areas ) {
			$req_area = RequestInput::get( 'wpi_area', '' );
			$area_sel = is_string( $req_area ) && isset( $areas[ $req_area ] ) ? $req_area : array_keys( $areas )[0];
			$checks_a = $catalog['checks'][ $area_sel ];
			$req_id   = RequestInput::get( 'wpi_check', '' );
			$id_sel   = is_string( $req_id ) && isset( $checks_a[ $req_id ] ) ? $req_id : array_keys( $checks_a )[0];
			$lanes    = self::LANES;
			if ( ! Contract::eligible( $id_sel ) ) {
				unset( $lanes['scheduled_cron'], $lanes['scheduled_cli'] );
			}
			$req_lane       = RequestInput::get( 'wpi_lane', '' );
			$req_rng        = RequestInput::get( 'wpi_range', '' );
			$allowed_ranges = MonitoringPreferences::DISPLAY_OPTIONS['history_range']['choices'];
			$lane_sel       = is_string( $req_lane ) && isset( $lanes[ $req_lane ] ) ? $req_lane : 'manual_web';
			$rng_sel        = is_string( $req_rng ) && in_array( $req_rng, $allowed_ranges, true ) ? $req_rng : MonitoringPreferences::read()['history_range'];
			$before         = RequestInput::get( 'wpi_before', '' );
			$after          = RequestInput::get( 'wpi_after', '' );
			$b_str          = is_string( $before ) ? $before : 'invalid';
			$a_str          = is_string( $after ) ? $after : 'invalid';
			$hist_v         = Service::read( $id_sel, $lane_sel, $rng_sel, $b_str, $a_str );
			if ( 'restricted' !== $hist_v['state'] && empty( $hist_v['points'] ) && '' === $req_lane && 'legacy' !== $lane_sel ) {
				$fallback = Service::read( $id_sel, 'legacy', $rng_sel, $b_str, $a_str );
				if ( ! empty( $fallback['points'] ) ) {
					$hist_v   = $fallback;
					$lane_sel = 'legacy';
				}
			}
			// Smart-default: prefer the latest two compatible (eligible + matching method) points.
			if ( 'history' === $tab && in_array( $hist_v['comparison']['state'], array( 'none', 'chronology', 'coverage', 'unverified', 'incompatible' ), true ) && '' === $b_str && '' === $a_str && ! empty( $hist_v['points'] ) && count( $hist_v['points'] ) >= 2 ) {
				$pts   = $hist_v['points'];
				$found = false;
				$plen  = count( $pts );
				for ( $i = 0; $i < $plen && ! $found; $i++ ) {
					if ( empty( $pts[ $i ]['complete'] ) ) {
						continue;
					}
					for ( $j = $i + 1; $j < $plen; $j++ ) {
						if ( ! empty( $pts[ $j ]['complete'] ) && ( $pts[ $i ]['method'] ?? '' ) === ( $pts[ $j ]['method'] ?? '' ) && ( $pts[ $i ]['revision'] ?? 0 ) === ( $pts[ $j ]['revision'] ?? 0 ) ) {
							$comparison = Contract::compare( $pts[ $j ], $pts[ $i ] );
							if ( ! in_array( $comparison['state'], array( 'chronology', 'coverage', 'unverified', 'incompatible' ), true ) ) {
								$hist_v['before']     = $pts[ $j ];
								$hist_v['after']      = $pts[ $i ];
								$hist_v['comparison'] = $comparison;
							}
							$found = true;
							break;
						}
					}
				}
			}
			$hist_cnt = count( $hist_v['points'] ?? array() );
		}

		$state_payload = array(
			'findings'   => $js_items,
			'checksMap'  => $catalog['jsMap'],
			'areaLabels' => self::AREA_LABELS,
		);
		$latest_url    = admin_url( 'admin.php?page=wp-internals&wpi_view=findings' );
		$history_url   = admin_url( 'admin.php?page=wp-internals&wpi_view=findings&wpi_tab=history' );
		?>
		<div id="wpi-findings-redesign" data-wpi-fn-state="<?php echo esc_attr( wp_json_encode( $state_payload ) ); ?>">

			<!-- Floating Header on #f0f0f1 -->
			<header class="wpi-fn-header">
				<div>
					<div class="wpi-fn-eyebrow"><?php esc_html_e( 'Diagnostics · Findings & History', 'site-internals' ); ?></div>
					<h1 class="wpi-fn-title"><?php esc_html_e( 'Recorded Findings', 'site-internals' ); ?></h1>
					<p class="wpi-fn-sub">
						<span><?php echo esc_html( sprintf( /* translators: Latest observation count. */ __( '%d latest observations across 4 diagnostic areas', 'site-internals' ), $total ) ); ?></span>
						<?php if ( '' !== $max_date ) : ?>
							<span class="wpi-fn-badge" data-tone="muted"><?php echo esc_html( DateDisplay::format( $max_date ) ); ?></span>
						<?php endif; ?>
						<span><?php esc_html_e( 'Latest snapshot only — not a complete site assessment.', 'site-internals' ); ?></span>
					</p>
				</div>
				<div class="wpi-fn-actions">
					<button type="button" class="wpi-fn-btn" data-fn-export><?php esc_html_e( 'Export JSON', 'site-internals' ); ?></button>
					<a class="wpi-fn-btn wpi-fn-btn-accent" href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=overview' ) ); ?>"><?php esc_html_e( 'Explore diagnostics →', 'site-internals' ); ?></a>
				</div>
			</header>

			<!-- 6 Separated Clickable KPI Cards -->
			<section class="wpi-fn-kpis" aria-label="<?php esc_attr_e( 'Findings summary', 'site-internals' ); ?>">
				<button type="button" class="wpi-fn-kpi is-active" data-fn-kpi="all">
					<div class="wpi-fn-kpi-label"><span><?php esc_html_e( 'Total Findings', 'site-internals' ); ?></span><span class="wpi-fn-badge" data-tone="info"><?php esc_html_e( '4 areas', 'site-internals' ); ?></span></div>
					<div class="wpi-fn-kpi-value"><?php echo esc_html( (string) $total ); ?></div>
					<div class="wpi-fn-kpi-sub"><?php esc_html_e( 'Show all recorded', 'site-internals' ); ?></div>
					<div class="wpi-fn-kpi-bar" aria-hidden="true">
						<?php
						if ( $counts_status['warning'] ) :
							?>
							<i style="flex:<?php echo esc_attr( (string) $counts_status['warning'] ); ?>;background:var(--wpi-fn-warning);"></i><?php endif; ?>
						<?php
						if ( $counts_status['not_verified'] ) :
							?>
							<i style="flex:<?php echo esc_attr( (string) $counts_status['not_verified'] ); ?>;background:var(--wpi-fn-danger);"></i><?php endif; ?>
						<?php
						if ( $counts_status['healthy'] ) :
							?>
							<i style="flex:<?php echo esc_attr( (string) $counts_status['healthy'] ); ?>;background:var(--wpi-fn-success);"></i><?php endif; ?>
						<?php
						if ( $counts_status['information'] ) :
							?>
							<i style="flex:<?php echo esc_attr( (string) $counts_status['information'] ); ?>;background:var(--wpi-fn-info);"></i><?php endif; ?>
					</div>
				</button>
				<button type="button" class="wpi-fn-kpi" data-fn-kpi="warning">
					<div class="wpi-fn-kpi-label"><span><?php esc_html_e( 'Attention', 'site-internals' ); ?></span><span class="wpi-fn-dot" data-tone="warning"></span></div>
					<div class="wpi-fn-kpi-value"><?php echo esc_html( (string) $counts_status['warning'] ); ?></div>
					<div class="wpi-fn-kpi-sub"><?php esc_html_e( 'Needs review', 'site-internals' ); ?></div>
					<div class="wpi-fn-kpi-bar" aria-hidden="true"><i style="width:100%;background:var(--wpi-fn-warning);"></i></div>
				</button>
				<button type="button" class="wpi-fn-kpi" data-fn-kpi="not_verified">
					<div class="wpi-fn-kpi-label"><span><?php esc_html_e( 'Not Verified', 'site-internals' ); ?></span><span class="wpi-fn-dot" data-tone="danger"></span></div>
					<div class="wpi-fn-kpi-value"><?php echo esc_html( (string) $counts_status['not_verified'] ); ?></div>
					<div class="wpi-fn-kpi-sub"><?php esc_html_e( 'Unchecked items', 'site-internals' ); ?></div>
					<div class="wpi-fn-kpi-bar" aria-hidden="true"><i style="width:100%;background:var(--wpi-fn-danger);"></i></div>
				</button>
				<button type="button" class="wpi-fn-kpi" data-fn-kpi="healthy">
					<div class="wpi-fn-kpi-label"><span><?php esc_html_e( 'Healthy', 'site-internals' ); ?></span><span class="wpi-fn-dot" data-tone="success"></span></div>
					<div class="wpi-fn-kpi-value"><?php echo esc_html( (string) $counts_status['healthy'] ); ?></div>
					<div class="wpi-fn-kpi-sub"><?php esc_html_e( 'Verified passing', 'site-internals' ); ?></div>
					<div class="wpi-fn-kpi-bar" aria-hidden="true"><i style="width:100%;background:var(--wpi-fn-success);"></i></div>
				</button>
				<button type="button" class="wpi-fn-kpi" data-fn-kpi="information">
					<div class="wpi-fn-kpi-label"><span><?php esc_html_e( 'Information', 'site-internals' ); ?></span><span class="wpi-fn-dot" data-tone="info"></span></div>
					<div class="wpi-fn-kpi-value"><?php echo esc_html( (string) $counts_status['information'] ); ?></div>
					<div class="wpi-fn-kpi-sub"><?php esc_html_e( 'Baseline data', 'site-internals' ); ?></div>
					<div class="wpi-fn-kpi-bar" aria-hidden="true"><i style="width:100%;background:var(--wpi-fn-info);"></i></div>
				</button>
				<a class="wpi-fn-kpi" href="<?php echo esc_url( $history_url ); ?>">
					<div class="wpi-fn-kpi-label"><span><?php esc_html_e( 'History', 'site-internals' ); ?></span><span class="wpi-fn-badge" data-tone="muted"><?php echo esc_html( sprintf( /* translators: Observation count. */ __( '%d pts', 'site-internals' ), $hist_cnt ) ); ?></span></div>
					<div class="wpi-fn-kpi-value"><?php echo esc_html( (string) $hist_cnt ); ?></div>
					<div class="wpi-fn-kpi-sub"><?php esc_html_e( 'Compare runs →', 'site-internals' ); ?></div>
					<div class="wpi-fn-kpi-bar" aria-hidden="true"><i style="width:100%;background:var(--wpi-fn-ink);opacity:0.28;"></i></div>
				</a>
			</section>

			<?php if ( 'latest' === $tab ) : ?>
			<!-- 2-Column Analytical Summary Strip -->
			<section class="wpi-fn-summary">
				<div class="wpi-fn-card wpi-fn-pad">
					<div class="wpi-fn-card-head">
						<div>
							<h2 class="wpi-fn-card-title"><?php esc_html_e( 'Coverage by Diagnostic Area', 'site-internals' ); ?></h2>
							<p class="wpi-fn-card-sub"><?php esc_html_e( 'Click any area bar to filter the list below.', 'site-internals' ); ?></p>
						</div>
						<button type="button" class="wpi-fn-btn wpi-fn-btn-sm" data-fn-clear-area><?php esc_html_e( 'Show all', 'site-internals' ); ?></button>
					</div>
					<div class="wpi-fn-area-rows">
						<?php
						foreach ( self::AREA_LABELS as $ak => $alabel ) :
							$ca = $counts_area[ $ak ];
							?>
							<button type="button" class="wpi-fn-area-row" data-fn-area-jump="<?php echo esc_attr( $ak ); ?>">
								<span style="font-size:12px;font-weight:600;"><?php echo esc_html( $alabel ); ?></span>
								<span class="wpi-fn-area-track">
									<?php
									if ( $ca['warning'] ) :
										?>
										<span style="width:<?php echo esc_attr( sprintf( '%.1F', ( $ca['warning'] / $max_area ) * 100 ) ); ?>%;background:var(--wpi-fn-warning);"></span><?php endif; ?>
									<?php
									if ( $ca['not_verified'] ) :
										?>
										<span style="width:<?php echo esc_attr( sprintf( '%.1F', ( $ca['not_verified'] / $max_area ) * 100 ) ); ?>%;background:var(--wpi-fn-danger);"></span><?php endif; ?>
									<?php
									if ( $ca['healthy'] ) :
										?>
										<span style="width:<?php echo esc_attr( sprintf( '%.1F', ( $ca['healthy'] / $max_area ) * 100 ) ); ?>%;background:var(--wpi-fn-success);"></span><?php endif; ?>
									<?php
									if ( $ca['information'] ) :
										?>
										<span style="width:<?php echo esc_attr( sprintf( '%.1F', ( $ca['information'] / $max_area ) * 100 ) ); ?>%;background:var(--wpi-fn-info);"></span><?php endif; ?>
								</span>
								<span class="wpi-fn-mono" style="text-align:right;font-weight:700;color:var(--wpi-fn-muted);"><?php echo esc_html( $ca['total'] . ' / ' . $total ); ?></span>
							</button>
						<?php endforeach; ?>
					</div>
					<div class="wpi-fn-legend">
						<span><i class="wpi-fn-swatch" style="background:var(--wpi-fn-warning);"></i><?php echo esc_html( sprintf( /* translators: Findings needing attention. */ __( 'Attention (%d)', 'site-internals' ), $counts_status['warning'] ) ); ?></span>
						<span><i class="wpi-fn-swatch" style="background:var(--wpi-fn-danger);"></i><?php echo esc_html( sprintf( /* translators: Unverified finding count. */ __( 'Not verified (%d)', 'site-internals' ), $counts_status['not_verified'] ) ); ?></span>
						<span><i class="wpi-fn-swatch" style="background:var(--wpi-fn-success);"></i><?php echo esc_html( sprintf( /* translators: Healthy finding count. */ __( 'Healthy (%d)', 'site-internals' ), $counts_status['healthy'] ) ); ?></span>
						<span><i class="wpi-fn-swatch" style="background:var(--wpi-fn-info);"></i><?php echo esc_html( sprintf( /* translators: Informational finding count. */ __( 'Information (%d)', 'site-internals' ), $counts_status['information'] ) ); ?></span>
					</div>
				</div>

				<div class="wpi-fn-card wpi-fn-pad">
					<div class="wpi-fn-card-head">
						<div>
							<h2 class="wpi-fn-card-title"><?php esc_html_e( 'Priority Review Queue', 'site-internals' ); ?></h2>
							<p class="wpi-fn-card-sub"><?php esc_html_e( 'Jump directly to items requiring action or verification.', 'site-internals' ); ?></p>
						</div>
						<span class="wpi-fn-badge" data-tone="<?php echo $priority ? 'warning' : 'success'; ?>"><?php echo esc_html( sprintf( /* translators: Priority item count. */ __( '%d items', 'site-internals' ), count( $priority ) ) ); ?></span>
					</div>
					<div class="wpi-fn-prio-list">
						<?php if ( ! $priority ) : ?>
							<p style="margin:0;color:var(--wpi-fn-muted);font-size:12px;"><?php esc_html_e( 'No attention or unverified items recorded.', 'site-internals' ); ?></p>
						<?php else : ?>
							<?php
							foreach ( array_slice( $priority, 0, 5 ) as $pr ) :
								$pm = self::status_meta( $pr['status'] );
								?>
								<button type="button" class="wpi-fn-prio-item" data-fn-open-id="<?php echo esc_attr( $pr['id'] ); ?>">
									<div>
										<div style="font-size:12px;font-weight:700;display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
											<span class="wpi-fn-dot" data-tone="<?php echo esc_attr( $pm['tone'] ); ?>"></span>
											<?php echo esc_html( $pr['title'] ); ?>
											<span class="wpi-fn-badge" data-tone="muted"><?php echo esc_html( self::AREA_LABELS[ $pr['area'] ] ?? $pr['area'] ); ?></span>
										</div>
										<div style="font-size:11px;color:var(--wpi-fn-muted);margin-top:1px;"><code class="wpi-fn-mono"><?php echo esc_html( $pr['id'] ); ?></code> · <?php echo esc_html( $pr['date'] ); ?></div>
									</div>
									<span class="wpi-fn-badge" data-tone="<?php echo esc_attr( $pm['tone'] ); ?>"><?php esc_html_e( 'Inspect →', 'site-internals' ); ?></span>
								</button>
							<?php endforeach; ?>
						<?php endif; ?>
					</div>
				</div>
			</section>
			<?php endif; ?>

			<!-- Transparent Workspace Wrapper directly on #f0f0f1 -->
			<section class="wpi-fn-workspace" aria-label="<?php esc_attr_e( 'Findings workspace', 'site-internals' ); ?>">
				<nav class="wpi-fn-tabs" aria-label="<?php esc_attr_e( 'Findings sections', 'site-internals' ); ?>">
					<a class="wpi-fn-tab<?php echo 'latest' === $tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( $latest_url ); ?>"<?php echo 'latest' === $tab ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Latest findings', 'site-internals' ); ?> <span class="wpi-fn-tab-count" data-fn-tab-latest><?php echo esc_html( (string) $total ); ?></span></a>
					<a class="wpi-fn-tab<?php echo 'history' === $tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( $history_url ); ?>"<?php echo 'history' === $tab ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'History & changes', 'site-internals' ); ?> <span class="wpi-fn-tab-count"><?php echo esc_html( (string) $hist_cnt ); ?></span></a>
				</nav>

				<?php if ( 'latest' === $tab ) : ?>
					<div class="wpi-fn-panel">
						<div class="wpi-fn-toolbar">
							<div class="wpi-fn-pills">
								<button type="button" class="wpi-fn-pill is-active" data-fn-area-pill="all"><?php echo esc_html( sprintf( /* translators: Total finding count. */ __( 'All (%d)', 'site-internals' ), $total ) ); ?></button>
								<?php foreach ( self::AREA_LABELS as $ak => $alabel ) : ?>
									<button type="button" class="wpi-fn-pill" data-fn-area-pill="<?php echo esc_attr( $ak ); ?>"><?php echo esc_html( sprintf( '%s (%d)', $alabel, $counts_area[ $ak ]['total'] ) ); ?></button>
								<?php endforeach; ?>
							</div>
							<div class="wpi-fn-tgroup">
								<input type="search" class="wpi-fn-input" data-fn-search placeholder="<?php esc_attr_e( 'Search title, check ID, code…', 'site-internals' ); ?>">
								<select class="wpi-fn-select" data-fn-status aria-label="<?php esc_attr_e( 'Filter by status', 'site-internals' ); ?>">
									<option value="all"><?php esc_html_e( 'All statuses', 'site-internals' ); ?></option>
									<option value="warning"><?php esc_html_e( 'Needs attention', 'site-internals' ); ?></option>
									<option value="not_verified"><?php esc_html_e( 'Not verified', 'site-internals' ); ?></option>
									<option value="healthy"><?php esc_html_e( 'Healthy', 'site-internals' ); ?></option>
									<option value="information"><?php esc_html_e( 'Information', 'site-internals' ); ?></option>
								</select>
								<select class="wpi-fn-select" data-fn-sort aria-label="<?php esc_attr_e( 'Sort findings', 'site-internals' ); ?>">
									<option value="severity"><?php esc_html_e( 'Sort: Priority first', 'site-internals' ); ?></option>
									<option value="date"><?php esc_html_e( 'Sort: Newest first', 'site-internals' ); ?></option>
									<option value="area"><?php esc_html_e( 'Sort: Area', 'site-internals' ); ?></option>
									<option value="title"><?php esc_html_e( 'Sort: Title (A–Z)', 'site-internals' ); ?></option>
								</select>
								<label style="display:flex;align-items:center;gap:5px;font-size:11.5px;color:var(--wpi-fn-muted);cursor:pointer;white-space:nowrap;">
									<input type="checkbox" data-fn-group> <?php esc_html_e( 'Group by area', 'site-internals' ); ?>
								</label>
								<button type="button" class="wpi-fn-btn" data-fn-expand-all><?php esc_html_e( 'Expand all', 'site-internals' ); ?></button>
							</div>
						</div>

						<div style="display:flex;justify-content:space-between;align-items:center;font-size:11.5px;color:var(--wpi-fn-muted);flex-wrap:wrap;gap:8px;">
							<span data-fn-summary><?php echo esc_html( sprintf( /* translators: 1: Visible findings, 2: Total findings. */ __( 'Showing %1$d of %2$d recorded findings.', 'site-internals' ), $total, $total ) ); ?></span>
							<button type="button" class="wpi-fn-btn wpi-fn-btn-ghost wpi-fn-btn-sm" data-fn-reset hidden><?php esc_html_e( 'Reset filters', 'site-internals' ); ?></button>
						</div>

						<div class="wpi-fn-acc-list" data-fn-list>
							<?php
							foreach ( $records as $idx => $finding ) :
								$fid      = (string) ( $finding['check_id'] ?? '' );
								$area     = self::area_of( $fid );
								$title    = self::title_of( $finding );
								$summary  = self::explanation_of( $finding );
								$status   = (string) ( $finding['status'] ?? 'information' );
								$sm       = self::status_meta( $status );
								$open     = ( 0 === $idx );
								$date_str = ! empty( $finding['measured_at'] ) ? DateDisplay::format( (string) $finding['measured_at'] ) : '—';
								$rows     = EvidenceText::rows( $finding );
								$search   = strtolower( $title . ' ' . $fid . ' ' . ( $finding['code'] ?? '' ) . ' ' . $summary . ' ' . ( self::AREA_LABELS[ $area ] ?? '' ) );
								$hist_lnk = History::url( $area, $fid, 'manual_web' );
								?>
								<div class="wpi-fn-acc" data-fn-card="<?php echo esc_attr( $fid ); ?>" data-open="<?php echo $open ? 'true' : 'false'; ?>" data-area="<?php echo esc_attr( $area ); ?>" data-severity="<?php echo esc_attr( $status ); ?>" data-status="<?php echo esc_attr( in_array( $status, array( 'critical', 'warning', 'optimization' ), true ) ? 'warning' : ( in_array( $status, array( 'not_verified', 'restricted' ), true ) ? 'not_verified' : $status ) ); ?>" data-ts="<?php echo esc_attr( (string) ( $finding['measured_at'] ?? '' ) ); ?>" data-title="<?php echo esc_attr( strtolower( $title ) ); ?>" data-search="<?php echo esc_attr( $search ); ?>">
									<button type="button" class="wpi-fn-acc-head" data-fn-toggle>
										<span class="wpi-fn-chev">▸</span>
										<div>
											<div class="wpi-fn-acc-title">
												<?php echo esc_html( $title ); ?>
												<span class="wpi-fn-badge" data-tone="muted"><?php echo esc_html( self::AREA_LABELS[ $area ] ?? $area ); ?></span>
												<span class="wpi-fn-acc-id"><?php echo esc_html( $fid ); ?></span>
											</div>
											<?php
											if ( '' !== $summary ) :
												?>
												<div class="wpi-fn-acc-sub"><?php echo esc_html( $summary ); ?></div><?php endif; ?>
										</div>
										<div class="wpi-fn-acc-right">
											<span class="wpi-fn-badge" data-tone="<?php echo esc_attr( $sm['tone'] ); ?>"><?php echo esc_html( $sm['label'] ); ?></span>
											<span class="wpi-fn-mono" style="color:var(--wpi-fn-muted);"><?php echo esc_html( $date_str ); ?></span>
										</div>
									</button>
									<div class="wpi-fn-acc-body"<?php echo $open ? '' : ' hidden'; ?>>
										<div style="display:flex;justify-content:flex-end;align-items:center;gap:10px;flex-wrap:wrap;">
											<a class="wpi-fn-btn wpi-fn-btn-sm" href="<?php echo esc_url( $hist_lnk ); ?>"><?php esc_html_e( 'View check history →', 'site-internals' ); ?></a>
										</div>
										<?php if ( $rows ) : ?>
											<table class="wpi-fn-m-tbl">
												<tbody>
													<?php foreach ( $rows as $mrow ) : ?>
														<tr>
															<th><?php echo esc_html( $mrow[0] ); ?>
															<?php
															if ( '' !== $mrow[2] ) :
																?>
																<span class="wpi-fn-m-help"><?php echo esc_html( $mrow[2] ); ?></span><?php endif; ?></th>
															<td><?php echo esc_html( $mrow[1] ); ?></td>
														</tr>
													<?php endforeach; ?>
												</tbody>
											</table>
										<?php endif; ?>
										<dl class="wpi-fn-dev-strip">
											<div class="wpi-fn-dev-cell"><dt><?php esc_html_e( 'Check ID', 'site-internals' ); ?></dt><dd><?php echo esc_html( $fid ); ?></dd></div>
											<div class="wpi-fn-dev-cell"><dt><?php esc_html_e( 'Result Code', 'site-internals' ); ?></dt><dd><?php echo esc_html( (string) ( $finding['code'] ?? '' ) ); ?></dd></div>
											<div class="wpi-fn-dev-cell"><dt><?php esc_html_e( 'Source', 'site-internals' ); ?></dt><dd><?php echo esc_html( (string) ( $finding['source'] ?? '' ) ); ?></dd></div>
											<div class="wpi-fn-dev-cell"><dt><?php esc_html_e( 'Scope', 'site-internals' ); ?></dt><dd><?php echo esc_html( (string) ( $finding['scope'] ?? '' ) ); ?></dd></div>
											<div class="wpi-fn-dev-cell"><dt><?php esc_html_e( 'Confidence', 'site-internals' ); ?></dt><dd><?php echo esc_html( (string) ( $finding['confidence'] ?? '' ) ); ?></dd></div>
										</dl>
										<div class="wpi-fn-json-box">
											<div class="wpi-fn-json-head">
												<span><?php esc_html_e( 'Developer Evidence JSON', 'site-internals' ); ?></span>
												<div class="wpi-fn-json-actions">
													<button type="button" class="wpi-fn-json-btn is-active" data-fn-jmode="pretty" data-fid="<?php echo esc_attr( $fid ); ?>"><?php esc_html_e( 'Pretty', 'site-internals' ); ?></button>
													<button type="button" class="wpi-fn-json-btn" data-fn-jmode="compact" data-fid="<?php echo esc_attr( $fid ); ?>"><?php esc_html_e( 'Compact', 'site-internals' ); ?></button>
													<button type="button" class="wpi-fn-json-btn" data-fn-jcopy="<?php echo esc_attr( $fid ); ?>"><?php esc_html_e( 'Copy', 'site-internals' ); ?></button>
												</div>
											</div>
											<pre class="wpi-fn-json-pre" data-fn-jpre="<?php echo esc_attr( $fid ); ?>"><?php echo esc_html( (string) ( $finding['evidence'] ?? '{}' ) ); ?></pre>
										</div>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
						<div class="wpi-fn-card wpi-fn-pad" data-fn-empty hidden style="text-align:center;color:var(--wpi-fn-muted);">
							<?php esc_html_e( 'No findings match your current filters.', 'site-internals' ); ?>
						</div>
					</div>
				<?php else : ?>
					<!-- TAB 2: HISTORY & CHANGES -->
					<?php self::render_history_tab( $catalog, $area_sel, $id_sel, $lane_sel, $rng_sel, $hist_v ); ?>
				<?php endif; ?>
			</section>

			<div class="wpi-fn-toast" data-fn-toast hidden role="status"></div>
		</div>
		<?php
	}

	/**
	 * Render redesigned History & changes tab.
	 *
	 * @param array  $catalog Catalog arrays.
	 * @param string $area    Selected area.
	 * @param string $id      Selected check ID.
	 * @param string $lane    Selected lane.
	 * @param string $range   Selected period.
	 * @param array  $v       Service::read() result.
	 */
	private static function render_history_tab( array $catalog, string $area, string $id, string $lane, string $range, array $v ): void {
		$areas  = $catalog['areas'];
		$points = $v['points'] ?? array();
		if ( ! $areas ) {
			echo '<div class="wpi-fn-card wpi-fn-pad"><p style="margin:0;color:var(--wpi-fn-muted);">' . esc_html__( 'No permitted diagnostic areas for history.', 'site-internals' ) . '</p></div>';
			return;
		}
		$checks  = $catalog['checks'][ $area ] ?? array();
		$metrics = Contract::trend_metrics( $id );
		$metric  = RequestInput::get( 'wpi_metric', '' );
		$metric  = in_array( $metric, $metrics, true ) ? $metric : '';
		$lanes   = self::LANES;
		if ( ! Contract::eligible( $id ) ) {
			unset( $lanes['scheduled_cron'], $lanes['scheduled_cli'] );
		}
		?>
		<div class="wpi-fn-panel">
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="wpi-fn-h-bar">
				<input type="hidden" name="page" value="wp-internals">
				<input type="hidden" name="wpi_view" value="findings">
				<input type="hidden" name="wpi_tab" value="history">
				<div class="wpi-fn-field">
					<label for="wpi-fn-h-area"><?php esc_html_e( 'Diagnostic area', 'site-internals' ); ?></label>
					<select id="wpi-fn-h-area" name="wpi_area" class="wpi-fn-select" data-fn-h-area>
						<?php foreach ( $areas as $k => $label ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>"<?php selected( $area, $k ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="wpi-fn-field">
					<label for="wpi-fn-h-check"><?php esc_html_e( 'Recorded check', 'site-internals' ); ?></label>
					<select id="wpi-fn-h-check" name="wpi_check" class="wpi-fn-select" data-fn-h-check>
						<?php foreach ( $checks as $k => $label ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>"<?php selected( $id, $k ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="wpi-fn-field">
					<label for="wpi-fn-h-lane"><?php esc_html_e( 'Execution context', 'site-internals' ); ?></label>
					<select id="wpi-fn-h-lane" name="wpi_lane" class="wpi-fn-select">
						<?php foreach ( $lanes as $k => $label ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>"<?php selected( $lane, $k ); ?>><?php echo esc_html( TextCatalog::get( $label ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="wpi-fn-field">
					<label for="wpi-fn-h-range"><?php esc_html_e( 'Period', 'site-internals' ); ?></label>
					<select id="wpi-fn-h-range" name="wpi_range" class="wpi-fn-select">
						<?php foreach ( MonitoringPreferences::HISTORY_RANGE_LABELS as $k => $label ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>"<?php selected( $range, $k ); ?>><?php echo esc_html( TextCatalog::get( $label ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<button type="submit" class="wpi-fn-btn wpi-fn-btn-accent"><?php esc_html_e( 'Apply', 'site-internals' ); ?></button>
			</form>

			<?php
			$warnings = array();
			if ( 'restricted' === $v['state'] ) {
				$warnings[] = __( 'Some historical storage or evidence is unavailable. The history may be incomplete.', 'site-internals' );
			}
			if ( $v['uncaptured'] ) {
				$warnings[] = __( 'Some observations lack comparison provenance or a matching record.', 'site-internals' );
			}
			if ( 'unavailable' === $v['selection'] ) {
				$warnings[] = __( 'The selected observations are unavailable for this period and context.', 'site-internals' );
			}
			if ( 'database' === $area && $points ) {
				$warnings[] = __( 'Database sizes are metadata estimates and bounded samples, not disk usage or full inventories.', 'site-internals' );
			}
			if ( 'runtime' === $area && $points ) {
				$warnings[] = __( 'PHP settings apply to the recorded execution context. Lifecycle assessments can change over time.', 'site-internals' );
			}
			if ( $warnings ) {
				echo '<div class="wpi-fn-compat" data-tone="warning" role="status">' . esc_html( implode( ' ', $warnings ) ) . '</div>';
			}
			?>
			<?php if ( ! $points ) : ?>
				<div class="wpi-fn-card wpi-fn-pad">
					<h3 class="wpi-fn-card-title"><?php esc_html_e( 'No retained observations in this selection', 'site-internals' ); ?></h3>
					<p style="margin:6px 0 0;color:var(--wpi-fn-muted);font-size:12.5px;"><?php esc_html_e( 'Try another execution context (for example Manual web or Legacy / unclassified) or period. Missing history is not a healthy result.', 'site-internals' ); ?></p>
				</div>
				<?php
			else :
				$comp_state = (string) ( $v['comparison']['state'] ?? 'none' );
				$compat_ok  = in_array( $comp_state, array( 'unchanged', 'changed', 'recovery', 'issue', 'escalated' ), true );
				$before     = $v['before'] ?? null;
				$after      = $v['after'] ?? null;
				$changes    = $v['comparison']['changes'] ?? array();
				?>
				<div class="wpi-fn-compat" data-tone="<?php echo $compat_ok ? 'success' : 'warning'; ?>">
					<div><strong><?php echo esc_html( self::comparison_state_label( $comp_state ) ); ?></strong> — <?php esc_html_e( 'Changes describe selected observations only, not causes or continuous monitoring.', 'site-internals' ); ?></div>
					<span class="wpi-fn-badge" data-tone="<?php echo $compat_ok ? 'success' : 'warning'; ?>"><?php echo esc_html( $compat_ok ? __( 'Comparable', 'site-internals' ) : __( 'Review provenance', 'site-internals' ) ); ?></span>
				</div>

				<div class="wpi-fn-card wpi-fn-pad" style="display:grid;gap:12px;">
					<div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
						<h3 class="wpi-fn-card-title"><?php echo esc_html( History::title( $id ) . ' — ' . __( 'Recorded comparison', 'site-internals' ) ); ?></h3>
						<?php if ( count( $points ) > 1 ) : ?>
							<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="wpi-fn-tgroup" style="margin:0;">
								<input type="hidden" name="page" value="wp-internals">
								<input type="hidden" name="wpi_view" value="findings">
								<input type="hidden" name="wpi_tab" value="history">
								<input type="hidden" name="wpi_area" value="<?php echo esc_attr( $area ); ?>">
								<input type="hidden" name="wpi_check" value="<?php echo esc_attr( $id ); ?>">
								<input type="hidden" name="wpi_lane" value="<?php echo esc_attr( $lane ); ?>">
								<input type="hidden" name="wpi_range" value="<?php echo esc_attr( $range ); ?>">
								<input type="hidden" name="wpi_metric" value="<?php echo esc_attr( $metric ); ?>">
								<select name="wpi_before" class="wpi-fn-select is-sm" data-fn-h-before aria-label="<?php esc_attr_e( 'Earlier observation', 'site-internals' ); ?>">
									<?php foreach ( $points as $p ) : ?>
										<option value="<?php echo esc_attr( (string) $p['run'] ); ?>"<?php selected( $before['run'] ?? '', $p['run'] ); ?>><?php echo esc_html( DateDisplay::format( (string) $p['finding']['measured_at'] ) . ' · ' . substr( (string) $p['run'], 0, 8 ) ); ?></option>
									<?php endforeach; ?>
								</select>
								<button type="button" class="wpi-fn-btn wpi-fn-btn-sm" data-fn-h-swap title="<?php esc_attr_e( 'Swap observations', 'site-internals' ); ?>">⇄</button>
								<select name="wpi_after" class="wpi-fn-select is-sm" data-fn-h-after aria-label="<?php esc_attr_e( 'Later observation', 'site-internals' ); ?>">
									<?php foreach ( $points as $p ) : ?>
										<option value="<?php echo esc_attr( (string) $p['run'] ); ?>"<?php selected( $after['run'] ?? '', $p['run'] ); ?>><?php echo esc_html( DateDisplay::format( (string) $p['finding']['measured_at'] ) . ' · ' . substr( (string) $p['run'], 0, 8 ) ); ?></option>
									<?php endforeach; ?>
								</select>
								<button type="submit" class="wpi-fn-btn wpi-fn-btn-sm"><?php esc_html_e( 'Compare', 'site-internals' ); ?></button>
							</form>
						<?php endif; ?>
					</div>

					<?php if ( $after ) : ?>
						<div class="wpi-fn-pair-grid">
							<?php
							foreach ( array_filter(
								array(
									__( 'Earlier observation', 'site-internals' ) => $before,
									__( 'Later observation', 'site-internals' )   => $after,
								)
							) as $lbl => $obs ) :
								$osm = self::status_meta( (string) ( $obs['finding']['status'] ?? '' ) );
								?>
								<div class="wpi-fn-obs-card">
									<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
										<span style="font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:var(--wpi-fn-muted);"><?php echo esc_html( $lbl ); ?></span>
										<code class="wpi-fn-mono"><?php echo esc_html( substr( (string) $obs['run'], 0, 8 ) ); ?></code>
									</div>
									<div style="font-size:13.5px;font-weight:700;"><?php echo esc_html( DateDisplay::format( (string) $obs['finding']['measured_at'] ) ); ?></div>
									<div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
										<span class="wpi-fn-badge" data-tone="<?php echo esc_attr( $osm['tone'] ); ?>"><?php echo esc_html( $osm['label'] ); ?></span>
										<span class="wpi-fn-badge" data-tone="muted"><?php echo esc_html( (string) ( $obs['method'] ?? 'unknown' ) ); ?></span>
										<span class="wpi-fn-badge" data-tone="<?php echo ! empty( $obs['complete'] ) ? 'success' : 'warning'; ?>"><?php echo esc_html( ! empty( $obs['complete'] ) ? __( 'Eligible', 'site-internals' ) : __( 'Incomplete', 'site-internals' ) ); ?></span>
									</div>
									<?php History::recorded_evidence( $obs ); ?>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<?php if ( $metrics && count( $points ) > 1 ) : ?>
						<form method="get" class="wpi-fn-field" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
							<input type="hidden" name="page" value="wp-internals">
							<input type="hidden" name="wpi_view" value="findings">
							<input type="hidden" name="wpi_tab" value="history">
							<input type="hidden" name="wpi_area" value="<?php echo esc_attr( $area ); ?>">
							<input type="hidden" name="wpi_check" value="<?php echo esc_attr( $id ); ?>">
							<input type="hidden" name="wpi_lane" value="<?php echo esc_attr( $lane ); ?>">
							<input type="hidden" name="wpi_range" value="<?php echo esc_attr( $range ); ?>">
							<?php if ( $before && $after ) : ?>
								<input type="hidden" name="wpi_before" value="<?php echo esc_attr( $before['run'] ); ?>">
								<input type="hidden" name="wpi_after" value="<?php echo esc_attr( $after['run'] ); ?>">
							<?php endif; ?>
							<div>
								<label for="wpi-fn-metric"><?php esc_html_e( 'Trend metric', 'site-internals' ); ?></label>
								<select class="wpi-fn-select is-sm" name="wpi_metric" id="wpi-fn-metric">
									<option value=""><?php esc_html_e( 'No chart', 'site-internals' ); ?></option>
									<?php foreach ( $metrics as $key ) : ?>
										<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $metric, $key ); ?>><?php echo esc_html( History::label( $key, $points[0]['finding'] ) ); ?></option>
									<?php endforeach; ?>
								</select>
								<button type="submit" class="wpi-fn-btn wpi-fn-btn-sm"><?php esc_html_e( 'Apply', 'site-internals' ); ?></button>
							</div>
						</form>
						<?php History::trend( $points, $metric ); ?>
					<?php endif; ?>

					<?php if ( $changes ) : ?>
						<div class="wpi-fn-tbl-wrap" style="box-shadow:none;">
							<table class="wpi-fn-tbl">
								<thead><tr><th><?php esc_html_e( 'Field', 'site-internals' ); ?></th><th><?php esc_html_e( 'Earlier', 'site-internals' ); ?></th><th><?php esc_html_e( 'Later', 'site-internals' ); ?></th><th><?php esc_html_e( 'Change', 'site-internals' ); ?></th></tr></thead>
								<tbody>
									<?php
									foreach ( $changes as $c ) :
										$chg = ! empty( $c['changed'] );
										?>
										<tr class="<?php echo $chg ? 'is-diff' : ''; ?>">
											<td><strong><?php echo esc_html( History::label( $c['key'], $after['finding'] ) ); ?></strong></td>
											<td class="wpi-fn-mono"><?php echo esc_html( History::value( $c['key'], $c['before'], $before['finding'] ) ); ?></td>
											<td class="wpi-fn-mono"><?php echo esc_html( History::value( $c['key'], $c['after'], $after['finding'] ) ); ?></td>
											<td><span class="wpi-fn-badge" data-tone="<?php echo $chg ? 'warning' : 'muted'; ?>"><?php echo esc_html( History::delta( $c ) ); ?></span></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					<?php endif; ?>
				</div>

				<div>
					<div class="wpi-fn-group-head">
						<span><?php esc_html_e( 'Retained Timeline', 'site-internals' ); ?></span>
						<span><?php echo esc_html( sprintf( /* translators: Recorded observation count. */ __( '%d observations', 'site-internals' ), count( $points ) ) ); ?></span>
					</div>
					<div class="wpi-fn-tbl-wrap">
						<table class="wpi-fn-tbl">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Recorded', 'site-internals' ); ?></th>
									<th class="wpi-fn-hide-sm"><?php esc_html_e( 'Hash', 'site-internals' ); ?></th>
									<th><?php esc_html_e( 'Status', 'site-internals' ); ?></th>
									<th class="wpi-fn-hide-sm"><?php esc_html_e( 'Context', 'site-internals' ); ?></th>
									<th class="wpi-fn-hide-sm"><?php esc_html_e( 'Method', 'site-internals' ); ?></th>
									<th><?php esc_html_e( 'Eligibility', 'site-internals' ); ?></th>
									<th style="text-align:right;"><?php esc_html_e( 'Compare', 'site-internals' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php
								foreach ( $points as $p ) :
									$psm = self::status_meta( (string) ( $p['finding']['status'] ?? '' ) );
									?>
									<tr>
										<td class="wpi-fn-mono"><?php echo esc_html( DateDisplay::format( (string) $p['finding']['measured_at'] ) ); ?></td>
										<td class="wpi-fn-hide-sm"><code class="wpi-fn-mono"><?php echo esc_html( substr( (string) $p['run'], 0, 8 ) ); ?></code></td>
										<td><span class="wpi-fn-badge" data-tone="<?php echo esc_attr( $psm['tone'] ); ?>"><?php echo esc_html( $psm['label'] ); ?></span></td>
										<td class="wpi-fn-hide-sm"><?php echo esc_html( TextCatalog::get( self::LANES[ $p['lane'] ] ?? $p['lane'] ) ); ?></td>
										<td class="wpi-fn-hide-sm wpi-fn-mono"><?php echo esc_html( (string) ( $p['method'] ?? 'unknown' ) ); ?></td>
										<td><span class="wpi-fn-badge" data-tone="<?php echo ! empty( $p['complete'] ) ? 'success' : 'warning'; ?>"><?php echo esc_html( ! empty( $p['complete'] ) ? __( 'Eligible', 'site-internals' ) : __( 'Incomplete', 'site-internals' ) ); ?></span></td>
										<td style="text-align:right;white-space:nowrap;">
											<?php if ( count( $points ) > 1 ) : ?>
												<button type="button" class="wpi-fn-btn wpi-fn-btn-sm" data-fn-set-before="<?php echo esc_attr( (string) $p['run'] ); ?>"><?php esc_html_e( 'Earlier', 'site-internals' ); ?></button>
												<button type="button" class="wpi-fn-btn wpi-fn-btn-sm" data-fn-set-after="<?php echo esc_attr( (string) $p['run'] ); ?>"><?php esc_html_e( 'Later', 'site-internals' ); ?></button>
												<?php
											else :
												?>
												—<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
