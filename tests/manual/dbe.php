<?php
/** Standalone discovery regression checks. */
use UIBMS\WPInternals\Support\DatabaseDiscovery as D;
use UIBMS\WPInternals\Support\DatabaseRouting as R;
if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) exit( 1 );
define( 'ABSPATH', __DIR__ );
require dirname( __DIR__, 2 ) . '/site-internals/src/Support/class-databasediscovery.php';
function is_multisite() { return false; }
function verify_dbe( $ok, $what ) { if ( ! $ok ) throw new RuntimeException( $what ); }
class wpdb {
	public $options = 'private_options', $last_error = '', $suppressed = false, $queries = array(), $banner = '5.5.5-10.11.9-MariaDB';
	public function db_server_info() { return $this->banner; }
	public function suppress_errors( $flag ) { $old = $this->suppressed; $this->suppressed = $flag; return $old; }
	public function prepare( $query, $name ) { return sprintf( $query, $name ); }
	public function get_col( $query ) { $this->queries[] = $query; return array( 'SELECT', 'INSERT' ); }
	public function get_var( $query, $column = 0 ) {
		$this->queries[] = $query;
		$this->last_error = '';
		if ( strpos( $query, 'TABLES' ) !== false ) { $this->last_error = 'Access denied private_user'; return '0'; }
		if ( strpos( $query, 'VERSION()' ) !== false ) return '10.11.9-MariaDB';
		if ( strpos( $query, 'version_comment' ) !== false ) return 'MariaDB Server';
		if ( strpos( $query, 'Threads_connected' ) !== false ) return '0';
		if ( strpos( $query, 'Uptime' ) !== false ) return null;
		return '1';
	}
}
class HyperDB extends wpdb {}
class UnknownDriver extends wpdb {}
class WP_SQLite_DB extends wpdb {}
class wpdb_pgsql extends wpdb {}
$db = new wpdb();
$first = D::sample( $db );
$a = D::combine( $first, D::sample( $db ) );
verify_dbe( $a['identity']['vendor'] === 'MariaDB' && $a['identity']['version'] === '10.11.9', 'prefix' );
verify_dbe( $a['read']['state'] === 'measured' && $a['tables']['state'] === 'denied' && $a['indexes']['state'] === 'measured', 'isolation' );
verify_dbe( $a['connections']['value'] === '0' && $a['uptime']['state'] === 'unknown' && $a['monitor']['state'] === 'partial', 'zero' );
verify_dbe( $a['repair']['state'] === 'partial' && $a['locks']['state'] === 'unknown', 'grants' );
verify_dbe( ! $db->suppressed && false === strpos( serialize( $a ), 'private_' ), 'privacy' );
foreach ( $db->queries as $q ) verify_dbe( preg_match( '/^(SELECT |SHOW GLOBAL STATUS )/', $q ), 'mutation' );
$before = D::fingerprint( $db );
$db->banner = '8.0.31';
verify_dbe( D::fingerprint( $db ) !== $before, 'engine change' );
verify_dbe( D::identity( $db, '8.0.31' )['vendor'] === 'unverified', 'ambiguous' );
verify_dbe( D::identity( $db, '8.0.31-MariaDB', 'MySQL Community Server' )['vendor'] === 'unverified', 'conflict' );
verify_dbe( D::identity( $db, '8.0.31', 'MySQL Community Server' )['vendor'] === 'MySQL', 'native' );
verify_dbe( D::identity( new UnknownDriver() )['route'] === 'unknown', 'unknown' );
$r = new HyperDB();
verify_dbe( D::sample( $r )['identity']['route'] === 'routed' && array( 'SELECT 1' ) === $r->queries, 'routed' );
define( 'PG4WP_VERSION', '3.2.1' );
foreach ( array( new WP_SQLite_DB(), new wpdb_pgsql() ) as $limited ) {
	verify_dbe( R::limited( $limited ) && D::sample( $limited )['identity']['route'] === 'translated' && ! $limited->queries, 'translated' );
}
verify_dbe( D::identity( new wpdb_pgsql() )['adapter_version'] === '3.2.1', 'adapter' );
echo "DBE fixtures passed\n";
