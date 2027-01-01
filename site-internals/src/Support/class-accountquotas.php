<?php
/**
 * Local account storage evidence for explicit infrastructure scans.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Support;

defined( 'ABSPATH' ) || exit;

/** Keep usage and limits paired with their source. */
final class AccountQuotas {
	/** Provider order, strongest evidence first. */
	private const PROVIDERS = array( 'linux', 'cpanel' );

	/**
	 * Validate one complete quota snapshot. Zero usage is valid.
	 *
	 * @param array  $values Used, hard limit and remaining, in bytes then inodes.
	 * @param int    $stamp  Source time in seconds.
	 * @param string $source Registered provider.
	 */
	public static function normalize( array $values, int $stamp, string $source ): array {
		if ( ! in_array( $source, self::PROVIDERS, true ) || array_keys( $values ) !== range( 0, 5 ) ) {
			return array();
		}
		foreach ( $values as $number ) {
			if ( ! is_int( $number ) || $number < 0 ) {
				return array();
			}
		}
		$now = time();
		if ( $stamp > $now || $stamp < $now - DAY_IN_SECONDS ) {
			return array( 'reason' => 'stale' );
		}
		$result = array(
			'source' => $source,
			'time'   => $stamp,
		);
		foreach ( array( 'disk', 'inodes' ) as $index => $key ) {
			list( $used, $limit, $free ) = array_slice( $values, 3 * $index, 3 );
			if ( ! $limit || $limit - $used !== $free ) {
				return array();
			}
			$result[ $key ] = array(
				'state'   => 'cpanel' === $source ? 'provisional' : 'reported',
				'used'    => $used,
				'limit'   => $limit,
				'free'    => $free,
				'percent' => round( 100.0 * $used / $limit, 2 ),
			);
		}
		return $result;
	}

	/**
	 * Reject unknown cPanel formats and object-shaped data arrays.
	 *
	 * @param string $json  Bounded quota cache.
	 * @param int    $stamp File modification time.
	 */
	public static function decode( string $json, int $stamp ): array {
		$row = (array) json_decode( $json, false, 4 );
		if ( '2.5' !== ( $row['VERSION'] ?? null ) || ! is_array( $row['data'] ?? null ) ) {
			return array();
		}
		return self::normalize( $row['data'], $stamp, 'cpanel' );
	}

	/**
	 * Read one fixed file under the effective account home.
	 *
	 * @param string $home Verified canonical directory.
	 * @param string $name POSIX account.
	 * @param int    $uid  Effective UID.
	 */
	private static function cache( string $home, string $name, int $uid ): array {
		if ( ! preg_match( '/\A[a-zA-Z0-9_-]+\z/', $name ) ) {
			return array();
		}
		$path = $home . '/.cpanel/datastore/_Cpanel::Quota.pm__' . $name;
		if ( realpath( $path ) !== $path || ! is_file( $path ) || ! is_readable( $path ) ) {
			return array();
		}
		$info = new \SplFileInfo( $path );
		if ( $info->getOwner() !== $uid || $info->getSize() > 4096 ) {
			return array();
		}
		$file = $info->openFile( 'rb' );
		$stat = $file->fstat();
		if ( ! $stat || $stat['uid'] !== $uid || 1 !== $stat['nlink'] || $stat['ino'] !== $info->getInode() ||
			0100000 !== ( $stat['mode'] & 0170000 ) || $stat['size'] > 4096 || $stat['size'] < 1 ) {
			return array();
		}
		$data = $file->fread( 4097 );
		$end  = $file->fstat();
		if ( ! is_string( $data ) || strlen( $data ) !== $stat['size'] || ! $end ||
			$end['mtime'] !== $stat['mtime'] || $end['size'] !== $stat['size'] ) {
			return array();
		}
		return self::decode( $data, $stat['mtime'] );
	}

	/**
	 * Select a single consistent provider across sources or scan phases.
	 *
	 * @param array $first  First observation.
	 * @param array $second Second observation.
	 */
	public static function agree( array $first, array $second ): array {
		if ( ! isset( $first['disk'], $second['disk'] ) ) {
			return array( 'reason' => $second['reason'] ?? $first['reason'] ?? 'missing' );
		}
		foreach ( array( 'disk', 'inodes' ) as $key ) {
			if ( $first[ $key ]['limit'] !== $second[ $key ]['limit'] ) {
				return array( 'reason' => 'conflict' );
			}
		}
		return $second;
	}

	/**
	 * Convert a Linux user quota for one filesystem to bytes and inodes.
	 * Do not substitute a soft threshold for a hard limit.
	 *
	 * @param array $row Host adapter record in explicit units.
	 * @param int   $uid Effective account.
	 */
	public static function linux( array $row, int $uid ): array {
		if ( $uid < 1 || ( $row['uid'] ?? null ) !== $uid || ! is_int( $row['time'] ?? null ) ) {
			return array();
		}
		$values = array();
		foreach ( array( 'bytes', 'inodes' ) as $unit ) {
			$used  = $row[ $unit ]['used'] ?? null;
			$hard  = $row[ $unit ]['hard'] ?? null;
			$soft  = $row[ $unit ]['soft'] ?? 0;
			$grace = $row[ $unit ]['grace_until'] ?? 0;
			if ( ! is_int( $used ) || ! is_int( $hard ) || ! is_int( $soft ) || ! is_int( $grace ) ||
				$used < 0 || $hard < 1 || $used > $hard || $soft < 0 || $soft > $hard || $grace < 0 ) {
				return array();
			}
			$values[] = $used;
			$values[] = $hard;
			$values[] = $hard - $used;
		}
		$result = self::normalize( $values, $row['time'], 'linux' );
		if ( isset( $result['disk'] ) ) {
			foreach ( array(
				'bytes'  => 'disk',
				'inodes' => 'inodes',
			) as $unit => $key ) {
				$result[ $key ]['soft']        = $row[ $unit ]['soft'] ?? 0;
				$result[ $key ]['grace_until'] = $row[ $unit ]['grace_until'] ?? 0;
			}
		}
		return $result;
	}

	/** Called only by the permission-checked scan. No home or UID is stored. */
	public static function sample(): array {
		if ( 'Linux' !== PHP_OS_FAMILY || PHP_INT_SIZE < 8 || ! function_exists( 'posix_geteuid' ) ||
			! function_exists( 'posix_getpwuid' ) || ! function_exists( 'realpath' ) || ! function_exists( 'ini_get' ) || ini_get( 'open_basedir' ) ) {
			return array();
		}
		try {
			$uid  = posix_geteuid();
			$user = posix_getpwuid( $uid );
			$home = $user['dir'] ?? '';
			$root = realpath( ABSPATH );
			if ( ! $uid || ! $root || ! $home || '/' === $home || realpath( $home ) !== $home ||
				0 !== strpos( $root, $home . '/' ) || ( new \SplFileInfo( $home ) )->getOwner() !== $uid ) {
				return array();
			}
			$cache = self::cache( $home, $user['name'], $uid );
			/**
			 * Allow a host adapter to supply a UID-bound Linux user quota.
			 *
			 * @param array $record uid, time and bytes/inodes with used, hard, soft and grace_until.
			 * @param int   $uid    Effective non-root account.
			 */
			$row = apply_filters( 'uibms_site_internals_linux_user_quota', array(), $uid );
			if ( ! has_filter( 'uibms_site_internals_linux_user_quota' ) && has_filter( 'site_internals_linux_user_quota' ) ) {
				$row = apply_filters_deprecated( 'site_internals_linux_user_quota', array( array(), $uid ), '0.0.276', 'uibms_site_internals_linux_user_quota' );
			}
			$linux = is_array( $row ) ? self::linux( $row, $uid ) : array();
			if ( ! isset( $linux['disk'] ) ) {
				return $cache ? $cache : $linux;
			}
			return isset( $cache['disk'] ) ? self::agree( $cache, $linux ) : $linux;
		} catch ( \Throwable $error ) {
			return array();
		}
	}
}
