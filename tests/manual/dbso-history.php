<?php
/** Standalone CLI history fixture. Exercises the stores with a simulated wpdb. */
use UIBMS\WPInternals\Diagnostics\Finding;
use UIBMS\WPInternals\Diagnostics\Storage;
use UIBMS\WPInternals\History\Contract;
use UIBMS\WPInternals\History\Store;
use UIBMS\WPInternals\History\Service;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
define( 'DB_NAME', 'fixture' );
define( 'ARRAY_A', 'ARRAY_A' );
require dirname( __DIR__, 2 ) . '/site-internals/src/History/class-service.php';

function wp_json_encode( $value, $flags = 0 ) { return json_encode( $value, $flags ); }
function get_current_blog_id() { return 7; }
function current_user_can() { return true; }
function is_multisite() { return false; }
function get_option( $key, $default = false ) {
	return in_array( $key, array( Storage::OPTION, Store::OPTION ), true ) ? 1 : $default;
}
function verify_history( $ok, $why ) {
	if ( ! $ok ) {
		throw new RuntimeException( $why );
	}
}

final class HistoryFixture {
	public $prefix = 'test_7_';
	public $last_error = '';
	public $num_queries = 0;
	public $inserted = array();
	public $rows = array();
	public $usable = array();
	private $args = array();
	public function suppress_errors() { return false; }
	public function get_charset_collate() { return ''; }
	public function esc_like( $name ) { return $name; }
	public function prepare( $query, ...$args ) {
		$this->args = is_array( $args[0] ) ? $args[0] : $args;
		return $query;
	}
	public function query( $sql ) {
		if ( 0 === strpos( $sql, 'INSERT INTO' ) ) {
			$this->inserted = array_chunk( $this->args, false !== strpos( $sql, 'wpi_history' ) ? 17 : 10 );
			return count( $this->inserted );
		}
		return 0;
	}
	public function get_var( $sql ) {
		if ( 0 === strpos( $sql, 'SELECT id' ) ) {
			return null;
		}
		return 0 === strpos( $sql, 'SELECT COUNT' ) ? count( $this->inserted ) : 1;
	}
	public function get_results( $sql ) {
		if ( 0 === strpos( $sql, 'SHOW TABLE STATUS' ) ) {
			return array( array( 'Name' => $this->args[0], 'Engine' => 'InnoDB' ) );
		}
		if ( 0 !== strpos( $sql, 'SHOW' ) ) {
			return false !== strpos( $sql, 'status NOT IN' ) ? $this->usable : $this->rows;
		}
		$columns = 'id:bigint site_id:bigint kind:varchar(10) run_id:char(32) check_id:varchar(64) lane:varchar(16) sapi:varchar(16) method:varchar(24) revision:smallint complete:tinyint measured_at:datetime captured_at:datetime status:varchar(20) code:varchar(64) source:varchar(64) scope:varchar(24) confidence:varchar(12) evidence:varchar(1024)';
		$indexes = array( 'PRIMARY'=>'id', 'source_identity'=>'kind,run_id,check_id', 'lane_history'=>'kind,check_id,lane,measured_at,id', 'age'=>'measured_at,id' );
		if ( false !== strpos( $sql, 'uibms_diagnostics' ) ) {
			$columns = 'id:bigint run_id:char(32) check_id:varchar(64) status:varchar(20) code:varchar(64) source:varchar(64) scope:varchar(24) confidence:varchar(12) evidence:varchar(1024) measured_at:datetime';
			$indexes = array( 'PRIMARY'=>'id', 'measured_at'=>'measured_at,id', 'check_id'=>'check_id,id', 'run_id'=>'run_id,id' );
		} elseif ( false !== strpos( $sql, 'uibms_events' ) ) {
			$columns = 'id:bigint operation_id:varchar(64) event_type:varchar(64) outcome:varchar(20) created_at:datetime';
			$indexes = array( 'PRIMARY'=>'id', 'operation_id'=>'operation_id,id' );
		}
		$out = array();
		if ( 0 === strpos( $sql, 'SHOW COLUMNS' ) ) {
			foreach ( explode( ' ', $columns ) as $pair ) {
				list( $name, $type ) = explode( ':', $pair );
				$out[] = array( 'Field'=>$name, 'Type'=>in_array( $type, array( 'bigint', 'smallint', 'tinyint' ), true ) ? $type . ' unsigned' : $type, 'Null'=>'NO', 'Extra'=>'auto_increment' );
			}
		} else {
			foreach ( $indexes as $name => $list ) {
				foreach ( explode( ',', $list ) as $i => $col ) {
					$out[] = array( 'Key_name'=>$name, 'Column_name'=>$col, 'Seq_in_index'=>$i+1, 'Non_unique'=>(int) in_array( $name, array( 'lane_history', 'age' ), true ), 'Sub_part'=>null );
				}
			}
		}
		return $out;
	}
}

function observation( $key, $fields ) {
	return new Finding( 'database.' . $key, 'information', 'database_' . $key . '_observed', 'wordpress_database', 'database', 'high', $fields );
}
$map = ( new ReflectionClass( Finding::class ) )->getConstant( 'FIELDS_V1' );
verify_history( '79ebd42e09fa033c224cc2544b758fd2e58056451cc5e0967b8b25ea8cbc6612' === hash( 'sha256', json_encode( $map ) ), 'frozen dictionary' );
$sample = array( 'sample_limit'=>256, 'sampled_rows'=>80, 'limit_reached'=>false );
$profile = array(
	'version'    => array( 'major'=>10, 'minor'=>11, 'patch'=>5, 'mariadb_reported'=>true ),
	'connection' => array( 'round_trip_ms'=>1.0, 'successful'=>true ),
	'tables'     => array( 'expected_tables'=>10, 'visible_tables'=>10, 'tables_with_size'=>10, 'not_visible_tables'=>0, 'estimated_data_index_bytes'=>512000, 'non_innodb_tables'=>0, 'unknown_engines'=>0, 'collation_variants'=>1, 'non_utf8mb4_tables'=>0, 'unknown_collations'=>0 ),
	'options'    => $sample + array( 'payload_bytes'=>1000, 'largest_option_bytes'=>80, 'autoload_rows'=>23, 'autoload_selection_mask'=>3, 'autoload_bytes'=>400, 'largest_autoload_bytes'=>60 ),
	'transients' => $sample + array( 'timeout_markers'=>10, 'expired_markers'=>0, 'external_object_cache'=>true ),
	'revisions'  => $sample + array( 'revisions'=>5 ),
);
$before = $after = 0;
$batch = array();
foreach ( $profile as $key => $fields ) {
	$f = observation( $key, $fields );
	$batch[] = $f;
	$before += strlen( $f->data()['evidence'] );
	$after += strlen( $f->storage_data()['evidence'] );
	verify_history( Contract::complete( $f->data(), 'database' ), 'coverage ' . $key );
}
foreach ( array_merge( array_values( $profile ), array( array(), array( 'x'=>0 ), array( 'round_trip_ms'=>-0.0, 'future.key'=>PHP_INT_MAX, 'x'=>false, 'post_bytes'=>-1, 'other'=>0.123456789012345 ) ), array_map( 'array_flip', array_chunk( $map, 16 ) ) ) as $fields ) {
	$f = observation( 'connection', $fields );
	$row = $f->data();
	$stored = $f->storage_data();
	verify_history( strlen( $stored['evidence'] ) <= strlen( $row['evidence'] ), 'capacity' );
	verify_history( $row === Finding::from_row( $stored, true )->data() && $row === Finding::from_row( $row, true )->data(), 'round trip' );
}
$connection = $batch[1];
$id = 'database.connection';
$raw = $connection->data();
$packed = $connection->storage_data();
verify_history( '["si1",0,1.0,1,true]' === $packed['evidence'], 'wire format' );
$oversize = array( 'si1' );
for ( $i = 0; $i < 16; ++$i ) {
	$oversize[] = 0 === $i ? 10 : str_pad( 'metric' . $i, 62, 'x' );
	$oversize[] = 1;
}
verify_history( strlen( json_encode( $oversize ) ) <= Finding::MAX_EVIDENCE_BYTES, 'only expanded size exceeds limit' );
foreach ( array( '["si2",1,1]', '["si1"]', '["si1",0]', '["si1",99,0]', '["si1",0,1,0,2]', '["si1",0,1,"round_trip_ms",2]', '["si1",true,1]', '["si1",0,"1"]', '["si1",0,1e999]', '["si1",0,[]]', '["si1","$bad",1]', json_encode( $oversize ), json_encode( array_merge( array( 'si1' ), range( 0, 33 ) ) ), str_repeat( ' ', 1024 ) . '{}' ) as $bad ) {
	try {
		Finding::from_row( array( 'evidence'=>$bad ) + $raw, true );
		throw new RuntimeException( 'invalid payload accepted' );
	} catch ( InvalidArgumentException $expected ) {
		continue;
	}
}
try {
	Finding::from_row( $packed );
	throw new RuntimeException( 'compact format accepted outside storage' );
} catch ( InvalidArgumentException $expected ) {
	// Public inputs remain strict.
}
$db = new HistoryFixture();
$diagnostics = new Storage( $db );
$store = new Store( $db );
$allow = static function () { return true; };
$run = str_repeat( 'a', 32 );
verify_history( 'saved' === $diagnostics->record( static function () use ( $connection ) { return array( $connection ); } ), 'record' );
verify_history( $packed['evidence'] === $db->inserted[0][7], 'diagnostics payload' );
verify_history( 'saved' === $store->capture( 'manual', $run, 'database', 'manual_cli', $batch, true, $allow ), 'manual capture' );
verify_history( array_fill( 0, 6, '' ) === array_slice( $db->inserted[1], 11 ), 'manual companion only' );
verify_history( 'saved' === $store->capture( 'scheduled', $run, 'database', 'scheduled_cli', $batch, true, $allow ), 'scheduled capture' );
foreach ( $db->inserted as $i => $args ) {
	verify_history( 1 === $args[8] && $batch[$i]->storage_data()['evidence'] === $args[16], 'scheduled payload' );
}
$keys = explode( ',', 'site_id,kind,run_id,check_id,lane,sapi,method,revision,complete,measured_at,captured_at,status,code,source,scope,confidence,evidence' );
$new = array_combine( $keys, $db->inserted[1] ) + array( 'id'=>'2' );
$old = array( 'id'=>'1', 'run_id'=>str_repeat( 'b', 32 ), 'evidence'=>'{"round_trip_ms":0.25,"successful":true}' ) + $new;
$db->rows = array( $new, $old );
$points = $store->scheduled( $id, 'scheduled_cli' )['points'];
verify_history( 2 === count( $points ) && $raw === $points[0]['finding'], 'mixed scheduled history' );
$comparison = Contract::compare( $points[1], $points[0] );
verify_history( 0.75 === $comparison['changes'][0]['delta'], 'metric delta' );
verify_history( array( 0.25, 1.0 ) === array_column( Service::trend( $points, 'round_trip_ms' ), 'value' ), 'trend' );
$db->rows[1]['evidence'] = $packed['evidence'];
$repeat = $store->scheduled( $id, 'scheduled_cli' )['points'];
verify_history( 2 === count( $repeat ) && $repeat[0]['run'] !== $repeat[1]['run'] && $repeat[0]['finding'] === $repeat[1]['finding'], 'identical readings in distinct runs' );
$db->rows = array( $new, $old );
$db->rows[0]['evidence'] = $raw['evidence'];
verify_history( $points === $store->scheduled( $id, 'scheduled_cli' )['points'], 'identical public points' );
$db->rows = array( array( 'site_id'=>8 ) + $new );
verify_history( 'restricted' === $store->scheduled( $id, 'scheduled_cli' )['state'], 'site isolation' );
$db->rows = array( array( 'h_id'=>'4', 'h_site'=>7, 'h_lane'=>'manual_cli', 'h_sapi'=>'cli', 'h_method'=>'database', 'h_revision'=>1, 'h_complete'=>1, 'h_measured'=>$raw['measured_at'], 'h_captured'=>$new['captured_at'] ) + $new );
verify_history( $raw === $store->manual( $id, 'manual_cli' )['points'][0]['finding'], 'joined manual evidence' );
$db->rows = array( $new );
verify_history( $raw === $store->manual( $id, 'legacy' )['points'][0]['finding'], 'source without companion' );
verify_history( $raw === $diagnostics->recent()['findings'][0], 'current readings' );
$db->rows = array_fill( 0, Storage::HISTORY_LIMIT, array( 'status'=>'restricted', 'evidence'=>'{}' ) + $raw );
$db->usable = array( $new );
$history = $diagnostics->history( $id );
verify_history( Storage::HISTORY_LIMIT === count( $history ) && end( $history ) === $raw, 'last usable fallback' );
$db->rows = array( array( 'evidence'=>'["si1",99,1]' ) + $new );
verify_history( 'restricted' === $store->scheduled( $id, 'scheduled_cli' )['state'] && 'restricted' === $diagnostics->recent()['storage'], 'damaged records' );
verify_history( 'restricted' === $store->capture( 'scheduled', $run, 'database', 'scheduled_cli', $batch, true, static function () { return false; } ), 'authorization' );
echo "History round trips passed. Six database findings, evidence JSON bytes $before -> $after.\n";
