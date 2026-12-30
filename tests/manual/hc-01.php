<?php
/** HC-01 contract, legacy defaults and multisite isolation. Run with PHP CLI. */
use UIBMS\WPInternals\Admin\MonitoringPreferences as Preferences;
use UIBMS\WPInternals\Admin\PreferenceCatalog as Catalog;

define( 'ABSPATH', __DIR__ );
$blog = 1;
$user = 42;
$allowed = true;
$super = true;
$records = array();
$wpdb = new class() {
	public function get_blog_prefix() {
		return 'wp_' . $GLOBALS['blog'] . '_';
	}
};
function is_multisite() { return true; }
function is_super_admin() { return $GLOBALS['super']; }
function get_current_user_id() { return $GLOBALS['user']; }
function current_user_can( $cap ) { return $GLOBALS['allowed']; }
function get_user_option( $key ) { throw new RuntimeException( 'Global fallback' ); }
function get_user_meta( $id, $key, $single ) { return $GLOBALS['records'][ $id ][ $key ] ?? ''; }
function verify_hc( $condition, $case ) {
	if ( ! $condition ) {
		throw new RuntimeException( $case );
	}
}

require_once dirname( __DIR__, 2 ) . '/site-internals/src/Admin/class-monitoringpreferences.php';
$defaults = array(
	'live' => true, 'interval' => 30, 'missing_open' => false,
	'inspector_page_size' => 5, 'success_notice_seconds' => 5, 'plugin_inventory_page_size' => 50,
	'infrastructure_trend_samples' => 12, 'php_report_window' => 12, 'database_chart_samples' => 60,
	'history_range' => '7d', 'report_format' => 'pdf', 'report_detail' => 'standard',
	'php' => array( 'live' => false, 'interval' => 30 ),
);
verify_hc( Preferences::defaults() === $defaults && count( Catalog::definitions() ) === 14, 'Baseline defaults' );
foreach ( Catalog::definitions() as $key => $rule ) {
	verify_hc( $rule['owner'] && 'user_site' === $rule['scope'] && array( 'valid_saved', 'default' ) === $rule['precedence'], $key );
	verify_hc( Catalog::accepts( $key, $rule['default'] ) && ! Catalog::accepts( $key, array() ) && ! Catalog::accepts( $key, null ), $key );
	if ( isset( $rule['choices'] ) ) {
		foreach ( $rule['choices'] as $choice ) {
			verify_hc( Catalog::accepts( $key, $choice ), $key );
		}
		verify_hc( ! Catalog::accepts( $key, is_int( $rule['default'] ) ? 999 : 'unknown' ), $key );
	}
}
foreach ( array( 'interval', 'php.interval' ) as $key ) {
	foreach ( array( 1, 359999 ) as $n ) {
		verify_hc( Catalog::accepts( $key, $n ), $key );
	}
	foreach ( array( '30', 0, 360000, true, 1.5 ) as $n ) {
		verify_hc( ! Catalog::accepts( $key, $n ), $key );
	}
}
verify_hc( Preferences::normalize( array( 'php' => new stdClass(), 'live' => 1, 'other' => 3 ) ) === $defaults, 'Invalid record' );
$records[42]['wp_1_wpi_infrastructure_preferences'] = array( 'interval' => 60, 'php' => array( 'live' => true ), 'report_format' => 'csv' );
verify_hc( Preferences::read()['php']['live'] && Preferences::read()['interval'] === 60, 'Legacy record' );
$blog = 2;
verify_hc( Preferences::read() === $defaults, 'Other site' );
$blog = 1;
$user = 43;
verify_hc( Preferences::read() === $defaults, 'Other user' );
$user = 42;
$super = false;
verify_hc( Preferences::read() === array_replace( $defaults, array( 'report_format' => 'csv' ) ), 'Restricted site admin' );
$allowed = false;
verify_hc( Preferences::read() === $defaults && ! Preferences::stored(), 'No capability' );
echo "HC-01 preference checks passed\n";
