<?php
/** Local W3C status classification fixture. No HTTP requests. */
use UIBMS\WPInternals\Diagnostics\WebLogs;

defined( 'ABSPATH' ) || define( 'ABSPATH', __DIR__ . '/' );
require_once dirname( __DIR__ ) . '/site-internals/src/Diagnostics/class-weblogs.php';

$now  = strtotime( '2026-12-31 12:00:00 UTC' );
$text = "#Fields: date time sc-status sc-bytes\n";
foreach ( array( 101, 200, 301, 404, 500 ) as $status ) {
	$text .= "2026-12-31 11:59:30 $status 0\n";
}
$stats = WebLogs::access( $text, $now, false );
foreach ( array( '1xx', '2xx', '3xx', '4xx', '5xx', '404', '500' ) as $bucket ) {
	if ( 1 !== ( $stats[ $bucket ] ?? null ) ) {
		throw new RuntimeException( 'Incorrect W3C status classification' );
	}
}
if ( 5 !== $stats['requests'] || array() !== WebLogs::access( $text . "invalid\n", $now, false ) ) {
	throw new RuntimeException( 'Invalid W3C count or malformed input accepted' );
}
