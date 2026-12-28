<?php
/** Isolated COM-07 proof; no real WordPress, network, database or site mutation. */
define('ABSPATH', dirname(__DIR__).'/');
define('DB_NAME', 'com07-fixture-'.bin2hex(random_bytes(16)));
define('WP_PLUGIN_DIR', ABSPATH.'fixture-plugins-not-installed');
define('ARRAY_A', 'ARRAY_A');
$_SERVER['DOCUMENT_ROOT']=ABSPATH;
$options=$caps=$guide=$hooks=$meta=$transients=array();
$multi=$super=$write_fail=false;
function verify($ok,$label){if(!$ok){throw new RuntimeException($label);}}
function get_option($key,$default=false){return $GLOBALS['options'][$key]??$default;}
function update_option($key,$value,$autoload=false){verify(false===$autoload,'Privacy option must not autoload');if($GLOBALS['write_fail'])return false;$GLOBALS['options'][$key]=$value;return true;}
function delete_option($key){unset($GLOBALS['options'][$key]);return true;}
function current_user_can($cap){return !empty($GLOBALS['caps'][$cap]);}
function is_multisite(){return $GLOBALS['multi'];}
function is_super_admin(){return $GLOBALS['super'];}
function wp_unslash($s){return stripslashes($s);}
function sanitize_text_field($s){return trim(strip_tags($s));}
function __($s,$d){verify('site-internals'===$d,'Translation domain');return $s;}
function esc_html($s){return htmlspecialchars($s,ENT_QUOTES,'UTF-8');}
function esc_html__($s,$d){return esc_html(__($s,$d));}
function wp_die($message,$title='',$args=array()){throw new RuntimeException($message,$args['response']??400);}
function check_admin_referer($action,$field){return $action==='wpi_infrastructure_settings'&&$field==='wpi_settings_nonce'&&($_REQUEST[$field]??'')==='good';}
function plugin_basename($path){return 'site-internals/site-internals.php';}
function wp_salt($scheme){return DB_NAME;}
function get_current_user_id(){return 42;}
function wp_unschedule_hook($hook,$error=false){$GLOBALS['hooks'][]=$hook;return 0;}
function is_wp_error($v){return false;}
function delete_metadata($type,$id,$key,$value,$all){verify($type==='user'&&$id===0&&$all===true,'Exact native metadata removal');unset($GLOBALS['meta'][$key]);return true;}
function delete_transient($key){$GLOBALS['transients'][]=$key;return true;}
function wp_add_privacy_policy_content($name,$html){$GLOBALS['guide'][$name]=$html;}
class wpdb {
    public $prefix='proof_', $base_prefix='proof_', $usermeta='proof_usermeta', $last_error='', $tables=array(), $drops=array(), $fail=false, $silent=false;
    function has_cap($cap){return $cap==='identifier_placeholders';}
    function suppress_errors($bool){$old=$this->silent;$this->silent=$bool;return $old;}
    function esc_like($s){return $s;}
    function prepare($sql,...$args){return array($sql,$args);}
    function get_var($query){$this->last_error='';list($sql,$args)=$query;if($sql==='SHOW TABLES LIKE %s')return isset($this->tables[$args[0]])?$args[0]:null;if($sql==='SELECT 1 FROM %i WHERE meta_key = %s LIMIT 1')return isset($GLOBALS['meta'][$args[1]])?'1':null;throw new RuntimeException('Unexpected fixture query: '.$sql);}
    function get_results($query,$mode){$this->last_error='';list($sql,$args)=$query;verify($sql==='SHOW COLUMNS FROM %i','Only exact schema lookup');return array_map(function($v){return array('Field'=>$v);},$this->tables[$args[0]]);}
    function query($query){list($sql,$args)=$query;verify($sql==='DROP TABLE IF EXISTS %i','Only exact DROP');if($this->fail){$this->last_error='fixture failure';return false;}$this->last_error='';$this->drops[]=$args[0];unset($this->tables[$args[0]]);return 1;}
}
require ABSPATH.'site-internals/src/Privacy/class-uninstall.php';
require ABSPATH.'site-internals/src/Privacy/class-policyguide.php';
require ABSPATH.'site-internals/src/Admin/class-pluginmanagement.php';
require_once ABSPATH.'site-internals/src/Admin/class-navigation.php';
use UIBMS\WPInternals\Privacy\Preferences as P;
use UIBMS\WPInternals\Privacy\Uninstall as U;
use UIBMS\WPInternals\Privacy\PolicyGuide as G;
use UIBMS\WPInternals\Admin\PluginManagement as M;
use UIBMS\WPInternals\Admin\Navigation as N;
$wpdb=new wpdb();
$defaults=array('remote_icons'=>'0','uninstall_data'=>'0');
verify(P::read()===$defaults && P::normalize(array('remote_icons'=>true,'uninstall_data'=>1))===$defaults,'Strict defaults');
function request($icons='1',$remove='1',$nonce='good',$method='POST'){
    $_SERVER['REQUEST_METHOD']=$method;
    $_POST=array('wpi_settings_action'=>'save_privacy','wpi_privacy_icons'=>$icons,'wpi_settings_nonce'=>$nonce);
    if($remove!==null)$_POST['wpi_privacy_uninstall']=$remove;
    $_REQUEST=$_POST;
}
request();verify(!P::save_request(),'Capability required');
$caps=array_fill_keys(array('manage_options','view_site_health_checks','delete_plugins','activate_plugins','manage_privacy_options'),true);
request('1','1','good','GET');verify(!P::save_request(),'POST required');
request();unset($_POST['wpi_settings_nonce']);try{P::save_request();throw new RuntimeException('Accepted query nonce');}catch(RuntimeException $e){verify($e->getCode()===403,'POST nonce required');}
request('1','1','bad');verify(!P::save_request(),'Bad nonce denied');
request(array('1'));verify(!P::save_request(),'Malformed selection rejected');
request();$write_fail=true;verify(!P::save_request()&&P::read()===$defaults,'Failed persistence not reported saved');
$write_fail=false;verify(P::save_request()&&P::read()===array('remote_icons'=>'1','uninstall_data'=>'1'),'Save both and reread');
$multi=true;request('0',null);verify(!P::save_request(),'Multisite non-superadmin denied');$super=true;request('0','1');verify(!P::save_request(),'Multisite forged remove denied');request('0',null);verify(P::save_request()&&P::read()['uninstall_data']==='1','Existing consent retained but unavailable');
$multi=false;request('0','0');verify(P::save_request()&&P::read()===$defaults,'Opt-out persists');
$logo=new ReflectionMethod(M::class,'logo');$logo->setAccessible(true);
$valid='https://ps.w.org/sample/assets/icon-128x128.png';
verify($logo->invoke(null,'sample',array('icons'=>array('1x'=>$valid)))==='','Artwork off by default');
verify($logo->invoke(null,'sample',array('icons'=>array('1x'=>$valid)),true)===$valid,'Exact opt-in artwork');
verify($logo->invoke(null,'sample',array('icons'=>array('1x'=>'https://evil.invalid/icon.png')),true)==='','Foreign artwork denied');
verify(N::direct_post('settings',array('wpi_settings_action'=>'save_privacy')),'Native AJAX allowlist');
$caps['manage_privacy_options']=false;G::register();verify(!$guide,'Privacy guide denied without permission');
$caps['manage_privacy_options']=true;G::register();verify(count($guide)===1&&strpos(reset($guide),'retains records by default')!==false,'Native suggested privacy copy');
verify(!U::run(),'Uninstall entry constant required');
define('WP_UNINSTALL_PLUGIN','site-internals/site-internals.php');
verify(!U::run()&&!$wpdb->drops,'Default retains');
request();verify(P::save_request(),'Explicit removal consent');
$options['active_plugins']=array(WP_UNINSTALL_PLUGIN);verify(!U::run(),'Active install protected');
$options['active_plugins']=array('wp-internals/wp-internals.php');verify(!U::run(),'Legacy package protected');
$options['active_plugins']=array();$multi=true;verify(!U::run(),'Multisite protected');$multi=false;
$caps['delete_plugins']=false;verify(!U::run(),'Uninstall requires native capability');$caps['delete_plugins']=true;
$wpdb->base_prefix='foreign_';verify(!U::run(),'Foreign prefix protected');$wpdb->base_prefix=$wpdb->prefix;
$wpdb->tables=array('proof_uibms_events'=>array('unrecognized'),'proof_posts'=>array('ID'),'proof_uibms_other'=>array('id'));
verify(!U::run()&&!$wpdb->drops,'Unknown table schema protected');
$wpdb->tables['proof_uibms_events']=array('id','operation_id','event_type','outcome','created_at');
$wpdb->tables['proof_uibms_wpi_login_counter']=array('peer_key','short_count','long_count','short_until','long_until','revision');
$wpdb->fail=true;verify(!U::run()&&P::read()['uninstall_data']==='1','Failed cleanup retains consent');
$wpdb->fail=false;
$options['uibms_wpi_security']=array('retained'=>true);
$options['unrelated_option']='hold';
$meta=array('proof_wpi_infrastructure_preferences'=>'remove','proof_other'=>'hold');
verify(U::run(),'Verified opt-in uninstall');
verify($wpdb->drops===array('proof_uibms_events','proof_uibms_wpi_login_counter'),'Only existing owned tables dropped');
verify(isset($wpdb->tables['proof_posts'],$wpdb->tables['proof_uibms_other'])&&!isset($options[P::OPTION],$options['uibms_wpi_security'])&&$options['unrelated_option']==='hold','Unrelated data preserved');
verify($meta===array('proof_other'=>'hold')&&count(array_unique($hooks))===3,'Exact preferences and hooks');
echo "PASS: privacy defaults, nonce, capability, persistence, browser artwork, guide, guarded native uninstall and unrelated data isolation\n";
