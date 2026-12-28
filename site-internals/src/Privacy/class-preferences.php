<?php
/**
 * Site-local, explicit privacy and uninstall preferences.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Privacy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;

/** Never loaded on default frontend requests. */
final class Preferences {

	const OPTION = 'uibms_wpi_privacy_preferences';

	/**
	 * Normalize persisted values. Only an exact, previously saved grant enables a feature.
	 *
	 * @param mixed $raw Stored preferences.
	 * @return array
	 */
	public static function normalize( $raw ): array {
		return array(
			'remote_icons'   => is_array( $raw ) && ( $raw['remote_icons'] ?? null ) === '1' ? '1' : '0',
			'uninstall_data' => is_array( $raw ) && ( $raw['uninstall_data'] ?? null ) === '1' ? '1' : '0',
		);
	}

	/**
	 * Read site preferences.
	 *
	 * @return array
	 */
	public static function read(): array {
		return self::normalize( get_option( self::OPTION, array() ) );
	}

	/**
	 * Legacy data ownership survives the product rename.
	 *
	 * @return bool
	 */
	public static function legacy_present(): bool {
		return in_array( 'wp-internals/wp-internals.php', (array) get_option( 'active_plugins', array() ), true )
			|| ( defined( 'WP_PLUGIN_DIR' ) && file_exists( WP_PLUGIN_DIR . '/wp-internals/wp-internals.php' ) );
	}

	/**
	 * Only administrators who can remove plugins can grant removal consent.
	 *
	 * @return bool
	 */
	public static function removal_allowed(): bool {
		return ! is_multisite() && current_user_can( 'manage_options' ) && current_user_can( 'delete_plugins' )
			&& current_user_can( 'activate_plugins' ) && ! self::legacy_present();
	}

	/**
	 * Native Settings form boundary: exact POST operation, capability and nonce.
	 *
	 * @return bool
	 */
	public static function save_request(): bool {
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'view_site_health_checks' )
			|| ( is_multisite() && ! is_super_admin() ) || 'POST' !== RequestInput::server( 'REQUEST_METHOD', '' )
			|| 'save_privacy' !== RequestInput::post( 'wpi_settings_action' )
			|| ! RequestInput::check_post_nonce( 'wpi_infrastructure_settings', 'wpi_settings_nonce' ) ) {
			return false;
		}
		return self::save( RequestInput::post( 'wpi_privacy_icons' ), RequestInput::post( 'wpi_privacy_uninstall' ) );
	}

	/**
	 * Store only exact scalar selections, after the caller validates the operation nonce.
	 *
	 * @param mixed $icons Remote icon selection.
	 * @param mixed $remove Uninstall selection, or null when the control is unavailable.
	 * @return bool
	 */
	private static function save( $icons, $remove ): bool {
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'view_site_health_checks' )
			|| ( is_multisite() && ! is_super_admin() ) || ! in_array( $icons, array( '0', '1' ), true ) ) {
			return false;
		}
		$before = self::read();
		if ( self::removal_allowed() ) {
			if ( ! in_array( $remove, array( '0', '1' ), true ) ) {
				return false;
			}
		} elseif ( null !== $remove ) {
			return false;
		} else {
			$remove = $before['uninstall_data'];
		}
		$next = array(
			'remote_icons'   => $icons,
			'uninstall_data' => $remove,
		);
		if ( $next !== $before ) {
			update_option( self::OPTION, $next, false );
		}
		return self::read() === $next;
	}
}
