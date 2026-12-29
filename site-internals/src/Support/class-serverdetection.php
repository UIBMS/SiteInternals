<?php
/**
 * Read-only web server identification for administrator diagnostics.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-requestinput.php';

/**
 * Report the server visible to PHP. A name cannot establish routing,
 * proxy topology, directive support or permission to manage configuration.
 */
final class ServerDetection {

	/**
	 * Use only local request metadata. Forwarded headers can be client supplied.
	 *
	 * @return string Stable family identifier, mixed or unknown.
	 */
	public static function current(): string {
		$software = RequestInput::server( 'SERVER_SOFTWARE', '' );
		return self::identify( is_string( $software ) ? $software : '', PHP_SAPI );
	}

	/**
	 * Keep products distinct and discard versions and other host details.
	 * A generic LiteSpeed banner cannot establish the installed edition.
	 *
	 * @param string $software Server product banner.
	 * @param string $sapi     PHP interface. FPM and LSAPI alone do not identify a server.
	 * @return string
	 */
	public static function identify( string $software, string $sapi ): string {
		$found = array();
		if ( 'apache2handler' === $sapi ) {
			$found['apache'] = true;
		}
		if ( strlen( $software ) <= 512 && ! preg_match( '/[\x00-\x1f\x7f]/', $software ) ) {
			// Match whole product names, including the spaced Open LiteSpeed form.
			$pattern = '~(?:^|[ (;,])(open[ -]?litespeed|litespeed(?! cache\b)|apache(?! tomcat\b)|nginx|angie|microsoft-iis|iis|lighttpd)(?=$|[/ );,])~i';
			if ( preg_match_all( $pattern, $software, $matches ) ) {
				foreach ( $matches[1] as $match ) {
					$id = strtolower( $match );
					if ( 'microsoft-iis' === $id ) {
						$id = 'iis';
					} elseif ( 0 === strpos( $id, 'open' ) ) {
						$id = 'openlitespeed';
					}
					$found[ $id ] = true;
				}
			}
		}
		if ( count( $found ) > 1 ) {
			return 'mixed';
		}
		return array_key_first( $found ) ?? 'unknown';
	}

	/**
	 * Present an allowlisted label without exposing the original banner.
	 *
	 * @return string
	 */
	public static function label(): string {
		$labels = array(
			'apache'        => 'Apache',
			'litespeed'     => 'LiteSpeed',
			'openlitespeed' => 'OpenLiteSpeed',
			'nginx'         => 'Nginx',
			'angie'         => 'Angie',
			'iis'           => 'Microsoft IIS',
			'lighttpd'      => 'Lighttpd',
			'mixed'         => __( 'Multiple servers reported', 'site-internals' ),
		);
		return $labels[ self::current() ] ?? __( 'Unknown', 'site-internals' );
	}
}
