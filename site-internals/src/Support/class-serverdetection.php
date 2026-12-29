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
		$found = self::products( $software );
		if ( 'apache2handler' === $sapi ) {
			$found['apache'] = true;
		}
		if ( count( $found ) > 1 ) {
			return 'mixed';
		}
		return array_key_first( $found ) ?? 'unknown';
	}

	/** Identify a single family eligible for verified WordPress guards. */
	public static function routed(): string {
		$family = self::current();
		return in_array( $family, array( 'nginx', 'angie', 'openlitespeed', 'lighttpd', 'iis' ), true ) ? $family : '';
	}

	/**
	 * Preserve explicit backend names on proxied installations. Do not select
	 * a writer from a forwarding header, PHP interface or cache product.
	 * A candidate still requires a supported layout and per-control checks.
	 *
	 * @param string $software Local server banner.
	 * @return bool
	 */
	public static function htaccess_candidate( string $software ): bool {
		$found = self::products( $software );
		return ! isset( $found['openlitespeed'] ) && ( isset( $found['apache'] ) || isset( $found['litespeed'] ) );
	}

	/**
	 * Parse only the known web server product names.
	 *
	 * @param string $software Local server banner.
	 * @return array
	 */
	private static function products( string $software ): array {
		$found = array();
		if ( strlen( $software ) <= 512 && ! preg_match( '/[\x00-\x1f\x7f]/', $software ) ) {
			// The Open edition can also expose its version before the edition.
			$software = preg_replace( '~\blitespeed/[0-9.]+ +open\b~i', 'OpenLiteSpeed', $software );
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
		return $found;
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
