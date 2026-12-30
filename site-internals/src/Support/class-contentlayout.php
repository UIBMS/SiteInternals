<?php
/**
 * Site Internals shared definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Local, root-relative WordPress assets. Only a single literal directory
 * name may enter a directive. Never derive paths from the current request.
 */
final class ContentLayout {

	/**
	 * Return a safe relative name, or an empty string for unsupported layouts.
	 * The common case uses constants only, without frontend filesystem I/O.
	 *
	 * @return string
	 */
	public static function name(): string {
		if ( ! defined( 'WP_CONTENT_DIR' ) ) {
			return 'wp-content';
		}
		if ( ! is_string( WP_CONTENT_DIR ) ) {
			return '';
		}
		$base = rtrim( str_replace( '\\', '/', ABSPATH ), '/' );
		$path = rtrim( str_replace( '\\', '/', WP_CONTENT_DIR ), '/' );
		$name = basename( $path );
		if ( $path !== $base . '/' . $name || ! preg_match( '/\A[A-Za-z0-9_-]{1,128}\z/D', $name )
			|| in_array( strtolower( $name ), array( 'wp-admin', 'wp-includes' ), true ) ) {
			return '';
		}
		return $name;
	}

	/**
	 * Verify canonical filesystem ownership before a write or probe.
	 *
	 * @return string|null
	 */
	public static function directory(): ?string {
		$name = self::name();
		$root = realpath( ABSPATH );
		if ( ! $root || '' === $name ) {
			return null;
		}
		$expected = $root . DIRECTORY_SEPARATOR . $name;
		if ( ! is_dir( $expected ) || realpath( $expected ) !== $expected || is_link( $expected )
			|| ( defined( 'WP_CONTENT_DIR' ) && realpath( WP_CONTENT_DIR ) !== $expected ) ) {
			return null;
		}
		return $expected;
	}

	/**
	 * Verify the same local origin and canonical child directories.
	 *
	 * @param string $home Configured root site URL without a trailing slash.
	 * @return bool
	 */
	public static function matches( string $home ): bool {
		$dir = self::directory();
		$url = $home . '/' . self::name();
		if ( ! $dir || '' === $home || ! defined( 'WP_CONTENT_URL' ) || ! defined( 'WP_PLUGIN_URL' )
			|| ! is_string( WP_CONTENT_URL ) || ! is_string( WP_PLUGIN_URL )
			|| rtrim( WP_CONTENT_URL, '/' ) !== $url || rtrim( WP_PLUGIN_URL, '/' ) !== $url . '/plugins' ) {
			return false;
		}
		return ! defined( 'WP_PLUGIN_DIR' ) || ( is_string( WP_PLUGIN_DIR ) && is_dir( WP_PLUGIN_DIR ) && realpath( WP_PLUGIN_DIR ) === $dir . DIRECTORY_SEPARATOR . 'plugins' );
	}
}
