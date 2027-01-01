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
	/**
	 * Detect explicit SQLite configuration or a recognized active adapter, never a loaded extension.
	 *
	 * @param mixed $db Current database handler.
	 */
	public static function sqlite( $db ): bool {
		foreach ( array( 'DB_ENGINE', 'DATABASE_TYPE' ) as $key ) {
			if ( defined( $key ) && is_string( constant( $key ) ) && in_array( strtolower( trim( constant( $key ) ) ), array( 'sqlite', 'sqlite3' ), true ) ) {
				return true;
			}
		}
		return is_object( $db ) && ( is_a( $db, 'WP_SQLite_DB' ) || is_a( $db, 'WP_SQLite_WPDB' ) || is_a( $db, 'SQLiteDB' ) );
	}

	/**
	 * Resolve non-MySQL adapters before loading any plugin storage code.
	 *
	 * @param mixed $db Current database handler.
	 */
	public static function limited( $db ): bool {
		return self::sqlite( $db ) || self::alternate( $db ) !== '';
	}

	/**
	 * Identify a supported alternative database route.
	 *
	 * @param mixed $db Current database handler.
	 */
	public static function alternate( $db ): string {
		if ( is_object( $db ) && ( is_a( $db, 'pg4wp' ) || is_a( $db, 'wpdb_pgsql' ) || is_a( $db, 'PG4WP\WPDB' ) ) ) {
			return 'PostgreSQL';
		}
		$types = array(
			'pgsql'      => 'PostgreSQL',
			'postgres'   => 'PostgreSQL',
			'postgresql' => 'PostgreSQL',
			'sqlsrv'     => 'SQL Server',
			'mssql'      => 'SQL Server',
			'oracle'     => 'Oracle',
			'oci8'       => 'Oracle',
		);
		foreach ( array( 'DB_ENGINE', 'DATABASE_TYPE', 'PG4WP_DRIVER', 'DB_DRIVER' ) as $key ) {
			if ( defined( $key ) && is_string( constant( $key ) ) ) {
				$type = strtolower( trim( constant( $key ) ) );
				if ( isset( $types[ $type ] ) ) {
					return $types[ $type ];
				}
			}
		}
		return '';
	}

	/**
	 * Native counters require a single standard connection.
	 *
	 * @param mixed $db Current database handler.
	 */
	public static function standard( $db ): bool {
		return ! self::limited( $db ) && is_object( $db ) && 'wpdb' === get_class( $db )
			&& ( ! defined( 'WP_CONTENT_DIR' ) || ( function_exists( 'is_file' ) && ! is_file( WP_CONTENT_DIR . '/db.php' ) ) );
	}

	/**
	 * Database maintenance also requires a single site and 64-bit integers.
	 *
	 * @param mixed $db Current database handler.
	 */
	public static function maintenance( $db ): bool {
		return self::standard( $db ) && PHP_INT_SIZE >= 8 && ! is_multisite();
	}
}
