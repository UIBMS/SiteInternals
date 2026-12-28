<?php
if (!function_exists('wp_json_encode')) { function wp_json_encode($data, $options = 0, $depth = 512) { return json_encode($data, $options, $depth); } }
// Isolated foundation gate, not a full WordPress performance benchmark.
$plugin = dirname(__DIR__) . '/site-internals/site-internals.php';
function expect($condition, $message) {
    if (!$condition) {
        fwrite(STDERR, "FAIL: " . $message . "\n");
        exit(1);
    }
}
expect(is_file($plugin), 'Plugin entrypoint exists');
$source = file_get_contents($plugin);
foreach (array('Plugin Name: Site Internals by UIBMS', 'Requires at least: 6.4', 'Requires PHP: 7.4', 'Text Domain: site-internals') as $header) {
    expect(strpos($source, $header) !== false, 'Header: ' . $header);
}
expect(preg_match('/^[ \t]*\*[ \t]*Version:[ \t]*[0-9]+\.[0-9]+\.[0-9]+[ \t]*$/m', $source) === 1, 'Valid semantic version header');
// Deliberate direct-access guard check in a separate PHP process.
// An isolated runtime launcher may supply its own loader and extensions.
$phpBinary = getenv('SITE_INTERNALS_TEST_PHP') ?: PHP_BINARY;
$command = escapeshellarg($phpBinary) . ' -r ' . escapeshellarg('require ' . var_export($plugin, true) . '; echo "guard_failed";');
$output = array();
$code = 0;
exec($command, $output, $code);
expect($code === 0 && implode('', $output) === '', 'Direct access must stop before further execution');

// Model the native bootstrap options already in memory. Other unexpected API calls fail.
function is_admin() { return false; }
function is_multisite() { return false; }
function get_option($key, $default = false) {
    if ($key !== "active_plugins") { throw new RuntimeException("Unexpected option read: " . $key); }
    return $default;
}
define('ABSPATH', dirname(__DIR__) . '/');
$includedBefore = get_included_files();
$memoryBefore = memory_get_usage();
ob_start();
require $plugin;
expect(ob_get_clean() === '', 'No output during normal bootstrap');
$memoryDelta = max(0, memory_get_usage() - $memoryBefore);
expect($memoryDelta < 1048576, 'One bootstrap retains under 1 MiB (observed ' . $memoryDelta . ' bytes)');
expect(array_diff(get_included_files(), array_merge($includedBefore, array(realpath($plugin)))) === array(), 'Public bootstrap loads no other plugin files');
// Compare repeated warm includes. Time budget is a narrow bootstrap microbenchmark.
$times = array();
for ($i = 0; $i < 101; ++$i) {
    $start = hrtime(true);
    require $plugin;
    $times[] = (hrtime(true) - $start) / 1000000;
}
sort($times);
$median = $times[50];
expect($median < 1.0, 'Isolated median include under 1 ms');
printf("PASS: PHP %s; median isolated include %.4f ms; one-bootstrap retained memory %d bytes.\n", PHP_VERSION, $median, $memoryDelta);

$assets = dirname($plugin) . '/assets/css/';
$vendor = json_decode(file_get_contents($assets . 'uibms-source.json'), true);
expect(is_array($vendor) && $vendor['bytes'] === filesize($assets . 'uibms.scoped.min.css'), 'Pinned CSS size');
expect($vendor['sha256'] === hash_file('sha256', $assets . 'uibms.scoped.min.css'), 'Pinned CSS SHA-256');
expect(is_file($assets . 'UIBMS-LICENSE.txt'), 'Upstream MIT license included');
foreach (array('src/Admin/class-menu.php', 'src/Admin/class-dashboard.php', 'src/Diagnostics/engine.php', 'src/Diagnostics/class-storage.php', 'src/Diagnostics/class-service.php', 'src/Diagnostics/class-corecheck.php', 'src/Admin/class-coretext.php', 'src/Diagnostics/class-databasecheck.php', 'src/Admin/class-databasetext.php', 'src/Diagnostics/class-runtimediagnostics.php', 'src/Diagnostics/class-sitehealthcheck.php', 'src/Admin/class-runtimetext.php', 'src/Admin/class-evidencetext.php', 'src/Admin/class-healthtext.php', 'src/Admin/class-siteinformation.php', 'src/Admin/class-informationreference.php', 'src/Diagnostics/class-corecronobservation.php', 'src/Diagnostics/class-corecronprobe.php','src/Diagnostics/class-corefunctiontests.php','src/Automation/class-state.php','src/Automation/class-store.php','src/Automation/class-grant.php','src/Automation/class-collector.php','src/Automation/class-notifications.php','src/Automation/class-scheduler.php','src/Admin/class-settings.php','src/Admin/class-automation.php','src/History/class-contract.php','src/History/class-store.php','src/History/class-service.php','src/Admin/class-history.php','src/Diagnostics/class-componentaccess.php','src/Diagnostics/class-componentinventory.php','src/Diagnostics/class-localfilesystem.php','src/Diagnostics/class-databasemaintenance.php','src/Admin/class-databasemaintenanceview.php','src/Admin/database-maintenance-route.php') as $relative) {
    $file = dirname($plugin) . '/' . $relative;
    $output = array();
    $code = 0;
    exec(escapeshellarg($phpBinary) . ' -r ' . escapeshellarg('require ' . var_export($file, true) . '; echo "guard_failed";'), $output, $code);
    expect($code === 0 && implode('', $output) === '', 'Direct-access guard: ' . $relative);
}
