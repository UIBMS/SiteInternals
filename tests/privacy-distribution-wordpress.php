<?php
/** Native WordPress/SQL lifecycle proof. Only run in an explicitly disposable loopback installation. */
if (!defined('ABSPATH') || getenv('WPI_DISPOSABLE_TEST_SITE') !== 'yes'
    || DB_NAME !== 'site_internals_com08' || !preg_match('/\A127\.0\.0\.1:[0-9]+\z/D', DB_HOST)
    || get_option('siteurl') !== 'http://127.0.0.1' || is_multisite()) {
    throw new RuntimeException('Refusing to run outside disposable COM-08 site');
}
require_once ABSPATH . 'wp-admin/includes/plugin.php';
$root = WP_PLUGIN_DIR . '/site-internals';
require_once $root . '/src/Privacy/class-preferences.php';
require_once $root . '/src/Diagnostics/class-service.php';
require_once $root . '/src/Inspector/class-parallelinspectionstore.php';
use UIBMS\WPInternals\Privacy\Preferences;
use UIBMS\WPInternals\Diagnostics\Storage;
use UIBMS\WPInternals\Inspector\ParallelInspectionStore;

function com08_expect($condition, $message) {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}
function com08_table_exists($table) {
    global $wpdb;
    return $table === $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)));
}
function com08_save_privacy($remove) {
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = array(
        'wpi_settings_action' => 'save_privacy',
        'wpi_settings_nonce' => wp_create_nonce('wpi_infrastructure_settings'),
        'wpi_privacy_icons' => '1',
        'wpi_privacy_uninstall' => $remove,
    );
    $_REQUEST = $_POST;
    com08_expect(Preferences::save_request(), 'Authorized native form save failed');
    wp_cache_flush();
    com08_expect(Preferences::read() === array('remote_icons'=>'1', 'uninstall_data'=>$remove), 'Native option fresh read');
}
global $wpdb;
wp_set_current_user(get_user_by('login', 'fixture_admin')->ID);
$plugin = 'site-internals/site-internals.php';
$diag = $wpdb->prefix.'uibms_diagnostics';
$inspector = $wpdb->prefix.'uibms_wpi_inspect';
$mode = getenv('WPI_COM08_PHASE');
if ($mode === 'prepare') {
    com08_expect(!is_wp_error(activate_plugin($plugin)), 'Native activation failed');
    com08_expect(is_plugin_active($plugin), 'Plugin not active');
    $store = new Storage($wpdb);
    com08_expect($store->record(static function () { return array((new \UIBMS\WPInternals\Diagnostics\RuntimeCheck())->run()); }) === 'saved', 'Native diagnostics schema initialization');
    com08_expect(com08_table_exists($diag), 'Diagnostic table absent');
    com08_expect((new ParallelInspectionStore($wpdb))->reset_ratings() === 'reset', 'Native Inspector reset failed');
    com08_expect(com08_table_exists($inspector), 'Inspector schema absent');
    update_option('com08_unrelated_option', 'preserve');
    update_user_option(get_current_user_id(), 'wpi_infrastructure_preferences', array('live'=>false), false);
    update_user_option(get_current_user_id(), 'com08_unrelated_preference', 'preserve', false);
    com08_save_privacy('0');
    com08_expect(in_array($wpdb->get_var($wpdb->prepare('SELECT autoload FROM %i WHERE option_name=%s', $wpdb->options, Preferences::OPTION)), array('no','off','auto-off'), true), 'Privacy option must not autoload');
    deactivate_plugins($plugin);
    com08_expect(uninstall_plugin($plugin), 'Native default uninstall invocation');
    com08_expect(com08_table_exists($diag) && com08_table_exists($inspector), 'Default uninstall must retain data');
    com08_expect(get_option(Preferences::OPTION)['uninstall_data'] === '0', 'Default retains preference');
    echo "PASS: native activation, SQL initialization/Inspector reset, nonce-backed setting persisted and default uninstall retained data.\n";
} elseif ($mode === 'opt-in') {
    com08_expect(Preferences::read() === array('remote_icons'=>'1','uninstall_data'=>'0'), 'Fresh process privacy persistence');
    com08_expect(!is_wp_error(activate_plugin($plugin)), 'Native reactivation');
    com08_save_privacy('1');
    deactivate_plugins($plugin);
    com08_expect(!is_plugin_active($plugin), 'Must be inactive before uninstall');
    com08_expect(uninstall_plugin($plugin), 'Native opt-in uninstall invocation');
    com08_expect(!com08_table_exists($diag) && !com08_table_exists($inspector), 'Exact plugin tables were not removed');
    com08_expect(null === get_option(Preferences::OPTION, null), 'Consent removed only after completed cleanup');
    com08_expect(false === get_user_option('wpi_infrastructure_preferences'), 'Owned preference should be removed');
    com08_expect(get_option('com08_unrelated_option') === 'preserve' && get_user_option('com08_unrelated_preference') === 'preserve', 'Unrelated data must be retained');
    com08_expect(com08_table_exists($wpdb->posts) && get_user_by('login','fixture_admin') instanceof WP_User, 'WordPress core data must remain');
    echo "PASS: independent request persistence, authorized opt-in native uninstall, exact real SQL cleanup, unrelated data preserved.\n";
} else {
    throw new RuntimeException('Unknown disposable test phase');
}
