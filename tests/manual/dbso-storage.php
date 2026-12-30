<?php
/** Standalone CLI regression fixture. Uses in-memory wpdb operations only. */
use UIBMS\WPInternals\Diagnostics\CoreReportStore as Store;
use UIBMS\WPInternals\Diagnostics\AdvisoryEvidence;
use UIBMS\WPInternals\Diagnostics\CoreWorkflow as Workflow;
use UIBMS\WPInternals\Diagnostics\ComponentAdvisory as Advisory;
use UIBMS\WPInternals\Inspector\AssessmentStorage as Codec;
use UIBMS\WPInternals\Inspector\QualityScore;
use UIBMS\WPInternals\Inspector\FindingAssessment;
use UIBMS\WPInternals\Inspector\ParallelInspectionStore as Parallel;
use UIBMS\WPInternals\Inspector\NativeProgressiveStore as Legacy;
use UIBMS\WPInternals\Inspector\InspectionJsonlReport;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
define( 'DB_NAME', 'test' );
define( 'ARRAY_A', 'ARRAY_A' );
function wp_json_encode( $v, $flags = 0 ) { return json_encode( $v, $flags ); }
function wp_generate_uuid4() { return 'a0000000-0000-4000-8000-000000000001'; }
function wp_salt() { return 'fixture'; }
function get_current_blog_id() { return 1; }
function current_user_can() { return true; }
function is_multisite() { return false; }
function verify_dbso( $ok, $what ) {
	if ( ! $ok ) {
		throw new RuntimeException( $what );
	}
}
function invoke_dbso( $class, $method, ...$args ) {
	$ref = new ReflectionMethod( $class, $method );
	if ( PHP_VERSION_ID < 80100 ) {
		$ref->setAccessible( true );
	}
	return $ref->invoke( is_string( $class ) ? null : $class, ...$args );
}
$src = dirname( __DIR__, 2 ) . '/site-internals/src/';
require_once $src . 'Diagnostics/class-coreworkflow.php';
require_once $src . 'Diagnostics/class-componentadvisory.php';
require_once $src . 'Inspector/class-progressiveinspectioncontroller.php';
require_once $src . 'Inspector/class-parallelinspectionstore.php';
require_once $src . 'Inspector/class-inspectiontarget.php';

final class DbsoFixture {
	public $prefix = 'site_';
	public $last_error = '';
	public $fail = '';
	public $rows = array();
	public $deletes = array();
	public $lock = true;
	private $args = array();
	public function suppress_errors() { return false; }
	public function get_charset_collate() { return ''; }
	public function esc_like( $name ) { return $name; }
	public function prepare( $query, ...$args ) {
		$this->args = is_array( $args[0] ) ? $args[0] : $args;
		return $query;
	}
	public function query( $sql ) {
		$key = $this->args[0] ?? null;
		if ( 0 === strpos( $sql, 'DELETE' ) ) {
			verify_dbso( false !== strpos( $sql, 'IS_USED_LOCK(%s)=CONNECTION_ID()' ), 'guard' );
			if ( ! $this->lock || 'delete' === $this->fail ) {
				return false;
			}
			$this->deletes[] = array( $sql, $this->args );
			if ( false !== strpos( $sql, 'report_key=%s' ) ) {
				unset( $this->rows[ $key ] );
			}
		} elseif ( 0 === strpos( $sql, 'INSERT INTO' ) ) {
			if ( $this->fail === $key ) {
				return false;
			}
			if ( false !== strpos( $sql, 'ON DUPLICATE KEY UPDATE report_key=' ) && isset( $this->rows[ $key ] ) ) {
				return 0;
			}
			$this->rows[ $key ] = $this->args[1];
		} elseif ( 0 === strpos( $sql, 'UPDATE' ) ) {
			$this->rows[ $this->args[2] ] = $key;
		}
		return 1;
	}
	public function get_var( $sql ) {
		$key = $this->args[0] ?? '';
		if ( 0 === strpos( $sql, 'SELECT payload' ) ) {
			return $this->rows[ $key ] ?? null;
		}
		if ( 0 === strpos( $sql, 'SELECT SHA2' ) ) {
			return hash( 'sha256', $this->rows[ $key ] );
		}
		if ( 0 === strpos( $sql, 'SELECT report_key' ) ) {
			return isset( $this->rows[ $key ] ) ? $key : null;
		}
		return (int) $this->lock;
	}
	public function get_results( $sql ) {
		if ( 0 === strpos( $sql, 'SHOW TABLE STATUS' ) ) {
			return array( array( 'Name' => $this->args[0], 'Engine' => 'InnoDB' ) );
		}
		if ( 0 === strpos( $sql, 'SELECT report_key' ) ) {
			return array();
		}
		$legacy = false !== strpos( $sql, 'inspect_rows' );
		$columns = $legacy ? array( 'row_id'=>'bigint unsigned','job_token'=>'char(64)','kind'=>'tinyint unsigned','state'=>'tinyint unsigned','severity'=>'tinyint unsigned','payload'=>'mediumtext' ) : array( 'report_key'=>'varchar(32)','payload'=>'mediumtext','updated_at'=>'datetime' );
		$indexes = $legacy ? array( 'PRIMARY'=>'row_id','job_entry'=>'job_token,kind,row_id','job_findings'=>'job_token,kind,severity,row_id','job_work'=>'job_token,kind,state,row_id' ) : array( 'PRIMARY'=>'report_key' );
		$out = array();
		if ( 0 === strpos( $sql, 'SHOW COLUMNS' ) ) {
			foreach ( $columns as $field => $type ) {
				$out[] = array( 'Field'=>$field, 'Type'=>$type, 'Null'=>'NO' );
			}
		} else {
			foreach ( $indexes as $key => $csv ) {
				foreach ( explode( ',', $csv ) as $i => $field ) {
					$out[] = array( 'Key_name'=>$key, 'Column_name'=>$field, 'Seq_in_index'=>$i+1, 'Non_unique'=>0 );
				}
			}
		}
		return $out;
	}
}
$db = new DbsoFixture();
$store = new Store( $db );
foreach ( array( 'security', 'function' ) as $type ) {
	$s = new Store( $db, false, 'function' === $type );
	$latest = $type . '_latest';
	$usable = $type . '_usable';
	$complete = array( 'complete'=>true, 'data'=>array( 'ok', 1.0 ) );
	$partial = array( 'complete'=>false, 'data'=>array( 'partial' ) );
	$write = static function ( $value ) use ( $s, $latest ) {
		return $s->exclusive( static function ( $locked ) use ( $value, $latest ) {
			$locked->publish( $latest, $value );
			return 'saved';
		} );
	};
	verify_dbso( 'saved' === $write( $partial ) && null === $s->get( $usable ), 'first incomplete' );
	verify_dbso( 'saved' === $write( $complete ) && $s->get( $usable ) === $complete && ! isset( $db->rows[ $usable ] ), 'shared' );
	$db->fail = $usable;
	verify_dbso( 'restricted' === $write( $partial ) && $s->get( $latest ) === $complete, 'failed fallback' );
	$db->fail = '';
	verify_dbso( 'saved' === $write( $partial ) && 'saved' === $write( $partial ) && $s->get( $usable ) === $complete, 'partial fallback' );
	verify_dbso( 'saved' === $write( $complete ) && ! isset( $db->rows[ $usable ] ), 'recovery' );
}
foreach ( array( 'working'=>array( 'finalize', 'file_survey' ), 'advisory_work'=>array( 'vulnerability_nvd', 'complete' ) ) as $key => $phases ) {
	$db->rows[ $key ] = '{"work":1}';
	$step = static function ( $locked ) use ( $phases ) {
		return invoke_dbso( Workflow::class, 'commit_session', $locked, array( 'phase'=>$phases[0] ), $phases[1] );
	};
	$hold = static function ( $locked ) {
		return invoke_dbso( Workflow::class, 'commit_session', $locked, array( 'phase'=>'vulnerability_nvd' ), 'vulnerability_nvd' );
	};
	verify_dbso( 'saved' === $store->exclusive( $hold ) && isset( $db->rows[ $key ] ), 'intermediate page' );
	$db->fail = 'session';
	verify_dbso( 'restricted' === $store->exclusive( $step ) && isset( $db->rows[ $key ] ), 'retry checkpoint' );
	$db->fail = '';
	verify_dbso( 'saved' === $store->exclusive( $step ) && ! isset( $db->rows[ $key ] ), 'commit cleanup' );
}
$component = new Store( $db, false, false, false, true );
$record = array( 'at'=>time(), 'state'=>'recorded', 'slug'=>'demo', 'version'=>'1.0', 'source_at'=>time(), 'total'=>0, 'omitted'=>0, 'advisories'=>array() );
$key = hash( 'sha256', 'demo' );
$good = array( $key=>$record );
$old = json_encode( array( 'schema'=>1, 'rows'=>$good ) );
$db->rows['advisory_latest'] = $old;
$db->rows['advisory_usable'] = $old;
$maps = static function () use ( $component ) { return invoke_dbso( Advisory::class, 'maps', $component ); };
$persist = static function ( $latest, $usable ) use ( $component ) {
	return $component->exclusive( static function ( $locked ) use ( $latest, $usable ) {
		invoke_dbso( Advisory::class, 'save_maps', $locked, $latest, $usable );
		return 'saved';
	} );
};
verify_dbso( $maps()['usable'] === $good && 'saved' === $persist( $good, $good ) && ! isset( $db->rows['advisory_usable'] ) && $maps()['usable'] === $good, 'legacy maps' );
$partial = $good;
$partial[ $key ]['state'] = 'unreachable';
verify_dbso( 'saved' === $persist( $partial, $good ) && $maps() === array( 'latest'=>$partial, 'usable'=>$good ), 'advisory fallback' );
$sealed = array( $key=>AdvisoryEvidence::seal( $key, $record ) );
verify_dbso( 'saved' === $persist( $sealed, $sealed ) && 'verified' === AdvisoryEvidence::status( $key, $maps()['usable'][ $key ] ), 'evidence retained' );
$db->fail = 'advisory_latest';
verify_dbso( 'restricted' === $persist( $partial, $sealed ) && $maps()['latest'] === $sealed, 'failed combined write' );
$db->fail = '';
$large = $record;
$large['total'] = 12;
$large['advisories'] = array_fill( 0, 12, array( 'name'=>str_repeat( 'x', 190 ), 'cves'=>array(), 'score'=>4.0, 'min'=>'1', 'max'=>'2', 'unfixed'=>false, 'link'=>null ) );
$a = array();
$b = array();
for ( $n = 0; $n < 90; ++$n ) {
	$a[ hash( 'sha256', 'a'.$n ) ] = $large;
	$b[ hash( 'sha256', 'b'.$n ) ] = $large;
}
verify_dbso( 'saved' === $persist( $a, $b ) && isset( $db->rows['advisory_usable'] ) && $maps() === array( 'latest'=>$a, 'usable'=>$b ), 'full capacity' );
echo "Core transitions and component capacity passed.\n";
function wp_unslash( $v ) { return $v; }
define( 'WP_TEMP_DIR', sys_get_temp_dir() . '/si-dbso-' . bin2hex( random_bytes( 8 ) ) );
verify_dbso( mkdir( WP_TEMP_DIR, 0700 ), 'fixture directory' );
register_shutdown_function( static function () {
	$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( WP_TEMP_DIR, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
	foreach ( $it as $file ) {
		if ( $file->isDir() && ! $file->isLink() ) {
			rmdir( $file->getPathname() );
		} else {
			unlink( $file->getPathname() );
		}
	}
	rmdir( WP_TEMP_DIR );
} );
$file = 'demo/demo.php';
$token = hash( 'sha256', 'job' );
$plugin = hash( 'sha256', $file );
$inspect = new Parallel( $db, $file );
$job = array(
	'token'=>$token, 'site'=>1, 'actor'=>1, 'file'=>$file, 'version'=>'1.2', 'schema'=>8, 'profile'=>'native',
	'phase'=>'verify', 'state'=>'ready', 'main_seen'=>true, 'root_meta'=>array(), 'created'=>1, 'expires'=>2,
	'device'=>1, 'discovered'=>1, 'php_files'=>1, 'bytes'=>100, 'skipped'=>0, 'unsafe'=>0, 'errors'=>0,
	'warnings'=>0, 'verify_after'=>1, 'generation'=>4, 'report_bytes'=>0, 'php_discovered'=>1,
	'dirs_pending'=>0, 'scan_ms'=>120, 'cache_hits'=>0, 'filter_counts'=>FindingAssessment::counts(),
	'report_available'=>true, 'report_format'=>InspectionJsonlReport::FORMAT, 'report_location'=>'wp-temp',
);
verify_dbso( ! invoke_dbso( Parallel::class, 'retirable', $job ), 'expired resumable cursor' );
$inspect->write( $job );
verify_dbso( $inspect->read() === $job, 'resumable job' );
$spool = invoke_dbso( $inspect, 'jsonl', $job, true );
$spool->initialize();
$row = array( 'type'=>'warning', 'category'=>'conventions', 'status'=>'review', 'level'=>'low', 'file'=>$file, 'code'=>'Test.Code', 'message'=>'Fixture', 'line'=>2, 'column'=>1, 'severity'=>3, 'profiles'=>array('wpcs'), 'evidence'=>array() );
$spool->append( array( $row ) );
$job['warnings'] = 1;
QualityScore::collect( $job, array( 'lines'=>100, 'compatibility_checked'=>true ), array( $row ), $file, hash( 'sha256', 'fixture' ) );
$job['report_bytes'] = $spool->checkpoint( 0, 1, $job['filter_counts'] );
$spool->close();
$job['state'] = 'incomplete';
$job['phase'] = 'done';
$job['report_available'] = true;
$score = QualityScore::finish( $job, time() );
verify_dbso( is_int( $score['score'] ), 'numeric score' );
unset( $job['quality'] );
$job['assessment'] = $score;
verify_dbso( $score === Codec::unpack( Codec::pack( $score ) ) && isset( Codec::pack( $score )['assessment_v1'] ), 'assessment exact' );
$legacy = array( 'model'=>'3.1', 'file'=>$file, 'score'=>67 );
$db->rows['quality_index'] = json_encode( array( $plugin=>array( $legacy, $legacy ) ) );
$inspect->write( $job );
verify_dbso( $job === $inspect->read(), 'complete session' );
$ratings = new Store( $db, false, false, false, false, true );
$index = $ratings->get( 'quality_index' );
verify_dbso( array_slice( $index[ $plugin ], 1 ) === array( $legacy, $legacy ), 'three assessments' );
verify_dbso( $index === Codec::unpack_index( Codec::pack_index( $index ) ), 'index round trip' );
$reopen = (new Parallel( $db, $file ))->saved_report( $file, '1.2', 1, $token );
verify_dbso( $score === $reopen['assessment'] && $reopen['report_available'], 'saved report' );
verify_dbso( $inspect->report_page( $reopen, 'warning', 0, 5, '' )['rows'] === array( $row ), 'report filter' );
$download = $inspect->download_report( $reopen );
verify_dbso( json_decode( stream_get_contents( $download['handle'] ), true ) === $row && ! $download['partial'], 'download' );
fclose( $download['handle'] );
$before = $index;
invoke_dbso( $inspect, 'remember', $score );
verify_dbso( $ratings->get( 'quality_index' ) === QualityScore::remember( $before, $score ), 'rotate mixed history' );
$db->rows['quality_index'] = wp_json_encode( Codec::pack_index( $before ), JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION );
echo 'Session JSON bytes ',strlen( json_encode( $job, JSON_PRESERVE_ZERO_FRACTION|JSON_UNESCAPED_SLASHES ) ),' -> ',strlen( $db->rows[ $plugin ] ),PHP_EOL;
echo 'Rating index JSON bytes ',strlen( json_encode( $index, JSON_PRESERVE_ZERO_FRACTION|JSON_UNESCAPED_SLASHES ) ),' -> ',strlen( $db->rows['quality_index'] ),PHP_EOL;
foreach ( array( 'failed','stale','cancelled' ) as $state ) {
	verify_dbso( invoke_dbso( Parallel::class, 'retirable', array( 'state'=>$state ) ), 'terminal cleanup' );
}
$db->deletes = array();
$db->lock = false;
invoke_dbso( $inspect, 'retire_completed_work', $token );
verify_dbso( ! $db->deletes, 'lost lock' );
$db->lock = true;
invoke_dbso( $inspect, 'retire_completed_work', $token );
verify_dbso( 1 === count( $db->deletes ) && array_slice( $db->deletes[0][1],0,2 ) === array( $plugin, $token ) && false !== strpos( $db->deletes[0][0], 'kind=1' ), 'plugin and job scope' );
$oldStore = new Legacy( $db );
foreach ( array( 'ready','running','preparing','reset_pending','unrecognized' ) as $state ) {
	$db->rows['inspection_job'] = json_encode( array( 'state'=>$state, 'expires'=>1 ) );
	$oldStore->retire_orphans();
	verify_dbso( 1 === count( $db->deletes ), 'legacy protected' );
}
unset( $db->rows['inspection_job'] );
$oldStore->retire_orphans();
verify_dbso( 2 === count( $db->deletes ) && false !== strpos( $db->deletes[1][0], 'inspect_rows' ) && false !== strpos( $db->deletes[1][0], 'kind=1' ), 'legacy traversal only' );
echo "Inspector sessions, history, reports and cleanup passed.\n";

$many = array();
for ( $i = 0; $i < 256; $i++ ) {
	$many[ hash( 'sha256', 'plugin-' . $i ) ] = array( $score, $score, $score );
}
$packed = wp_json_encode( Codec::pack_index( $many ), JSON_PRESERVE_ZERO_FRACTION );
verify_dbso( strlen( $packed ) <= 2097152 && $many === Codec::unpack_index( json_decode( $packed, true, 16 ) ), 'full index' );
echo "768 assessments preserved.\n";
