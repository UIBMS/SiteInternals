<?php
/**
 * Anonymous, on-demand observation of the configured public homepage.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-nativeprobe.php';

/** No caller-provided destination, cookies, redirect following or body processing. */
final class WebConnection {
	/**
	 * Constrain the socket to a validated public IPv4 address, including on PHP 7.4.
	 *
	 * @param string $ip Resolved IPv4 address.
	 */
	private static function public_address( string $ip ): bool {
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return false;
		}
		list( $a, $b, $c ) = array_map( 'intval', explode( '.', $ip ) );
		return '168.63.129.16' !== $ip && $a > 0 && $a < 224 && 127 !== $a
			&& ! ( 100 === $a && $b >= 64 && $b <= 127 )
			&& ! ( 169 === $a && 254 === $b )
			&& ! ( 192 === $a && ( ( 0 === $b && in_array( $c, array( 0, 2 ), true ) ) || ( 88 === $b && 99 === $c ) ) )
			&& ! ( 198 === $a && ( in_array( $b, array( 18, 19 ), true ) || ( 51 === $b && 100 === $c ) ) )
			&& ! ( 203 === $a && 0 === $b && 113 === $c );
	}

	/**
	 * Set the remaining socket budget before each blocking operation.
	 *
	 * @param resource $stream Open connection stream.
	 * @param float    $end    Absolute deadline in seconds.
	 */
	private static function budget( $stream, float $end ): bool {
		$left = $end - microtime( true );
		return $left > 0 && stream_set_timeout( $stream, (int) $left, (int) ( 1000000 * ( $left - (int) $left ) ) );
	}

	/**
	 * Open a pinned connection. Verify trust and DNS name before sending HTTP.
	 *
	 * @param string $ip       Resolved IPv4 address.
	 * @param string $host     Validated public hostname.
	 * @param bool   $https    Whether TLS is required.
	 * @param float  $end      Absolute deadline in seconds.
	 * @param array  $out      Collected evidence, updated in place.
	 * @param bool   $offer_h2 Whether to offer HTTP/2 during negotiation.
	 */
	private static function connect( string $ip, string $host, bool $https, float $end, array &$out, bool $offer_h2 = false ) {
		$ssl     = array(
			'peer_name'               => $host,
			'verify_peer'             => true,
			'verify_peer_name'        => true,
			'allow_self_signed'       => false,
			'SNI_enabled'             => true,
			'capture_peer_cert'       => true,
			'capture_peer_cert_chain' => true,
			'alpn_protocols'          => $offer_h2 ? 'h2,http/1.1' : 'http/1.1',
		);
		$context = stream_context_create( array( 'ssl' => $ssl ) );
		$start   = microtime( true );
		if ( $start >= $end ) {
			return false;
		}
		// Literal validated IP only. The hostname is used for SNI and verification.
		// These streams carry verified network traffic. WP_Filesystem cannot operate on TLS sockets.
		$stream = NativeProbe::attempt( static fn() => stream_socket_client( 'tcp://' . $ip . ( $https ? ':443' : ':80' ), $errno, $error, min( 3, $end - $start ), STREAM_CLIENT_CONNECT, $context ) );
		if ( ! $stream ) {
			return false;
		}
		$connected  = microtime( true );
		$out['tcp'] = ( $connected - $start ) * 1000;
		if ( $https ) {
			if ( ! self::budget( $stream, $end ) || true !== NativeProbe::attempt( static fn() => stream_socket_enable_crypto( $stream, true, STREAM_CRYPTO_METHOD_TLS_CLIENT ) ) ) {
				$out['trust'] = __( 'TLS or certificate check failed', 'site-internals' );
				unset( $stream );
				return false;
			}
			$out['handshake'] = ( microtime( true ) - $connected ) * 1000;
			$out['trust']     = __( 'Chain and hostname verified', 'site-internals' );
			$crypto           = stream_get_meta_data( $stream )['crypto'] ?? array();
			$out['tls']       = $crypto['protocol'] ?? null;
			$out['cipher']    = $crypto['cipher_name'] ?? null;
			$out['alpn']      = $crypto['alpn_protocol'] ?? null;
			if ( ! $offer_h2 ) {
				self::certificate( stream_context_get_options( $stream )['ssl'], $out );
			}
		}
		return $stream;
	}

	/**
	 * Keep only display fields from the authenticated leaf.
	 *
	 * @param array $ssl Verified peer certificate context.
	 * @param array $out Collected evidence, updated in place.
	 */
	private static function certificate( array $ssl, array &$out ): void {
		if ( ! isset( $ssl['peer_certificate'] ) || ! function_exists( 'openssl_x509_parse' ) ) {
			return;
		}
		$cert = NativeProbe::attempt( static fn() => openssl_x509_parse( $ssl['peer_certificate'] ) );
		if ( ! is_array( $cert ) ) {
			return;
		}
		foreach ( array( 'subject', 'issuer' ) as $key ) {
			$name = $cert[ $key ]['CN'] ?? $cert[ $key ]['O'] ?? null;
			if ( is_string( $name ) && strlen( $name ) <= 200 ) {
				$out[ $key ] = sanitize_text_field( $name );
			}
		}
		if ( isset( $cert['validFrom_time_t'], $cert['validTo_time_t'] ) ) {
			$out['from'] = gmdate( 'Y-m-d H:i:s', $cert['validFrom_time_t'] );
			$out['to']   = gmdate( 'Y-m-d H:i:s', $cert['validTo_time_t'] );
			$out['days'] = (int) floor( ( $cert['validTo_time_t'] - time() ) / DAY_IN_SECONDS );
		}
		$out['signature'] = $cert['signatureTypeSN'] ?? null;
		if ( isset( $ssl['peer_certificate_chain'] ) ) {
			$out['chain'] = count( $ssl['peer_certificate_chain'] );
		}
	}

	/**
	 * Convert cache header hints to fixed labels. Never return host IDs, keys or raw detail.
	 *
	 * @param array $headers Allowlisted header fields.
	 * @param array $out     Collected evidence, updated in place.
	 */
	private static function cache_evidence( array $headers, array &$out ): void {
		$signals = array(
			'x-litespeed-cache'      => 'ls_cache',
			'x-fastcgi-cache'        => 'fastcgi',
			'x-fastcgi-cache-status' => 'fastcgi',
			'x-proxy-cache'          => 'proxy_cache',
			'x-cache'                => 'shared_cache',
			'cf-cache-status'        => 'edge_cache',
		);
		foreach ( $signals as $name => $key ) {
			$states = array();
			foreach ( $headers[ $name ] ?? array() as $value ) {
				foreach ( explode( ',', $value ) as $item ) {
					if ( preg_match( '/^\s*(HIT|MISS|BYPASS|EXPIRED|STALE|UPDATING|REVALIDATED|DYNAMIC|PASS|UNCACHEABLE)(?:\s|$)/i', $item, $match ) ) {
						$states[] = strtoupper( $match[1] );
					}
				}
			}
			if ( $states ) {
				$out[ $key ] = implode( ' / ', array_unique( array_slice( $states, 0, 4 ) ) );
			}
		}
		if ( isset( $headers['x-varnish'] ) || preg_match( '/\bvarnish\b/i', implode( ',', $headers['via'] ?? array() ) ) ) {
			$out['varnish'] = __( 'Varnish header observed', 'site-internals' );
		}
		if ( isset( $headers['x-cache-detail'] ) && preg_match( '/\b(?:cache hit|cache miss|cached entity|cacheable|revalidation|mod_cache)\b/i', implode( ',', $headers['x-cache-detail'] ) ) ) {
			$out['apache_cache'] = __( 'Compatible header observed', 'site-internals' );
		}
		if ( preg_match( '/^\d{1,12}$/D', $headers['age'][0] ?? '', $match ) ) {
			$out['age'] = $match[0] . ' s';
		}
		foreach ( $headers['cache-status'] ?? array() as $value ) {
			if ( preg_match( '/;\s*hit\s*(?=;|,|$)/i', $value ) ) {
				$out['standard_hit'] = __( 'HIT reported', 'site-internals' );
			}
			if ( preg_match( '/;\s*fwd=(miss|uri-miss|vary-miss|bypass|stale|request|method|partial)\s*(?=;|,|$)/i', $value, $match ) ) {
				$out['forward'] = strtoupper( $match[1] );
			}
		}
	}

	/**
	 * Report allowlisted response metadata only. Never return Location or cookies.
	 *
	 * @param string $block Final HTTP response header block.
	 * @param array  $out   Collected evidence, updated in place.
	 */
	private static function headers( string $block, array &$out ): bool {
		$lines = explode( "\r\n", $block );
		if ( ! preg_match( '~^HTTP/(1\.[01]) ([2-5]\d\d)\b~', array_shift( $lines ), $match ) ) {
			return false;
		}
		$out['http']   = 'HTTP/' . $match[1];
		$out['status'] = (int) $match[2];
		$headers       = array();
		foreach ( $lines as $line ) {
			if ( false !== strpos( $line, ':' ) ) {
				list( $key, $value ) = explode( ':', $line, 2 );
				$key                 = strtolower( $key );
				if ( in_array( $key, array( 'content-encoding', 'content-length', 'content-type', 'location', 'alt-svc', 'strict-transport-security', 'cache-control', 'x-cache', 'x-litespeed-cache', 'x-fastcgi-cache', 'x-fastcgi-cache-status', 'x-proxy-cache', 'x-cache-detail', 'x-varnish', 'via', 'age', 'cf-cache-status', 'cache-status' ), true ) ) {
					$headers[ $key ][] = trim( $value );
				}
			}
		}
		self::cache_evidence( $headers, $out );
		$redirect        = in_array( $out['status'], array( 301, 302, 303, 307, 308 ), true );
		$out['redirect'] = $redirect ? ( ! empty( $headers['location'][0] ) ? __( 'Redirect received · stopped', 'site-internals' ) : __( 'Missing Location', 'site-internals' ) ) : __( 'No redirect', 'site-internals' );
		$encoding        = implode( ', ', $headers['content-encoding'] ?? array( 'identity' ) );
		if ( preg_match( '/^[a-z0-9, -]{1,60}$/iD', $encoding ) ) {
			$out['encoding'] = $encoding;
		}
		if ( preg_match( '~^[a-z0-9.+-]+/[a-z0-9.+-]+$~iD', trim( explode( ';', $headers['content-type'][0] ?? '' )[0] ), $m ) ) {
			$out['type'] = $m[0];
		}
		if ( 1 === count( $headers['content-length'] ?? array() ) && preg_match( '/^\d{1,15}$/D', $headers['content-length'][0], $m ) ) {
			$out['length'] = $m[0] . ' B';
		}
		$out['hsts'] = isset( $headers['strict-transport-security'] ) ? __( 'Present', 'site-internals' ) : __( 'Absent', 'site-internals' );
		if ( preg_match_all( '/(?:^|,)\s*(private|public|no-store|no-cache|must-revalidate|max-age=\d+)\s*(?=,|$)/i', implode( ',', $headers['cache-control'] ?? array() ), $m ) ) {
			$out['cache'] = implode( ', ', array_unique( array_slice( $m[1], 0, 6 ) ) );
		}
		$alt        = implode( ',', $headers['alt-svc'] ?? array() );
		$out['alt'] = '' === $alt ? __( 'Absent', 'site-internals' ) : __( 'Present', 'site-internals' );
		$out['h3']  = __( 'Not advertised', 'site-internals' );
		if ( preg_match_all( '/(?:^|,)\s*(h3(?:-\d+)?|h2)\s*=\s*"[^"]{1,255}"([^,]*)/i', $alt, $matches, PREG_SET_ORDER ) ) {
			$protocols = array();
			foreach ( $matches as $item ) {
				$protocols[] = strtolower( $item[1] );
				if ( 'h3' === strtolower( $item[1] ) && ! preg_match( '/;\s*ma\s*=\s*0+(?:\s*;|\s*$)/i', $item[2] ) ) {
					$out['h3'] = __( 'Advertised · unverified', 'site-internals' );
				}
			}
			$out['alt'] = implode( ', ', array_slice( array_unique( $protocols ), 0, 5 ) );
		}
		return true;
	}

	/**
	 * Read at most 32 KiB through the final header terminator, skipping interim replies.
	 *
	 * @param resource $stream Open connection stream.
	 * @param float    $end    Absolute deadline in seconds.
	 * @param float    $start  Request start time in seconds.
	 * @param array    $out    Collected evidence, updated in place.
	 */
	private static function response( $stream, float $end, float $start, array &$out ): bool {
		$buffer = '';
		$left   = 32768;
		while ( $left > 0 && self::budget( $stream, $end ) ) {
			$chunk = NativeProbe::attempt(
				static fn() => isset( $out['ttfb'] ) ? fgets( $stream, min( 4097, $left + 1 ) ) : fgetc( $stream )
			);
			if ( false === $chunk || '' === $chunk ) {
				return false;
			}
			if ( ! isset( $out['ttfb'] ) ) {
				$out['ttfb'] = ( microtime( true ) - $start ) * 1000;
			}
			$left   -= strlen( $chunk );
			$buffer .= $chunk;
			while ( true ) {
				$pos = strpos( $buffer, "\r\n\r\n" );
				if ( false === $pos ) {
					break;
				}
				$block  = substr( $buffer, 0, $pos );
				$buffer = substr( $buffer, $pos + 4 );
				if ( ! preg_match( '~^HTTP/1\.[01] 1\d\d\b~', $block ) ) {
					$out['elapsed'] = ( microtime( true ) - $start ) * 1000;
					$out['size']    = ( $pos + 4 ) . ' B';
					return self::headers( $block, $out );
				}
			}
		}
		return false;
	}

	/** Run only after module, authorization, intent and nonce checks. */
	public static function inspect(): array {
		$out = array( 'time' => gmdate( 'Y-m-d H:i:s' ) . ' UTC' );
		$url = home_url( '/' );
		if ( ( defined( 'WP_HTTP_BLOCK_EXTERNAL' ) && WP_HTTP_BLOCK_EXTERNAL ) || ( defined( 'WP_PROXY_HOST' ) && WP_PROXY_HOST ) ) {
			return $out + array( 'error' => __( 'Skipped due to the WordPress network policy or proxy.', 'site-internals' ) );
		}
		if ( ! is_string( $url ) || strlen( $url ) > 2048 || ! preg_match( '~\A(https?)://([a-z0-9.-]+)(?::(80|443))?(/[a-z0-9/_.%+-]*)\z~i', $url, $parts ) ) {
			return $out + array( 'error' => __( 'A public homepage on a standard port is required.', 'site-internals' ) );
		}
		$host  = strtolower( $parts[2] );
		$https = 'https' === strtolower( $parts[1] );
		if ( ! function_exists( 'filter_var' ) || ! filter_var( $host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME ) || ! preg_match( '/\.[a-z]{2,63}$/D', $host ) || ( $parts[3] && ( $https ? 443 : 80 ) !== (int) $parts[3] ) ) {
			return $out + array( 'error' => __( 'Unsupported public hostname or port.', 'site-internals' ) );
		}
		foreach ( array( 'gethostbynamel', 'fprintf', 'fgetc', 'fgets', 'stream_socket_client', 'stream_set_timeout', 'stream_context_create', 'stream_socket_enable_crypto', 'stream_get_meta_data', 'stream_context_get_options' ) as $fn ) {
			if ( ! function_exists( $fn ) ) {
				return $out + array( 'error' => __( 'This host restricts network diagnostics.', 'site-internals' ) );
			}
		}
		$start      = microtime( true );
		$end        = $start + 8;
		$ips        = NativeProbe::attempt( static fn() => gethostbynamel( $host . '.' ) );
		$out['dns'] = ( microtime( true ) - $start ) * 1000;
		if ( ! $ips || count( $ips ) > 64 || array_filter( $ips, array( self::class, 'public_address' ) ) !== $ips ) {
			return $out + array( 'error' => __( 'A public IPv4 address could not be verified.', 'site-internals' ) );
		}
		$stream = self::connect( $ips[0], $host, $https, $end, $out );
		if ( ! $stream ) {
			return $out + array( 'error' => __( 'Connection or TLS verification failed. No HTTP request was sent.', 'site-internals' ) );
		}
		try {
			$request = "GET {$parts[4]} HTTP/1.1\r\nHost: {$host}\r\nUser-Agent: Site-Internals/1\r\nAccept-Encoding: gzip, br, deflate\r\nConnection: close\r\n\r\n";
			$sent    = microtime( true );
			if ( ! self::budget( $stream, $end ) || strlen( $request ) !== NativeProbe::attempt( static fn() => fprintf( $stream, '%s', $request ) ) || ! self::response( $stream, $end, $start, $out ) ) {
				return $out + array( 'error' => __( 'Response headers were incomplete, oversized or unavailable.', 'site-internals' ) );
			}
		} finally {
			unset( $stream );
		}
		if ( isset( $out['ttfb'] ) ) {
			$out['wait'] = max( 0, $out['ttfb'] - 1000 * ( $sent - $start ) );
		}
		if ( $https && microtime( true ) < $end ) {
			$offer = array();
			$test  = self::connect( $ips[0], $host, true, $end, $offer, true );
			if ( $test ) {
				$protocols         = array(
					'h2'       => 'HTTP/2 (h2)',
					'http/1.1' => 'HTTP/1.1',
				);
				$out['negotiated'] = $protocols[ $offer['alpn'] ?? '' ] ?? null;
				unset( $test );
			}
		}
		return $out;
	}
}
