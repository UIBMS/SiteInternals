<?php
/**
 * Menu definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';
use UIBMS\WPInternals\Support\RequestInput;


/**
 * Menu class.
 */
final class Menu {

	const CAPABILITY = 'manage_options';
	const SLUG       = 'wp-internals';
	const VERSION    = \UIBMS_WPI_VERSION;

	/**
	 * Register.
	 *
	 * @param mixed $plugin_file Plugin file.
	 */
	public static function register( $plugin_file ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$screen = add_menu_page(
			__( 'Site Internals by UIBMS', 'site-internals' ),
			__( 'Site Internals', 'site-internals' ),
			'manage_options',
			self::SLUG,
			array( self::class, 'render' ),
			'dashicons-chart-area'
		);

		if ( ! is_string( $screen ) || '' === $screen ) {
			return;
		}

		// Use the native screen lifecycle, never a global admin-ajax bootstrap.
		add_action(
			'load-' . $screen,
			static function () use ( $plugin_file ) {
				require_once __DIR__ . '/class-moduleaccess.php';
				ModuleAccess::screen();
				if ( '1' === RequestInput::server( 'HTTP_X_WPI_DATABASE_ACTION', '' ) ) {
					require_once __DIR__ . '/class-databasecontroller.php';
					DatabaseController::handle();
					return;
				}
				if ( ( RequestInput::server( 'HTTP_X_WPI_DATABASE_OBSERVATION', '' ) ) === '1' ) {
					require_once __DIR__ . '/class-databasetaskmanager.php';
					DatabaseTaskManager::handle();
					return;
				}
				if ( ( RequestInput::server( 'HTTP_X_WPI_PHP_REPORT', '' ) ) === '1' ) {
					require_once __DIR__ . '/class-phpperformance.php';
					PhpPerformance::handle_report();
					return;
				}
				if ( ( RequestInput::server( 'HTTP_X_WPI_PHP_SAMPLE', '' ) ) === '1' ) {
					require_once __DIR__ . '/class-phpperformance.php';
					PhpPerformance::handle_sample();
					return;
				}
				require_once __DIR__ . '/class-navigation.php';
				if ( ( RequestInput::server( 'HTTP_X_WPI_NAVIGATION', '' ) ) !== '1' ) {
					Navigation::apply_module_transition();
					return;
				}
				Navigation::serve( array( self::class, 'render' ), $plugin_file );
			}
		);

		add_action(
			'admin_enqueue_scripts',
			static function ( $hook_suffix ) use ( $screen, $plugin_file ) {
				if ( $hook_suffix !== $screen || ! current_user_can( 'manage_options' ) ) {
					return;
				}

				require_once __DIR__ . '/class-screenassets.php';
				ScreenAssets::enqueue( $plugin_file );
			}
		);
	}

	/**
	 * Render.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to view Site Internals.', 'site-internals' ), '', array( 'response' => 403 ) );
			return;
		}

		require_once __DIR__ . '/class-moduleaccess.php';
		ModuleAccess::screen();
		require_once __DIR__ . '/class-dashboard.php';
		require_once __DIR__ . '/class-screenroutes.php';
		if ( ! ScreenRoutes::needs_diagnostics( RequestInput::get( 'wpi_view', '' ), RequestInput::get( 'wpi_tab', '' ) ) ) {
			Dashboard::render();
			return;
		}
		require_once dirname( __DIR__ ) . '/Diagnostics/class-service.php';
		$view = \UIBMS\WPInternals\Diagnostics\Service::read();
		if ( ( RequestInput::get( 'wpi_view', '' ) ) === 'core' ) {
			require_once dirname( __DIR__ ) . '/Diagnostics/class-coreworkflow.php';
			$detail             = RequestInput::get( 'wpi_detail', '' );
			$history            = RequestInput::get( 'wpi_history', '' );
			$view['core_audit'] = \UIBMS\WPInternals\Diagnostics\CoreWorkflow::read( is_string( $detail ) ? $detail : '', is_string( $history ) ? $history : '' );
		}
		Dashboard::render( $view );
	}

	/**
	 * Compatibility entry for the existing native diagnostic action.
	 */
	public static function handle_run() {
		require_once __DIR__ . '/class-diagnosticaction.php';
		DiagnosticAction::handle();
	}
}
