<?php
/**
 * Atomic, expiring reservations for the native interactive login limiter.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Security;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** One private counter row per address bucket, in the existing WordPress database. */
final class LoginCounter {

	const SHORT_LIMIT  = 5;
	const SHORT_WINDOW = 60;
	const LONG_LIMIT   = 10;
	const LONG_WINDOW  = 900;

	private const SCHEMA_OPTION  = 'uibms_wpi_login_counter_schema';
	private const UPGRADE_PAUSE  = 'uibms_wpi_login_counter_upgrade_pause';
	private const SCHEMA_VERSION = '1';
	private const RETRY_LIMIT    = 3;
	private const PRUNE_LIMIT    = 32;

	/**
	 * Whether this database layout is eligible.
	 *
	 * @return bool Eligibility.
	 */
	private static function supported(): bool {
		global $wpdb;
		return ! is_multisite() && ! file_exists( WP_CONTENT_DIR . '/db.php' )
			&& 1 === preg_match( '/\A[a-zA-Z0-9_]{1,41}\z/D', $wpdb->prefix );
	}

	/**
	 * Site-scoped table name. Call only after checking the database layout.
	 *
	 * @return string Table name.
	 */
	private static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'uibms_wpi_login_counter';
	}

	/**
	 * Check the persisted schema marker.
	 *
	 * @return bool Whether provisioning was confirmed.
	 */
	public static function ready(): bool {
		return self::supported() && self::SCHEMA_VERSION === get_option( self::SCHEMA_OPTION, '' );
	}

	/**
	 * Check storage for administrator-facing enforcement status.
	 *
	 * @return bool Whether a provisioned counter can be read.
	 */
	public static function available(): bool {
		global $wpdb;
		if ( ! self::ready() ) {
			return false;
		}
		static $verified = array();
		$table           = self::table();
		if ( array_key_exists( $table, $verified ) ) {
			return $verified[ $table ];
		}
		$previous = $wpdb->suppress_errors( true );
		try {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Verify that the owned table and its runtime columns are still readable.
			$wpdb->get_row( $wpdb->prepare( 'SELECT peer_key, short_count, long_count, short_until, long_until, revision FROM %i LIMIT 1', $table ), ARRAY_A );
			$verified[ $table ] = '' === $wpdb->last_error;
		} catch ( \Throwable $error ) {
			$verified[ $table ] = false;
		} finally {
			$wpdb->suppress_errors( $previous );
		}
		return $verified[ $table ];
	}

	/**
	 * Prepare storage on explicit enablement, or migrate an already enabled site
	 * during an authorized admin request. Login requests never run schema changes.
	 *
	 * @return bool Whether the storage is ready.
	 */
	public static function provision(): bool {
		global $wpdb;
		if ( ! Policy::allowed() || ! self::supported() ) {
			return false;
		}
		if ( self::available() ) {
			return true;
		}

		$table    = self::table();
		$previous = $wpdb->suppress_errors( true );
		try {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Provision a fixed plugin-owned table only in authorized administration.
			$result = $wpdb->query(
				$wpdb->prepare(
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange -- Fixed schema for the explicit login-control opt-in or authorized upgrade.
					'CREATE TABLE IF NOT EXISTS %i (
				peer_key char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
				short_count smallint unsigned NOT NULL,
				long_count smallint unsigned NOT NULL,
				short_until bigint unsigned NOT NULL,
				long_until bigint unsigned NOT NULL,
				revision bigint unsigned NOT NULL,
				PRIMARY KEY (peer_key),
				KEY expires (long_until)
			) ENGINE=InnoDB',
					$table
				)
			);
			if ( false === $result ) {
				return false;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Verify the runtime column contract before recording readiness.
			$wpdb->get_row( $wpdb->prepare( 'SELECT peer_key, short_count, long_count, short_until, long_until, revision FROM %i LIMIT 1', $table ), ARRAY_A );
			if ( '' !== $wpdb->last_error ) {
				return false;
			}
			update_option( self::SCHEMA_OPTION, self::SCHEMA_VERSION, false );
			return self::ready();
		} catch ( \Throwable $error ) {
			return false;
		} finally {
			$wpdb->suppress_errors( $previous );
		}
	}

	/**
	 * Migrate previously opted-in controls once in site administration.
	 */
	public static function upgrade(): void {
		if ( wp_doing_ajax() || ! Policy::allowed() || ! self::supported() || self::ready() || get_transient( self::UPGRADE_PAUSE ) ) {
			return;
		}
		if ( ! self::provision() ) {
			set_transient( self::UPGRADE_PAUSE, '1', HOUR_IN_SECONDS );
		}
	}

	/**
	 * Distinguish database contention from unavailable storage.
	 *
	 * @param string $message Database's private error text.
	 * @param int    $code    Native database error number, when provided.
	 * @return array Safe result code only.
	 */
	private static function database_failure( string $message, int $code = 0 ): array {
		$busy = in_array( $code, array( 1205, 1213, 3572 ), true )
			|| false !== stripos( $message, 'lock wait timeout' )
			|| false !== stripos( $message, 'deadlock found' );
		return array( 'status' => $busy ? 'busy' : 'unavailable' );
	}

	/**
	 * Reserve an attempt before password verification.
	 *
	 * @param string $key   Validated pseudonymous address key.
	 * @param array  $rules Enabled login controls.
	 * @param int    $now   Unix time.
	 * @return array Outcome and, for an accepted attempt, the reserved windows.
	 */
	public static function reserve( string $key, array $rules, int $now ): array {
		global $wpdb;
		if ( ! self::ready() || ! preg_match( '/\A[a-f0-9]{64}\z/D', $key ) ) {
			return array( 'status' => 'unavailable' );
		}

		$table    = self::table();
		$previous = $wpdb->suppress_errors( true );
		try {
			for ( $attempt = 0; $attempt < self::RETRY_LIMIT; ++$attempt ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- An authentication decision needs a fresh read of one indexed counter.
				$row = $wpdb->get_row( $wpdb->prepare( 'SELECT short_count, long_count, short_until, long_until, revision FROM %i WHERE peer_key = %s', $table, $key ), ARRAY_A );
				if ( '' !== $wpdb->last_error ) {
					return self::database_failure( (string) $wpdb->last_error );
				}
				if ( null === $row ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Initialize a plugin-owned counter without overwriting a concurrent reservation.
					$inserted = $wpdb->query(
						$wpdb->prepare(
							'INSERT INTO %i (peer_key, short_count, long_count, short_until, long_until, revision) VALUES (%s, 0, 0, 0, %d, 0) ON DUPLICATE KEY UPDATE peer_key = peer_key',
							$table,
							$key,
							$now + self::LONG_WINDOW
						)
					);
					if ( false === $inserted ) {
						return self::database_failure( (string) $wpdb->last_error );
					}
					// A zero revision is only reserved if the row is still untouched.
					$row = array(
						'short_count' => 0,
						'long_count'  => 0,
						'short_until' => 0,
						'long_until'  => $now + self::LONG_WINDOW,
						'revision'    => 0,
					);
				}

				$short_current = (int) $row['short_until'] > $now;
				$long_current  = (int) $row['long_until'] > $now;
				$short_count   = $short_current ? (int) $row['short_count'] : 0;
				$long_count    = $long_current ? (int) $row['long_count'] : 0;
				if ( ( isset( $rules['rate'] ) && self::SHORT_LIMIT <= $short_count )
					|| ( isset( $rules['lockout'] ) && self::LONG_LIMIT <= $long_count ) ) {
					return array( 'status' => 'limited' );
				}

				$short_until = $short_current ? (int) $row['short_until'] : $now + self::SHORT_WINDOW;
				$long_until  = $long_current ? (int) $row['long_until'] : $now + self::LONG_WINDOW;
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Compare and update atomically so concurrent requests cannot consume the same slot.
				$changed = $wpdb->query(
					$wpdb->prepare(
						'UPDATE %i SET short_count = %d, long_count = %d, short_until = %d, long_until = %d, revision = revision + 1 WHERE peer_key = %s AND revision = %s AND long_until = %d',
						$table,
						min( 65535, $short_count + 1 ),
						min( 65535, $long_count + 1 ),
						$short_until,
						$long_until,
						$key,
						(string) $row['revision'],
						(int) $row['long_until']
					)
				);
				if ( false === $changed ) {
					return self::database_failure( (string) $wpdb->last_error );
				}
				if ( 1 === $changed ) {
					self::prune( $table, $now );
					return array(
						'status'      => 'reserved',
						'short_until' => $short_until,
						'long_until'  => $long_until,
					);
				}
			}
			return array( 'status' => 'busy' );
		} catch ( \mysqli_sql_exception $error ) {
			return self::database_failure( $error->getMessage(), (int) $error->getCode() );
		} catch ( \Throwable $error ) {
			return array( 'status' => 'unavailable' );
		} finally {
			$wpdb->suppress_errors( $previous );
		}
	}

	/**
	 * Release this attempt after a successful login, only in its original windows.
	 *
	 * @param string $key         Pseudonymous address key.
	 * @param int    $short_until Reserved short window.
	 * @param int    $long_until  Reserved long window.
	 */
	public static function release( string $key, int $short_until, int $long_until ): void {
		global $wpdb;
		$previous = $wpdb->suppress_errors( true );
		try {
			$table = self::table();
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read only this reserved client row before the conditional release.
			$row = $wpdb->get_row( $wpdb->prepare( 'SELECT revision FROM %i WHERE peer_key = %s', $table, $key ), ARRAY_A );
			if ( null === $row || '' !== $wpdb->last_error ) {
				return;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Release one reservation in its original windows; a reconnect replay cannot release it twice.
			$wpdb->query(
				$wpdb->prepare(
					'UPDATE %i SET short_count = CASE WHEN short_until = %d AND short_count > 0 THEN short_count - 1 ELSE short_count END,
				 long_count = CASE WHEN long_until = %d AND long_count > 0 THEN long_count - 1 ELSE long_count END, revision = revision + 1
				 WHERE peer_key = %s AND revision = %s AND (short_until = %d OR long_until = %d)',
					$table,
					$short_until,
					$long_until,
					$key,
					(string) $row['revision'],
					$short_until,
					$long_until
				)
			);
		} catch ( \Throwable $error ) {
			// An uncertain release remains counted until its window expires.
			unset( $error );
		} finally {
			$wpdb->suppress_errors( $previous );
		}
	}

	/**
	 * Remove a bounded number of expired records using the expiry index.
	 *
	 * @param string $table Validated site-owned table.
	 * @param int    $now   Unix time.
	 */
	private static function prune( string $table, int $now ): void {
		global $wpdb;
		try {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bounded expiry cleanup for private, short-lived counter rows.
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE long_until <= %d ORDER BY long_until LIMIT %d', $table, $now - self::SHORT_WINDOW, self::PRUNE_LIMIT ) );
		} catch ( \Throwable $error ) {
			// Cleanup is independent from the confirmed reservation.
			unset( $error );
		}
	}
}
