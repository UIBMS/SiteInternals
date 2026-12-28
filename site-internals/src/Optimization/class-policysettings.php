<?php
/**
 * Policy settings definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Optimization;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once __DIR__ . '/class-settings.php';
require_once __DIR__ . '/class-scope.php';

/** Opt-in native Core policies only. Retired section records are never executed. */
final class PolicySettings {

	const OPTION   = 'uibms_wpi_optimization_policies';
	const HISTORY  = 'uibms_wpi_optimization_policy_history';
	const SECTIONS = array( 'core' );
	const CORE     = array( 'emoji', 'embeds', 'dashicons', 'migrate', 'blocks', 'global_styles', 'revisions', 'autosave', 'heartbeat_admin', 'heartbeat_front' );
	const FRONT    = array( 'emoji', 'embeds', 'dashicons', 'migrate', 'blocks', 'global_styles', 'heartbeat_front' );
	/**
	 * Ids.
	 *
	 * @param string $section Section.
	 * @return array
	 */
	public static function ids( string $section ): array {
		return 'core' === $section ? self::CORE : array();
	}

	/**
	 * Blank.
	 *
	 * @return array
	 */
	public static function blank(): array {
		return array(
			'page'     => 0,
			'modified' => '',
			'context'  => '',
			'paused'   => false,
			'rules'    => array(),
		);}

	/**
	 * Needs page.
	 *
	 * @param string $section Section.
	 * @param array  $rules Rules.
	 * @return bool
	 */
	public static function needs_page( string $section, array $rules ): bool {
		return 'core' === $section && (bool) array_intersect( self::FRONT, array_keys( $rules ) );
	}

	/**
	 * Choices.
	 *
	 * @param string $id Id.
	 * @return array
	 */
	public static function choices( string $id ): array {
		if ( 'revisions' === $id ) {
			return array( '5', '10', '20', '30' );
		}
		if ( 'autosave' === $id || 'heartbeat_admin' === $id || 'heartbeat_front' === $id ) {
			return array( '60', '90', '120' );
		}
		return array();
	}

	/**
	 * Value.
	 *
	 * @param string $section Section.
	 * @param string $id Id.
	 * @param string $value Value.
	 * @return string|null
	 */
	public static function value( string $section, string $id, string $value ): ?string {
		if ( ! in_array( $id, self::ids( $section ), true ) ) {
			return null;
		}
		$choices = self::choices( $id );
		return in_array( $value, $choices ? $choices : array( '1' ), true ) ? $value : null;
	}

	/**
	 * Read.
	 *
	 * @return array
	 */
	public static function read(): array {
		$raw = get_option( self::OPTION, array() );
		$out = array();
		foreach ( self::SECTIONS as $section ) {
			$out[ $section ] = self::blank();
			$config          = is_array( $raw ) ? ( $raw[ $section ] ?? null ) : null;
			if ( ! is_array( $config ) || ! is_array( $config['rules'] ?? null ) || count( $config['rules'] ) > count( self::ids( $section ) ) || ! is_int( $config['page'] ?? null ) || ! is_string( $config['modified'] ?? null ) || ! is_string( $config['context'] ?? null ) || ! is_bool( $config['paused'] ?? null ) ) {
				continue;
			}
			foreach ( $config['rules'] as $id => $rule ) {
				if ( ! is_string( $id ) || ! is_string( $rule ) || self::value( $section, $id, $rule ) !== $rule ) {
					continue 2;
				}
			}
			if ( isset( $config['scope'] ) && ! Scope::valid( $config ) ) {
				continue;
			}
			$out[ $section ] = array_intersect_key( $config, self::blank() + array( 'scope' => null ) );
		}
		return $out;
	}

	/**
	 * Fingerprint.
	 *
	 * @param array $config Config.
	 * @return string
	 */
	public static function fingerprint( array $config ): string {
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- Preserve the existing persisted configuration fingerprint byte format; only hashes are stored, not unserialized executable objects.
		return hash( 'sha256', serialize( $config ) );}

	/**
	 * Context valid.
	 *
	 * @param array $config Config.
	 * @return bool
	 */
	public static function context_valid( array $config ): bool {
		return ! is_multisite() && ! Settings::bypass() && ! $config['paused'] && $config['rules'] && hash_equals( Settings::context(), $config['context'] );
	}

	/**
	 * Page valid.
	 *
	 * @param array $config Config.
	 * @return bool
	 */
	public static function page_valid( array $config ): bool {
		if ( isset( $config['scope'] ) ) {
			return self::context_valid( $config ) && Scope::valid( $config );
		}
		$page = Settings::page( $config['page'] );
		return self::context_valid( $config ) && null !== $page && $page->post_modified_gmt === $config['modified'];
	}

	/**
	 * Save.
	 *
	 * @param array  $old Old.
	 * @param array  $next Next.
	 * @param string $section Section.
	 * @param string $action Action.
	 * @return bool
	 */
	public static function save( array $old, array $next, string $section, string $action ): bool {
		if ( self::fingerprint( self::read() ) !== self::fingerprint( $old ) ) {
			return false;
		}
		if ( $old === $next ) {
			return true;
		}
		update_option( self::OPTION, $next, true );
		if ( self::read() !== $next ) {
			return false;
		}
		$history = get_option( self::HISTORY, array() );
		$history = is_array( $history ) ? array_slice( $history, 0, 9 ) : array();
		array_unshift(
			$history,
			array(
				'at'      => time(),
				'section' => $section,
				'action'  => $action,
				'before'  => array_keys( $old[ $section ]['rules'] ?? array() ),
				'after'   => array_keys( $next[ $section ]['rules'] ?? array() ),
			)
		);
		update_option( self::HISTORY, $history, false );
		return true;
	}

	/**
	 * Pause stored Core policies and record verified section-level history.
	 *
	 * @param int $revision Pending lifecycle revision, stable across retries.
	 * @return bool
	 */
	public static function pause_for_module( int $revision ): bool {
		$old = self::read();
		$raw = get_option( self::OPTION, array() );
		foreach ( $old as $section => $config ) {
			if ( ! $config['rules'] ) {
				continue;
			}
			if ( ! $config['paused'] ) {
				$raw[ $section ]['paused'] = true;
				update_option( self::OPTION, $raw, true );
				if ( ! self::read()[ $section ]['paused'] ) {
					return false;
				}
			}
			$history = get_option( self::HISTORY, array() );
			$history = is_array( $history ) ? $history : array();
			$last    = $history[0] ?? array();
			if ( ( $last['module_revision'] ?? null ) === $revision && ( $last['section'] ?? null ) === $section ) {
				continue;
			}
			$history = array_slice( $history, 0, 9 );
			array_unshift(
				$history,
				array(
					'at'              => time(),
					'section'         => $section,
					'action'          => 'pause',
					'before'          => array_keys( $config['rules'] ),
					'after'           => array_keys( $config['rules'] ),
					'module_revision' => $revision,
				)
			);
			update_option( self::HISTORY, $history, false );
			if ( get_option( self::HISTORY, array() ) !== $history ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Lifecycle.
	 */
	public static function lifecycle(): void {
		$old  = self::read();
		$next = $old;
		foreach ( $next as &$config ) {
			if ( $config['rules'] ) {
				$config['paused'] = true;
			}
		}
		unset( $config );
		if ( $next !== $old ) {
			self::save( $old, $next, 'all', 'pause' );
		}
	}
}
