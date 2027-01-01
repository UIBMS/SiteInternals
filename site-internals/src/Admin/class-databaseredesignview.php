<?php
/**
 * Redesigned Database view renderer matching database-page-redesign.html.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

use UIBMS\WPInternals\Support\DatabaseRouting;

require_once dirname( __DIR__ ) . '/Support/class-databaserouting.php';

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-datedisplay.php';
require_once __DIR__ . '/class-databasetext.php';
require_once __DIR__ . '/class-databasetaskmanager.php';
require_once __DIR__ . '/class-databasecontroller.php';
require_once __DIR__ . '/class-monitoringpreferences.php';
require_once dirname( __DIR__ ) . '/Diagnostics/class-databaseexplorer.php';

use UIBMS\WPInternals\Diagnostics\DatabaseExplorer;

/**
 * Renders the cohesive 5-tab UIBMS Database workspace with no <script> tags
 * inside #wpi-dashboard (preserves navigation.js fragment admission).
 */
final class DatabaseRedesignView {

	/**
	 * Render the Database screen.
	 *
	 * @param array $findings Recorded database findings from the diagnostic store.
	 */
	public static function render( array $findings = array() ): void {
		global $wpdb;
		$allowed     = DatabaseExplorer::permitted();
		$monitor     = $allowed && DatabaseRouting::standard( $wpdb );
		$can_edit    = $allowed && ModuleAccess::allows( 'section', 'database.maintenance' );
		$maintenance = $can_edit && DatabaseRouting::maintenance( $wpdb );
		$partial     = true;
		$tables      = $allowed ? DatabaseExplorer::tables( $wpdb, $partial ) : array();
		$snap        = $allowed ? DatabaseExplorer::server_snapshot( $wpdb ) : array();
		$counts      = $allowed ? DatabaseExplorer::exact_counts( $wpdb, 5 ) : array();
		$auto        = $allowed ? DatabaseExplorer::autoload_options(
			$wpdb,
			array(
				'limit' => 60,
				'sort'  => 'size',
			)
		) : array( 'items' => array() );
		$history     = $allowed ? DatabaseExplorer::combined_history() : array();

		$core_bytes   = 0;
		$plugin_bytes = 0;
		$core_count   = 0;
		$plugin_count = 0;
		$opt_bytes    = null;
		$opt_free     = null;
		$non_innodb   = 0;
		$non_utf8     = 0;
		$collations   = array();

		foreach ( $tables as $t ) {
			if ( 'core' === $t['type'] ) {
				$core_bytes += (int) $t['total'];
				++$core_count;
				if ( 'options' === $t['short'] ) {
					$opt_bytes = $t['total'];
					$opt_free  = $t['free'];
				}
			} else {
				$plugin_bytes += (int) $t['total'];
				++$plugin_count;
			}
			if ( 0 !== strcasecmp( (string) $t['engine'], 'InnoDB' ) ) {
				++$non_innodb;
			}
			if ( 0 !== stripos( (string) $t['collation'], 'utf8mb4_' ) ) {
				++$non_utf8;
			}
			$collations[ strtolower( (string) $t['collation'] ) ] = true;
		}

		$checks = array();
		foreach ( $findings as $f ) {
			$ev = json_decode( (string) ( $f['evidence'] ?? '{}' ), true );
			$ev = is_array( $ev ) ? $ev : array();
			$id = (string) ( $f['check_id'] ?? '' );
			// Replace cryptic raw bitmask with readable autoload values in UI evidence view.
			if ( 'database.options' === $id && isset( $snap['autoload_values'] ) ) {
				unset( $ev['autoload_selection_mask'] );
				$ev['active_autoload_values'] = $snap['autoload_values'];
			}
			$status   = (string) ( $f['status'] ?? 'information' );
			$checks[] = array(
				'id'         => $id,
				'title'      => DatabaseText::title( $id ),
				'status'     => $status,
				'tone'       => 'optimization' === $status ? 'warning' : ( in_array( $status, array( 'restricted', 'not_verified' ), true ) ? 'danger' : 'info' ),
				'badge'      => 'optimization' === $status ? __( 'Opportunity', 'site-internals' ) : ( 'information' === $status ? __( 'Info', 'site-internals' ) : ucfirst( str_replace( '_', ' ', $status ) ) ),
				'summary'    => DatabaseText::description( $f ),
				'code'       => (string) ( $f['code'] ?? '' ),
				'source'     => (string) ( $f['source'] ?? 'wordpress_database' ),
				'confidence' => (string) ( $f['confidence'] ?? 'limited' ),
				'scope'      => ! empty( $ev['limit_reached'] ) ? __( 'Sampled (256 rows)', 'site-internals' ) : __( 'Recorded check', 'site-internals' ),
				'time'       => ! empty( $f['measured_at'] ) ? DateDisplay::format( (string) $f['measured_at'] ) : '—',
				'evidence'   => $ev,
			);
		}

		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		if ( ! is_string( $host ) || '' === $host ) {
			$host = 'this site';
		}

		$partial       = $partial || ! $core_count || null === $opt_bytes;
		$inventory     = $tables ? __( 'Partial inventory', 'site-internals' ) : __( 'Metadata unavailable', 'site-internals' );
		$state_payload = array(
			'partial'      => $partial,
			'tables'       => $tables,
			'snapshot'     => $snap,
			'counts'       => $counts,
			'autoload'     => $auto['items'] ?? array(),
			'history'      => $history,
			'checks'       => $checks,
			'host'         => $host,
			'coreBytes'    => $core_bytes,
			'pluginBytes'  => $plugin_bytes,
			'coreCount'    => $core_count,
			'pluginCount'  => $plugin_count,
			'optionsBytes' => $opt_bytes,
			'optionsFree'  => $opt_free,
			'nonInnodb'    => $non_innodb,
			'nonUtf8'      => $non_utf8,
			'collationCnt' => count( $collations ),
		);

		$chart_samples = ( $allowed ? MonitoringPreferences::read() : MonitoringPreferences::defaults() )['database_chart_samples'];
		$endpoint      = admin_url( 'admin.php?page=wp-internals&wpi_view=database' );
		$obs_nonce     = $monitor && function_exists( 'wp_create_nonce' ) ? wp_create_nonce( DatabaseTaskManager::NONCE ) : '';
		$act_nonce     = $allowed && function_exists( 'wp_create_nonce' ) ? wp_create_nonce( DatabaseController::NONCE_ACTION ) : '';
		$opt_pct       = ! $partial && $core_bytes > 0 ? round( ( $opt_bytes / $core_bytes ) * 100 ) : 0;
		$autoload_b    = $counts['autoload_bytes'] ?? null;
		$autoload_pct  = min( 100, (int) round( ( (int) $autoload_b / 819200 ) * 100 ) );
		$clean_total   = $counts['total_cleanable'] ?? null;
		$ping_label    = isset( $snap['ping_ms'] ) && null !== $snap['ping_ms'] ? number_format_i18n( (float) $snap['ping_ms'], 3 ) . ' ms' : '—';
		$bp_label      = isset( $snap['buffer_pool_bytes'] ) && null !== $snap['buffer_pool_bytes'] ? size_format( (float) $snap['buffer_pool_bytes'], 1 ) : '—';
		$latest_time   = '';
		foreach ( $findings as $finding ) {
			$stamp = $finding['measured_at'] ?? '';
			if ( is_string( $stamp ) && preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $stamp ) && $stamp > $latest_time ) {
				$latest_time = $stamp;
			}
		}
		?>
		<div id="wpi-database-redesign"
			data-endpoint="<?php echo esc_url( $endpoint ); ?>"
			data-action-nonce="<?php echo esc_attr( $act_nonce ); ?>"
			data-wpi-db-maintenance="<?php echo $maintenance ? '1' : '0'; ?>"
			data-wpi-db-state="<?php echo esc_attr( wp_json_encode( $state_payload ) ); ?>">

			<!-- Floating Header on #f0f0f1 -->
			<header class="wpi-d-header">
				<div>
					<div class="wpi-d-eyebrow"><?php esc_html_e( 'Infrastructure · Database', 'site-internals' ); ?></div>
					<h1 class="wpi-d-title"><?php esc_html_e( 'Database', 'site-internals' ); ?></h1>
					<p class="wpi-d-sub">
						<span><?php echo esc_html( (string) ( $snap['version'] ?? 'Database' ) . ' · ' . $host ); ?></span>
						<?php if ( ! empty( $snap['ext_object_cache'] ) ) : ?>
							<span class="wpi-d-badge" data-tone="info"><span class="wpi-d-dot" data-tone="info"></span><?php esc_html_e( 'Object Cache active', 'site-internals' ); ?></span>
						<?php endif; ?>
						<span><?php echo esc_html( '' === $latest_time ? __( 'Not checked yet', 'site-internals' ) : __( 'Last recorded check', 'site-internals' ) . ' · ' . DateDisplay::format( $latest_time ) ); ?></span>
					</p>
				</div>
				<div class="wpi-d-actions">
					<button type="button" class="wpi-d-btn" data-d-export><?php esc_html_e( 'Export JSON', 'site-internals' ); ?></button>
					<?php if ( $allowed ) : ?>
						<button type="button" class="wpi-d-btn" data-d-jump-monitor <?php disabled( ! $monitor ); ?>><span class="wpi-d-dot" data-tone="muted" data-d-top-dot></span><?php esc_html_e( 'Live Monitor:', 'site-internals' ); ?> <span data-d-top-text><?php esc_html_e( 'Off', 'site-internals' ); ?></span></button>
					<?php endif; ?>
					<form class="wpi-action" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
						<input type="hidden" name="action" value="wpi_run_diagnostics">
						<?php wp_nonce_field( 'wpi_run_diagnostics', 'wpi_nonce', false ); ?>
						<button type="submit" name="wpi_group" value="database" class="wpi-d-btn wpi-d-btn-accent"><?php esc_html_e( 'Run database checks', 'site-internals' ); ?></button>
					</form>
				</div>
			</header>

			<?php if ( ! $allowed ) : ?>
				<div class="wpi-d-card wpi-d-pad">
					<p><?php esc_html_e( 'Database diagnostics and Explorer are restricted to authorized administrators.', 'site-internals' ); ?></p>
				</div>
			</div>
				<?php
				return;
			endif;
			?>

			<?php if ( ! $monitor || ( $can_edit && ! $maintenance ) ) : ?>
				<p class="wpi-d-card wpi-d-pad"><?php esc_html_e( 'Live counters require standard WordPress database routing. Maintenance also requires a single site and 64-bit PHP. Read-only information remains available.', 'site-internals' ); ?></p>
			<?php endif; ?>

			<?php if ( $partial ) : ?>
				<p role="status"><?php echo esc_html( $inventory ); ?> · <?php esc_html_e( 'Only visible tables are listed, up to 250. Database totals and engine summaries require complete metadata.', 'site-internals' ); ?></p>
			<?php endif; ?>
			<section class="wpi-d-kpis" aria-label="<?php esc_attr_e( 'Key database metrics', 'site-internals' ); ?>">
				<div class="wpi-d-kpi">
					<div class="wpi-d-kpi-label"><span><?php esc_html_e( 'Core DB Size', 'site-internals' ); ?></span><span class="wpi-d-badge" data-tone="info"><?php echo esc_html( $partial ? $inventory : __( 'Reported', 'site-internals' ) ); ?></span></div>
					<div class="wpi-d-kpi-value"><?php echo esc_html( $partial ? '—' : ( size_format( $core_bytes, 1 ) ) ); ?></div>
					<div class="wpi-d-kpi-sub"><?php echo esc_html( $partial ? '—' : ( sprintf( '%d core · +%s plugin', $core_count, size_format( $plugin_bytes, 1 ) ) ) ); ?></div>
				</div>
				<div class="wpi-d-kpi">
					<div class="wpi-d-kpi-label"><span><?php echo esc_html( $wpdb->prefix . 'options' ); ?></span><span class="wpi-d-badge" data-tone="<?php echo $opt_pct >= 50 ? 'warning' : 'info'; ?>"><?php echo esc_html( ! $partial && $core_bytes > 0 ? $opt_pct . '% ' . __( 'of core', 'site-internals' ) : '—' ); ?></span></div>
					<div class="wpi-d-kpi-value"><?php echo esc_html( null === $opt_bytes ? '—' : ( size_format( $opt_bytes, 2 ) ) ); ?></div>
					<div class="wpi-d-kpi-sub"><?php echo esc_html( isset( $counts['options_rows'] ) ? sprintf( '%s rows · exact', number_format_i18n( $counts['options_rows'] ) ) : __( 'Row count unavailable', 'site-internals' ) ); ?></div>
					<div class="wpi-d-kpi-bar"><i style="width:<?php echo esc_attr( (string) min( 100, $opt_pct ) ); ?>%;background:<?php echo $opt_pct >= 50 ? 'var(--wpi-d-warning)' : 'var(--wpi-d-info)'; ?>;"></i></div>
				</div>
				<div class="wpi-d-kpi">
					<div class="wpi-d-kpi-label"><span><?php esc_html_e( 'Autoload Size', 'site-internals' ); ?></span><span class="wpi-d-badge" data-d-auto-status data-tone="info"><?php echo esc_html( null === $autoload_b ? __( 'Unavailable', 'site-internals' ) : __( 'Exact', 'site-internals' ) ); ?></span></div>
					<div class="wpi-d-kpi-value" data-d-kpi-autoload><?php echo esc_html( null === $autoload_b ? '—' : ( size_format( $autoload_b, 1 ) ) ); ?></div>
					<div class="wpi-d-kpi-sub" data-d-kpi-autoload-sub><?php echo esc_html( null === $autoload_b ? '—' : ( $autoload_b >= 819200 ? __( 'Above 800 KiB target', 'site-internals' ) : __( 'Healthy (< 800 KiB target)', 'site-internals' ) ) ); ?></div>
					<div class="wpi-d-kpi-bar"><i data-d-kpi-autoload-bar style="width:<?php echo esc_attr( (string) $autoload_pct ); ?>%;background:<?php echo $autoload_b >= 819200 ? 'var(--wpi-d-warning)' : 'var(--wpi-d-success)'; ?>;"></i></div>
				</div>
				<div class="wpi-d-kpi">
					<div class="wpi-d-kpi-label"><span><?php esc_html_e( 'Ping Latency', 'site-internals' ); ?></span><span class="wpi-d-badge" data-tone="info"><?php esc_html_e( 'Local', 'site-internals' ); ?></span></div>
					<div class="wpi-d-kpi-value"><?php echo esc_html( $ping_label ); ?></div>
					<div class="wpi-d-kpi-sub"><?php esc_html_e( 'SELECT 1 round trip', 'site-internals' ); ?></div>
				</div>
				<div class="wpi-d-kpi">
					<div class="wpi-d-kpi-label"><span><?php esc_html_e( 'Cleanable', 'site-internals' ); ?></span><span class="wpi-d-badge" data-d-clean-status data-tone="info"><?php echo esc_html( null === $clean_total ? __( 'Unavailable', 'site-internals' ) : __( 'Exact', 'site-internals' ) ); ?></span></div>
					<div class="wpi-d-kpi-value" data-d-kpi-cleanable><?php echo esc_html( null === $clean_total ? '—' : ( number_format_i18n( $clean_total ) ) ); ?></div>
					<div class="wpi-d-kpi-sub" data-d-kpi-clean-sub><?php echo esc_html( null === $clean_total ? '—' : ( $clean_total > 0 ? __( 'exact across core & CPTs', 'site-internals' ) : __( 'No cleanup candidates found', 'site-internals' ) ) ); ?></div>
				</div>
				<div class="wpi-d-kpi">
					<div class="wpi-d-kpi-label"><span><?php esc_html_e( 'Engine', 'site-internals' ); ?></span><span class="wpi-d-badge" data-tone="info"><?php echo esc_html( $partial ? $inventory : ( 0 === $non_innodb ? '100%' : $non_innodb . ' other' ) ); ?></span></div>
					<div class="wpi-d-kpi-value"><?php echo esc_html( $partial ? '—' : ( 0 === $non_innodb ? 'InnoDB' : __( 'Mixed', 'site-internals' ) ) ); ?></div>
					<div class="wpi-d-kpi-sub"><?php echo esc_html( $partial ? '—' : ( sprintf( '%s · %d collation', 0 === $non_utf8 ? 'utf8mb4' : 'mixed charset', count( $collations ) ) ) ); ?></div>
				</div>
			</section>

			<!-- 2-Column Summary Strip -->
			<section class="wpi-d-summary">
				<div class="wpi-d-card wpi-d-pad">
					<div class="wpi-d-card-head">
						<div>
							<h2 class="wpi-d-card-title"><?php esc_html_e( 'Storage Breakdown · share of selected tables', 'site-internals' ); ?></h2>
							<p class="wpi-d-card-sub"><?php esc_html_e( 'Real information_schema sizes — fixes the old 256-row underestimate.', 'site-internals' ); ?></p>
						</div>
						<label style="display:flex;align-items:center;gap:6px;font-size:11.5px;color:var(--wpi-d-muted);cursor:pointer;">
							<input type="checkbox" data-d-plugin-toggle checked> <?php esc_html_e( 'Include plugin tables (read-only)', 'site-internals' ); ?>
						</label>
					</div>
					<div class="wpi-d-stack-bar" data-d-storage-bar></div>
					<div class="wpi-d-legend" data-d-storage-legend></div>
				</div>

				<div class="wpi-d-card wpi-d-pad">
					<div class="wpi-d-card-head">
						<div>
							<h2 class="wpi-d-card-title"><?php esc_html_e( 'Server Snapshot', 'site-internals' ); ?></h2>
							<p class="wpi-d-card-sub"><?php esc_html_e( 'Read once on load — no continuous polling required.', 'site-internals' ); ?></p>
						</div>
						<span class="wpi-d-badge" data-tone="info"><?php esc_html_e( 'Shared MySQL Server', 'site-internals' ); ?></span>
					</div>
					<dl class="wpi-d-kv-grid">
						<div class="wpi-d-kv"><dt><?php esc_html_e( 'Engine / Version', 'site-internals' ); ?></dt><dd><?php echo esc_html( (string) ( $snap['version'] ?? '—' ) ); ?></dd></div>
						<div class="wpi-d-kv"><dt><?php esc_html_e( 'InnoDB Buffer Pool', 'site-internals' ); ?></dt><dd><?php echo esc_html( $bp_label ); ?></dd></div>
						<div class="wpi-d-kv"><dt><?php esc_html_e( 'Max Connections', 'site-internals' ); ?></dt><dd><?php echo esc_html( isset( $snap['max_connections'] ) && null !== $snap['max_connections'] ? (string) $snap['max_connections'] : '—' ); ?></dd></div>
						<div class="wpi-d-kv"><dt><?php esc_html_e( 'Slow Query Threshold', 'site-internals' ); ?></dt><dd><?php echo esc_html( isset( $snap['long_query_time'] ) && null !== $snap['long_query_time'] ? number_format_i18n( (float) $snap['long_query_time'], 1 ) . ' s' : '—' ); ?></dd></div>
						<div class="wpi-d-kv"><dt><?php echo esc_html( $wpdb->prefix . 'options DATA_FREE' ); ?></dt><dd><?php echo esc_html( null === $opt_free ? '—' : ( size_format( $opt_free, 1 ) ) ); ?> <span class="wpi-d-badge" data-tone="muted"><?php esc_html_e( 'reusable', 'site-internals' ); ?></span></dd></div>
						<div class="wpi-d-kv"><dt><?php esc_html_e( 'Autoload Values', 'site-internals' ); ?></dt><dd><?php echo esc_html( implode( ', ', (array) ( $snap['autoload_values'] ?? array( 'yes' ) ) ) ); ?></dd></div>
					</dl>
				</div>
			</section>

			<!-- 5-Tab Workspace -->
			<section class="wpi-d-card" aria-label="<?php esc_attr_e( 'Database workspace', 'site-internals' ); ?>">
				<div class="wpi-d-tabs" role="tablist">
					<button type="button" class="wpi-d-tab is-active" data-d-tab="overview" role="tab"><?php esc_html_e( 'Overview & Live', 'site-internals' ); ?> <span class="wpi-d-tab-count"><?php echo esc_html( (string) count( $checks ) ); ?></span></button>
					<button type="button" class="wpi-d-tab" data-d-tab="tables" role="tab"><?php esc_html_e( 'Tables', 'site-internals' ); ?> <span class="wpi-d-tab-count"><?php echo esc_html( $tables ? (string) count( $tables ) : '—' ); ?></span></button>
					<?php if ( $maintenance ) : ?>
					<button type="button" class="wpi-d-tab" data-d-tab="cleanup" role="tab"><?php esc_html_e( 'Cleanup', 'site-internals' ); ?> <span class="wpi-d-tab-count" data-d-tab-clean><?php echo esc_html( null === $clean_total ? '—' : ( (string) $clean_total ) ); ?></span></button>
					<?php endif; ?>
					<button type="button" class="wpi-d-tab" data-d-tab="autoload" role="tab"><?php esc_html_e( 'Autoload', 'site-internals' ); ?> <span class="wpi-d-tab-count" data-d-tab-autoload><?php echo esc_html( null === $autoload_b ? '—' : ( size_format( $autoload_b, 1 ) ) ); ?></span></button>
					<button type="button" class="wpi-d-tab" data-d-tab="history" role="tab"><?php esc_html_e( 'History', 'site-internals' ); ?> <span class="wpi-d-tab-count" data-d-tab-history><?php echo esc_html( (string) count( $history ) ); ?></span></button>
				</div>

				<!-- TAB 1: OVERVIEW & LIVE -->
				<div class="wpi-d-panel" data-d-panel="overview">
					<div class="wpi-d-monitor-box wpi-db-monitor" id="wpi-db-monitor"
						data-database-nonce="<?php echo esc_attr( $obs_nonce ); ?>"
						data-endpoint="<?php echo esc_url( $endpoint ); ?>"
						data-chart-samples="<?php echo esc_attr( (string) $chart_samples ); ?>">
						<div class="wpi-d-monitor-bar is-off" data-db-bar>
							<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
								<span class="wpi-d-dot" data-tone="muted" data-db-dot></span>
								<strong style="font-size:13px;"><?php esc_html_e( 'Live Database Monitor', 'site-internals' ); ?></strong>
								<span class="wpi-d-badge" data-tone="info"><?php esc_html_e( 'Shared MySQL Server', 'site-internals' ); ?></span>
								<span style="font-size:12px;color:var(--wpi-d-muted);" role="status" data-db-state
									data-idle="<?php esc_attr_e( 'Idle — up to 3 read-only queries every 10s while visible.', 'site-internals' ); ?>"
									data-running="<?php esc_attr_e( 'Collecting observations…', 'site-internals' ); ?>"
									data-observed="<?php esc_attr_e( 'Latest observation', 'site-internals' ); ?>"
									data-partial="<?php esc_attr_e( 'Partial observation; some counters unavailable.', 'site-internals' ); ?>"
									data-unsupported="<?php esc_attr_e( 'Custom database routing is not supported.', 'site-internals' ); ?>"
									data-unavailable="<?php esc_attr_e( 'Observation unavailable. Monitoring stopped.', 'site-internals' ); ?>"
									data-paused="<?php esc_attr_e( 'Paused while tab is hidden.', 'site-internals' ); ?>"
									data-stopped="<?php esc_attr_e( 'Monitoring stopped.', 'site-internals' ); ?>"><?php echo esc_html( $monitor ? __( 'Idle — up to 3 read-only queries every 10s while visible.', 'site-internals' ) : __( 'Monitoring unavailable for this database route.', 'site-internals' ) ); ?></span>
							</div>
							<div class="wpi-db-actions" style="display:flex;gap:6px;align-items:center;">
								<button type="button" class="wpi-d-btn wpi-d-btn-accent wpi-d-btn-sm" data-db-start <?php disabled( ! $monitor ); ?>><?php esc_html_e( 'Start monitoring', 'site-internals' ); ?></button>
								<button type="button" class="wpi-d-btn wpi-d-btn-sm" data-db-stop disabled><?php esc_html_e( 'Stop', 'site-internals' ); ?></button>
								<button type="button" class="wpi-d-btn wpi-d-btn-ghost wpi-d-btn-sm" data-db-toggle hidden><?php esc_html_e( 'Collapse', 'site-internals' ); ?></button>
							</div>
						</div>
						<div class="wpi-db-layout" data-db-body hidden>
							<div class="wpi-db-metrics" role="group" aria-label="<?php esc_attr_e( 'Select database metric', 'site-internals' ); ?>">
								<?php
								foreach ( DatabaseTaskManager::METRICS as $id => $row ) :
									$scope_tag = 'latency' === $id ? __( 'Site', 'site-internals' ) : __( 'Shared', 'site-internals' );
									?>
									<button type="button" data-db-metric="<?php echo esc_attr( $id ); ?>" aria-pressed="<?php echo 'latency' === $id ? 'true' : 'false'; ?>" data-unit="<?php echo esc_attr( $row[1] ); ?>" data-explanation="<?php echo esc_attr( TextCatalog::get( $row[2] ) ); ?>" data-scope="<?php echo esc_attr( TextCatalog::get( $row[3] ) ); ?>">
										<span class="wpi-d-tile-top"><span><?php echo esc_html( TextCatalog::get( $row[0] ) ); ?></span><span class="wpi-d-tile-scope"><?php echo esc_html( $scope_tag ); ?></span></span>
										<strong data-db-value>—</strong>
									</button>
								<?php endforeach; ?>
							</div>
							<div class="wpi-db-detail">
								<header style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;">
									<div>
										<h3 style="margin:0;font-size:13px;" data-db-title><?php echo esc_html( TextCatalog::get( DatabaseTaskManager::METRICS['latency'][0] ) ); ?></h3>
										<p style="margin:2px 0 0;font-size:11px;color:var(--wpi-d-muted);" data-db-scope><?php echo esc_html( TextCatalog::get( DatabaseTaskManager::METRICS['latency'][3] ) ); ?></p>
									</div>
									<strong style="font-family:var(--wpi-d-mono);font-size:20px;" data-db-current>—</strong>
								</header>
								<svg class="wpi-db-chart" viewBox="0 0 640 224" role="img" aria-label="<?php esc_attr_e( 'Selected metric observations', 'site-internals' ); ?>" data-db-chart><text x="320" y="112" text-anchor="middle" data-db-empty><?php esc_html_e( 'No observations yet', 'site-internals' ); ?></text></svg>
								<dl style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:0;font-size:11.5px;">
									<div><dt style="color:var(--wpi-d-muted);"><?php esc_html_e( 'Lowest', 'site-internals' ); ?></dt><dd style="margin:0;font-family:var(--wpi-d-mono);font-weight:700;" data-db-min>—</dd></div>
									<div><dt style="color:var(--wpi-d-muted);"><?php esc_html_e( 'Highest', 'site-internals' ); ?></dt><dd style="margin:0;font-family:var(--wpi-d-mono);font-weight:700;" data-db-max>—</dd></div>
									<div><dt style="color:var(--wpi-d-muted);"><?php esc_html_e( 'Samples', 'site-internals' ); ?></dt><dd style="margin:0;font-family:var(--wpi-d-mono);font-weight:700;" data-db-count>0</dd></div>
								</dl>
								<p style="margin:0;font-size:11.5px;color:var(--wpi-d-muted);" data-db-explanation><?php echo esc_html( TextCatalog::get( DatabaseTaskManager::METRICS['latency'][2] ) ); ?></p>
								<details style="font-size:11.5px;">
									<summary style="cursor:pointer;font-weight:600;"><?php esc_html_e( 'Observed values (HH:mm:ss)', 'site-internals' ); ?></summary>
									<table class="wpi-d-tbl" style="margin-top:6px;">
										<thead><tr><th><?php esc_html_e( 'Time', 'site-internals' ); ?></th><th class="wpi-d-num"><?php esc_html_e( 'Value', 'site-internals' ); ?></th></tr></thead>
										<tbody data-db-rows></tbody>
									</table>
								</details>
								<details style="font-size:11.5px;">
									<summary style="cursor:pointer;font-weight:600;"><?php esc_html_e( 'Server configuration limits', 'site-internals' ); ?></summary>
									<dl style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:8px 0 0;">
										<div><dt style="color:var(--wpi-d-muted);"><?php esc_html_e( 'Max connections', 'site-internals' ); ?></dt><dd style="margin:0;font-family:var(--wpi-d-mono);font-weight:600;" data-db-limit="max_connections">—</dd></div>
										<div><dt style="color:var(--wpi-d-muted);"><?php esc_html_e( 'Buffer pool', 'site-internals' ); ?></dt><dd style="margin:0;font-family:var(--wpi-d-mono);font-weight:600;" data-db-limit="innodb_buffer_pool_size">—</dd></div>
										<div><dt style="color:var(--wpi-d-muted);"><?php esc_html_e( 'Slow query threshold', 'site-internals' ); ?></dt><dd style="margin:0;font-family:var(--wpi-d-mono);font-weight:600;" data-db-limit="long_query_time">—</dd></div>
									</dl>
								</details>
							</div>
						</div>
					</div>

					<div class="wpi-d-toolbar">
						<div>
							<h3 class="wpi-d-card-title"><?php esc_html_e( 'Diagnostic Checks', 'site-internals' ); ?></h3>
							<p class="wpi-d-card-sub"><?php esc_html_e( 'Expand any check for metadata and light-theme developer JSON.', 'site-internals' ); ?></p>
						</div>
						<button type="button" class="wpi-d-btn wpi-d-btn-sm" data-d-expand-checks><?php esc_html_e( 'Expand all', 'site-internals' ); ?></button>
					</div>
					<div class="wpi-d-acc-list" data-d-checks></div>
				</div>

				<!-- TAB 2: TABLES + INLINE READ-ONLY DATA BROWSER -->
				<div class="wpi-d-panel" data-d-panel="tables" hidden>
					<div class="wpi-d-callout">
						<div><strong><?php esc_html_e( 'Core + Plugin Tables & Read-Only Browser:', 'site-internals' ); ?></strong> <?php esc_html_e( 'Click any table name to expand its read-only rows, structure & indexes. Secrets are masked server-side, serialized PHP is never unserialized, and zero SQL edits are permitted.', 'site-internals' ); ?></div>
						<span class="wpi-d-badge" data-tone="info"><?php esc_html_e( 'Read-only · Masked', 'site-internals' ); ?></span>
					</div>
					<div class="wpi-d-toolbar">
						<div class="wpi-d-pills" data-d-tbl-filters>
							<button type="button" class="wpi-d-pill is-active" data-filter="all">
							<?php
								/* translators: %d: total number of database tables. */
								echo esc_html( sprintf( __( 'All (%d)', 'site-internals' ), count( $tables ) ) );
							?>
								</button>
							<button type="button" class="wpi-d-pill" data-filter="core">
							<?php
								/* translators: %d: number of WordPress core tables. */
								echo esc_html( sprintf( __( 'Core (%d)', 'site-internals' ), $core_count ) );
							?>
								</button>
							<button type="button" class="wpi-d-pill" data-filter="plugin">
							<?php
								/* translators: %d: number of plugin tables. */
								echo esc_html( sprintf( __( 'Plugin (%d)', 'site-internals' ), $plugin_count ) );
							?>
								</button>
							<button type="button" class="wpi-d-pill" data-filter="overhead"><?php esc_html_e( 'Overhead > 1 MiB', 'site-internals' ); ?></button>
						</div>
						<div class="wpi-d-toolbar-group">
							<input type="search" class="wpi-d-input" data-d-tbl-search placeholder="<?php esc_attr_e( 'Search table or owner…', 'site-internals' ); ?>">
							<select class="wpi-d-select" data-d-tbl-sort aria-label="<?php esc_attr_e( 'Sort tables', 'site-internals' ); ?>">
								<option value="size"><?php esc_html_e( 'Sort: Size (largest)', 'site-internals' ); ?></option>
								<option value="rows"><?php esc_html_e( 'Sort: Est. rows', 'site-internals' ); ?></option>
								<option value="free"><?php esc_html_e( 'Sort: Overhead', 'site-internals' ); ?></option>
								<option value="name"><?php esc_html_e( 'Sort: Name (A–Z)', 'site-internals' ); ?></option>
							</select>
							<button type="button" class="wpi-d-btn wpi-d-btn-sm" data-d-export-csv><?php esc_html_e( 'Export CSV', 'site-internals' ); ?></button>
						</div>
					</div>
					<div class="wpi-d-tbl-wrap">
						<table class="wpi-d-tbl">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Table', 'site-internals' ); ?></th>
									<th><?php esc_html_e( 'Owner', 'site-internals' ); ?></th>
									<th><?php esc_html_e( 'Engine', 'site-internals' ); ?></th>
									<th class="wpi-d-num"><?php esc_html_e( 'Est. Rows', 'site-internals' ); ?></th>
									<th class="wpi-d-num"><?php esc_html_e( 'Data + Index', 'site-internals' ); ?></th>
									<th class="wpi-d-num"><?php esc_html_e( 'DATA_FREE', 'site-internals' ); ?></th>
									<th style="text-align:right;"><?php esc_html_e( 'Actions', 'site-internals' ); ?></th>
								</tr>
							</thead>
							<tbody data-d-tables-tbody></tbody>
						</table>
					</div>
				</div>

				<!-- TAB 3: CLEANUP -->
				<div class="wpi-d-panel" data-d-panel="cleanup" hidden>
					<?php if ( ! empty( $snap['ext_object_cache'] ) ) : ?>
						<div class="wpi-d-callout" data-tone="warning">
							<div><strong><?php esc_html_e( 'External object cache active:', 'site-internals' ); ?></strong> <?php esc_html_e( 'Expired transient cleanup targets stale MySQL wp_options rows only and does not flush Redis/Memcached.', 'site-internals' ); ?></div>
							<span class="wpi-d-badge" data-tone="success"><?php esc_html_e( 'Progressive AJAX Batches', 'site-internals' ); ?></span>
						</div>
					<?php endif; ?>
					<div data-d-cleanup style="display:grid;gap:14px;"></div>
				</div>

				<!-- TAB 4: AUTOLOAD -->
				<div class="wpi-d-panel" data-d-panel="autoload" hidden>
					<div class="wpi-d-budget-box">
						<div style="display:flex;justify-content:space-between;align-items:baseline;gap:12px;flex-wrap:wrap;">
							<div><strong><?php esc_html_e( 'Global Autoload Budget', 'site-internals' ); ?></strong> <span class="wpi-d-badge" data-d-budget-status data-tone="info"><?php echo esc_html( null === $autoload_b ? __( 'Unavailable', 'site-internals' ) : __( 'Exact', 'site-internals' ) ); ?></span></div>
							<div class="wpi-d-mono"><strong data-d-al-total><?php echo esc_html( null === $autoload_b ? '—' : ( size_format( $autoload_b, 1 ) ) ); ?></strong> / 800 KiB (<span data-d-al-pct><?php echo esc_html( null === $autoload_b ? '—' : ( $autoload_pct . '%' ) ); ?></span>)</div>
						</div>
						<div class="wpi-d-budget-track" data-d-al-bar></div>
						<div style="display:flex;gap:16px;flex-wrap:wrap;font-size:11.5px;color:var(--wpi-d-muted);">
							<span><span class="wpi-d-swatch" style="background:#3a6ea5;margin-right:5px;vertical-align:middle;"></span><?php esc_html_e( 'WordPress Core', 'site-internals' ); ?></span>
							<span><span class="wpi-d-swatch" style="background:var(--wpi-d-accent);margin-right:5px;vertical-align:middle;"></span><?php esc_html_e( 'Site Internals', 'site-internals' ); ?></span>
							<span><span class="wpi-d-swatch" style="background:#2f855a;margin-right:5px;vertical-align:middle;"></span><?php esc_html_e( 'Plugins', 'site-internals' ); ?></span>
							<span><span class="wpi-d-swatch" style="background:#8c96a5;margin-right:5px;vertical-align:middle;"></span><?php esc_html_e( 'Other / Theme', 'site-internals' ); ?></span>
						</div>
					</div>
					<div class="wpi-d-callout">
						<div><strong><?php esc_html_e( 'Cache-aware toggling:', 'site-internals' ); ?></strong> <?php esc_html_e( 'Updates wp_options.autoload in MySQL using SHA-256 compare-and-swap (used on cold starts & cache flushes). External object cache is not flushed automatically.', 'site-internals' ); ?></div>
					</div>
					<div class="wpi-d-toolbar">
						<div class="wpi-d-pills" data-d-al-filters>
							<button type="button" class="wpi-d-pill is-active" data-filter="all"><?php esc_html_e( 'All', 'site-internals' ); ?></button>
							<button type="button" class="wpi-d-pill" data-filter="enabled"><?php esc_html_e( 'Enabled', 'site-internals' ); ?></button>
							<button type="button" class="wpi-d-pill" data-filter="disabled"><?php esc_html_e( 'Disabled', 'site-internals' ); ?></button>
							<button type="button" class="wpi-d-pill" data-filter="protected"><?php esc_html_e( 'Protected', 'site-internals' ); ?></button>
						</div>
						<div class="wpi-d-toolbar-group">
							<input type="search" class="wpi-d-input" data-d-al-search placeholder="<?php esc_attr_e( 'Search option name…', 'site-internals' ); ?>">
							<select class="wpi-d-select" data-d-al-sort aria-label="<?php esc_attr_e( 'Sort options', 'site-internals' ); ?>">
								<option value="size"><?php esc_html_e( 'Sort: Largest first (global)', 'site-internals' ); ?></option>
								<option value="id"><?php esc_html_e( 'Sort: Newest option_id', 'site-internals' ); ?></option>
								<option value="name"><?php esc_html_e( 'Sort: Name (A–Z)', 'site-internals' ); ?></option>
							</select>
						</div>
					</div>
					<div class="wpi-d-tbl-wrap">
						<table class="wpi-d-tbl">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Option Name', 'site-internals' ); ?></th>
									<th><?php esc_html_e( 'Owner', 'site-internals' ); ?></th>
									<th class="wpi-d-num"><?php esc_html_e( 'Size', 'site-internals' ); ?></th>
									<th><?php esc_html_e( 'Flag', 'site-internals' ); ?></th>
									<th><?php esc_html_e( 'Status', 'site-internals' ); ?></th>
									<th style="text-align:right;"><?php esc_html_e( 'Action', 'site-internals' ); ?></th>
								</tr>
							</thead>
							<tbody data-d-autoload-tbody></tbody>
						</table>
					</div>
				</div>

				<!-- TAB 5: HISTORY -->
				<div class="wpi-d-panel" data-d-panel="history" hidden>
					<div class="wpi-d-toolbar">
						<div class="wpi-d-pills" data-d-hist-filters>
							<button type="button" class="wpi-d-pill is-active" data-filter="all"><?php esc_html_e( 'All', 'site-internals' ); ?></button>
							<button type="button" class="wpi-d-pill" data-filter="cleanup"><?php esc_html_e( 'Cleanup', 'site-internals' ); ?></button>
							<button type="button" class="wpi-d-pill" data-filter="table"><?php esc_html_e( 'Table Maint', 'site-internals' ); ?></button>
							<button type="button" class="wpi-d-pill" data-filter="autoload"><?php esc_html_e( 'Autoload', 'site-internals' ); ?></button>
						</div>
						<button type="button" class="wpi-d-btn wpi-d-btn-sm" data-d-export-history><?php esc_html_e( 'Export Audit JSON', 'site-internals' ); ?></button>
					</div>
					<div class="wpi-d-tbl-wrap">
						<table class="wpi-d-tbl">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Time', 'site-internals' ); ?></th>
									<th><?php esc_html_e( 'Category', 'site-internals' ); ?></th>
									<th><?php esc_html_e( 'Operation', 'site-internals' ); ?></th>
									<th><?php esc_html_e( 'Result', 'site-internals' ); ?></th>
									<th><?php esc_html_e( 'Before → After', 'site-internals' ); ?></th>
									<th style="text-align:right;"><?php esc_html_e( 'Recovery', 'site-internals' ); ?></th>
								</tr>
							</thead>
							<tbody data-d-history-tbody></tbody>
						</table>
					</div>
				</div>
			</section>

			<!-- Confirmation Modal -->
			<div class="wpi-d-modal-bg" data-d-modal hidden>
				<div class="wpi-d-modal" role="dialog" aria-modal="true" aria-labelledby="wpi-d-modal-title">
					<div class="wpi-d-modal-head">
						<h3 id="wpi-d-modal-title" style="margin:0;font-size:14px;font-weight:700;"></h3>
						<button type="button" class="wpi-d-btn wpi-d-btn-ghost wpi-d-btn-sm" data-d-modal-close aria-label="<?php esc_attr_e( 'Close', 'site-internals' ); ?>">✕</button>
					</div>
					<div class="wpi-d-modal-body" data-d-modal-body></div>
					<div class="wpi-d-modal-foot">
						<button type="button" class="wpi-d-btn" data-d-modal-cancel><?php esc_html_e( 'Cancel', 'site-internals' ); ?></button>
						<button type="button" class="wpi-d-btn wpi-d-btn-accent" data-d-modal-confirm></button>
					</div>
				</div>
			</div>

			<!-- Toast -->
			<div class="wpi-d-toast" data-d-toast hidden role="status" aria-live="polite">
				<span data-d-toast-msg></span>
				<button type="button" data-d-toast-undo hidden><?php esc_html_e( 'Undo', 'site-internals' ); ?></button>
			</div>
		</div>
		<?php
	}
}
