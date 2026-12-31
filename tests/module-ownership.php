<?php
/** Isolated module ownership/route contract; no real WordPress changes. */
$mode = $argv[1] ?? 'site';
$root = $argv[2] ?? dirname(__DIR__) . '/site-internals';
define('ABSPATH', dirname(__DIR__) . '/');
if ($mode === 'cron') define('DOING_CRON', true);
if ($mode === 'cli') define('WP_CLI', true);
$hooks = $life = $assets = $local = $caps = array();
$menu = null;
function check($ok, $message) { if (!$ok) throw new RuntimeException($message); }
function is_admin() { return in_array($GLOBALS['mode'], array('site','ajax','network','user'), true); }
function wp_doing_ajax() { return $GLOBALS['mode'] === 'ajax'; }
function is_network_admin() { return $GLOBALS['mode'] === 'network'; }
function is_user_admin() { return $GLOBALS['mode'] === 'user'; }
function is_multisite() { return $GLOBALS['mode'] === 'network'; }
function is_super_admin() { return false; }
function wp_load_alloptions() { return array(); }
function get_option($key, $default = false) { check($key === 'active_plugins' || ($key === 'uibms_wpi_module_state' && in_array($GLOBALS['mode'],array('site','cron','cli'),true)), 'Unexpected option read: ' . $key); return $key === 'uibms_wpi_module_state' ? ($GLOBALS['module_state'] ?? $default) : $default; }
function get_site_option($key, $default = false) { check($key === 'active_sitewide_plugins', 'Unexpected network read'); return $default; }
function add_action($name,$callback,$priority=10,$args=1) { $GLOBALS['hooks'][$name][] = array($callback,$priority,$args); }
function register_activation_hook($file,$callback) { $GLOBALS['life']['activate'] = array($file,$callback); }
function register_deactivation_hook($file,$callback) { $GLOBALS['life']['deactivate'] = array($file,$callback); }
function current_user_can($cap) { return !empty($GLOBALS['caps'][$cap]); }
function add_menu_page($title,$label,$cap,$slug,$callback,$icon) { $GLOBALS['menu']=array($title,$label,$cap,$slug,$callback,$icon); return 'toplevel_page_wp-internals'; }
function __($s,$domain) { check($domain === 'site-internals','Text domain'); return $s; }
function esc_html__($s,$domain) { return __($s,$domain); }
function wp_unslash($s) { return stripslashes($s); }
function sanitize_text_field($s) { return strip_tags($s); }
function wp_die($message,$title='',$args=array()) { throw new RuntimeException($message,$args['response']??400); }
function wp_verify_nonce($nonce,$action) { return $nonce==='fixture' && $action==='wpi_navigation'; }
function check_admin_referer($action,$field) { throw new RuntimeException('Invalid nonce',403); }
function nocache_headers() {}
function wp_send_json_error($data,$status) { throw new RuntimeException($data['code'],$status); }
function wp_send_json_success($data) { $GLOBALS['response']=$data; }
function plugins_url($path,$file) { check(realpath($file)===realpath($GLOBALS['root'].'/site-internals.php'),'Asset entrypoint'); return '/plugin/'.$path; }
function wp_enqueue_style($handle,$url,$deps,$version) { $GLOBALS['assets'][]=array('style',$handle,$url,$deps,$version); }
function wp_enqueue_script($handle,$url,$deps,$version,$footer) { $GLOBALS['assets'][]=array('script',$handle,$url,$deps,$version,$footer); }
function wp_localize_script($handle,$name,$data) { $GLOBALS['local'][]=array($handle,$name,$data); }
function invoke($hook,...$args) { foreach ($GLOBALS['hooks'][$hook]??array() as $item) $item[0](...$args); }
function denied($fn,$status) { try { $fn(); } catch (RuntimeException $e) { check($e->getCode()===$status,'Unexpected response '.$e->getMessage()); return; } throw new RuntimeException('Expected denial'); }
$entry=$root.'/site-internals.php';
ob_start(); require $entry; check(ob_get_clean()==='', 'No bootstrap output');
$prefix='UIBMS\\WPInternals\\';
foreach(array('Admin\\Menu','Admin\\Dashboard','Admin\\DiagnosticAction','Admin\\ScreenAssets','Lifecycle\\Lifecycle','Automation\\Scheduler','Diagnostics\\Service') as $class) check(!class_exists($prefix.$class,false),'Premature load: '.$class);
$cron=array('uibms_wpi_cron_probe','uibms_wpi_automation_dispatch','uibms_wpi_automation_digest');
$site=array('admin_menu','admin_init','admin_post_wpi_run_diagnostics','admin_post_wpi_infra_sample','admin_post_wpi_automation','admin_post_wpi_database_maintenance','admin_post_wpi_autoload','admin_post_wpi_opt_resources','admin_post_wpi_opt_policy','admin_post_wpi_full_report','admin_post_wpi_security','admin_post_wpi_plugin_manage','admin_post_wpi_plugin_inspect','admin_post_wpi_inspector_reset','admin_post_wpi_inspector_resources','load-plugins.php');
check(array_keys($hooks)===($mode==='site'?$site:(in_array($mode,array('cron','cli'),true)?$cron:array())),'Exact native hook surface');
check(count($life)===(in_array($mode,array('site','ajax','network','user','cli'),true)?2:0),'Lifecycle scope');
foreach($life as $item) check(realpath($item[0])===realpath($entry)&&is_callable($item[1]),'Native lifecycle callback');
if ($mode!=='site') { echo "PASS: $mode scope\n"; exit; }
invoke('admin_menu'); check($menu===null,'Denied admin menu');
$_SERVER['REQUEST_METHOD']='POST';
denied(function(){invoke('admin_post_wpi_run_diagnostics');},403);
check(!class_exists($prefix.'Diagnostics\\Service',false),'Denied diagnostic service not loaded');
$caps['manage_options']=true; $_SERVER['REQUEST_METHOD']='GET';
denied(function(){invoke('admin_post_wpi_run_diagnostics');},405);
$_SERVER['REQUEST_METHOD']='POST'; $_POST=array('wpi_group'=>'invalid');
denied(function(){invoke('admin_post_wpi_run_diagnostics');},400);
$_POST=array('wpi_group'=>'runtime','wpi_nonce'=>'bad');
denied(function(){invoke('admin_post_wpi_run_diagnostics');},403);
check(!class_exists($prefix.'Diagnostics\\Service',false),'Denied method/nonce not loaded');
invoke('admin_menu'); check($menu[2]==='manage_options'&&$menu[3]==='wp-internals','Native menu identity');
invoke('admin_enqueue_scripts','index.php'); check(!$assets,'Unrelated screen no assets');
$caps['manage_options']=false; invoke('admin_enqueue_scripts','toplevel_page_wp-internals'); check(!$assets,'Denied assets');
$caps=array('manage_options'=>true,'view_site_health_checks'=>true,'activate_plugins'=>true);
$snapshots=array();
foreach(array('overview','core','database','runtime','frontend','infrastructure','plugins','settings','security','optimization','automation','components','findings','report','health','site_info','about') as $view) {
    $_GET=array('wpi_view'=>$view); $assets=$local=array();
    invoke('admin_enqueue_scripts','toplevel_page_wp-internals');
    $expected='wp-internals-'.(array('core'=>'core-scan','database'=>'database-performance','runtime'=>'php-performance','frontend'=>'frontend-inventory','infrastructure'=>'infrastructure')[$view]??'navigation');
    check(in_array($expected,array_column($assets,1),true),'Screen script: '.$view);
    check(count($local)===4,'Preserved inspector/security/optimization messages');
    $styles=array_values(array_filter($assets,static function($asset){return $asset[0]==='style';}));
    // Site Health loads its own presentation only on its screen, after About.
    $healthScripts=array_values(array_filter($assets,static function($asset){return $asset[0]==='script'&&$asset[1]==='wp-internals-health';}));
    check(count($healthScripts)===($view==='health'?1:0),'Health script scope: '.$view);
    if ($view==='health') {
        $healthStyle=array_pop($styles);
        check($healthStyle[1]==='wp-internals-health'&&$healthStyle[3]===array('wp-internals-admin'),'Health style and dependency');
        check($healthScripts[0][3]===array('wp-internals-navigation'),'Health script dependency');
    }
    check(array_column($styles,1)===array('wp-internals-uibms','wp-internals-custom','wp-internals-admin','wp-internals-quality-grade','wp-internals-plugins-redesign','wp-internals-security-redesign','wp-internals-optimization-redesign','wp-internals-core-redesign','wp-internals-frontend-redesign','wp-internals-database-redesign','site-internals-documentation','site-internals-about'),'Exact local style handles');
    check($styles[0][3]===array(),'No dependency for pinned framework');
    check(end($styles)[3]===array('wp-internals-admin'),'About depends only on admin styles');
    check($styles[count($styles)-2][3]===array("wp-internals-admin"),"Documentation depends on admin styles");
    for($i=1;$i<count($styles)-2;++$i) check($styles[$i][3]===array($styles[$i-1][1]),'Pinned native stylesheet dependency order');
    foreach($assets as &$asset) {
        if ($asset[1]!=='wp-internals-uibms') {
            if ($root===dirname(__DIR__).'/site-internals') check($asset[4]===UIBMS_WPI_VERSION,'Runtime asset version');
            $asset[4]='plugin-version';
        }
    }
    unset($asset); $snapshots[$view]=array($assets,$local);
}
require_once $root.'/src/Admin/class-navigation.php';
use UIBMS\WPInternals\Admin\Navigation;
use UIBMS\WPInternals\Admin\ScreenRoutes;
foreach(Navigation::VIEWS as $v) check(Navigation::view(array('page'=>'wp-internals','wpi_view'=>$v))===$v,'Fragment route '.$v);
foreach(array(array('page'=>'plugins'),array('page'=>'wp-internals','action'=>'delete'),array('page'=>'wp-internals','wpi_view'=>array('core')),array('page'=>'wp-internals','wpi_view'=>'components')) as $q) check(Navigation::view($q)===null,'Reject out-of-contract fragment');
check(Navigation::direct_post('settings',array('wpi_settings_action'=>'save'))&&!Navigation::direct_post('overview',array('wpi_settings_action'=>'save')),'Exact direct POST contract');
if(class_exists(ScreenRoutes::class)) {
    check(ScreenRoutes::active('automation')==='settings'&&ScreenRoutes::active('components')==='plugins'&&ScreenRoutes::active(array())==='overview','Legacy full-page aliases');
    foreach(array('infrastructure','settings','automation','components','frontend','optimization','security','plugins','report','about') as $v) check(!ScreenRoutes::needs_diagnostics($v,''),'Independent route '.$v);
    foreach(array('',false,'core','database','runtime','health','site_info','overview','unknown') as $v) check(ScreenRoutes::needs_diagnostics($v,''),'Diagnostic route');
    check(!ScreenRoutes::needs_diagnostics('findings','history')&&ScreenRoutes::needs_diagnostics('findings',''),'History-only bypass');
}
$_SERVER['HTTP_X_WPI_NAVIGATION']='1'; $_SERVER['HTTP_X_WPI_NAV_NONCE']='fixture'; $_SERVER['REQUEST_METHOD']='GET'; $_GET=array('page'=>'wp-internals','wpi_view'=>'core');
$count=0; $render=static function()use(&$count){++$count;echo '<div id="wpi-dashboard">Fixture</div>';};
Navigation::serve($render);check($count===1&&strpos($response['html'],'Fixture')!==false,'Fragment renders once');
if($root===dirname(__DIR__).'/site-internals') check($response['version']===UIBMS_WPI_VERSION,'Fragment version');
$caps['manage_options']=false;denied(function()use($render){Navigation::serve($render);},403);
$caps['manage_options']=true;$_SERVER['HTTP_X_WPI_NAV_NONCE']='bad';denied(function()use($render){Navigation::serve($render);},403);
$_SERVER['HTTP_X_WPI_NAV_NONCE']='fixture';$_SERVER['REQUEST_METHOD']='POST';$_POST=array('wpi_info_action'=>'refresh');
denied(function()use($render){Navigation::serve($render);},400);check($count===1,'Denied requests never render');
Navigation::complete('https://example.invalid/wp-admin/admin.php?page=wp-internals&wpi_run=saved');
check(strpos($response['location'],'wpi_run=saved')!==false,'Native completion location');
if($root===dirname(__DIR__).'/site-internals') check($response['version']===UIBMS_WPI_VERSION,'Completion version');
if ($root === dirname(__DIR__).'/site-internals') {
    $module_state = array('schema'=>1,'disabled'=>array('plugins','database','php','automation','history','security','report','infrastructure','frontend'));
    $_SERVER['REQUEST_METHOD']='GET'; $_POST=array();
    foreach (array('plugins','database','runtime','automation','security','report','frontend') as $view) {
        $_GET=array('page'=>'wp-internals','wpi_view'=>$view);
        denied(function()use($render){Navigation::serve($render);},403);
        unset($_SERVER['HTTP_X_WPI_NAVIGATION']);
        denied(function(){invoke('load-toplevel_page_wp-internals');},403);
        $_SERVER['HTTP_X_WPI_NAVIGATION']='1';
    }
    foreach (array('components','unknown') as $view) { $_GET=array('wpi_view'=>$view); denied(function(){invoke('load-toplevel_page_wp-internals');},403); }
    check($count===1,'Denied fragments never render');
    unset($_SERVER['HTTP_X_WPI_NAVIGATION']);
    foreach (array('HTTP_X_WPI_DATABASE_OBSERVATION','HTTP_X_WPI_PHP_REPORT','HTTP_X_WPI_PHP_SAMPLE') as $key) {
        $_GET=array('wpi_view'=>'overview'); $_SERVER[$key]='1';
        denied(function(){invoke('load-toplevel_page_wp-internals');},403);
        unset($_SERVER[$key]);
    }
    foreach (array(array('wpi_view'=>'findings','wpi_tab'=>'history'),array('wpi_view'=>'settings','wpi_settings_category'=>'inspector')) as $query) {
        $_GET=$query;
        denied(function(){invoke('load-toplevel_page_wp-internals');},403);
    }
    $_SERVER['REQUEST_METHOD']='POST';
    $_GET=array('wpi_view'=>'settings','wpi_settings_category'=>'display');
    $_POST=array('wpi_settings_action'=>'save_cache');
    denied(function(){invoke('load-toplevel_page_wp-internals');},403);
    $_POST=array('wpi_group'=>'database','wpi_nonce'=>'fixture');
    foreach (array('run_diagnostics','full_report','database_maintenance','autoload','automation','plugin_inspect','inspector_reset','inspector_resources','security','infra_sample') as $action) {
        denied(function()use($action){invoke('admin_post_wpi_'.$action);},403);
    }
    $before_native=$hooks;
    invoke('load-plugins.php');
    check($before_native===$hooks,'Disabled native ratings');
    $module_state['disabled']=array('security');
    $_POST=array('wpi_plugin_operation'=>'custom_path');
    denied(function(){invoke('admin_post_wpi_plugin_manage');},403);
    $module_state['disabled']=array('plugins','security','optimization','core','monitoring','database');
    $_GET=array('wpi_view'=>'runtime'); $assets=$local=array();
    invoke('admin_enqueue_scripts','toplevel_page_wp-internals');
    check(array_column($assets,1)===array('wp-internals-uibms','wp-internals-custom','wp-internals-admin','wp-internals-frontend-redesign','site-internals-documentation','site-internals-about','site-internals-about','wp-internals-navigation'),'Inactive module assets absent');
    check($assets[3][3]===array('wp-internals-admin') && !$local,'Disabled styles cannot be restored by dependencies');
    $module_state=array('schema'=>99);
    $_SERVER['REQUEST_METHOD']='GET'; $_POST=array(); $_GET=array('wpi_view'=>'core');
    denied(function(){invoke('load-toplevel_page_wp-internals');},403);
    $_GET=array('wpi_view'=>'about'); invoke('load-toplevel_page_wp-internals');
}
if (($argv[3] ?? '') === '--snapshot') {
    echo json_encode($snapshots,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)."\n";
} else {
    echo "PASS: site hooks, route authorization, asset/localization and fragment contracts.\n";
}
