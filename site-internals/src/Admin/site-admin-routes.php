<?php
/**
 * Site administration route registration.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-textcatalog.php';

add_action(
	'admin_menu',
	static function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		require_once __DIR__ . '/class-menu.php';
		Menu::register( UIBMS_WPI_FILE );
	}
);

add_action(
	'admin_init',
	static function () {
		if ( ! current_user_can( 'manage_privacy_options' ) ) {
			return;
		}
		require_once dirname( __DIR__ ) . '/Privacy/class-policyguide.php';
		\UIBMS\WPInternals\Privacy\PolicyGuide::register();
	}
);

// The authorized write route is registered only in site administration.
add_action(
	'admin_post_wpi_run_diagnostics',
	static function () {
		require_once __DIR__ . '/class-moduleaccess.php';
		ModuleAccess::action( 'wpi_run_diagnostics' );
		require_once __DIR__ . '/class-diagnosticaction.php';
		DiagnosticAction::handle();
	}
);

/** Authenticated sampling and site-local discovery. Registered only in site admin. */
add_action(
	'admin_post_wpi_infra_sample',
	static function () {
		require_once __DIR__ . '/class-moduleaccess.php';
		ModuleAccess::action( 'wpi_infra_sample' );
		require_once __DIR__ . '/class-infrastructure.php';
		Infrastructure::handle_sample();
	}
);

add_action(
	'admin_post_wpi_automation',
	static function () {
		require_once __DIR__ . '/class-moduleaccess.php';
		ModuleAccess::action( 'wpi_automation' );
		require_once __DIR__ . '/class-automation.php';
		Automation::handle();
	}
);

// Keep the new callback out of the public entrypoint's compiled closure set.
require_once __DIR__ . '/database-maintenance-route.php';

add_action(
	'admin_post_wpi_opt_resources',
	static function () {
		require_once __DIR__ . '/class-moduleaccess.php';
		ModuleAccess::action( 'wpi_opt_resources' );
		require_once __DIR__ . '/class-optimizationresources.php';
		OptimizationResources::handle();
	}
);

add_action(
	'admin_post_wpi_opt_policy',
	static function () {
		require_once __DIR__ . '/class-moduleaccess.php';
		ModuleAccess::action( 'wpi_opt_policy' );
		require_once __DIR__ . '/class-optimizationpolicyview.php';
		OptimizationPolicyView::handle();
	}
);


add_action(
	'admin_post_wpi_full_report',
	static function () {
		require_once __DIR__ . '/class-moduleaccess.php';
		ModuleAccess::action( 'wpi_full_report' );
		require_once __DIR__ . '/class-fullsitereport.php';
		FullSiteReport::handle();
	}
);


add_action(
	'admin_post_wpi_security',
	static function () {
		require_once __DIR__ . '/class-moduleaccess.php';
		ModuleAccess::action( 'wpi_security' );
		require_once __DIR__ . '/class-securityview.php';
		SecurityView::handle();
	}
);


require_once __DIR__ . '/plugin-management-route.php';

require_once __DIR__ . '/plugin-inspection-route.php';

add_action(
	'load-plugins.php',
	static function () {
		require_once __DIR__ . '/class-moduleaccess.php';
		if ( ! current_user_can( 'manage_options' ) || ! ModuleAccess::allows( 'section', 'plugins.quality' ) ) {
			return;
		}
		require_once __DIR__ . '/class-pluginquality.php';
		require_once __DIR__ . '/class-menu.php';
		PluginQuality::register();
		add_action(
			'admin_enqueue_scripts',
			static function ( $hook ) {
				if ( 'plugins.php' === $hook && ! is_multisite() && current_user_can( 'manage_options' ) && current_user_can( 'activate_plugins' ) ) {
					wp_enqueue_style( 'wp-internals-quality-grade', plugins_url( 'assets/css/quality-grade.css', UIBMS_WPI_FILE ), array(), Menu::VERSION );
				}
			}
		);
	}
);
