<?php
/**
 * Php stats writer definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Monitoring;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** A selected request gets an isolated, nonpersistent native wpdb writer.
 * Never reconnect, terminate the parent request, or change its transaction.
 * Numeric-only SQL; the normal WordPress connection remains untouched.
 */
final class PhpStatsWriter extends \wpdb {

	/**
	 * Db connect.
	 *
	 * @param mixed $allow_bail Allow bail.
	 * @return mixed
	 */
	public function db_connect( $allow_bail = true ) {
		$this->hide_errors();
		$this->suppress_errors( true );
		$this->ready    = false;
		$this->is_mysql = true;
		$handle         = null;
		try {
			$parsed = $this->parse_db_host( $this->dbhost );
			if ( ! is_array( $parsed ) || strpos( $this->dbhost, 'p:' ) === 0 ) {
				return false;
			}
			list($host, $port, $socket, $ipv6) = $parsed;
			if ( $ipv6 && extension_loaded( 'mysqlnd' ) ) {
				$host = '[' . $host . ']';
			}
			$handle = mysqli_init(); // phpcs:ignore WordPress.DB.RestrictedFunctions.mysql_mysqli_init -- Isolated writer lifecycle; never touch the application transaction.
			if ( ! $handle ) {
				return false;
			}
			// Requested timeouts, not a hard end-to-end DNS/SQL guarantee.
            // phpcs:ignore WordPress.DB.RestrictedFunctions.mysql_mysqli_options -- Isolated writer lifecycle; never touch the application transaction.
			$connect_timeout_ok = mysqli_options( $handle, MYSQLI_OPT_CONNECT_TIMEOUT, 1 );
            // phpcs:ignore WordPress.DB.RestrictedFunctions.mysql_mysqli_options -- Isolated writer lifecycle; never touch the application transaction.
			$read_timeout_ok = mysqli_options( $handle, MYSQLI_OPT_READ_TIMEOUT, 1 );
			if ( ! $connect_timeout_ok || ! $read_timeout_ok ) {
				return false;
			}
			$flags = defined( 'MYSQL_CLIENT_FLAGS' ) ? MYSQL_CLIENT_FLAGS : 0;
            // phpcs:ignore WordPress.DB.RestrictedFunctions.mysql_mysqli_real_connect, WordPress.PHP.NoSilencedErrors.Discouraged -- Isolated writer lifecycle; never touch the application transaction. Independent optional writer connection; failure is checked and connection warnings must not disclose endpoint or credential details.
			if ( ! @mysqli_real_connect( $handle, $host, $this->dbuser, $this->dbpassword, $this->dbname, $port, $socket, $flags ) ) {
				return false;
			}
			// Fresh sessions can have a server-configured autocommit default.
			// Set it on this private connection only; never on global wpdb.
            // phpcs:ignore WordPress.DB.RestrictedFunctions.mysql_mysqli_autocommit, WordPress.PHP.NoSilencedErrors.Discouraged -- Isolated writer lifecycle; never touch the application transaction. Independent optional writer transaction mode; failure prevents writes and must not emit database connection details.
			if ( ! @mysqli_autocommit( $handle, true ) ) {
				return false;
			}
			$this->dbh           = $handle;
			$this->ready         = true;
			$this->has_connected = true;
			$handle              = null;
			return true;
		} catch ( \Throwable $e ) {
			return false;
		} finally {
			if ( null !== $handle ) {
				try {
                    // phpcs:ignore WordPress.DB.RestrictedFunctions.mysql_mysqli_close, WordPress.PHP.NoSilencedErrors.Discouraged -- Isolated writer lifecycle; never touch the application transaction. Release the isolated writer connection after completion; cleanup warnings must not disclose connection details.
					@mysqli_close( $handle );
				} catch ( \Throwable $e ) {
					/* Non-fatal fallback; keep caller resilient. */ unset( $e );
				}
			}
		}
	}
	/**
	 * Check connection.
	 *
	 * @param mixed $allow_bail Allow bail.
	 * @return mixed
	 */
	public function check_connection( $allow_bail = true ) {
		return false;}
	/**
	 * Bail.
	 *
	 * @param mixed $message Message.
	 * @param mixed $error_code Error code.
	 * @return mixed
	 */
	public function bail( $message, $error_code = '500' ) {
		return false;}
}
