<?php
// Model WordPress's retry with sanitized UTF-8 rather than a strict PHP alias.
if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data, $options = 0, $depth = 512 ) {
		$json = json_encode( $data, $options, $depth );
		if ( false === $json && JSON_ERROR_UTF8 === json_last_error() ) {
			return json_encode( $data, $options | JSON_INVALID_UTF8_SUBSTITUTE, $depth );
		}
		return $json;
	}
}
/**
 * Isolated JSONL integrity, large-volume and relocation regression.
 * No WordPress site or database is used.
 */
define( 'ABSPATH', __DIR__ );
function wp_salt( $scheme ) { return 'isolated-batch4-proof'; }
require dirname( __DIR__ ) . '/site-internals/src/Inspector/class-inspectionjsonlreport.php';
require_once dirname( __DIR__ ) . '/site-internals/src/Inspector/class-inspectionanalysiscache.php';
require_once dirname( __DIR__ ) . '/site-internals/src/Inspector/class-nativestandards.php';
require_once dirname( __DIR__ ) . '/site-internals/src/Inspector/class-qualityscore.php';
use UIBMS\WPInternals\Inspector\InspectionAnalysisCache;
use UIBMS\WPInternals\Inspector\NativeStandards;
use UIBMS\WPInternals\Inspector\QualityScore;
use UIBMS\WPInternals\Inspector\InspectionJsonlReport;
use UIBMS\WPInternals\Inspector\InspectionScratch;
use UIBMS\WPInternals\Inspector\InspectionReportFailure;
use UIBMS\WPInternals\Inspector\FindingAssessment;

function verify_report( $condition, $why ) {
	if ( ! $condition ) {
		throw new RuntimeException( $why );
	}
}

function commit_rows( InspectionJsonlReport $report, array &$job, array $rows ): void {
	$report->append( $rows );
	foreach ( $rows as $row ) {
		++$job[ 'error' === $row['type'] ? 'errors' : 'warnings' ];
		foreach ( array_slice( FindingAssessment::row_filters( $row ), 2 ) as $filter ) {
			++$job['filter_counts'][ $filter ];
		}
	}
	$job['report_bytes'] = $report->checkpoint( $job['errors'], $job['warnings'], $job['filter_counts'] );
}
$base = str_replace( '\\', '/', realpath( sys_get_temp_dir() ) ) . '/wpi-jsonl-batch4-' . bin2hex( random_bytes( 8 ) );
$base = InspectionScratch::directory( $base );
$roots = array( InspectionScratch::directory( $base . '/first' ), InspectionScratch::directory( $base . '/second' ) );
$token = bin2hex( random_bytes( 32 ) );
$name = '/report-' . $token . '.jsonl';
$job = array( 'token' => $token, 'report_bytes' => 0, 'errors' => 0, 'warnings' => 0, 'filter_counts' => FindingAssessment::counts() );
$row = array(
	'type' => 'warning', 'code' => 'Generic.PHP.Test', 'message' => 'Example static finding.',
	'file' => 'src/example.php', 'line' => 1, 'column' => 2, 'severity' => 5,
	'category' => 'wordpress', 'status' => 'review', 'level' => 'moderate', 'profiles' => array( 'wpcs' ),
	'evidence' => array( array( 'message' => 'Example evidence.', 'profiles' => array( 'wpcs' ) ) ),
	'documented' => false, 'basis' => 'context_required',
);
try {
	$cache = new InspectionAnalysisCache( $base, 'fixture-secret' );
	$facts = array( 'lines' => 1, 'unknown' => 0, 'syntax' => false, 'security' => true, 'performance' => false, 'context_checked' => true, 'compatibility_checked' => true );
	$legacy_key = hash( 'sha256', implode( "\0", array( 'fixture/fixture.php', $row['file'], 'digest', PHP_VERSION, QualityScore::MODEL, NativeStandards::ARCHIVE_SHA256, '70400', '60400' ) ) );
	$key = InspectionAnalysisCache::key( 'fixture/fixture.php', $row['file'], 'digest', 70400, 60400 );
	$cache->put( $legacy_key, $facts, array( $row ) );
	$lossy = $row;
	$lossy['message'] = "Invalid byte: \xFF";
	$lossy_key = InspectionAnalysisCache::key( 'fixture/fixture.php', $row['file'], 'invalid-digest', 70400, 60400 );
	$cache->put( $lossy_key, $facts, array( $lossy ) );
	verify_report( null === $cache->get( $lossy_key, $row['file'] ), 'Lossy cached message bypasses report repair' );
	verify_report( $legacy_key !== $key && null === $cache->get( $key, $row['file'] ), 'Old potentially lossy cache entries must not be reused' );
	$cache->put( $key, $facts, array( $row ) );
	verify_report( array( $row ) === $cache->get( $key, $row['file'] )['rows'], 'Valid analysis cache round-trip changed' );
	$short_key = InspectionAnalysisCache::key( 'fixture/fixture.php', $row['file'], 'digest', 70400, 60400, 15 );
	verify_report( $short_key !== $key && null === $cache->get( $short_key, $row['file'] ), 'Short policy must not reuse longer-policy entry' );
	$started = time();
	$cache->put( $short_key, $facts, array( $row ), 15 );
	$slot = $base . '/analysis-cache/' . substr( $short_key, 0, 3 ) . '.json';
	$payload = json_decode( substr( file_get_contents( $slot ), 65 ), true );
	verify_report( $payload['expires'] >= $started + 900 && $payload['expires'] <= time() + 900, 'Selected expiry is applied' );
	verify_report( array( $row ) === $cache->get( $short_key, $row['file'] )['rows'], 'Short-policy cache works' );
	$disabled_key = InspectionAnalysisCache::key( 'fixture/fixture.php', $row['file'], 'disabled', 70400, 60400, 0 );
	$cache->put( $disabled_key, $facts, array( $row ), 0 );
	verify_report( null === $cache->get( $disabled_key, $row['file'] ), 'Disabled cache does not write' );
	$report = new InspectionJsonlReport( $roots[0], $job );
	$report->initialize();
	// Empty preflight loss can safely be recovered without losing any findings.
	unlink( $roots[0] . $name );
	$large = $row;
	$large['message'] = str_repeat( 'Long original observation. ', 9000 );
	$large['evidence'][0]['message'] = $large['message'];
	$invalid = $row;
	$invalid['line'] = 2;
	$invalid['message'] = "Invalid byte: \xFF";
	$invalid['evidence'][0]['message'] = "\xFE original evidence";
	verify_report( is_string( wp_json_encode( $invalid ) ), 'WordPress-style fallback fixture did not repair UTF-8' );
	commit_rows( $report, $job, array( $large, $invalid ) );
	$report->close();
	$report = new InspectionJsonlReport( $roots[0], $job );
	$rows = $report->slice( 'all', 0, 5 )['rows'];
	verify_report( $rows[0] === $large, 'Long original observation lost or truncated' );
	verify_report( ! empty( $rows[1]['encoding_repaired'] ) && base64_decode( $rows[1]['original_message_base64'], true ) === $invalid['message'] && base64_decode( $rows[1]['evidence'][0]['original_message_base64'], true ) === $invalid['evidence'][0]['message'], 'Invalid UTF-8 bytes lost' );
	$report->close();

	$total = 130000;
	for ( $i = 2; $i < $total; $i += 1000 ) {
		$batch = array();
		for ( $j = $i; $j < min( $total, $i + 1000 ); ++$j ) {
			$row['line'] = $j + 1;
			$batch[] = $row;
		}
		$report = new InspectionJsonlReport( $roots[0], $job );
		commit_rows( $report, $job, $batch );
		$report->close();
	}
	$checkpoint = $job['report_bytes'];
	$hash = hash_file( 'sha256', $roots[0] . $name );
	// Simulate an interrupted request with a speculative tail beyond the committed extent.
	file_put_contents( $roots[0] . $name, "uncommitted tail\n", FILE_APPEND );
	$report = new InspectionJsonlReport( $roots[0], $job );
	$relocated = $report->relocate( $roots[1] );
	verify_report( $hash === hash_file( 'sha256', $roots[1] . $name ), 'Relocation did not preserve the exact committed prefix' );
	verify_report( filesize( $roots[0] . $name ) > $checkpoint, 'Old report was modified before location commit' );
	$relocated->close();
	$report = new InspectionJsonlReport( $roots[1], $job );
	$last = $report->slice( 'status_review', $total - 5, 5 );
	verify_report( $last['rows'][4]['line'] === $total, 'Large filtered report paging' );
	$first = $report->slice( 'all', 0, 5 );
	$next = $report->slice( 'all', 5, 5, $first['next_cursor'] );
	verify_report( 6 === $next['rows'][0]['line'] && 10 === $next['rows'][4]['line'], 'Signed paging after relocation' );
	$stream = $report->download();
	$bytes = 0;
	$lines = 0;
	while ( $bytes < $stream['bytes'] ) {
		$chunk = fread( $stream['handle'], min( 65536, $stream['bytes'] - $bytes ) );
		if ( '' === $chunk ) {
			throw new RuntimeException( 'Truncated download' );
		}
		$bytes += strlen( $chunk );
		$lines += substr_count( $chunk, "\n" );
	}
	fclose( $stream['handle'] );
	verify_report( $bytes === $checkpoint && $lines === $total, 'Complete streamed export' );
	$row['line'] = $total + 1;
	commit_rows( $report, $job, array( $row ) );
	$report->close();
	$report = new InspectionJsonlReport( $roots[1], $job );
	verify_report( $report->slice( 'all', $total, 1 )['rows'][0]['line'] === $total + 1, 'Append after relocation' );
	$report->close();
	// Every independent filter partition must describe exactly the committed rows.
	$bad_job = $job;
	--$bad_job['filter_counts']['category_wordpress'];
	try {
		new InspectionJsonlReport( $roots[1], $bad_job );
		throw new RuntimeException( 'Inconsistent filter partition accepted' );
	} catch ( InspectionReportFailure $exception ) {
		verify_report( 'storage_report_data' === $exception->reason(), 'Wrong metadata fault' );
	}
	$bad_job = $job;
	$bad_job['errors'] = PHP_INT_MAX;
	try {
		new InspectionJsonlReport( $roots[1], $bad_job );
		throw new RuntimeException( 'Overflowing report counts accepted' );
	} catch ( InspectionReportFailure $exception ) {
		verify_report( 'storage_report_data' === $exception->reason(), 'Wrong overflow fault' );
	}
	$bad_row = $row;
	unset( $bad_row['message'] );
	try {
		$report->append( array( $bad_row ) );
		throw new RuntimeException( 'Missing report message accepted' );
	} catch ( InspectionReportFailure $exception ) {
		verify_report( 'storage_report_data' === $exception->reason(), 'Wrong row fault' );
	}
	$report->close();
	$path = $roots[1] . $name;
	$extra = json_encode( $row ) . "\n";
	file_put_contents( $path, $extra, FILE_APPEND );
	$bad_job = $job;
	$bad_job['report_bytes'] += strlen( $extra );
	try {
		$wrong = new InspectionJsonlReport( $roots[1], $bad_job );
		$wrong->slice( 'all', $total, 1 );
		throw new RuntimeException( 'Extra committed finding accepted' );
	} catch ( InspectionReportFailure $exception ) {
		verify_report( 'storage_report_data' === $exception->reason(), 'Wrong extra-row fault' );
	} finally {
		$wrong->close();
		$handle = fopen( $path, 'r+b' );
		ftruncate( $handle, $job['report_bytes'] );
		fclose( $handle );
	}
	// Verify a genuinely invalid classification cannot overwrite the committed evidence.
	$bad = $row;
	$bad['category'] = 'invalid';
	try {
		$report->append( array( $large, $bad ) );
		throw new RuntimeException( 'Invalid classification accepted' );
	} catch ( InspectionReportFailure $exception ) {
		verify_report( 'storage_report_data' === $exception->reason(), 'Wrong fault' );
	}
	$report->close();
	$report = new InspectionJsonlReport( $roots[1], $job );
	$report->check_committed();
	$report->close();
	echo "PASS: $total findings, $checkpoint committed bytes, oversized rows, UTF-8 preservation, signed paging, complete download, relocation and rollback\n";
} finally {
	if ( isset( $report ) ) {
		$report->close();
	}
	if ( isset( $relocated ) ) {
		$relocated->close();
	}
	foreach ( $roots as $root ) {
		if ( is_file( $root . $name ) ) {
			unlink( $root . $name );
		}
		rmdir( $root );
	}
	if ( isset( $cache ) ) {
		$cache->clear();
		rmdir( $base . '/analysis-cache' );
	}
	rmdir( $base );
}
