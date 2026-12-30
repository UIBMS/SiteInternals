<?php
/** Standalone CLI regression fixture. No WordPress installation or external database. */
use UIBMS\WPInternals\Diagnostics\CoreWorkflow as Workflow;
use UIBMS\WPInternals\Diagnostics\CoreReportStore as Reports;
use UIBMS\WPInternals\Diagnostics\CoreFileSnapshots as Snapshots;
use UIBMS\WPInternals\Diagnostics\CoreFilesystemSurvey as Survey;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', sys_get_temp_dir() . '/core-files-' . bin2hex( random_bytes( 8 ) ) . '/' );
define( 'DB_NAME', 'fixture' );
define( 'WPINC', 'wp-includes' );
define( 'WP_CONTENT_DIR', ABSPATH . 'wp-content' );
define( 'WP_PLUGIN_DIR', WP_CONTENT_DIR . '/plugins' );
define( 'ARRAY_A', 'ARRAY_A' );
function wp_json_encode( $v, $flags = 0 ) { return json_encode( $v, $flags ); }
function wp_is_writable( $path ) { return is_writable( $path ); }
function wp_is_file_mod_allowed() { return false; }
function wp_get_wp_version() { return '7.2'; }
function get_locale() { return 'en_US'; }
function current_user_can() { return true; }
function is_multisite() { return false; }
function get_option() { return 1; }
function check_storage( $ok, $why ) {
	if ( ! $ok ) {
		throw new RuntimeException( $why );
	}
}
require dirname( __DIR__, 2 ) . '/site-internals/src/Diagnostics/class-coreworkflow.php';

/** Simulate the fixed wpdb report and finding operations, with injectable failure. */
final class FixtureDB {
	public $prefix = 'test_';
	public $last_error = '';
	public $rows = array();
	public $fail = '';
	public $writes = array();
	public $bytes = 0;
	public $findings = 0;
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
			if ( false !== strpos( $sql, 'uibms_diagnostics' ) ) {
				++$this->findings;
				return 1;
			}
			list( $key, $data ) = $this->args;
			if ( $this->fail === $key ) {
				return false;
			}
			$this->rows[ $key ] = $data;
			$this->writes[ $key ] = 1 + ( $this->writes[ $key ] ?? 0 );
			if ( 'file_' === substr( $key, 0, 5 ) ) {
				$this->bytes += strlen( $data );
			}
		} elseif ( 0 === strpos( $sql, 'DELETE' ) ) {
			check_storage( false !== strpos( $sql, 'test_uibms_core_files' ) && false !== strpos( $sql, 'IS_USED_LOCK(%s)=CONNECTION_ID()' ), 'cleanup scope' );
			if ( 'delete' === $this->fail ) {
				return false;
			}
			foreach ( array_slice( $this->args, 0, -1 ) as $key ) {
				unset( $this->rows[ $key ] );
			}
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
		if ( 0 === strpos( $sql, 'SELECT report_key' ) || 0 === strpos( $sql, 'SELECT id' ) ) {
			return null;
		}
		if ( 0 === strpos( $sql, 'SELECT COUNT' ) && false !== strpos( $sql, 'core_files' ) ) {
			return count( $this->files() );
		}
		return 1;
	}
	public function get_results( $sql ) {
		if ( 0 === strpos( $sql, 'SHOW TABLE STATUS' ) ) {
			return array( array( 'Name' => $this->args[0], 'Engine' => 'InnoDB' ) );
		}
		if ( 0 === strpos( $sql, 'SELECT d.id' ) ) {
			return array();
		}
		$columns = 'report_key:varchar(32) payload:mediumtext updated_at:datetime';
		$indexes = array( 'PRIMARY' => 'report_key' );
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
				$out[] = array( 'Field'=>$name, 'Type'=>'id' === $name ? 'bigint unsigned' : $type, 'Null'=>'NO', 'Extra'=>'auto_increment' );
			}
		} else {
			foreach ( $indexes as $name => $list ) {
				foreach ( explode( ',', $list ) as $i => $col ) {
					$out[] = array( 'Key_name'=>$name, 'Column_name'=>$col, 'Seq_in_index'=>$i+1, 'Non_unique'=>0 );
				}
			}
		}
		return $out;
	}
	public function files() { return array_filter( $this->rows, static function ( $key ) { return 'file_' === substr( $key, 0, 5 ); }, ARRAY_FILTER_USE_KEY ); }
	public function read( $key ) { return json_decode( $this->rows[ $key ], true ); }
}
function begin_survey() {
	check_storage( 'saved' === Workflow::run( 'core_audit_custom', 'core.audit_permissions' ), 'start' );
}
function step_survey( $expect = 'saved' ) {
	global $wpdb;
	$s = $wpdb->read( 'session' );
	$out = Workflow::run( 'core_audit_continue', '', $s['scan_id'] );
	check_storage( $expect === $out, $s['phase'] . ' returned ' . $out );
}
function until_phase( $phase ) {
	global $wpdb;
	for ( $i = 0; $wpdb->read( 'session' )['phase'] !== $phase; ++$i ) {
		check_storage( $i < 100, 'scan progress' );
		step_survey();
	}
}
$wpdb = new FixtureDB();
$reports = new Reports( $wpdb );
$folder = ABSPATH . 'wp-includes/blocks/fixture/';
check_storage( mkdir( $folder, 0755, true ), 'isolated directory' );
try {
	for ( $i = 0; $i < 3200; ++$i ) {
		file_put_contents( $folder . $i . '.php', (string) $i );
	}
	begin_survey();
	$first = $wpdb->rows['file_work'];
	unset( $wpdb->rows['file_work'] );
	check_storage( 'saved' !== Workflow::run( 'core_audit_continue', '', $wpdb->read( 'session' )['scan_id'] ), 'missing checkpoint' );
	$wpdb->rows['file_work'] = $first;
	until_phase( 'file_finalize' );
	$work = Snapshots::resume( $reports, $wpdb->read( 'session' )['scan_id'] );
	check_storage( 3204 === count( $work['records'] ), 'all paths surveyed' );
	if ( isset( $argv[1] ) && 'legacy' === $argv[1] ) {
		unset( $work['parts'] );
		$wpdb->rows['file_work'] = wp_json_encode( $work, JSON_UNESCAPED_SLASHES );
	}
	$wpdb->fail = 'session';
	step_survey( 'restricted' );
	check_storage( isset( $wpdb->rows['file_work'] ), 'retained checkpoint after commit failure' );
	$wpdb->fail = '';
	step_survey();
	$latest = $reports->get( 'file_latest' );
	check_storage( $latest['complete'] && $latest === $reports->get( 'file_usable' ), 'both complete views' );
	check_storage( 2 === count( $wpdb->files() ), 'two retained rows' );
	$base = Survey::baseline( $work, $latest );
	check_storage( $base === Snapshots::expand( $reports->get( 'file_baseline' ) ), 'lossless baseline' );
	$old = array( $work, $base, $latest, $latest );
	unset( $old[0]['parts'] );
	$total = array_sum( array_map( static function ( $row ) { return strlen( wp_json_encode( $row, JSON_UNESCAPED_SLASHES ) ); }, $old ) );
	echo 'Old / new JSON bytes: ', $total, ' / ', array_sum( array_map( 'strlen', $wpdb->files() ) ), PHP_EOL;
	foreach ( array_slice( Reports::FILE_PARTS, 0, 3 ) as $part ) {
		check_storage( 1 === $wpdb->writes[ $part ], 'block only written once' );
	}
	$bad = $reports->get( 'file_baseline' );
	check_storage( isset( $bad['directories'] ), 'grouped reference' );
	$bad['inventory_hash'] = 'bad';
	try {
		Snapshots::expand( $bad );
		throw new LogicException( 'corrupt reference accepted' );
	} catch ( RuntimeException $expected ) {
		// The next scan must not compare a damaged baseline.
	}
	$wpdb->rows['file_baseline'] = wp_json_encode( $base );
	$wpdb->rows['file_usable'] = $wpdb->rows['file_latest'];
	unlink( $folder . '0.php' );
	file_put_contents( $folder . 'new.php', 'new' );
	file_put_contents( $folder . '1.php', 'different' );
	chmod( $folder . '2.php', ( fileperms( $folder . '2.php' ) & 0777 ) ^ 0040 );
	begin_survey();
	until_phase( 'file_finalize' );
	$backup = $wpdb->rows['file_part_1'];
	unset( $wpdb->rows['file_part_1'] );
	step_survey( 'restricted' );
	check_storage( $latest === $reports->get( 'file_latest' ), 'missing part preserves prior report' );
	$wpdb->rows['file_part_1'] = str_replace( 'fixture/', 'altered/', $backup );
	step_survey( 'restricted' );
	$wpdb->rows['file_part_1'] = $backup;
	step_survey();
	$changes = $reports->get( 'file_latest' )['change_counts'];
	foreach ( array( 'added', 'removed', 'content', 'mode' ) as $type ) {
		check_storage( 1 === $changes[ $type ], $type );
	}
	$usable = $reports->get( 'file_latest' );
	$reference = $wpdb->rows['file_baseline'];
	symlink( '1.php', $folder . 'link.php' );
	for ( $i = 0; $i < 2; ++$i ) {
		begin_survey();
		until_phase( 'file_finalize' );
		if ( ! $i ) {
			$wpdb->fail = 'file_usable';
			step_survey( 'restricted' );
			check_storage( $reports->get( 'file_latest' ) === $usable, 'failed fallback preserves latest' );
			$wpdb->fail = '';
		}
		step_survey();
		check_storage( ! $reports->get( 'file_latest' )['complete'] && $reports->get( 'file_usable' ) === $usable, 'partial fallback' );
		check_storage( $reference === $wpdb->rows['file_baseline'] && 3 === count( $wpdb->files() ), 'retained baseline' );
	}
	unlink( $folder . 'link.php' );
	begin_survey();
	until_phase( 'complete' );
	check_storage( 2 === count( $wpdb->files() ) && $wpdb->findings >= 5, 'recovery and findings' );
	begin_survey();
	for ( $i = 0; ! isset( $wpdb->rows['file_part_0'] ); ++$i ) {
		check_storage( $i < 100, 'part creation' );
		step_survey();
	}
	$wpdb->fail = 'delete';
	check_storage( 'saved' === Workflow::run( 'core_audit_cancel', '', $wpdb->read( 'session' )['scan_id'] ), 'cancel' );
	$wpdb->fail = '';
	begin_survey();
	check_storage( ! isset( $wpdb->rows['file_part_0'] ), 'reclaim orphan' );
	$s = $wpdb->read( 'session' );
	$s['version'] = '6.4';
	$wpdb->rows['session'] = wp_json_encode( $s );
	step_survey();
	check_storage( 'invalidated' === $wpdb->read( 'session' )['phase'] && 2 === count( $wpdb->files() ), 'invalidation' );
	echo "Core filesystem regression checks passed.\n";
} finally {
	foreach ( glob( $folder . '*' ) as $entry ) {
		unlink( $entry );
	}
	rmdir( $folder );
	rmdir( dirname( $folder ) );
	rmdir( dirname( $folder, 2 ) );
	rmdir( ABSPATH );
}
