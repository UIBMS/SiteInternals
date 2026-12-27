<?php
/** Focused disposable proof: preference validation, native storage semantics and report budgets. */
define( 'ABSPATH', __DIR__ );
$GLOBALS['resource_opts'] = array();
function get_option( $key, $default = false ) { return $GLOBALS['resource_opts'][$key] ?? $default; }
function update_option( $key, $value, $autoload ) {
    if ( false !== $autoload ) { throw new RuntimeException( 'option autoloaded' ); }
    if ( ! empty( $GLOBALS['reject_write'] ) ) { return false; }
    $GLOBALS['resource_opts'][$key] = $value;
    return true;
}
function wp_json_encode( $data, $flags = 0 ) { return json_encode( $data, $flags ); }
function wp_salt( $scheme ) { return 'isolated-resource-preferences-proof'; }
require dirname( __DIR__ ) . '/site-internals/src/Inspector/class-inspectionjsonlreport.php';
use UIBMS\WPInternals\Inspector\InspectorResources as R;
use UIBMS\WPInternals\Inspector\InspectionJsonlReport;
use UIBMS\WPInternals\Inspector\InspectionReportFailure;
use UIBMS\WPInternals\Inspector\InspectionScratch;
use UIBMS\WPInternals\Inspector\FindingAssessment;
function prove( $ok, $why ) { if ( ! $ok ) { throw new RuntimeException( $why ); } }
prove( R::read() === R::DEFAULTS, 'default policy' );
$legacy = array( 'memory_mib' => 256, 'report_mib' => 128 );
$GLOBALS['resource_opts'][R::OPTION] = $legacy;
prove( R::read() === $legacy + array( 'cache_minutes' => 60 ) && R::valid_snapshot( $legacy ), 'legacy saved budgets and job snapshot preserved' );
prove( R::valid_snapshot( $legacy + array( 'cache_minutes' => 0 ) ) && ! R::valid_snapshot( $legacy + array( 'cache_minutes' => 61 ) ), 'strict new snapshot policy' );
$GLOBALS['resource_opts'][R::OPTION] = $legacy + array( 'cache_minutes' => 'invalid' );
prove( R::read() === $legacy + array( 'cache_minutes' => 60 ), 'malformed new policy does not discard legacy budgets' );
foreach ( array( '-1', '31', '1e6', '1.5', '0001', '999999999999999999999999', array( 512 ) ) as $bad ) {
    prove( null === R::parse( array( 'memory_mib' => $bad, 'report_mib' => '0' ) ), 'reject malformed memory' );
}
foreach ( array( '-1', '1.1', '1e7', '99999999999999999999999', array( 1 ) ) as $bad ) {
    prove( null === R::parse( array( 'memory_mib' => '0', 'report_mib' => $bad ) ), 'reject malformed report' );
}
$prefs = R::parse( array( 'memory_mib' => '256', 'report_mib' => '128' ) );
prove( R::save( $prefs ) && R::read() === $prefs, 'save/reload site option' );
$GLOBALS['reject_write'] = true;
prove( ! R::save( R::DEFAULTS ) && R::read() === $prefs, 'write failure not successful' );
unset( $GLOBALS['reject_write'] );
prove( R::save( R::DEFAULTS ) && R::read() === R::DEFAULTS, 'restore default' );
$GLOBALS['resource_opts'][R::OPTION] = array( 'memory_mib' => 'bad' );
prove( R::read() === R::DEFAULTS && R::save( R::DEFAULTS ), 'malformed option fallback and repair' );
prove( R::available_memory( 512 * R::MIB, 100 * R::MIB, 1024 ) === 412 * R::MIB, 'host limit wins' );
prove( R::available_memory( 512 * R::MIB, 100 * R::MIB, 256 ) === 256 * R::MIB, 'administrator cap wins' );
prove( R::available_memory( PHP_INT_MAX, 0, 0 ) === 128 * R::MIB, 'automatic unadvertised host default' );
prove( R::available_memory( PHP_INT_MAX, 0, 512 ) === 512 * R::MIB, 'custom unadvertised host headroom' );
prove( R::available_memory( 0, R::MIB, 512 ) === 0, 'unknown host fails closed' );
$root = InspectionScratch::directory( str_replace( '\\', '/', realpath( sys_get_temp_dir() ) ) . '/wpi-resource-proof-' . bin2hex( random_bytes( 8 ) ) );
$token = bin2hex( random_bytes( 32 ) );
$job = array( 'token' => $token, 'report_bytes' => 0, 'errors' => 0, 'warnings' => 0, 'filter_counts' => FindingAssessment::counts(), 'resources' => array( 'memory_mib' => 0, 'report_mib' => 1 ) );
$row = array( 'type' => 'warning', 'code' => 'Generic.PHP.Test', 'message' => str_repeat( 'x', 600000 ), 'file' => 'a.php', 'line' => 1, 'column' => 1, 'severity' => 5, 'category' => 'wordpress', 'status' => 'review', 'level' => 'moderate', 'profiles' => array( 'wpcs' ), 'evidence' => array(), 'documented' => false );
try {
    $report = new InspectionJsonlReport( $root, $job );
    $report->initialize();
    $report->append( array( $row ) );
    $job['warnings'] = 1;
    foreach ( array_slice( FindingAssessment::row_filters( $row ), 2 ) as $filter ) { ++$job['filter_counts'][$filter]; }
    $job['report_bytes'] = $report->checkpoint( 0, 1, $job['filter_counts'] );
    $report->close();
    $report = new InspectionJsonlReport( $root, $job );
    try { $report->append( array( $row ) ); throw new RuntimeException( 'report budget ignored' ); }
    catch ( InspectionReportFailure $e ) { prove( $e->reason() === 'storage_report_budget', 'typed limit' ); }
    $report->close();
    $report = new InspectionJsonlReport( $root, $job );
    $report->check_committed();
    prove( filesize( $root . '/report-' . $token . '.jsonl' ) === $job['report_bytes'], 'committed prefix intact' );
    $report->close();
    // Existing report access is independent of changed site preferences.
    $job['resources']['report_mib'] = 0;
    $report = new InspectionJsonlReport( $root, $job );
    $report->append( array( $row ) );
    ++$job['warnings'];
    foreach ( array_slice( FindingAssessment::row_filters( $row ), 2 ) as $filter ) { ++$job['filter_counts'][$filter]; }
    prove( $report->checkpoint( 0, 2, $job['filter_counts'] ) > R::MIB, 'unlimited policy writes beyond explicit cap' );
    $report->close();
} finally { if ( isset( $report ) ) { $report->close(); } unlink( $root . '/report-' . $token . '.jsonl' ); rmdir( $root ); }
echo "PASS: default/invalid/saved resource preferences, host clamp, typed report budget, preserved committed extent and unlimited report.\n";
