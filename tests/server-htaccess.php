<?php
/**
 * SRV-04. Real temporary files with simulated Apache and LiteSpeed responses.
 * Run with php tests/server-htaccess.php. No network or WordPress required.
 */
namespace UIBMS\WPInternals\Security {
	function usleep( $delay ) {
		$GLOBALS['waits'][] = $delay;
	}
}

namespace {
	use UIBMS\WPInternals\Security\Policy;
	use UIBMS\WPInternals\Security\ServerRules;

	if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
		exit( 1 );
	}
	function assert_rule( $ok, $label ) {
		if ( ! $ok ) {
			throw new RuntimeException( $label );
		}
	}
	define( 'ABSPATH', sys_get_temp_dir() . '/si-htaccess-' . bin2hex( random_bytes( 8 ) ) . '/' );
	define( 'HC_CONTENT', 'relocated' === ( $argv[1] ?? '' ) ? 'local-assets' : 'wp-content' );
	define( 'WP_CONTENT_DIR', ABSPATH . HC_CONTENT );
	define( 'WP_CONTENT_URL', 'https://fixture.invalid/' . HC_CONTENT );
	define( 'WP_PLUGIN_URL', WP_CONTENT_URL . '/plugins' );
	$uploads = WP_CONTENT_DIR . '/uploads';
	assert_rule( mkdir( $uploads, 0700, true ), 'disposable root' );
	$_SERVER['DOCUMENT_ROOT']   = ABSPATH;
	$_SERVER['SERVER_SOFTWARE'] = 'Apache';
	function is_multisite() { return false; }
	function is_ssl() { return true; }
	function wp_parse_url( $url, $component ) { return parse_url( $url, $component ); }
	function wp_unslash( $s ) { return $s; }
	function sanitize_text_field( $s ) { return $s; }
	function wp_is_writable( $path ) { return is_writable( $path ); }
	function home_url( $path ) { return 'https://fixture.invalid' . $path; }
	function get_option( $key ) { return 'permalink_structure' === $key ? '/%postname%/' : home_url( '' ); }
	function wp_upload_dir() { return array( 'basedir' => WP_CONTENT_DIR . '/uploads', 'baseurl' => WP_CONTENT_URL . '/uploads' ); }
	function is_wp_error( $r ) { return false === $r; }
	function wp_remote_retrieve_response_code( $r ) { return $r[0]; }
	function wp_remote_retrieve_body( $r ) { return $r[1]; }
	define( 'OBJECT', 'OBJECT' );
	function get_post_types() { return array(); }
	function get_taxonomies() { return array(); }
	function get_page_by_path() { return null; }
	function url_to_postid() { return 0; }
	function wp_remote_retrieve_header( $r, $key ) { return $r[2] ?? 'text/css'; }

	function wp_safe_remote_get( $url, $args ) {
		global $scenario, $requests, $waits;
		++$requests;
		assert_rule( 0 === strpos( $url, home_url( '/' ) ) && $args['sslverify'] && ! $args['cookies'] && 0 === $args['redirection'], 'bounded anonymous request' );
		$relative = ltrim( parse_url( $url, PHP_URL_PATH ), '/' );
		$file     = ABSPATH . $relative;
		if ( is_dir( $file ) ) {
			if ( 'delayed' === $scenario && ! $waits ) {
				return array( 200, 'marker.css' );
			}
			return array( 403, 'listing' === $scenario ? 'Index: marker.css' : '' );
		}
		if ( 0 === strpos( $relative, 'si-media/' ) ) {
			if ( false !== strpos( $url, 'before-' ) ) {
				if ( 'offline' === $scenario ) {
					return false;
				}
				return 'claimed' === $scenario ? array( 200, 'existing content' ) : array( 404, '' );
			}
			$body = file_get_contents( WP_CONTENT_DIR . '/uploads/' . basename( $file ) );
			return 'wrong-alias' === $scenario ? array( 200, 'other' ) : array( 200, $body );
		}
		if ( '.bak' === substr( $file, -4 ) ) {
			if ( 'missing' === $scenario && is_file( $file ) ) {
				unlink( $file );
			}
			return array( 404, 'backup' === $scenario ? file_get_contents( $file ) : '' );
		}
		if ( '.php' === substr( $file, -4 ) ) {
			return array( 403, '' );
		}
		$body = file_get_contents( $file );
		if ( 0 === strpos( $relative, HC_CONTENT . '/uploads/' ) && false !== strpos( $url, 'after-' ) ) {
			if ( 'wrong-source' === $scenario ) {
				return array( 200, 'changed original' );
			}
			if ( 'wrong-type' === $scenario ) {
				return array( 200, $body, 'text/html' );
			}
		}
		return array( 200, $body );
	}

	require_once dirname( __DIR__ ) . '/site-internals/src/Security/class-serverrules.php';
	$path    = ABSPATH . '.htaccess';
	$foreign = "# BEGIN WordPress\r\n# untouched\r\n# END WordPress\r\n";
	file_put_contents( $path, $foreign );
	$old = Policy::blank();
	try {
		$_SERVER['HTTP_X_FORWARDED_SERVER'] = 'Apache';
		foreach ( array( 'nginx', 'OpenLiteSpeed', 'Open LiteSpeed', 'Open-LiteSpeed', 'LiteSpeed/1.9.6 Open', 'Angie/1.6', 'Microsoft-IIS/10.0', 'lighttpd/1.4' ) as $banner ) {
			$_SERVER['SERVER_SOFTWARE'] = $banner;
			assert_rule( 'available' === ServerRules::status( 'sensitive_files', $old ), 'runtime verification ' . $banner );
			assert_rule( 'restricted' === ServerRules::change( $old, $old, '', false ) && file_get_contents( $path ) === $foreign, 'no .htaccess writes ' . $banner );
		}
		foreach ( array( 'LiteSpeed Cache', 'Apache Tomcat', 'Apache-Coyote', 'Apache OpenLiteSpeed', '' ) as $banner ) {
			$_SERVER['SERVER_SOFTWARE'] = $banner;
			assert_rule( 'host_layout' === ServerRules::status( 'sensitive_files', $old ), 'no writer: ' . $banner );
		}
		$cases = array(
			array( 'directory_listing', 'delayed', 'saved' ),
			array( 'directory_listing', 'listing', 'verification_failed' ),
			array( 'sensitive_files', 'normal', 'saved' ),
			array( 'sensitive_files', 'backup', 'verification_failed' ),
			array( 'sensitive_files', 'missing', 'verification_failed' ),
			array( 'upload_execution', 'normal', 'saved' ),
			array( 'uploads', 'normal', 'saved' ),
			array( 'uploads', 'claimed', 'alias_preflight_claimed' ),
			array( 'uploads', 'offline', 'alias_preflight_network' ),
			array( 'uploads', 'wrong-source', 'control_unverified' ),
			array( 'uploads', 'wrong-type', 'control_unverified' ),
			array( 'uploads', 'wrong-alias', 'alias_unverified' ),
		);
		foreach ( array( 'Apache/2.4', 'LiteSpeed', 'nginx (Apache/2.4)', 'nginx (LiteSpeed)' ) as $banner ) {
			$_SERVER['SERVER_SOFTWARE'] = $banner;
			foreach ( $cases as list( $id, $scenario, $expected ) ) {
				$requests = 0;
				$waits    = array();
				$before   = $old;
				if ( 'uploads' === $id ) {
					$before['alias_path_staged'] = array( $id );
					assert_rule( 'saved' === ServerRules::change( $old, $before, $id, false ), 'stage draft' );
					ServerRules::commit();
				}
				$snapshot             = file_get_contents( $path );
				$next                 = $before;
				$next['managed'][]    = $id;
				$next['rules'][ $id ] = '1';
				$result               = ServerRules::change( $before, $next, $id, true );
				assert_rule( $expected === $result, "$banner $id $scenario expected $expected got $result" );
				assert_rule( $requests <= 10 && count( $waits ) <= 1, 'bounded checks' );
				if ( 'saved' === $result ) {
					ServerRules::commit();
					assert_rule( ServerRules::matches( $next ), 'active' );
					$count = $requests;
					assert_rule( 'saved' === ServerRules::change( $next, $before, $id, false ) && $requests === $count, 'offline disable' );
					ServerRules::commit();
				}
				assert_rule( file_get_contents( $path ) === $snapshot, 'restore exact draft and foreign bytes' );
				assert_rule( ServerRules::deactivate( $before ) && $foreign === file_get_contents( $path ), 'deactivation' );
				assert_rule( ! glob( ABSPATH . 'wpi-probe-*' ) && ! glob( ABSPATH . 'wp-config.wpi-*' ) && ! glob( $uploads . '/*' ), 'cleanup' );
			}
			// SRV-10. Visit all eight combinations, changing one protection at a time.
			$before   = $old;
			$scenario = 'normal';
			$controls = array(
				'directory_listing' => 'Options -Indexes',
				'upload_execution'  => 'RewriteRule ^' . HC_CONTENT . '/uploads/',
				'sensitive_files'   => 'wp-config\.',
			);
			foreach ( array( 1, 3, 2, 6, 7, 5, 4, 0 ) as $mask ) {
				$next = $old;
				foreach ( array_keys( $controls ) as $bit => $key ) {
					$active = (bool) ( $mask & ( 1 << $bit ) );
					if ( $active ) {
						$next['managed'][]     = $key;
						$next['rules'][ $key ] = '1';
					}
					if ( isset( $before['rules'][ $key ] ) !== $active ) {
						$changed = $key;
						$enable  = $active;
					}
				}
				$requests = 0;
				$waits    = array();
				$label    = "$banner combination $mask";
				assert_rule( 'saved' === ServerRules::change( $before, $next, $changed, $enable ), $label );
				ServerRules::commit();
				$bytes = file_get_contents( $path );
				$original_uri = 'LiteSpeed' === $banner && isset( $next['rules']['upload_execution'] );
				if ( 0 !== strpos( $banner, 'nginx' ) ) {
					assert_rule( $original_uri === ( false !== strpos( $bytes, '%{ORG_REQ_URI}' ) ), "$label original URI" );
				}
				assert_rule( false !== strpos( $bytes, $foreign ), "$label preserves host rules" );
				assert_rule( $enable ? $requests > 0 && $requests <= 10 : 0 === $requests, "$label verification requests" );
				foreach ( $controls as $key => $needle ) {
					assert_rule( isset( $next['rules'][ $key ] ) === ( false !== strpos( $bytes, $needle ) ), "$label $key" );
				}
				$before = $next;
			}
			assert_rule( $foreign === $bytes, 'exact restoration after combined changes' );
			assert_rule( ! glob( ABSPATH . 'wpi-probe-*' ) && ! glob( ABSPATH . 'wp-config.wpi-*' ) && ! glob( $uploads . '/*' ), 'combined cleanup' );
			echo "PASS simulated $banner checks, original assets, rollback and deactivation\n";
		}
	} finally {
		ServerRules::recover();
		unlink( $path );
		rmdir( $uploads );
		rmdir( WP_CONTENT_DIR );
		rmdir( ABSPATH );
	}
}
