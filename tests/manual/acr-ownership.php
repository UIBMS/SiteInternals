<?php
/** Disposable ACR-03 ownership and replacement checks. */
use UIBMS\WPInternals\Diagnostics\OwnedEntry;
use UIBMS\WPInternals\Inspector\InspectionScratch;
use UIBMS\WPInternals\Security\ServerRules;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', realpath( sys_get_temp_dir() ) . DIRECTORY_SEPARATOR . 'acr-' . bin2hex( random_bytes( 12 ) ) . DIRECTORY_SEPARATOR );
require dirname( __DIR__, 2 ) . '/site-internals/src/Security/class-serverrules.php';
require dirname( __DIR__, 2 ) . '/site-internals/src/Inspector/class-inspectionscratch.php';
function acr_owned( $ok, $label ) {
	if ( ! $ok ) {
		throw new RuntimeException( $label );
	}
}
acr_owned( mkdir( ABSPATH, 0700 ), 'fixture directory' );
$file = ABSPATH . 'marker.css';
$swap = ABSPATH . 'saved';
$dir  = ABSPATH . 'folder';
try {
	$write = new ReflectionMethod( ServerRules::class, 'write_probe' );
	$clean = new ReflectionMethod( ServerRules::class, 'cleanup' );
	if ( PHP_VERSION_ID < 80100 ) {
		$write->setAccessible( true );
		$clean->setAccessible( true );
	}
	acr_owned( $write->invoke( null, 'marker.css', 'first' ), 'exclusive probe' );
	acr_owned( ! $write->invoke( null, 'marker.css', 'again' ), 'collision' );
	file_put_contents( $file, 'other' );
	$clean->invoke( null );
	acr_owned( 'other' === file_get_contents( $file ), 'same-length edit preserved' );
	unlink( $file );
	acr_owned( $write->invoke( null, 'marker.css', 'first' ), 'second probe' );
	$clean->invoke( null );
	acr_owned( ! file_exists( $file ), 'remove owned marker' );
	$claim = OwnedEntry::create( $file, 'owned', true );
	acr_owned( $claim && $claim->matches(), 'private claim' );
	rename( $file, $swap );
	file_put_contents( $file, 'other' );
	acr_owned( ! $claim->permissions( 0600 ) && ! $claim->remove(), 'replacement refused' );
	unlink( $file );
	if ( '/' === DIRECTORY_SEPARATOR && function_exists( 'symlink' ) ) {
		symlink( $swap, $file );
		acr_owned( ! $claim->remove() && is_link( $file ), 'symlink preserved' );
		unlink( $file );
	}
	rename( $swap, $file );
	acr_owned( $claim->remove(), 'original cleanup' );
	$folder = OwnedEntry::directory( $dir );
	acr_owned( $folder && ! OwnedEntry::directory( $dir ), 'directory collision' );
	file_put_contents( $dir . '/child', 'foreign' );
	acr_owned( ! $folder->remove() && is_file( $dir . '/child' ), 'no recursive removal' );
	unlink( $dir . '/child' );
	acr_owned( $folder->remove(), 'empty owned directory' );
	$handle = InspectionScratch::open( $file, true, true, true );
	if ( '/' === DIRECTORY_SEPARATOR ) {
		acr_owned( 0 === ( fstat( $handle )['mode'] & 0077 ), 'private before first write' );
	}
	fclose( $handle );
	acr_owned( ! InspectionScratch::discard( $file, time() - 3600 ) && file_exists( $file ), 'recent cache retained' );
	acr_owned( InspectionScratch::discard( $file ) && ! file_exists( $file ), 'private cleanup' );
	echo "ACR ownership checks passed\n";
} finally {
	foreach ( array( $file, $swap, $dir . '/child' ) as $item ) {
		if ( is_file( $item ) || is_link( $item ) ) {
			unlink( $item );
		}
	}
	if ( is_dir( $dir ) ) {
		rmdir( $dir );
	}
	rmdir( ABSPATH );
}
