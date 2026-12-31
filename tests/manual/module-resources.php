<?php
/**
 * Local CLI coverage of the resource catalog. No WordPress installation.
 *
 * @package SiteInternals
 */

use UIBMS\WPInternals\Admin\MonitoringPreferences;
use UIBMS\WPInternals\Automation\Grant;
use UIBMS\WPInternals\Automation\Scheduler;
use UIBMS\WPInternals\Diagnostics\CoreCronProbe;
use UIBMS\WPInternals\Inspector\InspectionReportStorage;
use UIBMS\WPInternals\Modules\Registry;
use UIBMS\WPInternals\Modules\ResourceInventory;
use UIBMS\WPInternals\Privacy\Preferences;
use UIBMS\WPInternals\Privacy\Uninstall;
use UIBMS\WPInternals\Security\SensitivePermissions;
use UIBMS\WPInternals\Security\ServerRules;
use UIBMS\WPInternals\Security\UploadIni;

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
$src = dirname( __DIR__, 2 ) . '/site-internals/src/';
require_once $src . 'Modules/class-registry.php';

function check_inventory( $condition, $why ) {
	if ( ! $condition ) {
		throw new RuntimeException( $why );
	}
}

function check_names( $expected, $actual, $why ) {
	sort( $expected );
	sort( $actual );
	check_inventory( $expected === $actual, $why );
}

$initial = Registry::snapshot( array( 'php', 'plugins' ), false );
check_inventory( null === Registry::resources( 'unknown' ) && null === Registry::resources( '' ), 'unknown module' );
check_inventory( ! class_exists( ResourceInventory::class, false ), 'inventory loaded during ordinary lookup' );
$before = get_included_files();
$all    = Registry::resources();
check_inventory( array( $src . 'Modules/class-resourceinventory.php' ) === array_values( array_diff( get_included_files(), $before ) ), 'unexpected feature loads' );
check_inventory( $initial === Registry::snapshot( array( 'php', 'plugins' ), false ), 'availability changed' );
check_inventory( 'dependency' === $initial['inspector'] && 'dependency' === $initial['monitoring'], 'dependency resolution' );
check_inventory( 'unsupported' === Registry::snapshot( array(), true )['security'], 'multisite restriction' );
check_inventory( array() === Registry::owners( 'options', 'uibms_wpi_security' ), 'metadata used for authorization' );

$modules = array_keys( Registry::DEPENDENCIES );
$empty   = array();
foreach ( $modules as $module ) {
	$view = Registry::resources( $module );
	check_inventory( array_keys( $all ) === array_keys( $view ), 'missing resource type' );
	if ( ! array_filter( $view ) ) {
		$empty[] = $module;
	}
	foreach ( $all as $type => $entries ) {
		foreach ( $entries as $key => $entry ) {
			$owners = $entry['modules'];
			check_inventory( $owners && ! array_diff( $owners, $modules ) && array_unique( $owners ) === $owners, $key );
			$expected = in_array( $module, $owners, true ) ? $entry : null;
			check_inventory( ( $view[ $type ][ $key ] ?? null ) === $expected, $module . '/' . $key );
		}
	}
}
check_names( array( 'site_info', 'frontend' ), $empty, 'review modules without persistent resources' );
check_inventory( isset( Registry::resources( 'health' )['tables']['uibms_diagnostics'] ), 'health findings' );
check_inventory( isset( Registry::resources( 'history' )['tables']['uibms_diagnostics'] ), 'manual source reference' );
check_inventory( isset( Registry::resources( 'report' )['user_options']['wpi_infrastructure_preferences'] ), 'shared report preferences' );
check_inventory( ! isset( $all['options']['active_plugins'] ) && ! isset( $all['options']['auto_update_plugins'] ), 'WordPress settings' );

// Compare with independent declarations. Do not execute uninstall or any producer.
foreach ( array(
	'Privacy/class-uninstall.php',
	'Admin/class-monitoringpreferences.php',
	'Automation/class-grant.php',
	'Automation/class-scheduler.php',
	'Diagnostics/class-corecronprobe.php',
	'Inspector/class-inspectionreportstorage.php',
	'Security/class-sensitivepermissions.php',
	'Security/class-uploadini.php',
	'Security/class-serverrules.php',
) as $file ) {
	require_once $src . $file;
}
$uninstall = new ReflectionClass( Uninstall::class );
check_names( array_keys( $uninstall->getConstant( 'TABLES' ) ), array_keys( $all['tables'] ), 'site tables' );
check_names( array_merge( $uninstall->getConstant( 'OPTIONS' ), array( Preferences::OPTION ) ), array_keys( $all['options'] ), 'site options' );
require_once $src . 'Admin/class-infrastructurediscovery.php';
foreach ( array( \UIBMS\WPInternals\Admin\InfrastructureDiscovery::SNAPSHOT, \UIBMS\WPInternals\Admin\InfrastructureDiscovery::PENDING ) as $key ) {
	check_inventory( isset( Registry::resources( 'infrastructure' )['options'][ $key ] ), 'missing discovery option' );
}
check_names( array( Grant::NETWORK ), array_keys( $all['network_options'] ), 'network scope' );
check_names( array( MonitoringPreferences::KEY ), array_keys( $all['user_options'] ), 'user scope' );
$jobs = array(
	CoreCronProbe::HOOK        => 'core',
	Scheduler::HOOK            => 'automation',
	Scheduler::DIGEST          => 'automation',
	SensitivePermissions::HOOK => 'security',
	UploadIni::HOOK            => 'security',
);
check_names( array_keys( $jobs ), array_keys( $all['jobs'] ), 'scheduler inventory' );
check_names( array_keys( $jobs ), array_keys( Registry::OWNERS['job'] ), 'job owners' );
foreach ( $jobs as $hook => $owner ) {
	$job = $all['jobs'][ $hook ];
	check_inventory( array( $owner ) === $job['modules'], $hook );
	check_inventory( ( SensitivePermissions::HOOK === $hook ? 'hourly' : 'single' ) === $job['recurrence'], $hook );
}
check_names( InspectionReportStorage::LOCATIONS, $all['files']['inspector_reports']['locations'], 'report locations' );
check_inventory( array( ServerRules::BEGIN, ServerRules::END ) === $all['files']['security_rules']['markers'], 'managed section' );
check_inventory( 'managed_section' === $all['files']['security_rules']['kind'], 'shared config file' );
check_inventory( array( '{root}/{content_dir}/uploads/{user_ini.filename}' ) === $all['files']['security_upload_ini']['templates'], 'content-relative INI' );
check_inventory( in_array( '{root}/{content_dir}/uploads/wpi-probe-{hex24}.php', $all['files']['security_probes']['templates'], true ), 'content-relative probes' );
check_inventory( 3 === count( Registry::resources( 'inspector' )['files'] ) && 4 === count( Registry::resources( 'security' )['files'] ), 'file families' );
check_inventory( 5 === count( $all['transients'] ) && 1 === count( $all['object_cache'] ), 'temporary data' );
check_inventory( $all === Registry::resources(), 'mutation' );
echo count( $modules ) . ' modules verified. ' . json_encode( array_map( 'count', $all ) ) . PHP_EOL;
