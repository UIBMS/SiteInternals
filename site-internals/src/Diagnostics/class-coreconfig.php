<?php
/**
 * Shared configuration, constants, and WordPress helpers for Core diagnostics.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Centralized defaults and WordPress-compliant helpers for Core diagnostics.
 */
final class CoreConfig {

	/**
	 * Default WordPress core cron hooks observed read-only.
	 *
	 * @var string[]
	 */
	const CORE_CRON_HOOKS = array(
		'wp_version_check',
		'wp_update_plugins',
		'wp_update_themes',
		'wp_scheduled_delete',
		'wp_scheduled_auto_draft_delete',
		'wp_site_health_scheduled_check',
		'delete_expired_transients',
		'wp_privacy_delete_old_export_files',
		'wp_delete_temp_updater_backups',
		'wp_maybe_auto_update',
		'wp_update_user_counts',
		'recovery_mode_clean_expired_keys',
		'wp_https_detection',
		'wp_update_comment_type_batch',
	);

	/**
	 * Root entries excluded from core checksum / unexpected-file comparison.
	 *
	 * @var string[]
	 */
	const ROOT_EXCLUDED = array( 'wp-config.php', '.htaccess', '.maintenance', 'wp-content' );

	/**
	 * Known WordPress core API endpoints.
	 *
	 * @var array<string,string>
	 */
	const ENDPOINTS = array(
		'checksums'            => 'https://api.wordpress.org/core/checksums/1.0/',
		'version_check'        => 'https://api.wordpress.org/core/version-check/1.7/',
		'wpvulnerability_core' => 'https://www.wpvulnerability.net/core/',
		'wpvulnerability_base' => 'https://www.wpvulnerability.net/',
		'nvd_cves'             => 'https://services.nvd.nist.gov/rest/json/cves/2.0',
	);

	/**
	 * Return the active plugin main file path without hardcoding its basename.
	 *
	 * @return string
	 */
	public static function plugin_file(): string {
		if ( defined( 'UIBMS_WPI_FILE' ) && is_string( UIBMS_WPI_FILE ) && '' !== UIBMS_WPI_FILE ) {
			return UIBMS_WPI_FILE;
		}
		return dirname( __DIR__, 2 ) . '/site-internals.php';
	}

	/**
	 * Return the active plugin version dynamically.
	 *
	 * @return string
	 */
	public static function plugin_version(): string {
		if ( defined( 'UIBMS_WPI_VERSION' ) && is_string( UIBMS_WPI_VERSION ) && '' !== UIBMS_WPI_VERSION ) {
			return UIBMS_WPI_VERSION;
		}
		if ( class_exists( '\\UIBMS\\WPInternals\\Admin\\Menu' ) && defined( '\\UIBMS\\WPInternals\\Admin\\Menu::VERSION' ) ) {
			return (string) \UIBMS\WPInternals\Admin\Menu::VERSION;
		}
		return '0.0.134';
	}

	/**
	 * Build a WordPress-compliant User-Agent header reflecting the live plugin version.
	 *
	 * @return string
	 */
	public static function user_agent(): string {
		$version = self::plugin_version();
		$site    = function_exists( 'home_url' ) ? (string) home_url( '/' ) : '';
		return '' !== $site
			? 'Site Internals/' . $version . '; ' . $site
			: 'Site Internals/' . $version;
	}

	/**
	 * Return a safe bounded HTTP timeout (seconds) for external diagnostic requests.
	 *
	 * @param int $default_timeout Default timeout in seconds.
	 * @return int
	 */
	public static function http_timeout( int $default_timeout = 10 ): int {
		$timeout = function_exists( 'apply_filters' )
			? (int) apply_filters( 'uibms_wpi_http_timeout', $default_timeout )
			: $default_timeout;
		return max( 3, min( 30, $timeout ) );
	}

	/**
	 * Return an HTTPS endpoint URL by symbolic key.
	 *
	 * @param string $key Endpoint key.
	 * @return string
	 */
	public static function endpoint( string $key ): string {
		$default = self::ENDPOINTS[ $key ] ?? '';
		if ( '' === $default || ! function_exists( 'apply_filters' ) ) {
			return $default;
		}
		$filtered = apply_filters( 'uibms_wpi_core_endpoint', $default, $key );
		if ( is_string( $filtered ) && 0 === strpos( $filtered, 'https://' ) ) {
			return $filtered;
		}
		return $default;
	}

	/**
	 * Return the canonical WordPress core version without plugin/theme display filters.
	 *
	 * @return string
	 */
	public static function wp_version(): string {
		$version = function_exists( 'wp_get_wp_version' ) ? wp_get_wp_version() : get_bloginfo( 'version' );
		return is_string( $version ) ? $version : '';
	}

	/**
	 * Return the effective WP_DEBUG_DISPLAY value (WordPress defaults to true when undefined).
	 *
	 * @return bool
	 */
	public static function debug_display(): bool {
		return ! defined( 'WP_DEBUG_DISPLAY' ) || (bool) WP_DEBUG_DISPLAY;
	}

	/**
	 * Return the relative WordPress includes directory name.
	 *
	 * @return string
	 */
	public static function includes_dir(): string {
		return defined( 'WPINC' ) && is_string( WPINC ) && '' !== WPINC ? WPINC : 'wp-includes';
	}

	/**
	 * Return the fixed WordPress core subdirectories.
	 *
	 * @return string[]
	 */
	public static function core_dirs(): array {
		return array( 'wp-admin', self::includes_dir() );
	}

	/**
	 * Locate the active wp-config.php following WordPress wp-load.php parent rules.
	 *
	 * @return string|null
	 */
	public static function config_file(): ?string {
		$root   = rtrim( ABSPATH, '/\\' );
		$local  = $root . '/wp-config.php';
		$parent = dirname( $root );
		if ( is_file( $local ) ) {
			return $local;
		}
		if ( is_file( $parent . '/wp-config.php' ) && ! is_file( $parent . '/wp-settings.php' ) ) {
			return $parent . '/wp-config.php';
		}
		return null;
	}

	/**
	 * Return candidate wp-config.php paths matching WordPress wp-load.php rules.
	 *
	 * @return string[]
	 */
	public static function config_candidates(): array {
		$root   = rtrim( ABSPATH, '/\\' );
		$parent = dirname( $root );
		$paths  = array( $root . '/wp-config.php' );
		if ( ! is_file( $parent . '/wp-settings.php' ) ) {
			$paths[] = $parent . '/wp-config.php';
		}
		return $paths;
	}

	/**
	 * Return monotonic milliseconds with safe fallback when hrtime() is unavailable.
	 *
	 * @return float
	 */
	public static function monotonic_ms(): float {
		if ( function_exists( 'hrtime' ) ) {
			$ns = hrtime( true );
			if ( is_int( $ns ) || is_float( $ns ) ) {
				return (float) $ns / 1000000.0;
			}
		}
		return microtime( true ) * 1000.0;
	}
}
