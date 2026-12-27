<?php
/**
 * Php task manager definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** POL-03 Option C read-only native workspace. No monitoring transport in HTML. */
final class PhpTaskManager {

	const METRICS        = array(
		'execution'   => array( 'Execution time', 'Observed average' ),
		'memory'      => array( 'Request memory', 'Observed average' ),
		'volume'      => array( 'Request volume', 'Recorded samples' ),
		'workers'     => array( 'PHP workers', 'Existing pool' ),
		'connections' => array( 'Connections / sec', 'FPM counter delta' ),
		'queue'       => array( 'Request queue', 'FPM snapshot' ),
		'opcache'     => array( 'OPcache', 'Cache occupancy' ),
	);
	const LANES          = array(
		'all'       => 'All workloads',
		'frontend'  => 'Frontend',
		'admin'     => 'Administration',
		'ajax'      => 'AJAX',
		'rest'      => 'REST API',
		'cron'      => 'Cron',
		'cli'       => 'CLI',
		'internals' => 'Site Internals',
	);
	const REPORT_WINDOWS = array(
		12 => 'Last 60 minutes',
		6  => 'Last 30 minutes',
		3  => 'Last 15 minutes',
	);
	/**
	 * E.
	 *
	 * @param string $s S.
	 */
	private static function e( string $s ): void {
		echo esc_html( TextCatalog::get( $s ) );}
	/**
	 * Render.
	 *
	 * @param bool     $allowed       Allowed.
	 * @param callable $form          Form.
	 * @param int      $report_window Report window.
	 * @param array    $kpi_runtime   Optional recorded runtime summary for top KPI cards.
	 * @param int      $record_count  Number of recorded PHP checks.
	 */
	public static function render( bool $allowed, callable $form, int $report_window = 12, array $kpi_runtime = array(), int $record_count = 0 ): void {
		if ( ! isset( self::REPORT_WINDOWS[ $report_window ] ) ) {
			$report_window = 12;
		}
		$rt_version    = ! empty( $kpi_runtime['version'] ) ? $kpi_runtime['version'] : PHP_VERSION;
		$rt_badge      = ! empty( $kpi_runtime['badge'] ) ? $kpi_runtime['badge'] : __( 'Recorded', 'site-internals' );
		$rt_tone       = ! empty( $kpi_runtime['tone'] ) ? $kpi_runtime['tone'] : 'muted';
		$rt_sub        = ! empty( $kpi_runtime['sub'] ) ? $kpi_runtime['sub'] : PHP_SAPI;
		$advisor_badge = ! empty( $kpi_runtime['advisor_badge'] ) ? $kpi_runtime['advisor_badge'] : '';
		$advisor_tone  = ! empty( $kpi_runtime['advisor_tone'] ) ? $kpi_runtime['advisor_tone'] : 'muted';
		?>
        <section class="panel hero wpi-php-hero">
            <div class="head-copy"><?php Settings::icon( 'monitoring' ); ?><div><h2><?php self::e( 'PHP' ); ?></h2><p><?php esc_html_e( 'Runtime health, live request performance, and configuration diagnostics.', 'site-internals' ); ?></p></div></div>
            <div class="hero-controls">
                <div class="php-live-status" data-tone="muted"><span class="wpi-php-status-dot" aria-hidden="true"></span><strong id="wpi-php-state" role="status"><?php self::e( $allowed ? 'Awaiting observations' : 'Performance measurements restricted' ); ?></strong></div>
                <small id="wpi-php-age"><?php self::e( 'No measurements loaded' ); ?></small>
                <?php
				if ( $allowed ) :
					?>
<a href="<?php echo esc_url( Settings::url( 'monitoring' ) ); ?>" class="wpi-infra-settings-link wpi-php-settings-btn" aria-label="<?php self::e( 'Monitoring settings' ); ?>" title="<?php self::e( 'Monitoring settings' ); ?>"><?php Settings::icon( 'settings' ); ?></a><?php endif; ?><?php $form(); ?>
            </div>
        </section>

        <?php if ( $allowed ) : ?>
        <section class="wpi-php-kpi-strip" aria-label="<?php esc_attr_e( 'Key PHP runtime indicators', 'site-internals' ); ?>">
            <button type="button" class="wpi-php-kpi" data-php-kpi="runtime" data-tone="<?php echo esc_attr( $rt_tone ); ?>">
                <span class="wpi-php-kpi-top"><span class="wpi-php-kpi-label"><?php esc_html_e( 'PHP Runtime', 'site-internals' ); ?></span><span class="wpi-php-pill" data-tone="<?php echo esc_attr( $rt_tone ); ?>"><?php echo esc_html( $rt_badge ); ?></span></span>
                <strong class="wpi-php-kpi-value" data-mono="1"><?php echo esc_html( $rt_version ); ?></strong>
                <small class="wpi-php-kpi-sub"><?php echo esc_html( $rt_sub ); ?></small>
            </button>
            <button type="button" class="wpi-php-kpi" data-php-kpi="performance" data-tone="orange">
                <span class="wpi-php-kpi-top"><span class="wpi-php-kpi-label"><?php esc_html_e( 'Request Performance', 'site-internals' ); ?></span><span class="wpi-php-pill" data-kpi-badge data-tone="orange"><?php esc_html_e( 'Awaiting', 'site-internals' ); ?></span></span>
                <strong class="wpi-php-kpi-value" data-kpi-value>—</strong>
                <small class="wpi-php-kpi-sub" data-kpi-sub><?php esc_html_e( 'Observed average · request memory', 'site-internals' ); ?></small>
            </button>
            <button type="button" class="wpi-php-kpi" data-php-kpi="workers" data-tone="orange">
                <span class="wpi-php-kpi-top"><span class="wpi-php-kpi-label"><?php esc_html_e( 'PHP-FPM Workers', 'site-internals' ); ?></span><span class="wpi-php-pill" data-kpi-badge data-tone="muted"><?php esc_html_e( 'Pool', 'site-internals' ); ?></span></span>
                <strong class="wpi-php-kpi-value" data-kpi-value>—</strong>
                <small class="wpi-php-kpi-sub" data-kpi-sub><?php esc_html_e( 'Existing pool · queue & rate', 'site-internals' ); ?></small>
            </button>
            <button type="button" class="wpi-php-kpi" data-php-kpi="opcache" data-tone="orange">
                <span class="wpi-php-kpi-top"><span class="wpi-php-kpi-label"><?php esc_html_e( 'OPcache Occupancy', 'site-internals' ); ?></span><span class="wpi-php-pill" data-kpi-badge data-tone="muted"><?php esc_html_e( 'Cache', 'site-internals' ); ?></span></span>
                <strong class="wpi-php-kpi-value" data-kpi-value>—</strong>
                <small class="wpi-php-kpi-sub" data-kpi-sub><?php esc_html_e( 'Occupied / total · hit ratio', 'site-internals' ); ?></small>
            </button>
        </section>
        <?php endif; ?>

        <div class="panel wpi-php-subtabs">
            <div class="wpi-php-subtab-list" role="tablist" aria-label="<?php esc_attr_e( 'PHP sections', 'site-internals' ); ?>">
                <?php if ( $allowed ) : ?>
                <button type="button" class="wpi-php-subtab" data-php-subtab="live" role="tab" aria-selected="true"><?php esc_html_e( 'Live Performance', 'site-internals' ); ?><span class="wpi-php-pill" data-tone="orange"><?php esc_html_e( 'Live', 'site-internals' ); ?></span></button>
                <?php endif; ?>
                <button type="button" class="wpi-php-subtab" data-php-subtab="diagnostics" role="tab" aria-selected="<?php echo $allowed ? 'false' : 'true'; ?>"><?php esc_html_e( 'Diagnostics & Config', 'site-internals' ); ?><span class="wpi-php-pill" data-tone="muted"><?php echo esc_html( (string) $record_count ); ?></span></button>
                <button type="button" class="wpi-php-subtab" data-php-subtab="advisor" role="tab" aria-selected="false"><?php esc_html_e( 'Upgrade Advisor', 'site-internals' ); ?><?php if ( '' !== $advisor_badge ) :
					?><span class="wpi-php-pill" data-tone="<?php echo esc_attr( $advisor_tone ); ?>"><?php echo esc_html( $advisor_badge ); ?></span><?php endif; ?></button>
            </div>
            <div class="wpi-php-subtab-links">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=site_info' ) ); ?>"><?php esc_html_e( 'Site Information → PHP', 'site-internals' ); ?></a>
                <?php if ( $allowed ) : ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=infrastructure' ) ); ?>"><?php esc_html_e( 'Infrastructure → OPcache', 'site-internals' ); ?></a>
                <?php endif; ?>
            </div>
        </div>

        <?php
		if ( ! $allowed ) :
			?>
<p class="panel muted"><?php self::e( 'Host-level permission is required for performance observations. Recorded diagnostics remain available.' ); ?></p>
<?php
			return;
endif;
		?>
        <div class="wpi-php-tab-panel" data-php-tab="live">
            <header class="panel workspace-head wpi-php-filterbar">
                <div class="wpi-php-filter-copy"><strong><?php self::e( 'Request performance' ); ?></strong><span id="wpi-php-window"><?php self::e( 'Select a measurement' ); ?></span></div>
                <div class="php-report-controls">
                    <label><span><?php self::e( 'Workload' ); ?></span><select id="wpi-php-workload">
                    <?php
					foreach ( self::LANES as $k => $label ) :
						?>
<option value="<?php echo esc_html( $k ); ?>"><?php self::e( $label ); ?></option><?php endforeach; ?></select></label>
                    <label><span><?php self::e( 'Report window' ); ?></span><select id="wpi-php-period">
                    <?php
					foreach ( self::REPORT_WINDOWS as $value => $label ) :
						?>
<option value="<?php echo esc_html( (string) $value ); ?>"
<?php
						if ( $report_window === $value ) {
							echo ' selected';}
						?>
><?php self::e( $label ); ?></option><?php endforeach; ?></select></label>
                </div>
            </header>

            <div class="php-focus-workspace">
                <div class="php-metric-list" role="group" aria-label="<?php self::e( 'Select a measurement' ); ?>">
                    <div class="wpi-php-sidebar-head"><?php esc_html_e( 'Workload (filtered)', 'site-internals' ); ?></div>
                    <?php
					foreach ( array( 'execution', 'memory', 'volume' ) as $id ) :
						$row = self::METRICS[ $id ];
						?>
<button type="button" class="php-metric-btn" data-select-metric="<?php echo esc_html( $id ); ?>" aria-pressed="<?php echo 'execution' === $id ? 'true' : 'false'; ?>"><span class="wpi-php-metric-copy"><strong><?php self::e( $row[0] ); ?></strong><small><?php self::e( $row[1] ); ?></small></span><span class="wpi-php-metric-pill" data-metric-value>—</span></button><?php endforeach; ?>
                    <div class="wpi-php-sidebar-head"><?php esc_html_e( 'Pool & cache (native)', 'site-internals' ); ?></div>
                    <?php
					foreach ( array( 'workers', 'connections', 'queue', 'opcache' ) as $id ) :
						$row = self::METRICS[ $id ];
						?>
<button type="button" class="php-metric-btn" data-select-metric="<?php echo esc_html( $id ); ?>" aria-pressed="false" hidden><span class="wpi-php-metric-copy"><strong><?php self::e( $row[0] ); ?></strong><small><?php self::e( $row[1] ); ?></small></span><span class="wpi-php-metric-pill" data-metric-value>—</span></button><?php endforeach; ?>
                </div>

                <div class="php-focus-main">
                    <section class="panel chart-panel php-focus-chart"><div class="section-head"><div><h3 id="wpi-php-chart-title"><?php self::e( 'Request execution time' ); ?></h3><p id="wpi-php-chart-scope"><?php self::e( 'Actual observed workload · elapsed ms' ); ?></p></div><strong class="chart-headline" id="wpi-php-chart-value">—</strong></div><div class="chart-content"><div class="legend" id="wpi-php-legend"></div><div class="wpi-php-chart-wrap"><svg class="chart" id="wpi-php-chart" viewBox="0 0 720 264" role="img" aria-labelledby="wpi-php-chart-title"><text class="axis" x="360" y="132" text-anchor="middle"><?php self::e( 'Awaiting measurements' ); ?></text></svg></div>
                    <details class="chart-data"><summary><span><?php self::e( 'Observed values' ); ?></span><span class="chevron" aria-hidden="true"></span></summary><div class="wpi-php-table-wrap"><table><thead id="wpi-php-chart-head"></thead><tbody id="wpi-php-chart-body"><tr><td><?php self::e( 'No observations' ); ?></td></tr></tbody></table></div></details></div></section>
                    <div class="php-focus-meta">
                        <section class="panel"><div class="section-head"><div><h3><?php self::e( 'Selected measurement' ); ?></h3><p><?php self::e( 'Summary of the current selection' ); ?></p></div></div><dl class="php-stat-list" id="wpi-php-selected"><div><dt><?php self::e( 'Observation' ); ?></dt><dd>—</dd></div></dl></section>
                        <section class="panel"><div class="section-head"><div><h3><?php self::e( 'Workload distribution' ); ?></h3><p><?php self::e( 'Recorded samples in this window' ); ?></p></div><small class="wpi-php-pill" data-tone="muted" id="wpi-php-total">—</small></div><div class="php-workloads" id="wpi-php-workloads">
                        <?php
						foreach ( array_slice( self::LANES, 1, null, true ) as $k => $label ) :
							?>
<div data-lane="<?php echo esc_html( $k ); ?>"><span><?php self::e( $label ); ?></span><span class="php-workload-track" aria-hidden="true"><i></i></span><strong>—</strong></div><?php endforeach; ?></div></section>
                    </div>
                </div>
            </div>

            <div class="wpi-php-bottom-band">
                <section class="panel utilization" id="wpi-php-native-runtime" hidden><div class="section-head"><div><h3><?php self::e( 'Runtime utilization' ); ?></h3><p><?php self::e( 'Native runtime observations · not a health score' ); ?></p></div><small id="wpi-php-runtime-at">—</small></div><div class="meters php-native-meters">
                <?php
				foreach ( array(
					'workers' => 'PHP workers',
					'memory'  => 'Latest observed request memory',
					'opcache' => 'OPcache memory',
				) as $key => $label ) :
					?>
<div class="meter" data-native-meter="<?php echo esc_html( $key ); ?>" hidden><strong class="wpi-php-meter-title"><?php self::e( $label ); ?></strong><svg class="ring" viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="44" class="ring-track"/><circle cx="60" cy="60" r="44" class="ring-value" stroke-dasharray="0 276.46" transform="rotate(-90 60 60)"/><text x="60" y="66" text-anchor="middle" class="ring-text">—</text></svg><span class="meter-value">—</span><small data-native-scope></small></div><?php endforeach; ?></div>
                <div class="fact-grid php-native-facts">
                <?php
				foreach ( array(
					'idle'  => 'Idle workers',
					'queue' => 'Queued requests',
					'rate'  => 'Connections / sec',
					'hits'  => 'OPcache hit ratio',
					'limit' => 'Memory limit (latest observed request)',
				) as $key => $label ) :
					?>
<div class="fact" data-native-fact="<?php echo esc_html( $key ); ?>" hidden><span class="muted"><?php self::e( $label ); ?></span><strong>—</strong></div><?php endforeach; ?></div><p class="scope-note"><?php self::e( 'FPM workers and OPcache describe the current pool or cache instance, not individual site requests. Worker activity is relative to the existing pool.' ); ?></p></section>

                <div class="wpi-php-bottom-side">
                    <section class="panel"><div class="section-head"><div><h3><?php self::e( 'Historical records' ); ?></h3><p><?php self::e( 'Lowest and highest successfully recorded samples since collection began.' ); ?></p></div></div><table class="php-record-table"><thead><tr><th scope="col"><?php self::e( 'Measurement' ); ?></th><th scope="col"><?php self::e( 'Lowest' ); ?></th><th scope="col"><?php self::e( 'Highest' ); ?></th></tr></thead><tbody id="wpi-php-records">
                    <?php
					foreach ( array( 'Execution time', 'Memory allocation', 'Peak memory' ) as $label ) :
						?>
<tr><th scope="row"><?php self::e( $label ); ?></th><td>—</td><td>—</td></tr><?php endforeach; ?></tbody></table></section>
                    <details class="panel disclosure wpi-php-coverage-drawer"><summary><span class="disclosure-title"><?php self::e( 'Measurement coverage & limitations' ); ?></span><span class="wpi-php-coverage-right"><span class="wpi-php-pill" data-tone="orange" id="wpi-php-coverage">—</span><span class="chevron" aria-hidden="true"></span></span></summary><div class="disclosure-body"><p id="wpi-php-support"><?php self::e( 'Runtime capability observations are not yet available.' ); ?></p><p><?php self::e( 'Sampled requests only; gaps are not zero. Cached responses that bypass WordPress and requests that never reach shutdown are not observed. Historical extremes reflect successfully recorded samples. Native pool/cache statistics are not workload-filtered.' ); ?></p><p><?php self::e( 'Recent summaries use five-minute slots including the current partial slot. No individual request records, Cron dependency, or frontend assets.' ); ?></p></div></details>
                </div>
            </div>
        </div>
        <noscript><p class="panel"><?php self::e( 'Enable JavaScript to display the automatically refreshed read-only performance report. Collection is independent of this page.' ); ?></p></noscript>
        <?php
	}
}
