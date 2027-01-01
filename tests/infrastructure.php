<?php
require_once __DIR__ . '/plugin-version-fixture.php';
// Isolated contracts: no external network, provider credentials or real WordPress changes.
define('ABSPATH', dirname(__DIR__).'/');
$allowed=true;$multi=false;$super=false;$calls=0;$actions=array();$scripts=array();$styles=array();$prefs=array();$writes=0;$nonceValid=false;
function current_user_can($cap){return $GLOBALS['allowed']&&in_array($cap,array('manage_options','view_site_health_checks'),true);}
function is_multisite(){return $GLOBALS['multi'];}
function is_super_admin(){return $GLOBALS['super'];}
function wp_using_ext_object_cache(){++$GLOBALS['calls'];return true;}
function is_plugin_active($file){return $file==='redis-cache/redis-cache.php';}
function __($s,$domain){return $s;}
function esc_html($s){return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function number_format_i18n($v,$n=0){return number_format($v,$n);}
function admin_url($p){return 'https://example.invalid/wp-admin/'.$p;}
function esc_url($s){return esc_html($s);}
function wp_create_nonce($action){return 'fixture-nonce';}
function wp_nonce_field($action,$name,$referer){expect((($action==='wpi_infra_snapshot'&&$name==='wpi_infra_nonce')||($action==='wpi_infrastructure_settings'&&$name==='wpi_settings_nonce'))&&!$referer,'Scoped nonce field');echo '<input name="'.esc_html($name).'" value="fixture" type="hidden">';}
function check_admin_referer($action,$name){if(!$GLOBALS['nonceValid'])throw new RuntimeException('Invalid fixture nonce');}
function get_current_user_id(){return 42;}
$wpdb=new class {public $prefix='wp_2_';public function get_blog_prefix(){return $this->prefix;}};
function get_user_meta($user,$key,$single){expect($user===42&&$key==='wp_2_wpi_infrastructure_preferences'&&$single,'Current site only');return $GLOBALS['prefs'];}
function get_user_option($key){expect($key==='wpi_infrastructure_preferences','Only dedicated user option');return $GLOBALS['prefs'];}
function update_user_option($user,$key,$value,$global){expect($user===42&&$key==='wpi_infrastructure_preferences'&&$global===false,'Only current site-specific user option');$GLOBALS['prefs']=$value;++$GLOBALS['writes'];return true;}
class JsonResponse extends RuntimeException { public $data;public $success;public function __construct($success,$data,$code){parent::__construct('JSON',$code);$this->success=$success;$this->data=$data;} }
function wp_send_json_error($data,$code=200){throw new JsonResponse(false,$data,$code);}
function wp_send_json_success($data,$code=200){throw new JsonResponse(true,$data,$code);}
function add_menu_page(...$args){return 'toplevel_page_wp-internals';}
function add_action($name,$callback){$GLOBALS['actions'][$name][]=$callback;}
function plugins_url($path,$file){return 'https://example.invalid/wp-content/plugins/site-internals/'.$path;}
function wp_localize_script(...$args){}
function get_option($key,$default=false){if('uibms_infra_capabilities'===$key)return $GLOBALS['har_option']??$default;return array('date_format'=>'Y-m-d','time_format'=>'H:i:s')[$key]??$default;}
function wp_enqueue_style($id,...$args){$GLOBALS['styles'][]=$id;}
function wp_enqueue_script($id,$path,$deps,$version,$footer){$GLOBALS['scripts'][]=array($id,$path,$deps,$version,$footer);}
function expect($ok,$msg){if(!$ok){fwrite(STDERR,"FAIL: ".$msg."\n");exit(1);}}
function wp_unslash($s){return stripslashes($s);}
function sanitize_text_field($s){return trim(strip_tags($s));}
function esc_attr($s){return esc_html($s);}
function wp_date($format,$timestamp=null,$timezone=null){return gmdate($format,$timestamp??time());}
function esc_html__($s,$d){return esc_html($s);}
function esc_html_e($s,$d){echo esc_html($s);}
function selected($selected,$current=true,$display=true){$out=(string)$selected===(string)$current?" selected='selected'":'';if($display) echo $out;return $out;}
function esc_attr__($s,$d){return esc_attr($s);}
function _n($one,$many,$n,$d){return $n===1?$one:$many;}
function wp_die($message,...$args){throw new RuntimeException($message);}
require_once ABSPATH.'site-internals/src/Admin/class-textcatalog.php';
require_once ABSPATH.'site-internals/src/Diagnostics/class-infrastructure.php';
require_once ABSPATH.'site-internals/src/Admin/class-infrastructure.php';
require_once ABSPATH.'site-internals/src/Admin/class-menu.php';
use UIBMS\WPInternals\Diagnostics\Infrastructure as C;
use UIBMS\WPInternals\Admin\Infrastructure as UI;
use UIBMS\WPInternals\Admin\Menu;
use UIBMS\WPInternals\Admin\InfrastructureSettings as S;
function sample_request(){
    if($GLOBALS['nonceValid']&&($_SERVER['REQUEST_METHOD']??'')==='POST'){
        $_POST['wpi_infra_nonce']='fixture-nonce';$_REQUEST=$_POST;
    }
    UI::handle_sample();
}
function render_settings(){
    if($GLOBALS['nonceValid']&&($_SERVER['REQUEST_METHOD']??'')==='POST'){
        $_POST['wpi_settings_nonce']='fixture-nonce';$_REQUEST=$_POST;
    }
    S::render();
}
expect(C::number('0')===0.0&&C::number("32\n")===32.0&&C::number('max')===null&&C::number('-1')===null&&C::number('1e10')===null,'Strict numeric values and unlimited sentinel');
expect(C::percent(0,100)===0.0&&C::percent(1,0)===null&&C::percent(12,10)===120.0,'Zero, unavailable denominator and over-limit values');
expect(C::pairs("MemTotal: 1024 kB\nMemAvailable: 512 kB\nSwapTotal: 0 kB\nusage_usec 125\n")===array('MemTotal'=>1048576.0,'MemAvailable'=>524288.0,'SwapTotal'=>0.0,'usage_usec'=>125.0),'OS and cgroup counters; correct binary units');
$a=C::cpu_counters("cpu  100 0 30 500 20 2 3 1 10 0\ncpu0 50 0 15 250 10 1 1 0\n");
$b=C::cpu_counters("cpu  110 0 35 525 25 2 3 1 11 0\n");
expect(abs(C::cpu_percent($a,$b)-100*15/45)<0.001,'Two-sample CPU calculation; guest time not counted twice');
expect(C::cpu_counters("cpu garbage\n")===null&&C::cpu_percent($a,$a)===null&&C::cpu_percent($b,$a)===null,'Malformed and reset CPU counters are unavailable');
expect(C::quota("200000 100000\n")===2.0&&C::quota("50000 100000\n")===0.5&&C::quota("max 100000\n")===null,'Local cgroup CPU quota');
$net=C::network_counters("Inter-| Receive | Transmit\n eth0: 100 1 0 0 0 0 0 0 200 1 0 0 0 0 0 0\n lo: 999 1 0 0 0 0 0 0 999 1 0 0 0 0 0 0\n");
expect($net===array(100.0,200.0,1),'Aggregate network counts; loopback excluded');
$io=C::io_counters("8:0 rbytes=1024 wbytes=512 rios=2 wios=3 dbytes=0 dios=0\n");
expect($io===array(1536.0,5.0,1),'Cgroup I/O bytes and operations');
expect(C::rates(array(100,200,1),array(150,300,1),0.5)===array(100.0,200.0)&&C::rates(array(100,200,1),array(99,300,1),0.5)===null&&C::rates(array(100,200,1),array(150,300,2),0.5)===null,'Bounded interval rates; reset or changed device count unavailable');
$allowed=false;expect(C::collect()===array()&&$calls===0,'Capability checked before collection');
$allowed=true;$multi=true;expect(C::collect()===array()&&$calls===0,'Multisite ordinary site administrator cannot observe shared host resources');$multi=false;
$_SERVER['REQUEST_METHOD']='GET';ob_start();UI::render();$html=ob_get_clean();expect($calls===0&&strpos($html,'No snapshot loaded')!==false,'No implicit collection on GET');
expect(substr_count($html,'class="wpi-infra-choice"')===7,'Seven category routes');
$_SERVER['REQUEST_METHOD']='POST';$_POST=array('wpi_infra_action'=>'refresh');
try{UI::render();expect(false,'Invalid nonce must fail');}catch(RuntimeException $e){expect($calls===0,'Nonce checked before collector');}
$_POST=array();$_SERVER['REQUEST_METHOD']='GET';
$data=C::collect();expect($calls===1&&isset($data['time'])&&$data['cache']['external']===true&&in_array('Redis Object Cache',$data['cache']['integration'],true),'Real runtime collection and integration clue');
expect(!isset($data['survey'])&&strpos(json_encode($data),'redis-cache/redis-cache.php')===false,'No default file survey or raw plugin path retained');
foreach(array('cpu','memory','swap','disk','cg_cpu','cg_memory','cg_processes') as $key){if(isset($data[$key])){expect(isset($data[$key]['scope'],$data[$key]['source'],$data[$key]['state']),'Source and scope retained');expect($data[$key]['percent']===null||(is_finite($data[$key]['percent'])&&$data[$key]['percent']>=0),'No invalid percentage');}}
// Use only the private collector seam: no HTTP-controlled root or membership.
if(PHP_OS_FAMILY==='Linux'){
    $fixture=sys_get_temp_dir().'/wpi-cgroup-'.bin2hex(random_bytes(6));
    $root=$fixture.'/root';$parent=$root.'/parent';$leaf=$parent.'/child';$outside=$fixture.'/outside';
    mkdir($fixture);mkdir($root);mkdir($parent);mkdir($leaf);mkdir($outside);
    $snapshot=new ReflectionMethod(C::class,'collect_snapshot');$snapshot->setAccessible(true);
    $write=function($dir,$memory,$memoryLimit,$pids,$pidsLimit,$cpu,$usage,$throttles){
        foreach(array('memory.current'=>$memory,'memory.max'=>$memoryLimit,'pids.current'=>$pids,'pids.max'=>$pidsLimit,
            'cpu.max'=>$cpu,'cpu.stat'=>"usage_usec $usage\nnr_throttled $throttles\n",'cgroup.controllers'=>'cpu memory pids') as $name=>$value){
            file_put_contents($dir.'/'.$name,(string)$value);
        }
    };
    $sample=function($fast,$membership="0::/parent/child\n")use($snapshot,$root){
        return $snapshot->invoke(null,false,$fast,$root,$membership);
    };
    $check=function($result,$fast,$mem,$memLimit,$memDepth,$pids,$pidsLimit,$pidsDepth,$cpu,$cpuDepth,$throttles){
        $meters=array('cg_memory'=>array($mem,$memLimit,$memDepth),'cg_cpu'=>array(0.0,$cpu,$cpuDepth));
        if(!$fast)$meters['cg_processes']=array($pids,$pidsLimit,$pidsDepth);
        else expect($result['cg_processes']===null,'Fast sample still excludes detailed tasks');
        foreach($meters as $key=>$wanted){
            $metric=$result[$key];
            expect($metric['used']===$wanted[0]&&$metric['limit']===$wanted[1]&&$metric['scope']==='Current cgroup','Same-level usage and limit: '.$key);
            expect($wanted[2]===0?strpos($metric['source'],'ancestor level')===false:strpos($metric['source'],'ancestor level '.$wanted[2])!==false,'Relative evidence level: '.$key);
        }
        expect($result['throttles']===$throttles,'Throttling selected from the CPU quota level');
    };
    try{
        $write($root,100,10000,100,1000,'max 100000',900,99);
        $write($parent,950,1000,95,100,'100000 200000',500,23);
        $write($leaf,20,100,2,20,'100000 100000',100,3);
        foreach(array(false,true) as $fast){
            $r=$sample($fast);$check($r,$fast,950.0,1000.0,1,95.0,100.0,1,0.5,1,23.0);
            if(!$fast){
                $markup=UI::payload($r,'full',S::defaults())['markup'];
                expect(strpos($markup,'ancestor level 1')!==false&&strpos($markup,'Limits outside the visible namespace are not known.')!==false,'Technical evidence names source without claiming invisible limits');
            }
            expect($r['cg_visible']&&strpos(json_encode($r),$fixture)===false&&strpos(json_encode($r),'/parent/child')===false,'Visible and no private paths');
        }
        // Child has less absolute headroom even though its parent has a higher utilization percentage.
        $write($parent,900,1000,90,100,'200000 100000',500,23);
        $write($leaf,30,40,1,4,'50000 100000',100,3);
        foreach(array(false,true) as $fast)$check($sample($fast),$fast,30.0,40.0,0,1.0,4.0,0,0.5,0,3.0);
        // The root itself may supply the most restrictive visible limit.
        $write($root,999,1000,99,100,'25000 100000',900,99);
        foreach(array(false,true) as $fast)$check($sample($fast),$fast,999.0,1000.0,2,99.0,100.0,2,0.25,2,99.0);
        $write($root,100,'max',100,'max','max 100000',900,99);
        $write($parent,900,'max',90,'max','max 100000',500,23);
        $write($leaf,30,'max',1,'max','max 100000',100,3);
        foreach(array(false,true) as $fast)$check($sample($fast),$fast,30.0,null,0,1.0,null,0,null,0,3.0);
        // A denied parent controller is unknown, not zero or a mixed-level reading.
        $write($parent,999,1000,99,100,'1000 100000',500,23);
        chmod($parent.'/memory.max',0000);
        clearstatcache();
        if(is_readable($parent.'/memory.max')){
            // Elevated fixture runners can read chmod(0000); still test an unusable file.
            unlink($parent.'/memory.max');mkdir($parent.'/memory.max');
        }
        unlink($parent.'/pids.max'); // Missing controller.
        unlink($parent.'/cpu.max');mkdir($parent.'/cpu.max'); // Not a regular controller.
        clearstatcache();
        $write($leaf,30,40,1,4,'50000 100000',100,3);
        foreach(array(false,true) as $fast)$check($sample($fast),$fast,30.0,40.0,0,1.0,4.0,0,0.5,0,3.0);
        // A known tight CPU quota with unreadable counters cannot use the leaf's counters.
        rmdir($parent.'/cpu.max');file_put_contents($parent.'/cpu.max','1000 100000');
        unlink($parent.'/cpu.stat');clearstatcache();
        foreach(array(false,true) as $fast){
            $r=$sample($fast);
            expect($r['cg_cpu']['limit']===0.01&&$r['cg_cpu']['used']===null&&$r['cg_cpu']['percent']===null&&$r['throttles']===null,'Known parent quota without mixed-level CPU usage');
        }
        // An escaping symlink and explicit traversal must both fail closed.
        $write($outside,1,2,1,2,'1000 100000',1,1);
        expect(symlink($outside,$root.'/escape'),'Escape fixture link created');
        foreach(array("0::/escape\n","0::/../outside\n") as $membership){
            foreach(array(false,true) as $fast){
                $r=$sample($fast,$membership);
                expect(!$r['cg_visible']&&$r['cg_cpu']===null&&$r['cg_memory']===null&&$r['cg_processes']===null,'Escape rejected before reading counters');
            }
        }
        // Fixed controller filenames may not follow symlinks either.
        unlink($leaf.'/memory.max');symlink($outside.'/memory.max',$leaf.'/memory.max');
        expect($sample(true)['cg_memory']['limit']===null,'Controller symlink rejected');
    }finally{
        foreach(array($leaf,$parent,$root,$outside) as $dir){
            foreach(scandir($dir) as $file){
                if($file==='.'||$file==='..'||$dir===$parent&&$file==='child'||$dir===$root&&$file==='parent')continue;
                $path=$dir.'/'.$file;
                if(is_link($path)||is_file($path))unlink($path);else rmdir($path);
            }
            rmdir($dir);
        }
        rmdir($fixture);
    }
}
$base=sys_get_temp_dir().'/wpi-infra-'.bin2hex(random_bytes(6));mkdir($base);mkdir($base.'/uploads');mkdir($base.'/plugins');mkdir($base.'/plugins/sub');
file_put_contents($base.'/uploads/a.txt','12345');file_put_contents($base.'/plugins/sub/b.txt','1234567');
$link=@symlink($base.'/plugins',$base.'/uploads/symlink');
try{
    $survey=C::survey_roots(array('uploads'=>$base.'/uploads','plugins'=>$base.'/plugins','nested'=>$base.'/plugins/sub','outside'=>dirname($base)),$base,100,1.0);
    expect($survey['files']===2&&$survey['categories']['uploads']['bytes']===5&&$survey['categories']['plugins']['bytes']===7,'No duplicate counting or symlink traversal');
    expect($survey['categories']['nested']['state']==='not_measured'&&$survey['categories']['outside']['state']==='not_measured','Overlapping and external roots excluded');
    $limited=C::survey_roots(array('uploads'=>$base.'/uploads'),$base,1,1.0);
    expect($limited['entries']<=1&&$limited['partial'],'Entry budget and partial state');
    expect(strpos(json_encode($survey),$base)===false,'No paths in survey results');
} finally {if($link)unlink($base.'/uploads/symlink');unlink($base.'/uploads/a.txt');unlink($base.'/plugins/sub/b.txt');rmdir($base.'/uploads');rmdir($base.'/plugins/sub');rmdir($base.'/plugins');rmdir($base);}
Menu::register(ABSPATH.'site-internals/site-internals.php');
$enqueue=$actions['admin_enqueue_scripts'][0];
$dashboard_scripts=array('site-internals-about','wp-internals-navigation','wp-internals-database-page','wp-internals-plugins-page','wp-internals-security-page','wp-internals-optimization-page','wp-internals-core-page');
$_GET['wpi_view']='overview';$scripts=array();$enqueue('toplevel_page_wp-internals');expect(array_column($scripts,0)===$dashboard_scripts,'Only global navigation and page lifecycle assets on Overview');
$_GET['wpi_view']='infrastructure';$scripts=array();$enqueue('index.php');expect(!$scripts,'No WP Internals assets on unrelated admin screens');
$allowed=false;$enqueue('toplevel_page_wp-internals');expect(!$scripts,'No script without capability');
$allowed=true;$enqueue('toplevel_page_wp-internals');expect(array_column($scripts,0)===array_merge($dashboard_scripts,array('wp-internals-infrastructure'))&&$scripts[count($dashboard_scripts)][2]===array('wp-internals-navigation')&&$scripts[count($dashboard_scripts)][3]===Menu::VERSION&&$scripts[count($dashboard_scripts)][4]===true,'Navigation plus scoped infrastructure footer script');
expect(S::defaults()===array('live'=>true,'interval'=>30,'missing_open'=>false),'Approved defaults');
expect(S::valid_interval(1)&&S::valid_interval(359999)&&!S::valid_interval(0)&&!S::valid_interval(360000)&&!S::valid_interval('1'),'Strict duration bound');
$p=array('wpi_duration_hours'=>'00','wpi_duration_minutes'=>'00','wpi_duration_seconds'=>'01','wpi_default_live'=>'1','wpi_missing_open'=>'1');
expect(S::parse($p)===array('live'=>true,'interval'=>1,'missing_open'=>true),'One-second user preference');
foreach(array('0','-1','1e1','60','1.5',array('1')) as $bad){$x=$p;$x['wpi_duration_seconds']=$bad;expect(S::parse($x)===null,'Reject invalid seconds');}
$x=$p;$x['wpi_duration_hours']='99';$x['wpi_duration_minutes']='59';$x['wpi_duration_seconds']='59';expect(S::parse($x)['interval']===359999,'Maximum valid duration');
$x=$p;$x['wpi_default_live']=array('1');expect(S::parse($x)===null,'Reject forged preference');
expect(S::normalize(array('live'=>'false','interval'=>0,'missing_open'=>3))===S::defaults(),'Invalid stored preferences fall back');
$mp='UIBMS\\WPInternals\\Admin\\MonitoringPreferences';
expect($mp::defaults()['php']===array('live'=>false,'interval'=>30),'PHP opt-in defaults');
expect($mp::normalize(array('live'=>false,'interval'=>27,'missing_open'=>true))===array('live'=>false,'interval'=>27,'missing_open'=>true,'inspector_page_size'=>5,'success_notice_seconds'=>5,'plugin_inventory_page_size'=>50,'infrastructure_trend_samples'=>12,'php_report_window'=>12,'database_chart_samples'=>60,'history_range'=>'7d','report_format'=>'pdf','report_detail'=>'standard','php'=>array('live'=>false,'interval'=>30)),'Legacy settings preserved without migration');
expect($mp::normalize(array('php'=>array('live'=>'1','interval'=>0)))===$mp::defaults(),'Invalid PHP persisted profile fails closed');
$_SERVER['REQUEST_METHOD']='GET';$_POST=array();ob_start();render_settings();$settings=ob_get_clean();expect($writes===0&&strpos($settings,'wpi-settings-heading')!==false,'Settings GET no write');
$_SERVER['REQUEST_METHOD']='POST';$_POST=$p+array('wpi_settings_action'=>'save');
try{render_settings();expect(false,'Settings nonce required');}catch(RuntimeException $e){expect($writes===0,'No settings mutation before nonce');}
$nonceValid=true;ob_start();render_settings();$settings=ob_get_clean();expect($writes===1&&S::read()['interval']===1&&strpos($settings,'Preferences saved.')!==false,'Authorized per-admin save');
$allowed=false;ob_start();render_settings();ob_end_clean();expect($writes===1,'Unauthorized settings save blocked');$allowed=true;
$_POST=array('wpi_settings_action'=>'restore');ob_start();render_settings();ob_end_clean();expect($writes===2&&S::read()===S::defaults(),'Explicit restore defaults');
// Combined save is atomic, remains personal, and preserves legacy values.
$_POST=$p+array('wpi_settings_action'=>'save','wpi_php_duration_hours'=>'00','wpi_php_duration_minutes'=>'02','wpi_php_duration_seconds'=>'17','wpi_php_default_live'=>'1');
ob_start();render_settings();$settings=ob_get_clean();
expect($writes===3&&$mp::read()['php']===array('live'=>true,'interval'=>137)&&S::read()['interval']===1,'Independent monitoring profiles saved');
expect(strpos($settings,'name="wpi_php_default_live" value="1"')!==false,'Legacy personal preference retained for rollback');
$good=$_POST;$beforePrefs=$prefs;
foreach(array('60','0.5',array('17')) as $bad){$_POST=$good;$_POST['wpi_php_duration_seconds']=$bad;ob_start();render_settings();ob_end_clean();expect($writes===3&&$prefs===$beforePrefs,'Invalid PHP duration rejects complete save');}
$_POST=$good;unset($_POST['wpi_php_duration_minutes']);ob_start();render_settings();ob_end_clean();expect($writes===3&&$prefs===$beforePrefs,'Partial PHP profile rejected');
$_POST=$good;$_POST['wpi_php_default_live']=array('1');ob_start();render_settings();ob_end_clean();expect($writes===3&&$prefs===$beforePrefs,'Forged PHP boolean rejected');
$_POST=$good;$multi=true;$super=false;ob_start();render_settings();ob_end_clean();expect($writes===3&&$mp::read()===$mp::defaults(),'Multisite ordinary admin cannot read or save host monitoring preferences');$multi=false;
$_POST=$p+array('wpi_settings_action'=>'save');$_POST['wpi_duration_seconds']='07';ob_start();render_settings();ob_end_clean();expect($writes===4&&S::read()['interval']===7&&$mp::read()['php']['interval']===137,'Legacy open form preserves PHP profile');
$_POST=$good;unset($_POST['wpi_php_default_live']);$_POST['wpi_php_duration_hours']='99';$_POST['wpi_php_duration_minutes']='59';$_POST['wpi_php_duration_seconds']='59';
ob_start();render_settings();ob_end_clean();expect($writes===5&&$mp::read()['php']===array('live'=>false,'interval'=>359999),'Maximum PHP duration and explicit opt-out');
$_POST=$good;$_POST['wpi_php_duration_minutes']='00';$_POST['wpi_php_duration_seconds']='01';ob_start();render_settings();ob_end_clean();expect($writes===6&&$mp::read()['php']['interval']===1,'One-second PHP duration');
$_POST=array('wpi_settings_action'=>'restore');ob_start();render_settings();ob_end_clean();expect($writes===7&&$mp::read()===$mp::defaults(),'Restore resets both profiles safely');
$_SERVER['REQUEST_METHOD']='GET';$_POST=array();
$before=$calls;$fast=C::collect(true,true);expect($calls===$before&&isset($fast['time'])&&$fast['cache']===array()&&$fast['survey']===null&&$fast['disk']===null&&$fast['network']===null&&$fast['io']===null,'Fast compute collection skips cache, disk, network and survey');
$payload=UI::payload($fast,'fast',S::defaults());expect(isset($payload['gauges']['cpu'],$payload['gauges']['memory'],$payload['gauges']['swap'])&&!isset($payload['markup']),'Fast fragment excludes full dashboard');
$payload=UI::payload($data,'full',S::defaults());expect(preg_match('/class="[^"]*\bwpi-infra-tech-table\b[^"]*"/',$payload['markup'])===1&&strpos($payload['markup'],'Unavailable readings (')!==false,'Available-first technical table and disclosure');
// Deterministic scope contract: a nearly full shared filesystem is not an account quota.
$scoped=array('time'=>'2026-12-03 12:00:00 UTC','cores'=>32,
    'cpu'=>C::metric('Visible OS','fixture',null,null,88.0),
    'memory'=>C::metric('Visible OS','fixture',90,100,90.0),
    'disk'=>C::metric('WordPress filesystem','fixture',90,100,90.0),
    'survey'=>array('files'=>142,'entries'=>200,'partial'=>true,'categories'=>array()));
$html=UI::payload($scoped,'full',S::defaults())['markup'];
expect(strpos($html,'Hosting account quotas: Not collected')!==false,'No inferred provider account allowance');
expect(strpos($html,'Filesystem capacity unavailable (WordPress filesystem)')!==false&&strpos($html,'not verified hosting-account quotas')!==false,'Filesystem warning carries explicit scope');
expect(strpos($html,'Memory (Visible OS)')!==false&&strpos($html,'CPU sample (Visible OS)')!==false,'OS warning scope preserved');
expect(strpos($html,'Account inode utilization')!==false&&strpos($html,'Filesystem inode utilization')!==false&&strpos($html,'142 files observed')!==false,'Inode scopes distinct from manual file inventory');
expect(strpos($html,'Used &amp; reserved / total bytes')!==false&&strpos($html,'Not collected')!==false,'Filesystem ratio semantics and missing account data explained');
$scoped['cg_cpu']=C::metric('Current cgroup','fixture',1.7,2,85.0);
$scoped['cg_memory']=C::metric('Current cgroup','fixture',90,100,90.0);
$html=UI::payload($scoped,'full',S::defaults())['markup'];
expect(strpos($html,'CPU sample (Current cgroup)')!==false&&strpos($html,'Memory (Current cgroup)')!==false,'Local cgroup warning scope preserved');
expect(strpos($html,'Account resource limits: Not collected')!==false,'Cgroup local limits not relabelled as account quotas');
$fastScoped=UI::payload($scoped,'fast',S::defaults());
expect($fastScoped['sample']['cpuScope']==='Current cgroup'&&$fastScoped['sample']['memoryScope']==='Current cgroup'&&count($fastScoped['gauges'])===3&&!isset($fastScoped['markup']),'Fast samples preserve exact scope and fragment shape');
$allowed=false;try{sample_request();expect(false,'Unauthorized endpoint');}catch(JsonResponse $e){expect(!$e->success&&$e->getCode()===403,'Denied sample endpoint');}$allowed=true;
try{sample_request();expect(false,'GET endpoint denied');}catch(JsonResponse $e){expect($e->getCode()===405,'Sample POST only');}
$_SERVER['REQUEST_METHOD']='POST';$_POST=array('wpi_infra_sample'=>'fast');$nonceValid=false;
try{sample_request();expect(false,'Invalid sample nonce');}catch(RuntimeException $e){expect(!($e instanceof JsonResponse)&&$calls===$before,'Nonce guard before sampler');}
$nonceValid=true;$_POST['wpi_infra_sample']=array('fast');
try{sample_request();expect(false,'Forged mode');}catch(JsonResponse $e){expect($e->getCode()===400,'Strict sample allowlist');}
$_POST['wpi_infra_sample']='fast';
try{sample_request();expect(false,'Sample must emit JSON');}catch(JsonResponse $e){expect($e->success&&$e->data['mode']==='fast'&&$calls===$before,'Authorized compute sample');}
$_GET['wpi_view']='settings';$scripts=array();$enqueue('toplevel_page_wp-internals');expect(array_column($scripts,0)===$dashboard_scripts,'No monitoring script on Settings');
$settingsClass='UIBMS\\WPInternals\\Admin\\Settings';
expect($settingsClass::is_automation(array('wpi_view'=>'automation'))&&$settingsClass::is_automation(array('wpi_view'=>'settings','wpi_settings_category'=>'automation')),'Legacy and canonical automation routes');
expect(!$settingsClass::is_automation(array('wpi_view'=>'settings','wpi_settings_category'=>array('automation')))&&!$settingsClass::is_automation(array('wpi_view'=>'overview','wpi_settings_category'=>'automation')),'Reject non-scalar and unrelated route');
expect(strpos($settingsClass::url('automation','notifications'),'wpi_view=settings&wpi_settings_category=automation&wpi_tab=notifications')!==false,'Canonical notifications URL');
$multi=true;$super=false;
expect(!$settingsClass::infrastructure_allowed()&&current_user_can('manage_options'),'Ordinary multisite settings gate remains separate');
$super=true;expect($settingsClass::infrastructure_allowed(),'Super administrator retains Infrastructure settings');$multi=false;$super=false;
$_GET=array('wpi_view'=>'settings','wpi_settings_category'=>'automation');$scripts=array();$enqueue('toplevel_page_wp-internals');expect(array_column($scripts,0)===$dashboard_scripts,'No monitoring script on relocated Automation');
echo "PASS: infrastructure parsers, hierarchical cgroup limits, permissions, bounded surveys, typed availability, settings/nonce/restore, fast sample isolation and scoped assets.\n";
