<?php
/**
 * Php performance definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;

require_once __DIR__ . '/engine.php';
require_once __DIR__ . '/class-runtimediagnostics.php';
require_once __DIR__ . '/class-infrastructure.php';

/** Read-only local observations for the authorized PHP admin sampling request.
 * No frontend registration, storage, network, process listing or configuration writes. */
final class PhpPerformance {

	/**
	 * Count value.
	 *
	 * @param mixed $value Value.
	 * @return int|null
	 */
	private static function count_value( $value ): ?int {
		return is_int( $value ) && $value >= 0 && $value <= 9007199254740991 ? $value : null; }

	/**
	 * Read fpm_get_status carefully: it may return per-process private fields. Never serialize,
	 * retain or traverse them. Whitelist only aggregate integer counters.
	 *
	 * @param array  $raw Raw.
	 * @param string $secret Secret.
	 * @param string $host Host.
	 * @return array
	 */
	public static function fpm( array $raw, string $secret, string $host ): array {
		$out = array();
		foreach ( array(
			'active-processes' => 'active',
			'idle-processes'   => 'idle',
			'total-processes'  => 'total',
			'listen-queue'     => 'queue',
			'accepted-conn'    => 'accepted',
		) as $from => $to ) {
			$n = self::count_value( $raw[ $from ] ?? null );
			if ( null !== $n ) {
				$out[ $to ] = $n;
			}
		}
		if ( isset( $out['active'], $out['idle'], $out['total'] ) &&
			( $out['active'] > $out['total'] || $out['idle'] > $out['total'] || $out['active'] + $out['idle'] !== $out['total'] ) ) {
			unset( $out['active'], $out['idle'], $out['total'] );
		}
		$start = self::count_value( $raw['start-time'] ?? null );
		$pool  = $raw['pool'] ?? null;
		if ( null !== $start && $start > 0 && is_string( $pool ) && '' !== $pool && strlen( $pool ) <= 128 && '' !== $secret && '' !== $host && strlen( $host ) <= 256 ) {
			$out['pool_token'] = hash_hmac( 'sha256', $host . "\0" . $pool . "\0" . $start, $secret );
		}
		return $out;
	}

	/**
	 * Collect.
	 *
	 * @param bool $include_request Include request.
	 * @throws \RuntimeException On failure.
	 * @return array
	 */
	public static function collect( bool $include_request = true ): array {
		if ( ! Infrastructure::permitted() ) {
			throw new \RuntimeException( 'Restricted' );
		}
		$out                  = array();
		$out['fpm_supported'] = PHP_SAPI === 'fpm-fcgi' && function_exists( 'fpm_get_status' );
		if ( $out['fpm_supported'] ) {
			try {
				// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Optional PHP-FPM metrics are restricted on some hosts; unavailable status is handled without exposing host diagnostics.
				$raw = @fpm_get_status();
				if ( is_array( $raw ) ) {
					// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Optional native host identity observation; false becomes unavailable rather than emitting host diagnostics.
					$host = function_exists( 'gethostname' ) ? @gethostname() : false;
					// Read configured constants only. wp_salt() can initialize
					// missing database options, which a read-only sample must not do.
					$key    = defined( 'NONCE_KEY' ) ? NONCE_KEY : null;
					$salt   = defined( 'NONCE_SALT' ) ? NONCE_SALT : null;
					$secret = is_string( $key ) && is_string( $salt ) && strlen( $key ) >= 32 && strlen( $salt ) >= 32 &&
						'put your unique phrase here' !== $key && 'put your unique phrase here' !== $salt && $key !== $salt
						? $key . "\0" . $salt : '';
					$out   += self::fpm( $raw, $secret, is_string( $host ) ? $host : '' );
				}
				unset( $raw );
			} catch ( \Throwable $e ) {
				/* Non-fatal fallback; keep caller resilient. */ unset( $e ); }
		}
		// Reuse the exact Infrastructure aggregate-only OPcache observation.
		$cache = Infrastructure::opcache_status();
		if ( ( $cache['opcache'] ?? null ) === true && ( $cache['op_status_reported'] ?? false ) ) {
			$d = $cache['op_details'] ?? array();
			foreach ( array( 'used', 'free', 'wasted', 'total' ) as $k ) {
				$v = $d[ $k ] ?? null;
				if ( is_numeric( $v ) && is_finite( (float) $v ) && $v >= 0 && $v <= 9007199254740991 ) {
					$out[ 'op_' . $k ] = (float) $v;
				}
			}
			$hit = $cache['op_hits'] ?? null;
			if ( is_numeric( $hit ) && is_finite( (float) $hit ) && $hit >= 0 && $hit <= 100 ) {
				$out['op_hits'] = (float) $hit;
			}
		}
		unset( $cache, $d );
		$limit = function_exists( 'ini_get' ) ? RuntimeDiagnostics::bytes( ini_get( 'memory_limit' ), true ) : null;
		if ( null !== $limit ) {
			$out['limit'] = $limit;
		}
		$out['opcache_supported'] = function_exists( 'opcache_get_status' );
		$out['time']              = microtime( true );
		if ( ! $include_request ) {
			return $out;
		}
		if ( function_exists( 'memory_get_usage' ) ) {
			$out['memory'] = memory_get_usage( true );
		}
		if ( function_exists( 'memory_get_peak_usage' ) ) {
			$out['peak'] = memory_get_peak_usage( true );
		}
		$now   = microtime( true );
		$start = RequestInput::number( 'REQUEST_TIME_FLOAT' );
		if ( is_float( $start ) || is_int( $start ) ) {
			$elapsed = ( $now - $start ) * 1000;
			if ( is_finite( $elapsed ) && $elapsed >= 0 ) {
				$out['elapsed'] = $elapsed;
			}
		}
		$out['time'] = $now;
		return $out;
	}
}
