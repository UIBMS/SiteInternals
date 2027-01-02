<?php
/**
 * Local boundary and source-evidence regressions for ACR-08 through ACR-12.
 *
 * @package SiteInternals
 */

use UIBMS\WPInternals\Diagnostics\LocalStreams;
use UIBMS\WPInternals\Inspector\Source_Context;
use UIBMS\WPInternals\Support\RequestInput;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
$src = dirname( __DIR__, 2 ) . '/site-internals/src/';
require $src . 'Inspector/class-source-context.php';
require $src . 'Diagnostics/class-localstreams.php';
require $src . 'Support/class-requestinput.php';

function acr_assert( $ok, $label ) {
	if ( ! $ok ) {
		throw new LogicException( $label );
	}
}

function acr_proof( $text, $operation, $rule, $expected ) {
	$source = '<?php final class Example { public static function wrap( callable $work ) { ' . $text . ' } }';
	$column = strrpos( $source, $operation ) + 1;
	$tokens = new Source_Context( $source );
	$row    = array( 'line' => 1, 'column' => $column, 'code' => $rule );
	acr_assert( $expected === $tokens->proof( $row ), $text );
	++$row['column'];
	acr_assert( null === $tokens->proof( $row ), 'Wrong column accepted' );
}

$mask = 'WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting';
$save = '$before = \error_reporting(); try { return self::run($work); } finally { \error_reporting($before); }';
acr_proof( $save, 'error_reporting', $mask, 'error_mask_restore' );
foreach ( array( '$before =' => '$other =', '$before' => '$work', 'finally {' => 'finally { if ($ready)', 'try {' => 'try { $before = 0;', '$before)' => '0)' ) as $from => $to ) {
	acr_proof( str_replace( $from, $to, $save ), 'error_reporting', $mask, null );
}

$handler = 'WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler';
$guard   = '\set_error_handler(static fn() => true, \E_WARNING | \E_NOTICE); try { return $work(); } catch (\Throwable $e) { return false; } finally { \restore_error_handler(); }';
acr_proof( $guard, 'set_error_handler', $handler, 'scoped_warning_handler' );
foreach ( array( '\E_NOTICE' => '\E_ALL', '$work' => '$unrelated', 'true' => 'log_it()', '\restore_error_handler();' => '', 'finally {' => 'finally { if ($flag)', 'try {' => 'try { second();' ) as $from => $to ) {
	acr_proof( str_replace( $from, $to, $guard ), 'set_error_handler', $handler, null );
}

foreach ( array( 'fread' => '$file, $size', 'fwrite' => '$file, $bytes', 'fclose' => '$file' ) as $op => $args ) {
	$rule = 'WordPress.WP.AlternativeFunctions.file_system_operations_' . $op;
	$read = 'return static fn() => \is_resource($file) && \'stream\' === \get_resource_type($file) ? \\' . $op . '(' . $args . ') : false;';
	acr_proof( $read, $op, $rule, 'guarded_stream_descriptor' );
	acr_proof( $read, $op, $handler, null );
	foreach ( array( '&&' => '||', 'stream' => 'socket', 'type($file)' => 'type($other)', $op . '($file' => $op . '($other', '\\' . $op => $op ) as $from => $to ) {
		acr_proof( str_replace( $from, $to, $read ), $op, $rule, null );
	}
	if ( 'fclose' !== $op ) {
		acr_proof( str_replace( $args, '$file, change($file)', $read ), $op, $rule, null );
	}
}

function wp_unslash( $input ) {
	return stripslashes( $input );
}
function sanitize_text_field( $input ) {
	if ( 'invalidate' === $input ) {
		$_POST = null;
	} elseif ( 'mutate' === $input ) {
		$_POST['token'] = 'changed';
	}
	return $input;
}
function esc_html__( $text ) {
	return $text;
}
function wp_die( $message, $title, $args ) {
	acr_assert( 403 === $args['response'], 'Incorrect denial status' );
	throw new RuntimeException( 'denied' );
}
function check_admin_referer( $action, $field ) {
	++$GLOBALS['checks'];
	return 'edit-7' === $action && 'token' === $field && 'ok' === $_REQUEST[ $field ];
}

$checks = 0;
foreach ( array(
	array( 'POST', '', 'ok', 'ok' ),
	array( 'POST', '-1', 'ok', 'ok' ),
	array( 'POST', '-1.0', 'ok', 'ok' ),
	array( 'POST', 'edit-7', 'invalidate', 'invalidate' ),
	array( 'GET', 'edit-7', 'ok', 'ok' ),
	array( 'POST', 'edit-7', 'mutate', 'mutate' ),
	array( 'POST', 'edit-7', 'ok', 'other' ),
	array( 'POST', 'edit-7', array(), 'ok' ),
) as $case ) {
	list( $_SERVER['REQUEST_METHOD'], $action, $_POST['token'], $_REQUEST['token'] ) = $case;
	try {
		RequestInput::check_post_nonce( $action, 'token' );
		throw new LogicException( 'Expected denial' );
	} catch ( RuntimeException $error ) {
		acr_assert( 'denied' === $error->getMessage(), 'Wrong rejection' );
	}
}
$_POST['token'] = $_REQUEST['token'] = 'ok';
acr_assert( 0 === $checks, 'Invalid request reached verifier' );
acr_assert( RequestInput::check_post_nonce( 'edit-7', 'token' ), 'Valid POST rejected' );
acr_assert( ! RequestInput::check_post_nonce( 'edit-8', 'token' ) && 2 === $checks, 'Native verifier bypassed' );

if ( function_exists( 'symlink' ) && '/' === DIRECTORY_SEPARATOR ) {
	$dir = sys_get_temp_dir() . '/acr-' . bin2hex( random_bytes( 10 ) );
	acr_assert( mkdir( $dir, 0700 ), 'Temporary directory unavailable' );
	try {
		file_put_contents( $dir . '/data', 'original' );
		acr_assert( symlink( $dir . '/data', $dir . '/alias' ), 'Fixture link failed' );
		acr_assert( false === LocalStreams::open( $dir . '/alias', 'r+b' ), 'Writable symlink accepted' );
		$fp = LocalStreams::open( $dir . '/data', 'r+b' );
		acr_assert( 'original' === LocalStreams::read( $fp, 8 ) && LocalStreams::close( $fp ), 'Regular stream failed' );
		acr_assert( false === LocalStreams::write( $fp, 'x' ), 'Closed stream accepted' );
	} finally {
		if ( is_link( $dir . '/alias' ) ) {
			unlink( $dir . '/alias' );
		}
		unlink( $dir . '/data' );
		rmdir( $dir );
	}
}
// No real connection or credentials. Count initialization attempts in a PHP process without mysqli.
if ( ! function_exists( 'mysqli_init' ) ) {
	class wpdb {
		public $dbhost;
		public $parsed;
		public $ready;
		public $is_mysql;
		public function hide_errors() {}
		public function suppress_errors( $flag ) {}
		public function parse_db_host( $host ) {
			return $this->parsed;
		}
	}
	function mysqli_init() {
		++$GLOBALS['initializations'];
		return false;
	}
	require $src . 'Monitoring/class-phpstatswriter.php';
	$initializations = 0;
	$writer          = new \UIBMS\WPInternals\Monitoring\PhpStatsWriter();
	foreach ( array( array( 'P:host', 'host' ), array( 'host', 'p:host' ), array( 'host', null ), array( 'host', array() ) ) as $case ) {
		$writer->dbhost = $case[0];
		$writer->parsed = array( $case[1], null, null, false );
		acr_assert( ! $writer->db_connect() && ! $writer->ready && 0 === $initializations, 'Invalid writer host reached mysqli' );
	}
	$writer->parsed = array( 'host', null, null, false );
	acr_assert( ! $writer->db_connect() && 1 === $initializations, 'Ordinary private connection skipped' );
}
echo "ACR boundary and source evidence checks passed\n";
