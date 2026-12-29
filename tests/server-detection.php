<?php
/**
 * SRV-01. Run in a fresh CLI process without WordPress, network or storage.
 */

use UIBMS\WPInternals\Support\ServerDetection;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
require_once dirname( __DIR__ ) . '/site-internals/src/Support/class-serverdetection.php';

function wp_unslash( $text ) {
	return stripslashes( $text );
}
function sanitize_text_field( $text ) {
	return trim( strip_tags( $text ) );
}
function __( $text, $domain ) {
	return $text;
}
function assert_detection( $actual, $expected, $case ) {
	if ( $actual !== $expected ) {
		throw new RuntimeException( "$case expected $expected, got $actual" );
	}
}

$cases = array(
	'Apache/2.4.58 (Ubuntu) OpenSSL/3' => array( 'apache', 'Apache' ),
	'APACHE'                          => array( 'apache', 'Apache' ),
	'LiteSpeed'                       => array( 'litespeed', 'LiteSpeed' ),
	'LiteSpeed Web Server Enterprise'  => array( 'litespeed', 'LiteSpeed' ),
	'LiteSpeed/1.9.6 Open'           => array( 'openlitespeed', 'OpenLiteSpeed' ),
	'OpenLiteSpeed/1.8'               => array( 'openlitespeed', 'OpenLiteSpeed' ),
	'open litespeed'                  => array( 'openlitespeed', 'OpenLiteSpeed' ),
	'Open-LiteSpeed'                  => array( 'openlitespeed', 'OpenLiteSpeed' ),
	'nginx/1.24.0 (Ubuntu)'           => array( 'nginx', 'Nginx' ),
	'NGINX'                           => array( 'nginx', 'Nginx' ),
	'Angie/1.7.0'                     => array( 'angie', 'Angie' ),
	'Microsoft-IIS/10.0'              => array( 'iis', 'Microsoft IIS' ),
	'IIS'                             => array( 'iis', 'Microsoft IIS' ),
	'lighttpd/1.4.77'                 => array( 'lighttpd', 'Lighttpd' ),
	'nginx/1.2 (Apache/2.4)'          => array( 'mixed', 'Multiple servers reported' ),
	'Apache,LiteSpeed'                => array( 'mixed', 'Multiple servers reported' ),
	'nginx nginx/1.27'                => array( 'nginx', 'Nginx' ),
	'Apache-Coyote/1.1'               => array( 'unknown', 'Unknown' ),
	'Apache Tomcat/10'                => array( 'unknown', 'Unknown' ),
	'LiteSpeed Cache'                 => array( 'unknown', 'Unknown' ),
	'fakenginx/2'                     => array( 'unknown', 'Unknown' ),
	'nginx-like'                      => array( 'unknown', 'Unknown' ),
	'cloudflare'                      => array( 'unknown', 'Unknown' ),
	''                                => array( 'unknown', 'Unknown' ),
);
$_SERVER['HTTP_X_FORWARDED_SERVER'] = 'Apache';
$_SERVER['HTTP_SERVER_SOFTWARE']    = 'nginx';
$_SERVER['HTTP_X_LITESPEED_CACHE']  = 'hit';
$_SERVER['HTTP_CF_RAY']             = 'fixture';
foreach ( $cases as $banner => $expected ) {
	$_SERVER['SERVER_SOFTWARE'] = $banner;
	$before                     = $_SERVER;
	assert_detection( ServerDetection::current(), $expected[0], $banner );
	assert_detection( ServerDetection::label(), $expected[1], $banner );
	if ( $_SERVER !== $before ) {
		throw new RuntimeException( 'Changed request data' );
	}
}
foreach ( array( null, false, array( 'Apache' ), '<b>nginx</b>', "nginx\nApache", 'Apache/' . str_repeat( 'x', 510 ), str_repeat( 'x', 4097 ) ) as $bad ) {
	$_SERVER['SERVER_SOFTWARE'] = $bad;
	assert_detection( ServerDetection::current(), 'unknown', 'malformed' );
}
unset( $_SERVER['SERVER_SOFTWARE'] );
assert_detection( ServerDetection::current(), 'unknown', 'missing' );
assert_detection( ServerDetection::identify( '', 'apache2handler' ), 'apache', 'Apache module' );
assert_detection( ServerDetection::identify( 'nginx', 'apache2handler' ), 'mixed', 'conflicting evidence' );
assert_detection( ServerDetection::identify( '', 'litespeed' ), 'unknown', 'LSAPI alone' );
assert_detection( ServerDetection::identify( '', 'fpm-fcgi' ), 'unknown', 'FPM alone' );
echo "PASS SRV-01 reported families, safe labels, mixed evidence, request isolation and unknown inputs\n";
