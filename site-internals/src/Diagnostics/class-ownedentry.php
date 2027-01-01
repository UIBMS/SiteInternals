<?php
/**
 * Request-local ownership of exclusively created probes and staging files.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-localstreams.php';
require_once __DIR__ . '/class-localfilesystem.php';

/** A pathname alone never authorizes a later chmod, publication or removal. */
final class OwnedEntry {
	/**
	 * Original local pathname.
	 *
	 * @var string
	 */
	private $path;
	/**
	 * Initial filesystem identity.
	 *
	 * @var array
	 */
	private $identity;
	/**
	 * Expected file contents or null for a directory.
	 *
	 * @var string|null
	 */
	private $bytes;

	/**
	 * Bind an entry to its original owner.
	 *
	 * @param string      $path     Original path.
	 * @param array       $identity Initial stat data.
	 * @param string|null $bytes    File content or null for a directory.
	 */
	private function __construct( string $path, array $identity, ?string $bytes ) {
		$this->path     = $path;
		$this->identity = $identity;
		$this->bytes    = $bytes;
	}

	/**
	 * Claim a new directory only. Never adopt an existing entry.
	 *
	 * @param string $path Probe directory.
	 */
	public static function directory( string $path ): ?self {
		if ( ! LocalStreams::create_directory( $path, 0755 ) ) {
			return null;
		}
		$stat = LocalFilesystem::stat( $path );
		if ( ! $stat || 'directory' !== LocalFilesystem::kind( $stat ) ) {
			return null;
		}
		$entry = new self( $path, $stat, null );
		return $entry->matches() ? $entry : null;
	}

	/**
	 * Write through the exclusive descriptor and verify the resulting local entry.
	 *
	 * @param string $path          New file path.
	 * @param string $bytes         Contents to write.
	 * @param bool   $restrict_mode Require owner-only permissions before writing.
	 */
	public static function create( string $path, string $bytes, bool $restrict_mode = false ): ?self {
		$handle = LocalStreams::open( $path, 'xb' );
		if ( ! $handle ) {
			return null;
		}
		$entry = null;
		$ok    = false;
		try {
			$stat = NativeProbe::attempt( static fn() => fstat( $handle ) );
			if ( ! $stat ) {
				return null;
			}
			$entry = new self( $path, $stat, '' );
			if ( ! $entry->same_entry() || ( $restrict_mode && ! LocalStreams::permissions( $path, 0600 ) ) ) {
				return null;
			}
			$count        = LocalStreams::write( $handle, $bytes );
			$entry->bytes = is_int( $count ) ? substr( $bytes, 0, $count ) : '';
			$ok           = strlen( $bytes ) === $count && NativeProbe::attempt( static fn() => fflush( $handle ) );
		} finally {
			$closed = LocalStreams::close( $handle );
			if ( $entry && ( ! $closed || ! $ok ) ) {
				$entry->remove();
			}
		}
		return $closed && $ok && $entry->matches() ? $entry : null;
	}

	/** Compare stable metadata only. Writes and permission changes alter times and mode. */
	private function same_entry(): bool {
		$path = $this->path;
		$now  = LocalFilesystem::stat( $path );
		$real = NativeProbe::attempt( static fn() => realpath( $path ) );
		if ( ! $now || ! is_string( $real ) || str_replace( DIRECTORY_SEPARATOR, '/', $real ) !== str_replace( DIRECTORY_SEPARATOR, '/', $path ) ) {
			return false;
		}
		foreach ( array( 'dev', 'ino', 'uid', 'gid' ) as $key ) {
			if ( $now[ $key ] !== $this->identity[ $key ] ) {
				return false;
			}
		}
		if ( null === $this->bytes ) {
			return 'directory' === LocalFilesystem::kind( $now );
		}
		return 'file' === LocalFilesystem::kind( $now ) && 1 === $now['nlink'] && strlen( $this->bytes ) === $now['size'];
	}

	/** Check the exact bytes as well as identity, including on hosts with weak inode data. */
	public function matches(): bool {
		return $this->same_entry() && ( null === $this->bytes ||
			( LocalStreams::contents( $this->path, strlen( $this->bytes ) + 1 ) === $this->bytes && $this->same_entry() ) );
	}

	/**
	 * Change only the original file.
	 *
	 * @param int $mode Requested permission bits.
	 */
	public function permissions( int $mode ): bool {
		return null !== $this->bytes && $this->matches() && LocalStreams::permissions( $this->path, $mode ) && $this->same_entry();
	}

	/**
	 * Publish only while the original destination and the staged file still match.
	 *
	 * @param string $path     Adjacent destination.
	 * @param array  $original Destination stat before staging.
	 */
	public function publish( string $path, array $original ): bool {
		return $this->identity['uid'] === $original['uid'] && $this->identity['gid'] === $original['gid']
			&& $this->permissions( $original['mode'] & 0777 ) && $this->matches()
			&& LocalFilesystem::same( $original, LocalFilesystem::stat( $path ) )
			&& LocalStreams::replace( $this->path, $path );
	}

	/** Never recurse, follow a replacement or delete a changed file. */
	public function remove(): bool {
		return $this->matches() && ( null === $this->bytes
			? LocalStreams::remove_directory( $this->path ) : LocalStreams::remove( $this->path ) );
	}
}
