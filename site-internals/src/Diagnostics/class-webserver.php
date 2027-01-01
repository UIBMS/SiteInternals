<?php
/**
 * Local, request-scoped server readings.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

use UIBMS\WPInternals\Support\MonitoringPolicy;

require_once dirname( __DIR__ ) . '/Support/class-monitoringpolicy.php';

use UIBMS\WPInternals\Support\RequestInput;
use UIBMS\WPInternals\Support\ServerDetection;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once dirname( __DIR__ ) . '/Support/class-serverdetection.php';

/** Collect site-local evidence and explicitly requested native status. */
final class WebServer {
	/**
	 * Collect allowlisted values for the authorized page only.
	 *
	 * @param bool $sample     Whether an authorized status sample was requested.
	 * @param bool $local_only Skip connection and remote service checks.
	 */
	public static function snapshot( bool $sample = false, bool $local_only = false ): array {
		require_once __DIR__ . '/class-weblogs.php';
		require_once __DIR__ . '/class-webstatus.php';
		$notes  = array();
		$family = ServerDetection::current();
		$data   = array();
		foreach ( array( 'SERVER_SOFTWARE', 'SERVER_NAME', 'SERVER_ADDR', 'SERVER_ADMIN', 'SERVER_SIGNATURE', 'SERVER_PORT', 'SERVER_PROTOCOL', 'DOCUMENT_ROOT', 'GATEWAY_INTERFACE', 'HTTPS', 'SSL_PROTOCOL', 'SSL_CIPHER', 'SSL_CIPHER_USEKEYSIZE', 'SSL_SESSION_RESUMED', 'SSL_TLS_SNI', 'SSL_SERVER_S_DN_CN', 'SSL_SERVER_I_DN_CN', 'SSL_SERVER_V_START', 'SSL_SERVER_V_END', 'SSL_SERVER_A_KEY' ) as $key ) {
			$value = RequestInput::server( $key );
			if ( is_string( $value ) && '' !== $value && strlen( $value ) <= 256 ) {
				$data[ $key ] = $value;
			}
		}
		foreach ( array(
			'SSL_SERVER_NAME'     => 'SSL_TLS_SNI',
			'SSL_SERVER_PROTOCOL' => 'SSL_PROTOCOL',
			'SSL_CIPHER_BITS'     => 'SSL_CIPHER_USEKEYSIZE',
			'SSL_SESSION_REUSED'  => 'SSL_SESSION_RESUMED',
		) as $source => $target ) {
			$value = RequestInput::server( $source );
			if ( ! isset( $data[ $target ] ) && is_string( $value ) && '' !== $value && strlen( $value ) <= 256 ) {
				$data[ $target ] = $value;
			}
		}
		$banner = $data['SERVER_SOFTWARE'] ?? '';
		if ( 'apache' === $family && function_exists( 'apache_get_version' ) ) {
			$version = apache_get_version();
			if ( is_string( $version ) && '' !== $version ) {
				$banner = $version;
			}
			$data['SERVER_SOFTWARE'] = $banner;
		}
		if ( ! in_array( $family, array( 'unknown', 'mixed' ), true ) && preg_match( '~\b(?:apache|nginx|angie|openlitespeed|litespeed|microsoft-iis|lighttpd)/([0-9][0-9.]{0,30})~i', $banner, $match ) ) {
			$data['version'] = $match[1];
		}
		if ( isset( $data['SSL_SERVER_V_END'] ) ) {
			$expiry = strtotime( $data['SSL_SERVER_V_END'] );
			if ( false !== $expiry ) {
				$data['days'] = floor( ( $expiry - time() ) / DAY_IN_SECONDS );
			}
		}
		if ( ! isset( $data['version'] ) && ! in_array( $family, array( 'mixed', 'unknown' ), true ) ) {
			$value = RequestInput::server( strtoupper( $family ) . '_VERSION' );
			if ( is_string( $value ) && preg_match( '/^\d+(?:\.\d+){1,4}$/D', $value ) ) {
				$data['version'] = $value;
			}
		}
		$modules = array();
		if ( 'apache' === $family && function_exists( 'apache_get_modules' ) ) {
			foreach ( (array) apache_get_modules() as $name ) {
				if ( is_string( $name ) && preg_match( '/^[a-zA-Z0-9_.-]{1,100}$/D', $name ) ) {
					$modules[] = $name;
					if ( preg_match( '/^(?:mod_)?mpm_(prefork|event|worker)$/', $name, $match ) ) {
						$data['mpm'] = $match[1];
					}
				}
			}
			if ( $modules ) {
				$data['modules'] = count( $modules );
			}
		}
		/**
		 * Supply an already authorized native status snapshot, up to 12 complete
		 * minute request counts, and site-only 15-minute aggregate log counters.
		 * Adapters must not pass URLs, paths, raw logs or other tenants' records.
		 *
		 * @param array  $feed   Keys status, minutes and site.
		 * @param string $family Detected server.
		 */
		try {
			$feed = $local_only ? array() : (array) apply_filters( 'uibms_site_internals_web_server_snapshot', array(), $family );
		} catch ( \Throwable $exception ) {
			// A failed host adapter must not silently switch to a different source.
			$reason = __( 'Host adapter unavailable', 'site-internals' );
			$notes  = array(
				'status' => $reason,
				'access' => $reason,
				'error'  => $reason,
			);
			return array( $family, $data, $modules, array(), $notes );
		}
		$raw = $feed['status'] ?? '';
		if ( $sample && '' === $raw ) {
			try {
				$raw = WebStatus::read( $family, $notes );
			} catch ( \Throwable $exception ) {
				$notes['status'] = __( 'Status source unavailable', 'site-internals' );
			}
		}
		if ( is_string( $raw ) && strlen( $raw ) <= 65536 ) {
			$data += self::status( $family, $raw );
		}
		if ( isset( $data['total'] ) || isset( $data['active'] ) || isset( $data['busy'] ) ) {
			unset( $notes['status'] );
		} elseif ( $sample && ( ! is_string( $raw ) || '' !== $raw ) ) {
			$notes['status'] = __( 'Unrecognized status format', 'site-internals' );
		}
		$minutes = $feed['minutes'] ?? array();
		if ( $sample && ! $minutes && isset( $data['total'] ) ) {
			try {
				$minutes = WebStatus::sample( $family, (int) $data['total'] );
			} catch ( \Throwable $exception ) {
				$notes['sampling'] = __( 'Minute history unavailable', 'site-internals' );
			}
		}
		$series = array();
		if ( is_array( $minutes ) && count( $minutes ) <= MonitoringPolicy::SERIES_LENGTH ) {
			foreach ( $minutes as $value ) {
				if ( ! is_int( $value ) || $value < 0 ) {
					$series = array();
					break;
				}
				$series[] = round( $value / MonitoringPolicy::SAMPLE_SECONDS, 2 );
			}
			if ( $series ) {
				$data['last'] = end( $minutes );
				$data['rate'] = end( $series );
				if ( MonitoringPolicy::SERIES_LENGTH === count( $series ) ) {
					$data['peak'] = max( $series );
					$data['mean'] = round( array_sum( $series ) / MonitoringPolicy::SERIES_LENGTH, 2 );
				}
			}
		}
		$site = $feed['site'] ?? array();
		if ( ! $site ) {
			try {
				$site = WebLogs::read( $notes );
			} catch ( \Throwable $exception ) {
				$notes['access'] = __( 'Local file reads restricted', 'site-internals' );
				$notes['error']  = $notes['access'];
			}
		}
		if ( is_array( $site ) ) {
			foreach ( array( 'requests', '1xx', '2xx', '3xx', '4xx', '5xx', '404', '403', '429', '500', '502', '503', '504', 'bytes', 'mean_ms', 'median_ms', 'p95_ms', 'p99_ms', 'slow', 'hits', 'misses', 'bypass', 'critical', 'errors', 'warnings', 'permission', 'timeouts', 'expired', 'stale', 'updating', 'revalidated', 'upstream_requests', 'upstream_5xx', 'multiple_attempts', 'upstream_ms', 'upstream_timed', 'upstream_errors', 'upstream_timeouts', 'refused', 'resets', 'invalid_headers' ) as $key ) {
				if ( isset( $site[ $key ] ) && is_numeric( $site[ $key ] ) && is_finite( (float) $site[ $key ] ) && $site[ $key ] >= 0 ) {
					$data[ $key ] = $site[ $key ] + 0;
				}
			}
		}
		foreach ( array(
			'busy_share'  => array( 'busy', 'idle' ),
			'hit_ratio'   => array( 'hits', 'misses' ),
			'error_rate'  => array( '5xx', 'requests' ),
			'utilization' => array( 'active', 'limit' ),
		) as $key => list( $first, $second ) ) {
			if ( isset( $data[ $first ], $data[ $second ] ) ) {
				$total = $data[ $second ] + ( in_array( $key, array( 'busy_share', 'hit_ratio' ), true ) ? $data[ $first ] : 0 );
				if ( $total > 0 && $data[ $first ] <= $total ) {
					$data[ $key ] = round( 100 * $data[ $first ] / $total, 2 ) . '%';
				}
			}
		}
		return array( $family, $data, $modules, $series, $notes );
	}

	/**
	 * Parse a single native status response without exposing raw output.
	 *
	 * @param string $family Detected web server family.
	 * @param string $raw    Native server status text.
	 */
	private static function status( string $family, string $raw ): array {
		$out = array();
		if ( false !== strpos( $raw, '<' ) || false !== strpos( $raw, "\0" ) ) {
			return $out;
		}
		$raw = str_replace( "\r\n", "\n", $raw );
		if ( in_array( $family, array( 'nginx', 'angie' ), true ) && preg_match( '/^\s*Active connections:\s*(\d+)\s+server accepts handled requests\s+(\d+)\s+(\d+)\s+(\d+)\s+Reading:\s*(\d+)\s+Writing:\s*(\d+)\s+Waiting:\s*(\d+)\s*$/D', $raw, $m ) ) {
			$out = array_combine( array( 'active', 'accepted', 'handled', 'total', 'reading', 'writing', 'waiting' ), array_map( 'intval', array_slice( $m, 1 ) ) );
			if ( $out['accepted'] >= $out['handled'] ) {
				$out['delta'] = $out['accepted'] - $out['handled'];
			}
			if ( $out['handled'] ) {
				$out['ratio'] = round( $out['total'] / $out['handled'], 2 );
			}
		}
		if ( 'lighttpd' === $family ) {
			$raw = str_replace( array( 'BusyServers:', 'IdleServers:' ), array( 'BusyWorkers:', 'IdleWorkers:' ), $raw );
		}
		if ( in_array( $family, array( 'apache', 'lighttpd' ), true ) ) {
			foreach ( array(
				'Total Accesses' => 'total',
				'Total kBytes'   => 'kb',
				'BusyWorkers'    => 'busy',
				'IdleWorkers'    => 'idle',
				'Uptime'         => 'uptime',
				'BytesPerReq'    => 'bpr',
				'BytesPerSec'    => 'bps',
				'CPULoad'        => 'cpu',
			) as $field => $key ) {
				if ( preg_match( '/^' . $field . ':[ \t]*([0-9.]+)\s*$/m', $raw, $m ) && is_numeric( $m[1] ) ) {
					$out[ $key ] = round( (float) $m[1], 2 );
				}
			}
			if ( preg_match( '/^Scoreboard: ([A-Z_.]+)\s*$/m', $raw, $m ) ) {
				foreach ( array(
					'W' => 'sending',
					'R' => 'reading',
					'K' => 'keepalive',
				) as $code => $key ) {
					$out[ $key ] = substr_count( $m[1], $code );
				}
			}
		}
		if ( in_array( $family, array( 'litespeed', 'openlitespeed' ), true ) ) {
			// The aggregate report ends before the first named tenant or application.
			$raw = preg_split( '/^[ \t]*(?:REQ_RATE[ \t]+\[[^\]]+\]|EXTAPP[ \t])/m', $raw, 2 )[0];
			foreach ( array(
				'MAXCONN'        => 'limit',
				'PLAINCONN'      => 'plain',
				'SSLCONN'        => 'secure',
				'BPS_IN'         => 'in',
				'BPS_OUT'        => 'out',
				'REQ_PROCESSING' => 'processing',
				'TOT_REQS'       => 'total',
			) as $field => $key ) {
				if ( preg_match( '/^(?!.*\[.+\]).*?\b' . $field . ':\s*(\d+)\b/m', $raw, $m ) ) {
					$out[ $key ] = (int) $m[1];
				}
			}
			if ( isset( $out['plain'], $out['secure'] ) ) {
				$out['active'] = $out['plain'] + $out['secure'];
			}
			if ( preg_match( '/^UPTIME:\s*(?:(\d+) days?,?\s*)?(\d+):(\d+):(\d+)/mi', $raw, $m ) ) {
				$out['uptime'] = (int) $m[1] * DAY_IN_SECONDS + (int) $m[2] * HOUR_IN_SECONDS + (int) $m[3] * 60 + (int) $m[4];
			}
		}
		if ( isset( $out['uptime'] ) && $out['uptime'] <= time() ) {
			$out['restart'] = gmdate( 'Y-m-d H:i:s', time() - (int) $out['uptime'] );
		}
		return $out;
	}
}
