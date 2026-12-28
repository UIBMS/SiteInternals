<?php
/**
 * Database maintenance route definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// Loaded only after the site-administration bootstrap guard.
add_action(
	'admin_post_wpi_database_maintenance',
	static function () {
		require_once __DIR__ . '/class-moduleaccess.php';
		ModuleAccess::action( 'wpi_database_maintenance' );
		require_once __DIR__ . '/class-databasemaintenanceview.php';
		DatabaseMaintenanceView::handle();
	}
);

add_action(
	'admin_post_wpi_autoload',
	static function () {
		require_once __DIR__ . '/class-moduleaccess.php';
		ModuleAccess::action( 'wpi_autoload' );
		require_once __DIR__ . '/class-autoloadview.php';
		AutoloadView::handle();
	}
);
