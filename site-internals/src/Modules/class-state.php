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
		return self::record()['disabled'] ?? null;
	}

	/**
	 * Load the committed disabled list and its optional cleanup receipt.
	 *
	 * @return array|null
	 */
	public static function record(): ?array {
		$missing = new \stdClass();
		$value   = get_option( self::OPTION, $missing );
		if ( $missing === $value ) {
			return array(
				'schema'   => self::SCHEMA,
				'disabled' => array(),
			);
		}
		if ( ! is_array( $value ) || self::SCHEMA !== ( $value['schema'] ?? null )
			|| ! is_array( $value['disabled'] ?? null ) || ! self::valid( $value['disabled'] ) ) {
			return null;
		}
		$keys = array( 'schema', 'disabled', 'cleanup', 'revision' );
		if ( array_diff( array_keys( $value ), $keys ) ||
			( array_key_exists( 'revision', $value ) && ( ! is_int( $value['revision'] ) || $value['revision'] < 1 ) ) ) {
			return null;
		}
		if ( array_key_exists( 'cleanup', $value ) ) {
			$cleanup = $value['cleanup'];
			if ( ! isset( $value['revision'] ) || ! is_array( $cleanup ) || ! $cleanup
				|| ! self::valid( $cleanup ) || array_diff( $cleanup, $value['disabled'] ) ) {
				return null;
			}
		}
		return $value;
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
	 * Discard stale option caches before an explicit locked write.
	 */
	public static function refresh(): void {
		wp_cache_delete( self::OPTION, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
	}

	/**
	 * Site-level transition authority. The request entry point must check its own nonce.
	 *
	 * @return bool
	 */
	public static function permitted(): bool {
		return current_user_can( 'manage_options' ) && ! is_network_admin() && ! is_user_admin()
			&& ( ! is_multisite() || ! ms_is_switched() );
	}

	/**
	 * Internal storage boundary for the lifecycle coordinator.
	 *
	 * @param array $ids     Disabled module IDs.
	 * @param array $cleanup Disabled IDs whose cleanup still needs verification.
	 * @return bool
	 */
	public static function persist( array $ids, array $cleanup = array() ): bool {
		$current = self::record();
		if ( ! self::permitted() || null === $current || ! self::valid( $ids )
			|| ! self::valid( $cleanup ) || array_diff( $cleanup, $ids ) ) {
			return false;
		}
		sort( $ids, SORT_STRING );
		sort( $cleanup, SORT_STRING );
		$value = array(
			'schema'   => self::SCHEMA,
			'disabled' => $ids,
		);
		if ( $cleanup ) {
			$value['cleanup'] = $cleanup;
		}
		if ( array_diff_key( $current, array( 'revision' => true ) ) !== $value ) {
			$revision = $current['revision'] ?? 0;
			if ( PHP_INT_MAX === $revision ) {
				return false;
			}
			$value['revision'] = $revision + 1;
			update_option( self::OPTION, $value, false );
			self::refresh();
			return self::record() === $value;
		}
		return true;
	}
}
