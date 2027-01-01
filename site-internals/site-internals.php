<?php
/**
 * Plugin Name: Site Internals by UIBMS
 * Description: WordPress diagnostics, optimization, hardening and repair. On-demand and optional scheduled diagnostics.
 * Version: 0.0.270
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: UIBMS
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: site-internals
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'UIBMS_WPI_FILE' ) ) {
	define( 'UIBMS_WPI_FILE', __FILE__ );
}
if ( ! defined( 'UIBMS_WPI_VERSION' ) ) {
	define( 'UIBMS_WPI_VERSION', '0.0.270' );
}

// Do not run two copies with the same persistent identity. WordPress has already
// read these native active-plugin options during its normal bootstrap.
if ( in_array( 'wp-internals/wp-internals.php', (array) get_option( 'active_plugins', array() ), true )
	|| ( is_multisite() && isset( ( (array) get_site_option( 'active_sitewide_plugins', array() ) )['wp-internals/wp-internals.php'] ) ) ) {
	if ( is_admin() ) {
		register_activation_hook(
			__FILE__,
			static function () {
				wp_die( esc_html__( 'Deactivate the previous WP Internals plugin before activating Site Internals. Existing data will be retained.', 'site-internals' ) );
			}
		);
	}
	return;
}

// Standard WordPress requests load no extra files. Resolve custom routes before storage hooks.
$uibms_wpi_limited = false;
if ( defined( 'PG4WP_DRIVER' ) || defined( 'DB_DRIVER' ) || defined( 'DB_ENGINE' ) || defined( 'DATABASE_TYPE' ) || ( isset( $GLOBALS['wpdb'] ) && is_object( $GLOBALS['wpdb'] ) && 'wpdb' !== get_class( $GLOBALS['wpdb'] ) ) ) {
	require_once __DIR__ . '/src/Support/class-databaserouting.php';
	$uibms_wpi_limited = Support\DatabaseRouting::limited( $GLOBALS['wpdb'] ?? null );
}

// Optional passive PHP collection. Core already loaded its autoloaded options
// to resolve active plugins; never load the collector for an absent consent.
if ( function_exists( 'wp_load_alloptions' ) ) {
	$uibms_wpi_php_options = wp_load_alloptions();
	$uibms_wpi_php_rate    = is_array( $uibms_wpi_php_options ) ? ( $uibms_wpi_php_options['uibms_wpi_php_passive_rate'] ?? null ) : null;
	// Only consult the optimizer option if already autoloaded by WordPress.
	// Default mode has no new option lookup, hooks, module or frontend assets.
	// Only the retained Core policies can initialize an optimization runtime.
	if ( ! $uibms_wpi_limited && ! is_multisite() && isset( $uibms_wpi_php_options['uibms_wpi_optimization_policies'] ) && ! ( defined( 'UIBMS_WPI_OPTIMIZATION_BYPASS' ) && UIBMS_WPI_OPTIMIZATION_BYPASS ) ) {
		require_once __DIR__ . '/src/Modules/class-state.php';
		if ( Modules\State::allows( 'runtime', 'optimization' ) ) {
			$uibms_wpi_policies = get_option( 'uibms_wpi_optimization_policies' );
			$uibms_wpi_policy   = is_array( $uibms_wpi_policies ) ? ( $uibms_wpi_policies['core'] ?? null ) : null;
			if ( is_array( $uibms_wpi_policy ) && ! empty( $uibms_wpi_policy['rules'] ) && empty( $uibms_wpi_policy['paused'] ) ) {
				require_once __DIR__ . '/src/Optimization/class-policyruntime.php';
				Optimization\PolicyRuntime::register();
			}
			unset( $uibms_wpi_policies, $uibms_wpi_policy );
		}
	}

	$uibms_wpi_login_probe_requested = false;
	$uibms_wpi_preview               = false;
	if ( 'cli' === PHP_SAPI || ! function_exists( 'filter_has_var' ) || filter_has_var( INPUT_GET, 'wpi_srv_route' )
		|| filter_has_var( INPUT_GET, 'wpi_login_probe' ) || filter_has_var( INPUT_GET, 'wpi_preview' ) ) {
		require_once __DIR__ . '/src/Support/class-requestinput.php';
		if ( Support\RequestInput::has_query_flag( 'wpi_srv_route' ) && ! is_multisite() && ! ( defined( 'UIBMS_WPI_SECURITY_BYPASS' ) && UIBMS_WPI_SECURITY_BYPASS ) ) {
			require_once __DIR__ . '/src/Modules/class-state.php';
			if ( Modules\State::allows( 'runtime', 'security' ) ) {
				require_once __DIR__ . '/src/Security/class-servercapabilities.php';
				add_action( 'plugins_loaded', array( Security\ServerCapabilities::class, 'mark_route' ) );
			}
		}
		// Security is opt-in. A route proof is an explicit authenticated request;
		// the query flag only gates loading, never authorizes the proof.
		$uibms_wpi_login_probe_requested = Support\RequestInput::has_query_flag( 'wpi_login_probe' );
		$uibms_wpi_preview               = Support\RequestInput::has_query_flag( 'wpi_preview' ) && Support\RequestInput::has_query_flag( 'wpi_proof' );
	}
	if ( ! is_multisite() && ! ( defined( 'UIBMS_WPI_SECURITY_BYPASS' ) && UIBMS_WPI_SECURITY_BYPASS )
		&& ( isset( $uibms_wpi_php_options['uibms_wpi_security'] )
			|| $uibms_wpi_login_probe_requested || $uibms_wpi_preview ) ) {
		require_once __DIR__ . '/src/Modules/class-state.php';
		if ( Modules\State::allows( 'runtime', 'security' ) ) {
			require_once __DIR__ . '/src/Security/class-policy.php';
			$uibms_wpi_security = Security\Policy::read();
			if ( ! $uibms_wpi_limited && ( isset( $uibms_wpi_security['upload_ini']['due'] ) || isset( $uibms_wpi_security['sensitive_modes'] ) ) && is_admin() ) {
				require_once __DIR__ . '/src/Security/class-servertransaction.php';
				add_action( 'admin_init', array( Security\ServerTransaction::class, 'catch_up' ) );
			}
			if ( ! $uibms_wpi_limited && isset( $uibms_wpi_security['sensitive_modes'] ) && defined( 'DOING_CRON' ) && DOING_CRON ) {
				require_once __DIR__ . '/src/Security/class-sensitivepermissions.php';
				add_action( Security\SensitivePermissions::HOOK, array( Security\SensitivePermissions::class, 'refresh' ) );
			}
			if ( ! $uibms_wpi_limited && isset( $uibms_wpi_security['upload_ini']['due'] ) ) {
				add_action( Security\UploadIni::HOOK, array( Security\UploadIni::class, 'confirm' ) );
			}
			if ( $uibms_wpi_preview || isset( $uibms_wpi_security['provider'] ) ) {
				require_once __DIR__ . '/src/Security/class-routedintegration.php';
				add_action( 'plugins_loaded', array( Security\RoutedIntegration::class, 'dispatch' ), 1 );
			}
			if ( $uibms_wpi_security['rules'] || $uibms_wpi_security['plugin_paths'] || $uibms_wpi_login_probe_requested ) {
				require_once __DIR__ . '/src/Security/class-runtime.php';
				Security\Runtime::register( $uibms_wpi_security );
			}
			unset( $uibms_wpi_security );
		}
	}
	unset( $uibms_wpi_php_options, $uibms_wpi_login_probe_requested, $uibms_wpi_preview );
	if ( ! $uibms_wpi_limited && PHP_INT_SIZE >= 8 && in_array( $uibms_wpi_php_rate, array( '1', '5', '10', '100', 1, 5, 10, 100 ), true ) && ! is_multisite() ) {
		// Select before including the collector: unsampled requests do not load it.
		$uibms_wpi_php_selected = false;
		try {
			$uibms_wpi_php_selected = 100 === (int) $uibms_wpi_php_rate || random_int( 1, 100 ) <= (int) $uibms_wpi_php_rate;
		} catch ( \Throwable $e ) {
			/* Non-fatal fallback; keep caller resilient. */ unset( $e ); }
		if ( $uibms_wpi_php_selected ) {
			require_once __DIR__ . '/src/Modules/class-state.php';
			if ( Modules\State::allows( 'runtime', 'php_passive' ) ) {
				require_once __DIR__ . '/src/Monitoring/class-phpstats.php';
				Monitoring\PhpStats::register( (int) $uibms_wpi_php_rate );
			}
		}
		unset( $uibms_wpi_php_selected );
	}
	unset( $uibms_wpi_php_rate );
}

// Preserve existing runtime policies. Do not initialize MySQL storage or register write routes.
if ( $uibms_wpi_limited ) {
	unset( $uibms_wpi_limited );
	if ( ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) && function_exists( 'register_activation_hook' ) && function_exists( 'register_deactivation_hook' ) ) {
		$uibms_wpi_lifecycle = static function ( $network_wide = false ) {
			require_once __DIR__ . '/src/Lifecycle/class-lifecycle.php';
			Lifecycle\Lifecycle::limited( (bool) $network_wide );
		};
		register_activation_hook( __FILE__, $uibms_wpi_lifecycle );
		register_deactivation_hook( __FILE__, $uibms_wpi_lifecycle );
		unset( $uibms_wpi_lifecycle );
	}
	if ( is_admin() && ! wp_doing_ajax() && ! is_network_admin() && ! is_user_admin() ) {
		add_action(
			'admin_menu',
			static function () {
				require_once __DIR__ . '/src/Admin/class-platformview.php';
				Admin\PlatformView::menu();
			}
		);
	}
	return;
}
unset( $uibms_wpi_limited );

// A deliberately scheduled, one-shot diagnostic callback is registered only
// in native Cron or WP-CLI execution contexts. No frontend hook, query, or I/O.
if ( ( defined( 'DOING_CRON' ) && DOING_CRON ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	require_once __DIR__ . '/src/Modules/class-state.php';
	if ( Modules\State::allows( 'job', 'uibms_wpi_cron_probe' ) ) {
		add_action(
			'uibms_wpi_cron_probe',
			static function ( $token ) {
				if ( ! Modules\State::allows( 'job', 'uibms_wpi_cron_probe' ) ) {
					return;
				}
				require_once __DIR__ . '/src/Diagnostics/class-corecronprobe.php';
				Diagnostics\CoreCronProbe::observe( $token );
			},
			10,
			1
		);
	}
	if ( Modules\State::allows( 'job', 'uibms_wpi_automation_dispatch' ) ) {
		add_action(
			'uibms_wpi_automation_dispatch',
			static function ( $token ) {
				if ( ! Modules\State::allows( 'job', 'uibms_wpi_automation_dispatch' ) ) {
					return;
				}
				require_once __DIR__ . '/src/Automation/class-scheduler.php';
				Automation\Scheduler::dispatch( $token );
			},
			10,
			1
		);
	}
	if ( Modules\State::allows( 'job', 'uibms_wpi_automation_digest' ) ) {
		add_action(
			'uibms_wpi_automation_digest',
			static function ( $token ) {
				if ( ! Modules\State::allows( 'job', 'uibms_wpi_automation_digest' ) ) {
					return;
				}
				require_once __DIR__ . '/src/Automation/class-scheduler.php';
				Automation\Scheduler::digest( $token );
			},
			10,
			1
		);
	}
	if ( defined( 'DOING_CRON' ) && DOING_CRON ) {
		return;
	}
}

// Ordinary public requests load nothing else. AJAX, network and user admin
// are intentionally excluded; this batch exposes a site-level dashboard only.
$uibms_wpi_admin = is_admin();
// Native lifecycle registration only in administration/CLI, no frontend I/O.
// Activation/deactivation callbacks load automation only on the exact native hook.
if ( ( $uibms_wpi_admin || ( defined( 'WP_CLI' ) && WP_CLI ) ) && function_exists( 'register_activation_hook' ) && function_exists( 'register_deactivation_hook' ) ) {
	$uibms_wpi_lifecycle = static function ( $network_wide = false ) {
		require_once __DIR__ . '/src/Lifecycle/class-lifecycle.php';
		Lifecycle\Lifecycle::reset( $network_wide );
	};
	register_activation_hook( __FILE__, $uibms_wpi_lifecycle );
	register_deactivation_hook( __FILE__, $uibms_wpi_lifecycle );
	unset( $uibms_wpi_lifecycle );
}
if ( ! $uibms_wpi_admin || wp_doing_ajax() || is_network_admin() || is_user_admin() ) {
	unset( $uibms_wpi_admin );
	return;
}
unset( $uibms_wpi_admin );

require_once __DIR__ . '/src/Admin/site-admin-routes.php';
