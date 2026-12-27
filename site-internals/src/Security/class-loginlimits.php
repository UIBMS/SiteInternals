<?php
/**
 * Rate limiting for native interactive login.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Security;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-policy.php';
require_once __DIR__ . '/class-logincounter.php';
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';

use UIBMS\WPInternals\Support\RequestInput;

/** Reserve before WordPress checks credentials, and settle on native login success. */
final class LoginLimits {

	/**
	 * Enabled rules.
	 *
	 * @var array
	 */
	private static $rules = array();

	/**
	 * Trusted client-address configuration.
	 *
	 * @var array
	 */
	private static $client = array();

	/**
	 * One decision per native login request.
	 *
	 * @var array|null
	 */
	private static $decision = null;

	/**
	 * Register opt-in login protection.
	 *
	 * @param array $rules Enabled rules.
	 * @param array $state Security policy.
	 */
	public static function register( array $rules, array $state ): void {
		if ( is_admin() ) {
			add_action( 'admin_init', array( LoginCounter::class, 'upgrade' ) );
		}
		if ( ! Policy::direct_peer( $state ) ) {
			return;
		}
		self::$client = $state['client'];
		self::$rules  = $rules;
		add_filter( 'authenticate', array( self::class, 'reserve' ), 1, 3 );
		add_filter( 'wp_authenticate_user', array( self::class, 'enforce' ), 1 );
		add_filter( 'authenticate', array( self::class, 'enforce' ), PHP_INT_MAX );
		add_action( 'wp_login', array( self::class, 'succeeded' ) );
	}

	/**
	 * Resolve the client key for an eligible request.
	 *
	 * @return string|null Pseudonymous bucket key.
	 */
	private static function peer(): ?string {
		if ( 'wp-login.php' !== ( $GLOBALS['pagenow'] ?? '' ) || 'POST' !== RequestInput::server( 'REQUEST_METHOD', '' )
			|| ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_doing_ajax() ) {
			return null;
		}
		$ip = ClientAddress::address( self::$client );
		if ( null === $ip ) {
			return null;
		}
		$packed = inet_pton( $ip );
		if ( false === $packed ) {
			return null;
		}
		if ( 16 === strlen( $packed ) ) {
			$mapped = str_repeat( "\0", 10 ) . "\xff\xff";
			$packed = substr( $packed, 0, 12 ) === $mapped ? substr( $packed, 12 ) : substr( $packed, 0, 8 );
		}
		return hash_hmac( 'sha256', $packed, wp_salt( 'auth' ) );
	}

	/**
	 * Reserve a single interactive credential attempt.
	 *
	 * @param mixed  $user     Existing authentication result.
	 * @param string $username Login identifier.
	 * @param string $password Submitted password.
	 * @return mixed Authentication result.
	 */
	public static function reserve( $user, $username, $password ) {
		if ( null === self::$decision && is_string( $username ) && '' !== $username && is_string( $password ) && '' !== $password ) {
			$peer = self::peer();
			if ( null !== $peer ) {
				self::$decision = LoginCounter::reserve( $peer, self::$rules, time() ) + array( 'peer' => $peer );
			}
		}
		return self::enforce( $user );
	}

	/**
	 * Enforce the reservation even if another authenticator reset the result.
	 *
	 * @param mixed $user Authentication result.
	 * @return mixed Authentication result.
	 */
	public static function enforce( $user ) {
		$status = self::$decision['status'] ?? '';
		if ( 'limited' === $status || 'busy' === $status ) {
			return new \WP_Error( 'wpi_login_limited', __( 'Too many login attempts. Please try again later.', 'site-internals' ) );
		}
		return $user;
	}

	/** Release the successful request's own reservation. */
	public static function succeeded(): void {
		if ( 'reserved' !== ( self::$decision['status'] ?? '' ) ) {
			return;
		}
		$claim          = self::$decision;
		self::$decision = array( 'status' => 'settled' );
		LoginCounter::release( $claim['peer'], $claim['short_until'], $claim['long_until'] );
	}
}
