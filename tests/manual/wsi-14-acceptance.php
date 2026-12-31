<?php
/** Offline WSI-14 response and access checks. No outbound traffic. */
namespace UIBMS\WPInternals\Admin {
	if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
		exit( 1 );
	}
	final class ModuleAccess {
		public static function allows( $type, $view ) {
			return 'view' === $type && 'web_server' === $view && $GLOBALS['enabled'];
		}
	}
}
namespace {
	use UIBMS\WPInternals\Diagnostics\WebConnection;
	use UIBMS\WPInternals\Admin\WebServer;
	define( 'ABSPATH', dirname( __DIR__, 2 ) . '/' );
	require_once ABSPATH . 'site-internals/src/Diagnostics/class-webconnection.php';
	require_once ABSPATH . 'site-internals/src/Admin/class-webserver.php';
	function __( $message ) { return $message; }
	function esc_html_e( $message ) { echo $message; }
	function home_url() { return 'https://fixture.invalid/'; }
	function current_user_can( $cap ) { return $GLOBALS['missing'] !== $cap; }
	function is_multisite() { return $GLOBALS['multi']; }
	function is_super_admin() { return false; }
	function check_wsi( $ok ) {
		if ( ! $ok ) {
			throw new RuntimeException( 'Unexpected WSI-14 result' );
		}
	}
	foreach ( array( array( false, '', false ), array( true, 'manage_options', false ), array( true, 'view_site_health_checks', false ), array( true, '', true ) ) as list( $enabled, $missing, $multi ) ) {
		ob_start();
		WebServer::render();
		check_wsi( 'Web server information is restricted.' === ob_get_clean() );
	}
	$headers = new ReflectionMethod( WebConnection::class, 'headers' );
	if ( PHP_VERSION_ID < 80100 ) {
		$headers->setAccessible( true );
	}
	$direct = $proxy = $redirect = array();
	check_wsi( $headers->invokeArgs( null, array( "HTTP/1.1 200 OK\r\nContent-Length: 0", &$direct ) ) && '0 B' === $direct['length'] && ! isset( $direct['edge_cache'] ) );
	check_wsi( $headers->invokeArgs( null, array( "HTTP/1.1 200 OK\r\nCF-Cache-Status: HIT\r\nVia: varnish\r\nSet-Cookie: private-fixture", &$proxy ) ) && 'HIT' === $proxy['edge_cache'] && isset( $proxy['varnish'] ) && false === strpos( json_encode( $proxy ), 'private-fixture' ) );
	check_wsi( $headers->invokeArgs( null, array( "HTTP/1.1 302 Found\r\nLocation: https://fixture.invalid/private", &$redirect ) ) && 302 === $redirect['status'] && false === strpos( json_encode( $redirect ), 'fixture.invalid' ) );
	define( 'WP_PROXY_HOST', 'fixture.invalid' );
	check_wsi( isset( WebConnection::inspect()['error'] ) );
	echo PHP_VERSION . " WSI-14 response and access checks passed\n";
}
