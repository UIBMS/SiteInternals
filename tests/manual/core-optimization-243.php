<?php
/** Standalone CLI regression cases. Run with php tests/manual/core-optimization-243.php. */
use UIBMS\WPInternals\Optimization\PolicyRuntime;
use UIBMS\WPInternals\Optimization\Scope;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit;
}
define( 'ABSPATH', dirname( __DIR__, 2 ) . '/' );
require_once ABSPATH . 'site-internals/src/Optimization/class-policyruntime.php';

function verify_opt( $value, $message ) {
	if ( ! $value ) {
		throw new RuntimeException( $message );
	}
}

class WP_Post {
	public $post_type = 'page';
	public $post_status = 'publish';
	public $post_password = '';
}
function get_post( $id ) { return in_array( $id, array( 5, 6 ), true ) ? new WP_Post() : null; }
function get_post_types() { return array( 'post', 'page' ); }
function get_option( $key ) { return array( 'show_on_front' => 'page', 'page_for_posts' => 6 )[ $key ] ?? false; }
function is_home() { return 'blog' === $GLOBALS['route']; }
function is_shop() { return 'shop' === $GLOBALS['route']; }
function is_post_type_archive( $type ) { return 'product' === $type && is_shop(); }
function wc_get_page_id( $type ) { return 'shop' === $type ? 5 : -1; }
function is_singular( $type = '' ) { return 'post' === $GLOBALS['route'] && ( ! $type || 'post' === $type ); }
function get_queried_object_id() { return 7; }
function is_page() { return false; }
function wp_unslash( $s ) { return stripslashes( $s ); }
function add_filter( $hook, $callback, $priority ) { $GLOBALS['callback'] = $callback; }
function has_filter() { return true; }

foreach ( array( 'shop' => '5', 'blog' => '6', 'post' => '7' ) as $route => $id ) {
	$selected = array( 'scope' => Scope::definition( 'selected', $id ) );
	verify_opt( Scope::matches( $selected ), 'Missing selection ' . $route );
	$selected['scope']['exclude'] = $id;
	verify_opt( ! Scope::matches( $selected ), 'Exclusion priority ' . $route );
	verify_opt( ! Scope::matches( array( 'scope' => Scope::definition( 'global', '', $id ) ) ), 'Global exclusion ' . $route );
}
$route = 'category';
verify_opt( ! Scope::matches( array( 'scope' => Scope::definition( 'selected', '5,6,7' ) ) ), 'Archive ID collision' );
$route = 'post';

function invoke_opt( $class, $method, ...$args ) {
	$call = new ReflectionMethod( $class, $method );
	if ( PHP_VERSION_ID < 80100 ) {
		$call->setAccessible( true );
	}
	return $call->invoke( null, ...$args );
}
foreach ( array(
	'' => true, 'p=7' => true, 'p=5' => false, 'page_id=7' => false,
	'utm_source=a&utm_campaign=summer%20sale' => true,
	'preview=true' => false, 'utm_source=x&add-to-cart=1' => false,
	'utm_source=x&utm_source=y' => false, 'utm_term[]=foo' => false,
	'utm_source=' . str_repeat( 'x', 2049 ) => false,
) as $query => $expected ) {
	$_SERVER['QUERY_STRING'] = $query;
	verify_opt( $expected === invoke_opt( Scope::class, 'eligible_query' ), 'Query guard' );
}
invoke_opt( PolicyRuntime::class, 'heartbeat', 90 );
verify_opt( array( 'nonce' => 'test', 'interval' => 90 ) === $callback( array( 'nonce' => 'test' ) ), 'Heartbeat nonce' );
verify_opt( array( 'interval' => 25 ) === $callback( array( 'interval' => 25 ) ), 'Custom interval' );

$styles = (object) array(
	'registered' => array(
		'admin' => (object) array( 'deps' => array( 'dashicons' ) ),
		'child' => (object) array( 'deps' => array( 'admin' ) ),
	),
	'queue' => array( 'dashicons' ),
);
verify_opt( ! invoke_opt( PolicyRuntime::class, 'style_required', $styles, 'dashicons' ), 'Unused registration' );
$styles->queue[] = 'child';
verify_opt( invoke_opt( PolicyRuntime::class, 'style_required', $styles, 'dashicons' ), 'Indirect dependency' );
echo "Core Optimization scope, Heartbeat and style dependencies passed\n";
