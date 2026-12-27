<?php
/** Isolated regression proof for the Plugin Check corrections in 0.0.193. */
define( 'ABSPATH', __DIR__ );
require dirname( __DIR__ ) . '/site-internals/src/Inspector/class-nativestandards.php';
require dirname( __DIR__ ) . '/site-internals/src/Optimization/class-scope.php';

use UIBMS\WPInternals\Inspector\NativeStandards;
use UIBMS\WPInternals\Optimization\Scope;

function verify_plugin_check( $condition, string $message ): void {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

// The previous exact segment policy is the independent oracle; the final file
// name is never treated as a directory, and matching is case-insensitive.
$directories = array( 'vendor', 'vendors', 'node_modules', 'tgm-plugin-activation', 'freemius', 'dompdf', 'cmb2', 'redux-framework', 'cherry-framework', 'titan-framework', 'guzzlehttp', 'plugin-update-checker', 'composer_directory', 'action-scheduler', 'phpseclib' );
foreach ( $directories as $directory ) {
	foreach ( array( "$directory/main.php", "src/$directory/main.php", 'src\\' . strtoupper( $directory ) . '\\main.php', "$directory/" ) as $path ) {
		verify_plugin_check( NativeStandards::is_vendor_path( $path ), 'Missed vendor directory: ' . $path );
	}
	foreach ( array( $directory, "src/$directory", "src/pre-$directory/main.php", "src/$directory-extra/main.php", "$directory.php" ) as $path ) {
		verify_plugin_check( ! NativeStandards::is_vendor_path( $path ), 'Incorrect vendor match: ' . $path );
	}
}
foreach ( array( 'global', 'home', 'archives', 'legacy', '' ) as $mode ) {
	verify_plugin_check( array( 'mode' => $mode, 'include' => '', 'exclude' => '' ) === Scope::definition( $mode ), 'Incorrect default policy shape.' );
}
$expected = array( 'mode' => 'selected', 'include' => '1,2', 'exclude' => '3,4' );
verify_plugin_check( $expected === Scope::validate( 'selected', '1,2,1', '3,4,3' ), 'Stored policy normalization changed.' );
verify_plugin_check( Scope::valid( array( 'scope' => $expected ) ), 'Previously valid stored policy was rejected.' );
verify_plugin_check( null === Scope::validate( 'selected', '', '3' ), 'Empty selection accepted.' );
verify_plugin_check( null === Scope::validate( 'global', '1', '3' ), 'Invalid global inclusion accepted.' );
verify_plugin_check( null === Scope::validate( 'selected', '1', 'invalid' ), 'Invalid exclusion accepted.' );
verify_plugin_check( 'Depth 4 · healthy' === sprintf( 'Depth %1$d · %2$s', 4, 'healthy' ), 'Translated default output changed.' );
verify_plugin_check( 'healthy · Depth 4' === sprintf( '%2$s · Depth %1$d', 4, 'healthy' ), 'Translation reordering failed.' );
echo "Plugin Check targeted regressions passed.\n";
