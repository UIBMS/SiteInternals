<?php
/**
 * Inspection scratch definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

use UIBMS\WPInternals\Diagnostics\LocalFilesystem;
use UIBMS\WPInternals\Diagnostics\LocalStreams;
use UIBMS\WPInternals\Diagnostics\NativeProbe;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once dirname( __DIR__ ) . '/Diagnostics/class-localstreams.php';
require_once dirname( __DIR__ ) . '/Diagnostics/class-localfilesystem.php';

/** Trusted private local files, outside WordPress and the document root. */
final class InspectionScratch {

	/**
	 * Preserve the server path exactly after WordPress request slashing.
	 * An invalid root must never silently remove the storage exclusion.
	 *
	 * @param array $server Server environment.
	 * @throws \RuntimeException For malformed path metadata.
	 */
	public static function document_root( array $server ): string {
		if ( ! isset( $server['DOCUMENT_ROOT'] ) || '' === $server['DOCUMENT_ROOT'] ) {
			return '';
		}
		$raw = $server['DOCUMENT_ROOT'];
		if ( ! is_string( $raw ) || strlen( $raw ) > 16384 ) {
			throw new \RuntimeException( 'Invalid document root' );
		}
		$path = wp_unslash( $raw );
		if ( ! is_string( $path ) || '' === $path || preg_match( '/[\x00-\x1F\x7F]/', $path ) || false !== strpos( $path, '://' ) ) {
			throw new \RuntimeException( 'Invalid document root' );
		}
		return $path;
	}

	/**
	 * Canonical.
	 *
	 * @param string $path Path.
	 * @return string
	 */
	public static function canonical( string $path ): string {
		return str_replace( '\\', '/', $path ); }

	/**
	 * Root.
	 *
	 * @param string $scope Scope.
	 * @param bool   $create Create.
	 * @throws \RuntimeException On failure.
	 * @return string|null
	 */
	public static function root( string $scope, bool $create = true ): ?string {
		if ( ! preg_match( '/\A[a-f0-9]{64}\z/D', $scope ) ) {
			throw new \RuntimeException( 'Invalid scratch scope' );
		}
		$temp = realpath( sys_get_temp_dir() );
		if ( ! is_string( $temp ) || ! is_dir( $temp ) ) {
			throw new \RuntimeException( 'Private temporary storage unavailable' );
		}
		$temp = rtrim( self::canonical( $temp ), '/' );
		// The server path must retain its exact bytes. Resolve and validate it, rather than altering a filesystem path with text sanitization.
		$document_root = self::document_root( $_SERVER );
		foreach ( array( ABSPATH, $document_root ) as $web ) {
			if ( '' === $web ) {
				continue;
			}
			$web = realpath( $web );
			if ( false === $web || ! is_dir( $web ) ) {
				throw new \RuntimeException( 'Private temporary storage cannot be verified' );
			}
			$web = rtrim( self::canonical( $web ), '/' );
			if ( DIRECTORY_SEPARATOR === '\\' ) {
				$web   = strtolower( $web );
				$check = strtolower( $temp );
			} else {
				$check = $temp;
			}
			if ( $check === $web || strpos( $check, $web . '/' ) === 0 ) {
				if ( ! $create ) {
					return null; // No safe Inspector storage can be used here.
				}
				throw new \RuntimeException( 'Public temporary storage' );
			}
		}
		$path = $temp . '/uibms-wpi-private-' . $scope;
		return $create ? self::directory( $path ) : self::reset_directory( $path );
	}

	/**
	 * Reset never creates a directory or touches a regular-file name collision.
	 * A listed but unreadable entry or a symlink is not proof of empty storage.
	 *
	 * @param string $path Path.
	 * @param bool   $listed Listed.
	 * @throws \RuntimeException On failure.
	 * @return string|null
	 */
	public static function reset_directory( string $path, bool $listed = false ): ?string {
		clearstatcache( true, $path );
		$stat = NativeProbe::attempt( static fn() => lstat( $path ) );
		if ( false === $stat ) {
			if ( ! $listed && ! file_exists( $path ) && ! is_link( $path ) ) {
				return null;
			}
			throw new \RuntimeException( 'Private reset entry unavailable' );
		}
		if ( ( $stat['mode'] & 0170000 ) === 0100000 && ! is_link( $path ) ) {
			return null;
		}
		return self::directory( $path, false );
	}

	/**
	 * Use the effective PHP account where available, never the script owner's UID.
	 *
	 * @param array $stat File or directory metadata.
	 */
	private static function private_owner( array $stat ): bool {
		return ! function_exists( 'posix_geteuid' ) || posix_geteuid() === $stat['uid'];
	}

	/**
	 * Remove only the unchanged file opened in the verified private directory.
	 * Close before unlink for Windows. Pruning must skip newly refreshed slots.
	 *
	 * @param string   $path   Verified private filename.
	 * @param int|null $cutoff Latest modification time eligible for deletion.
	 */
	public static function discard( string $path, ?int $cutoff = null ): bool {
		$handle = self::open( $path, false, false );
		try {
			$before = NativeProbe::attempt( static fn() => fstat( $handle ) );
		} finally {
			$closed = LocalStreams::close( $handle );
		}
		if ( ! $closed || ! $before || ( null !== $cutoff && $before['mtime'] > $cutoff ) ) {
			return false;
		}
		$current = LocalFilesystem::stat( $path );
		$real    = NativeProbe::attempt( static fn() => realpath( $path ) );
		return is_string( $real ) && self::canonical( $real ) === self::canonical( $path )
			&& LocalFilesystem::same( $before, $current ) && 1 === $current['nlink']
			&& LocalStreams::remove( $path );
	}

	/**
	 * Directory.
	 *
	 * @param string $path Path.
	 * @param bool   $create Create.
	 * @throws \RuntimeException On failure.
	 * @return string
	 */
	public static function directory( string $path, bool $create = true ): string {
		clearstatcache( true, $path );
		if ( ! file_exists( $path ) && ! is_link( $path ) && $create ) {
			if ( ! LocalStreams::create_directory( $path, 0700 ) && ! is_dir( $path ) ) {
				throw new \RuntimeException( 'Private directory unavailable' );
			}
		}
		$stat = NativeProbe::attempt( static fn() => lstat( $path ) );
		$real = realpath( $path );
		if ( ! $stat || ! self::private_owner( $stat ) || ( $stat['mode'] & 0170000 ) !== 0040000 || is_link( $path ) || ! is_string( $real ) || self::canonical( $real ) !== self::canonical( $path ) ||
			( DIRECTORY_SEPARATOR !== '\\' && ( $stat['mode'] & 0077 ) !== 0 ) ) {
			throw new \RuntimeException( 'Unsafe private directory' );
		}
		return self::canonical( $real );
	}

	/**
	 * Existing regular files only, or an exclusive creation inside a verified private directory.
	 *
	 * @param string $path Path.
	 * @param bool   $create Create.
	 * @param bool   $write Write.
	 * @param bool   $exclusive Exclusive.
	 * @throws \RuntimeException On failure.
	 * @throws \Throwable When securing a new private file fails.
	 * @return mixed
	 */
	public static function open( string $path, bool $create, bool $write = true, bool $exclusive = false ) {
		clearstatcache( true, $path );
		$stat = NativeProbe::attempt( static fn() => lstat( $path ) );
		if ( false === $stat ) {
			if ( ! $create || ! $write || is_link( $path ) ) {
				throw new \RuntimeException( 'Missing private file' );
			}
			$old = umask( 0077 );
			try {
				$handle = LocalStreams::open( $path, 'x+b' );
			} finally {
				umask( $old );
			}
		} else {
			if ( $exclusive ) {
				throw new \RuntimeException( 'Private file already exists' );
			}
			if ( ! self::private_owner( $stat ) || ( $stat['mode'] & 0170000 ) !== 0100000 || 1 !== $stat['nlink'] || is_link( $path ) ||
				( DIRECTORY_SEPARATOR !== '\\' && ( $stat['mode'] & 0077 ) !== 0 ) ) {
				throw new \RuntimeException( 'Unsafe private file' );
			}
			$handle = LocalStreams::open( $path, $write ? 'r+b' : 'rb' );
		}
		if ( ! is_resource( $handle ) ) {
			throw new \RuntimeException( 'Private file unavailable' );
		}
		$actual = NativeProbe::attempt( static fn() => fstat( $handle ) );
		clearstatcache( true, $path );
		$current = NativeProbe::attempt( static fn() => lstat( $path ) );
		// Some runtimes ignore umask. Only tighten a verified, exclusively
		// created empty file in a private directory, before writing any data.
		if ( false === $stat && '\\' !== DIRECTORY_SEPARATOR && $actual && $current && ( $current['mode'] & 0077 ) ) {
			try {
				self::directory( dirname( $path ), false );
				if ( 0 !== $actual['size'] || 1 !== $actual['nlink'] || 1 !== $current['nlink'] ||
					'file' !== LocalFilesystem::kind( $actual ) || ! self::private_owner( $actual ) ||
					! LocalFilesystem::same( $actual, $current ) || ! LocalStreams::permissions( $path, 0600 ) ) {
					throw new \RuntimeException( 'Cannot secure private file' );
				}
				$current = LocalFilesystem::stat( $path );
				$actual  = NativeProbe::attempt( static fn() => fstat( $handle ) );
			} catch ( \Throwable $error ) {
				LocalStreams::close( $handle );
				throw $error;
			}
		}
		// A replacement between the first path check and open can otherwise
		// match both the descriptor and the final path check.
		if ( ! $actual || ! $current || ! self::private_owner( $actual ) || ! self::private_owner( $current ) ||
			( false !== $stat && ( $stat['dev'] !== $actual['dev'] || $stat['ino'] !== $actual['ino'] ) ) ||
			( $current['mode'] & 0170000 ) !== 0100000 || 1 !== $current['nlink'] || ( DIRECTORY_SEPARATOR !== '\\' && ( $current['mode'] & 0077 ) !== 0 ) ||
			$actual['dev'] !== $current['dev'] || $actual['ino'] !== $current['ino'] || is_link( $path ) ) {
			LocalStreams::close( $handle );
			throw new \RuntimeException( 'Private file changed' );
		}
		return $handle;
	}
}
