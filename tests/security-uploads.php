<?php
/**
 * Local-only upload rule regression. Native temporary files, simulated HTTP.
 * Run with php tests/security-uploads.php. No network or WordPress required.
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
	function check_upload( $ok, $label ) {
		if ( ! $ok ) {
			throw new RuntimeException( $label );
		}
	}
	define( 'ABSPATH', sys_get_temp_dir() . '/si-upload-' . bin2hex( random_bytes( 8 ) ) . '/' );
	define( 'WP_CONTENT_DIR', ABSPATH . 'wp-content' );
	define( 'WP_CONTENT_URL', 'https://fixture.invalid/wp-content' );
	define( 'WP_PLUGIN_URL', WP_CONTENT_URL . '/plugins' );
	$uploads = WP_CONTENT_DIR . '/uploads';
	check_upload( mkdir( $uploads, 0700, true ), 'disposable root' );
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
	function wp_remote_retrieve_header( $r, $key ) { return 'text/css'; }
	function __( $text, $domain ) { return $text; }
	function wp_safe_remote_get( $url, $args ) {
		global $scenario, $paths, $requests, $root_file, $waits;
		++$requests;
		check_upload( 0 === strpos( $url, home_url( '/' ) ) && $args['sslverify'] && ! $args['cookies'] && 0 === $args['redirection'] && $args['timeout'] <= 4 && $args['limit_response_size'] <= 65536, 'bounded anonymous request' );
		$file = rtrim( ABSPATH, '/' ) . parse_url( $url, PHP_URL_PATH );
		check_upload( is_file( $file ), 'existing control or probe' );
		$body = file_get_contents( $file );
		check_upload( false === strpos( $body, '<?' ), 'inert fixture' );
		if ( '.php' !== substr( $file, -4 ) ) {
			if ( 'broken_control' === $scenario && false !== strpos( $file, '/uploads/' ) && false !== strpos( $url, 'after-' ) ) {
				return array( 200, 'different' );
			}
			return array( 200, $body );
		}
		check_upload( false !== strpos( file_get_contents( $root_file ), 'RewriteRule ^wp-content/uploads/' ), 'rule present before request' );
		$paths[] = $file;
		switch ( $scenario ) {
			case 'delayed':
				if ( array_sum( $waits ) < 2000000 || count( $paths ) !== count( array_unique( $paths ) ) ) {
					return array( 200, $body );
				}
				break;
			case 'served': return array( 200, $body );
			case 'redirect': return array( 302, '' );
			case 'error': return array( 503, '' );
			case 'network': return false;
			case 'exception': throw new RuntimeException( 'fixture private detail' );
			case 'missing': unlink( $file ); return array( 404, '' );
			case 'leak': return array( 403, $body );
			case 'masked': return array( 200, 'other page' );
			case 'hidden': return array( 404, '' );
		}
		return array( 403, '' );
	}

	require_once dirname( __DIR__ ) . '/site-internals/src/Security/class-serverrules.php';
	$root_file = ABSPATH . '.htaccess';
	$foreign   = "# BEGIN WordPress\r\n# untouched\r\n# END WordPress\r\n";
	file_put_contents( $root_file, $foreign );
	$old            = Policy::blank();
	$old['managed'] = array( 'directory_listing', 'sensitive_files' );
	$old['rules']   = array_fill_keys( $old['managed'], '1' );
	$next           = $old;
	$next['managed'][] = 'upload_execution';
	$next['rules']['upload_execution'] = '1';
	$paths = $waits = array();
	$requests = 0;
	try {
		check_upload( 'saved' === ServerRules::change( Policy::blank(), $old, '', false ), 'seed two sibling rules' );
		ServerRules::commit();
		$snapshot = file_get_contents( $root_file );
		foreach ( array(
			'delayed'        => 'saved',
			'immediate'      => 'saved',
			'hidden'         => 'saved',
			'served'         => 'upload_served',
			'leak'           => 'upload_served',
			'masked'         => 'upload_http_200',
			'redirect'       => 'upload_http_302',
			'error'          => 'upload_http_503',
			'network'        => 'upload_network',
			'exception'      => 'upload_check_error',
			'missing'        => 'upload_probe',
			'broken_control' => 'control_unverified',
		) as $scenario => $expected ) {
			$paths = $waits = array();
			$requests = 0;
			$result = ServerRules::change( $old, $next, 'upload_execution', true );
			check_upload( $expected === $result, "$scenario expected $expected, saw $result" );
			check_upload( count( $paths ) <= 4 && array_sum( $waits ) <= 5000000 && $requests <= 14, 'bounded requests' );
			if ( 'saved' === $result ) {
				check_upload( ServerRules::matches( $next ), 'active rules match' );
				if ( 'delayed' === $scenario ) {
					check_upload( ServerRules::rollback(), 'option failure rolls back' );
				} else {
					ServerRules::commit();
					$before = $requests;
					check_upload( 'saved' === ServerRules::change( $next, $old, 'upload_execution', false ) && $before === $requests, 'offline disable' );
					ServerRules::commit();
				}
			}
			check_upload( $snapshot === file_get_contents( $root_file ), 'preserve both other rules and all outside bytes' );
			check_upload( ! glob( ABSPATH . 'wpi-probe-*' ) && ! glob( $uploads . '/*' ) && ! glob( ABSPATH . '.htaccess.wpi-*' ), 'temporary files cleaned' );
			echo "PASS $scenario\n";
		}
	} finally {
		ServerRules::recover();
		unlink( $root_file );
		rmdir( $uploads );
		rmdir( WP_CONTENT_DIR );
		rmdir( ABSPATH );
	}
}
