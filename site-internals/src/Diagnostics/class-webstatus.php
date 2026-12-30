<?php
/**
 * Administrator-initiated local status reads.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

use UIBMS\WPInternals\Support\MonitoringPolicy;

require_once dirname( __DIR__ ) . '/Support/class-monitoringpolicy.php';

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-nativeprobe.php';

/** No host, port or filesystem input from HTTP requests. */
final class WebStatus {

	/** Fixed loopback destinations. Only an integer deployment port can override the default. */
	private const LOOPBACK = array(
		'nginx'    => array( 8085, '/nginx_status' ),
		'angie'    => array( 80, '/nginx_status' ),
		'apache'   => array( 80, '/server-status?auto' ),
		'lighttpd' => array( 80, '/server-status?auto' ),
	);

	/**
	 * Fixed loopback paths or a deployment-provided status file.
	 *
	 * @param string $family Detected web server family.
	 * @param array  $notes  Availability messages keyed by source.
	 */
	public static function read( string $family, array &$notes ): string {
		$notes['status'] = __( 'Status source unavailable', 'site-internals' );
		if ( defined( 'UIBMS_WS_STATUS_FILE' ) || in_array( $family, array( 'litespeed', 'openlitespeed' ), true ) ) {
			foreach ( array( 'filemtime', 'file_get_contents', 'is_file', 'realpath' ) as $required ) {
				if ( ! function_exists( $required ) ) {
					$notes['status'] = __( 'Local status reads restricted', 'site-internals' );
					return '';
				}
			}
		}
		if ( defined( 'UIBMS_WS_STATUS_FILE' ) ) {
			$file = UIBMS_WS_STATUS_FILE;
			if ( WebLogs::local( $file ) && NativeProbe::attempt( static fn() => filemtime( $file ) ) >= time() - 120 ) {
				return (string) WebLogs::read_bytes( $file, 0, 65537 );
			}
			$notes['status'] = __( 'Status file stale or unreadable', 'site-internals' );
			return '';
		}
		if ( in_array( $family, array( 'litespeed', 'openlitespeed' ), true ) ) {
			return self::reports( $notes );
		}
		if ( ! isset( self::LOOPBACK[ $family ] ) ) {
			return '';
		}
		list( $default_port, $path ) = self::LOOPBACK[ $family ];
		$port                        = defined( 'UIBMS_WS_STATUS_PORT' ) ? UIBMS_WS_STATUS_PORT : $default_port;
		if ( ! is_int( $port ) || $port < 1 || $port > 65535 ) {
			return '';
		}
		$url = 'http://127.0.0.1:' . $port . $path;
		// Literal loopback only. No user URL, proxy, redirects, cookies or credentials.
		if ( ( defined( 'WP_PROXY_HOST' ) && WP_PROXY_HOST ) || ( defined( 'WP_HTTP_BLOCK_EXTERNAL' ) && WP_HTTP_BLOCK_EXTERNAL ) ) {
			$notes['status'] = __( 'Local requests disabled by proxy or HTTP policy', 'site-internals' );
			return '';
		}
		$response = wp_remote_get(
			$url,
			array(
				'timeout'             => 1,
				'redirection'         => 0,
				'limit_response_size' => 65537,
				'decompress'          => false,
				'headers'             => array( 'Accept-Encoding' => 'identity' ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return '';
		}
		$code = wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			if ( in_array( $code, array( 401, 403 ), true ) ) {
				$notes['status'] = __( 'Permission restricted', 'site-internals' );
			}
			return '';
		}
		$raw = wp_remote_retrieve_body( $response );
		return strlen( $raw ) <= 65536 && false === strpos( $raw, '<' ) ? $raw : '';
	}

	/**
	 * Read only worker-level counters. Omit tenant and application sections.
	 *
	 * @param array $notes Availability messages keyed by source.
	 */
	private static function reports( array &$notes ): string {
		$base = '/dev/shm/lsws/status/.rtreport';
		if ( ! NativeProbe::attempt( static fn() => is_file( $base ) ) ) {
			$base = '/tmp/lshttpd/.rtreport';
		}
		$notes['status'] = __( 'Worker reports missing, stale or restricted', 'site-internals' );
		$sums            = array();
		$workers         = 0;
		foreach ( range( 1, 33 ) as $worker ) {
			$file = $base . ( 1 === $worker ? '' : '.' . $worker );
			if ( ! NativeProbe::attempt( static fn() => is_file( $file ) ) ) {
				break;
			}
			if ( NativeProbe::attempt( static fn() => realpath( $file ) ) !== $file || $worker > 32 || ! WebLogs::local( $file ) || NativeProbe::attempt( static fn() => filemtime( $file ) ) < time() - 60 ) {
				return '';
			}
			$raw    = (string) WebLogs::read_bytes( $file, 0, 8192 );
			$raw    = preg_split( '/^[ \t]*(?:REQ_RATE[ \t]+\[[^\]]+\]|EXTAPP[ \t])/m', $raw, 2 )[0];
			$record = array();
			foreach ( array( 'PLAINCONN', 'SSLCONN', 'MAXCONN', 'BPS_IN', 'BPS_OUT', 'REQ_PROCESSING', 'TOT_REQS' ) as $key ) {
				if ( preg_match( '/\b' . $key . ':[ \t]*(\d+)\b/', $raw, $matches ) ) {
					$record[ $key ] = (int) $matches[1];
				}
			}
			if ( ! isset( $record['PLAINCONN'], $record['SSLCONN'] ) ) {
				return '';
			}
			if ( ! $workers ) {
				$sums   = $record;
				$uptime = preg_match( '/^UPTIME: [^\r\n]{1,60}/m', $raw, $match ) ? $match[0] : '';
			} else {
				$sums = array_intersect_key( $sums, $record );
				unset( $sums['MAXCONN'] );
				foreach ( $sums as $key => $value ) {
					$sums[ $key ] += $record[ $key ];
				}
			}
			++$workers;
		}
		if ( ! $workers ) {
			return '';
		}
		$text = $uptime . "\n";
		foreach ( $sums as $key => $value ) {
			$text .= $key . ': ' . $value . "\n";
		}
		return $text;
	}

	/**
	 * Keep only consecutive, near-minute counter deltas for this administrator.
	 *
	 * @param string $family Detected web server family.
	 * @param int    $count  Cumulative server request counter.
	 */
	public static function sample( string $family, int $count ): array {
		$key    = 'uibms_ws_' . get_current_user_id() . '_' . $family;
		$last   = get_transient( $key );
		$now    = time();
		$series = array();
		if ( is_array( $last ) && isset( $last['time'], $last['count'], $last['series'] )
			&& is_int( $last['time'] ) && is_int( $last['count'] ) && $last['count'] >= 0
			&& is_array( $last['series'] ) && count( $last['series'] ) <= MonitoringPolicy::SERIES_LENGTH && $count >= $last['count'] ) {
			$elapsed = $now - $last['time'];
			if ( $elapsed >= 0 && $elapsed < MonitoringPolicy::MIN_ELAPSED ) {
				// A second tab or quick restart has no new full minute to report.
				return array();
			}
			if ( $elapsed >= MonitoringPolicy::MIN_ELAPSED && $elapsed <= MonitoringPolicy::MAX_ELAPSED ) {
				$series   = array_slice( $last['series'], 1 - MonitoringPolicy::SERIES_LENGTH );
				$series[] = (int) round( ( $count - $last['count'] ) * MonitoringPolicy::SAMPLE_SECONDS / $elapsed );
			}
		}
		set_transient(
			$key,
			array(
				'time'   => $now,
				'count'  => $count,
				'series' => $series,
			),
			MonitoringPolicy::SAMPLE_TTL
		);
		return $series;
	}
}
