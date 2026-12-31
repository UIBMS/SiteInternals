<?php
/**
 * Declarative module resources. Loaded only on explicit inventory requests.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Modules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Logical names only. Never resolve paths, read values or discover resources
 * by prefix. A declaration does not indicate presence or prove ownership.
 */
final class ResourceInventory {

	/**
	 * Site table suffixes. The shared store holds findings for several
	 * producers. History joins the original rows for manual observations.
	 */
	private const TABLES = array(
		'uibms_diagnostics'          => array( 'shell', 'core', 'health', 'php', 'database', 'history' ),
		'uibms_events'               => array( 'shell' ),
		'uibms_wpi_history'          => array( 'history', 'automation' ),
		'uibms_core_reports'         => array( 'core' ),
		'uibms_core_advisory'        => array( 'core' ),
		'uibms_core_files'           => array( 'core' ),
		'uibms_core_runs'            => array( 'core' ),
		'uibms_core_security'        => array( 'core' ),
		'uibms_core_cron'            => array( 'core' ),
		'uibms_core_function'        => array( 'core' ),
		'uibms_wpi_compwork'         => array( 'plugins' ),
		'uibms_wpi_inspect'          => array( 'inspector' ),
		'uibms_wpi_inspect_rows'     => array( 'inspector' ),
		'uibms_wpi_inspect_work'     => array( 'inspector' ),
		'uibms_wpi_inspect_sessions' => array( 'inspector' ),
		'uibms_wpi_schedule'         => array( 'automation' ),
		'uibms_wpi_alerts'           => array( 'automation' ),
		'uibms_wpi_php_stats'        => array( 'monitoring' ),
		'uibms_wpi_login_counter'    => array( 'security' ),
	);

	/** Exact site options, including schema markers and retained legacy keys. */
	private const OPTIONS = array(
		'uibms_wpi_schema_version'              => array( 'shell' ),
		'uibms_wpi_privacy_preferences'         => array( 'shell' ),
		'uibms_wpi_module_state'                => array( 'shell' ),
		'uibms_wpi_history_schema'              => array( 'history' ),
		'uibms_wpi_automation_schema'           => array( 'automation' ),
		'uibms_wpi_automation_lifecycle'        => array( 'automation' ),
		'uibms_wpi_php_passive_rate'            => array( 'monitoring' ),
		'uibms_wpi_php_passive_schema'          => array( 'monitoring' ),
		'uibms_wpi_optimization_policies'       => array( 'optimization' ),
		'uibms_wpi_optimization_policy_history' => array( 'optimization' ),
		'uibms_wpi_security'                    => array( 'security', 'plugins' ),
		'uibms_wpi_security_attempts'           => array( 'security' ),
		'uibms_wpi_login_counter_schema'        => array( 'security' ),
		'uibms_wpi_db_maintenance_plan'         => array( 'maintenance' ),
		'uibms_wpi_db_maintenance_history'      => array( 'maintenance' ),
		'uibms_wpi_autoload_state'              => array( 'maintenance' ),
		'uibms_infra_capabilities'                  => array( 'infrastructure' ),
		'uibms_infra_scan_pending'                  => array( 'infrastructure' ),
		'wpi_cache_monitoring'                  => array( 'infrastructure' ),
		'wpi_inspector_resources'               => array( 'inspector' ),
	);

	/** WP-Cron recurrence and argument names. Automation requeues single events. */
	private const TASKS = array(
		'uibms_wpi_cron_probe'            => array( 'single', array( 'id' ) ),
		'uibms_wpi_automation_dispatch'   => array( 'single', array( 'token' ) ),
		'uibms_wpi_automation_digest'     => array( 'single', array( 'token' ) ),
		'uibms_wpi_sensitive_permissions' => array( 'hourly', array() ),
		'uibms_wpi_upload_ini_verify'     => array( 'single', array( 'token' ) ),
	);

	/**
	 * Inventory by category and exact name or symbolic template.
	 *
	 * Modules are listed with the primary custodian first. Report readers
	 * do not acquire ownership merely by displaying another module's data.
	 *
	 * @return array
	 */
	public static function catalog(): array {
		$catalog = array();
		foreach ( array(
			'tables'  => self::TABLES,
			'options' => self::OPTIONS,
		) as $type => $entries ) {
			foreach ( $entries as $name => $modules ) {
				$catalog[ $type ][ $name ] = array( 'modules' => $modules );
			}
		}
		$catalog['network_options'] = array(
			'uibms_wpi_automation_network_lifecycle' => array( 'modules' => array( 'automation' ) ),
		);
		// WordPress stores this user option under the current blog prefix.
		$catalog['user_options'] = array(
			'wpi_infrastructure_preferences' => array(
				'modules' => array( 'shell', 'infrastructure', 'php', 'monitoring', 'database', 'plugins', 'inspector', 'report', 'history' ),
			),
		);
		$catalog['transients']   = array(
			'uibms_ws_{user_id}_{family}'           => array( 'modules' => array( 'infrastructure' ) ),
			'uibms_ws_check_{user_id}'              => array( 'modules' => array( 'infrastructure' ) ),
			'uibms_wpi_login_counter_upgrade_pause' => array( 'modules' => array( 'security' ) ),
			'uibms_wpi_login_proof_{user_id}'       => array( 'modules' => array( 'security' ) ),
			'uibms_wpi_srv_{user_id}'               => array( 'modules' => array( 'security' ) ),
		);
		$catalog['object_cache'] = array(
			'uibms_wpi_function_probe' => array(
				'modules' => array( 'core' ),
				'key'     => 'probe_{hex32}',
			),
		);
		foreach ( self::TASKS as $hook => $task ) {
			$catalog['jobs'][ $hook ] = array(
				'modules'    => Registry::owners( 'job', $hook ),
				'recurrence' => $task[0],
				'arguments'  => $task[1],
			);
		}
		$catalog['files'] = self::files();
		return $catalog;
	}

	/**
	 * File families, including private legacy storage and short-lived probes.
	 * Templates describe layouts only. They are never glob or deletion rules.
	 * Inspector scopes, plugin keys and report tokens are 64 hexadecimal digits.
	 *
	 * @return array
	 */
	private static function files(): array {
		$scratch = '{system-temp}/uibms-wpi-private-{scope}';
		$plugin  = $scratch . '/plugin-{plugin}';
		$cache   = '/analysis-cache/{hex3}.json';
		$spool   = '/report-{token}/{index}';
		return array(
			'inspector_reports'   => array(
				'modules'   => array( 'inspector' ),
				'kind'      => 'private_report',
				'locations' => array( 'web-parent', 'wp-parent', 'wp-temp', 'system-temp' ),
				'templates' => array( '{location}/.uibms-wpi-reports-{scope}/plugin-{plugin}/report-{token}.jsonl' ),
			),
			'inspector_analysis'  => array(
				'modules'   => array( 'inspector' ),
				'kind'      => 'private_cache',
				'templates' => array( $plugin . $cache, $scratch . $cache ),
			),
			'inspector_spool'     => array(
				'modules'   => array( 'inspector' ),
				'kind'      => 'private_work',
				'templates' => array( $plugin . $spool, $scratch . $spool ),
				'indexes'   => array( 'rows', 'all', 'error', 'warning', '{assessment_filter}' ),
			),
			'security_rules'      => array(
				'modules'   => array( 'security' ),
				'kind'      => 'managed_section',
				'templates' => array( '{root}/.htaccess' ),
				'markers'   => array( '# BEGIN Site Internals Security', '# END Site Internals Security' ),
			),
			'security_staging'    => array(
				'modules'   => array( 'security' ),
				'kind'      => 'temporary',
				'templates' => array( '{root}/.htaccess.wpi-{hex32}' ),
			),
			'security_upload_ini' => array(
				'modules'   => array( 'security' ),
				'kind'      => 'verified_configuration',
				'templates' => array( '{root}/{content_dir}/uploads/{user_ini.filename}' ),
				'marker'    => '; Site Internals uploads {token}',
			),
			'security_probes'     => array(
				'modules'   => array( 'security' ),
				'kind'      => 'temporary',
				'templates' => array(
					'{root}/wpi-probe-{hex24}.css',
					'{root}/wp-config.wpi-{hex24}.bak',
					'{root}/wpi-probe-{hex24}/marker.css',
					'{root}/wpi-probe-{hex24}/marker-{hex24}.css',
					'{root}/{asset_source}/wpi-probe-{hex24}.css',
					'{root}/{content_dir}/uploads/wpi-probe-{hex24}.css',
					'{root}/{content_dir}/uploads/wpi-probe-{hex24}.php',
					'{root}/{content_dir}/uploads/wpi-probe-{hex24}/{hex24}.php',
				),
			),
		);
	}
}
