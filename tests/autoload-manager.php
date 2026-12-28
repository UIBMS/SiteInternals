<?php
define('ABSPATH',dirname(__DIR__).'/');
function current_user_can($cap){return $GLOBALS['allow'];}
function is_multisite(){return $GLOBALS['multisite'];}
function wp_using_ext_object_cache(){return $GLOBALS['external'];}
$allow=true;$multisite=false;$external=false;
require ABSPATH.'site-internals/src/Diagnostics/class-autoloadmanager.php';
use UIBMS\WPInternals\Diagnostics\AutoloadManager as Work;
function expectAL($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
expectAL(Work::permitted()===(PHP_INT_SIZE>=8),'Capability and architecture');
foreach(array('active_plugins','siteurl','rewrite_rules','cron','widget_text','wp_user_roles','uibms_wpi_autoload_state','acme_api_key','acme_secret_value','acme_checkout_mode','_transient_example','acme_token_xyz','custom_registered') as $name){
    if($name==='custom_registered')continue;
    expectAL(!Work::eligible_name($name,'wp_'),'Protected '.$name);
}
expectAL(Work::eligible_name('acme_example_settings','wp_'),'Eligible namespace, not verified ownership');
expectAL(!Work::visible_name('acme_token_example')&&!Work::visible_name('<script>'),'Sensitive and unusual identifiers hidden');
expectAL(Work::id('0')===0&&Work::id('123')===123&&Work::id('-1')===null&&Work::id(array(2))===null&&Work::id('1 OR 1=1')===null,'Bounded numeric identifiers');
expectAL(Work::autoload_values()===array('yes')&&Work::status('yes',array('yes'))==='enabled'&&Work::status('no',array('yes'))==='disabled'&&Work::status('invalid',array('yes'))==='unknown','Legacy flags');
$external=true;expectAL(!Work::mutation_supported(),'External cache read-only');
$external=false;$multisite=true;expectAL(!Work::permitted(),'Multisite denied');
$multisite=false;$allow=false;expectAL(!Work::permitted(),'Capability denied');
echo "PASS: POL-07 identifier, protected names, native autoload semantics and capability contracts.\n";
