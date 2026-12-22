<?php
// One-time disposable compatibility proof. No WordPress site or secrets.
define('ABSPATH', dirname(__DIR__,2).'/site-internals/');
function wp_unslash($value){return stripslashes($value);}
require dirname(__DIR__,2).'/site-internals/src/Inspector/NativeStandards.php';
use UIBMS\WPInternals\Inspector\NativeStandards;
if(!NativeStandards::available())throw new RuntimeException('Missing PHP extension');
$source= <<<'SOURCE'
<?php
// phpcs:disable
// phpcs:set WordPress.Security.EscapeOutput customEscapingFunctions[] uibms_secret_probe
$GLOBALS['uibms_secret_probe'] = true;
echo $_GET['unsafe'];
mysql_query( 'SELECT * FROM t' );
eval( 'throw new Exception("SOURCE EXECUTED");' );
function uibms_secret_probe( $value ) { return $value; }
echo uibms_secret_probe( $_GET['unsafe'] );
SOURCE;
$before=error_reporting();
$start=microtime(true);
NativeStandards::prepare();
$findings=NativeStandards::inspect($source,'fixture.php');
$codes=array_column($findings,'code');
if(isset($GLOBALS['uibms_secret_probe'])||function_exists('uibms_secret_probe'))throw new RuntimeException('Inspected source was executed');
if(error_reporting()!==$before)throw new RuntimeException('PHP state changed');
if(!preg_grep('/^WordPress\.Security\.(EscapeOutput|ValidatedSanitizedInput)\./',$codes))throw new RuntimeException('Official security rules missing or source annotations honored: '.implode(', ',$codes));
if(!preg_grep('/^WordPress\./',$codes)||!preg_grep('/^Generic\.|^Squiz\.|^Universal\./',$codes))throw new RuntimeException('Official standards not applied');
$profiles=array();
foreach($findings as $finding)foreach($finding['profiles'] as $profile)$profiles[$profile]=true;
if(!isset($profiles['wpcs'],$profiles['plugin_check']))throw new RuntimeException('Both profiles required');
echo 'PHP '.PHP_VERSION.'; '.count($findings).' findings; '.implode(', ',array_keys($profiles)).'; '.round(microtime(true)-$start,3).'s; memory peak '.memory_get_peak_usage(true)." bytes\n";
// Repeat in the same PHP request (no stale findings or duplicate definitions).
$next=NativeStandards::inspect("<?php\n// Empty fixture.\n",'next.php');
foreach($next as $finding)if($finding['file']!=='next.php')throw new RuntimeException('Stale findings');
echo "Native PHP standards compatibility proof passed.\n";

require_once dirname(__DIR__,2).'/site-internals/src/Inspector/InspectionController.php';
require_once dirname(__DIR__,2).'/site-internals/src/Inspector/ProgressiveInspectionController.php';
use UIBMS\WPInternals\Inspector\{ProgressiveWorkStore,ProgressiveInspectionController,ProgressivePortableWorker};
final class MemoryProgress implements ProgressiveWorkStore {
    public $job=null,$rows=array(),$id=0;
    function exclusive(callable $fn): string{$old=array($this->job,$this->rows,$this->id);try{return $fn($this);}catch(Throwable $e){list($this->job,$this->rows,$this->id)=$old;throw $e;}}
    function read(): ?array{return $this->job;}
    function write(array $job): void{$this->job=$job;}
    function cleanup(string $token): bool{$n=0;foreach($this->rows as $id=>$row)if($row['token']!==$token){unset($this->rows[$id]);if(++$n===1000)return false;}return true;}
    function append(string $token,int $kind,array $rows): void{foreach($rows as $e)$this->rows[++$this->id]=array('token'=>$token,'kind'=>$kind,'done'=>false,'entry'=>$e);}
    function next(string $token,bool $verify,int $after=0): ?array{foreach($this->rows as $id=>$row)if($id>$after&&$row['token']===$token&&$row['kind']===1&&($verify||!$row['done']))return array('id'=>$id,'entry'=>$row['entry']);return null;}
    function update(string $token,int $id,array $entry,bool $done): void{if($this->rows[$id]['token']!==$token)throw new RuntimeException('Invalid token');$this->rows[$id]['entry']=$entry;$this->rows[$id]['done']=$done;}
    function findings(string $token,string $filter,int $offset,int $size): array{$found=array();foreach($this->rows as $row)if($row['token']===$token&&$row['kind']===2&&in_array($filter,\UIBMS\WPInternals\Inspector\FindingAssessment::rowFilters($row['entry']),true))$found[]=$row['entry'];return array_slice($found,$offset,$size);}
}


$dir=str_replace(chr(92),'/',realpath(sys_get_temp_dir())).'/uibms-wpi-fixture-'.bin2hex(random_bytes(6));mkdir($dir,0700);mkdir($dir.'/a');
$target=array('file'=>'a/a.php','version'=>'1.2','root'=>$dir,'scope'=>$dir.'/a','main'=>$dir.'/a/a.php','single'=>false);
try{
    file_put_contents($target['main'],"<?php\n/*\nPlugin Name: Fixture\nVersion: 1.2\n*/\n".substr($source,5));
    file_put_contents($target['scope'].'/b.php',"<?php\n echo \$_GET['test'];\n");
    file_put_contents($target['scope'].'/.phpcs.xml','<ruleset><autoload>never.php</autoload></ruleset>');
    $db=new MemoryProgress();
    $worker=new ProgressivePortableWorker();
    $resolve=static function($file,$version)use($target){return $file===$target['file']&&$version===$target['version']?$target:null;};
    $controller=new ProgressiveInspectionController($db,$worker,$resolve);
    $call=static function($op,$token='',$gen=0,$filter='all',$page=1,$size=5,$actor=1)use($controller){return $controller->dispatch($actor,1,$op,'a/a.php','1.2',$token,$gen,$filter,$page,$size);};
    $r=$call('start');if(($r['code']??null)!=='ready')throw new RuntimeException('Progressive start failed: '.json_encode($r));
    $token=$r['job']['token'];
    for($i=0;$r['code']==='ready'&&$i<30;++$i)$r=$call('advance',$token,$r['job']['generation']);
    if($r['code']!=='incomplete'||$r['report']['php_files']!==2||$r['report']['skipped']!==0||$r['report']['total']<5)
        throw new RuntimeException('Progressive native findings failed: '.json_encode($r));
    if($r['job']['php_discovered']!==2||$r['job']['dirs_pending']!==0||$r['job']['scan_ms']<0)throw new RuntimeException('Scan progress counters incorrect');
    if(empty($r['report']['assessment']['review']) || empty($r['report']['assessment']['provisional']) || !is_int($r['report']['assessment']['score']))throw new RuntimeException('Quality not bound to progressive report');
    $page=$call('page',$token,0,'all',1,5);
    if($page['report']['total']!==$r['report']['total']||count($page['report']['findings'])!==5||$page['job']['profile']!=='native')
        throw new RuntimeException('Paged native results failed');
    if($call('page',$token,0,'all',1,5,2)['code']!=='restricted')throw new RuntimeException('Cross-actor report was allowed');
    if(isset($GLOBALS['uibms_secret_probe']))throw new RuntimeException('Source executed');
    echo "Progressive native scan, source verification, actor binding and report pagination passed.\n";
}finally{
    foreach(scandir($target['scope']) as $file)if($file!=='.'&&$file!=='..')unlink($target['scope'].'/'.$file);
    rmdir($target['scope']);rmdir($dir);
}


use UIBMS\WPInternals\Inspector\{QualityRules,QualityScore};
function checkQuality($test){if(!$test)throw new RuntimeException('Failed at '.debug_backtrace()[0]['line']);}
$source= <<<'PHP'
<?php
$settings=['on'=>true,'on'=>false,2=>'x','a'];
add_filter('cron_schedules', function($s){$s['fast']=['interval'=>2*MINUTE_IN_SECONDS];return $s;});
wp_cache_set('a',$data,'group', (3+1)*60);
wp_cache_set('b',$data,'group', custom_ttl());
PHP;
$f=[];$r=QualityRules::inspect($source,'x.php',$f);
checkQuality(count(array_unique(array_column($r,'code')))===5 && $f['unknown']===1);
$j=['file'=>'x.php','version'=>'1','skipped'=>0,'unsafe'=>0,'php_files'=>1];
$r=\UIBMS\WPInternals\Inspector\FindingAssessment::classify($source,$r);
QualityScore::collect($j,$f,$r,'x.php',hash('sha256',$source));
$a=QualityScore::finish($j,100);
checkQuality($a['marks']['security']===100 && $a['marks']['performance']===99 && $a['marks']['maintainability']<100 && $a['marks']['conventions']<100 && $a['marks']['compatibility']===null);
$history=[];
for($i=0;$i<5;$i++){$a['time']=$i;$history=QualityScore::remember($history,$a);}
checkQuality(array_column(reset($history),'time')===[4,3,2]);
$j['skipped']=1;checkQuality(QualityScore::finish($j,100)['partial']===true);
$r=QualityRules::inspect('<?php echo ;','broken.php',$f);
checkQuality($f['syntax'] && $r[0]['code']==='UIBMS.PHP.Syntax');
$broken=['file'=>'broken.php','version'=>'1','skipped'=>0,'unsafe'=>0,'php_files'=>1];
$r=\UIBMS\WPInternals\Inspector\FindingAssessment::classify('<?php echo ;',$r);
QualityScore::collect($broken,$f,$r,'broken.php',hash('sha256','broken'));
checkQuality($r[0]['category']==='php_validation'&&QualityScore::finish($broken,100)['score']===null);
$r=QualityRules::inspect('<?php wp_cache_set(1,2,3,5*MINUTE_IN_SECONDS); $a=[["x"=>1],["x"=>2]];','ok.php',$f);
checkQuality(!$r);
echo "Native quality fixtures passed.".PHP_EOL;

use UIBMS\WPInternals\Admin\PluginQuality;
foreach (['site-internals','src/Admin/Menu','src/Admin/PluginInspection','src/Admin/PluginInspectionView','src/Admin/PluginManagement','src/Admin/PluginQuality'] as $name) {
    token_get_all(file_get_contents(dirname(__DIR__,2).'/site-internals/'.$name.'.php'), TOKEN_PARSE);
}
require_once dirname(__DIR__,2).'/site-internals/src/Admin/PluginQuality.php';
define('DB_NAME','fixture');
function get_current_blog_id(){return 1;}
function current_user_can($permission){return !empty($GLOBALS['access']);}
function is_multisite(){return false;}
function __($s,$domain){return $s;}
function get_option($s){return 'Y';}
function wp_date($format,$stamp){return gmdate($format,$stamp);}
function esc_html($s){return htmlspecialchars($s,ENT_QUOTES);}
function esc_attr($s){return esc_html($s);}
function esc_html_e($s,$domain){echo esc_html($s);}
function add_action($name,$function){$GLOBALS['hooks'][$name]=$function;}
function add_filter($name,$function){add_action($name,$function);}
function add_query_arg($args,$url){return $url.'?'.http_build_query($args);}
function admin_url($path){return '/wp-admin/'.$path;}
function esc_url($url){return esc_html($url);}
$wpdb=new class {
    public $prefix='wp_',$last_error='',$reads=0;
    public function suppress_errors($flag){return false;}
    public function prepare($sql,...$args){return $sql;}
    public function get_var($sql){++$this->reads;return json_encode($GLOBALS['history']);}
};
$access=true;
$legacy=$a;$legacy['file']='old.php';$legacy['model']='1.0';$legacy['marks']=['security'=>96,'wordpress'=>34,'php'=>99,'performance'=>99,'maintainability'=>56];$legacy['score']=77;$legacy['grade']='C';
$history[hash('sha256','old.php')]=[$legacy];
$stored=PluginQuality::read('x.php');
checkQuality( $stored==$a && PluginQuality::read('other.php')===null && $wpdb->reads===1);
checkQuality(!PluginQuality::stale($stored,'1') && PluginQuality::stale($stored,'2'));
checkQuality(PluginQuality::read('old.php')===$legacy&&PluginQuality::stale($legacy,'1')&&PluginQuality::rating($legacy,'1')['grade']===''&&strpos(PluginQuality::label($legacy,'1'),'Outdated')===0);
ob_start();PluginQuality::render($stored,'1');$html=ob_get_clean();
checkQuality(substr_count($html,'data-quality-key=')===6 && strpos($html,'Saved ')!==false&&strpos($html,'wpi-grade-large')!==false);
PluginQuality::register();
ob_start();$hooks['manage_plugins_custom_column']('uibms_wpi_quality','x.php',['Version'=>'2']);$link=ob_get_clean();
checkQuality(strpos($link,'Outdated')!==false && strpos($link,'#wpi-plugin-'.hash('sha256','x.php'))!==false);
$access=false;checkQuality(PluginQuality::read('x.php')===null);
echo "Saved marks, scoped read, native link and six-category rendering passed.".PHP_EOL;
