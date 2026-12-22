<?php
// Focused local contract for personal display settings; no real WP/database/network.
define('ABSPATH', dirname(__DIR__).'/');
$allowed=true;$stored=array('live'=>false,'interval'=>27,'missing_open'=>true,'php'=>array('live'=>true,'interval'=>18));$writes=0;
function current_user_can($cap){return $GLOBALS['allowed'];}
function is_multisite(){return false;}
function get_current_user_id(){return 42;}
function get_user_option($key){check($key==='wpi_infrastructure_preferences','Existing option');return $GLOBALS['stored'];}
function update_user_option($user,$key,$record,$global){check($user===42&&$key==='wpi_infrastructure_preferences'&&$global===false,'Personal site-scoped write');$GLOBALS['stored']=$record;++$GLOBALS['writes'];return true;}
function wp_unslash($s){return stripslashes($s);}
function sanitize_text_field($s){return trim(strip_tags($s));}
function esc_html($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function esc_attr($s){return esc_html($s);}
function esc_url($s){return esc_html($s);}
function __($s,$d){return $s;}
function esc_html__($s,$d){return esc_html($s);}
function esc_html_e($s,$d){echo esc_html($s);}
function esc_attr_e($s,$d){echo esc_attr($s);}
function admin_url($s){return 'https://example.invalid/wp-admin/'.$s;}
function wp_nonce_field(...$args){}
function check_admin_referer($action,$key){check($action==='wpi_infrastructure_settings'&&$key==='wpi_settings_nonce','Scoped verification');return $_POST[$key]==='valid';}
function wp_die(...$args){throw new RuntimeException('Request denied');}
function disabled($v){if($v)echo 'disabled';}
function check($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
require ABSPATH.'site-internals/src/Admin/TextCatalog.php';
require ABSPATH.'site-internals/src/Admin/InfrastructureSettings.php';
require ABSPATH.'site-internals/src/Admin/PluginInspectionView.php';
use UIBMS\WPInternals\Admin\MonitoringPreferences as M;
use UIBMS\WPInternals\Admin\InfrastructureSettings as S;
use UIBMS\WPInternals\Admin\PluginInspectionView as V;
use UIBMS\WPInternals\Support\InspectionPagination as P;
function screen($post=null){$_GET=array('wpi_settings_category'=>'display');$_SERVER['REQUEST_METHOD']=$post===null?'GET':'POST';$_POST=$post??array();$_REQUEST=$_POST;ob_start();try{S::render();return ob_get_contents();}finally{ob_end_clean();}}
$legacy=$stored;
$base=array('wpi_settings_action'=>'save','wpi_settings_category'=>'display','wpi_settings_nonce'=>'valid','wpi_duration_hours'=>'00','wpi_duration_minutes'=>'00','wpi_duration_seconds'=>'27','wpi_missing_open'=>'1');
check(M::read()['inspector_page_size']===10,'Legacy default');
check(strpos(screen(),'name="wpi_inspector_page_size"')!==false&&$writes===0,'GET read-only');
foreach(P::SIZES as $size){
    $html=screen($base+array('wpi_inspector_page_size'=>(string)$size));
    check(M::read()['inspector_page_size']===$size&&strpos($html,'value="'.$size.'" selected>'.$size.'</option>')!==false,'Save and render');
    check(M::infrastructure(M::read())===array('live'=>false,'interval'=>27,'missing_open'=>true)&&M::read()['php']===$legacy['php'],'Preserve monitoring and PHP');
    ob_start();V::render('demo','demo/demo.php','1.0',false,static function(){},M::read()['inspector_page_size']);$view=ob_get_clean();
    check(strpos($view,'value="'.$size.'" selected>'.$size.'</option>')!==false,'Inspector initial selection');
}
$before=$stored;$n=$writes;
foreach(array('0','100','050','20.0',array('20')) as $bad){screen($base+array('wpi_inspector_page_size'=>$bad));check($writes===$n&&$stored===$before,'Invalid input rejected');}
screen($base);check($stored===$before,'Old form preserves new preference');
screen(array_replace($base,array('wpi_settings_nonce'=>'bad','wpi_inspector_page_size'=>'5')));check($stored===$before,'Invalid nonce rejected');
$allowed=false;screen($base+array('wpi_inspector_page_size'=>'5'));check($stored===$before,'Denied capability');$allowed=true;
screen(array('wpi_settings_action'=>'restore','wpi_settings_nonce'=>'valid','wpi_settings_category'=>'display'));check(M::read()===M::defaults(),'Restore defaults');
check(M::normalize(array('inspector_page_size'=>'50'))['inspector_page_size']===10,'Malformed stored value normalized');
echo "PASS: legacy preference, all four sizes, settings persistence/readback, inspector selection, invalid values, nonce, capability, legacy form and restore.\n";
