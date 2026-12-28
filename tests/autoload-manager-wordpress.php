<?php
if (!defined('ABSPATH')||!defined('WP_CLI')||!WP_CLI||getenv('WPI_DISPOSABLE_TEST_SITE')!=='yes') exit(1);
require_once WP_PLUGIN_DIR.'/site-internals/src/Diagnostics/class-autoloadmanager.php';
use UIBMS\WPInternals\Diagnostics\AutoloadManager as Work;
function alcheck($ok,$message){if(!$ok)WP_CLI::error('POL-07: '.$message);}
function aldeny(callable $fn,string $code){try{$fn();}catch(RuntimeException $e){alcheck($e->getMessage()===$code,'Expected '.$code.', received '.$e->getMessage());return;} alcheck(false,'Expected denial '.$code);}
global $wpdb;
alcheck($wpdb->prefix==='wpi_ci_'&&!is_multisite(),'Disposable custom prefix');
wp_set_current_user(get_user_by('login','ci_admin')->ID);
alcheck(!get_option(Work::STATE),'No autoload state created by ordinary initial dashboard');
$w=new Work($wpdb);
function alid($name){global $wpdb;return (int)$wpdb->get_var($wpdb->prepare("SELECT option_id FROM $wpdb->options WHERE option_name=%s",$name));}
function alflag($id){global $wpdb;return $wpdb->get_var($wpdb->prepare("SELECT autoload FROM $wpdb->options WHERE option_id=%d",$id));}
$name='acme_pol07_settings';$value=str_repeat('PRIVATE_POL07_FIXTURE',300);
alcheck(add_option($name,$value,'',true),'Fixture enabled');
$id=alid($name);$before=alflag($id);
$off='acme_pol07_other';add_option($off,'small','',false);$offid=alid($off);
$private='acme_pol07_secret';add_option($private,'PRIVATE_SECRET','',true);
$inspect=$w->inspect();
alcheck(count($inspect['items'])<=Work::WINDOW&&$inspect['enabled']>0&&$inspect['bytes']>=strlen($value),'Bounded real window and bytes');
alcheck(strpos(json_encode($inspect),'PRIVATE_POL07_FIXTURE')===false&&strpos(json_encode($inspect),$private)===false,'No payload or private identifier returned');
alcheck(in_array($id,array_column($inspect['items'],'id'),true)&&!get_option(Work::STATE),'Read-only inspection');
aldeny(static function()use($w){$w->preview(alid('active_plugins'),'disable');},'protected');
aldeny(static function()use($w,$private){$w->preview(alid($private),'disable');},'protected');
$p=$w->preview($id,'disable');
alcheck(alflag($id)===$before&&get_option($name)===$value,'Preview inert');
aldeny(static function()use($w,$p){$w->execute($p['token'],true,false);},'confirmation');
alcheck(alflag($id)===$before,'Missing backup inert');
$w->cancel($p['token']);
aldeny(static function()use($w,$p){$w->execute($p['token'],true,true);},'stale');
$p=$w->preview($id,'disable');
update_option($name,$value.'x',true);
aldeny(static function()use($w,$p){$w->execute($p['token'],true,true);},'stale');
update_option($name,$value,true);
alcheck(alflag($id)===$before,'Stale payload no flag change');
$p=$w->preview($id,'disable');$s=json_decode(get_option(Work::STATE),true);$s['plan']['at']=time()-Work::TTL-1;update_option(Work::STATE,wp_json_encode($s),false);
aldeny(static function()use($w,$p){$w->execute($p['token'],true,true);},'stale');
$p=$w->preview($id,'disable');$r=$w->execute($p['token'],true,true);
alcheck($r['status']==='completed'&&alflag($id)===$r['to']&&$r['from']===$before,'Verified disable');
alcheck(get_option($name)===$value&&!isset(wp_load_alloptions()[$name]),'Unchanged value, refreshed cache');
aldeny(static function()use($w,$p){$w->execute($p['token'],true,true);},'stale');
$restore=$w->preview($id,'restore',$r['token']);$rr=$w->execute($restore['token'],true,true);
alcheck($rr['status']==='completed'&&alflag($id)===$before&&get_option($name)===$value&&isset(wp_load_alloptions()[$name]),'Exact original flag restored, value unchanged');
$p=$w->preview($offid,'enable');$r=$w->execute($p['token'],true,true);
alcheck($r['status']==='completed'&&get_option($off)==='small'&&isset(wp_load_alloptions()[$off]),'Verified individual enable');
$large='acme_pol07_large';add_option($large,str_repeat('x',Work::MAX_ENABLE+1),'',false);
aldeny(static function()use($w,$large){$w->preview(alid($large),'enable');},'protected');
$p=$w->preview($offid,'disable');$s=json_decode(get_option(Work::STATE),true);$s['plan']['user']+=1000;update_option(Work::STATE,wp_json_encode($s),false);
aldeny(static function()use($w,$p){$w->execute($p['token'],true,true);},'stale');
alcheck(strpos(get_option(Work::STATE),'PRIVATE_POL07_FIXTURE')===false&&!in_array(alflag(alid(Work::STATE)),Work::autoload_values(),true),'Nonautoload bounded recovery metadata, no raw values');
$previous=wp_using_ext_object_cache();wp_using_ext_object_cache(true);
alcheck(!Work::mutation_supported(),'External cache excluded for mutation');wp_using_ext_object_cache($previous);
foreach(array($name,$off,$private,$large,Work::STATE) as $key)delete_option($key);
echo "PASS: POL-07 native bounded inspection, protected options, enable/disable, exact recovery, cache, immutable payload, stale/replay/expiry/user/backup protections.\n";
