<?php
/**
 * Database routing prerequisites shared by discovery and live operations.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Support;

defined( 'ABSPATH' ) || exit;

/** A route check never replaces the operation's permission checks. */
final class DatabaseRouting {
	/** Native counters require a single standard connection. */
	public static function standard( $db ): bool {
		return is_object( $db ) && 'wpdb' === get_class( $db )
			&& ( ! defined( 'WP_CONTENT_DIR' ) || ! is_file( WP_CONTENT_DIR . '/db.php' ) );
	}

	/** Database maintenance also requires a single site and 64-bit integers. */
	public static function maintenance( $db ): bool {
		return self::standard( $db ) && PHP_INT_SIZE >= 8 && ! is_multisite();
	}
}
