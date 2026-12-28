<?php
/**
 * Plugin management route definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Register only from the existing site-admin bootstrap; load the page on demand.
add_action(
	'admin_post_wpi_plugin_manage',
	static function () {
		require_once __DIR__ . '/class-moduleaccess.php';
		ModuleAccess::action( 'wpi_plugin_manage' );
		require_once __DIR__ . '/class-pluginmanagement.php';
		PluginManagement::handle();
	}
);
