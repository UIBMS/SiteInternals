<?php
/**
 * Session-only Web Server comparisons.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

use UIBMS\WPInternals\Diagnostics\DatabasePerformance;
use UIBMS\WPInternals\Diagnostics\PhpPerformance;
use UIBMS\WPInternals\Diagnostics\WebServer as Collector;
use UIBMS\WPInternals\Support\RequestInput;
use UIBMS\WPInternals\Monitoring\PhpStats;

defined( 'ABSPATH' ) || exit;

/** One authorized observation per request. History is kept only in the mounted workspace. */
final class WebHistory {
	/** Values are always scoped, even when the administrator changes the comparison. */
	private static function labels(): array {
		$labels = array(
			'rate'        => __( 'Requests/s · server', 'site-internals' ),
			'active'      => __( 'Connections · server', 'site-internals' ),
			'busy'        => __( 'Busy workers · server', 'site-internals' ),
			'requests'    => __( 'Requests · site 15 min', 'site-internals' ),
			'p95_ms'      => __( 'P95 ms · site 15 min', 'site-internals' ),
			'upstream_ms' => __( 'Upstream mean ms · site 15 min', 'site-internals' ),
			'hit_ratio'   => __( 'Cache hits % · site 15 min', 'site-internals' ),
			'error_rate'  => __( '5xx % · site 15 min', 'site-internals' ),
			'timeouts'    => __( 'Timeouts · site 15 min', 'site-internals' ),
		);
		if ( ModuleAccess::allows( 'view', 'runtime' ) ) {
			if ( 'fpm-fcgi' === PHP_SAPI && function_exists( 'fpm_get_status' ) ) {
				$labels['fpm_active'] = __( 'Active PHP-FPM workers · pool', 'site-internals' );
				$labels['fpm_queue']  = __( 'PHP-FPM queue · pool', 'site-internals' );
			}
			$labels['op_hits']    = __( 'OPcache hits % · PHP instance', 'site-internals' );
		}
		if ( ModuleAccess::allows( 'view', 'database' ) ) {
			$labels['db_ms']   = __( 'Database ping ms · connection', 'site-internals' );
			$labels['threads'] = __( 'Running threads · DB server', 'site-internals' );
			$labels['queries'] = __( 'Queries · admin request so far', 'site-internals' );
		}
		if ( ModuleAccess::allows( 'view', 'core' ) ) {
			$labels['wp_ms'] = __( 'WordPress elapsed ms · admin request', 'site-internals' );
		}
		return $labels;
	}

	/** AJAX POST called only through authenticated Navigation::serve(). */
	public static function observe(): void {
		if ( ! ModuleAccess::allows( 'view', 'web_server' ) || ! ModuleAccess::allows( 'post', 'web_server.observe' )
			|| ! current_user_can( 'manage_options' ) || ! current_user_can( 'view_site_health_checks' )
			|| ( is_multisite() && ! is_super_admin() ) || ! RequestInput::check_post_nonce( 'wpi_ws_observe', 'wpi_ws_nonce' ) ) {
			wp_send_json_error( array( 'code' => 'restricted' ), 403 );
			return;
		}
		require_once dirname( __DIR__ ) . '/Monitoring/class-phpstats.php';
		PhpStats::exclude_current();
		$labels = self::labels();
		$values = array();
		$start  = RequestInput::number( 'REQUEST_TIME_FLOAT' );
		if ( isset( $labels['wp_ms'] ) && null !== $start && $start > 0 ) {
			$values['wp_ms'] = ( microtime( true ) - $start ) * 1000;
		}
		if ( isset( $labels['queries'] ) && function_exists( 'get_num_queries' ) ) {
			$values['queries'] = get_num_queries();
		}
		require_once dirname( __DIR__ ) . '/Diagnostics/class-webserver.php';
		try {
			list( , $data ) = Collector::snapshot( true );
			$values        += array_intersect_key( $data, $labels );
		} catch ( \Throwable $exception ) {
			// Do not retain partial results from the failed layer.
			unset( $data );
		}
		if ( isset( $labels['op_hits'] ) ) {
			try {
				require_once dirname( __DIR__ ) . '/Diagnostics/class-phpperformance.php';
				$php                  = PhpPerformance::collect( false );
				if ( isset( $labels['fpm_active'] ) ) {
					$values['fpm_active'] = $php['active'] ?? null;
					$values['fpm_queue']  = $php['queue'] ?? null;
				}
				$values['op_hits']    = $php['op_hits'] ?? null;
			} catch ( \Throwable $exception ) {
				unset( $values['fpm_active'], $values['fpm_queue'], $values['op_hits'] );
			}
		}
		if ( isset( $labels['db_ms'] ) ) {
			try {
				global $wpdb;
				require_once dirname( __DIR__ ) . '/Diagnostics/class-databaseperformance.php';
				$db                = DatabasePerformance::collect( $wpdb );
				$values['db_ms']   = $db['latency_ms'] ?? null;
				$values['threads'] = $db['status']['threads_running'] ?? null;
			} catch ( \Throwable $exception ) {
				unset( $values['db_ms'], $values['threads'] );
			}
		}
		$numbers = array();
		foreach ( array_intersect_key( $values, $labels ) as $key => $value ) {
			if ( is_string( $value ) && preg_match( '/^([0-9.]+)%$/D', $value, $match ) ) {
				$value = $match[1];
			}
			if ( is_numeric( $value ) && is_finite( (float) $value ) && $value >= 0 ) {
				$numbers[ $key ] = round( (float) $value, 3 );
			}
		}
		wp_send_json_success(
			array(
				'version' => Menu::VERSION,
				'time'    => time(),
				'values'  => (object) $numbers,
				'keys'    => array_keys( $labels ),
			)
		);
	}

	/** New category uses the same workspace and disclosure controls as the other views. */
	public static function pane(): void {
		$labels = self::labels();
		?>
		<div class="ws-pane" data-ws-pane="8" hidden>
			<div class="box ws-bar pane ws-check">
				<div><h3><?php esc_html_e( 'Performance history', 'site-internals' ); ?></h3>
					<small><?php esc_html_e( 'Up to 12 samples · once per minute while this tab is visible', 'site-internals' ); ?></small>
				</div>
				<div class="tools">
					<button type="button" data-ws-clear disabled><?php esc_html_e( 'Clear', 'site-internals' ); ?></button>
					<button type="button" class="ws-primary" data-ws-record="<?php echo esc_attr( wp_create_nonce( 'wpi_ws_observe' ) ); ?>"
						data-start="<?php esc_attr_e( 'Start comparison', 'site-internals' ); ?>" data-stop="<?php esc_attr_e( 'Stop comparison', 'site-internals' ); ?>"
						data-confirm="<?php esc_attr_e( 'Only proceed with permission to read shared server, PHP pool and database counters. Sample available layers once per minute? This replaces server monitoring. The request-rate baseline expires after 15 minutes.', 'site-internals' ); ?>"
						data-stopped="<?php esc_attr_e( 'Comparison stopped. Readings stay here until you clear them or leave Web Server.', 'site-internals' ); ?>"
						data-live="<?php esc_attr_e( 'Comparing layers · last sample', 'site-internals' ); ?>"
						data-working="<?php esc_attr_e( 'Collecting readings…', 'site-internals' ); ?>"
						data-error="<?php esc_attr_e( 'Sampling stopped. Refresh this page to check access.', 'site-internals' ); ?>"><?php esc_html_e( 'Start comparison', 'site-internals' ); ?></button>
				</div>
			</div>
			<div class="note" role="status" data-ws-session><?php esc_html_e( 'Start a comparison to see which readings change together. Leaving Web Server clears this history.', 'site-internals' ); ?></div>
			<div class="ws-grid">
				<?php foreach ( array( __( 'First reading', 'site-internals' ), __( 'Second reading', 'site-internals' ) ) as $position => $label ) : ?>
					<div class="kpi">
						<label for="ws-series-<?php echo esc_attr( $position ); ?>"><?php echo esc_html( $label ); ?></label>
						<select id="ws-series-<?php echo esc_attr( $position ); ?>" data-ws-metric>
							<?php foreach ( $labels as $key => $name ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php echo ( $position ? 'hit_ratio' : 'p95_ms' ) === $key ? 'selected' : ''; ?>><?php echo esc_html( $name ); ?></option>
							<?php endforeach; ?>
						</select>
						<b data-ws-latest>—</b><div class="ws-bars" aria-hidden="true" hidden></div>
					</div>
				<?php endforeach; ?>
			</div>
			<details class="entry" open><summary><?php esc_html_e( 'Changes between samples', 'site-internals' ); ?><span class="ws-chips"><em data-ws-count>0 / 12</em></span></summary>
				<div class="cards">
					<?php foreach ( array( __( 'Same direction', 'site-internals' ), __( 'Opposite directions', 'site-internals' ), __( 'One or both unchanged', 'site-internals' ) ) as $title ) : ?>
						<div class="reading"><span><?php echo esc_html( $title ); ?></span><b data-ws-movement>—</b></div>
					<?php endforeach; ?>
				</div>
				<div class="chart note"><?php esc_html_e( 'Each graph uses its own scale. Counts compare consecutive minutes with both readings. Overlapping 15-minute windows and shared services can move together for unrelated reasons.', 'site-internals' ); ?></div>
			</details>
			<details class="entry" open><summary><?php esc_html_e( 'Sample history', 'site-internals' ); ?></summary>
				<table class="ws-samples"><thead><tr><th scope="col">UTC</th><th scope="col" data-ws-heading></th><th scope="col" data-ws-heading></th></tr></thead><tbody></tbody></table>
			</details>
			<details class="entry"><summary><?php esc_html_e( 'Latest readings', 'site-internals' ); ?></summary>
				<div class="cards">
					<?php foreach ( $labels as $key => $name ) : ?>
						<div class="reading" data-ws-reading="<?php echo esc_attr( $key ); ?>" hidden><span><?php echo esc_html( $name ); ?></span><b></b></div>
					<?php endforeach; ?>
				</div>
				<div class="note chart"><?php esc_html_e( 'WordPress time and query count cover this admin request before the probes. Database latency measures SELECT 1. No public connection check is run.', 'site-internals' ); ?></div>
				<details class="missing" data-ws-absent hidden><summary><?php esc_html_e( 'Unavailable readings', 'site-internals' ); ?></summary><div></div></details>
			</details>
		</div>
		<?php
	}
}
