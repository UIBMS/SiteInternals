<?php
/** CLI-only regression coverage for restricted hosts and the native log reader. */
use UIBMS\WPInternals\Diagnostics\NativeProbe;
use UIBMS\WPInternals\Diagnostics\WebLogs;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit;
}
define( 'ABSPATH', dirname( __DIR__, 2 ) . '/' );
require_once ABSPATH . 'site-internals/src/Diagnostics/class-weblogs.php';

function wsi_native_check( $ok, $label ) {
	if ( ! $ok ) {
		throw new RuntimeException( $label );
	}
}

$path = tempnam( sys_get_temp_dir(), 'wsi' );
wsi_native_check( false !== $path, 'Temporary log' );
try {
	file_put_contents( $path, "first\nsecond\n" );
	if ( in_array( '--restricted', $argv, true ) ) {
		wsi_native_check( false === WebLogs::read_bytes( $path, 0, 5 ), 'Restricted reading unavailable' );
	} else {
		wsi_native_check( 'second' === WebLogs::read_bytes( $path, 6, 6 ), 'Exact log slice' );
		foreach ( array( array( -1, 1 ), array( 0, 0 ), array( 0, 4194305 ) ) as $args ) {
			wsi_native_check( false === WebLogs::read_bytes( $path, ...$args ), 'Range rejected' );
		}
		wsi_native_check( ! WebLogs::local( 'file://' . $path ) && ! WebLogs::local( '../log' ), 'Local paths only' );
		$warnings = 0;
		set_error_handler(
			static function () use ( &$warnings ) {
				++$warnings;
				return true;
			}
		);
		try {
			$result = NativeProbe::attempt(
				static function () use ( $path ) {
					file_get_contents( $path . '/missing' );
					throw new RuntimeException( 'Unavailable' );
				}
			);
			wsi_native_check( false === $result && 0 === $warnings, 'Probe warning isolation' );
			trigger_error( 'Caller warning', E_USER_WARNING );
			wsi_native_check( 1 === $warnings, 'Caller handler restored' );
		} finally {
			restore_error_handler();
		}
	}
} finally {
	unlink( $path );
}
echo PHP_VERSION . " native probe passed\n";
