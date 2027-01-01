<?php
/**
 * Reversible, owner-only permissions for eligible Nginx installations.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Security;

use UIBMS\WPInternals\Support\ContentLayout;

require_once dirname( __DIR__ ) . '/Support/class-contentlayout.php';

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Stage and reverse owner-only file permission changes. */
final class SensitivePermissions {
	const HOOK = 'uibms_wpi_sensitive_permissions';

	/**
	 * Original modes and identities in change order.
	 *
	 * @var array
	 */
	private $undo = array();
	/**
	 * Whether verification has been scheduled.
	 *
	 * @var bool
	 */
	private $scheduled = false;
	/**
	 * Whether to cancel monitoring on commit.
	 *
	 * @var bool
	 */
	private $stop = false;

	/**
	 * Only inspect the two WordPress configuration roots, never traverse links.
	 *
	 * @param bool $restoring Whether to inspect files for restoration.
	 */
	private static function inventory( bool $restoring = false ): ?array {
		$base = realpath( ABSPATH );
		if ( ! $base || '/' !== DIRECTORY_SEPARATOR || null === ContentLayout::directory() ) {
			return null;
		}
		$out = array();
		foreach ( array( $base, ContentLayout::directory() ) as $dir ) {
			clearstatcache( true, $dir );
			if ( realpath( $dir ) !== $dir || ! is_dir( $dir ) || ( fileperms( $dir ) & 0002 ) ) {
				return null;
			}
			$handle = @opendir( $dir );
			if ( ! $handle ) {
				return null;
			}
			try {
				$count = 0;
				while ( false !== ( $name = readdir( $handle ) ) ) {
					if ( ++$count > 2048 ) {
						return null;
					}
					$vcs = preg_match( '/\A\.(git|svn|hg)\z/i', $name );
					if ( ! $vcs && ! preg_match( '/\A(?:\.env(?:\.[a-z0-9_-]+)*|\.htpasswd|wp-config\.php(?:\.[a-z0-9_-]+)*|wp-config(?:\.[a-z0-9_-]+)*\.(?:bak|old|save|sql|zip|tar|gz)|debug\.log(?:\.[a-z0-9_-]+)*)\z/i', $name ) ) {
						continue;
					}
					$path = $dir . '/' . $name;
					$info = self::snapshot( $path );
					if ( ! $info || (bool) $vcs !== $info['dir'] ) {
						if ( $restoring ) {
							continue;
						}
						return null;
					}
					if ( count( $out ) >= 64 ) {
						return null;
					}
					$out[ $path ] = $info;
				}
			} finally {
				closedir( $handle );
			}
		}
		ksort( $out, SORT_STRING );
		return $out;
	}

	/**
	 * Metadata only. File contents are never fetched, copied or stored.
	 *
	 * @param string $path Local filesystem path.
	 */
	private static function snapshot( string $path ): ?array {
		clearstatcache( true, $path );
		$s = @lstat( $path );
		if ( ! $s || realpath( $path ) !== $path || ( $s['mode'] & 07000 ) ) {
			return null;
		}
		$type = $s['mode'] & 0170000;
		if ( 0040000 !== $type && ( 0100000 !== $type || 1 !== $s['nlink'] ) ) {
			return null;
		}
		return array(
			'dev'  => $s['dev'],
			'ino'  => $s['ino'],
			'uid'  => $s['uid'],
			'gid'  => $s['gid'],
			'dir'  => 0040000 === $type,
			'mode' => $s['mode'] & 0777,
		);
	}

	/**
	 * Accept only the exact prior identity and expected current mode.
	 *
	 * @param string $path   Local filesystem path.
	 * @param array  $before Expected file identity and mode.
	 * @param int    $mode   Requested permission bits.
	 */
	private function change( string $path, array $before, int $mode ): bool {
		$after         = $before;
		$after['mode'] = $mode;
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- The permission probe requires a local mode change on the exact verified inode. Remote filesystem transports cannot establish local access.
		if ( self::snapshot( $path ) !== $before || ! @chmod( $path, $mode ) ) {
			return false;
		}
		$this->undo[] = array( $path, $after, $before );
		return self::snapshot( $path ) === $after && is_readable( $path );
	}

	/**
	 * Bind original modes to a path digest and filesystem identity, never to a user path.
	 *
	 * @param string $path Local filesystem path.
	 */
	private static function key( string $path ): string {
		return hash( 'sha256', $path );
	}

	/**
	 * Check that the protected files retain the expected permissions.
	 *
	 * @param array $record Recorded ownership and verification metadata.
	 */
	public static function intact( array $record ): bool {
		$list = self::inventory();
		if ( null === $list ) {
			return false;
		}
		foreach ( $list as $path => $info ) {
			if ( $info['uid'] !== ( $record['owner'] ?? null ) || ( $info['mode'] & 0077 ) || ! is_readable( $path ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Build the complete plan before changing the first file.
	 *
	 * @param int   $owner Expected file owner ID.
	 * @param array $state Current security policy.
	 */
	public function protect( int $owner, array &$state ): bool {
		$list = self::inventory();
		if ( null === $list || ! function_exists( 'chmod' ) ) {
			return false;
		}
		$previous = $state['sensitive_modes']['files'] ?? array();
		$files    = array();
		$changes  = array();
		foreach ( $list as $path => $info ) {
			$key      = self::key( $path );
			$required = $info['dir'] ? 0500 : 0400;
			if ( $owner !== $info['uid'] || ( $info['mode'] & $required ) !== $required || ! is_readable( $path ) ) {
				return false;
			}
			if ( isset( $previous[ $key ] ) ) {
				$expected          = $previous[ $key ];
				$expected['mode'] &= 0700;
				if ( $info !== $expected ) {
					// Never take over an external edit to a managed inode.
					if ( $info['ino'] === $expected['ino'] && $info['dev'] === $expected['dev'] ) {
						return false;
					}
				} else {
					$files[ $key ] = $previous[ $key ];
					continue;
				}
			}
			if ( ! ( $info['mode'] & 0077 ) ) {
				continue;
			}
			// A server may require access to its authentication database.
			if ( '.htpasswd' === strtolower( basename( $path ) ) || ( $info['mode'] & 0002 ) ) {
				return false;
			}
			$files[ $key ]    = $info;
			$changes[ $path ] = $info;
		}
		foreach ( $changes as $path => $info ) {
			if ( ! $this->change( $path, $info, $info['mode'] & 0700 ) ) {
				return false;
			}
		}
		$state['sensitive_modes'] = array(
			'owner' => $owner,
			'files' => $files,
		);
		return self::intact( $state['sensitive_modes'] );
	}

	/**
	 * Changes made by other tools, replacements and missing files are left alone.
	 *
	 * @param array $record Recorded ownership and verification metadata.
	 */
	public function restore( array $record ): bool {
		$list = self::inventory( true );
		if ( null === $list ) {
			return false;
		}
		foreach ( $list as $path => $current ) {
			$old = $record['files'][ self::key( $path ) ] ?? null;
			if ( ! is_array( $old ) || ! is_int( $old['mode'] ?? null ) || $old['mode'] < 0 ||
				$old['mode'] > 0777 || ( $old['mode'] & 0002 ) || $current['uid'] !== $record['owner'] ) {
				continue;
			}
			$expected          = $old;
			$expected['mode'] &= 0700;
			if ( $current === $expected && ! $this->change( $path, $current, $old['mode'] ) ) {
				return false;
			}
		}
		$this->stop = true;
		return true;
	}

	/**
	 * Initialize the reversible permissions transaction.
	 */
	public function __construct() {
		register_shutdown_function( array( $this, 'rollback' ) );
	}

	/**
	 * Schedule the deferred permissions verification.
	 */
	public function schedule(): bool {
		if ( wp_next_scheduled( self::HOOK ) ) {
			return true;
		}
		$this->scheduled = (bool) wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', self::HOOK );
		return $this->scheduled;
	}

	/**
	 * Finalize the staged changes after the settings write succeeds.
	 */
	public function commit(): void {
		if ( $this->stop ) {
			wp_clear_scheduled_hook( self::HOOK );
		}
		$this->scheduled = false;
		$this->undo      = array();
	}

	/**
	 * Revert staged changes that still match the recorded identity.
	 */
	public function rollback(): bool {
		$ok = true;
		foreach ( array_reverse( $this->undo ) as list( $path, $after, $before ) ) {
			$current = self::snapshot( $path );
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Restore only the original local mode after confirming the same inode and current permissions.
			if ( $current !== $before && ( $current !== $after || ! @chmod( $path, $before['mode'] ) || self::snapshot( $path ) !== $before ) ) {
				$ok = false;
			}
		}
		if ( $this->scheduled ) {
			wp_clear_scheduled_hook( self::HOOK );
			$this->scheduled = false;
		}
		if ( $ok ) {
			$this->undo = array();
		}
		return $ok;
	}

	/** Repair missing or overdue timers only while this site still owns the guard. */
	public static function catch_up(): void {
		$due = wp_next_scheduled( self::HOOK );
		if ( $due && $due > time() ) {
			return;
		}
		self::refresh();
		Policy::locked(
			'settings',
			static function () {
				$state = Policy::confirmed();
				if ( ! isset( $state['sensitive_modes'] ) || ! Policy::valid( $state ) ) {
					return;
				}
				$due = wp_next_scheduled( self::HOOK );
				if ( ! $due || $due <= time() ) {
					if ( wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', self::HOOK ) && $due ) {
						wp_unschedule_event( $due, self::HOOK );
					}
				}
			}
		);
	}

	/** Cover newly created files without a frontend scan or recurring HTTP probes. */
	public static function refresh(): void {
		if ( Policy::bypass() || is_multisite() ) {
			return;
		}
		Policy::locked(
			'settings',
			static function () {
				$old = Policy::confirmed();
				if ( ! isset( $old['sensitive_modes'] ) || ! Policy::valid( $old ) || 'nginx' !== ( $old['provider'] ?? '' ) ) {
					return;
				}
				$next = $old;
				$job  = new self();
				try {
					if ( $job->protect( $old['sensitive_modes']['owner'], $next )
						&& ( $old === $next || Policy::write( Policy::OPTION, $next, true ) ) ) {
						$job->commit();
					}
				} finally {
					$job->rollback();
				}
			}
		);
	}
}
