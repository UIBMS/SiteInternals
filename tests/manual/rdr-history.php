<?php
/** Local read-only rendering fixture for the redesigned History and Site Information screens. */
use UIBMS\WPInternals\Admin\FindingsRedesignView;
use UIBMS\WPInternals\Admin\SiteInfoRedesignView;
use UIBMS\WPInternals\History\Contract;
define('ABSPATH', __DIR__.'/');
function __($s){return $s;}
function esc_html($s){return htmlspecialchars((string)$s);}
function esc_attr($s){return esc_html($s);}
function esc_html_e($s){echo esc_html($s);}
function esc_attr_e($s){echo esc_attr($s);}
function esc_url($s){return $s;}
function wp_date($format,$time){return gmdate('Y-m-d H:i:s',$time);}
function get_option($s){return '';}
function admin_url($s){return $s;}
function wp_unslash($s){return $s;}
function sanitize_text_field($s){return $s;}
function number_format_i18n($v,$d=0){return number_format($v,$d);}
function selected($x,$y){if($x===$y)echo ' selected';}
function verify_rdr($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
set_error_handler(static function($level,$message){throw new RuntimeException($message);});
$base=dirname(__DIR__,2).'/site-internals/src/Admin/';
foreach(['textcatalog','findingsredesignview','siteinforedesignview'] as $name) require_once $base.'class-'.$name.'.php';
$get=new ReflectionMethod(SiteInfoRedesignView::class,'find_fact');
$get->setAccessible(true);
$groups=[['sections'=>[['key'=>'wp-database','rows'=>[['Serverversion','11.4-MariaDB','server_version']]]]]];
verify_rdr('11.4-MariaDB'===$get->invoke(null,$groups,'wp-database','server_version'),'Localized database');
verify_rdr('—'===$get->invoke(null,[],'wp-database','server_version'),'Missing database');
$id='database.connection';
$points=[];
foreach([2,1] as $i){
    $row=['check_id'=>$id,'source'=>'wordpress_database','scope'=>'database','status'=>'information','code'=>'database_connection_observed','confidence'=>'high','measured_at'=>"2026-12-0$i 11:00:00",'evidence'=>json_encode(['round_trip_ms'=>$i,'successful'=>true])];
    $points[]=['sequence'=>(string)$i,'run'=>str_repeat((string)$i,64),'method'=>'database','sapi'=>'fpm-fcgi','lane'=>'manual_web','revision'=>Contract::REVISION,'complete'=>true,'finding'=>$row];
}
$v=['state'=>'ok','selection'=>'','uncaptured'=>false,'before'=>$points[1],'after'=>$points[0],'points'=>$points,'comparison'=>Contract::compare($points[1],$points[0])];
$render=new ReflectionMethod(FindingsRedesignView::class,'render_history_tab');
$render->setAccessible(true);
$view=static function($v)use($render,$id){
    ob_start();
    $render->invoke(null,['areas'=>['database'=>'Database'],'checks'=>['database'=>[$id=>'Connection']]],'database',$id,'manual_web','7d',$v);
    return ob_get_clean();
};
$_GET['wpi_metric']='round_trip_ms';
$html=$view($v);
foreach(['<polyline','+1.000 ms','Source and recorded evidence','name="wpi_metric"','name="wpi_before"'] as $text)verify_rdr(false!==strpos($html,$text),$text);
$_GET['wpi_metric']='invalid';
verify_rdr(false===strpos($view($v),'<polyline'),'Reject unsupported metrics');
$v['state']='restricted';$v['selection']='unavailable';$v['uncaptured']=true;$v['points']=[];
$html=$view($v);
foreach(['storage or evidence','lack comparison provenance','selected observations are unavailable'] as $text)verify_rdr(false!==strpos($html,$text),$text);
echo "RDR rendering fixture passed\n";
