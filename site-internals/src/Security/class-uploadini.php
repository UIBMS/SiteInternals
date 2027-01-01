<?php
/**
 * An optional, uploads-only PHP guard. Never replace or merge an existing INI.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Security;

use UIBMS\WPInternals\Support\ContentLayout;

require_once dirname( __DIR__ ) . '/Support/class-contentlayout.php';

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Manage the uploads guard and its delayed verification. */
final class UploadIni {
	const HOOK = 'uibms_wpi_upload_ini_verify';
	/**
	 * Pending ownership record.
	 *
	 * @var array|null
	 */
	private static $pending;
	/**
	 * Whether the directive is being removed.
	 *
	 * @var bool
	 */
	private static $removing = false;
	/**
	 * Whether the owned directive was already absent.
	 *
	 * @var bool
	 */
	private static $missing = false;

	/**
	 * The basename is supplied by the PHP handler, never by a request.
	 *
	 * @param mixed $name Configured INI basename.
	 */
	public static function valid_name( $name ): bool {
		return in_array( $name, array( 'php.ini', '.php.ini' ), true ) || ( is_string( $name ) && 1 === preg_match( '/\A\.?[a-zA-Z0-9_-][a-zA-Z0-9_.-]{0,119}\z/', $name )
			&& ! preg_match( '/(?:^|\.)(?:htaccess|htpasswd|php\d*|phar|phtml|cgi|html?|js|css|env|config|log|bak|sql|txt)(?:\.|$)|\.\.|\.$/i', $name ) );
	}

	/**
	 * Resolve the configured INI basename within uploads.
	 *
	 * @param string $name Configured INI basename.
	 */
	private static function path( string $name ): ?string {
		$base = ContentLayout::directory();
		$dir  = $base . '/uploads';
		if ( ! $base || ! self::valid_name( $name ) || realpath( $dir ) !== $dir || ! is_dir( $dir ) ) {
			return null;
		}
		return $dir . '/' . $name;
	}

	/**
	 * Build the owned per-directory directive.
	 *
	 * @param array $record Recorded ownership and verification metadata.
	 */
	private static function contents( array $record ): string {
		return '; Site Internals uploads ' . $record['token'] . "\n" . 'auto_prepend_file = "' . __DIR__ . '/upload-guard.php"' . "\n";
	}

	/**
	 * Refuse symlinks, external changes, hard links and oversized files.
	 *
	 * @param array $record Recorded ownership and verification metadata.
	 */
	public static function matches( array $record ): bool {
		$path = self::path( $record['name'] );
		if ( ! $path ) {
			return false;
		}
		clearstatcache( true, $path );
		$stat = @lstat( $path );
		$want = self::contents( $record );
		return $stat && 0100000 === ( $stat['mode'] & 0170000 ) && 1 === $stat['nlink']
			&& strlen( $want ) === $stat['size'] && realpath( $path ) === $path
			&& @file_get_contents( $path, false, null, 0, strlen( $want ) + 1 ) === $want;
	}

	/**
	 * Create the guard directive without replacing existing files.
	 *
	 * @param array $record Recorded ownership and verification metadata.
	 */
	private static function create( array $record ): bool {
		$path = self::path( $record['name'] );
		if ( ! $path || is_link( $path ) || file_exists( $path ) ) {
			return false;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Exclusive creation must fail if a host or another plugin already owns the INI.
		$handle = @fopen( $path, 'xb' );
		if ( ! $handle ) {
			return false;
		}
		$data = self::contents( $record );
		$stat = fstat( $handle );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod, WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Set private permissions before writing through the exclusive handle. Never reopen or overwrite an existing INI.
		$ok = @chmod( $path, 0600 ) && @fwrite( $handle, $data ) === strlen( $data ) && fflush( $handle );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the exclusive INI handle before checking the saved bytes.
		fclose( $handle );
		if ( ! $ok ) {
			clearstatcache( true, $path );
			$now = @lstat( $path );
			if ( $stat && $now && $stat['ino'] === $now['ino'] && $stat['dev'] === $now['dev'] ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Remove only our incomplete file after matching its device and inode. A filtered deletion path could target another file.
				@unlink( $path );
			}
			return false;
		}
		return self::matches( $record );
	}

	/**
	 * A missing owned file is already disabled. Never remove a replacement.
	 *
	 * @param array $record Recorded ownership and verification metadata.
	 */
	public static function remove( array $record ): bool {
		$path = self::path( $record['name'] );
		if ( ! $path ) {
			return false;
		}
		clearstatcache( true, $path );
		if ( ! file_exists( $path ) && ! is_link( $path ) ) {
			return is_readable( dirname( $path ) );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Only remove the exact owned INI after checking the marker, contents and file identity. Do not allow deletion filters to redirect it.
		return self::matches( $record ) && @unlink( $path );
	}

	/** Detect before writing. A compatible SAPI is only a candidate, never proof. */
	public static function stage(): bool {
		$name = ini_get( 'user_ini.filename' );
		if ( ! self::valid_name( $name ) || ! in_array( PHP_SAPI, array( 'fpm-fcgi', 'cgi-fcgi', 'litespeed' ), true )
			|| '' !== ini_get( 'auto_prepend_file' ) || null !== self::$pending || ! self::path( $name ) ) {
			return false;
		}
		$guard = __DIR__ . '/upload-guard.php';
		if ( ! preg_match( '~\A/[a-zA-Z0-9_./ -]+\z~', $guard ) || realpath( $guard ) !== $guard
			|| ! is_readable( $guard ) || dirname( __DIR__, 4 ) !== ContentLayout::directory() ) {
			return false;
		}
		// Parent settings can differ from wp-admin. Do not mask an inherited firewall.
		foreach ( array( realpath( ABSPATH ), dirname( __DIR__, 4 ) ) as $dir ) {
			$file = $dir . '/' . $name;
			if ( is_link( $file ) || ( file_exists( $file ) && ( ! is_file( $file ) || filesize( $file ) > 65536
				|| false === ( $data = @file_get_contents( $file, false, null, 0, 65537 ) ) || false !== stripos( $data, 'auto_prepend_file' ) ) ) ) {
				return false;
			}
		}
		$ttl = ini_get( 'user_ini.cache_ttl' );
		if ( ! is_string( $ttl ) || ! preg_match( '/\A[0-9]{1,5}\z/', $ttl ) || (int) $ttl > 86400 ) {
			return false;
		}
		$record = array(
			'name'  => $name,
			'token' => bin2hex( random_bytes( 16 ) ),
		);
		if ( ! self::create( $record ) ) {
			return false;
		}
		self::$pending = $record;
		register_shutdown_function( array( self::class, 'rollback' ) );
		return true;
	}

	/**
	 * Pair the exact filename and ownership marker with the existing security option.
	 *
	 * @param array $old  Previously committed policy.
	 * @param array $next Proposed policy with staged ownership data.
	 */
	public static function prepare( array $old, array &$next ): bool {
		if ( isset( $old['upload_ini'] ) && ! isset( $next['rules']['upload_execution'] ) ) {
			$record = $old['upload_ini'];
			unset( $next['upload_ini'] );
			$missing = ! self::matches( $record );
			if ( ! self::remove( $record ) ) {
				return false;
			}
			self::$missing  = $missing;
			self::$pending  = $record;
			self::$removing = true;
			register_shutdown_function( array( self::class, 'rollback' ) );
		} elseif ( null !== self::$pending ) {
			$ttl = (int) ini_get( 'user_ini.cache_ttl' );
			if ( $ttl > 0 ) {
				self::$pending['due'] = time() + $ttl + 2;
				if ( ! wp_schedule_single_event( self::$pending['due'], self::HOOK, array( self::$pending['token'] ) ) ) {
					return false;
				}
			}
			$next['upload_ini'] = self::$pending;
		}
		return self::verified();
	}

	/**
	 * Check whether the staged directive matches the requested change.
	 */
	public static function verified(): bool {
		if ( null === self::$pending ) {
			return true;
		}
		if ( ! self::$removing ) {
			return self::matches( self::$pending );
		}
		$path = self::path( self::$pending['name'] );
		clearstatcache();
		return $path && ! file_exists( $path ) && ! is_link( $path );
	}

	/**
	 * Cancel a pending verification for the given ownership record.
	 *
	 * @param array $record Recorded ownership and verification metadata.
	 */
	public static function cancel( array $record ): void {
		if ( isset( $record['due'] ) ) {
			wp_clear_scheduled_hook( self::HOOK, array( $record['token'] ) );
		}
	}

	/**
	 * One-shot confirmation after cached per-directory settings have expired.
	 *
	 * @param mixed $token Scheduled verification token.
	 */
	public static function confirm( $token ): void {
		if ( ! is_string( $token ) || Policy::bypass() || is_multisite() ) {
			return;
		}
		$result = Policy::locked(
			'settings',
			static function () use ( $token ) {
				$state = Policy::confirmed();
				$ini   = $state['upload_ini'] ?? array();
				if ( ! isset( $ini['due'] ) || $ini['token'] !== $token || time() < $ini['due'] ) {
					return true;
				}
				require_once __DIR__ . '/class-serverrules.php';
				if ( self::matches( $ini ) && Policy::valid( $state ) && ServerRules::confirm_upload_ini( $state ) && self::matches( $ini ) ) {
					unset( $state['upload_ini']['due'] );
					return Policy::write( Policy::OPTION, $state, true );
				}
				return Policy::revision( $state );
			}
		);
		if ( is_string( $result ) ) {
			// The normal disable path rechecks the revision under the same settings lock.
			$result = 'saved' === Policy::mutate( $result, 'toggle', 'upload_execution', '0', '' );
		}
		// Bound retries during lock contention or unavailable storage.
		if ( true === $result ) {
			return;
		}
		$state = Policy::confirmed();
		$ini   = $state['upload_ini'] ?? array();
		if ( isset( $ini['due'] ) && $ini['token'] === $token && time() < $ini['due'] + 300 && ! wp_next_scheduled( self::HOOK, array( $token ) ) ) {
			wp_schedule_single_event( time() + 60, self::HOOK, array( $token ) );
		}
	}

	/**
	 * Finalize the staged changes after the settings write succeeds.
	 */
	public static function commit(): void {
		if ( self::$removing ) {
			self::cancel( self::$pending );
		}
		self::$pending  = null;
		self::$removing = false;
		self::$missing  = false;
	}

	/**
	 * Revert staged changes that still match the recorded identity.
	 */
	public static function rollback(): bool {
		if ( null === self::$pending ) {
			return true;
		}
		$ok = self::$removing ? ( self::$missing || self::create( self::$pending ) ) : self::remove( self::$pending );
		if ( $ok ) {
			if ( ! self::$removing ) {
				self::cancel( self::$pending );
			}
			self::$removing = false;
			self::commit();
		}
		return $ok;
	}
}
