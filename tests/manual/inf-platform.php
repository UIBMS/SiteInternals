<?php
/**
 * Local route and runtime boundary checks. Run independently with PHP CLI.
 *
 * @package SiteInternals
 */

use UIBMS\WPInternals\Support\DatabaseRouting;
use UIBMS\WPInternals\Support\PlatformEvidence;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
// WordPress serializes array options using PHP's native byte format.
function maybe_serialize( array $value ) {
	return serialize( $value );
}

$plugin = dirname( __DIR__, 2 ) . '/site-internals';
require_once $plugin . '/src/Support/class-platformevidence.php';

class wpdb {}
class WP_SQLite_DB extends wpdb {}
class RoutedDatabase extends wpdb {}

foreach ( array(
	array( 'FreeBSD', 'cgi-fcgi', false, 'freebsd' ),
	array( 'WINNT', 'cgi-fcgi', false, 'windows' ),
	array( 'Linux', 'fpm-fcgi', false, 'other' ),
	array( 'Linux', 'cli', true, 'playground' ),
	array( 'WASI', 'cli', false, 'wasm' ),
	array( 'Emscripten', 'cli', false, 'wasm' ),
	array( 'Linux', 'wasm', false, 'wasm' ),
) as list( $os, $sapi, $marker, $expected ) ) {
	if ( $expected !== PlatformEvidence::target( $os, $sapi, $marker ) ) {
		throw new RuntimeException( 'Platform mismatch' );
	}
}
$wpdb = new WP_SQLite_DB();
if ( ! DatabaseRouting::sqlite( $wpdb ) || DatabaseRouting::standard( $wpdb ) || DatabaseRouting::sqlite( new RoutedDatabase() ) || ! DatabaseRouting::standard( new wpdb() ) ) {
	throw new RuntimeException( 'Database mismatch' );
}
$options = array(
	'uibms_wpi_automation_lifecycle'  => str_repeat( 'a', 32 ),
	'uibms_wpi_php_passive_rate'      => 100,
	'uibms_wpi_optimization_policies' => array(
		'core' => array(
			'page'     => 0,
			'modified' => '',
			'context'  => '',
			'paused'   => false,
			'rules'    => array( 'emoji' => '1' ),
		),
	),
);
function wp_load_alloptions() {
	return $GLOBALS['options'];
}
function get_option( $key, $fallback = false ) {
	return $GLOBALS['options'][ $key ] ?? $fallback;
}
function update_option( $key, $value, $autoload = null ) {
	$GLOBALS['options'][ $key ] = $value;
	return true;
}
function delete_option( $key ) {
	unset( $GLOBALS['options'][ $key ] );
	return true;
}
function is_multisite() {
	return false;
}
function is_admin() {
	return true;
}
function wp_doing_ajax() {
	return false;
}
function is_network_admin() {
	return false;
}
function is_user_admin() {
	return false;
}
function add_action( $hook, $callback ) {
	$GLOBALS['hooks'][] = $hook;
}
function register_activation_hook( $file, $callback ) {
	$GLOBALS['activation'] = $callback;
}
function register_deactivation_hook( $file, $callback ) {
	$GLOBALS['deactivation'] = $callback;
}
$hooks = array();
require $plugin . '/site-internals.php';
if ( array( 'admin_menu' ) !== $hooks || ! is_callable( $activation ) || $activation !== $deactivation ) {
	throw new RuntimeException( 'Unexpected limited-mode hooks' );
}
$protected = array( 'managed' => array( 'retained' => true ) );
$options['uibms_wpi_security'] = $protected;
foreach ( array( $deactivation, $activation ) as $callback ) {
	$old = $options['uibms_wpi_automation_lifecycle'];
	$callback( false );
	if ( $old === $options['uibms_wpi_automation_lifecycle'] || isset( $options['uibms_wpi_php_passive_rate'] )
		|| empty( $options['uibms_wpi_optimization_policies']['core']['paused'] )
		|| $protected !== $options['uibms_wpi_security'] ) {
		throw new RuntimeException( 'Retained option lifecycle failed' );
	}
}
define( 'WP_UNINSTALL_PLUGIN', true );
require $plugin . '/uninstall.php';
if ( class_exists( 'UIBMS\WPInternals\Privacy\Uninstall', false ) ) {
	throw new RuntimeException( 'Loaded MySQL cleanup' );
}
define( 'DB_ENGINE', 'SQLite' );
if ( DatabaseRouting::standard( new wpdb() ) ) {
	throw new RuntimeException( 'SQLite configuration ignored' );
}
