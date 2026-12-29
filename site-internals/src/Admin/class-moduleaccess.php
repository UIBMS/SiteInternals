<?php
/**
 * Site administration module admission.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

use UIBMS\WPInternals\Modules\Registry;
use UIBMS\WPInternals\Modules\State;
use UIBMS\WPInternals\Support\RequestInput;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once dirname( __DIR__ ) . '/Modules/class-state.php';
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';

/** Module availability is additional to the handler's permission and nonce checks. */
final class ModuleAccess {

	/**
	 * All owners must be available, including dependencies.
	 *
	 * @param string $surface Registry surface.
	 * @param mixed  $key     Exact operation.
	 * @return bool
	 */
	public static function allows( string $surface, $key ): bool {
		return State::allows( $surface, $key );
	}

	/**
	 * Filter the complete menu from one snapshot. Keep available children
	 * reachable when their presentation group parent is disabled.
	 *
	 * @param array $groups Parent and child view IDs.
	 * @return array
	 */
	public static function navigation_groups( array $groups ): array {
		$available = State::availability();
		$allows    = static function ( string $view ) use ( $available ): bool {
			$owners = Registry::owners( 'view', $view );
			return $owners && ! array_diff( $owners, array_keys( $available, 'available', true ) );
		};
		$visible   = array();
		$linked    = array();
		foreach ( $groups as $parent => $children ) {
			$children = array_values( array_filter( $children, $allows ) );
			if ( $allows( $parent ) ) {
				$visible[ $parent ] = $children;
				$linked             = array_merge( $linked, array( $parent ), $children );
				continue;
			}
			foreach ( array_diff( $children, $linked ) as $child ) {
				$visible[ $child ] = array();
				$linked[]          = $child;
			}
		}
		return $visible;
	}

	/**
	 * Default to an always-available workspace if infrastructure is disabled.
	 *
	 * @return string
	 */
	public static function default_settings(): string {
		return self::allows( 'section', 'settings.monitoring' ) ? 'monitoring' : 'display';
	}

	/**
	 * Stop before any feature service is invoked.
	 *
	 * @param string $surface Registry surface.
	 * @param mixed  $key     Exact operation.
	 */
	public static function guard( string $surface, $key ): void {
		if ( ! self::allows( $surface, $key ) ) {
			if ( '1' === RequestInput::server( 'HTTP_X_WPI_NAVIGATION' ) ) {
				wp_send_json_error( array( 'code' => 'module_unavailable' ), 403 );
				return;
			}
			wp_die( esc_html__( 'This Site Internals feature is unavailable.', 'site-internals' ), '', array( 'response' => 403 ) );
		}
	}

	/**
	 * Use the registered hook identity even if the request supplies conflicting fields.
	 *
	 * @param string $action Registered action.
	 */
	public static function action( string $action ): void {
		self::guard( 'action', $action );
		if ( 'wpi_plugin_manage' === $action ) {
			self::guard( 'plugin', RequestInput::post( 'wpi_plugin_operation' ) );
		}
		if ( 'wpi_automation' === $action && 'save_profile' === RequestInput::post( 'wpi_action' ) ) {
			self::guard( 'profile', RequestInput::post( 'wpi_profile' ) );
		}
	}

	/** Check original bookmarks, selected sections, headers and direct writes. */
	public static function screen(): void {
		$view = RequestInput::get( 'wpi_view', 'overview' );
		self::guard( 'view', $view );
		foreach ( array( 'HTTP_X_WPI_DATABASE_ACTION', 'HTTP_X_WPI_DATABASE_OBSERVATION', 'HTTP_X_WPI_PHP_REPORT', 'HTTP_X_WPI_PHP_SAMPLE', 'HTTP_X_WPI_NAVIGATION' ) as $header ) {
			if ( '1' === RequestInput::server( $header ) ) {
				self::guard( 'header', $header );
			}
		}
		if ( 'database' === $view && '1' === RequestInput::server( 'HTTP_X_WPI_DATABASE_ACTION', '' ) ) {
			// The separate controller checks the method, action nonce and operation owner.
			return;
		}
		if ( 'findings' === $view && 'history' === RequestInput::get( 'wpi_tab' ) ) {
			self::guard( 'section', 'findings.history' );
		}
		if ( 'settings' === $view ) {
			$category = RequestInput::get( 'wpi_settings_category' );
			$selected = RequestInput::post( 'wpi_settings_category', $category ?? self::default_settings() );
			if ( null !== $category && $category !== $selected ) {
				self::guard( 'section', 'settings.' . $category );
			}
			self::guard( 'section', 'settings.' . $selected );
		}
		if ( 'POST' === RequestInput::server( 'REQUEST_METHOD' ) ) {
			$fields    = array(
				'frontend'       => 'wpi_frontend_action',
				'site_info'      => 'wpi_info_action',
				'infrastructure' => 'wpi_infra_action',
				'web_server'     => 'wpi_ws_action',
				'settings'       => 'wpi_settings_action',
			);
			$operation = isset( $fields[ $view ] ) ? RequestInput::post( $fields[ $view ] ) : null;
			self::guard( 'post', $view . '.' . $operation );
		}
	}
}
