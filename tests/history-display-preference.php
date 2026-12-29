<?php
// Focused local contract for personal display settings; no real WP/database/network.
define('ABSPATH', dirname(__DIR__).'/');
define('DB_NAME', 'personal_display_fixture');
$allowed=true;$stored=array('live'=>false,'interval'=>27,'missing_open'=>true,'php'=>array('live'=>true,'interval'=>18));$writes=0;
function current_user_can($cap){return $GLOBALS['allowed'];}
function is_multisite(){return false;}
function get_current_user_id(){return 42;}
function get_current_blog_id(){return 1;}
function get_option($key,$default=false){return $default;}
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
function check($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
require ABSPATH.'site-internals/src/Admin/class-textcatalog.php';
require ABSPATH.'site-internals/src/Admin/class-moduleaccess.php';
require_once ABSPATH.'site-internals/src/Admin/class-infrastructuresettings.php';
require ABSPATH.'site-internals/src/Admin/class-history.php';
use UIBMS\WPInternals\Admin\MonitoringPreferences as M;
use UIBMS\WPInternals\Admin\InfrastructureSettings as S;
use UIBMS\WPInternals\Admin\History as H;
use UIBMS\WPInternals\History\Contract as HistoryContract;
function screen($post=null){$_GET=array('wpi_settings_category'=>'display');$_SERVER['REQUEST_METHOD']=$post===null?'GET':'POST';$_POST=$post??array();$_REQUEST=$_POST;ob_start();try{S::render();return ob_get_contents();}finally{ob_end_clean();}}
function selected($selected,$current=true,$display=true){$out=(string)$selected===(string)$current?" selected='selected'":"";if($display) echo $out;return $out;}
function rendered_selection($html,$key,$value){
    return preg_match('/<select[^>]* name="wpi_'.preg_quote($key,'/').'"[^>]*>(.*?)<\/select>/s',$html,$matches)
        &&preg_match('/value="'.preg_quote($value,'/').'"\s+selected\s*>/',$matches[1])===1;
}
function history_screen(array $query=array()){
    $_GET=$query+array('wpi_area'=>'database');
    $_SERVER['REQUEST_METHOD']='GET';
    ob_start();
    try { H::render(); return ob_get_contents(); }
    finally { ob_end_clean(); }
}
$wpdb=new class {
    public $prefix='wp_';
    public $num_queries=0;
    public function suppress_errors($suppress){return false;}
};
$legacy=$stored;
$base=array('wpi_settings_action'=>'save','wpi_settings_category'=>'display','wpi_settings_nonce'=>'valid','wpi_duration_hours'=>'00','wpi_duration_minutes'=>'00','wpi_duration_seconds'=>'27','wpi_missing_open'=>'1');
$initial=screen();
foreach(M::DISPLAY_OPTIONS as $key=>$option){
    check(M::read()[$key]===$option['default']&&rendered_selection($initial,$key,$option['default']),'Legacy default and read-only markup: '.$key);
}
check($writes===0,'GET read-only');
check(rendered_selection(history_screen(),'range','7d'),'Saved-history screen preserves the seven-day default');
$history_ranges=M::DISPLAY_OPTIONS['history_range']['choices'];
check($history_ranges===array_keys(HistoryContract::RANGES)&&$history_ranges===array_keys(M::HISTORY_RANGE_LABELS),'History periods match the existing read contract and labels');
foreach($history_ranges as $range){
    $previous=M::read();
    check(rendered_selection(screen($base+array('wpi_history_range'=>$range)),'history_range',$range),'Save and render history preference');
    $previous['history_range']=$range;
    check(M::read()===$previous,'History preference preserves every other setting');
    $write_count=$writes;
    check(rendered_selection(screen(),'history_range',$range)&&rendered_selection(history_screen(),'range',$range),'Fresh settings and history GET read the saved preference');
    check(rendered_selection(history_screen(array('wpi_range'=>'24h')),'range','24h'),'Explicit history period overrides saved choice');
    check(rendered_selection(history_screen(array('wpi_range'=>array('30d'))),'range',$range),'Malformed history period falls back to saved choice');
    check($writes===$write_count&&$wpdb->num_queries===0,'Reads do not write preferences or initialize history');
}
$before=$stored;
$write_count=$writes;
foreach(array('1y','07d','7D',' 7d',array('7d')) as $bad){
    screen($base+array('wpi_history_range'=>$bad,'wpi_success_notice_seconds'=>'10'));
    check($stored===$before&&$writes===$write_count,'Invalid history choice rejects the whole save');
}
check(M::normalize(array('history_range'=>array('30d')))['history_range']==='7d','Malformed stored history period falls back to default');
screen($base);
check($stored===$before&&$writes===$write_count,'Older form preserves saved history period');
screen(array_replace($base,array('wpi_settings_nonce'=>'bad','wpi_history_range'=>'30d')));
check($stored===$before&&$writes===$write_count,'Invalid nonce prevents write');
$allowed=false;
screen($base+array('wpi_history_range'=>'30d'));
check($stored===$before&&$writes===$write_count,'Denied capability prevents write');
$allowed=true;
screen(array('wpi_settings_action'=>'restore','wpi_settings_nonce'=>'valid','wpi_settings_category'=>'display'));
check(M::read()===M::defaults()&&rendered_selection(history_screen(),'range','7d'),'Restore defaults restores seven-day history view');
echo "PASS: history period settings, readback, query overrides, legacy fallback, validation, authorization and restore.\n";
