<?php
/** SRV-06. Offline route resolution using disposable local files. */
use UIBMS\WPInternals\Security\RoutedIntegration;
use UIBMS\WPInternals\Security\Policy;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', sys_get_temp_dir() . '/si-nginx-' . bin2hex( random_bytes( 8 ) ) . '/' );
define( 'HC_CONTENT', 'relocated' === ( $argv[1] ?? '' ) ? 'local-assets' : 'wp-content' );
define( 'WP_CONTENT_DIR', ABSPATH . HC_CONTENT );
require_once dirname( __DIR__ ) . '/site-internals/src/Security/class-routedintegration.php';

// SRV-10. Exercise the real dispatcher for requests already routed to WordPress.
class FixtureDenial extends RuntimeException {}
function status_header( $code ) { throw new FixtureDenial( 'HTTP status', $code ); }
function wp_unslash( $input ) { return $input; }
function sanitize_text_field( $input ) { return $input; }
function is_multisite() { return false; }
function is_ssl() { return true; }
function is_admin() { return false; }
function wp_parse_url( $url, $component ) { return parse_url( $url, $component ); }
function get_option( $key, $default = false ) {
	if ( Policy::OPTION === $key ) {
		return $GLOBALS['policy'];
	}
	if ( 'permalink_structure' === $key ) {
		return '/%postname%/';
	}
	return in_array( $key, array( 'home', 'siteurl' ), true ) ? 'https://fixture.invalid' : $default;
}

function check_guard( $uri, $expected ) {
	$_SERVER['REQUEST_URI'] = $uri;
	$status                 = 0;
	try {
		RoutedIntegration::dispatch();
	} catch ( FixtureDenial $response ) {
		$status = $response->getCode();
	}
	if ( $expected !== $status ) {
		throw new RuntimeException( "Unexpected status $status for $uri, expected $expected" );
	}
}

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
		$source = '/' . str_replace( 'wp-content', HC_CONTENT, $prefix ) . '/sample.css';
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
	$folder = ABSPATH . HC_CONTENT . '/plugins/demo';
	mkdir( $folder );
	$dirs[]  = $folder;
	$files[] = $folder . '/main.js';
	file_put_contents( $folder . '/main.js', '/* sample */' );
	$state['plugin_paths']['demo'] = array( 'file' => 'demo/demo.php', 'path' => 'custom-local' );
	check_target( $state, '/custom-local/main.js', '/' . HC_CONTENT . '/plugins/demo/main.js' );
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
	$_SERVER['SERVER_SOFTWARE'] = 'nginx/1.24';
	$_SERVER['DOCUMENT_ROOT']   = ABSPATH;
	$_SERVER['REQUEST_METHOD']  = 'GET';
	$guards = array(
		'directory_listing' => '/' . HC_CONTENT . '/uploads/',
		'upload_execution'  => '/' . HC_CONTENT . '/uploads/sample.php',
		'sensitive_files'   => '/wp-config.sample.bak',
	);
	for ( $mask = 0; $mask < 8; ++$mask ) {
		$policy             = Policy::blank();
		$policy['context']  = Policy::context();
		$policy['provider'] = 'nginx';
		foreach ( array_keys( $guards ) as $bit => $key ) {
			if ( $mask & ( 1 << $bit ) ) {
				$policy['managed'][]     = $key;
				$policy['rules'][ $key ] = '1';
			}
		}
		foreach ( $guards as $key => $uri ) {
			check_guard( $uri, isset( $policy['rules'][ $key ] ) ? 403 : 0 );
		}
		check_guard( '/' . HC_CONTENT . '/uploads/sample.css', 0 );
		check_guard( '/' . HC_CONTENT . '/plugins/demo/main.js', 0 );
		check_guard( '/' . HC_CONTENT . '/plugins/demo/', 0 ); // Has an index.html file.
		check_guard( '/ordinary-page/', 0 );
	}
	echo "PASS eight Nginx routed protection combinations and normal requests\n";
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
