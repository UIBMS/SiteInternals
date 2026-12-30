<?php
/** Local Web Server regression checks. Run from the repository root with PHP CLI only. */
if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit;
}
define( 'ABSPATH', getcwd() . '/' );
define( 'DAY_IN_SECONDS', 86400 );
define( 'HOUR_IN_SECONDS', 3600 );

use UIBMS\WPInternals\Diagnostics\WebLogs;
use UIBMS\WPInternals\Diagnostics\WebStatus;
use UIBMS\WPInternals\Diagnostics\WebServer;
use UIBMS\WPInternals\Diagnostics\PhpPerformance;
require_once ABSPATH . 'site-internals/src/Diagnostics/class-weblogs.php';
require_once ABSPATH . 'site-internals/src/Diagnostics/class-webstatus.php';
require_once ABSPATH . 'site-internals/src/Diagnostics/class-webserver.php';
require_once ABSPATH . 'site-internals/src/Diagnostics/class-phpperformance.php';

function wsi_expect( $condition, $case ) {
	if ( ! $condition ) {
		throw new RuntimeException( $case );
	}
}
function __( $value ) { return $value; }
function wp_unslash( $value ) { return $value; }
function sanitize_text_field( $value ) { return $value; }
function get_current_user_id() { return 1; }
function get_transient( $key ) { return $GLOBALS['prior'] ?? false; }
function set_transient( $key, $value, $ttl ) {
	wsi_expect( 900 === $ttl, 'Unexpected TTL' );
	$GLOBALS['prior'] = $value;
	return true;
}
function apply_filters( $name, $value, $family ) {
	if ( 'fail' === $GLOBALS['mode'] ) {
		throw new RuntimeException( 'Private provider error' );
	}
	return array( 'site' => array( 'requests' => 1 ) );
}
function wp_remote_get( $url, $settings ) {
	throw new RuntimeException( 'No HTTP allowed' );
}

$parse = new ReflectionMethod( WebServer::class, 'status' );
if ( PHP_VERSION_ID < 80100 ) {
	$parse->setAccessible( true );
}
$nginx = "Active connections: 1\r\nserver accepts handled requests\r\n 108445 108445 212660\r\nReading: 0 Writing: 1 Waiting: 0\r\n";
foreach ( array( 'nginx', 'angie' ) as $family ) {
	wsi_expect( 212660 === $parse->invoke( null, $family, $nginx )['total'], 'Native status' );
	wsi_expect( ! $parse->invoke( null, $family, $nginx . 'incomplete' ), 'Trailing data' );
}
$apache = $parse->invoke( null, 'apache', "BusyWorkers: 2\r\nIdleWorkers: 0\r\nScoreboard: WK\r\n" );
wsi_expect( 1 === $apache['keepalive'] && 0.0 === $apache['idle'], 'CRLF scoreboard and zero' );
wsi_expect( 2.0 === $parse->invoke( null, 'lighttpd', "BusyServers: 2\n" )['busy'], 'Lighttpd' );
foreach ( array( 'openlitespeed', 'litespeed' ) as $family ) {
	$ls = $parse->invoke( null, $family, "PLAINCONN: 12, SSLCONN: 10\n  REQ_RATE [private]:\nTOT_REQS: 99\n" );
	wsi_expect( 22 === $ls['active'] && ! isset( $ls['total'] ), 'Tenant report isolation' );
}
$pool = PhpPerformance::fpm( array( 'active-processes' => 2, 'idle-processes' => 1, 'total-processes' => 3, 'listen-queue' => 0, 'procs' => array( 'private' ) ), '', '' );
wsi_expect( array( 'active' => 2, 'idle' => 1, 'total' => 3, 'queue' => 0 ) === $pool, 'FPM aggregate boundary' );

$now = time();
$prior = array( 'time' => $now - 60, 'count' => 120, 'series' => array_fill( 0, 11, 12 ) );
wsi_expect( 12 === count( WebStatus::sample( 'nginx', 240 ) ), 'Minute twelve' );
wsi_expect( array() === WebStatus::sample( 'nginx', 241 ), 'No stale minute on rapid restart' );
$prior['time'] = time() - 150;
wsi_expect( array() === WebStatus::sample( 'nginx', 320 ), 'Visibility gap' );
$prior['time'] = time() - 60;
wsi_expect( array() === WebStatus::sample( 'nginx', 4 ), 'Counter reset' );
$prior['time'] = array();
wsi_expect( array() === WebStatus::sample( 'nginx', 12 ), 'Invalid transient' );

$path = tempnam( sys_get_temp_dir(), 'wsi' );
wsi_expect( false !== $path && ! file_exists( $path . '.1' ), 'Test path' );
$reader = new ReflectionMethod( WebLogs::class, 'lines' );
if ( PHP_VERSION_ID < 80100 ) {
	$reader->setAccessible( true );
}
try {
	$line = json_encode( array( 'time' => gmdate( 'c', $now ), 'status' => 502, 'body_bytes_sent' => 10 ) ) . "\n";
	file_put_contents( $path, $line );
	rename( $path, $path . '.1' );
	file_put_contents( $path, $line . '{"unfinished":' );
	clearstatcache();
	list( $body, $cut ) = $reader->invoke( null, $path, 4096 );
	$result = WebLogs::access( $body, $now, $cut );
	wsi_expect( 2 === $result['502'] && 20 === $result['bytes'], 'Rotation and partial final write' );
	list( $body, $cut ) = $reader->invoke( null, $path, 90 );
	wsi_expect( ! WebLogs::access( $body, $now, $cut ), 'Unresolved truncated window' );
} finally {
	unlink( $path );
	unlink( $path . '.1' );
}
$fields = "#Fields: date  time\tsc-status sc-bytes time-taken\r\n";
$line = gmdate( 'Y-m-d H:i:s', $now ) . " 200  400 20\r\n";
wsi_expect( 20.0 === WebLogs::access( $fields . $line, $now, false )['mean_ms'], 'W3C whitespace' );
wsi_expect( ! WebLogs::access( $fields . "today now 200 1 4\n", $now, false ), 'W3C timestamp' );
wsi_expect( ! WebLogs::access( $fields . str_repeat( ' ', 100000 ) . 'bad' . "\n", $now, false ), 'Invalid W3C' );
$mode = 'fail';
$_SERVER['SERVER_SOFTWARE'] = 'nginx';
$report = WebServer::snapshot( true );
wsi_expect( 'Host adapter unavailable' === $report[4]['status'] && false === strpos( json_encode( $report ), 'Private provider error' ), 'Provider failure' );
$mode = 'proxy';
define( 'WP_PROXY_HOST', 'example.invalid' );
$report = WebServer::snapshot( true );
wsi_expect( false !== strpos( $report[4]['status'], 'policy' ), 'Proxy policy' );
echo "WSI-14 offline regressions passed\n";
