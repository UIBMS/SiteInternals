<?php
/**
 * Opt-in native uninstall data removal; not activation, deactivation or an admin action.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Privacy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-preferences.php';

/** Exact ownership inventory. Never infer ownership from a wildcard prefix. */
final class Uninstall {

	// Exact current column shapes, from the storage owners. Preserve unexpected
	// same-name tables or an unrecognized older schema rather than guessing ownership.
	private const REPORT_FIELDS    = array( 'report_key', 'payload', 'updated_at' );
	private const TABLES           = array(
		'uibms_diagnostics'          => array( 'id', 'run_id', 'check_id', 'status', 'code', 'source', 'scope', 'confidence', 'evidence', 'measured_at' ),
		'uibms_events'               => array( 'id', 'operation_id', 'event_type', 'outcome', 'created_at' ),
		'uibms_wpi_history'          => array( 'id', 'site_id', 'kind', 'run_id', 'check_id', 'lane', 'sapi', 'method', 'revision', 'complete', 'measured_at', 'captured_at', 'status', 'code', 'source', 'scope', 'confidence', 'evidence' ),
		'uibms_core_reports'         => self::REPORT_FIELDS,
		'uibms_core_advisory'        => self::REPORT_FIELDS,
		'uibms_core_files'           => self::REPORT_FIELDS,
		'uibms_core_runs'            => self::REPORT_FIELDS,
		'uibms_core_security'        => self::REPORT_FIELDS,
		'uibms_core_cron'            => self::REPORT_FIELDS,
		'uibms_core_function'        => self::REPORT_FIELDS,
		'uibms_wpi_compwork'         => self::REPORT_FIELDS,
		'uibms_wpi_inspect'          => self::REPORT_FIELDS,
		'uibms_wpi_inspect_rows'     => array( 'row_id', 'job_token', 'kind', 'state', 'severity', 'payload' ),
		'uibms_wpi_inspect_work'     => array( 'row_id', 'plugin_key', 'job_token', 'kind', 'state', 'severity', 'payload' ),
		'uibms_wpi_inspect_sessions' => array( 'plugin_key', 'payload' ),
		'uibms_wpi_schedule'         => array( 'slot', 'payload' ),
		'uibms_wpi_alerts'           => array( 'id', 'profile', 'check_id', 'code', 'severity', 'run_id', 'context', 'created_at', 'state', 'delivery' ),
		'uibms_wpi_php_stats'        => array( 'lane', 'slot', 'bucket', 'n', 'last_at', 'limit_last', 'duration_sum', 'duration_min', 'duration_max', 'duration_last', 'memory_sum', 'memory_min', 'memory_max', 'memory_last', 'peak_sum', 'peak_min', 'peak_max', 'peak_last' ),
		'uibms_wpi_login_counter'    => array( 'peer_key', 'short_count', 'long_count', 'short_until', 'long_until', 'revision' ),
	);
	private const INSPECTOR_TABLES = array( 'uibms_wpi_inspect', 'uibms_wpi_inspect_rows', 'uibms_wpi_inspect_work', 'uibms_wpi_inspect_sessions' );
	private const OPTIONS          = array(
		'uibms_wpi_schema_version',
		'uibms_wpi_history_schema',
		'uibms_wpi_automation_schema',
		'uibms_wpi_automation_lifecycle',
		'uibms_wpi_php_passive_rate',
		'uibms_wpi_php_passive_schema',
		'uibms_wpi_optimization_policies',
		'uibms_wpi_optimization_policy_history',
		'uibms_wpi_security',
		'uibms_wpi_security_attempts',
		'uibms_wpi_login_counter_schema',
		'uibms_wpi_db_maintenance_plan',
		'uibms_wpi_db_maintenance_history',
		'uibms_wpi_autoload_state',
		'uibms_infra_capabilities',
		'uibms_infra_scan_pending',
		'wpi_cache_monitoring',
		'wpi_inspector_resources',
		'uibms_wpi_module_state',
	);
	private const CRON_HOOKS       = array( 'uibms_wpi_cron_probe', 'uibms_wpi_automation_dispatch', 'uibms_wpi_automation_digest' );

	/**
	 * Verify an exact native uninstall call and existing explicit consent.
	 *
	 * @return bool
	 */
	public static function allowed(): bool {
		return defined( 'WP_UNINSTALL_PLUGIN' ) && WP_UNINSTALL_PLUGIN === plugin_basename( dirname( __DIR__, 2 ) . '/site-internals.php' )
			&& Preferences::removal_allowed() && '1' === Preferences::read()['uninstall_data']
			&& ! in_array( WP_UNINSTALL_PLUGIN, (array) get_option( 'active_plugins', array() ), true );
	}

	/**
	 * Verify each existing owned table against its known column shape, without
	 * creating anything. Unknown schemas abort before any deletion.
	 *
	 * @param \wpdb $db WordPress database.
	 * @return array|null Present table suffixes, or null on ambiguity.
	 */
	private static function present_tables( $db ): ?array {
		$present = array();
		foreach ( self::TABLES as $suffix => $fields ) {
			$table = $db->prefix . $suffix;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Fresh exact schema presence check is necessary before native uninstall; do not cache DDL state.
			$found = $db->get_var( $db->prepare( 'SHOW TABLES LIKE %s', $db->esc_like( $table ) ) );
			if ( '' !== $db->last_error || ( null !== $found && $table !== $found ) ) {
				return null;
			}
			if ( null === $found ) {
				continue;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Verify the actual schema before removing only known plugin-owned tables.
			$columns = $db->get_results( $db->prepare( 'SHOW COLUMNS FROM %i', $table ), ARRAY_A );
			if ( '' !== $db->last_error || ! is_array( $columns ) || array_column( $columns, 'Field' ) !== $fields ) {
				return null;
			}
			$present[] = $suffix;
		}
		return $present;
	}

	/**
	 * Inspect owned private storage without creating files. Delegate actual
	 * cleanup to the existing exclusive Inspector reset.
	 *
	 * @param \wpdb $db WordPress database.
	 * @param array $tables Previously verified table suffixes.
	 * @return bool
	 */
	private static function inspector_ready( $db, array $tables ): bool {
		require_once dirname( __DIR__ ) . '/Inspector/class-inspectionscratch.php';
		require_once dirname( __DIR__ ) . '/Inspector/class-inspectionreportstorage.php';
		$present = (bool) array_intersect( self::INSPECTOR_TABLES, $tables );
		$scope   = hash_hmac( 'sha256', DB_NAME . ':' . $db->prefix . ':' . ABSPATH, wp_salt( 'auth' ) );
		$present = $present || null !== \UIBMS\WPInternals\Inspector\InspectionScratch::root( $scope, false );
		foreach ( \UIBMS\WPInternals\Inspector\InspectionReportStorage::LOCATIONS as $location ) {
			$present = $present || null !== \UIBMS\WPInternals\Inspector\InspectionReportStorage::site_root( $scope, $location, false, true );
		}
		if ( ! $present ) {
			return true;
		}
		require_once dirname( __DIR__ ) . '/Inspector/class-parallelinspectionstore.php';
		return 'reset' === ( new \UIBMS\WPInternals\Inspector\ParallelInspectionStore( $db ) )->reset_ratings();
	}

	/**
	 * Remove only known, site-local owned data. Fail closed if server-rule
	 * ownership, Inspector cleanup, database identity or native APIs are uncertain.
	 *
	 * @return bool Whether all attempted cleanup was confirmed.
	 */
	public static function run(): bool {
		if ( ! self::allowed() ) {
			return false;
		}
		global $wpdb;
		if ( ! $wpdb instanceof \wpdb || get_class( $wpdb ) !== 'wpdb' || ! $wpdb->has_cap( 'identifier_placeholders' )
			|| ! is_string( $wpdb->prefix ) || ! preg_match( '/\A[A-Za-z0-9_]+\z/D', $wpdb->prefix )
			|| $wpdb->prefix !== $wpdb->base_prefix || ! defined( 'DB_NAME' ) ) {
			return false;
		}
		foreach ( array_keys( self::TABLES ) as $suffix ) {
			if ( strlen( $wpdb->prefix . $suffix ) > 64 ) {
				return false;
			}
		}
		$previous = $wpdb->suppress_errors( true );
		try {
			$tables = self::present_tables( $wpdb );
			if ( null === $tables ) {
				return false;
			}
			require_once dirname( __DIR__ ) . '/Security/class-policy.php';
			$security = \UIBMS\WPInternals\Security\Policy::read();
			if ( \UIBMS\WPInternals\Security\Policy::has_server_block( $security ) ) {
				require_once dirname( __DIR__ ) . '/Security/class-serverrules.php';
				if ( ! \UIBMS\WPInternals\Security\ServerRules::deactivate( $security ) ) {
					return false;
				}
			}
			if ( ! self::inspector_ready( $wpdb, $tables ) ) {
				return false;
			}
			// Reset may have prepared missing Inspector tables; reverify all identities.
			$tables = self::present_tables( $wpdb );
			if ( null === $tables ) {
				return false;
			}
			foreach ( self::CRON_HOOKS as $hook ) {
				$result = wp_unschedule_hook( $hook, true );
				if ( false === $result || is_wp_error( $result ) ) {
					return false;
				}
			}
			foreach ( $tables as $suffix ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.NoCaching -- Explicit native uninstall of this exact owned schema; WordPress offers no table-drop API. No user-derived identifiers or cacheable data query.
				if ( false === $wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . $suffix ) ) || '' !== $wpdb->last_error ) {
					return false;
				}
			}
			// Native API removes this exact site-specific preference key for all users,
			// without enumerating users or touching any other metadata.
			delete_metadata( 'user', 0, $wpdb->prefix . 'wpi_infrastructure_preferences', '', true );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Fresh exact key verification distinguishes no matching preferences from an unsuccessful native deletion.
			$remaining = $wpdb->get_var( $wpdb->prepare( 'SELECT 1 FROM %i WHERE meta_key = %s LIMIT 1', $wpdb->usermeta, $wpdb->prefix . 'wpi_infrastructure_preferences' ) );
			if ( '' !== $wpdb->last_error || null !== $remaining ) {
				return false;
			}
			delete_transient( 'uibms_wpi_login_counter_upgrade_pause' );
			delete_transient( \UIBMS\WPInternals\Security\Policy::proof_key() );
			foreach ( self::OPTIONS as $option ) {
				delete_option( $option );
				if ( null !== get_option( $option, null ) ) {
					return false;
				}
			}
			// Consent is last, so a partially failed removal remains retryable on reinstall.
			delete_option( Preferences::OPTION );
			return null === get_option( Preferences::OPTION, null );
		} catch ( \Throwable $error ) {
			return false;
		} finally {
			$wpdb->suppress_errors( $previous );
		}
	}
}
