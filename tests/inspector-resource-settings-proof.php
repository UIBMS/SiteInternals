<?php
require_once __DIR__ . '/plugin-version-fixture.php';
/** Disposable native settings route proof. No WordPress site or database writes. */
define( 'ABSPATH', __DIR__ );
$GLOBALS['resource_options'] = array();
$GLOBALS['resource_allowed'] = true;
$GLOBALS['resource_actor'] = 1;
function get_option( $key, $default = false ) { return $GLOBALS['resource_options'][$key] ?? $default; }
function update_option( $key, $value, $autoload ) {
    if ( false !== $autoload ) { throw new RuntimeException( 'option autoloaded' ); }
    $GLOBALS['resource_options'][$key] = $value;
    return true;
}
function current_user_can( $cap ) { return $GLOBALS['resource_allowed']; }
function is_multisite() { return false; }
function get_current_user_id() { return $GLOBALS['resource_actor']; }
function wp_unslash( $s ) { return stripslashes( $s ); }
function sanitize_text_field( $s ) { return trim( strip_tags( $s ) ); }
function esc_html__( $s, $domain ) { return $s; }
function wp_die( $message, $title, $args ) { throw new DomainException( 'denied', $args['response'] ); }
function check_admin_referer( $action, $field ) {
    if ( 'wpi_inspector_resources' !== $action || 'valid' !== ( $_POST[$field] ?? '' ) ) { throw new DomainException( 'denied', 403 ); }
    return 1;
}
function wp_create_nonce( $action ) { return 'receipt-' . $action; }
function admin_url( $path ) { return 'https://example.invalid/wp-admin/' . $path; }
function add_query_arg( $args, $url ) { return $url . '&' . http_build_query( $args ); }
function nocache_headers() {}
function wp_send_json_success( $data ) { $GLOBALS['resource_response'] = $data; }
require dirname( __DIR__ ) . '/site-internals/src/Admin/class-inspectorsettings.php';
use UIBMS\WPInternals\Admin\InspectorSettings as S;
use UIBMS\WPInternals\Inspector\InspectorResources as R;
function prove( $ok, $why ) { if ( ! $ok ) { throw new RuntimeException( $why ); } }
function save_request( $post, $method = 'POST', $request = null ) {
    $_POST = $post;
    $_REQUEST = $request ?? $post;
    $_SERVER['REQUEST_METHOD'] = $method;
    $_SERVER['HTTP_X_WPI_NAVIGATION'] = '1';
    $GLOBALS['resource_response'] = null;
    try { S::save_resources(); } catch ( DomainException $e ) { return $e->getCode(); }
    return $GLOBALS['resource_response']['location'] ?? '';
}
$valid = array( 'action' => S::RESOURCE_ACTION, 'wpi_inspector_resources_nonce' => 'valid', 'memory_mib' => '256', 'report_mib' => '1024' );
$GLOBALS['resource_allowed'] = false;
prove( 403 === save_request( $valid ), 'capability guard' );
$GLOBALS['resource_allowed'] = true;
$GLOBALS['resource_actor'] = 0;
prove( 403 === save_request( $valid ), 'actor guard' );
$GLOBALS['resource_actor'] = 1;
prove( 403 === save_request( $valid, 'GET' ), 'method guard' );
prove( 403 === save_request( array_replace( $valid, array( 'action' => 'wpi_inspector_reset' ) ) ), 'operation guard' );
prove( 403 === save_request( array_diff_key( $valid, array( 'wpi_inspector_resources_nonce' => true ) ), 'POST', $valid ), 'query-only nonce guard' );
prove( 403 === save_request( array_replace( $valid, array( 'wpi_inspector_resources_nonce' => 'wrong' ) ) ), 'nonce guard' );
prove( R::DEFAULTS === R::read(), 'no unauthorized changes' );
prove( false !== strpos( save_request( $valid ), 'wpi_inspector_resources_result=saved' ), 'AJAX receipt' );
prove( array( 'memory_mib' => 256, 'report_mib' => 1024, 'cache_minutes' => 60 ) === R::read(), 'persisted new preferences' );
prove( false !== strpos( save_request( array_replace( $valid, array( 'memory_mib' => array( 512 ) ) ) ), 'wpi_inspector_resources_result=invalid' ), 'malformed save rejected' );
prove( array( 'memory_mib' => 256, 'report_mib' => 1024, 'cache_minutes' => 60 ) === R::read(), 'invalid save unchanged' );
foreach ( R::CACHE_CHOICES as $minutes ) {
    prove( false !== strpos( save_request( $valid + array( 'cache_minutes' => (string) $minutes ) ), 'wpi_inspector_resources_result=saved' ), 'accepted cache preference' );
    prove( $minutes === R::read()['cache_minutes'], 'cache persisted' );
}
prove( false !== strpos( save_request( $valid + array( 'cache_minutes' => '0' ) ), 'wpi_inspector_resources_result=saved' ), 'disable cache' );
$before = R::read();
foreach ( array( '1', '61', '015', '-1', array( 15 ), '15.0' ) as $bad ) {
    prove( false !== strpos( save_request( $valid + array( 'cache_minutes' => $bad ) ), 'wpi_inspector_resources_result=invalid' ), 'invalid cache rejected' );
    prove( R::read() === $before, 'invalid save unchanged' );
}
prove( false !== strpos( save_request( $valid ), 'wpi_inspector_resources_result=saved' ) && R::read() === $before, 'legacy form preserves saved cache policy' );
prove( false !== strpos( save_request( array_replace( $valid, array( 'memory_mib' => '0', 'report_mib' => '0', 'cache_minutes' => '60' ) ) ), 'wpi_inspector_resources_result=saved' ), 'restored defaults' );
prove( R::DEFAULTS === R::read(), 'read-back defaults' );
echo "PASS: authenticated POST, exact operation, capability/actor/nonce, AJAX receipt, persistence and malformed save rejection.\n";
