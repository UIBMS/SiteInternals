<?php
/**
 * Screen asset ownership.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;

/** Enqueues the existing screen assets for AJAX navigation and full loads. */
final class ScreenAssets {

	/**
	 * Enqueue after the menu screen and capability gate.
	 *
	 * @param string     $plugin_file Plugin entrypoint.
	 * @param array|null $messages Optional fragment localization collector.
	 */
	public static function enqueue( string $plugin_file, ?array &$messages = null ): void {
		wp_enqueue_style(
			'wp-internals-uibms',
			plugins_url( 'assets/css/uibms.scoped.min.css', $plugin_file ),
			array(),
			'05aafa60b114'
		);
		wp_enqueue_style(
			'wp-internals-custom',
			plugins_url( 'assets/css/uibms-custom.css', $plugin_file ),
			array( 'wp-internals-uibms' ),
			Menu::VERSION
		);
		wp_enqueue_style(
			'wp-internals-admin',
			plugins_url( 'assets/css/admin.css', $plugin_file ),
			array( 'wp-internals-custom' ),
			Menu::VERSION
		);
		require_once __DIR__ . '/class-moduleaccess.php';
		$available = \UIBMS\WPInternals\Modules\State::availability();
		$previous  = 'wp-internals-admin';
		if ( 'web_server' === RequestInput::get( 'wpi_view' ) && 'available' === $available['infrastructure'] ) {
			wp_enqueue_script( 'wp-internals-web-server', plugins_url( 'assets/js/web-server.js', $plugin_file ), array( 'wp-internals-navigation' ), Menu::VERSION, true );
			wp_enqueue_style( 'wp-internals-web-server', plugins_url( 'assets/css/web-server.css', $plugin_file ), array( $previous ), Menu::VERSION );
		}
		if ( 'available' === $available['inspector'] ) {
			wp_enqueue_style( 'wp-internals-quality-grade', plugins_url( 'assets/css/quality-grade.css', $plugin_file ), array( $previous ), Menu::VERSION );
			$previous = 'wp-internals-quality-grade';
		}
		if ( 'available' === $available['plugins'] ) {
			wp_enqueue_style( 'wp-internals-plugins-redesign', plugins_url( 'assets/css/plugins-redesign.css', $plugin_file ), array( $previous ), Menu::VERSION );
			$previous = 'wp-internals-plugins-redesign';
		}
		if ( 'available' === $available['security'] ) {
			wp_enqueue_style( 'wp-internals-security-redesign', plugins_url( 'assets/css/security-redesign.css', $plugin_file ), array( $previous ), Menu::VERSION );
			$previous = 'wp-internals-security-redesign';
		}
		if ( 'available' === $available['optimization'] ) {
			wp_enqueue_style( 'wp-internals-optimization-redesign', plugins_url( 'assets/css/optimization-redesign.css', $plugin_file ), array( $previous ), Menu::VERSION );
			$previous = 'wp-internals-optimization-redesign';
		}
		if ( 'available' === $available['core'] ) {
			wp_enqueue_style( 'wp-internals-core-redesign', plugins_url( 'assets/css/core-redesign.css', $plugin_file ), array( $previous ), Menu::VERSION );
			$previous = 'wp-internals-core-redesign';
		}
		if ( 'available' === $available['frontend'] ) {
			wp_enqueue_style( 'wp-internals-frontend-redesign', plugins_url( 'assets/css/frontend-redesign.css', $plugin_file ), array( $previous ), Menu::VERSION );
			$previous = 'wp-internals-frontend-redesign';
		}
		if ( 'available' === $available['database'] ) {
			wp_enqueue_style( 'wp-internals-database-redesign', plugins_url( 'assets/css/database-redesign.css', $plugin_file ), array( $previous ), Menu::VERSION );
		}
		// Static help is part of the permanent shell, independent of other modules.
		wp_enqueue_style( 'site-internals-documentation', plugins_url( 'assets/css/documentation.css', $plugin_file ), array( 'wp-internals-admin' ), Menu::VERSION );
		// About can be entered through AJAX from any Site Internals screen.
		wp_enqueue_style( 'site-internals-about', plugins_url( 'assets/css/about.css', $plugin_file ), array( 'wp-internals-admin' ), Menu::VERSION );
		wp_enqueue_style( 'wp-internals-findings-redesign', plugins_url( 'assets/css/findings-redesign.css', $plugin_file ), array( 'wp-internals-admin' ), Menu::VERSION );
		wp_enqueue_style( 'wp-internals-site-info-redesign', plugins_url( 'assets/css/site-info-redesign.css', $plugin_file ), array( 'wp-internals-admin' ), Menu::VERSION );
		wp_enqueue_style( 'wp-internals-settings-redesign', plugins_url( 'assets/css/settings-redesign.css', $plugin_file ), array( 'wp-internals-admin' ), Menu::VERSION );
		wp_enqueue_script( 'site-internals-about', plugins_url( 'assets/js/about.js', $plugin_file ), array(), Menu::VERSION, true );
		wp_enqueue_script( 'wp-internals-navigation', plugins_url( 'assets/js/navigation.js', $plugin_file ), array(), Menu::VERSION, true );
		wp_enqueue_script( 'wp-internals-findings-page', plugins_url( 'assets/js/findings-page.js', $plugin_file ), array( 'wp-internals-navigation' ), Menu::VERSION, true );
		wp_enqueue_script( 'wp-internals-site-info-page', plugins_url( 'assets/js/site-info-page.js', $plugin_file ), array( 'wp-internals-navigation' ), Menu::VERSION, true );
		wp_enqueue_script( 'wp-internals-settings-page', plugins_url( 'assets/js/settings-page.js', $plugin_file ), array( 'wp-internals-navigation' ), Menu::VERSION, true );
		if ( 'health' === RequestInput::get( 'wpi_view' ) && 'available' === $available['health'] ) {
			wp_enqueue_style( 'wp-internals-health', plugins_url( 'assets/css/health.css', $plugin_file ), array( 'wp-internals-admin' ), Menu::VERSION );
			wp_enqueue_script( 'wp-internals-health', plugins_url( 'assets/js/health.js', $plugin_file ), array( 'wp-internals-navigation' ), Menu::VERSION, true );
		}
		if ( 'available' === $available['database'] ) {
			wp_enqueue_script( 'wp-internals-database-page', plugins_url( 'assets/js/database-page.js', $plugin_file ), array( 'wp-internals-navigation' ), Menu::VERSION, true );
		}
		if ( 'available' === $available['plugins'] ) {
			wp_enqueue_script( 'wp-internals-plugins-page', plugins_url( 'assets/js/plugins-page.js', $plugin_file ), array( 'wp-internals-navigation' ), Menu::VERSION, true );
		}
		if ( 'available' === $available['security'] ) {
			wp_enqueue_script( 'wp-internals-security-page', plugins_url( 'assets/js/security-page.js', $plugin_file ), array( 'wp-internals-navigation' ), Menu::VERSION, true );
		}
		if ( 'available' === $available['optimization'] ) {
			wp_enqueue_script( 'wp-internals-optimization-page', plugins_url( 'assets/js/optimization-page.js', $plugin_file ), array( 'wp-internals-navigation' ), Menu::VERSION, true );
		}
		if ( 'available' === $available['core'] ) {
			wp_enqueue_script( 'wp-internals-core-page', plugins_url( 'assets/js/core-page.js', $plugin_file ), array( 'wp-internals-navigation' ), Menu::VERSION, true );
		}
		if ( current_user_can( 'activate_plugins' ) && ! is_multisite() && ModuleAccess::allows( 'section', 'plugins.inspection' ) ) {
			require_once __DIR__ . '/class-plugininspectionview.php';
			wp_enqueue_script( 'wp-internals-plugin-inspector', plugins_url( 'assets/js/plugin-inspector.js', $plugin_file ), array( 'wp-internals-navigation' ), Menu::VERSION, true );
			self::localize( $messages, 'wp-internals-plugin-inspector', 'wpiInspectorUI', PluginInspectionView::strings() );
		}

		if ( 'available' === $available['security'] && current_user_can( 'view_site_health_checks' ) && ! is_multisite() ) {
			self::localize(
				$messages,
				'wp-internals-navigation',
				'wpiSecurityUI',
				array(
					'ready'  => __( 'Changes save automatically.', 'site-internals' ),
					'saving' => __( 'Saving…', 'site-internals' ),
					'wait'   => __( 'Wait for the current operation to finish.', 'site-internals' ),
					'failed' => __( 'Save could not be confirmed. Reload before editing again.', 'site-internals' ),
				)
			);
		}
		if ( 'available' === $available['optimization'] && current_user_can( 'view_site_health_checks' ) && ! is_multisite() ) {
			self::localize(
				$messages,
				'wp-internals-navigation',
				'wpiOptSaveUI',
				array(
					'ready'         => __( 'Changes to enabled rules save automatically. Selections for off rules are temporary.', 'site-internals' ),
					'active'        => __( 'Enabled', 'site-internals' ),
					'disabled'      => __( 'Disabled', 'site-internals' ),
					'configuration' => __( 'Configuration required', 'site-internals' ),
					'notSaved'      => __( 'Not saved', 'site-internals' ),
					'saving'        => __( 'Saving…', 'site-internals' ),
					'saved'         => __( 'Saved. Clear affected page caches manually if needed.', 'site-internals' ),
					'page'          => __( 'Not saved: choose an eligible optimization scope.', 'site-internals' ),
					'resource'      => __( 'Not saved: select the required value.', 'site-internals' ),
					'invalid'       => __( 'Not saved: check the selected values.', 'site-internals' ),
					'review'        => __( 'Not saved: select an eligible page and make sure emergency bypass is off.', 'site-internals' ),
					'stale'         => __( 'Not saved: settings changed elsewhere. Reload before editing.', 'site-internals' ),
					'failed'        => __( 'Save could not be confirmed. Reload to review the saved settings; no automatic retry.', 'site-internals' ),
					'reload'        => __( 'Reload settings', 'site-internals' ),
					'wait'          => __( 'Wait for the current operation to finish.', 'site-internals' ),
				)
			);
			self::localize(
				$messages,
				'wp-internals-navigation',
				'wpiPolicyUI',
				array(
					'working'     => __( 'Working…', 'site-internals' ),
					'failed'      => __( 'Request failed. Review current selections.', 'site-internals' ),
					'selectPage'  => __( 'Select a page', 'site-internals' ),
					'results'     => __( 'Review the matching candidates.', 'site-internals' ),
					'none'        => __( 'No matching pages.', 'site-internals' ),
					'findFirst'   => __( 'Find page assets first', 'site-internals' ),
					'selectAsset' => __( 'Select a candidate', 'site-internals' ),
				)
			);
		}
		if ( 'available' === $available['frontend'] && ( RequestInput::get( 'wpi_view', '' ) ) === 'frontend' && current_user_can( 'view_site_health_checks' ) && ( ! is_multisite() || is_super_admin() ) ) {
			wp_enqueue_script( 'wp-internals-frontend-inventory', plugins_url( 'assets/js/frontend-inventory.js', $plugin_file ), array( 'wp-internals-navigation' ), Menu::VERSION, true );
		}
		if ( 'available' === $available['core'] && ( RequestInput::get( 'wpi_view', '' ) ) === 'core' ) {
			wp_enqueue_script( 'wp-internals-core-scan', plugins_url( 'assets/js/core-scan.js', $plugin_file ), array( 'wp-internals-navigation' ), Menu::VERSION, true );
		}
		if ( 'available' === $available['database'] && ( RequestInput::get( 'wpi_view', '' ) ) === 'database' && current_user_can( 'view_site_health_checks' ) && ( ! is_multisite() || is_super_admin() ) ) {
			wp_enqueue_script( 'wp-internals-database-performance', plugins_url( 'assets/js/database-performance.js', $plugin_file ), array( 'wp-internals-navigation' ), Menu::VERSION, true );
		}
		if ( 'available' === $available['monitoring'] && ( RequestInput::get( 'wpi_view', '' ) ) === 'runtime' && current_user_can( 'view_site_health_checks' ) && ( ! is_multisite() || is_super_admin() ) ) {
			wp_enqueue_script( 'wp-internals-php-performance', plugins_url( 'assets/js/php-performance.js', $plugin_file ), array( 'wp-internals-navigation' ), Menu::VERSION, true );
		}
		if ( 'available' === $available['infrastructure'] && ( RequestInput::get( 'wpi_view', '' ) ) === 'infrastructure' && current_user_can( 'view_site_health_checks' ) && ( ! is_multisite() || is_super_admin() ) ) {
			wp_enqueue_script( 'wp-internals-infrastructure', plugins_url( 'assets/js/infrastructure.js', $plugin_file ), array( 'wp-internals-navigation' ), Menu::VERSION, true );
		}
	}
	/**
	 * Use the same ownership and capability checks for page and fragment assets.
	 *
	 * @param string $plugin_file Plugin entrypoint.
	 * @return array
	 */
	public static function fragment( string $plugin_file ): array {
		$messages = array();
		self::enqueue( $plugin_file, $messages );
		$styles  = array( 'health', 'web-server', 'quality-grade', 'plugins-redesign', 'security-redesign', 'optimization-redesign', 'core-redesign', 'frontend-redesign', 'database-redesign' );
		$scripts = array( 'health', 'plugins-page', 'security-page', 'optimization-page', 'core-page', 'plugin-inspector', 'database-page' );
		return array(
			'styles'   => array_values(
				array_filter(
					$styles,
					static function ( string $name ): bool {
						return wp_style_is( 'wp-internals-' . $name );
					}
				)
			),
			'scripts'  => array_values(
				array_filter(
					$scripts,
					static function ( string $name ): bool {
						return wp_script_is( 'wp-internals-' . $name );
					}
				)
			),
			'messages' => (object) $messages,
		);
	}

	/**
	 * Deliver trusted localized strings via the normal page or JSON envelope.
	 *
	 * @param array|null $messages Fragment localization collector.
	 * @param string     $handle   WordPress script handle.
	 * @param string     $name     Localized object name.
	 * @param array      $strings  Localized strings.
	 */
	private static function localize( ?array &$messages, string $handle, string $name, array $strings ): void {
		if ( null === $messages ) {
			wp_localize_script( $handle, $name, $strings );
			return;
		}
		$messages[ $name ] = $strings;
	}
}
