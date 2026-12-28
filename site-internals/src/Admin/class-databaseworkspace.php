<?php
/**
 * Database workspace presentation using recorded diagnostic evidence.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

use UIBMS\WPInternals\Support\RequestInput;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Present the database module without adding data collection or write paths. */
final class DatabaseWorkspace {

	/**
	 * Render the database workspace.
	 *
	 * @param array    $records Latest database findings.
	 * @param callable $run     Existing diagnostics form renderer.
	 * @param callable $checks  Existing diagnostic evidence renderer.
	 */
	public static function render( array $records, callable $run, callable $checks ): void {
		$evidence = array();
		foreach ( $records as $record ) {
			$values = json_decode( $record['evidence'] ?? '', true );
			$evidence[ $record['check_id'] ] = is_array( $values ) ? $values : array();
		}
		$tables  = $evidence['database.tables'] ?? array();
		$options = $evidence['database.options'] ?? array();
		$server  = $evidence['database.version'] ?? array();
		$ping    = $evidence['database.connection']['round_trip_ms'] ?? null;
		$unknown = __( 'Not recorded', 'site-internals' );
		$version = isset( $server['major'], $server['minor'], $server['patch'] )
			? sprintf( '%s %d.%d.%d', ! empty( $server['mariadb_reported'] ) ? 'MariaDB' : 'MySQL', $server['major'], $server['minor'], $server['patch'] )
			: $unknown;
		$size     = self::bytes( $tables['estimated_data_index_bytes'] ?? null );
		$autoload = self::bytes( $options['autoload_bytes'] ?? null );
		$innodb   = ( $tables['visible_tables'] ?? 0 ) - ( $tables['non_innodb_tables'] ?? 0 ) - ( $tables['unknown_engines'] ?? 0 );
		$metrics  = array(
			array( __( 'Core DB size', 'site-internals' ), $size, __( 'Estimated data and indexes', 'site-internals' ) ),
			array( __( 'Options payload', 'site-internals' ), self::bytes( $options['payload_bytes'] ?? null ), __( 'Sampled option values', 'site-internals' ) ),
			array( __( 'Autoload size', 'site-internals' ), $autoload, __( 'Sampled autoloaded values', 'site-internals' ) ),
			array( __( 'Ping latency', 'site-internals' ), is_numeric( $ping ) ? number_format_i18n( (float) $ping, 3 ) . ' ms' : $unknown, __( 'Recorded site connection', 'site-internals' ) ),
			array( __( 'Cleanup candidates', 'site-internals' ), __( 'Preview', 'site-internals' ), __( 'Review each operation in Cleanup', 'site-internals' ) ),
			array( __( 'Table engine', 'site-internals' ), $innodb > 0 ? 'InnoDB' : $unknown, __( 'From visible core table metadata', 'site-internals' ) ),
		);

		$tabs = array(
			'overview' => __( 'Overview & Live', 'site-internals' ),
			'tables'   => __( 'Tables', 'site-internals' ),
		);
		if ( ModuleAccess::allows( 'section', 'database.maintenance' ) ) {
			$tabs['cleanup']  = __( 'Cleanup', 'site-internals' );
			$tabs['autoload'] = __( 'Autoload', 'site-internals' );
		}
		$base     = admin_url( 'admin.php?page=wp-internals&wpi_view=database' );
		$history  = admin_url( 'admin.php?page=wp-internals&wpi_view=findings&wpi_tab=history&wpi_area=database' );
		$selected = RequestInput::get( 'wpi_db_tab', 'overview' );
		if ( '' !== RequestInput::get( 'wpi_db_result', '' ) ) {
			$selected = 'cleanup';
		} elseif ( '' !== RequestInput::get( 'wpi_al_result', '' ) ) {
			$selected = 'autoload';
		}
		$selected = isset( $tabs[ $selected ] ) ? $selected : 'overview';
		?>
		<div class="wpi-db-workspace">
			<header class="wpi-db-page-head">
				<div><p class="wpi-db-eyebrow"><?php esc_html_e( 'Infrastructure · Database', 'site-internals' ); ?></p>
					<h2><?php esc_html_e( 'Database', 'site-internals' ); ?></h2>
					<p class="wpi-muted"><?php echo esc_html( $version ); ?><?php if ( ! empty( $records[0]['measured_at'] ) ) : ?>
						· <?php echo esc_html( DateDisplay::format( $records[0]['measured_at'] ) ); ?><?php endif; ?></p>
				</div>
				<div class="wpi-db-page-actions">
					<button type="button" class="button" data-wpi-db-export hidden><?php esc_html_e( 'Export JSON', 'site-internals' ); ?></button>
					<a class="button" href="<?php echo esc_url( $base . '#wpi-db-monitor' ); ?>"><?php esc_html_e( 'Live Monitor', 'site-internals' ); ?></a>
					<?php $run(); ?>
				</div>
			</header>
			<div class="wpi-db-kpis" aria-label="<?php esc_attr_e( 'Key database metrics', 'site-internals' ); ?>">
				<?php foreach ( $metrics as $metric ) : ?>
					<div class="panel wpi-db-kpi"><span><?php echo esc_html( $metric[0] ); ?></span><strong><?php echo esc_html( $metric[1] ); ?></strong><small><?php echo esc_html( $metric[2] ); ?></small></div>
				<?php endforeach; ?>
			</div>
			<div class="wpi-db-snapshots">
				<section class="panel"><h3><?php esc_html_e( 'Storage Breakdown', 'site-internals' ); ?></h3>
					<p class="wpi-muted"><?php esc_html_e( 'Recorded core table metadata and sampled option payloads.', 'site-internals' ); ?></p>
					<dl><div><dt><?php esc_html_e( 'Core data and indexes', 'site-internals' ); ?></dt><dd><?php echo esc_html( $size ); ?></dd></div>
					<div><dt><?php esc_html_e( 'Core tables visible', 'site-internals' ); ?></dt><dd><?php echo esc_html( $tables['visible_tables'] ?? $unknown ); ?></dd></div>
					<div><dt><?php esc_html_e( 'Sampled autoload', 'site-internals' ); ?></dt><dd><?php echo esc_html( $autoload ); ?></dd></div></dl>
				</section>
				<section class="panel"><h3><?php esc_html_e( 'Server Snapshot', 'site-internals' ); ?></h3>
					<p class="wpi-muted"><?php esc_html_e( 'From the latest saved checks.', 'site-internals' ); ?></p>
					<dl><div><dt><?php esc_html_e( 'Engine / version', 'site-internals' ); ?></dt><dd><?php echo esc_html( $version ); ?></dd></div>
					<div><dt><?php esc_html_e( 'Visible InnoDB tables', 'site-internals' ); ?></dt><dd><?php echo esc_html( isset( $tables['visible_tables'] ) ? $innodb : $unknown ); ?></dd></div>
					<div><dt><?php esc_html_e( 'Collation variants', 'site-internals' ); ?></dt><dd><?php echo esc_html( $tables['collation_variants'] ?? $unknown ); ?></dd></div></dl>
				</section>
			</div>
			<section class="panel wpi-db-tab-workspace">
				<nav class="wpi-db-tabs" aria-label="<?php esc_attr_e( 'Database workspace', 'site-internals' ); ?>">
					<?php foreach ( $tabs as $id => $label ) : ?>
						<a href="<?php echo esc_url( add_query_arg( 'wpi_db_tab', $id, $base ) ); ?>" <?php if ( $selected === $id ) { echo 'aria-current="page"'; } ?>><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
					<?php if ( ModuleAccess::allows( 'section', 'findings.history' ) ) : ?>
						<a href="<?php echo esc_url( $history ); ?>"><?php esc_html_e( 'History', 'site-internals' ); ?></a>
					<?php endif; ?>
				</nav>
				<div class="wpi-db-tab-content" data-wpi-db-tab="<?php echo esc_attr( $selected ); ?>">
					<?php
					if ( 'cleanup' === $selected ) {
						require_once __DIR__ . '/class-databasemaintenanceview.php';
						DatabaseMaintenanceView::render();
					} elseif ( 'autoload' === $selected ) {
						require_once __DIR__ . '/class-autoloadview.php';
						AutoloadView::render( $records );
					} elseif ( 'tables' === $selected ) {
						$checks( array_values( array_filter( $records, static function ( array $record ): bool {
							return 'database.tables' === $record['check_id'];
						} ) ), __( 'Core Table Evidence', 'site-internals' ) );
					} else {
						require_once __DIR__ . '/class-databasetaskmanager.php';
						DatabaseTaskManager::render();
						$checks( $records, __( 'Diagnostic Checks', 'site-internals' ) );
					}
					?>
				</div>
			</section>
		</div>
		<?php
	}

	/**
	 * Format a recorded byte count.
	 *
	 * @param mixed $value Recorded bytes.
	 * @return string
	 */
	private static function bytes( $value ): string {
		return is_numeric( $value ) ? size_format( (float) $value, 2 ) : __( 'Not recorded', 'site-internals' );
	}
}
