<?php
/**
 * Php stats writer definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Monitoring;

use UIBMS\WPInternals\Diagnostics\NativeProbe;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once dirname( __DIR__ ) . '/Diagnostics/class-nativeprobe.php';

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
			if ( ! is_array( $parsed ) || ! is_string( $parsed[0] ?? null ) ||
				0 === stripos( $this->dbhost, 'p:' ) || 0 === stripos( $parsed[0], 'p:' ) ) {
				return false;
			}
			list($host, $port, $socket, $ipv6) = $parsed;
			if ( $ipv6 && extension_loaded( 'mysqlnd' ) ) {
				$host = '[' . $host . ']';
			}
			// phpcs:ignore WordPress.DB.RestrictedFunctions.mysql_mysqli_init -- Set timeouts before connecting and isolate autocommit from the active WordPress transaction.
			$handle = NativeProbe::attempt( static fn() => \mysqli_init() );
			if ( ! $handle ) {
				return false;
			}
			// Configure this nonpersistent connection before any handshake.
			$connect_timeout_ok = $handle->options( MYSQLI_OPT_CONNECT_TIMEOUT, 1 );
			$read_timeout_ok    = $handle->options( MYSQLI_OPT_READ_TIMEOUT, 1 );
			if ( ! $connect_timeout_ok || ! $read_timeout_ok ) {
				return false;
			}
			$flags = defined( 'MYSQL_CLIENT_FLAGS' ) ? MYSQL_CLIENT_FLAGS : 0;
			if ( ! NativeProbe::attempt( fn() => $handle->real_connect( $host, $this->dbuser, $this->dbpassword, $this->dbname, $port, $socket, $flags ) ) ) {
				return false;
			}
			// Fresh sessions can have a server-configured autocommit default.
			// Set it on this private connection only; never on global wpdb.
			if ( ! NativeProbe::attempt( static fn() => $handle->autocommit( true ) ) ) {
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
			if ( $handle ) {
				try {
					NativeProbe::attempt( static fn() => $handle->close() );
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
