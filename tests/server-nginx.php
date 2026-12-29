<?php
/** SRV-06. Offline route resolution using disposable local files. */
use UIBMS\WPInternals\Security\RoutedIntegration;
use UIBMS\WPInternals\Security\Policy;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', sys_get_temp_dir() . '/si-nginx-' . bin2hex( random_bytes( 8 ) ) . '/' );
require_once dirname( __DIR__ ) . '/site-internals/src/Security/class-routedintegration.php';

function check_target( $state, $path, $expected ) {
	if ( $expected !== RoutedIntegration::target( $path, $state ) ) {
		throw new RuntimeException( 'Unexpected static route for ' . $path );
	}
}

$state = Policy::blank();
$files = array();
$dirs  = array();
try {
	foreach ( Policy::ALIASES as $id => $prefix ) {
		$source = '/' . $prefix . '/sample.css';
		$alias  = '/' . $state['paths'][ $id ] . '/sample.css';
		$dir    = dirname( ABSPATH . ltrim( $source, '/' ) );
		mkdir( $dir, 0700, true );
		$dirs[]  = $dir;
		$files[] = $dir . '/sample.css';
		file_put_contents( $dir . '/sample.css', '/* sample */' );
		check_target( $state, $alias, '' );
		$state['rules'][ $id ] = '1';
		$state['managed'][]    = $id;
		check_target( $state, $alias, $source );
	}
	$folder = ABSPATH . 'wp-content/plugins/demo';
	mkdir( $folder );
	$dirs[]  = $folder;
	$files[] = $folder . '/main.js';
	file_put_contents( $folder . '/main.js', '/* sample */' );
	$state['plugin_paths']['demo'] = array( 'file' => 'demo/demo.php', 'path' => 'custom-local' );
	check_target( $state, '/custom-local/main.js', '/wp-content/plugins/demo/main.js' );
	check_target( $state, '/si-resources/plugins/demo/main.js', '' );
	check_target( $state, '/custom-local/missing.js', '' );
	check_target( $state, '/custom-local/../demo/main.js', '' );
	foreach ( array( 'test.php', 'test.php.js', 'a%20b.js', '.private.js', 'index.html' ) as $bad ) {
		$files[] = $folder . '/' . $bad;
		file_put_contents( $folder . '/' . $bad, '/* sample */' );
		check_target( $state, '/custom-local/' . $bad, '' );
	}
	mkdir( ABSPATH . 'custom-local' );
	$dirs[] = ABSPATH . 'custom-local';
	check_target( $state, '/custom-local/main.js', '' );
	echo "PASS Nginx static routing, inactive routes, exclusions and collisions\n";
} finally {
	foreach ( $files as $file ) {
		unlink( $file );
	}
	foreach ( array_reverse( $dirs ) as $dir ) {
		rmdir( $dir );
	}
	rmdir( ABSPATH );
}
