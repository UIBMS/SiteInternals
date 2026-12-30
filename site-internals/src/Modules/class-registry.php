<?php
/**
 * Local feature ownership for observation, independent of licensing.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Modules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stable module IDs and required dependencies. No feature code is loaded.
 *
 * The shell is permanent. Availability never grants capabilities, changes
 * runtime policies or authorizes a scan. Check both container and operation
 * (for example action plus group, or job plus profile) when inspecting work.
 */
final class Registry {

	/** Required modules only. Optional report readers do not create dependencies. */
	const DEPENDENCIES = array(
		'shell'          => array(),
		'site_info'      => array(),
		'core'           => array(),
		'health'         => array(),
		'php'            => array(),
		'monitoring'     => array( 'php' ),
		'database'       => array(),
		'maintenance'    => array( 'database' ),
		'infrastructure' => array(),
		'plugins'        => array(),
		'inspector'      => array( 'plugins' ),
		'frontend'       => array(),
		'optimization'   => array(),
		'security'       => array(),
		'history'        => array(),
		'automation'     => array(),
		'report'         => array(),
	);

	/** Entire features unavailable on multisite. Individual actions retain finer checks. */
	const SINGLE_SITE = array( 'maintenance', 'inspector', 'optimization', 'security' );

	/**
	 * Single-site operations within otherwise available modules.
	 *
	 * Visible PHP observations remain separate from passive collection.
	 */
	const SINGLE_SITE_OPERATIONS = array(
		'action'  => array( 'wpi_plugin_manage' ),
		'plugin'  => array( 'activate', 'deactivate', 'auto', 'refresh', 'vulnerability', 'custom_path', 'custom_path_toggle' ),
		'post'    => array( 'settings.save_php_passive' ),
		'runtime' => array( 'php_passive' ),
	);

	/** Exact surface keys and required owners. */
	const OWNERS = array(
		'view'    => array(
			'overview'       => array( 'shell' ),
			'core'           => array( 'core' ),
			'database'       => array( 'database' ),
			'runtime'        => array( 'php' ),
			'health'         => array( 'health' ),
			'site_info'      => array( 'site_info' ),
			'infrastructure' => array( 'infrastructure' ),
			'web_server'     => array( 'infrastructure' ),
			'findings'       => array( 'shell' ),
			'settings'       => array( 'shell' ),
			'automation'     => array( 'automation' ),
			'frontend'       => array( 'frontend' ),
			'optimization'   => array( 'optimization' ),
			'security'       => array( 'security' ),
			'plugins'        => array( 'plugins' ),
			'report'         => array( 'report' ),
			'documentation'  => array( 'shell' ),
			'about'          => array( 'shell' ),
			'components'     => array( 'plugins' ),
		),
		'section' => array(
			'findings.history'      => array( 'history' ),
			'settings.modules'      => array( 'shell' ),
			'settings.automation'   => array( 'automation' ),
			'settings.inspector'    => array( 'inspector' ),
			'settings.monitoring'   => array( 'infrastructure' ),
			'settings.integrations' => array( 'infrastructure' ),
			'settings.display'      => array( 'shell' ),
			'settings.privacy'      => array( 'shell' ),
			'plugins.inspection'    => array( 'inspector' ),
			'plugins.quality'       => array( 'inspector' ),
			'database.maintenance'  => array( 'maintenance' ),
			'database.autoload'     => array( 'maintenance' ),
			'runtime.monitoring'    => array( 'monitoring' ),
		),
		'action'  => array(
			'wpi_run_diagnostics'      => array( 'shell' ),
			'wpi_infra_sample'         => array( 'infrastructure' ),
			'wpi_automation'           => array( 'automation' ),
			'wpi_database_maintenance' => array( 'maintenance' ),
			'wpi_autoload'             => array( 'maintenance' ),
			'wpi_opt_resources'        => array( 'optimization' ),
			'wpi_opt_policy'           => array( 'optimization' ),
			'wpi_full_report'          => array( 'report' ),
			'wpi_security'             => array( 'security' ),
			'wpi_plugin_manage'        => array( 'plugins' ),
			'wpi_plugin_inspect'       => array( 'inspector' ),
			'wpi_inspector_reset'      => array( 'inspector' ),
			'wpi_inspector_resources'  => array( 'inspector' ),
		),
		'group'   => array(
			'runtime'                     => array( 'php' ),
			'core'                        => array( 'core' ),
			'integrity'                   => array( 'core' ),
			'database'                    => array( 'database' ),
			'php'                         => array( 'php' ),
			'health_local'                => array( 'health' ),
			'health_rest'                 => array( 'health' ),
			'health_loopback'             => array( 'health' ),
			'health_dotorg'               => array( 'health' ),
			'core_audit_quick'            => array( 'core' ),
			'core_audit_custom'           => array( 'core' ),
			'core_audit_deep'             => array( 'core' ),
			'core_audit_continue'         => array( 'core' ),
			'core_audit_cancel'           => array( 'core' ),
			'core_audit_refresh'          => array( 'core' ),
			'core_audit_provider_probe'   => array( 'core' ),
			'core_audit_cron_test_start'  => array( 'core' ),
			'core_audit_cron_test_cancel' => array( 'core' ),
			'core_audit_function_tests'   => array( 'core' ),
			'core_audit_cache_test'       => array( 'core' ),
			'core_audit_media_test'       => array( 'core' ),
		),
		'post'    => array(
			'frontend.inspect'           => array( 'frontend' ),
			'site_info.refresh'          => array( 'site_info' ),
			'web_server.observe'         => array( 'infrastructure' ),
			'web_server.connection'      => array( 'infrastructure' ),
			'web_server.sample'          => array( 'infrastructure' ),
			'infrastructure.refresh'     => array( 'infrastructure' ),
			'infrastructure.storage'     => array( 'infrastructure' ),
			'settings.module_transition' => array( 'shell' ),
			'settings.save'              => array( 'shell' ),
			'settings.restore'           => array( 'shell' ),
			'settings.save_cache'        => array( 'infrastructure' ),
			'settings.test_redis'        => array( 'infrastructure' ),
			'settings.test_memcached'    => array( 'infrastructure' ),
			'settings.save_php_passive'  => array( 'monitoring' ),
			'settings.save_privacy'      => array( 'shell' ),
		),
		'plugin'  => array(
			'activate'           => array( 'plugins' ),
			'deactivate'         => array( 'plugins' ),
			'auto'               => array( 'plugins' ),
			'refresh'            => array( 'plugins' ),
			'vulnerability'      => array( 'plugins' ),
			'custom_path'        => array( 'plugins', 'security' ),
			'custom_path_toggle' => array( 'plugins', 'security' ),
		),
		'header'  => array(
			'HTTP_X_WPI_DATABASE_ACTION'      => array( 'database' ),
			'HTTP_X_WPI_DATABASE_OBSERVATION' => array( 'database' ),
			'HTTP_X_WPI_PHP_REPORT'           => array( 'monitoring' ),
			'HTTP_X_WPI_PHP_SAMPLE'           => array( 'monitoring' ),
			'HTTP_X_WPI_NAVIGATION'           => array( 'shell' ),
		),
		'job'     => array(
			'uibms_wpi_cron_probe'            => array( 'core' ),
			'uibms_wpi_automation_dispatch'   => array( 'automation' ),
			'uibms_wpi_automation_digest'     => array( 'automation' ),
			'uibms_wpi_sensitive_permissions' => array( 'security' ),
			'uibms_wpi_upload_ini_verify'     => array( 'security' ),
		),
		'profile' => array(
			'wordpress' => array( 'automation', 'core' ),
			'database'  => array( 'automation', 'database' ),
			'php'       => array( 'automation', 'php' ),
		),
		'runtime' => array(
			'php_passive'       => array( 'monitoring' ),
			'login_probe'       => array( 'security' ),
			'security'          => array( 'security' ),
			'optimization'      => array( 'optimization' ),
			'manual_history'    => array( 'history' ),
			'scheduled_history' => array( 'automation', 'history' ),
		),
	);

	/**
	 * Read the complete resource inventory or the entries for one module.
	 *
	 * Includes disabled modules. Shared participants are descriptive and must
	 * never be treated as permission checks or authority to remove data.
	 *
	 * @param string|null $module Registered module ID, or null for all resources.
	 * @return array|null Grouped metadata, or null for an unknown module.
	 */
	public static function resources( ?string $module = null ): ?array {
		if ( null !== $module && ! isset( self::DEPENDENCIES[ $module ] ) ) {
			return null;
		}
		require_once __DIR__ . '/class-resourceinventory.php';
		$resources = ResourceInventory::catalog();
		if ( null !== $module ) {
			foreach ( $resources as $type => $entries ) {
				foreach ( $entries as $name => $entry ) {
					if ( ! in_array( $module, $entry['modules'], true ) ) {
						unset( $resources[ $type ][ $name ] );
					}
				}
			}
		}
		return $resources;
	}

	/**
	 * Return all required owners, or none for an unknown operation.
	 *
	 * @param string $surface Surface type.
	 * @param string $key     Exact identifier.
	 * @return string[]
	 */
	public static function owners( string $surface, string $key ): array {
		return isset( self::OWNERS[ $surface ][ $key ] ) ? self::OWNERS[ $surface ][ $key ] : array();
	}

	/**
	 * Resolve a module with a path-local cycle guard.
	 *
	 * @param string $id        Stable ID.
	 * @param array  $disabled  Local choices.
	 * @param bool   $multisite Network installation.
	 * @param array  $path      Ancestors.
	 * @return string
	 */
	private static function resolve( string $id, array $disabled, bool $multisite, array $path ): string {
		if ( ! isset( self::DEPENDENCIES[ $id ] ) || isset( $path[ $id ] ) ) {
			return 'invalid';
		}
		if ( $multisite && in_array( $id, self::SINGLE_SITE, true ) ) {
			return 'unsupported';
		}
		if ( 'shell' !== $id && in_array( $id, $disabled, true ) ) {
			return 'disabled';
		}
		$path[ $id ] = true;
		foreach ( self::DEPENDENCIES[ $id ] as $dependency ) {
			if ( 'available' !== self::resolve( $dependency, $disabled, $multisite, $path ) ) {
				return 'dependency';
			}
		}
		return 'available';
	}

	/**
	 * List the requested module and the dependents made unavailable by disabling it.
	 *
	 * @param string $id        Requested module.
	 * @param array  $disabled  Current choices.
	 * @param bool   $multisite Network installation.
	 * @return array
	 */
	public static function deactivation_set( string $id, array $disabled, bool $multisite ): array {
		$before = self::snapshot( $disabled, $multisite );
		$after  = self::snapshot( array_merge( $disabled, array( $id ) ), $multisite );
		return array_values( array_unique( array_merge( array( $id ), array_keys( array_diff_assoc( $before, $after ) ) ) ) );
	}

	/**
	 * Describe proposed availability without changing any registration.
	 *
	 * @param array|null $disabled  Null indicates unreadable or incompatible state.
	 * @param bool       $multisite Network installation.
	 * @return array
	 */
	public static function snapshot( ?array $disabled, bool $multisite ): array {
		$result = array();
		foreach ( array_keys( self::DEPENDENCIES ) as $id ) {
			$result[ $id ] = null === $disabled && 'shell' !== $id ? 'invalid' : self::resolve( $id, $disabled ?? array(), $multisite, array() );
		}
		return $result;
	}
}
