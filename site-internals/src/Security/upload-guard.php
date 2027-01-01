<?php
/**
 * PHP per-directory entry point. Runs before WordPress and loads no application code.
 *
 * @package SiteInternals
 */

// This file is also the PHP auto-prepend entry point, before WordPress loads.
// Allow only unrelated scripts or a stale directive after a verified disable.
if ( ! defined( 'ABSPATH' ) ) {
	if ( ( static function ( array $server ): bool {
		$root = dirname( __DIR__, 4 ) . '/uploads/';
		// PHP supplies an unslashed path before WordPress loads. Reject invalid bytes.
		$file = $server['SCRIPT_FILENAME'] ?? '';
		if ( ! is_string( $file ) || preg_match( '/[\x00-\x1F\x7F]/', $file ) || false !== strpos( $file, '://' ) ) {
			return false;
		}
		if ( '' === $file || $file === __FILE__ || realpath( $file ) === __FILE__ ) {
			return false;
		}
		if ( 0 !== strpos( $file, $root ) && 0 !== strpos( (string) realpath( $file ), $root ) ) {
			return true;
		}
		$name = ini_get( 'user_ini.filename' );
		if ( ! $name || basename( $name ) !== $name || ! is_file( $root . $name ) ) {
			return true;
		}
		header( 'Cache-Control: no-store' );
		header( 'X-Site-Internals-Guard: ' . hash( 'sha256', basename( $file ) ) );
		return false;
	} )( $_SERVER ) ) {
		return;
	}
	http_response_code( 403 );
	exit;
}
