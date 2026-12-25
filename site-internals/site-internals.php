<?php
/**
 * Plugin Name: Site Internals by UIBMS
 * Description: WordPress diagnostics, optimization, hardening and repair. On-demand and optional scheduled diagnostics.
 * Version: 0.0.137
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

if (!defined( 'ABSPATH' )) {
    exit;
}

if (!defined( 'UIBMS_WPI_FILE' )) {
    define( 'UIBMS_WPI_FILE', __FILE__ );
}
if (!defined( 'UIBMS_WPI_VERSION' )) {
    define( 'UIBMS_WPI_VERSION', '0.0.137' );
}

// Do not run two copies with the same persistent identity. WordPress has already
// read these native active-plugin options during its normal bootstrap.
if (in_array( 'wp-internals/wp-internals.php',(array) get_option( 'active_plugins',array() ),true )
    || (is_multisite() && isset( ((array) get_site_option( 'active_sitewide_plugins',array() ))['wp-internals/wp-internals.php'] ))) {
    if (is_admin()) {
        register_activation_hook(
            __FILE__,
            static function () {
            wp_die( esc_html__( 'Deactivate the previous WP Internals plugin before activating Site Internals. Existing data will be retained.','site-internals' ) );
            }
        );
    }
    return;
}

// Optional passive PHP collection. Core already loaded its autoloaded options
// to resolve active plugins; never load the collector for an absent consent.
if (function_exists( 'wp_load_alloptions' )) {
    $uibms_wpi_php_options=wp_load_alloptions();
    $uibms_wpi_php_rate=is_array( $uibms_wpi_php_options )?($uibms_wpi_php_options['uibms_wpi_php_passive_rate']??null):null;
    // Only consult the optimizer option if already autoloaded by WordPress.
    // Default mode has no new option lookup, hooks, module or frontend assets.
    // Only the retained Core policies can initialize an optimization runtime.
    if (!is_multisite()&&isset( $uibms_wpi_php_options['uibms_wpi_optimization_policies'] )&&!(defined( 'UIBMS_WPI_OPTIMIZATION_BYPASS' )&&UIBMS_WPI_OPTIMIZATION_BYPASS)) {
        $uibms_wpi_policies=get_option( 'uibms_wpi_optimization_policies' );
        $uibms_wpi_policy=is_array( $uibms_wpi_policies )?($uibms_wpi_policies['core']??null):null;
        if (is_array( $uibms_wpi_policy )&&!empty( $uibms_wpi_policy['rules'] )&&empty( $uibms_wpi_policy['paused'] )) {
            require_once __DIR__.'/src/Optimization/class-policyruntime.php';
            Optimization\PolicyRuntime::register();
        }
        unset( $uibms_wpi_policies,$uibms_wpi_policy );
    }
    // Security is opt-in. A route proof is an explicit authenticated request;
    // the query flag only gates loading, never authorizes the proof.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Presence-only bootstrap hint; Runtime::loginRoute validates capability, method and nonce before any proof write.
    $uibms_wpi_login_probe_requested=isset( $_GET['wpi_login_probe'] );
    if (!is_multisite()&&!(defined( 'UIBMS_WPI_SECURITY_BYPASS' )&&UIBMS_WPI_SECURITY_BYPASS)
        &&(isset( $uibms_wpi_php_options['uibms_wpi_security'] )
            ||$uibms_wpi_login_probe_requested)) {
        require_once __DIR__.'/src/Security/class-policy.php';
        $uibms_wpi_security=Security\Policy::read();
        if ($uibms_wpi_security['rules']||$uibms_wpi_security['plugin_paths']||$uibms_wpi_login_probe_requested) {
            require_once __DIR__.'/src/Security/class-runtime.php';
            Security\Runtime::register( $uibms_wpi_security );
        }
        unset( $uibms_wpi_security );
    }
    unset( $uibms_wpi_php_options,$uibms_wpi_login_probe_requested );
    if (PHP_INT_SIZE>=8&&in_array( $uibms_wpi_php_rate,array('1','5','10','100',1,5,10,100),true )&&!is_multisite()) {
        // Select before including the collector: unsampled requests do not load it.
        $uibms_wpi_php_selected=false;
        try {
$uibms_wpi_php_selected=100 === (int) $uibms_wpi_php_rate||random_int( 1,100 )<=(int) $uibms_wpi_php_rate;
} catch ( \Throwable $e ) {
/* Non-fatal fallback; keep caller resilient. */ unset( $e ); }
        if ($uibms_wpi_php_selected) {
            require_once __DIR__.'/src/Monitoring/class-phpstats.php';
            Monitoring\PhpStats::register( (int) $uibms_wpi_php_rate );
        }
        unset( $uibms_wpi_php_selected );
    }
    unset( $uibms_wpi_php_rate );
}

// A deliberately scheduled, one-shot diagnostic callback is registered only
// in native Cron or WP-CLI execution contexts. No frontend hook, query, or I/O.
if ((defined( 'DOING_CRON' ) && DOING_CRON) || (defined( 'WP_CLI' ) && WP_CLI)) {
    add_action(
        'uibms_wpi_cron_probe',
        static function ($token) {
        require_once __DIR__ . '/src/Diagnostics/class-corecronprobe.php';
        Diagnostics\CoreCronProbe::observe( $token );
        },
        10,
        1
    );
    add_action(
        'uibms_wpi_automation_dispatch',
        static function ($token) {
        require_once __DIR__.'/src/Automation/class-scheduler.php';
        Automation\Scheduler::dispatch( $token );
        },
        10,
        1
    );
    add_action(
        'uibms_wpi_automation_digest',
        static function ($token) {
        require_once __DIR__.'/src/Automation/class-scheduler.php';
        Automation\Scheduler::digest( $token );
        },
        10,
        1
    );
    if (defined( 'DOING_CRON' ) && DOING_CRON) {
        return;
    }
}

// Ordinary public requests load nothing else. AJAX, network and user admin
// are intentionally excluded; this batch exposes a site-level dashboard only.
$uibms_wpi_admin=is_admin();
// Native lifecycle registration only in administration/CLI, no frontend I/O.
// Activation/deactivation callbacks load automation only on the exact native hook.
if (($uibms_wpi_admin || (defined( 'WP_CLI' ) && WP_CLI)) && function_exists( 'register_activation_hook' ) && function_exists( 'register_deactivation_hook' )) {
    register_activation_hook(
        __FILE__,
        static function ($network_wide=false) {
        require_once __DIR__.'/src/Automation/class-scheduler.php';
        Automation\Scheduler::lifecycle( (bool) $network_wide );
        require_once __DIR__.'/src/Monitoring/class-phpstats.php';
        Monitoring\PhpStats::lifecycle();
        require_once __DIR__.'/src/Optimization/class-policysettings.php';
        Optimization\PolicySettings::lifecycle();
        require_once __DIR__.'/src/Security/class-policy.php';
        Security\Policy::lifecycle();
        }
    );
    register_deactivation_hook(
        __FILE__,
        static function ($network_wide=false) {
        require_once __DIR__.'/src/Automation/class-scheduler.php';
        Automation\Scheduler::lifecycle( (bool) $network_wide );
        require_once __DIR__.'/src/Monitoring/class-phpstats.php';
        Monitoring\PhpStats::lifecycle();
        require_once __DIR__.'/src/Optimization/class-policysettings.php';
        Optimization\PolicySettings::lifecycle();
        require_once __DIR__.'/src/Security/class-policy.php';
        Security\Policy::lifecycle();
        }
    );
}
if (!$uibms_wpi_admin || wp_doing_ajax() || is_network_admin() || is_user_admin()) {
    unset( $uibms_wpi_admin );
    return;
}
unset( $uibms_wpi_admin );

require_once __DIR__.'/src/Admin/class-textcatalog.php';

add_action(
    'admin_menu',
    static function () {
    if (!current_user_can( 'manage_options' )) {
        return;
    }
    require_once __DIR__ . '/src/Admin/class-menu.php';
    Admin\Menu::register( __FILE__ );
    }
);

// The authorized write route is registered only in site administration.
add_action(
    'admin_post_wpi_run_diagnostics',
    static function () {
    require_once __DIR__ . '/src/Admin/class-menu.php';
    Admin\Menu::handle_run();
    }
);

/** Authenticated, read-only fragment response. Registered only in site admin. */
add_action(
    'admin_post_wpi_infra_sample',
    static function () {
    require_once __DIR__ . '/src/Admin/class-infrastructure.php';
    Admin\Infrastructure::handle_sample();
    }
);

add_action(
    'admin_post_wpi_automation',
    static function () {
    require_once __DIR__.'/src/Admin/class-automation.php';
    Admin\Automation::handle();
    }
);

// Keep the new callback out of the public entrypoint's compiled closure set.
require_once __DIR__.'/src/Admin/database-maintenance-route.php';

add_action(
    'admin_post_wpi_opt_resources',
    static function () {
    require_once __DIR__.'/src/Admin/class-optimizationresources.php';
    Admin\OptimizationResources::handle();
    }
);

add_action(
    'admin_post_wpi_opt_policy',
    static function () {
    require_once __DIR__.'/src/Admin/class-optimizationpolicyview.php';
    Admin\OptimizationPolicyView::handle();
    }
);


add_action(
    'admin_post_wpi_full_report',
    static function () {
    require_once __DIR__.'/src/Admin/class-fullsitereport.php';
    Admin\FullSiteReport::handle();
    }
);


add_action(
    'admin_post_wpi_security',
    static function () {
    require_once __DIR__.'/src/Admin/class-securityview.php';
    Admin\SecurityView::handle();
    }
);


require_once __DIR__.'/src/Admin/plugin-management-route.php';

require_once __DIR__.'/src/Admin/plugin-inspection-route.php';

add_action(
    'load-plugins.php',
    static function () {
    require_once __DIR__.'/src/Admin/class-pluginquality.php';
    require_once __DIR__.'/src/Admin/class-menu.php';
    Admin\PluginQuality::register();
    add_action(
        'admin_enqueue_scripts',
        static function ($hook) {
        if ('plugins.php' === $hook&&!is_multisite()&&current_user_can( 'manage_options' )&&current_user_can( 'activate_plugins' )) {
            wp_enqueue_style( 'wp-internals-quality-grade',plugins_url( 'assets/css/quality-grade.css',__FILE__ ),array(),Admin\Menu::VERSION );
        }
        }
    );
    }
);
