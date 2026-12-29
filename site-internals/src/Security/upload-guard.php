<?php
/**
 * PHP per-directory entry point. Runs before WordPress and loads no application code.
 *
 * @package SiteInternals
 */

( static function () {
	$root = dirname( __DIR__, 4 ) . '/uploads/';
	$file = isset( $_SERVER['SCRIPT_FILENAME'] ) && is_string( $_SERVER['SCRIPT_FILENAME'] )
		? $_SERVER['SCRIPT_FILENAME'] : '';
	if ( '' === $file || $file === __FILE__ ) {
		http_response_code( 403 );
		exit;
	}
	if ( 0 !== strpos( $file, $root ) && 0 !== strpos( (string) realpath( $file ), $root ) ) {
		return;
	}
	// FPM workers may retain the directive after a verified disable.
	$name = ini_get( 'user_ini.filename' );
	if ( ! $name || basename( $name ) !== $name || ! is_file( $root . $name ) ) {
		return;
	}
	http_response_code( 403 );
	header( 'Cache-Control: no-store' );
	header( 'X-Site-Internals-Guard: ' . hash( 'sha256', basename( $file ) ) );
	exit;
} )();
