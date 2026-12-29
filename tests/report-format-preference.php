<?php
// Local WordPress stubs. The report uses an empty diagnostic store.
define('ABSPATH', dirname(__DIR__).'/');
define('DB_NAME', 'report_format_fixture');

$allowed = true;
$stored = array('history_range' => '30d');
$writes = 0;
function current_user_can($cap) { return $GLOBALS['allowed']; }
function is_multisite() { return false; }
function get_current_user_id() { return 12; }
function get_option($key, $default = false) { return $default; }
function get_user_option($key) {
    expect($key === 'wpi_infrastructure_preferences', 'Read existing option');
    return $GLOBALS['stored'];
}
function update_user_option($user, $key, $value, $global) {
    expect($user === 12 && $key === 'wpi_infrastructure_preferences' && !$global, 'Scoped preference write');
    $GLOBALS['stored'] = $value;
    ++$GLOBALS['writes'];
}
function wp_unslash($value) { return stripslashes($value); }
function sanitize_text_field($value) { return trim(strip_tags($value)); }
function esc_html($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function esc_attr($value) { return esc_html($value); }
function esc_url($value) { return esc_html($value); }
function __($value, $domain) { return $value; }
function wp_date($format, $time) { return gmdate($format, $time); }
function esc_html_e($value, $domain) { echo esc_html($value); }
function esc_html__($value, $domain) { return esc_html($value); }
function checked($value) { if ($value) echo ' checked="checked"'; }
function selected($value, $choice) { if ($value === $choice) echo ' selected="selected"'; }
function admin_url($path) { return 'https://example.invalid/wp-admin/'.$path; }
function wp_nonce_field(...$args) {}
function check_admin_referer($action, $key) {
    expect(array($action, $key) === array('wpi_infrastructure_settings', 'wpi_settings_nonce')
        || array($action, $key) === array('wpi_full_report', 'wpi_report_nonce'), 'Scoped nonce');
    return $_POST[$key] === 'valid';
}
function wp_die($message, $title, $args) { throw new RuntimeException($message, $args['response']); }
function expect($result, $message) { if (!$result) throw new RuntimeException($message); }

require ABSPATH.'site-internals/src/Admin/class-textcatalog.php';
require ABSPATH.'site-internals/src/Admin/class-moduleaccess.php';
require_once ABSPATH.'site-internals/src/Admin/class-infrastructuresettings.php';
require ABSPATH.'site-internals/src/Admin/class-fullsitereport.php';

use UIBMS\WPInternals\Admin\InfrastructureSettings;
use UIBMS\WPInternals\Admin\MonitoringPreferences;
use UIBMS\WPInternals\Admin\FullSiteReport;

function render_screen(callable $render, ?array $post = null): string {
    $_GET = array('wpi_settings_category' => 'display');
    $_REQUEST = $_POST = $post ?? array();
    $_SERVER['REQUEST_METHOD'] = $post === null ? 'GET' : 'POST';
    ob_start();
    try { $render(); return ob_get_contents(); }
    finally { ob_end_clean(); }
}
function format_selected(string $html, string $field, string $format): bool {
    return preg_match('/<select[^>]* name="wpi_'.preg_quote($field, '/').'"[^>]*>(.*?)<\/select>/s', $html, $options) === 1
        && preg_match('/value="'.preg_quote($format, '/').'"\s+selected(?:="selected")?\s*>/', $options[1]) === 1;
}

$settings = array(InfrastructureSettings::class, 'render');
$report = array(FullSiteReport::class, 'render');
$wpdb = new class {
    public $prefix = 'wp_';
    public function suppress_errors($value) { return false; }
};
$save = array('wpi_settings_action'=>'save','wpi_settings_nonce'=>'valid','wpi_duration_hours'=>'00','wpi_duration_minutes'=>'00','wpi_duration_seconds'=>'30','wpi_default_live'=>'1','wpi_missing_open'=>'0');
$formats = MonitoringPreferences::DISPLAY_OPTIONS['report_format']['choices'];
expect($formats === array_keys(MonitoringPreferences::REPORT_FORMAT_LABELS), 'Format IDs match report labels');
expect(format_selected(render_screen($report), 'format', 'pdf') && $writes === 0, 'Legacy report default and read-only GET');
foreach ($formats as $format) {
    render_screen($settings, $save + array('wpi_report_format' => $format));
    $count = $writes;
    $html = render_screen($report);
    expect(format_selected(render_screen($settings), 'report_format', $format), 'Settings read back saved format');
    expect(format_selected($html, 'format', $format), 'Report preselects saved format');
    expect(strpos($html, 'name="wpi_private" value="1" checked') !== false && strpos($html, 'name="wpi_technical" value="1">') !== false, 'Report privacy and detail defaults');
    expect($writes === $count && $stored['history_range'] === '30d', 'Reads preserve other preferences');
}
expect(format_selected(render_screen($report), 'detail', 'standard'), 'Legacy detail defaults to standard');
foreach (MonitoringPreferences::DISPLAY_OPTIONS['report_detail']['choices'] as $detail) {
    render_screen($settings, $save + array('wpi_report_detail' => $detail));
    $html = render_screen($report);
    expect(format_selected(render_screen($settings), 'report_detail', $detail), 'Settings read back saved detail');
    expect(format_selected($html, 'detail', $detail), 'Report preselects saved detail');
    expect(strpos($html, 'name="wpi_private" value="1" checked') !== false, 'Privacy redaction remains selected');
}
$previous = $stored;
$count = $writes;
foreach (array('TECHNICAL', 'invalid', array('executive')) as $bad) {
    render_screen($settings, $save + array('wpi_report_detail' => $bad, 'wpi_history_range' => '24h'));
    expect($stored === $previous && $writes === $count, 'Invalid detail rejects entire save');
}
$count = $writes;
foreach (array('PDF','svg',array('csv')) as $bad) {
    render_screen($settings, $save + array('wpi_report_format' => $bad, 'wpi_history_range' => '24h'));
    expect($stored === $previous && $writes === $count, 'Invalid format rejects entire save');
}
render_screen($settings, $save);
render_screen($settings, array_replace($save, array('wpi_settings_nonce'=>'bad', 'wpi_report_format'=>'csv')));
$allowed = false;
render_screen($settings, $save + array('wpi_report_format' => 'csv'));
expect($stored === $previous && $writes === $count, 'Legacy form, invalid nonce and denied capability do not erase or change saved format');
$allowed = true;
try {
    render_screen(array(FullSiteReport::class, 'handle'), array(
        'wpi_report_nonce'=>'valid','wpi_sections'=>array('core'),'wpi_format'=>'svg',
    ));
    throw new RuntimeException('Invalid report format reached export');
} catch (RuntimeException $error) {
    expect($error->getCode() === 400, 'Report POST rejects an unsupported format');
}
render_screen($settings, array('wpi_settings_action'=>'restore','wpi_settings_nonce'=>'valid'));
expect(format_selected(render_screen($report), 'format', 'pdf') && format_selected(render_screen($report), 'detail', 'standard'), 'Restore returns to print format and standard detail');
echo "PASS: report format defaults, native settings readback, strict validation, capability/nonce and privacy defaults.\n";
