<?php
/** MOD-04B local contracts. No WordPress installation, jobs or outbound calls. */
use UIBMS\WPInternals\Modules\State;
use UIBMS\WPInternals\Automation\Scheduler;
use UIBMS\WPInternals\Admin\FullSiteReport;
use UIBMS\WPInternals\History\Service;

define('ABSPATH', dirname(__DIR__).'/');
$mode = $argv[1] ?? 'cron';
if ($mode === 'cron' || $mode === 'stale') define('DOING_CRON',true);
$hooks = $reads = array();
$disabled = array('core','automation','optimization','security','php');
if ($mode === 'stale') $disabled = array();
function verify_runtime($ok,$msg) { if (!$ok) throw new RuntimeException($msg); }
function get_option($key,$default=false) {
    $GLOBALS['reads'][]=$key;
    if ($key==='active_plugins') return array();
    verify_runtime($key==='uibms_wpi_module_state','Inactive service read '.$key);
    return array('schema'=>1,'disabled'=>$GLOBALS['disabled']);
}
function wp_load_alloptions() {
    return $GLOBALS['mode']==='opted' ? array('uibms_wpi_php_passive_rate'=>'100','uibms_wpi_security'=>'1','uibms_wpi_optimization_policies'=>'1') : array();
}
function add_action($key,$fn) { $GLOBALS['hooks'][$key]=$fn; }
function is_multisite(){return false;}
function is_admin(){return false;}
function __($s,$domain){return $s;}
if ($mode==='opted') $_GET['wpi_login_probe']='1';
require ABSPATH.'site-internals/site-internals.php';
if ($mode==='stale') {
    verify_runtime(count($hooks)===3,'Default cron hooks');
    $disabled=array('automation','core');
    foreach ($hooks as $fn) $fn(str_repeat('a',64));
} else {
    verify_runtime(!$hooks,'Inactive callbacks');
}
foreach (array('Automation\\Scheduler','Diagnostics\\CoreCronProbe','Security\\Policy','Optimization\\PolicyRuntime','Monitoring\\PhpStats') as $class) {
    verify_runtime(!class_exists('UIBMS\\WPInternals\\'.$class,false),'Inactive load '.$class);
}
if ($mode==='idle') verify_runtime($reads===array('active_plugins')&&!class_exists(State::class,false),'Idle bootstrap overhead');
echo "PASS $mode bootstrap, ".count($reads)." option calls incl. active_plugins\n";
if ($mode!=='cron') exit;
$src=ABSPATH.'site-internals/src/';
require $src.'Automation/class-scheduler.php';
verify_runtime(Scheduler::dispatch('stale')==='restricted' && Scheduler::digest('stale')==='restricted','Disabled direct calls');
$disabled=array('database','history','security','optimization','infrastructure');
$s=array('profiles'=>array('database'=>array('enabled'=>true,'due'=>1),'php'=>array('enabled'=>true,'due'=>2)),'last_dispatch'=>0);
$r=new ReflectionMethod(Scheduler::class,'runnable');
$r->setAccessible(true);
$active=$r->invoke(null,$s);
verify_runtime(array_keys($active['profiles'])===array('php') && count($s['profiles'])===2,'Preserve preferences');
verify_runtime(UIBMS\WPInternals\Automation\State::due($active,5)==='php','Skip unavailable priority profile');
$r=new ReflectionMethod(Scheduler::class,'visible_alerts');
$r->setAccessible(true);
verify_runtime($r->invoke(null,array(array('profile'=>'database'),array('profile'=>'php')))===array(array('profile'=>'php')),'Mail/inbox');
require_once $src.'History/class-service.php';
verify_runtime(Service::manual(null,'',1,'','php',array())==='restricted','Manual history');
verify_runtime(Service::read('runtime.wordpress','manual_web','retained')['state']==='restricted','History read');
require_once $src.'Admin/class-fullsitereport.php';
$r=new ReflectionMethod(FullSiteReport::class,'sections');
$r->setAccessible(true);
verify_runtime(array_keys($r->invoke(null))===array('core','frontend','php','health','findings'),'Report sections');
$available=State::availability();
verify_runtime(!State::evidence($available,'database.tables') && State::evidence($available,'runtime.wordpress') && !State::evidence($available,'unknown.id'),'Shared findings');
echo "PASS mixed profiles, alerts, history, reports and evidence\n";
