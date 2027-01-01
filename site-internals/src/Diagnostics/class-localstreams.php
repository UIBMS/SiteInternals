<?php
/**
 * Local operations requiring native file descriptors or exact paths.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-nativeprobe.php';

/**
 * Callers own path authorization, inode checks, locking and byte budgets.
 * Never redirect private files through a transport or a deletion filter.
 */
final class LocalStreams {
	/**
	 * Reject stream wrappers before any path operation.
	 *
	 * @param string $path Local path.
	 */
	private static function local( string $path ): bool {
		return '' !== $path && false === strpos( $path, "\0" ) && false === strpos( $path, '://' ) && 0 !== stripos( $path, 'data:' );
	}

	/**
	 * Open without implicit truncation or creation over an existing entry.
	 *
	 * @param string $path Local path.
	 * @param string $mode Binary read, update or exclusive create mode.
	 * @return resource|false
	 */
	public static function open( string $path, string $mode ) {
		if ( ! self::local( $path ) || ! in_array( $mode, array( 'rb', 'r+b', 'xb', 'x+b' ), true ) ) {
			return false;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Exclusive creation and inode checks require the actual local descriptor.
		return NativeProbe::attempt( static fn() => fopen( $path, $mode ) );
	}

	/**
	 * Read a bounded prefix, including from OS pseudo-files without a known size.
	 *
	 * @param string $path  Local path.
	 * @param int    $limit Maximum bytes.
	 * @return string|false
	 */
	public static function contents( string $path, int $limit ) {
		if ( $limit < 1 ) {
			return false;
		}
		$handle = self::open( $path, 'rb' );
		if ( ! $handle ) {
			return false;
		}
		try {
			return NativeProbe::attempt( static fn() => stream_get_contents( $handle, $limit ) );
		} finally {
			self::close( $handle );
		}
	}

	/**
	 * Reject closed handles and non-stream resources before invoking stream functions.
	 *
	 * @param mixed $handle Candidate descriptor.
	 */
	private static function is_stream( $handle ): bool {
		return is_resource( $handle ) && 'stream' === get_resource_type( $handle );
	}

	/**
	 * Read one chunk without waiting for a full buffer on a socket.
	 *
	 * @param resource $handle Open stream.
	 * @param int      $length Maximum bytes.
	 * @return string|false
	 */
	public static function read( $handle, int $length ) {
		if ( $length < 1 || ! self::is_stream( $handle ) ) {
			return false;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Read from the open stream at its current offset. Reopening by path cannot preserve a socket or partial read.
		return NativeProbe::attempt( static fn() => fread( $handle, $length ) );
	}

	/**
	 * Report the exact byte count so callers can retry or reject short writes.
	 *
	 * @param resource $handle Open stream.
	 * @param string   $data   Bytes to write.
	 * @return int|false
	 */
	public static function write( $handle, string $data ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Write through the open descriptor and report short writes. Reopening the path could replace existing report bytes.
		return self::is_stream( $handle ) ? NativeProbe::attempt( static fn() => fwrite( $handle, $data ) ) : false;
	}

	/**
	 * Release an owned stream.
	 *
	 * @param resource $handle Open stream.
	 */
	public static function close( $handle ): bool {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Release the existing descriptor, including socket and export streams.
		return self::is_stream( $handle ) && NativeProbe::attempt( static fn() => fclose( $handle ) );
	}

	/**
	 * Change ordinary permission bits on a verified entry.
	 *
	 * @param string $path Local path.
	 * @param int    $mode Permission bits.
	 */
	public static function permissions( string $path, int $mode ): bool {
		if ( ! self::local( $path ) || ( $mode & ~0777 ) ) {
			return false;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Preserve exact modes for local security changes and rollback.
		return NativeProbe::attempt( static fn() => ! is_link( $path ) && chmod( $path, $mode ) );
	}

	/**
	 * Publish an adjacent temporary file without a delete or copy fallback.
	 *
	 * @param string $temp Temporary path.
	 * @param string $path Destination path.
	 */
	public static function replace( string $temp, string $path ): bool {
		if ( ! self::local( $temp ) || ! self::local( $path ) || dirname( $temp ) !== dirname( $path ) ) {
			return false;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Security rules require a single same-directory rename.
		return NativeProbe::attempt( static fn() => ! is_link( $temp ) && ! is_link( $path ) && rename( $temp, $path ) );
	}

	/**
	 * Remove only the specified local entry.
	 *
	 * @param string $path Verified file path.
	 */
	public static function remove( string $path ): bool {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Filters must not redirect deletion of a verified private file.
		return self::local( $path ) && NativeProbe::attempt( static fn() => unlink( $path ) );
	}

	/**
	 * Create one private or web probe directory without creating parents.
	 *
	 * @param string $path Directory path.
	 * @param int    $mode Requested permissions before umask.
	 */
	public static function create_directory( string $path, int $mode ): bool {
		if ( ! self::local( $path ) || ! in_array( $mode, array( 0700, 0755 ), true ) ) {
			return false;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- Detect existing directories without changing permissions or creating ancestors.
		return NativeProbe::attempt( static fn() => mkdir( $path, $mode ) );
	}

	/**
	 * Remove an empty directory only.
	 *
	 * @param string $path Directory path.
	 */
	public static function remove_directory( string $path ): bool {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Require the native empty-directory guarantee, with no recursive fallback.
		return self::local( $path ) && NativeProbe::attempt( static fn() => rmdir( $path ) );
	}
}
