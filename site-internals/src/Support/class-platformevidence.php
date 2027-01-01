<?php
/**
 * Local execution environment. Never infer provider, ownership or isolation.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Support;

use UIBMS\WPInternals\Diagnostics\NativeProbe;

defined( 'ABSPATH' ) || exit;

require_once dirname( __DIR__ ) . '/Diagnostics/class-nativeprobe.php';

require_once __DIR__ . '/class-serverdetection.php';
require_once __DIR__ . '/class-databaserouting.php';

/** Allowlisted runtime facts only. */
final class PlatformEvidence {
	/**
	 * Distinguish the execution target from the visible HTTP server.
	 *
	 * @param string $os         Operating system identifier.
	 * @param string $sapi       PHP runtime interface.
	 * @param bool   $playground Whether Playground was detected.
	 */
	public static function target( string $os, string $sapi, bool $playground ): string {
		if ( $playground ) {
			return 'playground';
		}
		if ( preg_match( '/(?:wasm|wasi|emscripten)/i', $os . ' ' . $sapi ) ) {
			return 'wasm';
		}
		if ( 0 === stripos( $os, 'FreeBSD' ) ) {
			return 'freebsd';
		}
		if ( 0 === stripos( $os, 'WIN' ) ) {
			return 'windows';
		}
		return 'other';
	}

	/** A Playground marker alone cannot establish browser versus hosted execution. */
	public static function current(): string {
		return self::target( PHP_OS, PHP_SAPI, defined( 'WP_PLAYGROUND' ) && WP_PLAYGROUND );
	}

	/**
	 * Probe only fixed local locations. No contents, writes, directory scans or paths.
	 *
	 * @param string $path      Local filesystem path.
	 * @param bool   $directory Whether the target must be a directory.
	 */
	private static function accessible( string $path, bool $directory ): bool {
		try {
			if ( '' === $path || false !== strpos( $path, '://' ) || ! function_exists( 'is_readable' ) ) {
				return false;
			}
			return NativeProbe::attempt(
				static fn() => is_readable( $path ) && ( $directory ? is_dir( $path ) : ( ! is_link( $path ) && is_file( $path ) ) )
			);
		} catch ( \Throwable $exception ) {
			return false;
		}
	}

	/** Observe IIS indicators only. Missing access cannot establish file absence. */
	public static function iis(): array {
		$path    = ABSPATH . 'web.config';
		$visible = null;
		$rewrite = false;
		foreach ( array( 'IIS_UrlRewriteModule', 'IIS_URLREWRITEMODULE' ) as $key ) {
			$signal  = strtolower( trim( (string) RequestInput::server( $key, '' ) ) );
			$rewrite = $rewrite || in_array( $signal, array( 'on', '1' ), true );
		}
		try {
			if ( NativeProbe::available() && function_exists( 'is_link' ) && function_exists( 'is_file' ) && false === strpos( $path, '://' ) ) {
				$visible = NativeProbe::attempt( static fn() => ! is_link( $path ) && is_file( $path ) );
			}
		} catch ( \Throwable $exception ) {
			$visible = null;
		}
		return array(
			'visible'  => $visible,
			'readable' => null === $visible || ! function_exists( 'is_readable' ) ? null : $visible && self::accessible( $path, false ),
			'rewrite'  => $rewrite,
		);
	}

	/** Capability flags for the explicit scan, independent of host branding. */
	public static function probes(): array {
		$flags = array(
			'site-root' => self::accessible( ABSPATH, true ),
			'temp-root' => function_exists( 'sys_get_temp_dir' ) && self::accessible( sys_get_temp_dir(), true ),
			'cron-api'  => function_exists( 'wp_next_scheduled' ),
			'http-api'  => function_exists( 'wp_remote_request' ),
			'load-api'  => function_exists( 'sys_getloadavg' ),
		);
		if ( 'iis' === ServerDetection::current() ) {
			$iis                  = self::iis();
			$flags['iis-config']  = $iis['readable'];
			$flags['iis-rewrite'] = $iis['rewrite'];
		}
		return $flags;
	}

	/**
	 * Current facts for authorized administrators, never saved as raw host data.
	 *
	 * @param string $database Database identity label.
	 */
	public static function facts( string $database = '' ): array {
		global $wpdb, $wp_version;
		$target = self::current();
		$labels = array(
			'playground' => __( 'Playground marker · browser or server unverified', 'site-internals' ),
			'wasm'       => __( 'WebAssembly runtime hint · hosting location unverified', 'site-internals' ),
			'freebsd'    => __( 'FreeBSD · jail and account boundaries unknown', 'site-internals' ),
			'windows'    => __( 'Windows · application pool boundaries unknown', 'site-internals' ),
		);
		$route  = DatabaseRouting::sqlite( $wpdb ) ? __( 'SQLite indicator · limited read-only mode', 'site-internals' ) :
			( DatabaseRouting::standard( $wpdb ) ? __( 'Standard WordPress route · engine unverified', 'site-internals' ) : __( 'Custom or unknown route', 'site-internals' ) );
		if ( DatabaseRouting::alternate( $wpdb ) ) {
			$route = DatabaseRouting::sqlite( $wpdb ) ? __( 'Conflicting database indicators', 'site-internals' ) : DatabaseRouting::alternate( $wpdb ) . ' · ' . __( 'Limited read-only mode', 'site-internals' );
		} elseif ( '' !== $database ) {
			$route = $database;
		}
		$facts = array(
			__( 'Site Internals / WordPress', 'site-internals' ) => UIBMS_WPI_VERSION . ' / ' . ( $wp_version ?? '—' ),
			__( 'PHP / interface', 'site-internals' )      => PHP_VERSION . ' / ' . PHP_SAPI . ' / ' . ( PHP_INT_SIZE * 8 ) . '-bit',
			__( 'Runtime', 'site-internals' )              => $labels[ $target ] ?? PHP_OS_FAMILY,
			__( 'Web server visible to PHP', 'site-internals' ) => ServerDetection::label(),
			__( 'Database integration', 'site-internals' ) => $route,
			__( 'WordPress topology', 'site-internals' )   => is_multisite() ? __( 'Multisite', 'site-internals' ) : __( 'Single site', 'site-internals' ),
			__( 'Request-driven WP-Cron', 'site-internals' ) => defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ? __( 'Disabled · external scheduler unknown', 'site-internals' ) : __( 'Execution unverified', 'site-internals' ),
		);
		if ( 'windows' === $target && function_exists( 'extension_loaded' ) ) {
			$extensions = array_filter( array( 'com_dotnet', 'win32service', 'wincache' ), 'extension_loaded' );
			$facts[ __( 'Selected Windows extensions', 'site-internals' ) ] = $extensions ? implode( ', ', $extensions ) : __( 'None reported', 'site-internals' );
		}
		if ( 'iis' === ServerDetection::current() ) {
			$facts[ __( 'Windows and IIS with PHP FastCGI', 'site-internals' ) ] = 'windows' === $target && 'cgi-fcgi' === PHP_SAPI ? __( 'Runtime combination observed', 'site-internals' ) : __( 'Combination unverified', 'site-internals' );
			$facts[ __( 'Site path syntax', 'site-internals' ) ]                 = preg_match( '~^[A-Za-z]:/~', str_replace( '\\', '/', ABSPATH ) ) ? __( 'Drive-letter path', 'site-internals' ) : __( 'Other path format', 'site-internals' );
		}
		return $facts;
	}
}
