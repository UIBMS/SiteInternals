<?php
/**
 * Web Server workspace.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

use UIBMS\WPInternals\Support\MonitoringPolicy;

require_once dirname( __DIR__ ) . '/Support/class-monitoringpolicy.php';

use UIBMS\WPInternals\Diagnostics\WebServer as Collector;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-infrastructurediscovery.php';

/** Assemble the views once per authorized request. */
final class WebServer {
	/**
	 * Check whether this server family supports a local status sample.
	 *
	 * @param string $family Detected server family.
	 */
	private static function can_sample( string $family ): bool {
		return ! in_array( $family, array( 'unknown', 'mixed', 'iis' ), true ) || defined( 'UIBMS_WS_STATUS_FILE' );
	}

	/** Group local evidence using the same definitions as the workspace. */
	public static function availability(): array {
		require_once dirname( __DIR__ ) . '/Diagnostics/class-webserver.php';
		list( $family, $data ) = Collector::snapshot( false, true );
		$out                   = array();
		foreach ( self::catalogue( $family, $data ) as $id => $view ) {
			if ( $id ) {
				list( $shown )       = self::partition( array_merge( ...array_column( $view[2], 1 ) ) );
				$manual              = in_array( $id, array( 3, 4 ), true ) && self::can_sample( $family );
				$skipped             = $manual || has_filter( 'uibms_site_internals_web_server_snapshot' );
				$out[ 'web-' . $id ] = $shown ? true : ( $skipped ? null : false );
			}
		}
		return $out;
	}

	/**
	 * Use all classified requests or omit the chart for inconsistent feeds.
	 *
	 * @param array $data Local or adapter traffic counters.
	 */
	private static function traffic_chart( array $data ): void {
		if ( ! isset( $data['2xx'], $data['3xx'], $data['4xx'], $data['5xx'] ) ) {
			return;
		}
		$parts = array( $data['2xx'], $data['3xx'], $data['4xx'], $data['5xx'], $data['1xx'] ?? 0 );
		$sum   = array_sum( $parts );
		if ( $sum <= 0 || (float) ( $data['requests'] ?? $sum ) !== (float) $sum ) {
			return;
		}
		echo '<div class="chart"><div class="track" aria-hidden="true">';
		foreach ( $parts as $part ) {
			echo '<i style="width:' . esc_attr( round( 100 * $part / $sum, 3 ) ) . '%"></i>';
		}
		echo '</div></div>';
	}

	/**
	 * Build the reading catalogue for this family.
	 *
	 * @param string $family Detected web server family.
	 * @param array  $data   Allowlisted readings for the current view.
	 */
	private static function catalogue( string $family, array $data ): array {
		$views         = array(
			array( __( 'Overview', 'site-internals' ), __( 'Server snapshot', 'site-internals' ), array() ),
			array( __( 'Server information', 'site-internals' ), __( 'Identity and configuration', 'site-internals' ), array() ),
			array( __( 'Transport & TLS', 'site-internals' ), __( 'Connection and certificate', 'site-internals' ), array() ),
			array( __( 'Workload', 'site-internals' ), __( 'Requests and uptime', 'site-internals' ), array() ),
			array( __( 'Workers & connections', 'site-internals' ), __( 'Capacity and utilization', 'site-internals' ), array() ),
			array( __( 'Site traffic', 'site-internals' ), __( 'Responses and latency', 'site-internals' ), array() ),
			array( __( 'Cache & errors', 'site-internals' ), __( 'Cache outcomes and events', 'site-internals' ), array() ),
		);
		$views[1][2][] = array(
			__( 'Server identity', 'site-internals' ),
			array(
				array( __( 'Server software', 'site-internals' ), 'SERVER_SOFTWARE', $data['SERVER_SOFTWARE'] ?? null ),
				array( __( 'Server version', 'site-internals' ), __( 'Server banner', 'site-internals' ), $data['version'] ?? null ),
				array( __( 'Virtual host name', 'site-internals' ), 'SERVER_NAME', $data['SERVER_NAME'] ?? null ),
				array( __( 'Server address', 'site-internals' ), 'SERVER_ADDR', $data['SERVER_ADDR'] ?? null ),
				array( __( 'Administrator', 'site-internals' ), 'SERVER_ADMIN', $data['SERVER_ADMIN'] ?? null ),
				array( __( 'Signature', 'site-internals' ), 'SERVER_SIGNATURE', $data['SERVER_SIGNATURE'] ?? null ),
			),
		);
		$views[1][2][] = array(
			__( 'Request environment', 'site-internals' ),
			array(
				array( __( 'Local port', 'site-internals' ), 'SERVER_PORT', $data['SERVER_PORT'] ?? null ),
				array( __( 'Request protocol', 'site-internals' ), 'SERVER_PROTOCOL', $data['SERVER_PROTOCOL'] ?? null ),
				array( __( 'Document root', 'site-internals' ), 'DOCUMENT_ROOT', $data['DOCUMENT_ROOT'] ?? null ),
				array( __( 'Gateway interface', 'site-internals' ), 'GATEWAY_INTERFACE', $data['GATEWAY_INTERFACE'] ?? null ),
			),
		);
		$views[2][2][] = array(
			__( 'Transport', 'site-internals' ),
			array(
				array( __( 'HTTPS indicator', 'site-internals' ), 'HTTPS', $data['HTTPS'] ?? null ),
				array( __( 'TLS version', 'site-internals' ), 'SSL_PROTOCOL', $data['SSL_PROTOCOL'] ?? null ),
				array( __( 'Cipher suite', 'site-internals' ), 'SSL_CIPHER', $data['SSL_CIPHER'] ?? null ),
			),
		);
		if ( 'apache' === $family ) {
			$views[1][2][] = array(
				__( 'Server modules', 'site-internals' ),
				array(
					array( __( 'Loaded modules', 'site-internals' ), __( 'Module inventory', 'site-internals' ), $data['modules'] ?? null ),
					array( __( 'Processing model', 'site-internals' ), __( 'Apache MPM', 'site-internals' ), $data['mpm'] ?? null ),
				),
			);
		}
		$views[2][2][] = array(
			__( 'Encryption and session', 'site-internals' ),
			array(
				array( __( 'Effective cipher bits', 'site-internals' ), 'SSL_CIPHER_USEKEYSIZE', $data['SSL_CIPHER_USEKEYSIZE'] ?? null ),
				array( __( 'Session', 'site-internals' ), 'SSL_SESSION_RESUMED', $data['SSL_SESSION_RESUMED'] ?? null ),
				array( __( 'SNI hostname', 'site-internals' ), 'SSL_TLS_SNI', $data['SSL_TLS_SNI'] ?? null ),
			),
		);
		$views[2][2][] = array(
			__( 'Server certificate', 'site-internals' ),
			array(
				array( __( 'Server certificate subject', 'site-internals' ), 'SSL_SERVER_S_DN_CN', $data['SSL_SERVER_S_DN_CN'] ?? null ),
				array( __( 'Certificate issuer', 'site-internals' ), 'SSL_SERVER_I_DN_CN', $data['SSL_SERVER_I_DN_CN'] ?? null ),
				array( __( 'Valid from', 'site-internals' ), 'SSL_SERVER_V_START', $data['SSL_SERVER_V_START'] ?? null ),
				array( __( 'Valid until', 'site-internals' ), 'SSL_SERVER_V_END', $data['SSL_SERVER_V_END'] ?? null ),
				array( __( 'Certificate days remaining', 'site-internals' ), 'SSL_SERVER_V_END', $data['days'] ?? null ),
				array( __( 'Public key algorithm', 'site-internals' ), 'SSL_SERVER_A_KEY', $data['SSL_SERVER_A_KEY'] ?? null ),
			),
		);
		$views[3][2][] = array(
			__( 'Server activity', 'site-internals' ),
			array(
				array( __( 'Requests per second', 'site-internals' ), __( 'Server-wide status', 'site-internals' ), $data['rate'] ?? null ),
				array( __( 'Requests counted', 'site-internals' ), __( 'Server-wide status', 'site-internals' ), $data['total'] ?? null ),
				array( __( 'Requests in last minute', 'site-internals' ), __( 'Server-wide status', 'site-internals' ), $data['last'] ?? null ),
				array( __( 'Peak requests/s · 12 min', 'site-internals' ), __( 'Server-wide status', 'site-internals' ), $data['peak'] ?? null ),
				array( __( 'Mean requests/s · 12 min', 'site-internals' ), __( 'Server-wide status', 'site-internals' ), $data['mean'] ?? null ),
			),
		);
		if ( in_array( $family, array( 'apache', 'lighttpd', 'litespeed', 'openlitespeed' ), true ) ) {
			$views[3][2][] = array(
				__( 'Service history', 'site-internals' ),
				array(
					array( __( 'Server uptime', 'site-internals' ), __( 'Server-wide status', 'site-internals' ), isset( $data['uptime'] ) ? $data['uptime'] . ' s' : null ),
					array( __( 'Last start · UTC', 'site-internals' ), __( 'Server-wide status', 'site-internals' ), $data['restart'] ?? null ),
				),
			);
		}
		if ( 'lighttpd' === $family ) {
			$views[4][2][] = array(
				__( 'Server capacity', 'site-internals' ),
				array(
					array( __( 'Busy slots', 'site-internals' ), 'mod_status', $data['busy'] ?? null ),
					array( __( 'Idle slots', 'site-internals' ), 'mod_status', $data['idle'] ?? null ),
					array( __( 'Busy share', 'site-internals' ), 'mod_status', $data['busy_share'] ?? null ),
				),
			);
		} elseif ( 'apache' === $family ) {
			$views[4][2][] = array(
				__( 'Worker pool', 'site-internals' ),
				array(
					array( __( 'Busy workers', 'site-internals' ), __( 'mod_status · server-wide', 'site-internals' ), $data['busy'] ?? null ),
					array( __( 'Idle workers', 'site-internals' ), __( 'mod_status · server-wide', 'site-internals' ), $data['idle'] ?? null ),
					array( __( 'Busy share of current pool', 'site-internals' ), __( 'mod_status · server-wide', 'site-internals' ), $data['busy_share'] ?? null ),
				),
			);
			$views[4][2][] = array(
				__( 'Traffic and worker states', 'site-internals' ),
				array(
					array( __( 'Total traffic', 'site-internals' ), __( 'mod_status · server-wide', 'site-internals' ), isset( $data['kb'] ) ? $data['kb'] . ' KiB' : null ),
					array( __( 'Mean bytes/request', 'site-internals' ), __( 'mod_status · server-wide', 'site-internals' ), isset( $data['bpr'] ) ? $data['bpr'] . ' B' : null ),
					array( __( 'Mean throughput since start', 'site-internals' ), __( 'mod_status · server-wide', 'site-internals' ), isset( $data['bps'] ) ? $data['bps'] . ' B/s' : null ),
					array( __( 'Server CPU load', 'site-internals' ), __( 'mod_status · server-wide', 'site-internals' ), isset( $data['cpu'] ) ? $data['cpu'] . ' %' : null ),
					array( __( 'Workers sending a reply', 'site-internals' ), __( 'mod_status · server-wide', 'site-internals' ), $data['sending'] ?? null ),
					array( __( 'Workers reading requests', 'site-internals' ), __( 'mod_status · server-wide', 'site-internals' ), $data['reading'] ?? null ),
					array( __( 'Workers in keep-alive', 'site-internals' ), __( 'mod_status · server-wide', 'site-internals' ), $data['keepalive'] ?? null ),
				),
			);
		} elseif ( in_array( $family, array( 'nginx', 'angie' ), true ) ) {
			$views[4][2][] = array(
				__( 'Client connections', 'site-internals' ),
				array(
					array( __( 'Active connections', 'site-internals' ), __( 'stub_status · server-wide', 'site-internals' ), $data['active'] ?? null ),
					array( __( 'Reading headers', 'site-internals' ), __( 'stub_status · server-wide', 'site-internals' ), $data['reading'] ?? null ),
					array( __( 'Writing responses', 'site-internals' ), __( 'stub_status · server-wide', 'site-internals' ), $data['writing'] ?? null ),
					array( __( 'Waiting for requests', 'site-internals' ), __( 'stub_status · server-wide', 'site-internals' ), $data['waiting'] ?? null ),
				),
			);
			$views[4][2][] = array(
				__( 'Connection counters', 'site-internals' ),
				array(
					array( __( 'Connections accepted', 'site-internals' ), __( 'stub_status · server-wide', 'site-internals' ), $data['accepted'] ?? null ),
					array( __( 'Connections handled', 'site-internals' ), __( 'stub_status · server-wide', 'site-internals' ), $data['handled'] ?? null ),
					array( __( 'Accepted minus handled', 'site-internals' ), __( 'stub_status · server-wide', 'site-internals' ), $data['delta'] ?? null ),
					array( __( 'Requests per handled connection', 'site-internals' ), __( 'stub_status · server-wide', 'site-internals' ), $data['ratio'] ?? null ),
				),
			);
		} elseif ( in_array( $family, array( 'litespeed', 'openlitespeed' ), true ) ) {
			$views[4][2][] = array(
				__( 'Connection capacity', 'site-internals' ),
				array(
					array( __( 'Active connections', 'site-internals' ), __( 'LiteSpeed reports · server-wide', 'site-internals' ), $data['active'] ?? null ),
					array( __( 'TLS connections', 'site-internals' ), __( 'LiteSpeed reports · server-wide', 'site-internals' ), $data['secure'] ?? null ),
					array( __( 'Plain connections', 'site-internals' ), __( 'LiteSpeed reports · server-wide', 'site-internals' ), $data['plain'] ?? null ),
				),
			);
			$views[4][2][] = array(
				__( 'Traffic and capacity', 'site-internals' ),
				array(
					array( __( 'Connection limit', 'site-internals' ), __( 'LiteSpeed reports · server-wide', 'site-internals' ), $data['limit'] ?? null ),
					array( __( 'Connection utilization', 'site-internals' ), __( 'LiteSpeed reports · server-wide', 'site-internals' ), $data['utilization'] ?? null ),
					array( __( 'Inbound traffic', 'site-internals' ), __( 'LiteSpeed reports · server-wide', 'site-internals' ), isset( $data['in'] ) ? $data['in'] . ' KiB/s' : null ),
					array( __( 'Outbound traffic', 'site-internals' ), __( 'LiteSpeed reports · server-wide', 'site-internals' ), isset( $data['out'] ) ? $data['out'] . ' KiB/s' : null ),
					array( __( 'Requests in progress', 'site-internals' ), __( 'LiteSpeed reports · server-wide', 'site-internals' ), $data['processing'] ?? null ),
				),
			);
		} else {
			$views[4][2][] = array( __( 'Server capacity', 'site-internals' ), array( array( __( 'Native worker and connection counters', 'site-internals' ), __( 'Native status', 'site-internals' ), null ) ) );
		}
		$views[5][2][] = array(
			__( 'HTTP responses', 'site-internals' ),
			array(
				array( __( 'Requests', 'site-internals' ), __( 'Site access log', 'site-internals' ), $data['requests'] ?? null ),
				array( __( '1xx informational', 'site-internals' ), __( 'Site access log', 'site-internals' ), $data['1xx'] ?? null ),
				array( __( '2xx successful', 'site-internals' ), __( 'Site access log', 'site-internals' ), $data['2xx'] ?? null ),
				array( __( '3xx redirects', 'site-internals' ), __( 'Site access log', 'site-internals' ), $data['3xx'] ?? null ),
				array( __( '4xx client errors', 'site-internals' ), __( 'Site access log', 'site-internals' ), $data['4xx'] ?? null ),
				array( __( '5xx server errors', 'site-internals' ), __( 'Site access log', 'site-internals' ), $data['5xx'] ?? null ),
				array( __( 'Server error rate', 'site-internals' ), __( 'Site access log', 'site-internals' ), $data['error_rate'] ?? null ),
			),
		);
		$views[5][2][] = array(
			__( 'Client and server errors', 'site-internals' ),
			array(
				array( __( '404 missing', 'site-internals' ), __( 'Site access log', 'site-internals' ), $data['404'] ?? null ),
				array( __( '403 forbidden', 'site-internals' ), __( 'Site access log', 'site-internals' ), $data['403'] ?? null ),
				array( __( '429 rate limited', 'site-internals' ), __( 'Site access log', 'site-internals' ), $data['429'] ?? null ),
				array( __( '500 internal error', 'site-internals' ), __( 'Site access log', 'site-internals' ), $data['500'] ?? null ),
				array( __( '502 bad gateway', 'site-internals' ), __( 'Site access log', 'site-internals' ), $data['502'] ?? null ),
				array( __( '503 unavailable', 'site-internals' ), __( 'Site access log', 'site-internals' ), $data['503'] ?? null ),
				array( __( '504 timeout', 'site-internals' ), __( 'Site access log', 'site-internals' ), $data['504'] ?? null ),
				array( __( 'Response bytes', 'site-internals' ), __( 'Site access log', 'site-internals' ), isset( $data['bytes'] ) ? $data['bytes'] . ' B' : null ),
			),
		);
		$views[5][2][] = array(
			__( 'Request duration', 'site-internals' ),
			array(
				array( __( 'Mean duration', 'site-internals' ), __( 'Timed site log', 'site-internals' ), isset( $data['mean_ms'] ) ? $data['mean_ms'] . ' ms' : null ),
				array( __( 'Median duration', 'site-internals' ), __( 'Timed site log', 'site-internals' ), isset( $data['median_ms'] ) ? $data['median_ms'] . ' ms' : null ),
				array( __( '95th percentile', 'site-internals' ), __( 'Timed site log', 'site-internals' ), isset( $data['p95_ms'] ) ? $data['p95_ms'] . ' ms' : null ),
				array( __( '99th percentile', 'site-internals' ), __( 'Timed site log', 'site-internals' ), isset( $data['p99_ms'] ) ? $data['p99_ms'] . ' ms' : null ),
				/* translators: %s is the slow request threshold in seconds. */
				array( sprintf( __( 'Slow requests over %s s', 'site-internals' ), MonitoringPolicy::SLOW_MS / 1000 ), __( 'Timed site log', 'site-internals' ), $data['slow'] ?? null ),
			),
		);
		$views[6][2][] = array(
			__( 'Cache outcomes', 'site-internals' ),
			array(
				array( __( 'Cache hits', 'site-internals' ), __( 'Site cache log', 'site-internals' ), $data['hits'] ?? null ),
				array( __( 'Cache misses', 'site-internals' ), __( 'Site cache log', 'site-internals' ), $data['misses'] ?? null ),
				array( __( 'Bypassed', 'site-internals' ), __( 'Site cache log', 'site-internals' ), $data['bypass'] ?? null ),
				array( __( 'Hit ratio · hits and misses', 'site-internals' ), __( 'Site cache log', 'site-internals' ), $data['hit_ratio'] ?? null ),
			),
		);
		$views[6][2][] = array(
			__( 'Site errors', 'site-internals' ),
			array(
				array( __( 'Critical events', 'site-internals' ), __( 'Site error log', 'site-internals' ), $data['critical'] ?? null ),
				array( __( 'Errors', 'site-internals' ), __( 'Site error log', 'site-internals' ), $data['errors'] ?? null ),
				array( __( 'Warnings', 'site-internals' ), __( 'Site error log', 'site-internals' ), $data['warnings'] ?? null ),
				array( __( 'Permission errors', 'site-internals' ), __( 'Site error log', 'site-internals' ), $data['permission'] ?? null ),
				array( __( 'Timeout events', 'site-internals' ), __( 'Site error log', 'site-internals' ), $data['timeouts'] ?? null ),
			),
		);
		$views[6][2][] = array(
			__( 'Cache freshness', 'site-internals' ),
			array(
				array( __( 'Expired', 'site-internals' ), __( 'Site cache log', 'site-internals' ), $data['expired'] ?? null ),
				array( __( 'Served stale', 'site-internals' ), __( 'Site cache log', 'site-internals' ), $data['stale'] ?? null ),
				array( __( 'Updating', 'site-internals' ), __( 'Site cache log', 'site-internals' ), $data['updating'] ?? null ),
				array( __( 'Revalidated', 'site-internals' ), __( 'Site cache log', 'site-internals' ), $data['revalidated'] ?? null ),
			),
		);
		$views[6][2][] = array(
			__( 'Upstream responses', 'site-internals' ),
			array(
				array( __( 'Requests with upstream status', 'site-internals' ), __( 'Site access log', 'site-internals' ), $data['upstream_requests'] ?? null ),
				array( __( 'Final upstream 5xx', 'site-internals' ), __( 'Site access log', 'site-internals' ), $data['upstream_5xx'] ?? null ),
				array( __( 'Multiple upstream attempts', 'site-internals' ), __( 'Site access log', 'site-internals' ), $data['multiple_attempts'] ?? null ),
				array( __( 'Mean upstream duration', 'site-internals' ), __( 'Site access log', 'site-internals' ), isset( $data['upstream_ms'] ) ? $data['upstream_ms'] . ' ms' : null ),
				array( __( 'Single durations counted', 'site-internals' ), __( 'Site access log', 'site-internals' ), $data['upstream_timed'] ?? null ),
			),
		);
		$views[6][2][] = array(
			__( 'Failure details', 'site-internals' ),
			array(
				array( __( 'Upstream events', 'site-internals' ), __( 'Site error log', 'site-internals' ), $data['upstream_errors'] ?? null ),
				array( __( 'Upstream timeouts', 'site-internals' ), __( 'Site error log', 'site-internals' ), $data['upstream_timeouts'] ?? null ),
				array( __( 'Connections refused', 'site-internals' ), __( 'Site error log', 'site-internals' ), $data['refused'] ?? null ),
				array( __( 'Reset or closed early', 'site-internals' ), __( 'Site error log', 'site-internals' ), $data['resets'] ?? null ),
				array( __( 'Invalid or oversized headers', 'site-internals' ), __( 'Site error log', 'site-internals' ), $data['invalid_headers'] ?? null ),
			),
		);
		if ( ! in_array( $family, array( 'apache', 'unknown', 'mixed' ), true ) ) {
			$rows              = array_filter(
				$views[1][2][0][1],
				static function ( $row ) {
					return ! in_array( $row[1], array( 'SERVER_ADMIN', 'SERVER_SIGNATURE' ), true ) || null !== $row[2];
				}
			);
			$views[1][2][0][1] = array_values( $rows );
		}
		return $views;
	}

	/**
	 * Print one of the local line icons.
	 *
	 * @param int $index Icon index.
	 */
	private static function icon( int $index ): void {
		$paths = array(
			'M2 12h5l3-8 5 16 3-8h4',
			'M3 4h18v6H3zM3 14h18v6H3zM6 7h1m-1 10h1',
			'M4 19a9 9 0 1 1 16 0M12 14l5-6',
			'M12 2l9 4v6q0 6-9 10Q3 18 3 12V6zM8 12l3 3 5-6',
			'M3 3v18h18M6 16l5-6 4 3 6-8',
			'M9 2h6v6H9zM3 16h6v6H3zM15 16h6v6h-6zM12 8v4M6 16v-4h12v4',
			'M4 6q8-6 16 0v12q-8 6-16 0zM4 6q8 6 16 0M4 12q8 6 16 0',
			'M12 3L2 21h20zM12 9v5m0 3v1',
		);
		echo '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"><path d="' . esc_attr( $paths[ $index ] ) . '"/></svg>';
	}

	/**
	 * Keep real zero values.
	 *
	 * @param array $rows Rows of labels, sources and values.
	 */
	private static function partition( array $rows ): array {
		$available = array();
		$missing   = array();
		foreach ( $rows as $row ) {
			if ( null === $row[2] ) {
				$missing[] = $row;
			} else {
				$available[] = $row;
			}
		}
		return array( $available, $missing );
	}

	/**
	 * Print missing sources only on demand.
	 *
	 * @param array $rows  Rows of labels, sources and values.
	 * @param array $notes Availability messages keyed by source.
	 */
	private static function missing( array $rows, array $notes ): void {
		if ( ! $rows ) {
			return;
		}
		echo '<details class="missing"><summary>';
		/* translators: %d is the count of unavailable readings. */
		echo esc_html( sprintf( __( 'Unavailable readings (%d)', 'site-internals' ), count( $rows ) ) );
		echo '</summary>';
		foreach ( $rows as $row ) {
			$reason = $notes['connection'] ?? __( 'Not supplied by server', 'site-internals' );
			if ( in_array( $row[1], array( __( 'Site access log', 'site-internals' ), __( 'Timed site log', 'site-internals' ), __( 'Site cache log', 'site-internals' ), __( 'Site error log', 'site-internals' ) ), true ) ) {
				$key    = __( 'Site error log', 'site-internals' ) === $row[1] ? 'error' : 'access';
				$reason = $notes[ $key ] ?? __( 'No matching log evidence', 'site-internals' );
			} elseif ( in_array( $row[1], array( __( 'Server-wide status', 'site-internals' ), __( 'Native status', 'site-internals' ), __( 'stub_status · server-wide', 'site-internals' ), __( 'LiteSpeed reports · server-wide', 'site-internals' ), __( 'mod_status · server-wide', 'site-internals' ), 'mod_status' ), true ) ) {
				$reason = $notes['status'] ?? __( 'No counter supplied', 'site-internals' );
				if ( isset( $notes['sampling'] ) && in_array( $row[0], array( __( 'Requests per second', 'site-internals' ), __( 'Requests in last minute', 'site-internals' ), __( 'Peak requests/s · 12 min', 'site-internals' ), __( 'Mean requests/s · 12 min', 'site-internals' ) ), true ) ) {
					$reason = $notes['sampling'];
				}
			}
			echo '<p class="ws-bar">' . esc_html( $row[0] ) . '<small>' . esc_html( $row[1] ) . ' · ' . esc_html( $reason ) . '</small></p>';
		}
		echo '</details>';
	}

	/**
	 * Render a summary strip or a grid of details.
	 *
	 * @param array $rows    Rows of labels, sources and values.
	 * @param bool  $summary Whether to use summary cards.
	 */
	private static function cards( array $rows, bool $summary = false ): void {
		if ( ! $rows ) {
			return;
		}
		echo $summary ? '<div class="ws-grid">' : '<div class="cards">';
		foreach ( $rows as $row ) {
			echo $summary ? '<div class="kpi"><label>' : '<div class="reading"><span>';
			echo esc_html( $row[0] );
			echo $summary ? '</label>' : '</span>';
			echo '<b>' . esc_html( $row[2] ) . '</b>';
			echo $summary ? '<small>' : '<em>';
			echo esc_html( $row[1] );
			echo $summary ? '</small></div>' : '</em></div>';
		}
		echo '</div>';
	}

	/**
	 * Label each meter with its measurement and denominator.
	 *
	 * @param string $label   Accessible metric label.
	 * @param float  $percent Percentage of the measurement range.
	 */
	private static function meter( string $label, float $percent ): void {
		echo '<div class="chart"><small>' . esc_html( $label ) . ' · ' . esc_html( round( $percent, 1 ) ) . '%</small><div class="track"><meter aria-label="' . esc_attr( $label ) . '" max="100" value="' . esc_attr( $percent ) . '"></meter></div></div>';
	}

	/** Dispatch an explicitly requested check through authenticated screen navigation. */
	public static function connection(): void {
		if ( ! ModuleAccess::allows( 'view', 'web_server' ) || ! ModuleAccess::allows( 'post', 'web_server.connection' )
			|| ! current_user_can( 'manage_options' ) || ! current_user_can( 'view_site_health_checks' ) || ( is_multisite() && ! is_super_admin() )
			|| ! \UIBMS\WPInternals\Support\RequestInput::check_post_nonce( 'wpi_ws_connection', 'wpi_ws_nonce' ) ) {
			wp_send_json_error( array( 'code' => 'restricted' ), 403 );
			return;
		}
		$key = 'uibms_ws_check_' . get_current_user_id();
		if ( get_transient( $key ) ) {
			wp_send_json_error( array( 'code' => 'cooldown' ), 429 );
			return;
		}
		set_transient( $key, 1, 30 );
		require_once dirname( __DIR__ ) . '/Diagnostics/class-webconnection.php';
		$level = ob_get_level();
		try {
			ob_start();
			$result = \UIBMS\WPInternals\Diagnostics\WebConnection::inspect();
			self::report( $result );
			$html = ob_get_clean();
		} catch ( \Throwable $exception ) {
			while ( ob_get_level() > $level ) {
				ob_end_clean();
			}
			wp_send_json_error( array( 'code' => 'connection' ), 500 );
			return;
		}
		wp_send_json_success(
			array(
				'html'    => $html,
				'version' => Menu::VERSION,
			)
		);
	}

	/**
	 * Passive browser and PHP observations are distinct from the anonymous GET.
	 *
	 * @param array $data Allowlisted readings for the current view.
	 */
	private static function connection_pane( array $data ): void {
		?>
		<div class="ws-pane" data-ws-pane="7" hidden>
			<div class="box ws-bar pane ws-check">
				<div class="ws-title"><?php self::icon( 5 ); ?><div>
					<h3><?php esc_html_e( 'Public connection', 'site-internals' ); ?></h3>
					<small><?php echo esc_html( wp_parse_url( home_url( '/' ), PHP_URL_HOST ) ); ?> · <?php esc_html_e( 'From this server to the public homepage', 'site-internals' ); ?></small>
				</div></div>
				<button type="button" class="ws-primary" data-ws-check="<?php echo esc_attr( wp_create_nonce( 'wpi_ws_connection' ) ); ?>"
					data-loading="<?php esc_attr_e( 'Checking connection…', 'site-internals' ); ?>"
					data-wait="<?php esc_attr_e( 'Please wait 30 seconds between checks.', 'site-internals' ); ?>"
					data-error="<?php esc_attr_e( 'Check failed. Refresh the page and try again.', 'site-internals' ); ?>"><?php esc_html_e( 'Check connection', 'site-internals' ); ?></button>
			</div>
			<div class="ws-grid">
				<div class="kpi"><label><?php esc_html_e( 'Browser protocol', 'site-internals' ); ?></label><b data-ws-browser><?php esc_html_e( 'Unavailable', 'site-internals' ); ?></b><small><?php esc_html_e( 'Admin document · negotiated', 'site-internals' ); ?></small></div>
				<div class="kpi"><label><?php esc_html_e( 'PHP request protocol', 'site-internals' ); ?></label><b><?php echo esc_html( $data['SERVER_PROTOCOL'] ?? __( 'Unavailable', 'site-internals' ) ); ?></b><small><?php esc_html_e( 'As reported to PHP', 'site-internals' ); ?></small></div>
			</div>
			<div class="note"><?php esc_html_e( 'Runs one anonymous HTTP/1.1 GET without cookies or redirect following. HTTPS also tests HTTP/2 negotiation separately. A CDN or proxy may answer for the origin.', 'site-internals' ); ?></div>
			<div role="status" data-ws-feedback hidden></div>
			<div data-ws-result></div>
		</div>
		<?php
	}

	/**
	 * Reuse the Web Server reading cards and accessible accordions.
	 *
	 * @param array $data Allowlisted readings for the current view.
	 */
	private static function report( array $data ): void {
		$groups = array(
			array(
				__( 'Connection timing', 'site-internals' ),
				__( 'Homepage GET', 'site-internals' ),
				array(
					'dns'       => __( 'DNS lookup', 'site-internals' ),
					'tcp'       => __( 'TCP connection', 'site-internals' ),
					'handshake' => __( 'TLS handshake', 'site-internals' ),
					'wait'      => __( 'Request to first byte', 'site-internals' ),
					'ttfb'      => __( 'TTFB including setup', 'site-internals' ),
					'elapsed'   => __( 'Through response headers', 'site-internals' ),
				),
			),
			array(
				__( 'HTTP protocols', 'site-internals' ),
				__( 'Public endpoint', 'site-internals' ),
				array(
					'negotiated' => __( 'ALPN · HTTP/2 and 1.1 offered', 'site-internals' ),
					'http'       => __( 'GET response protocol', 'site-internals' ),
					'alpn'       => __( 'GET protocol via ALPN', 'site-internals' ),
					'alt'        => __( 'Alt-Svc', 'site-internals' ),
					'h3'         => __( 'HTTP/3 over QUIC · Alt-Svc', 'site-internals' ),
				),
			),
			array(
				__( 'TLS and certificate', 'site-internals' ),
				__( 'Public HTTPS', 'site-internals' ),
				array(
					'trust'     => __( 'Certificate validation', 'site-internals' ),
					'days'      => __( 'Days remaining', 'site-internals' ),
					'tls'       => __( 'TLS version', 'site-internals' ),
					'cipher'    => __( 'Cipher suite', 'site-internals' ),
					'subject'   => __( 'Subject', 'site-internals' ),
					'issuer'    => __( 'Issuer', 'site-internals' ),
					'from'      => __( 'Valid from · UTC', 'site-internals' ),
					'to'        => __( 'Valid until · UTC', 'site-internals' ),
					'signature' => __( 'Signature algorithm', 'site-internals' ),
					'chain'     => __( 'Certificates presented', 'site-internals' ),
				),
			),
			array(
				__( 'Cache evidence', 'site-internals' ),
				__( 'Public response · header hint', 'site-internals' ),
				array(
					'edge_cache'   => __( 'Cloudflare edge', 'site-internals' ),
					'ls_cache'     => __( 'LiteSpeed Cache', 'site-internals' ),
					'fastcgi'      => __( 'FastCGI cache header', 'site-internals' ),
					'apache_cache' => __( 'Apache mod_cache hint', 'site-internals' ),
					'varnish'      => __( 'Varnish', 'site-internals' ),
					'proxy_cache'  => __( 'Proxy cache', 'site-internals' ),
					'shared_cache' => __( 'X-Cache · layer unknown', 'site-internals' ),
					'standard_hit' => __( 'Cache-Status hit', 'site-internals' ),
					'forward'      => __( 'Cache-Status forwarding', 'site-internals' ),
					'age'          => __( 'Response age', 'site-internals' ),
				),
			),
			array(
				__( 'Response headers', 'site-internals' ),
				__( 'First response', 'site-internals' ),
				array(
					'status'   => __( 'HTTP status', 'site-internals' ),
					'encoding' => __( 'Content encoding', 'site-internals' ),
					'redirect' => __( 'Redirect', 'site-internals' ),
					'type'     => __( 'Content type', 'site-internals' ),
					'length'   => __( 'Content-Length', 'site-internals' ),
					'size'     => __( 'Header size', 'site-internals' ),
					'cache'    => __( 'Cache-Control directives', 'site-internals' ),
					'hsts'     => __( 'Strict-Transport-Security', 'site-internals' ),
				),
			),
		);
		echo '<div class="ws-report"><div class="note">' . esc_html( $data['time'] ) . '</div>';
		if ( isset( $data['error'] ) ) {
			echo '<div class="box pane" role="alert">' . esc_html( $data['error'] ) . '</div>';
		}
		$missing = array();
		foreach ( $groups as $index => list( $title, $source, $labels ) ) {
			$rows = array();
			foreach ( $labels as $key => $label ) {
				$value = $data[ $key ] ?? null;
				if ( null === $value ) {
					$missing[] = array( $label, $source, null );
					continue;
				}
				$rows[ $key ] = array( $label, $source, 0 === $index ? round( $value, 2 ) . ' ms' : $value );
			}
			if ( ! $rows ) {
				continue;
			}
			echo 0 === $index ? '<details class="entry" open>' : '<details class="entry">';
			echo '<summary>';
			self::icon( array( 4, 5, 3, 0, 1 )[ $index ] );
			echo esc_html( $title ) . '<span class="ws-chips">';
			foreach ( array_slice( 0 === $index && isset( $rows['ttfb'] ) ? array( $rows['ttfb'] ) : $rows, 0, 2 ) as $row ) {
				echo '<em>' . esc_html( $row[0] . ' · ' . $row[2] ) . '</em>';
			}
			echo '</span></summary>';
			if ( 0 === $index && ! empty( $data['ttfb'] ) ) {
				$rows = array_intersect_key( $rows, array_flip( array( 'ttfb', 'elapsed' ) ) );
				echo '<div class="chart ws-timing">';
				foreach ( array( 'dns', 'tcp', 'handshake', 'wait' ) as $phase ) {
					if ( isset( $data[ $phase ] ) ) {
						echo '<small>' . esc_html( $labels[ $phase ] ) . '</small><meter aria-label="' . esc_attr( $labels[ $phase ] ) . '" min="0" max="' . esc_attr( $data['ttfb'] ) . '" value="' . esc_attr( $data[ $phase ] ) . '"></meter><b>' . esc_html( round( $data[ $phase ], 2 ) . ' ms' ) . '</b>';
					}
				}
				echo '</div>';
			}
			self::cards( $rows );
			echo '</details>';
		}
		self::missing( $missing, array( 'connection' => __( 'Not observed in this check', 'site-internals' ) ) );
		echo '</div>';
	}

	/** Render the page only if the owning module and administrator allow it. */
	public static function render(): void {
		if ( ! ModuleAccess::allows( 'view', 'web_server' ) || ! current_user_can( 'manage_options' ) || ! current_user_can( 'view_site_health_checks' ) || ( is_multisite() && ! is_super_admin() ) ) {
			esc_html_e( 'Web server information is restricted.', 'site-internals' );
			return;
		}
		require_once dirname( __DIR__ ) . '/Diagnostics/class-webserver.php';
		$sample = 'sample' === \UIBMS\WPInternals\Support\RequestInput::post( 'wpi_ws_action' )
			&& ModuleAccess::allows( 'post', 'web_server.sample' )
			&& \UIBMS\WPInternals\Support\RequestInput::check_post_nonce( 'wpi_ws_sample', 'wpi_ws_nonce' );
		list( $family, $data, $modules, $series, $notes ) = Collector::snapshot( $sample );
		$can_sample                                       = self::can_sample( $family );
		if ( $can_sample && ! $sample && ! isset( $data['total'] ) && ! isset( $data['active'] ) && ! isset( $data['busy'] ) ) {
			$notes['status'] = __( 'Monitoring not started', 'site-internals' );
		}
		if ( $sample && ! isset( $notes['sampling'] ) && isset( $data['total'] ) && count( $series ) < MonitoringPolicy::SERIES_LENGTH ) {
			$notes['sampling'] = __( 'Collecting minute samples', 'site-internals' );
		}
		if ( ModuleAccess::allows( 'view', 'infrastructure' ) && ModuleAccess::allows( 'section', 'settings.monitoring' ) ) {
			?>
			<a class="wpi-text-action" href="<?php echo esc_url( admin_url( 'admin.php?page=wp-internals&wpi_view=settings&wpi_settings_category=monitoring' ) ); ?>"><?php esc_html_e( 'Infrastructure discovery settings', 'site-internals' ); ?></a>
			<?php
		}
		$states  = InfrastructureDiscovery::profile();
		$omitted = array();
		$empty   = array();
		$views   = self::catalogue( $family, $data );
		$icons   = array( 2, 1, 3, 4, 5, 0, 6 );
		$hints   = array( null, 'unknown' === $family ? null : \UIBMS\WPInternals\Support\ServerDetection::label(), $data['SSL_PROTOCOL'] ?? null, isset( $data['rate'] ) ? $data['rate'] . ' req/s' : null, $data['busy_share'] ?? null, $data['error_rate'] ?? null, $data['hit_ratio'] ?? null );
		foreach ( array_slice( $views, 1, null, true ) as $id => $view ) {
			$flat          = array_merge( ...array_column( $view[2], 1 ) );
			$views[0][2][] = array( $view[0], $flat, $id );
		}
		foreach ( $views as $id => $view ) {
			$flat          = array_merge( ...array_column( $view[2], 1 ) );
			list( $shown ) = self::partition( $flat );
			$empty[ $id ]  = $id && 6 !== $id && ! $shown;
			if ( $empty[ $id ] && 'unavailable' === ( $states[ 'web-' . $id ] ?? '' ) ) {
				$omitted[ $id ] = true;
			}
			$counts[ $id ] = count( $shown ) . ' / ' . count( $flat );
		}
		$views[] = array( __( 'Public connection', 'site-internals' ), __( 'HTTP, TLS and timing', 'site-internals' ), array() );
		$icons[] = 5;
		$hints[] = __( 'On demand', 'site-internals' );
		$views[] = array( __( 'Performance history', 'site-internals' ), __( 'Compare server layers', 'site-internals' ), array() );
		$icons[] = 4;
		$hints[] = __( 'Session', 'site-internals' );
		?>
		<section id="wpi-web-server" data-sample-seconds="<?php echo esc_attr( MonitoringPolicy::SAMPLE_SECONDS ); ?>" data-series-length="<?php echo esc_attr( MonitoringPolicy::SERIES_LENGTH ); ?>">
			<div class="box ws-bar hero">
				<div class="ws-title"><?php self::icon( 1 ); ?><div><h2><?php esc_html_e( 'Web Server', 'site-internals' ); ?></h2><small><?php esc_html_e( 'Explore server capabilities, workload and site traffic.', 'site-internals' ); ?></small></div></div>
				<div class="tools">
					<?php if ( ModuleAccess::allows( 'view', 'security' ) && ! is_multisite() && current_user_can( 'manage_options' ) && current_user_can( 'view_site_health_checks' ) ) : ?>
						<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
							<input type="hidden" name="page" value="wp-internals">
							<input type="hidden" name="wpi_view" value="web_server">
							<input type="hidden" name="wpi_tab" value="compatibility">
							<button type="submit"><?php esc_html_e( 'Server Compatibility', 'site-internals' ); ?></button>
						</form>
					<?php endif; ?>
					<button type="button" class="ws-primary" data-ws-stop-history hidden><?php esc_html_e( 'Stop comparison', 'site-internals' ); ?></button>
					<?php if ( $can_sample ) : ?>
						<button type="button" data-ws-sample="<?php echo esc_attr( wp_create_nonce( 'wpi_ws_sample' ) ); ?>" data-start="<?php esc_attr_e( 'Monitor server', 'site-internals' ); ?>" data-stop="<?php esc_attr_e( 'Stop monitoring', 'site-internals' ); ?>" data-confirm="<?php esc_attr_e( 'Only continue if authorized to see server-wide counters across all sites. Sample local status every minute while this page is visible? Counts expire after 15 minutes.', 'site-internals' ); ?>" data-error="<?php esc_attr_e( 'Refresh failed. Monitoring stopped.', 'site-internals' ); ?>"><?php esc_html_e( 'Monitor server', 'site-internals' ); ?></button>
					<?php endif; ?>
					<button type="button" class="ws-primary" data-ws-toggle data-expand="<?php esc_attr_e( 'Expand all', 'site-internals' ); ?>" data-collapse="<?php esc_attr_e( 'Collapse all', 'site-internals' ); ?>"><?php esc_html_e( 'Expand all', 'site-internals' ); ?></button></div>
			</div>
			<div class="ws-snapshot" data-failed="<?php echo esc_attr( $sample && isset( $notes['status'] ) ? '1' : '0' ); ?>">
			<div class="ws-bar note" role="status"><?php echo esc_html( $sample ? ( $notes['status'] ?? __( 'Server sample received', 'site-internals' ) ) : __( 'On-demand diagnostics', 'site-internals' ) ); ?> · <?php echo esc_html( gmdate( 'H:i:s' ) . ' UTC' ); ?></div>
			<div class="workspace">
				<aside><div class="ws-bar sidehead"><?php esc_html_e( 'CATEGORIES', 'site-internals' ); ?><span data-ws-count data-label="<?php esc_attr_e( 'VIEWS', 'site-internals' ); ?>"><?php echo esc_html( ( count( $views ) - count( $omitted ) ) . ' ' . __( 'VIEWS', 'site-internals' ) ); ?></span></div>
					<?php foreach ( $views as $id => $view ) : ?>
						<button type="button" class="category" <?php echo isset( $omitted[ $id ] ) ? 'hidden' : ''; ?> <?php echo ! empty( $empty[ $id ] ) ? 'data-ws-empty' : ''; ?> data-ws-go="<?php echo esc_attr( $id ); ?>" <?php echo $id ? '' : 'aria-current="page"'; ?>>
							<?php self::icon( $icons[ $id ] ); ?>
							<span><b><?php echo esc_html( $view[0] ); ?></b><small><?php echo esc_html( $view[1] ); ?></small></span><em><?php echo esc_html( substr( $hints[ $id ] ?? $counts[ $id ], 0, 16 ) ); ?></em>
						</button>
					<?php endforeach; ?>
				</aside>
				<div><select class="mobile" aria-label="<?php esc_attr_e( 'Category', 'site-internals' ); ?>">
					<?php foreach ( $views as $id => $view ) : ?>
						<option value="<?php echo esc_attr( $id ); ?>"<?php echo isset( $omitted[ $id ] ) ? ' hidden disabled' : ''; ?>><?php echo esc_html( $view[0] ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php
				foreach ( $views as $id => $view ) :
					if ( 8 === $id ) {
						require_once __DIR__ . '/class-webhistory.php';
						WebHistory::pane();
						continue;
					}
					if ( 7 === $id ) {
						self::connection_pane( $data );
						continue;
					}
					$flat                        = array_merge( ...array_column( $view[2], 1 ) );
					list( $shown, $unavailable ) = self::partition( $flat );
					$scope                       = $id < 3 ? __( 'Current request', 'site-internals' ) : ( $id < 5 ? __( 'Server-wide', 'site-internals' ) : __( 'This site · last 15 min', 'site-internals' ) );
					if ( ! $id ) {
						$scope         = __( 'Available sources', 'site-internals' );
						list( $shown ) = self::partition( array_merge( array_slice( $flat, 0, 2 ), $views[1][2][1][1], array_slice( $views[1][2][0][1], 2 ), $views[2][2][0][1] ) );
					}
					?>
					<div class="ws-pane" data-ws-pane="<?php echo esc_attr( $id ); ?>" <?php echo $id ? 'hidden' : ''; ?>>
						<div class="box ws-bar pane"><div class="ws-title"><?php self::icon( $icons[ $id ] ); ?><div><h3><?php echo esc_html( $view[0] ); ?></h3><small><?php echo esc_html( $view[1] . ' · ' . $counts[ $id ] . ' ' . __( 'readings available', 'site-internals' ) ); ?></small></div></div><em><?php echo esc_html( $scope ); ?></em></div>
						<?php
						if ( 6 === $id ) {
							?>
							<div class="box ws-bar pane ws-check">
								<div><b><?php esc_html_e( 'WordPress object cache', 'site-internals' ); ?></b>
								<em><?php echo esc_html( function_exists( 'wp_using_ext_object_cache' ) && wp_using_ext_object_cache() ? __( 'External cache in use', 'site-internals' ) : __( 'Default or unreported', 'site-internals' ) ); ?></em>
								<small><?php esc_html_e( 'Object caching is separate from HTTP page caching.', 'site-internals' ); ?></small>
								<?php if ( array_intersect( array( 'mod_cache', 'cache_module', 'mod_cache_disk', 'mod_cache_socache' ), $modules ) ) : ?>
									<em><?php esc_html_e( 'Apache cache module loaded · use unverified', 'site-internals' ); ?></em>
								<?php endif; ?></div>
								<button type="button" data-ws-go="7"><?php esc_html_e( 'Check public cache headers →', 'site-internals' ); ?></button>
							</div>
							<?php
						}
						self::cards( array_slice( $shown, 0, 4 ), true );
						$panels = array();
						foreach ( $view[2] as $group ) {
							list( $values ) = self::partition( $group[1] );
							if ( $values ) {
								$panels[] = array( $group, $values );
							}
						}
						$pair = ( 1 === $id || 2 === $id ) && count( $panels ) >= 2;
						foreach ( $panels as $index => list( $group, $values ) ) {
							if ( $pair && 0 === $index ) {
								echo '<div class="two">';
							}
							$open = $pair && $index < 2;
							echo $open ? '<details class="entry" open>' : '<details class="entry">';
							echo '<summary>';
							self::icon( $icons[ $group[2] ?? $id ] );
							echo esc_html( $group[0] ) . '<span class="ws-chips">';
							if ( ! $id ) {
								$target = $group[2];
								echo '<em>' . esc_html( $hints[ $target ] ?? $views[ $target ][1] ) . '</em><em>' . esc_html( $counts[ $target ] ) . '</em>';
							} else {
								foreach ( array_slice( $values, 0, 2 ) as $row ) {
									echo '<em>' . esc_html( $row[0] . ': ' . $row[2] ) . '</em>';
								}
							}
							echo '</span></summary>';
							if ( ! $id ) {
								self::meter( __( 'Reading availability', 'site-internals' ), 100 * count( $values ) / count( $group[1] ) );
								echo '<button type="button" data-ws-go="' . esc_attr( $target ) . '">' . esc_html__( 'View category →', 'site-internals' ) . '</button>';
							} elseif ( 3 === $id && 0 === $index && $series ) {
								echo '<div class="chart">' . esc_html__( 'Requests per second · recent minute averages', 'site-internals' ) . '<div class="hist">';
								foreach ( $series as $rate ) {
									echo '<i title="' . esc_attr( $rate ) . '" style="height:' . esc_attr( round( 100 * $rate / max( 1, max( $series ) ) ) ) . '%"></i>';
								}
								echo '</div></div>';
							}
							if ( 5 === $id && $group === $view[2][0] ) {
								self::traffic_chart( $data );
							}
							foreach ( $values as $row ) {
								if ( $id && is_string( $row[2] ) && preg_match( '/^([0-9.]+)%$/D', $row[2], $matches ) ) {
									self::meter( $row[0], (float) $matches[1] );
								}
							}
							self::cards( $id ? $values : array_slice( $values, 0, 4 ) );
							if ( 1 === $id && $modules && $group === $view[2][2] ) {
								echo '<div class="mod">';
								foreach ( $modules as $module ) {
									echo '<em>' . esc_html( $module ) . '</em>';
								}
								echo '</div>';
							}
							echo '</details>';
							if ( $pair && 1 === $index ) {
								echo '</div>';
							}
						}
						self::missing( $unavailable, $notes );
						?>
						<div class="ws-flex note">
						<?php
						self::icon( 3 );
						if ( 3 === $id || 4 === $id ) {
							esc_html_e( 'Server-wide readings may include other sites. Rates need consecutive minute samples.', 'site-internals' );
						} elseif ( 6 === $id ) {
							esc_html_e( 'Site log counts cover the last 15 minutes. Error groups can overlap. A public response may come from a different cache layer.', 'site-internals' );
						} elseif ( $id >= 5 ) {
							esc_html_e( 'Only site-specific log aggregates are shown. Missing values are not zero.', 'site-internals' );
						} else {
							esc_html_e( 'Missing readings indicate limited visibility. They do not imply a fault.', 'site-internals' );
						}
						?>
						</div>
					</div>
				<?php endforeach; ?>
				</div>
			</div>
		</div></section>
		<?php
	}
}
