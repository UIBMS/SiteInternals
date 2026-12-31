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
	/** Detect explicit SQLite configuration or a recognized active adapter, never a loaded extension. */
	public static function sqlite( $db ): bool {
		foreach ( array( 'DB_ENGINE', 'DATABASE_TYPE' ) as $key ) {
			if ( defined( $key ) && is_string( constant( $key ) ) && in_array( strtolower( trim( constant( $key ) ) ), array( 'sqlite', 'sqlite3' ), true ) ) {
				return true;
			}
		}
		return is_object( $db ) && ( is_a( $db, 'WP_SQLite_DB' ) || is_a( $db, 'WP_SQLite_WPDB' ) || is_a( $db, 'SQLiteDB' ) );
	}

	/** Native counters require a single standard connection. */
	public static function standard( $db ): bool {
		return ! self::sqlite( $db ) && is_object( $db ) && 'wpdb' === get_class( $db )
			&& ( ! defined( 'WP_CONTENT_DIR' ) || ( function_exists( 'is_file' ) && ! is_file( WP_CONTENT_DIR . '/db.php' ) ) );
	}

	/** Database maintenance also requires a single site and 64-bit integers. */
	public static function maintenance( $db ): bool {
		return self::standard( $db ) && PHP_INT_SIZE >= 8 && ! is_multisite();
	}
}
