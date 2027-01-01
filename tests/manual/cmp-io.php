<?php
/**
 * Local CMP-05 and CMP-06 fixtures. No WordPress installation required.
 *
 * @package SiteInternals
 */

use UIBMS\WPInternals\Diagnostics\LocalStreams;
use UIBMS\WPInternals\Diagnostics\NativeProbe;
use UIBMS\WPInternals\Security\ServerRules;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
require dirname( __DIR__, 2 ) . '/site-internals/src/Security/class-serverrules.php';

function cmp_io_check( $ok, $label ) {
	if ( ! $ok ) {
		throw new RuntimeException( $label );
	}
}

$dir  = realpath( sys_get_temp_dir() ) . '/cmp-' . bin2hex( random_bytes( 12 ) );
$file = $dir . '/sample';
$link = $dir . '/link';
if ( ! NativeProbe::available() ) {
	cmp_io_check( ! NativeProbe::attempt( static fn() => true ), 'Handler unavailable' );
	cmp_io_check( ! LocalStreams::create_directory( $dir, 0700 ) && ! file_exists( $dir ), 'No side effects' );
	echo "Unavailable handler checks passed\n";
	exit;
}

$events = array();
set_error_handler(
	static function ( $level ) use ( &$events ) {
		$events[] = $level;
		return true;
	}
);
try {
	cmp_io_check( false === LocalStreams::contents( $file, 8 ), 'Missing file' );
	cmp_io_check( false === NativeProbe::attempt( static function () {
		throw new RuntimeException( 'fixture' );
	} ), 'Exception recovery' );
	cmp_io_check( ! $events, 'Native warning leaked' );
	trigger_error( 'fixture', E_USER_NOTICE );
	cmp_io_check( array( E_USER_NOTICE ) === $events, 'Original handler restored' );
	cmp_io_check( ! LocalStreams::open( 'php://memory', 'rb' ) && ! LocalStreams::open( 'data:,test', 'rb' ), 'Wrapper rejected' );
	cmp_io_check( ! LocalStreams::open( $file . "\0", 'rb' ), 'NUL rejected' );
	if ( ini_get( 'open_basedir' ) ) {
		cmp_io_check( false === LocalStreams::contents( '/outside-cmp-fixture', 1 ), 'Restricted read' );
	}
	cmp_io_check( LocalStreams::create_directory( $dir, 0700 ), 'Private directory' );
	$h = LocalStreams::open( $file, 'x+b' );
	cmp_io_check( $h && ! LocalStreams::open( $file, 'xb' ) && ! LocalStreams::open( $file, 'wb' ), 'Exclusive creation' );
	cmp_io_check( 6 === LocalStreams::write( $h, 'abcdef' ) && rewind( $h ), 'Write and rewind' );
	cmp_io_check( 'ab' === LocalStreams::read( $h, 2 ) && 'cdef' === LocalStreams::read( $h, 8 ), 'Partial read' );
	cmp_io_check( LocalStreams::close( $h ) && ! LocalStreams::close( $h ), 'Release descriptor' );
	cmp_io_check( 'abc' === LocalStreams::contents( $file, 3 ), 'Prefix limit' );
	cmp_io_check( ! LocalStreams::remove_directory( $dir ), 'Nonempty directory preserved' );
	cmp_io_check( LocalStreams::permissions( $file, 0600 ) && ! LocalStreams::permissions( $file, 04777 ), 'Permission bits' );
	$replace = new ReflectionMethod( ServerRules::class, 'replace' );
	if ( PHP_VERSION_ID < 80100 ) {
		$replace->setAccessible( true );
	}
	if ( '/' === DIRECTORY_SEPARATOR && function_exists( 'symlink' ) ) {
		cmp_io_check( symlink( $file, $link ) && ! LocalStreams::permissions( $link, 0644 ), 'Reject link chmod' );
		cmp_io_check( ! $replace->invoke( null, $link, 'abcdef', 'oops' ), 'Reject link replacement' );
		cmp_io_check( LocalStreams::remove( $link ), 'Remove link only' );
	}
	cmp_io_check( ! $replace->invoke( null, $file, 'stale', 'oops' ), 'Reject stale snapshot' );
	cmp_io_check( $replace->invoke( null, $file, 'abcdef', 'new' ), 'Publish matching snapshot' );
	cmp_io_check( 'new' === LocalStreams::contents( $file, 8 ), 'Replacement bytes' );
	cmp_io_check( LocalStreams::remove( $file ) && LocalStreams::remove_directory( $dir ), 'Cleanup' );
	cmp_io_check( array( E_USER_NOTICE ) === $events, 'Unexpected warnings' );
} finally {
	restore_error_handler();
	if ( isset( $h ) && is_resource( $h ) ) {
		fclose( $h );
	}
	if ( is_link( $link ) ) {
		unlink( $link );
	}
	if ( is_file( $file ) ) {
		unlink( $file );
	}
	if ( is_dir( $dir ) ) {
		rmdir( $dir );
	}
}
echo "Local stream, warning and replacement checks passed\n";
