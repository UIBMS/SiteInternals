<?php
/**
 * Core filesystem survey definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }
require_once __DIR__ . '/class-coreintegrityscan.php';
require_once __DIR__ . '/class-localfilesystem.php';

/** Explicit, local, resumable core filesystem survey; no execution or repair. */
final class CoreFilesystemSurvey {

	const FORMAT             = 1;
	const MAX_ENTRIES        = 8000;
	const MAX_DIRS           = 2000;
	const MAX_DIR_ENTRIES    = 4000;
	const MAX_SNAPSHOT_BYTES = 1200000;
	const MAX_HASH_BYTES     = 268435456;
	const MAX_LARGE_FILE     = 67108864;
	const CHUNK_BYTES        = 4194304;
	const MAX_DETAILS        = 1000;
	const ROOT_FILES         = array( 'index.php', 'license.txt', 'readme.html', 'xmlrpc.php', 'wp-activate.php', 'wp-blog-header.php', 'wp-comments-post.php', 'wp-config-sample.php', 'wp-cron.php', 'wp-links-opml.php', 'wp-load.php', 'wp-login.php', 'wp-mail.php', 'wp-settings.php', 'wp-signup.php', 'wp-trackback.php' );
	const CORE_DIRS          = array( 'wp-admin', 'wp-includes' );
	const FLAG_READABLE      = 1;
	const FLAG_WRITABLE      = 2;
	const FLAG_OWNER_DIFF    = 4;
	const FLAG_GROUP_DIFF    = 8;
	const FLAG_OWNER_UNKNOWN = 16;
	const FLAG_HASH_UNKNOWN  = 32;

	/**
	 * Root.
	 *
	 * @return string|null
	 */
	private static function root(): ?string {
		$path = realpath( ABSPATH );
		return is_string( $path ) && is_dir( $path ) ? rtrim( $path, DIRECTORY_SEPARATOR ) : null;
	}
	/**
	 * Stat.
	 *
	 * @param string $path Path.
	 * @return array|null
	 */
	private static function stat( string $path ): ?array {
		return LocalFilesystem::stat( $path );
	}
	/**
	 * Same.
	 *
	 * @param array      $a A.
	 * @param array|null $b B.
	 * @return bool
	 */
	private static function same( array $a, ?array $b ): bool {
		return LocalFilesystem::same( $a, $b );
	}
	/**
	 * Token.
	 *
	 * @param array $s S.
	 * @return string
	 */
	private static function token( array $s ): string {
		return hash( 'sha256', implode( ':', array( $s['dev'], $s['ino'], $s['mode'], $s['mtime'], $s['ctime'] ) ) );
	}
	/**
	 * Identity.
	 *
	 * @param array $s S.
	 * @return string
	 */
	private static function identity( array $s ): string {
		return hash( 'sha256', $s['dev'] . ':' . $s['ino'] );
	}
	/**
	 * Core path.
	 *
	 * @param string $relative Relative.
	 * @return bool
	 */
	private static function core_path( string $relative ): bool {
		$inc = CoreConfig::includes_dir();
		return in_array( $relative, CoreConfig::core_dirs(), true ) || strpos( $relative, 'wp-admin/' ) === 0 || strpos( $relative, $inc . '/' ) === 0;
	}
	/**
	 * In scope.
	 *
	 * @param string $relative Relative.
	 * @return bool
	 */
	private static function in_scope( string $relative ): bool {
		return '.' === $relative || ( CoreIntegrityScan::safe_path( $relative ) && ( self::core_path( $relative ) || ( strpos( $relative, '/' ) === false && in_array( $relative, self::ROOT_FILES, true ) ) ) );
	}
	/**
	 * Check every ancestor without following descendant symlinks. Final entry
	 * is inspected with lstat; PHP does not offer a portable atomic openat walk.
	 *
	 * @param string $root Root.
	 * @param string $relative Relative.
	 * @return string|null
	 */
	private static function location( string $root, string $relative ): ?string {
		if ( ! self::in_scope( $relative ) ) {
			return null;
		}
		if ( '.' === $relative ) {
			return $root;
		}
		$parts = explode( '/', $relative );
		$path  = $root;
		$last  = count( $parts ) - 1;
		foreach ( $parts as $i => $part ) {
			$path .= DIRECTORY_SEPARATOR . $part;
			if ( $i === $last ) {
				break;
			}
			$s = self::stat( $path );
			if ( null === $s || ( $s['mode'] & 0170000 ) !== 0040000 || realpath( $path ) !== $path ) {
				return null;
			}
		}
		return $path;
	}
	/**
	 * Kind.
	 *
	 * @param array $s S.
	 * @return string
	 */
	private static function kind( array $s ): string {
		switch ( $s['mode'] & 0170000 ) {
			case 0100000:
				return 'file';
			case 0040000:
				return 'directory';
			case 0120000:
				return 'symlink';
			default:
				return 'special';}
	}
	/**
	 * Start.
	 *
	 * @param string      $id Id.
	 * @param string|null $version Version.
	 * @param string|null $locale Locale.
	 * @return array
	 */
	public static function start( string $id, ?string $version, ?string $locale ): array {
		$root = self::root();
		$st   = null === $root ? null : self::stat( $root );
		return array(
			'format'             => self::FORMAT,
			'scan_id'            => $id,
			'version'            => $version,
			'locale'             => $locale,
			'started_at'         => gmdate( 'Y-m-d H:i:s' ),
			'root_identity'      => null === $st ? null : self::identity( $st ),
			'queue'              => array( '.' ),
			'dir_index'          => 0,
			'pending'            => null,
			'offset'             => 0,
			'dir_token'          => null,
			'large'              => null,
			'records'            => array(),
			'record_bytes'       => 0,
			'visited'            => 0,
			'bytes'              => 0,
			'excluded'           => 0,
			'unverified'         => 0,
			'inventory_complete' => true,
			'reason'             => null,
			'phase'              => 'survey',
		);
	}
	/**
	 * Incomplete.
	 *
	 * @param array  $w W.
	 * @param string $reason Reason.
	 */
	private static function incomplete( array &$w, string $reason ): void {
		$w['inventory_complete'] = false;
		if ( null === $w['reason'] ) {
			$w['reason'] = $reason;
		}
	}
	/**
	 * Put.
	 *
	 * @param array  $w W.
	 * @param string $path Path.
	 * @param array  $row Row.
	 * @return bool
	 */
	private static function put( array &$w, string $path, array $row ): bool {
		if ( isset( $w['records'][ $path ] ) ) {
			self::incomplete( $w, 'directory_changed' );
			++$w['unverified'];
			return true;}
		$size = strlen( (string) wp_json_encode( array( $path => $row ), JSON_UNESCAPED_SLASHES ) ) + 2;
		if ( count( $w['records'] ) >= self::MAX_ENTRIES || $w['record_bytes'] + $size > self::MAX_SNAPSHOT_BYTES ) {
			self::incomplete( $w, 'snapshot_limit' );
			$w['phase'] = 'complete';
			return false;
		}
		$w['records'][ $path ] = $row;
		$w['record_bytes']    += $size;
		return true;
	}
	/**
	 * SHA-256 comparison fingerprint, not a malware signature or official hash.
	 * Read at most remaining+1; require same file identity, size and metadata.
	 *
	 * @param string $root Root.
	 * @param string $relative Relative.
	 * @param string $path Path.
	 * @param array  $before Before.
	 * @param int    $remaining Remaining.
	 * @return array
	 */
	private static function digest( string $root, string $relative, string $path, array $before, int $remaining ): array {
		if ( $before['size'] < 0 || $before['size'] > CoreIntegrityScan::MAX_FILE_BYTES ) {
			return array( null, 0 );
		}
		if ( $before['size'] > $remaining ) {
			return array( 'defer', 0 );
		}
		if ( realpath( $path ) !== $path || ! is_readable( $path ) || self::location( $root, $relative ) !== $path || ! self::same( $before, self::stat( $path ) ) ) {
			return array( null, 0 );
		}
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen, WordPress.PHP.NoSilencedErrors.Discouraged -- Bounded descriptor reads are needed to verify the same file before and after each hash slice; whole-file reads could exceed the scan's memory budget. Open the verified native path/descriptor; failure is handled by the existing restricted/unavailable path, not emitted as a host-path warning.
		$h = @fopen( $path, 'rb' );
		if ( ! $h ) {
			return array( null, 0 );
		}
		try {
			$opened = fstat( $h );
			if ( ! is_array( $opened ) || ! self::same( $before, $opened ) || ( $opened['mode'] & 0170000 ) !== 0100000 ) {
				return array( null, 0 );
			}
			$ctx   = hash_init( 'sha256' );
			$bytes = hash_update_stream( $ctx, $h, min( $remaining, CoreIntegrityScan::MAX_FILE_BYTES ) + 1 );
			$hash  = hash_final( $ctx );
			$after = fstat( $h );
			$named = self::stat( $path );
			if ( ! is_int( $bytes ) || $bytes !== $before['size'] || ! is_array( $after ) || ! self::same( $before, $after ) || ! self::same( $before, $named ) || self::location( $root, $relative ) !== $path || realpath( $path ) !== $path ) {
				return array( null, max( 0, (int) $bytes ) );
			}
			return array( $hash, $bytes );
		} finally {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the same bounded read stream deterministically.
			fclose( $h );
		}
	}
	/**
	 * Larger files use a domain-separated SHA-256 fingerprint of fixed-size
	 * chunk hashes, not the ordinary SHA-256 of the entire file. Persist only
	 * the bounded cursor, metadata token and chunk hashes. Never serialize a
	 * PHP hash context or hold a file handle across requests.
	 *
	 * @param array  $w W.
	 * @param string $root Root.
	 * @param string $relative Relative.
	 * @param string $path Path.
	 * @param array  $before Before.
	 * @param int    $slice_bytes Slice bytes.
	 * @return string|null
	 */
	private static function large_digest( array &$w, string $root, string $relative, string $path, array $before, int &$slice_bytes ): ?string {
		$size    = $before['size'];
		$token   = hash( 'sha256', implode( ':', array( $before['dev'], $before['ino'], $before['mode'], $size, $before['mtime'], $before['ctime'], $before['uid'], $before['gid'] ) ) );
		$pending = $w['large'] ?? null;
		if ( null !== $pending && ( $pending['path'] !== $relative || $pending['token'] !== $token || $pending['size'] !== $size ) ) {
			$w['large'] = null;
			return null;}
		if ( $size > self::MAX_LARGE_FILE || $size < 1 || $size - ( $pending['offset'] ?? 0 ) > self::MAX_HASH_BYTES - $w['bytes'] ) {
			$w['large'] = null;
			return null;}
		if ( null === $pending ) {
			$pending = array(
				'path'   => $relative,
				'size'   => $size,
				'token'  => $token,
				'offset' => 0,
				'hashes' => array(),
			);
		}
		$length = min( self::CHUNK_BYTES, $size - $pending['offset'] );
		if ( $length < 1 ) {
			$w['large'] = null;
			return null;}
		if ( $length > CoreIntegrityScan::MAX_SLICE_BYTES - $slice_bytes ) {
			$w['large'] = $pending;
			return 'defer';}
		if ( realpath( $path ) !== $path || ! is_readable( $path ) || self::location( $root, $relative ) !== $path || ! self::same( $before, self::stat( $path ) ) ) {
			$w['large'] = null;
			return null;}
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen, WordPress.PHP.NoSilencedErrors.Discouraged -- Bounded descriptor reads are needed to verify the same file before and after each hash slice; whole-file reads could exceed the scan's memory budget. Open the verified native path/descriptor; failure is handled by the existing restricted/unavailable path, not emitted as a host-path warning.
		$h = @fopen( $path, 'rb' );
		if ( ! $h ) {
			$w['large'] = null;
			return null;}
		try {
			$opened = fstat( $h );
			if ( ! is_array( $opened ) || ! self::same( $before, $opened ) || ( $opened['mode'] & 0170000 ) !== 0100000 || fseek( $h, $pending['offset'], SEEK_SET ) !== 0 ) {
				$w['large'] = null;
				return null;}
			$ctx          = hash_init( 'sha256' );
			$bytes        = hash_update_stream( $ctx, $h, $length );
			$hash         = hash_final( $ctx );
			$w['bytes']  += max( 0, (int) $bytes );
			$slice_bytes += max( 0, (int) $bytes );
			$after        = fstat( $h );
			if ( $bytes !== $length || ! is_array( $after ) || ! self::same( $before, $after ) || ! self::same( $before, self::stat( $path ) ) || self::location( $root, $relative ) !== $path || realpath( $path ) !== $path ) {
				$w['large'] = null;
				return null;}
			$pending['offset']  += $bytes;
			$pending['hashes'][] = $hash;
			if ( $pending['offset'] < $size ) {
				$w['large'] = $pending;
				return 'defer';}
			$w['large'] = null;
			return 'seg1:' . hash( 'sha256', 'WPDI02:SEG1:' . $size . ':' . implode( '', $pending['hashes'] ) );
		} finally {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the same bounded read stream deterministically.
			fclose( $h );
		}
	}
	/**
	 * Observe a single safe relative entry. No owner/group IDs or absolute paths retained.
	 *
	 * @param array  $w W.
	 * @param string $root Root.
	 * @param array  $root_stat Root stat.
	 * @param string $relative Relative.
	 * @param int    $slice_bytes Slice bytes.
	 * @return string
	 */
	private static function observe( array &$w, string $root, array $root_stat, string $relative, int &$slice_bytes ): string {
		$path = self::location( $root, $relative );
		$s    = null === $path ? null : self::stat( $path );
		if ( null === $s ) {
			$w['large'] = null;
			++$w['unverified'];
			self::incomplete( $w, 'entry_unavailable' );
			return self::put( $w, $relative, array( 'unknown', null, 0, null ) ) ? 'done' : 'stop';}
		$kind  = self::kind( $s );
		$mode  = $s['mode'] & 07777;
		$flags = 0;
		$hash  = null;
		if ( 'symlink' !== $kind && 'special' !== $kind ) {
			if ( is_readable( $path ) ) {
				$flags |= self::FLAG_READABLE;
			}
			if ( wp_is_writable( $path ) ) {
				$flags |= self::FLAG_WRITABLE;
			}
			if ( ! isset( $s['uid'], $root_stat['uid'], $s['gid'], $root_stat['gid'] ) ) {
				$flags |= self::FLAG_OWNER_UNKNOWN;
			} else {
				if ( $s['uid'] !== $root_stat['uid'] ) {
					$flags |= self::FLAG_OWNER_DIFF;
				}
				if ( $s['gid'] !== $root_stat['gid'] ) {
					$flags |= self::FLAG_GROUP_DIFF;
				}
			}
		}
		if ( 'file' === $kind ) {
			if ( $s['size'] > CoreIntegrityScan::MAX_FILE_BYTES || ( $w['large'] ?? null ) !== null ) {
				$hash = self::large_digest( $w, $root, $relative, $path, $s, $slice_bytes );
				if ( 'defer' === $hash ) {
					return 'defer';
				}
				if ( null === $hash ) {
					$flags |= self::FLAG_HASH_UNKNOWN;
				}
			} else {
				$total_remaining = self::MAX_HASH_BYTES - $w['bytes'];
				if ( $s['size'] > $total_remaining || $total_remaining <= 0 ) {
					$flags |= self::FLAG_HASH_UNKNOWN;} else {
					list($hash, $bytes) = self::digest( $root, $relative, $path, $s, min( CoreIntegrityScan::MAX_SLICE_BYTES - $slice_bytes, $total_remaining ) );
					if ( 'defer' === $hash ) {
						return 'defer';
					}
					$w['bytes']  += $bytes;
					$slice_bytes += $bytes;
					if ( null === $hash ) {
						$flags |= self::FLAG_HASH_UNKNOWN;
					}
					}
			}
		} elseif ( 'symlink' === $kind || 'special' === $kind ) {
			$w['large'] = null;
			self::incomplete( $w, 'unfollowed_entry' );
			++$w['unverified'];
		}
		if ( ! self::same( $s, self::stat( $path ) ) || self::location( $root, $relative ) !== $path ) {
			++$w['unverified'];
			self::incomplete( $w, 'entry_changed' );
			return self::put( $w, $relative, array( 'unknown', null, 0, null ) ) ? 'done' : 'stop';
		}
		if ( ! self::put( $w, $relative, array( $kind, $mode, $flags, $hash ) ) ) {
			return 'stop';
		}
		if ( 'directory' === $kind && '.' !== $relative && self::core_path( $relative ) ) {
			if ( count( $w['queue'] ) >= self::MAX_DIRS ) {
				self::incomplete( $w, 'directory_limit' );
			} else {
				$w['queue'][] = $relative;
			}
		}
		return 'done';
	}
	/**
	 * Slice.
	 *
	 * @param array $w W.
	 * @return array
	 */
	public static function slice( array $w ): array {
		if ( ( $w['phase'] ?? null ) !== 'survey' ) {
			return $w;
		}
		$root = self::root();
		$rs   = null === $root ? null : self::stat( $root );
		if ( null === $rs || self::identity( $rs ) !== $w['root_identity'] ) {
			self::incomplete( $w, 'root_changed' );
			$w['phase'] = 'complete';
			return $w;
		}
		$start       = CoreConfig::monotonic_ms();
		$slice_bytes = 0;
		$processed   = 0;
		if ( ! isset( $w['records']['.'] ) ) {
			self::observe( $w, $root, $rs, '.', $slice_bytes );
		}
		while ( isset( $w['queue'][ $w['dir_index'] ] ) && $processed < CoreIntegrityScan::MAX_SLICE_FILES && $slice_bytes < CoreIntegrityScan::MAX_SLICE_BYTES && ( CoreConfig::monotonic_ms() - $start ) < CoreIntegrityScan::MAX_SLICE_MS ) {
			if ( $w['visited'] >= self::MAX_ENTRIES ) {
				self::incomplete( $w, 'entry_limit' );
				$w['phase'] = 'complete';
				break;}
			$dir  = $w['queue'][ $w['dir_index'] ];
			$path = self::location( $root, $dir );
			$st   = null === $path ? null : self::stat( $path );
			if ( null === $st || self::kind( $st ) !== 'directory' || ! is_readable( $path ) || realpath( $path ) !== $path ) {
				++$w['unverified'];
				self::incomplete( $w, 'directory_unavailable' );
				$w['pending'] = null;
				++$w['dir_index'];
				$w['offset'] = 0;
				continue;
			}
			if ( null === $w['pending'] ) {
				if ( $processed > 0 && ( CoreConfig::monotonic_ms() - $start ) > CoreIntegrityScan::MAX_SLICE_MS / 2 ) {
					break;
				}
				$names = array();
				$seen  = 0;
				try {
					$it = new \FilesystemIterator( $path, \FilesystemIterator::SKIP_DOTS );
					foreach ( $it as $entry ) {
						if ( ++$seen > self::MAX_DIR_ENTRIES || ( CoreConfig::monotonic_ms() - $start ) >= CoreIntegrityScan::MAX_SLICE_MS ) {
							self::incomplete( $w, 'directory_listing_limit' );
							break;}
						$name = $entry->getFilename();
						$rel  = '.' === $dir ? $name : $dir . '/' . $name;
						if ( ! self::in_scope( $rel ) ) {
							++$w['excluded'];
							if ( '.' !== $dir ) {
								++$w['unverified'];
								self::incomplete( $w, 'unsupported_path' );
							}continue;}
						$names[] = $name;
					}
					unset( $it );
				} catch ( \Throwable $e ) {
					++$w['unverified'];
					self::incomplete( $w, 'directory_unavailable' );}
				sort( $names, SORT_STRING );
				$w['pending']   = $names;
				$w['offset']    = 0;
				$w['dir_token'] = self::token( $st );
				if ( ! self::same( $st, self::stat( $path ) ) ) {
					self::incomplete( $w, 'directory_changed' );
				}
			}
			if ( self::token( $st ) !== $w['dir_token'] ) {
				self::incomplete( $w, 'directory_changed' );
			}
			$pending_count = count( $w['pending'] );
			while ( $w['offset'] < $pending_count && $processed < CoreIntegrityScan::MAX_SLICE_FILES && $slice_bytes < CoreIntegrityScan::MAX_SLICE_BYTES && ( CoreConfig::monotonic_ms() - $start ) < CoreIntegrityScan::MAX_SLICE_MS ) {
				if ( $w['visited'] >= self::MAX_ENTRIES ) {
					self::incomplete( $w, 'entry_limit' );
					$w['phase'] = 'complete';
					break 2;}
				$rel    = '.' === $dir ? $w['pending'][ $w['offset'] ] : $dir . '/' . $w['pending'][ $w['offset'] ];
				$result = self::observe( $w, $root, $rs, $rel, $slice_bytes );
				if ( 'defer' === $result ) {
					break 2;
				}
				if ( 'stop' === $result ) {
					break 2;
				}
				++$w['offset'];
				++$w['visited'];
				++$processed;
			}
			$end = self::stat( $path );
			if ( null === $end || self::token( $end ) !== $w['dir_token'] ) {
				self::incomplete( $w, 'directory_changed' );
			}
			if ( $w['offset'] >= count( $w['pending'] ) ) {
				$w['pending']   = null;
				$w['offset']    = 0;
				$w['dir_token'] = null;
				++$w['dir_index'];}
		}
		if ( $w['dir_index'] >= count( $w['queue'] ) ) {
			$w['phase'] = 'complete';
		}
		// JSON state itself is bounded, including the pending listing and queue.
		if ( strlen( (string) wp_json_encode( $w, JSON_UNESCAPED_SLASHES ) ) > 1900000 ) {
			self::incomplete( $w, 'snapshot_limit' );
			$w['phase']   = 'complete';
			$w['pending'] = null;
			$w['queue']   = array();
		}
		if ( 'complete' === $w['phase'] ) {
			$w['pending'] = null;
			$w['queue']   = array();
			$w['large']   = null;}
		return $w;
	}
	/**
	 * Summarize.
	 *
	 * @param array      $w W.
	 * @param array|null $baseline Baseline.
	 * @return array
	 */
	public static function summarize( array $w, ?array $baseline ): array {
		$counts      = array(
			'survey_paths'           => 0,
			'survey_files'           => 0,
			'survey_dirs'            => 0,
			'survey_links'           => 0,
			'survey_special'         => 0,
			'survey_unverified'      => (int) $w['unverified'],
			'world_writable_paths'   => 0,
			'group_writable_paths'   => 0,
			'owner_differences'      => 0,
			'paths_unreadable'       => 0,
			'paths_writable'         => 0,
			'survey_hashed'          => 0,
			'survey_hash_unverified' => 0,
			'survey_bytes'           => (int) $w['bytes'],
		);
		$issues      = array();
		$issue_total = 0;
		foreach ( $w['records'] as $path => $row ) {
			list($kind, $mode, $flags, $digest) = $row;
			++$counts['survey_paths'];
			$labels = array(
				'file'      => 'survey_files',
				'directory' => 'survey_dirs',
				'symlink'   => 'survey_links',
				'special'   => 'survey_special',
			);
			if ( isset( $labels[ $kind ] ) ) {
				++$counts[ $labels[ $kind ] ];
			}
			$reasons = array();
			if ( 'file' === $kind || 'directory' === $kind ) {
				if ( 'Windows' !== PHP_OS_FAMILY && ( $mode & 0002 ) ) {
					++$counts['world_writable_paths'];
					$reasons[] = 'world_write';}
				if ( 'Windows' !== PHP_OS_FAMILY && ( $mode & 0020 ) ) {
					++$counts['group_writable_paths'];
					$reasons[] = 'group_write';}
				if ( $flags & self::FLAG_OWNER_DIFF ) {
					++$counts['owner_differences'];
					$reasons[] = 'owner_difference';}
				if ( $flags & self::FLAG_GROUP_DIFF ) {
					$reasons[] = 'group_difference';
				}
				if ( ! ( $flags & self::FLAG_READABLE ) ) {
					++$counts['paths_unreadable'];
					$reasons[] = 'unreadable';}
				if ( $flags & self::FLAG_WRITABLE ) {
					++$counts['paths_writable'];
				}
				if ( $flags & self::FLAG_OWNER_UNKNOWN ) {
					$reasons[] = 'owner_unknown';
				}
				if ( 'file' === $kind ) {
					if ( is_string( $digest ) ) {
						++$counts['survey_hashed'];
					} else {
						++$counts['survey_hash_unverified'];
						$reasons[] = 'hash_unverified';}
				}
			} else {
				$reasons[] = $kind;
			}
			if ( $reasons ) {
				++$issue_total;
				$issues[ $path ] = array( $kind, $mode, $reasons );}
		}
		uasort(
			$issues,
			static function ( $a, $b ) {
				$rank = static function ( $row ) {
					$r = $row[2];
					if ( in_array( 'world_write', $r, true ) ) {
						return 0;
					}if ( array_intersect( $r, array( 'unknown', 'unreadable', 'hash_unverified', 'symlink', 'special' ) ) ) {
						return 1;
					}return 2;
				};
				return $rank( $a ) <=> $rank( $b );
			}
		);
		$issues             = array_slice( $issues, 0, self::MAX_DETAILS, true );
		$inventory_complete = ! empty( $w['inventory_complete'] ) && 'complete' === $w['phase'];
		$complete           = $inventory_complete && 0 === $counts['survey_unverified'] && 0 === $counts['survey_hash_unverified'] && 0 === $counts['paths_unreadable'];
		$changes            = array();
		$change_counts      = array(
			'added'   => 0,
			'removed' => 0,
			'content' => 0,
			'mode'    => 0,
			'type'    => 0,
			'access'  => 0,
		);
		$change_total       = 0;
		$comparison         = 'no_baseline';
		$compatible         = is_string( $w['version'] ) && is_string( $w['locale'] ) && is_array( $baseline ) && ( $baseline['format'] ?? null ) === self::FORMAT && ( $baseline['version'] ?? null ) === $w['version'] && ( $baseline['locale'] ?? null ) === $w['locale'] && ( $baseline['root_identity'] ?? null ) === $w['root_identity'] && ( $baseline['scan_id'] ?? null ) !== $w['scan_id'] && ! empty( $baseline['complete'] ) && is_array( $baseline['records'] ?? null );
		if ( $compatible ) {
			$comparison = $complete ? 'complete' : 'partial';
			foreach ( $w['records'] as $path => $row ) {
				$old   = $baseline['records'][ $path ] ?? null;
				$types = array();
				if ( null === $old ) {
					if ( $inventory_complete ) {
						$types[] = 'added';
					}
				} elseif ( 'unknown' !== $row[0] && 'unknown' !== $old[0] ) {
					if ( $row[0] !== $old[0] ) {
						$types[] = 'type';
					} else {
						if ( is_string( $row[3] ) && is_string( $old[3] ) && ! hash_equals( $old[3], $row[3] ) ) {
							$types[] = 'content';
						}
						if ( null !== $row[1] && null !== $old[1] && $row[1] !== $old[1] ) {
							$types[] = 'mode';
						}
						if ( $row[2] !== $old[2] && ( $row[2] & 31 ) !== ( $old[2] & 31 ) ) {
							$types[] = 'access';
						}
					}
				}
				if ( $types ) {
					++$change_total;
					foreach ( $types as $t ) {
									++$change_counts[ $t ];
					}if ( count( $changes ) < self::MAX_DETAILS ) {
						$changes[ $path ] = $types;
					}
				}
			}
			if ( $inventory_complete ) {
				foreach ( $baseline['records'] as $path => $old ) {
					if ( ! isset( $w['records'][ $path ] ) ) {
						++$change_total;
						++$change_counts['removed'];
						if ( count( $changes ) < self::MAX_DETAILS ) {
									$changes[ $path ] = array( 'removed' );
						}
					}
				}
			}
		} elseif ( null !== $baseline ) {
			$comparison = 'incompatible';
		}
		// First complete snapshot becomes the reference. Never expose digests in UI.
		return array(
			'format'             => self::FORMAT,
			'scan_id'            => $w['scan_id'],
			'version'            => $w['version'],
			'locale'             => $w['locale'],
			'started_at'         => $w['started_at'],
			'completed_at'       => gmdate( 'Y-m-d H:i:s' ),
			'complete'           => $complete,
			'inventory_complete' => $inventory_complete,
			'reason'             => $w['reason'],
			'excluded'           => $w['excluded'],
			'counts'             => $counts,
			'issue_total'        => $issue_total,
			'issues'             => $issues,
			'comparison'         => $comparison,
			'baseline_at'        => $compatible ? $baseline['completed_at'] : null,
			'change_counts'      => $change_counts,
			'change_total'       => $change_total,
			'changes'            => $changes,
			'details_limited'    => $issue_total > count( $issues ) || $change_total > count( $changes ),
		);
	}
	/**
	 * Baseline.
	 *
	 * @param array $w W.
	 * @param array $report Report.
	 * @return array
	 */
	public static function baseline( array $w, array $report ): array {
		return array(
			'format'        => self::FORMAT,
			'scan_id'       => $w['scan_id'],
			'version'       => $w['version'],
			'locale'        => $w['locale'],
			'root_identity' => $w['root_identity'],
			'completed_at'  => $report['completed_at'],
			'complete'      => $report['complete'],
			'records'       => $w['records'],
		);
	}
	/**
	 * Finding.
	 *
	 * @param array $r R.
	 * @return Finding
	 */
	public static function finding( array $r ): Finding {
		$e                    = $r['counts'];
		$e['survey_complete'] = $r['complete'];
		if ( in_array( $r['comparison'], array( 'complete', 'partial' ), true ) ) {
			$e['survey_changes'] = $r['change_total'];
		}
		if ( 'Windows' === PHP_OS_FAMILY ) {
			unset( $e['world_writable_paths'], $e['group_writable_paths'] );
			if ( ! $e['paths_unreadable'] && empty( $e['survey_changes'] ) ) {
				return new Finding( 'core.audit_permissions', 'not_verified', 'core_audit_permission_windows', 'core_filesystem_survey', 'site', 'limited', $e );
			}
		}
		$warning = ( $e['world_writable_paths'] ?? 0 ) > 0 || $e['paths_unreadable'] > 0 || ( $e['survey_changes'] ?? 0 ) > 0;
		return new Finding( 'core.audit_permissions', $warning ? 'warning' : ( $r['complete'] ? 'information' : 'not_verified' ), $warning ? 'core_audit_survey_attention' : ( $r['complete'] ? 'core_audit_survey_observed' : 'core_audit_survey_partial' ), 'core_filesystem_survey', 'site', 'limited', $e );
	}
}
