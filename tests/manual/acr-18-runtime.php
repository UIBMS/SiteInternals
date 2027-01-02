<?php
/** Disposable WordPress and mysqli doubles. Run with php -n for the database checks. */
use UIBMS\WPInternals\Monitoring\PhpStatsWriter;
use UIBMS\WPInternals\Security\Policy;
use UIBMS\WPInternals\Security\Runtime;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', realpath( sys_get_temp_dir() ) . '/acr18-' . bin2hex( random_bytes( 10 ) ) . '/' );
$src = dirname( __DIR__, 2 ) . '/site-internals/src/';
require $src . 'Security/class-runtime.php';

function acr18_expect( $ok, $label ) {
	if ( ! $ok ) {
		throw new LogicException( $label );
	}
}

function get_option( $key ) {
	return 'https://example.invalid';
}
function wp_parse_url( $url, $component ) {
	return parse_url( $url, $component );
}
function is_multisite() {
	return false;
}
function is_admin() {
	return false;
}
function is_user_logged_in() {
	return false;
}
function is_ssl() {
	return $GLOBALS['tls'];
}
function wp_unslash( $s ) {
	return stripslashes( $s );
}
function nocache_headers() {
	++$GLOBALS['nocache'];
}
function wp_safe_redirect( $url, $status ) {
	acr18_expect( 'https://example.invalid/test-door/' === $url && 302 === $status, 'Unexpected redirect' );
	throw new RuntimeException( 'redirect' );
}
function acr18_route( $state, $uri, $expected ) {
	$property = new ReflectionProperty( Runtime::class, 'state' );
	if ( PHP_VERSION_ID < 80100 ) {
		$property->setAccessible( true );
	}
	$property->setValue( null, $state );
	$_SERVER['REQUEST_URI'] = $uri;
	$GLOBALS['nocache'] = 0;
	$GLOBALS['pagenow'] = 'index.php';
	$result = 'pass';
	try {
		Runtime::login_route();
	} catch ( RuntimeException $error ) {
		$result = $error->getMessage();
	}
	acr18_expect( $expected === $result, $uri . ' expected ' . $expected . ' got ' . $result );
	acr18_expect( ( 'pass' === $expected ? 0 : 1 ) === $GLOBALS['nocache'], 'Cache headers' );
	acr18_expect( ( 'login' === $result ? 'wp-login.php' : 'index.php' ) === $GLOBALS['pagenow'], 'Login context' );
}
$state = array(
	'context' => Policy::context(),
	'slug' => 'test-door',
	'rules' => array( 'login_url' => true ),
);
$tls = true;
acr18_expect( mkdir( ABSPATH, 0700 ), 'Login fixture' );
try {
	file_put_contents( ABSPATH . 'wp-login.php', '<?php throw new RuntimeException("login");' );
	acr18_route( $state, '/test-door/', 'login' );
	acr18_route( $state, '/test-door?action=resetpass', 'login' );
	acr18_route( $state, '/test-door/other', 'pass' );
	acr18_route( $state, '/test-door%2f', 'pass' );
	acr18_route( array_replace( $state, array( 'context' => 'stale' ) ), '/test-door/', 'pass' );
	acr18_route( array_replace( $state, array( 'rules' => array() ) ), '/test-door/', 'pass' );
	acr18_route( array_replace( $state, array( 'slug' => '../test' ) ), '/../test/', 'pass' );
	$tls = false;
	acr18_route( $state, '/test-door', 'redirect' );
} finally {
	unlink( ABSPATH . 'wp-login.php' );
	rmdir( ABSPATH );
}
echo "ACR-18 login routing checks passed\n";

if ( extension_loaded( 'mysqli' ) || function_exists( 'mysqli_init' ) ) {
	echo "Use a CLI without mysqli for the isolated writer fixture\n";
	exit;
}
define( 'MYSQLI_OPT_CONNECT_TIMEOUT', 1 );
define( 'MYSQLI_OPT_READ_TIMEOUT', 2 );
class wpdb {
	public $dbhost = 'host';
	public $dbuser = '';
	public $dbpassword = '';
	public $dbname = '';
	public $ready = false;
	public $is_mysql;
	public $has_connected;
	public $dbh;
	public $parsed = array( 'host', null, null, false );
	public function hide_errors() {}
	public function suppress_errors( $flag ) {}
	public function parse_db_host( $name ) {
		return $this->parsed;
	}
}
class Acr18Handle {
	public $steps = array();
	public function options( $id, $seconds ) {
		acr18_expect( 1 === $seconds, 'Timeout changed' );
		$this->steps[] = $id;
		if ( 'throw' === $GLOBALS['failure'] && 2 === $id ) {
			throw new RuntimeException( 'Option failure' );
		}
		return $GLOBALS['failure'] !== $id;
	}
	public function real_connect( $host ) {
		$this->steps[] = 'connect';
		return 'connect' !== $GLOBALS['failure'] && 'host' === $host;
	}
	public function autocommit( $enabled ) {
		$this->steps[] = 'autocommit';
		return 'autocommit' !== $GLOBALS['failure'] && true === $enabled;
	}
	public function close() {
		$this->steps[] = 'close';
	}
}
if ( ! function_exists( 'mysqli_init' ) ) {
	function mysqli_init() {
		return $GLOBALS['fake'];
	}
}
require $src . 'Monitoring/class-phpstatswriter.php';
$wpdb = new wpdb();
$wpdb->dbh = new Acr18Handle();
foreach ( array(
	array( 1, array( 1, 'close' ) ),
	array( 2, array( 1, 2, 'close' ) ),
	array( 'throw', array( 1, 2, 'close' ) ),
	array( 'connect', array( 1, 2, 'connect', 'close' ) ),
	array( 'autocommit', array( 1, 2, 'connect', 'autocommit', 'close' ) ),
	array( null, array( 1, 2, 'connect', 'autocommit' ) ),
) as $case ) {
	list( $failure, $expected ) = $case;
	$fake = new Acr18Handle();
	$writer = new PhpStatsWriter();
	$success = null === $failure;
	acr18_expect( $success === $writer->db_connect() && $success === $writer->ready, 'Writer readiness' );
	acr18_expect( $expected === $fake->steps && ! $wpdb->dbh->steps, 'Connection order or isolation' );
	acr18_expect( $success ? $writer->dbh === $fake : null === $writer->dbh, 'Handle leaked' );
}
$fake = new Acr18Handle();
foreach ( array( array(), array( 'p:host', null, null, false ), array( 'host' ) ) as $bad ) {
	$writer = new PhpStatsWriter();
	$writer->parsed = $bad;
	acr18_expect( ! $writer->db_connect() && ! $fake->steps, 'Invalid host reached setup' );
}
echo "ACR-18 isolated writer checks passed\n";
