<?php
/** HC-02 through HC-04. Run in isolation with PHP CLI. */
use UIBMS\WPInternals\Support\MonitoringPolicy as Monitor;
use UIBMS\WPInternals\Support\LoginPolicy as Login;
use UIBMS\WPInternals\Support\EvidencePolicy as Evidence;
use UIBMS\WPInternals\Diagnostics\WebLogs;
use UIBMS\WPInternals\Admin\PreferenceCatalog as Preferences;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit;
}
define( 'ABSPATH', dirname( __DIR__, 2 ) . '/' );
foreach ( array( 'Diagnostics/class-weblogs', 'Support/class-loginpolicy', 'Admin/class-preferencecatalog', 'Diagnostics/class-storage', 'History/class-store', 'Automation/class-store', 'Monitoring/class-phpstats' ) as $file ) {
	require_once ABSPATH . 'site-internals/src/' . $file . '.php';
}
function hc_check( $ok, $case ) {
	if ( ! $ok ) {
		throw new RuntimeException( $case );
	}
}

foreach ( array( null, '', false, array(), NAN, INF, -1, 0, 79.999 ) as $low ) {
	hc_check( ! Monitor::warning( $low ), 'Missing or below threshold' );
}
foreach ( array( 80, '80.01', 120 ) as $high ) {
	hc_check( Monitor::warning( $high ), 'Inclusive gauge threshold' );
}
$now = 1700000000;
$body = '';
foreach ( array( 0.999, 1, 1.001, null ) as $seconds ) {
	$body .= json_encode( array( 'time' => gmdate( 'c', $now ), 'status' => 200, 'request_time' => $seconds, 'body_bytes_sent' => 42 ) ) . "\n";
	$stats = WebLogs::access( $body, $now, false );
	hc_check( isset( $stats['requests'] ), 'Usable log' );
	hc_check( null === $seconds ? ! isset( $stats['slow'] ) : (int) ( $seconds > 1 ) === $stats['slow'], 'Strict threshold or missing timing' );
}
hc_check( 60 === Monitor::SAMPLE_SECONDS && 59 === Monitor::MIN_ELAPSED && 65 === Monitor::MAX_ELAPSED && 12 === Monitor::SERIES_LENGTH && 900 === Monitor::SAMPLE_TTL, 'Sample compatibility' );

$rate = array( 'rate' => '1' );
$lock = array( 'lockout' => '1' );
$both = $rate + $lock;
$row = array( 'short_until' => 0, 'long_until' => 0, 'short_count' => 0, 'long_count' => 0 );
for ( $i = 1; $i <= 5; ++$i ) {
	$row = Login::next_attempt( $row, $both, 1000 );
	hc_check( $row && $row['short_count'] === $i && $row['long_count'] === $i, 'Five initial attempts' );
}
hc_check( null === Login::next_attempt( $row, $both, 1059 ), 'Short boundary' );
$changed = Login::next_attempt( $row, $lock, 1059 );
hc_check( 6 === $changed['long_count'] && null === Login::next_attempt( $changed, $rate, 1059 ), 'Switch preserves active count' );
for ( $i = 6; $i <= 10; ++$i ) {
	$row = Login::next_attempt( $row, $both, 1060 );
	hc_check( $row && $row['short_count'] === $i - 5 && $row['long_count'] === $i, 'Short reset and long persistence' );
}
hc_check( null === Login::next_attempt( $row, $both, 1899 ), 'Long boundary' );
hc_check( null !== Login::next_attempt( $row, $rate, 1899 ), 'Independent switches' );
$reset = Login::next_attempt( $row, $both, 1900 );
hc_check( 1 === $reset['short_count'] && 1 === $reset['long_count'] && 1960 === $reset['short_until'] && 2800 === $reset['long_until'], 'Recovery at expiry' );

foreach ( array( 3, 6, 12 ) as $window ) {
	$prefs = Preferences::resolve( array( 'php_report_window' => $window, 'history_range' => '24h', 'retention' => 1 ) );
	hc_check( $window === $prefs['php_report_window'] && ! isset( $prefs['retention'] ), 'Display only' );
	hc_check( 12 === UIBMS\WPInternals\Monitoring\PhpStats::SLOTS && 300 === UIBMS\WPInternals\Monitoring\PhpStats::SECONDS, 'PHP slot identities' );
	hc_check( 30 === UIBMS\WPInternals\Diagnostics\Storage::RETENTION_DAYS && 500 === UIBMS\WPInternals\Diagnostics\Storage::MAX_ROWS && 20 === UIBMS\WPInternals\Diagnostics\Storage::HISTORY_LIMIT, 'Diagnostic retention and read depth' );
	hc_check( 2592000 === UIBMS\WPInternals\History\Store::RETENTION && 500 === UIBMS\WPInternals\History\Store::MANUAL_CAP && 900 === UIBMS\WPInternals\History\Store::SCHEDULED_CAP && 30 === UIBMS\WPInternals\History\Store::LANE_CAP, 'Independent history ceilings' );
	hc_check( 2592000 === UIBMS\WPInternals\Automation\Store::RETENTION && 100 === UIBMS\WPInternals\Automation\Store::MAX_ALERTS, 'Alert retention' );
}
echo "HC-02, HC-03 and HC-04 policy contracts passed\n";
