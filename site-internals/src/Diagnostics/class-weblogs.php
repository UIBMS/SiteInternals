<?php
/**
 * Site-only web log summaries. No paths or raw records leave this class.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

use UIBMS\WPInternals\Support\MonitoringPolicy;

require_once dirname( __DIR__ ) . '/Support/class-monitoringpolicy.php';

use UIBMS\WPInternals\Support\RequestInput;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-nativeprobe.php';

/** Read a bounded tail of known site logs on the Web Server page only. */
final class WebLogs {
	/**
	 * Only use local regular files. Reject stream wrappers and relative paths.
	 *
	 * @param mixed $path Local file path.
	 */
	public static function local( $path ): bool {
		return function_exists( 'is_link' ) && function_exists( 'is_file' ) && function_exists( 'is_readable' )
			&& is_string( $path ) && '' !== $path && false === strpos( $path, "\0" )
			&& ( '/' === $path[0] || preg_match( '~^[A-Za-z]:[\\\\/]~', $path ) )
			&& ! preg_match( '~^[/\\\\]{2}~', $path )
			&& NativeProbe::attempt( static fn() => ! is_link( $path ) && is_file( $path ) && is_readable( $path ) );
	}

	/** Discover only an exact site name in a protected hosting log directory. */
	private static function paths(): array {
		$paths = array(
			'access' => array(),
			'error'  => array(),
		);
		foreach ( array( 'access', 'error' ) as $type ) {
			$key = 'UIBMS_WS_' . strtoupper( $type ) . '_LOG';
			if ( defined( $key ) ) {
				$paths[ $type ][] = constant( $key );
			}
		}
		foreach ( array( 'realpath', 'fileowner', 'filegroup', 'fileperms' ) as $required ) {
			if ( ! function_exists( $required ) ) {
				return $paths;
			}
		}
		$root = RequestInput::server( 'DOCUMENT_ROOT', '' );
		$host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
		if ( ! is_string( $root ) || ! $root || ! preg_match( '/^[a-z0-9][a-z0-9.-]+[a-z0-9]$/D', $host ) || false !== strpos( $host, '..' ) ) {
			return $paths;
		}
		$dir = NativeProbe::attempt( static fn() => realpath( $root ) );
		if ( function_exists( 'posix_geteuid' ) && function_exists( 'posix_getegid' ) ) {
			$uid = posix_geteuid();
			$gid = posix_getegid();
		} elseif ( '/home/' . $host . '/public_html' === $dir ) {
			// Without POSIX require a domain-bound home and matching account ownership.
			$uid = NativeProbe::attempt( static fn() => fileowner( dirname( $dir ) ) );
			$gid = NativeProbe::attempt( static fn() => filegroup( dirname( $dir ) ) );
		} else {
			return $paths;
		}
		if ( ! $dir || ! $uid || ! $gid || ! NativeProbe::attempt(
			static fn() => fileowner( $dir ) === $uid && filegroup( $dir ) === $gid && realpath( ABSPATH ) === $dir
		) ) {
			return $paths;
		}
		foreach ( array( '/var/log/virtualmin', '/usr/local/apache/domlogs', '/var/www/vhosts/system/' . $host . '/logs' ) as $base ) {
			$mode = NativeProbe::attempt( static fn() => fileperms( $base ) );
			if ( false === $mode || ( $mode & 0022 )
				|| ! NativeProbe::attempt( static fn() => realpath( $base ) === $base && 0 === fileowner( $base ) ) ) {
				continue;
			}
			$names = array(
				'access' => array( $host . '_site_internals.log', $host . '_access_log', $host ),
				'error'  => array( $host . '_error_log' ),
			);
			if ( '/usr/local/apache/domlogs' === $base ) {
				$names['access'][] = $host . '-ssl_log';
			}
			if ( 0 === strpos( $base, '/var/www/vhosts/' ) ) {
				$names = array(
					'access' => array( 'access_ssl_log', 'access_log' ),
					'error'  => array( 'error_log' ),
				);
			}
			foreach ( $names as $type => $files ) {
				foreach ( $files as $file ) {
					$path = $base . '/' . $file;
					if ( defined( 'UIBMS_WS_' . strtoupper( $type ) . '_LOG' ) ) {
						break;
					}
					if ( self::local( $path ) && NativeProbe::attempt( static fn() => filegroup( $path ) ) === $gid ) {
						$paths[ $type ][] = $path;
						if ( 'access' === $type && in_array( $file, array( $host, 'access_ssl_log' ), true ) ) {
							break;
						}
					}
				}
			}
		}
		return $paths;
	}

	/**
	 * Read a bounded region from a local regular file, checking the opened descriptor.
	 *
	 * @param string $path   Trusted local path.
	 * @param int    $offset Start of snapshot.
	 * @param int    $length Maximum number of bytes.
	 * @return string|false
	 */
	public static function read_bytes( string $path, int $offset, int $length ) {
		if ( $offset < 0 || $length < 1 || $length > 4194304 || ! self::local( $path ) || ! function_exists( 'file_get_contents' ) ) {
			return false;
		}
		return NativeProbe::attempt(
			static function () use ( $path, $offset, $length ) {
				$before = lstat( $path );
				if ( ! $before || 0100000 !== ( $before['mode'] & 0170000 ) ) {
					return false;
				}
				$file   = new \SplFileObject( $path, 'rb' );
				$opened = $file->fstat();
				if ( ! $opened || $before['dev'] !== $opened['dev'] || $before['ino'] !== $opened['ino']
					|| $before['gid'] !== $opened['gid'] || 0100000 !== ( $opened['mode'] & 0170000 )
					|| ( $offset && 0 !== $file->fseek( $offset ) ) ) {
					return false;
				}
				$data = $file->fread( $length );
				clearstatcache( true, $path );
				$after = lstat( $path );
				return $after && $after['dev'] === $opened['dev'] && $after['ino'] === $opened['ino']
					&& $after['gid'] === $opened['gid'] && 0100000 === ( $after['mode'] & 0170000 ) ? $data : false;
			}
		);
	}

	/**
	 * Read backwards by bounded blocks, preserving complete lines across rename rotation.
	 *
	 * @param string $path  Local file path.
	 * @param int    $limit Maximum bytes across both files.
	 */
	private static function lines( string $path, int $limit ): array {
		$text = '';
		$cut  = false;
		foreach ( array( $path, $path . '.1' ) as $file ) {
			if ( ! self::local( $file ) ) {
				if ( $file === $path || NativeProbe::attempt( static fn() => is_file( $file ) ) || NativeProbe::attempt( static fn() => is_link( $file ) ) ) {
					$cut = true;
				}
				break;
			}
			if ( $file !== $path ) {
				$group = NativeProbe::attempt( static fn() => filegroup( $path ) );
				if ( false === $group || NativeProbe::attempt( static fn() => filegroup( $file ) ) !== $group ) {
					$cut = true;
					break;
				}
			}
			$size = NativeProbe::attempt( static fn() => filesize( $file ) );
			if ( false === $size || $size < 0 ) {
				$cut = true;
				break;
			}
			if ( ! $size ) {
				continue;
			}
			$offset = max( 0, $size - $limit );
			// Snapshot only the known bytes. Do not mix two files if rotation occurs during a read.
			$length = $size - $offset;
			$inode  = function_exists( 'fileinode' ) ? NativeProbe::attempt( static fn() => fileinode( $file ) ) : false;
			$chunk  = self::read_bytes( $file, $offset, $length );
			clearstatcache( true, $file );
			if ( false === $chunk || strlen( $chunk ) !== $length || ! self::local( $file )
				|| ( false !== $inode && NativeProbe::attempt( static fn() => fileinode( $file ) ) !== $inode ) ) {
				return array( '', true );
			}
			$limit -= strlen( $chunk );
			if ( $offset ) {
				$cut   = true;
				$pos   = strpos( $chunk, "\n" );
				$chunk = false === $pos ? '' : substr( $chunk, $pos + 1 );
			}
			$end = strrpos( $chunk, "\n" );
			if ( false !== $end ) {
				$text = substr( $chunk, 0, $end + 1 ) . $text;
			}
			if ( $limit <= 0 ) {
				$cut = true;
				break;
			}
		}
		return array( $text, $cut );
	}

	/**
	 * JSON, common/combined and IIS W3C with an explicit field header.
	 *
	 * @param string $line   Single complete log record.
	 * @param array  $fields Field order from the W3C header.
	 */
	private static function record( string $line, array $fields ): ?array {
		if ( '{' === $line[0] ) {
			$v = json_decode( $line, true, 6 );
			if ( ! is_array( $v ) ) {
				return null;
			}
			$date = $v['time'] ?? $v['time_iso8601'] ?? $v['time_local'] ?? '';
			if ( ! is_string( $date ) || ! preg_match( '~^(?:\d{4}-\d\d-\d\d[T ]\d\d:\d\d:\d\d(?:\.\d+)?(?:Z|[+-]\d\d:?\d\d)|\d\d/[A-Za-z]{3}/\d{4}:\d\d:\d\d:\d\d [+-]\d{4})$~D', $date ) ) {
				return null;
			}
			$time     = strtotime( $date );
			$status   = $v['status'] ?? null;
			$bytes    = $v['body_bytes_sent'] ?? $v['bytes_sent'] ?? null;
			$duration = $v['request_time'] ?? null;
			$upstream = $v['upstream_status'] ?? null;
			$up_time  = $v['upstream_time'] ?? $v['upstream_response_time'] ?? null;
			$cache    = $v['cache_status'] ?? $v['upstream_cache_status'] ?? '';
		} elseif ( preg_match( '~^\S+ \S+ \S+ \[([0-9]{2}/[A-Za-z]{3}/[0-9]{4}:[0-9:]{8} [+-][0-9]{4})\] ".*?" ([1-5][0-9]{2}) (\d+|-)(?: |$)~D', $line, $m ) ) {
			$time   = strtotime( $m[1] );
			$status = $m[2];
			$bytes  = '-' === $m[3] ? 0 : $m[3];
		} elseif ( $fields ) {
			$cols = preg_split( '/[ \t]+/', $line, 129 );
			if ( count( $cols ) !== count( $fields ) ) {
				return null;
			}
			$v = array_combine( $fields, $cols );
			if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $v['date'] ?? '' ) || ! preg_match( '/^\d{2}:\d{2}:\d{2}$/D', $v['time'] ?? '' ) ) {
				return null;
			}
			$time     = strtotime( $v['date'] . ' ' . $v['time'] . ' UTC' );
			$status   = $v['sc-status'] ?? null;
			$bytes    = $v['sc-bytes'] ?? null;
			$duration = is_numeric( $v['time-taken'] ?? null ) ? $v['time-taken'] / 1000 : null;
		} else {
			return null;
		}
		if ( ! $time || ! is_scalar( $status ) || ! preg_match( '/^[1-5][0-9]{2}$/D', (string) $status ) ) {
			return null;
		}
		return array( $time, (int) $status, $bytes, $duration ?? null, $cache ?? '', $upstream ?? null, $up_time ?? null );
	}

	/**
	 * Aggregate only the current 15-minute window. Return no estimates for truncated windows.
	 *
	 * @param string $text Bounded log buffer.
	 * @param int    $now  End of the observation window as a Unix timestamp.
	 * @param bool   $cut  Whether older bytes were omitted.
	 */
	public static function access( string $text, int $now, bool $cut ): array {
		$stats    = array_fill_keys( array( 'requests', '2xx', '3xx', '4xx', '5xx', '404', '403', '429', '500', '502', '503', '504', 'bytes' ), 0 );
		$times    = array();
		$fields   = array();
		$known    = array(
			'HIT'         => 'hits',
			'MISS'        => 'misses',
			'BYPASS'      => 'bypass',
			'EXPIRED'     => 'expired',
			'STALE'       => 'stale',
			'REVALIDATED' => 'revalidated',
			'UPDATING'    => 'updating',
		);
		$cache    = array_fill_keys( array_values( $known ), 0 );
		$backend  = array(
			'upstream_requests' => 0,
			'upstream_5xx'      => 0,
			'multiple_attempts' => 0,
		);
		$up_count = 0;
		$up_total = 0.0;
		$seen     = false;
		$lines    = 0;
		foreach ( self::records( $text ) as $line ) {
			if ( ++$lines > 30000 || strlen( $line ) > 65536 ) {
				return array();
			}
			if ( 0 === strpos( $line, '#Fields: ' ) ) {
				$fields = preg_split( '/[ \t]+/', trim( substr( $line, 9 ) ), 129 );
				if ( count( $fields ) > 128 || count( $fields ) !== count( array_unique( $fields ) ) ) {
					return array();
				}
				if ( array_diff( array( 'date', 'time', 'sc-status' ), $fields ) ) {
					return array();
				}
				continue;
			}
			if ( '#' === $line[0] ) {
				continue;
			}
			$row = self::record( $line, $fields );
			if ( ! $row ) {
				return array();
			}
			list( $ts, $status, $bytes, $duration, $state, $upstream, $up_time ) = $row;
			$seen = $seen || $ts <= $now;
			if ( $ts <= $now - 900 ) {
				$cut = false;
				continue;
			}
			if ( $ts > $now ) {
				continue;
			}
			++$stats['requests'];
			$class          = intdiv( $status, 100 ) . 'xx';
			$stats[ $class ] = ( $stats[ $class ] ?? 0 ) + 1;
			if ( isset( $stats[ $status ] ) ) {
				++$stats[ $status ];
			}
			if ( ! is_numeric( $bytes ) || $bytes < 0 || ! is_finite( (float) $bytes ) ) {
				unset( $stats['bytes'] );
			} elseif ( isset( $stats['bytes'] ) ) {
				$stats['bytes'] += (int) $bytes;
			}
			if ( is_numeric( $duration ) && $duration >= 0 && $duration < 86400 ) {
				$times[] = 1000 * $duration;
			}
			if ( is_string( $state ) ) {
				$state = strtoupper( $state );
				if ( isset( $known[ $state ] ) ) {
					++$cache[ $known[ $state ] ];
				}
			}
			if ( is_scalar( $upstream ) && preg_match( '/^[1-5]\d\d(?:\s*[:,]\s*[1-5]\d\d)*$/D', (string) $upstream ) ) {
				++$backend['upstream_requests'];
				if ( preg_match( '/5\d\d$/D', (string) $upstream ) ) {
					++$backend['upstream_5xx'];
				}
				if ( preg_match( '/[:,]/', (string) $upstream ) ) {
					++$backend['multiple_attempts'];
				}
			}
			if ( is_numeric( $up_time ) && $up_time >= 0 && $up_time < 86400 ) {
				$up_total += 1000 * $up_time;
				++$up_count;
			}
		}
		if ( $cut || ! $seen ) {
			return array();
		}
		$n = count( $times );
		if ( $n && $n === $stats['requests'] ) {
			sort( $times, SORT_NUMERIC );
			$stats['mean_ms']   = round( array_sum( $times ) / $n, 2 );
			$stats['median_ms'] = round( ( $times[ intdiv( $n - 1, 2 ) ] + $times[ intdiv( $n, 2 ) ] ) / 2, 2 );
			$stats['p95_ms']    = round( $times[ (int) ceil( $n * .95 ) - 1 ], 2 );
			$stats['p99_ms']    = round( $times[ (int) ceil( $n * .99 ) - 1 ], 2 );
			$stats['slow']      = 0;
			foreach ( $times as $ms ) {
				if ( $ms > MonitoringPolicy::SLOW_MS ) {
					++$stats['slow'];
				}
			}
		}
		if ( $backend['upstream_requests'] ) {
			$stats += $backend;
		}
		if ( $up_count ) {
			$stats['upstream_timed'] = $up_count;
			$stats['upstream_ms']    = round( $up_total / $up_count, 2 );
		}
		return array_sum( $cache ) ? $stats + $cache : $stats;
	}

	/**
	 * Limit memory even on malformed files with many short records.
	 *
	 * @param string $text Bounded log buffer.
	 */
	private static function records( string $text ): \Generator {
		$pos  = 0;
		$size = strlen( $text );
		while ( $pos < $size ) {
			$end = strpos( $text, "\n", $pos );
			if ( false === $end ) {
				break;
			}
			$line = trim( substr( $text, $pos, $end - $pos ) );
			$pos  = $end + 1;
			if ( '' !== $line ) {
				yield $line;
			}
		}
	}

	/**
	 * Count timestamped error entries without returning messages or identifiers.
	 *
	 * @param string $text Bounded log buffer.
	 * @param int    $now  End of the observation window as a Unix timestamp.
	 * @param bool   $cut  Whether older bytes were omitted.
	 */
	public static function errors( string $text, int $now, bool $cut ): array {
		$out  = array_fill_keys( array( 'critical', 'errors', 'warnings', 'permission', 'timeouts', 'upstream_errors', 'upstream_timeouts', 'refused', 'resets', 'invalid_headers' ), 0 );
		$seen = false;
		$zone = defined( 'UIBMS_WS_LOG_TIMEZONE' ) ? UIBMS_WS_LOG_TIMEZONE : 'UTC';
		if ( ! is_string( $zone ) || '' === $zone || strlen( $zone ) > 128 || false !== strpos( $zone, "\0" ) ) {
			return array();
		}
		try {
			$zone = new \DateTimeZone( $zone );
		} catch ( \Throwable $exception ) {
			return array();
		}
		foreach ( self::records( $text ) as $line ) {
			if ( ! preg_match( '~^\[?([0-9]{4}[-/][0-9]{2}[-/][0-9]{2} [0-9:]{8}|[A-Za-z]{3} [A-Za-z]{3} +\d+ [0-9:]{8}(?:\.\d+)? \d{4})(?:\.\d+)?\]? +\[(?:[\w-]+:)?(\w+)\]~', $line, $m ) ) {
				continue;
			}
			$ts   = ( new \DateTimeImmutable( $m[1], $zone ) )->getTimestamp();
			$seen = $seen || $ts <= $now;
			if ( $ts <= $now - 900 ) {
				$cut = false;
				continue;
			}
			if ( $ts > $now ) {
				continue;
			}
			$level = strtolower( $m[2] );
			if ( in_array( $level, array( 'crit', 'critical', 'alert', 'emerg', 'fatal' ), true ) ) {
				++$out['critical'];
			} elseif ( 'error' === $level ) {
				++$out['errors'];
			} elseif ( in_array( $level, array( 'warn', 'warning' ), true ) ) {
				++$out['warnings'];
			}
			// Limit classification to the message before request and client context.
			$message = preg_split( '/, (?:client|server|request|host|referrer):|\b(?:GET|POST|PUT|DELETE|HEAD|PATCH) \//i', substr( $line, 0, 2048 ), 2 )[0];
			if ( preg_match( '/\bupstream\b|proxy_fcgi|AH0(?:100[1-9]|1067|1075|1102|1103)\b/i', $message ) ) {
				++$out['upstream_errors'];
				if ( preg_match( '/timed out|timeout/i', $message ) ) {
					++$out['upstream_timeouts'];
				}
			}
			if ( preg_match( '/connection refused/i', $message ) ) {
				++$out['refused'];
			}
			if ( preg_match( '/connection reset|prematurely closed/i', $message ) ) {
				++$out['resets'];
			}
			if ( preg_match( '/invalid header|too big header|malformed header/i', $message ) ) {
				++$out['invalid_headers'];
			}
			if ( preg_match( '/permission denied|access denied/i', $message ) ) {
				++$out['permission'];
			}
			if ( preg_match( '/timed out|timeout/i', $message ) ) {
				++$out['timeouts'];
			}
		}
		return $seen && ! $cut ? $out : array();
	}

	/**
	 * Pick one source per type. Do not double-count mirrored access logs.
	 *
	 * @param array $notes Availability messages keyed by source.
	 */
	public static function read( array &$notes ): array {
		if ( is_multisite() ) {
			return array();
		}
		$site = array();
		if ( ! function_exists( 'filesize' ) || ! function_exists( 'file_get_contents' ) || ! function_exists( 'clearstatcache' ) ) {
			$notes['access'] = __( 'Local file reads restricted', 'site-internals' );
			$notes['error']  = $notes['access'];
			return $site;
		}
		foreach ( self::paths() as $type => $candidates ) {
			if ( ! $candidates ) {
				$notes[ $type ] = __( 'No verified readable site log', 'site-internals' );
			}
			foreach ( $candidates as $path ) {
				if ( ! self::local( $path ) ) {
					$notes[ $type ] = __( 'File missing or unreadable', 'site-internals' );
					continue;
				}
				try {
					list( $text, $cut ) = self::lines( $path, 'access' === $type ? 4194304 : 524288 );
					$result             = self::$type( $text, time(), $cut );
				} catch ( \Throwable $exception ) {
					$result = array();
				}
				if ( $result ) {
					$site += $result;
					unset( $notes[ $type ] );
					break;
				}
				$notes[ $type ] = __( 'Incomplete window or unrecognized log', 'site-internals' );
			}
		}
		return $site;
	}
}
