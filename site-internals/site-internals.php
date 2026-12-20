<?php
/**
 * Plugin Name: Site Internals by UIBMS
 * Description: WordPress diagnostics, optimization and repair. On-demand and optional scheduled diagnostics.
 * Version: 0.0.77
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: UIBMS
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: site-internals
 */

namespace UIBMS\WPInternals;

if (!defined('ABSPATH')) {
    exit;
}

// Do not run two copies with the same persistent identity. WordPress has already
// read these native active-plugin options during its normal bootstrap.
if (in_array('wp-internals/wp-internals.php',(array)get_option('active_plugins',array()),true)
    || (is_multisite() && isset(((array)get_site_option('active_sitewide_plugins',array()))['wp-internals/wp-internals.php']))) {
    if (is_admin()) {
        register_activation_hook(__FILE__,static function(){
            wp_die(esc_html__('Deactivate the previous WP Internals plugin before activating Site Internals. Existing data will be retained.','site-internals'));
        });
    }
    return;
}

// Optional passive PHP collection. Core already loaded its autoloaded options
// to resolve active plugins; never load the collector for an absent consent.
if (function_exists('wp_load_alloptions')) {
    $uibms_wpi_php_options=wp_load_alloptions();
    $uibms_wpi_php_rate=is_array($uibms_wpi_php_options)?($uibms_wpi_php_options['uibms_wpi_php_passive_rate']??null):null;
    // Only consult the optimizer option if already autoloaded by WordPress.
    // Default mode has no new option lookup, hooks, module or frontend assets.
    if (!is_admin()&&!is_multisite()&&isset($uibms_wpi_php_options['uibms_wpi_optimization'])&&!(defined('UIBMS_WPI_OPTIMIZATION_BYPASS')&&UIBMS_WPI_OPTIMIZATION_BYPASS)) {
        $uibms_wpi_opt=get_option('uibms_wpi_optimization');
        if (is_array($uibms_wpi_opt)&&!empty($uibms_wpi_opt['rules'])&&empty($uibms_wpi_opt['paused'])) {
            require_once __DIR__.'/src/Optimization/Runtime.php';
            Optimization\Runtime::register();
        }
        unset($uibms_wpi_opt);
    }
    // Policy controls are independent of resource hints; only load when explicitly saved and unpaused.
    if (!is_multisite()&&isset($uibms_wpi_php_options['uibms_wpi_optimization_policies'])&&!(defined('UIBMS_WPI_OPTIMIZATION_BYPASS')&&UIBMS_WPI_OPTIMIZATION_BYPASS)) {
        $uibms_wpi_policies=get_option('uibms_wpi_optimization_policies');
        if (is_array($uibms_wpi_policies)) foreach ($uibms_wpi_policies as $uibms_wpi_policy) {
            if (is_array($uibms_wpi_policy)&&!empty($uibms_wpi_policy['rules'])&&empty($uibms_wpi_policy['paused'])) {
                require_once __DIR__.'/src/Optimization/PolicyRuntime.php';
                Optimization\PolicyRuntime::register();
                break;
            }
        }
        unset($uibms_wpi_policies,$uibms_wpi_policy);
    }
    unset($uibms_wpi_php_options);
    if(PHP_INT_SIZE>=8&&in_array($uibms_wpi_php_rate,array('1','5','10','100',1,5,10,100),true)&&!is_multisite()){
        // Select before including the collector: unsampled requests do not load it.
        $uibms_wpi_php_selected=false;
        try{$uibms_wpi_php_selected=(int)$uibms_wpi_php_rate===100||random_int(1,100)<=(int)$uibms_wpi_php_rate;}catch(\Throwable $e){}
        if($uibms_wpi_php_selected){
            require_once __DIR__.'/src/Monitoring/PhpStats.php';
            Monitoring\PhpStats::register((int)$uibms_wpi_php_rate);
        }
        unset($uibms_wpi_php_selected);
    }
    unset($uibms_wpi_php_rate);
}

// A deliberately scheduled, one-shot diagnostic callback is registered only
// in native Cron or WP-CLI execution contexts. No frontend hook, query, or I/O.
if ((defined('DOING_CRON') && DOING_CRON) || (defined('WP_CLI') && WP_CLI)) {
    add_action('uibms_wpi_cron_probe', static function ($token) {
        require_once __DIR__ . '/src/Diagnostics/CoreCronProbe.php';
        Diagnostics\CoreCronProbe::observe($token);
    }, 10, 1);
    add_action('uibms_wpi_automation_dispatch', static function ($token) {
        require_once __DIR__.'/src/Automation/Scheduler.php';
        Automation\Scheduler::dispatch($token);
    },10,1);
    add_action('uibms_wpi_automation_digest', static function ($token) {
        require_once __DIR__.'/src/Automation/Scheduler.php';
        Automation\Scheduler::digest($token);
    },10,1);
    if (defined('DOING_CRON') && DOING_CRON) {
        return;
    }
}

// Ordinary public requests load nothing else. AJAX, network and user admin
// are intentionally excluded; this batch exposes a site-level dashboard only.
$uibms_wpi_admin=is_admin();
// Native lifecycle registration only in administration/CLI, no frontend I/O.
// Activation/deactivation callbacks load automation only on the exact native hook.
if (($uibms_wpi_admin || (defined('WP_CLI') && WP_CLI)) && function_exists('register_activation_hook') && function_exists('register_deactivation_hook')) {
    register_activation_hook(__FILE__,static function($networkWide=false){
        require_once __DIR__.'/src/Automation/Scheduler.php';
        Automation\Scheduler::lifecycle((bool)$networkWide,true);
        require_once __DIR__.'/src/Monitoring/PhpStats.php';
        Monitoring\PhpStats::lifecycle();
        require_once __DIR__.'/src/Optimization/Settings.php';
        Optimization\Settings::lifecycle();
        require_once __DIR__.'/src/Optimization/PolicySettings.php';
        Optimization\PolicySettings::lifecycle();
    });
    register_deactivation_hook(__FILE__,static function($networkWide=false){
        require_once __DIR__.'/src/Automation/Scheduler.php';
        Automation\Scheduler::lifecycle((bool)$networkWide,false);
        require_once __DIR__.'/src/Monitoring/PhpStats.php';
        Monitoring\PhpStats::lifecycle();
        require_once __DIR__.'/src/Optimization/Settings.php';
        Optimization\Settings::lifecycle();
        require_once __DIR__.'/src/Optimization/PolicySettings.php';
        Optimization\PolicySettings::lifecycle();
    });
}
if (!$uibms_wpi_admin || wp_doing_ajax() || is_network_admin() || is_user_admin()) {
    unset($uibms_wpi_admin);
    return;
}
unset($uibms_wpi_admin);

require_once __DIR__.'/src/Admin/TextCatalog.php';

add_action('admin_menu', static function () {
    if (!current_user_can('manage_options')) {
        return;
    }
    require_once __DIR__ . '/src/Admin/Menu.php';
    Admin\Menu::register(__FILE__);
});

// The authorized write route is registered only in site administration.
add_action('admin_post_wpi_run_diagnostics', static function () {
    require_once __DIR__ . '/src/Admin/Menu.php';
    Admin\Menu::handleRun();
});

/** Authenticated, read-only fragment response. Registered only in site admin. */
add_action('admin_post_wpi_infra_sample', static function () {
    require_once __DIR__ . '/src/Admin/Infrastructure.php';
    Admin\Infrastructure::handleSample();
});

add_action('admin_post_wpi_automation',static function(){
    require_once __DIR__.'/src/Admin/Automation.php';
    Admin\Automation::handle();
});

add_action('admin_post_wpi_component_work',static function(){
    require_once __DIR__.'/src/Admin/ComponentActions.php';
    Admin\ComponentActions::handle();
});

// Keep the new callback out of the public entrypoint's compiled closure set.
require_once __DIR__.'/src/Admin/DatabaseMaintenanceRoute.php';

add_action('admin_post_wpi_optimization',static function(){
    require_once __DIR__.'/src/Admin/CoreOptimizationView.php';
    Admin\CoreOptimizationView::handle();
});

add_action('admin_post_wpi_opt_resources',static function(){
    require_once __DIR__.'/src/Admin/OptimizationResources.php';
    Admin\OptimizationResources::handle();
});

add_action('admin_post_wpi_opt_policy',static function(){
    require_once __DIR__.'/src/Admin/OptimizationPolicyView.php';
    Admin\OptimizationPolicyView::handle();
});
