<?php
/**
 * Native WordPress uninstall entry point. Retains data unless explicitly opted in.
 *
 * @package SiteInternals
 */

if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__ . '/src/Support/class-databaserouting.php';
// Retain data on unsupported routes. Never issue MySQL cleanup against SQLite.
if ( \UIBMS\WPInternals\Support\DatabaseRouting::limited( $GLOBALS['wpdb'] ?? null ) ) {
	return;
}

require_once __DIR__ . '/src/Privacy/class-uninstall.php';

\UIBMS\WPInternals\Privacy\Uninstall::run();
