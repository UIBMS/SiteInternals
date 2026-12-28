<?php
/**
 * Plugin inspection route definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Existing site-admin-only, authenticated admin-post boundary. No nopriv hook.
add_action(
	'admin_post_wpi_plugin_inspect',
	static function () {
		require_once __DIR__ . '/class-moduleaccess.php';
		ModuleAccess::action( 'wpi_plugin_inspect' );
		require_once __DIR__ . '/class-plugininspection.php';
		PluginInspection::handle();
	}
);

// Explicit Inspector-only reset; no unauthenticated route.
add_action(
	'admin_post_wpi_inspector_reset',
	static function () {
		require_once __DIR__ . '/class-moduleaccess.php';
		ModuleAccess::action( 'wpi_inspector_reset' );
		require_once __DIR__ . '/class-inspectorsettings.php';
		InspectorSettings::handle();
	}
);

// Separate authenticated preference save; never performs a reset or inspection.
add_action(
	'admin_post_wpi_inspector_resources',
	static function () {
		require_once __DIR__ . '/class-moduleaccess.php';
		ModuleAccess::action( 'wpi_inspector_resources' );
		require_once __DIR__ . '/class-inspectorsettings.php';
		InspectorSettings::save_resources();
	}
);
