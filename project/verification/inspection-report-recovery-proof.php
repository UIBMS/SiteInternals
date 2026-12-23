<?php
/** Disposable real-MySQL concurrency proof. Never use a production database. */
if(PHP_SAPI!=='cli'||!isset($argv[1])||!preg_match('/\A[0-9]{4,5}\z/D',$argv[1]))throw new RuntimeException('Supply the disposable loopback MySQL port');
define('ABSPATH',dirname(__DIR__,2).'/site-internals/');
$suffix=$argv[2]??'';if(!is_string($suffix)||!preg_match('/\A[a-z0-9_]{0,16}\z/D',$suffix))throw new RuntimeException('Invalid fixture suffix');
define('DB_NAME','inspector_report_recovery_fixture'.$suffix);
define('ARRAY_A','ARRAY_A');
function wp_unslash($s){return stripslashes($s);}
function wp_salt($scheme){return 'isolated-report-proof';}
function current_user_can($permission){return $GLOBALS['allowed'];}
function get_current_blog_id(){return 1;}
function is_multisite(){return false;}
require dirname(__DIR__,2).'/site-internals/src/Inspector/InspectionController.php';
require dirname(__DIR__,2).'/site-internals/src/Inspector/ProgressiveInspectionController.php';
require dirname(__DIR__,2).'/site-internals/src/Inspector/ParallelInspectionStore.php';
use UIBMS\WPInternals\Inspector\{ParallelInspectionStore,ProgressiveInspectionController,NativeProgressiveStore,FindingAssessment,QualityScore,InspectionScratch};
function proof($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
final class FixtureDb {
    public $prefix='wp_fixture_',$last_error='';
    private $conn;
    function __construct(int $port){
        mysqli_report(MYSQLI_REPORT_OFF);
        $this->conn=new mysqli('127.0.0.1','root','',DB_NAME,$port);
        proof(!$this->conn->connect_errno,'disposable database inaccessible');
        $this->conn->set_charset('utf8mb4');
        $this->query('SET SESSION innodb_lock_wait_timeout=3');
    }
    function suppress_errors($v){return false;}
    function get_charset_collate(){return 'DEFAULT CHARACTER SET utf8mb4';}
    function esc_like($s){return addcslashes($s,'_%\\');}
    function prepare($sql,...$a){
        if(count($a)===1&&is_array($a[0]))$a=$a[0];
        $i=0;
        $out=preg_replace_callback('/%[sd]/',function($m)use(&$a,&$i){$v=$a[$i++];return $m[0]==='%d'?(string)(int)$v:"'".$this->conn->real_escape_string((string)$v)."'";},$sql);
        proof($i===count($a),'placeholder mismatch');return $out;
    }
    function query($sql){
        $r=$this->conn->query($sql);$this->last_error=$this->conn->error;
        if($r===false)return false;if($r instanceof mysqli_result){$n=$r->num_rows;$r->free();return $n;}return $this->conn->affected_rows;
    }
    function get_results($sql,$mode){
        $r=$this->conn->query($sql);$this->last_error=$this->conn->error;
        if(!$r)return null;$rows=$r->fetch_all(MYSQLI_ASSOC);$r->free();return $rows;
    }
    function get_var($sql){
        $rows=$this->get_results($sql,ARRAY_A);return $rows&&isset($rows[0])?array_values($rows[0])[0]:null;
    }
}
$allowed=true;$db=new FixtureDb((int)$argv[1]);
proof(count($db->get_results('SHOW TABLES',ARRAY_A))===0,'Refusing nonempty proof database');
$root=dirname(__DIR__,2).'/dispatch-target';if(!is_dir($root))mkdir($root);
file_put_contents($root.'/fixture.php',"<?php\n/*\nPlugin Name: Fixture\nVersion: 1.0\n*/\necho \$_GET['test'];\n");
$root=str_replace('\\','/',realpath($root));
$target=['scope'=>$root,'main'=>$root.'/fixture.php','single'=>false,'version'=>'1.0'];
$file='fixture/fixture.php';
$run=function($op,$token='',$gen=0,$filter='all')use($db,$file,$target){
    $ctrl=new ProgressiveInspectionController(new ParallelInspectionStore($db,$file),new UIBMS\WPInternals\Inspector\ProgressivePortableWorker(),function()use($target){return $target;});
    return $ctrl->dispatch(1,1,$op,$file,'1.0',$token,$gen,$filter);
};
$advance=function($r)use($run){return $run('advance',$r['job']['token'],$r['job']['generation']);};
$verify=function($r)use($advance){
    for($i=0;$i<30;$i++){proof($r['code']==='ready','Unexpected scan result: '.$r['code']);if($r['job']['phase']==='verify')return $r;$r=$advance($r);}
    throw new RuntimeException('Scan did not reach verify.');
};
$finish=function($r)use($advance){
    for($i=0;$i<30;$i++){if($r['code']==='incomplete')return $r;proof($r['code']==='ready','Unexpected final result: '.$r['code']);$r=$advance($r);}
    throw new RuntimeException('Scan did not complete.');
};
$dir=function($r)use($db,$file){$scope=hash_hmac('sha256',DB_NAME.':'.$db->prefix.':'.ABSPATH,wp_salt('auth'));return InspectionScratch::root($scope).'/plugin-'.hash('sha256',$file).'/report-'.$r['job']['token'];};
$score=function()use($db){return $db->get_var("SELECT payload FROM wp_fixture_uibms_wpi_inspect WHERE report_key='quality_index'");};
$first=$finish($run('start'));$previous=$score();
proof(is_string($previous)&&count($first['report']['findings'])>0,'Expected completed findings and saved rating');
$folder=$dir($first);$empty=$folder.'/category_compatibility';
proof(is_file($empty)&&filesize($empty)===0,'Expected empty category index');unlink($empty);
$page=$run('page',$first['job']['token'],$first['job']['generation']);
proof($page['code']==='incomplete'&&$page['report']['findings']===$first['report']['findings'],'Missing irrelevant empty index prevented report access');
echo "PASS: missing empty unrelated index no longer blocks valid report page.\n";
$compare=function($a,$b){
    unset($a['time'],$b['time']);proof($a===$b,'Assessment changed because of optional report storage');
};
$assertSummary=function($r)use($first,$compare){
    proof($r['code']==='incomplete'&&$r['job']['report_available']===false&&$r['report']['report_available']===false,'Expected summary-only completion');
    proof($r['report']['findings']===[]&&$r['report']['total']===$first['report']['total'],'Missing report changed finding counts or exposed partial rows');
    $compare($first['report']['assessment'],$r['report']['assessment']);
};
$r=$verify($run('start'));proof($r['job']['errors']+$r['job']['warnings']>0,'Expected committed findings');
$bad=$dir($r);$token=$r['job']['token'];unlink($bad.'/rows');
proof($score()===$previous,'Prior rating changed before verified completion');
$resume=$run('start');
proof($resume['code']==='ready'&&$resume['job']['token']===$token&&$resume['job']['generation']===$r['job']['generation']&&$resume['job']['report_available']===false,'Report loss replaced or blocked committed scan');
proof($score()===$previous,'Previous rating changed while resuming');
$again=$finish($resume);$assertSummary($again);
proof($db->get_var("SELECT COUNT(*) FROM wp_fixture_uibms_wpi_inspect_work WHERE kind=2")==='0'||(int)$db->get_var("SELECT COUNT(*) FROM wp_fixture_uibms_wpi_inspect_work WHERE kind=2")===0,'Finding rows entered MySQL');
echo "PASS: lost committed report retains exact cursor and score; no finding rows in MySQL.\n";
$r=$verify($run('start'));$bad=$dir($r);$token=$r['job']['token'];
$index=$bad.'/all';proof(is_file($index),'Expected committed index');unlink($index);mkdir($index,0700);
$before=$score();$resumed=$run('start');
proof($resumed['code']==='ready'&&$resumed['job']['token']===$token&&!$resumed['job']['report_available'],'Unsafe report path blocked or replaced scan');
proof($score()===$before&&is_dir($index),'Unsafe path was touched or previous rating changed');
$assertSummary($finish($resumed));rmdir($index);
echo "PASS: unsafe report path is not opened and source-verified score is independent.\n";
$r=$finish($run('start'));proof($r['report']['report_available']&&$r['report']['findings']===$first['report']['findings'],'Healthy detail did not return on a new run');
$before=$score();$bad=$dir($r);unlink($bad.'/all');
$page=$run('page',$r['job']['token'],$r['job']['generation']);
$assertSummary($page);proof($score()===$before,'Page failure rewrote completed rating');
echo "PASS: late page loss returns the same saved assessment without partial findings.\n";
// Unknown leftover entry deliberately causes rmdir to fail; cleanup must not delete it or block scoring.
file_put_contents($bad.'/unexpected.tmp','fixture');
$r=$run('start');$r=$advance($r);
proof($r['code']==='ready'&&$r['job']['report_available']===false&&$r['job']['phase']==='scan','Persistent report cleanup I/O blocked traversal');
$assertSummary($finish($r));proof(file_get_contents($bad.'/unexpected.tmp')==='fixture','Unknown file was altered');
unlink($bad.'/unexpected.tmp');
echo "PASS: persistent obsolete-report cleanup I/O fails safely and assessment completes.\n";
$r=$run('start');$r=$advance($r);proof($r['job']['phase']==='scan','Expected scan phase');
$folder=$dir($r);mkdir($folder,0700);mkdir($folder.'/rows',0700);
$assertSummary($finish($r));proof(is_dir($folder.'/rows'),'Unsafe report destination was modified');rmdir($folder.'/rows');
echo "PASS: failure during first report append does not interrupt scoring.\n";
$r=$verify($run('start'));$previous=$score();unlink($dir($r).'/rows');
proof($score()===$previous,'Previous rating changed before final verification');
$assertSummary($finish($r));
echo "PASS: missing report at final verification does not prevent saving the real score.\n";
// Simulate unavailable per-plugin private directory without disturbing the other plugin.
$other='other/fixture.php';
$scope=hash_hmac('sha256',DB_NAME.':'.$db->prefix.':'.ABSPATH,wp_salt('auth'));
$blocked=InspectionScratch::root($scope).'/plugin-'.hash('sha256',$other);
file_put_contents($blocked,'fixture');
$otherRun=function($op,$token='',$gen=0)use($db,$other,$target){
    $ctrl=new ProgressiveInspectionController(new ParallelInspectionStore($db,$other),new UIBMS\WPInternals\Inspector\ProgressivePortableWorker(),function()use($target){return $target;});
    return $ctrl->dispatch(1,1,$op,$other,'1.0',$token,$gen);
};
$r=$otherRun('start');
for($i=0;$i<30&&$r['code']==='ready';$i++)$r=$otherRun('advance',$r['job']['token'],$r['job']['generation']);
proof($r['code']==='incomplete'&&!$r['report']['report_available']&&$r['report']['findings']===[],'Entire private root failure blocked assessment');
$a=$r['report']['assessment'];$a['file']=$file;$compare($first['report']['assessment'],$a);
proof(file_get_contents($blocked)==='fixture','Unsafe destination was modified');unlink($blocked);
echo "PASS: inaccessible private report root (and cache) still yields the same assessment.\n";
$allowed=false;$denied=$run('start');proof($denied['code']==='storage_permission','Actual authorization failure was suppressed');
echo "PASS: actual inspection permission remains enforced.\n";
