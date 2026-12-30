<?php
// Focused local contract for personal display settings; no real WP/database/network.
define('ABSPATH', dirname(__DIR__).'/');
$wpdb=(object)array('prefix'=>'fixture_');
$allowed=true;$stored=array('live'=>false,'interval'=>27,'missing_open'=>true,'php'=>array('live'=>true,'interval'=>18));$writes=0;
function current_user_can($cap){return $GLOBALS['allowed'];}
function is_multisite(){return !empty($GLOBALS['multi']);}
function is_super_admin(){return false;}
function get_current_user_id(){return 42;}
function get_current_blog_id(){return 1;}
function get_option($key,$default=false){return $default;}
function selected($selected,$current=true,$display=true){$out=(string)$selected===(string)$current?" selected='selected'":"";if($display) echo $out;return $out;}
$wpdb=new class {public $prefix='wp_2_';public function get_blog_prefix(){return $this->prefix;}};
function get_user_meta($user,$key,$single){check($user===42&&$key==='wp_2_wpi_infrastructure_preferences'&&$single,'Current site only');return $GLOBALS['stored'];}
function get_user_option($key){check($key==='wpi_infrastructure_preferences','Existing option');return $GLOBALS['stored'];}
function update_user_option($user,$key,$record,$global){check($user===42&&$key==='wpi_infrastructure_preferences'&&$global===false,'Personal site-scoped write');$GLOBALS['stored']=$record;++$GLOBALS['writes'];return true;}
function wp_json_encode($v,$flags=0,$depth=512){return json_encode($v,$flags,$depth);}
function wp_unslash($s){return stripslashes($s);}
function sanitize_text_field($s){return trim(strip_tags($s));}
function esc_html($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function esc_attr($s){return esc_html($s);}
function esc_url($s){return esc_html($s);}
function __($s,$d){return $s;}
function esc_html__($s,$d){return esc_html($s);}
function esc_html_e($s,$d){echo esc_html($s);}
function esc_attr_e($s,$d){echo esc_attr($s);}
function number_format_i18n($n,$decimals=0){return number_format((float)$n,$decimals);}
function size_format($n,$decimals=0){return number_format((float)$n,$decimals).' B';}
function admin_url($s){return 'https://example.invalid/wp-admin/'.$s;}
function wp_create_nonce($action){return 'nonce-'.$action;}
function wp_nonce_field(...$args){}
function check_admin_referer($action,$key){check($action==='wpi_infrastructure_settings'&&$key==='wpi_settings_nonce','Scoped verification');return $_POST[$key]==='valid';}
function wp_die(...$args){throw new RuntimeException('Request denied');}
function disabled($v){if($v)echo 'disabled';}
function check($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
require ABSPATH.'site-internals/src/Admin/class-moduleaccess.php';
require ABSPATH.'site-internals/src/Admin/class-textcatalog.php';
require ABSPATH.'site-internals/src/Admin/class-infrastructuresettings.php';
require ABSPATH.'site-internals/src/Admin/class-plugininspectionview.php';
require ABSPATH.'site-internals/src/Admin/class-pluginmanagement.php';
require ABSPATH.'site-internals/src/Admin/class-infrastructure.php';
require ABSPATH.'site-internals/src/Admin/class-phptaskmanager.php';
require ABSPATH.'site-internals/src/Admin/class-databasetaskmanager.php';
use UIBMS\WPInternals\Admin\MonitoringPreferences as M;
use UIBMS\WPInternals\Admin\InfrastructureSettings as S;
use UIBMS\WPInternals\Admin\PluginInspectionView as V;
use UIBMS\WPInternals\Admin\PluginManagement as G;
use UIBMS\WPInternals\Admin\Infrastructure as I;
use UIBMS\WPInternals\Admin\PhpTaskManager as T;
use UIBMS\WPInternals\Admin\DatabaseTaskManager as D;
use UIBMS\WPInternals\Support\InspectionPagination as P;
function screen($post=null){$_GET=array('wpi_settings_category'=>'display');$_SERVER['REQUEST_METHOD']=$post===null?'GET':'POST';$_POST=$post??array();$_REQUEST=$_POST;ob_start();try{S::render();return ob_get_contents();}finally{ob_end_clean();}}
function rendered_selection($html,$key,$value){
    return preg_match('/<select[^>]* name="wpi_'.preg_quote($key,'/').'"[^>]*>(.*?)<\/select>/s',$html,$matches)
        &&preg_match('/value="'.preg_quote((string)$value,'/').'"\s+selected\s*>/', $matches[1])===1;
}
$legacy=$stored;
$base=array('wpi_settings_action'=>'save','wpi_settings_category'=>'display','wpi_settings_nonce'=>'valid','wpi_duration_hours'=>'00','wpi_duration_minutes'=>'00','wpi_duration_seconds'=>'27','wpi_missing_open'=>'1');
$initial=screen();
foreach(M::DISPLAY_OPTIONS as $key=>$option){
    check(M::read()[$key]===$option['default']&&rendered_selection($initial,$key,$option['default']),'Legacy default and read-only markup: '.$key);
}
check($writes===0,'GET read-only');
foreach(P::SIZES as $size){
    $html=screen($base+array('wpi_inspector_page_size'=>(string)$size));
    check(M::read()['inspector_page_size']===$size&&rendered_selection($html,'inspector_page_size',$size),'Save and render');
    check(M::infrastructure(M::read())===array('live'=>false,'interval'=>27,'missing_open'=>true)&&M::read()['php']===$legacy['php'],'Preserve monitoring and PHP');
    ob_start();V::render('demo','demo/demo.php','1.0',false,static function(){},M::read()['inspector_page_size']);$view=ob_get_clean();
    check(preg_match('/value="'.$size.'"\s+selected\s*>'.$size.'<\/option>/', $view)===1,'Inspector initial selection');
}
foreach(array('success_notice_seconds','plugin_inventory_page_size','infrastructure_trend_samples','php_report_window','database_chart_samples') as $key){
    foreach(M::DISPLAY_OPTIONS[$key]['choices'] as $value){
        $other=M::read();
        $html=screen($base+array('wpi_'.$key=>(string)$value));
        $other[$key]=$value;
        check(M::read()===$other&&rendered_selection($html,$key,$value),'Save preserves other preferences: '.$key);
        check(rendered_selection(screen(),$key,$value),'Fresh GET reads saved choice: '.$key);
    }
}
foreach(M::DISPLAY_OPTIONS['infrastructure_trend_samples']['choices'] as $value){
    screen($base+array('wpi_infrastructure_trend_samples'=>(string)$value));
    ob_start();I::workspace(array(),'history',true,M::read());$html=ob_get_clean();
    check(strpos($html,'data-trend-samples="'.$value.'"')!==false&&strpos($html,'Up to '.$value.' samples')!==false&&strpos($html,'>'.$value.' browser-page samples<')!==false,'Infrastructure runtime value');
}
foreach(M::DISPLAY_OPTIONS['php_report_window']['choices'] as $value){
    screen($base+array('wpi_php_report_window'=>(string)$value));
    ob_start();T::render(true,static function(){},M::read()['php_report_window']);$html=ob_get_clean();
    check(preg_match('/<option value="'.$value.'"\s+selected\s*>/', $html)===1,'PHP runtime value');
}
foreach(M::DISPLAY_OPTIONS['database_chart_samples']['choices'] as $value){
    screen($base+array('wpi_database_chart_samples'=>(string)$value));
    ob_start();D::render();$html=ob_get_clean();
    check(strpos($html,'data-chart-samples="'.$value.'"')!==false,'Database runtime value');
}
$plugins=array();
for($i=0;$i<113;++$i)$plugins['fixture-'.$i.'/main.php']=array('Name'=>'Fixture '.$i);
$window=new ReflectionMethod(G::class,'page_window');$window->setAccessible(true);
foreach(M::DISPLAY_OPTIONS['plugin_inventory_page_size']['choices'] as $size){
    $html=screen($base+array('wpi_plugin_inventory_page_size'=>(string)$size));
    $size=M::read()['plugin_inventory_page_size'];
    $first=$window->invoke(null,$plugins,$size,1);
    $last=$window->invoke(null,$plugins,$size,999999);
    $pages=(int)ceil(count($plugins)/$size);
    check($first['page']===1&&$first['pages']===$pages&&$first['plugins']===array_slice($plugins,0,$size,true),'First page');
    check($last['page']===$pages&&$last['plugins']===array_slice($plugins,($pages-1)*$size,$size,true),'Last page clamped');
    $file='fixture-72/main.php';
    $feedback=$window->invoke(null,$plugins,$size,1,hash('sha256',$file));
    check($feedback['page']===intdiv(72,$size)+1&&isset($feedback['plugins'][$file]),'Feedback remains visible');
    check($window->invoke(null,$plugins,$size,1,hash('sha256','missing'))===$first,'Missing target retains requested page');
    check($window->invoke(null,array(),$size,500)===array('page'=>1,'pages'=>1,'plugins'=>array()),'Empty inventory');
}
$before=$stored;$n=$writes;
foreach(M::DISPLAY_OPTIONS as $key=>$option){
    foreach(array('0','100','050','20.0','-1','1e1',array('20')) as $bad){
        screen($base+array('wpi_'.$key=>$bad));
        check($writes===$n&&$stored===$before,'Invalid input rejected: '.$key);
    }
    check(M::normalize(array($key=>array('invalid')))[$key]===$option['default'],'Malformed stored value normalized');
}
screen($base+array('wpi_success_notice_seconds'=>'10','wpi_plugin_inventory_page_size'=>'100'));
check($stored===$before&&$writes===$n,'Malformed field rejects entire save');
screen($base);check($stored===$before,'Old form preserves new preference');
screen(array_replace($base,array('wpi_settings_nonce'=>'bad','wpi_inspector_page_size'=>'5','wpi_success_notice_seconds'=>'10','wpi_plugin_inventory_page_size'=>'5')));check($stored===$before,'Invalid nonce rejected');
$allowed=false;screen($base+array('wpi_inspector_page_size'=>'5','wpi_success_notice_seconds'=>'10','wpi_plugin_inventory_page_size'=>'5'));check($stored===$before,'Denied capability');$allowed=true;
screen(array('wpi_settings_action'=>'restore','wpi_settings_nonce'=>'valid','wpi_settings_category'=>'display'));check(M::read()===M::defaults(),'Restore defaults');
check(M::normalize(array('inspector_page_size'=>'50'))['inspector_page_size']===5,'Malformed stored value normalized');
$multi=true;
$stored=$legacy;
$personal=array('wpi_settings_action'=>'save','wpi_settings_nonce'=>'valid','wpi_settings_category'=>'display','wpi_plugin_inventory_page_size'=>'10');
screen($personal+array('wpi_duration_seconds'=>'55','wpi_php_default_live'=>'0'));
check(M::read()['plugin_inventory_page_size']===10,'Multisite personal display');
check(M::infrastructure(M::read())===M::infrastructure(M::defaults())&&M::read()['php']===M::defaults()['php'],'Restricted monitoring stays masked');
check(array_intersect_key($stored,$legacy)===$legacy,'Stored monitoring profiles preserved');
screen(array_replace($personal,array('wpi_settings_action'=>'restore')));
check(M::read()===M::defaults()&&array_intersect_key($stored,$legacy)===$legacy,'Personal restore preserves monitoring');
echo "PASS: all personal display choices, legacy defaults, fresh GET/readback, monitoring runtime windows, inventory feedback, preserved profiles, atomic validation, nonce, capability and restore.\n";
