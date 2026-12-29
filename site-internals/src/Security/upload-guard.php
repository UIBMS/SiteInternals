<?php
/**
 * PHP per-directory entry point. Runs before WordPress and loads no application code.
 *
 * @package SiteInternals
 */

// This file is also the PHP auto-prepend entry point, before WordPress loads.
// Allow only unrelated scripts or a stale directive after a verified disable.
if ( ! defined( 'ABSPATH' ) ) {
	if ( ( static function (): bool {
		$root = dirname( __DIR__, 4 ) . '/uploads/';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- PHP supplies the unslashed script path before WordPress exists. Compare the exact filesystem path without rewriting it.
		$file = isset( $_SERVER['SCRIPT_FILENAME'] ) && is_string( $_SERVER['SCRIPT_FILENAME'] ) ? $_SERVER['SCRIPT_FILENAME'] : '';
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
	} )() ) {
		return;
	}
	http_response_code( 403 );
	exit;
}
