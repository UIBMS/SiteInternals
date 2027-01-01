<?php
/**
 * SRV-02. Local files, simulated WordPress HTTP responses, no network.
 * Run with php tests/server-capabilities.php in a fresh CLI process.
 */

namespace UIBMS\WPInternals\Diagnostics {
	function unlink( $path ) {
		if ( 'cleanup' === $GLOBALS['scenario'] && '.php' === substr( $path, -4 ) ) {
			return false;
		}
		return \unlink( $path );
	}
}

namespace {
	use UIBMS\WPInternals\Security\Policy;
	use UIBMS\WPInternals\Security\ServerCapabilities as Checks;

	if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
		exit( 1 );
	}
	function expect_capability( $ok, $label ) {
		if ( ! $ok ) {
			throw new RuntimeException( $label );
		}
	}
	define( 'ABSPATH', sys_get_temp_dir() . '/si-srv-' . bin2hex( random_bytes( 8 ) ) . '/' );
	define( 'WP_CONTENT_DIR', ABSPATH . 'wp-content' );
	define( 'WP_CONTENT_URL', 'https://fixture.invalid/wp-content' );
	define( 'WP_PLUGIN_URL', WP_CONTENT_URL . '/plugins' );
	define( 'DB_NAME', 'fixture' );
	$uploads = WP_CONTENT_DIR . '/uploads';
	expect_capability( mkdir( $uploads, 0700, true ), 'temp root' );
	$_SERVER['DOCUMENT_ROOT']   = ABSPATH;
	$_SERVER['SERVER_SOFTWARE'] = 'nginx';
	$wpdb = new class() {
		public $prefix = 'fixture_';
		public $options = 'fixture_options';
		public $last_error = '';
		public function suppress_errors( $v ) { return false; }
		public function prepare( $q, $v ) { return $q; }
		public function get_var( $q ) { return false === strpos( $q, 'LOCK(' ) ? null : '1'; }
	};
	$user = 1;
	$cache = array();
	function maybe_serialize( $value ) { return is_array( $value ) ? serialize( $value ) : $value; }
	function get_current_user_id() { return $GLOBALS['user']; }
	function current_user_can( $cap ) { return get_current_user_id() > 0; }
	function wp_cache_delete( $key, $group ) { return true; }
	function is_multisite() { return false; }
	function is_ssl() { return true; }
	function wp_parse_url( $url, $component ) { return parse_url( $url, $component ); }
	function wp_unslash( $s ) { return $s; }
	function sanitize_text_field( $s ) { return $s; }
	function home_url() { return 'https://fixture.invalid'; }
	function site_url() { return home_url(); }
	function get_option( $key, $default = false ) { return in_array( $key, array( 'home', 'siteurl' ), true ) ? home_url() : $default; }
	function wp_upload_dir() { return array( 'basedir' => WP_CONTENT_DIR . '/uploads', 'baseurl' => WP_CONTENT_URL . '/uploads' ); }
	function set_transient( $key, $report, $ttl ) {
		expect_capability( 300 === $ttl && false === strpos( serialize( $report ), 'wpi-probe-' ), 'bounded results' );
		$GLOBALS['cache'][ $key ] = $report;
		return true;
	}
	function get_transient( $key ) { return $GLOBALS['cache'][ $key ] ?? false; }
	function is_wp_error( $r ) { return false === $r; }
	function wp_remote_retrieve_response_code( $r ) { return $r[0]; }
	function wp_remote_retrieve_body( $r ) { return $r[1]; }
	function wp_hash( $text ) { return md5( $text ); }
	function wp_remote_retrieve_header( $r, $name ) { return $r[2] ?? ''; }
	function wp_safe_remote_get( $url, $args ) {
		global $scenario, $requests;
		++$requests;
		expect_capability( 0 === strpos( $url, home_url() . '/' ) && ! $args['cookies'] && $args['sslverify'] && ! $args['redirection'] && 2 === $args['timeout'] && 16384 === $args['limit_response_size'], 'anonymous local HTTP' );
		$file = rtrim( ABSPATH, '/' ) . parse_url( $url, PHP_URL_PATH );
		parse_str( parse_url( $url, PHP_URL_QUERY ), $query );
		if ( isset( $query['wpi_srv_route'] ) && false !== strpos( $file, '-route' ) ) {
			return array( 404, '', 'foreign' === $scenario ? 'wrong' : wp_hash( 'wpi-reached|' . $query['wpi_srv_route'] ) );
		}
		if ( false !== strpos( $url, '?rest_route=' ) ) {
			return array( 200, json_encode( array( 'url' => site_url(), 'home' => 'foreign' === $scenario ? 'https://other.invalid' : home_url() ) ) );
		}
		if ( 'timeout' === $scenario ) {
			return false;
		}
		if ( is_dir( $file ) ) {
			return array( 200, basename( glob( $file . 'marker-*' )[0] ) );
		}
		$text = file_get_contents( $file );
		expect_capability( 1 === preg_match( '/^\.wpi-probe-[a-f0-9]{24}\{color:inherit\}$/', $text ), 'CSS only' );
		if ( '.css' === substr( $file, -4 ) || 'public' === $scenario ) {
			return array( 200, $text );
		}
		if ( 'redirect' === $scenario ) { return array( 302, '' ); }
		if ( 'removed' === $scenario ) { unlink( $file ); return array( 404, '' ); }
		if ( 'exception' === $scenario ) { throw new RuntimeException( 'fixture' ); }
		return array( 403, 'denied' );
	}
	require_once dirname( __DIR__ ) . '/site-internals/src/Security/class-servercapabilities.php';
	$state = Policy::blank();
	$rev = Policy::revision( $state );
	$requests = 0;
	try {
		$user = 0;
		expect_capability( 'restricted' === Checks::check( $rev ), 'authorization' );
		$user = 1;
		expect_capability( 'stale' === Checks::check( 'old' ) && 0 === $requests, 'revision' );
		foreach ( array( 'denied' => 'blocked', 'public' => 'served', 'timeout' => 'unknown', 'foreign' => 'blocked', 'redirect' => 'unknown', 'removed' => 'unknown', 'cleanup' => 'cleanup', 'exception' => 'busy' ) as $scenario => $expected ) {
			$requests = 0;
			$id = Checks::check( $rev );
			$count = $requests;
			$out = Checks::report( $id, $state );
			expect_capability( $count === $requests && $count <= 8 && $count >= 4, 'request budget and passive read' );
			if ( 'exception' === $scenario ) {
				expect_capability( 'busy' === $id && ! $out, 'failure' );
			} else {
				expect_capability( $expected === ( $out['upload_execution'] ?? 'unknown' ), $scenario );
				expect_capability( ( 'foreign' === $scenario ? 'unknown' : 'reached' ) === $out['asset'], 'routing' );
				if ( 'timeout' !== $scenario ) {
					expect_capability( 'listed' === $out['directory_listing'], 'listing' );
				}
				$user = 2;
				expect_capability( ! Checks::report( $id, $state ), 'per-user' );
				$user = 1;
			}
			if ( 'cleanup' === $scenario ) {
				unlink( glob( $uploads . '/wpi-probe-*.php' )[0] );
			}
			expect_capability( ! glob( $uploads . '/*' ) && ! glob( ABSPATH . 'wpi-probe-*' ) && ! glob( ABSPATH . 'wp-config.*' ) && ! file_exists( ABSPATH . '.htaccess' ), 'cleanup' );
			echo "PASS $scenario\n";
		}
	} finally {
		rmdir( $uploads );
		rmdir( WP_CONTENT_DIR );
		rmdir( ABSPATH );
	}
}
