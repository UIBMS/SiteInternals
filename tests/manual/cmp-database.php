<?php
/**
 * Local database boundaries. No server, credentials or WordPress required.
 *
 * @package SiteInternals
 */

use UIBMS\WPInternals\Support\ConnectionLock;
use UIBMS\WPInternals\Monitoring\PhpStats;
use UIBMS\WPInternals\Monitoring\PhpStatsWriter;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
define( 'ARRAY_A', 'ARRAY_A' );
$src = dirname( __DIR__, 2 ) . '/site-internals/src/';
require $src . 'Support/class-connectionlock.php';
require $src . 'Monitoring/class-phpstats.php';

function cmp_db_expect( $ok ) {
	if ( ! $ok ) {
		throw new LogicException( 'Database contract failed' );
	}
}

class wpdb {
	public $calls = array();
	public $last_error = '';
	public $rows = array();
	public $ready = false;
	public $is_mysql = false;
	public $dbhost = 'p:localhost';
	public $dbuser = '';
	public $dbpassword = '';
	public $dbname = '';
	public $owner = true;

	public function prepare( $sql, ...$args ) {
		return array( $sql, $args );
	}
	public function get_var( $statement ) {
		cmp_db_expect( array( 'test' ) === $statement[1] );
		$this->calls[] = $statement[0];
		return $this->owner ? '1' : '0';
	}
	public function get_results( $statement, $format ) {
		cmp_db_expect( 'ARRAY_A' === $format && array( 'test' ) === $statement[1] );
		cmp_db_expect( false !== strpos( $statement[0], 'LIMIT 92' ) );
		return $this->rows;
	}
	public function hide_errors() {}
	public function suppress_errors( $flag ) {}
	public function parse_db_host( $host ) {
		return array( 'localhost', null, __DIR__ . '/missing-cmp.sock', false );
	}
}
$db = new wpdb();
$lock = new ConnectionLock( $db, 'test' );
cmp_db_expect( $lock->acquire() && $lock->acquire() && $lock->owned() );
$db->owner = false;
cmp_db_expect( ! $lock->owned() );
$lock->release();
$lock->release();
cmp_db_expect( ! $lock->acquire() );
$lock->release();
cmp_db_expect( array(
	'SELECT GET_LOCK(%s,0)',
	'SELECT IS_USED_LOCK(%s)=CONNECTION_ID()',
	'SELECT IS_USED_LOCK(%s)=CONNECTION_ID()',
	'SELECT RELEASE_LOCK(%s)',
	'SELECT GET_LOCK(%s,0)',
) === $db->calls );
$read = new ReflectionMethod( PhpStats::class, 'snapshot_rows' );
$read->setAccessible( true );
$db->rows = array_fill( 0, 91, array() );
cmp_db_expect( $db->rows === $read->invoke( null, $db, 'test' ) );
$db->rows[] = array();
try {
	$read->invoke( null, $db, 'test' );
	throw new LogicException( 'Accepted oversized report' );
} catch ( RuntimeException $error ) {
	cmp_db_expect( 'Unavailable' === $error->getMessage() );
}
require $src . 'Monitoring/class-phpstatswriter.php';
$writer = new PhpStatsWriter();
cmp_db_expect( ! $writer->db_connect() && ! $writer->ready );
$writer->dbhost = 'localhost';
cmp_db_expect( ! $writer->db_connect() && ! $writer->ready && ! $writer->check_connection() );
echo "Database lock, report and writer failure checks passed\n";
