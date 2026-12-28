<?php
/**
 * Site-local module choices.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Modules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-registry.php';

/**
 * Internal persistence only. No request handler or automatic initialization.
 */
final class State {

	/** A single non-autoloaded option per site. */
	const OPTION = 'uibms_wpi_module_state';

	/** Storage format, independent of the plugin version. */
	const SCHEMA = 1;

	/**
	 * Check a list of explicit site administrator choices.
	 *
	 * @param array $ids Candidate disabled IDs.
	 * @return bool
	 */
	private static function valid( array $ids ): bool {
		$seen = array();
		foreach ( $ids as $index => $id ) {
			if ( count( $seen ) !== $index || ! is_string( $id ) || 'shell' === $id
				|| ! isset( Registry::DEPENDENCIES[ $id ] ) || isset( $seen[ $id ] ) ) {
				return false;
			}
			$seen[ $id ] = true;
		}
		return true;
	}

	/**
	 * Read without migrating, repairing or caching across switched blogs.
	 *
	 * @return array|null Disabled IDs, or null on invalid state.
	 */
	public static function read(): ?array {
		$missing = new \stdClass();
		$value   = get_option( self::OPTION, $missing );
		if ( $missing === $value ) {
			return array();
		}
		if ( ! is_array( $value ) || 2 !== count( $value ) || self::SCHEMA !== ( $value['schema'] ?? null )
			|| ! is_array( $value['disabled'] ?? null ) || ! self::valid( $value['disabled'] ) ) {
			return null;
		}
		return $value['disabled'];
	}

	/**
	 * Observe one surface without registering hooks or enforcing the result.
	 *
	 * @param string $surface Surface type.
	 * @param string $key     Exact identifier.
	 * @return array Owner IDs and status, empty for an unknown surface.
	 */
	public static function observe( string $surface, string $key ): array {
		$owners = Registry::owners( $surface, $key );
		if ( ! $owners ) {
			return array();
		}
		$multisite = is_multisite();
		if ( $multisite && in_array( $key, Registry::SINGLE_SITE_OPERATIONS[ $surface ] ?? array(), true ) ) {
			return array_fill_keys( $owners, 'unsupported' );
		}
		$snapshot = Registry::snapshot( self::read(), $multisite );
		return array_intersect_key( $snapshot, array_flip( $owners ) );
	}

	/**
	 * Resolve the current site on each boundary, including switched CLI sites.
	 *
	 * @return array
	 */
	public static function availability(): array {
		return Registry::snapshot( self::read(), is_multisite() );
	}

	/**
	 * Require every owner of a known operation.
	 *
	 * @param string $surface Registry surface.
	 * @param mixed  $key     Exact identifier.
	 * @return bool
	 */
	public static function allows( string $surface, $key ): bool {
		$owners = is_string( $key ) ? self::observe( $surface, $key ) : array();
		return ! empty( $owners ) && ! array_diff( $owners, array( 'available' ) );
	}

	/**
	 * Check a diagnostic against one site snapshot before exposing evidence.
	 *
	 * @param array  $available Availability by module.
	 * @param string $check     Diagnostic identifier.
	 * @return bool
	 */
	public static function evidence( array $available, string $check ): bool {
		$owners = array(
			'runtime'  => 'php',
			'database' => 'database',
			'core'     => 'core',
			'function' => 'core',
			'health'   => 'health',
		);
		$prefix = explode( '.', $check, 2 )[0];
		return isset( $owners[ $prefix ] ) && 'available' === ( $available[ $owners[ $prefix ] ] ?? null );
	}

	/**
	 * Store a complete list for the current site from a trusted caller.
	 *
	 * No HTTP entry point. Future UI must check POST, nonce and lifecycle
	 * preconditions before calling. Never overwrite an unknown schema.
	 *
	 * @param array $ids Disabled module IDs.
	 * @return bool Whether the requested state is confirmed.
	 */
	public static function save( array $ids ): bool {
		if ( ! current_user_can( 'manage_options' ) || is_network_admin() || is_user_admin()
			|| ( is_multisite() && ms_is_switched() ) || ! self::valid( $ids ) ) {
			return false;
		}
		$current = self::read();
		if ( null === $current ) {
			return false;
		}
		sort( $ids, SORT_STRING );
		if ( $current === $ids ) {
			return true;
		}
		$value = array(
			'schema'   => self::SCHEMA,
			'disabled' => $ids,
		);
		update_option( self::OPTION, $value, false );
		return self::read() === $ids;
	}
}
