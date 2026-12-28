<?php
if (!function_exists('get_option')) { function get_option($key, $default = false) { return $default; } }
if (!function_exists('wp_json_encode')) { function wp_json_encode($data, $options = 0, $depth = 512) { return json_encode($data, $options, $depth); } }
/** Disposable real-MySQL concurrency proof. Never use a production database. */
if(PHP_SAPI!=='cli'||!isset($argv[1])||!preg_match('/\A[0-9]{4,5}\z/D',$argv[1]))throw new RuntimeException('Supply the disposable loopback MySQL port');
define('ABSPATH',dirname(__DIR__).'/site-internals/');
$suffix=$argv[2]??'';if(!is_string($suffix)||!preg_match('/\A[a-z0-9_]{0,16}\z/D',$suffix))throw new RuntimeException('Invalid fixture suffix');
$fallback=dirname(__DIR__).'/jsonl-fallback';if(!is_dir($fallback))mkdir($fallback,0700);define('WP_TEMP_DIR',$fallback);
define('DB_NAME','inspector_report_recovery_fixture'.$suffix);
define('ARRAY_A','ARRAY_A');
function wp_unslash($s){return stripslashes($s);}
function wp_salt($scheme){return 'isolated-report-proof';}
function current_user_can($permission){return $GLOBALS['allowed'];}
function get_current_blog_id(){return 1;}
function is_multisite(){return false;}
require dirname(__DIR__).'/site-internals/src/Inspector/class-inspectioncontroller.php';
require dirname(__DIR__).'/site-internals/src/Inspector/class-progressiveinspectioncontroller.php';
require dirname(__DIR__).'/site-internals/src/Inspector/class-parallelinspectionstore.php';
use UIBMS\WPInternals\Inspector\{ParallelInspectionStore,ProgressiveInspectionController,NativeProgressiveStore,FindingAssessment,QualityScore,InspectionScratch};
function proof($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
final class FixtureDb {
    public $prefix='wp_fixture_',$last_error='';
    private $conn;
    public $failWorkCleanup=false;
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
        if($this->failWorkCleanup && strpos($sql,'DELETE FROM `wp_fixture_uibms_wpi_inspect_work`')===0 && strpos($sql,'kind=1')!==false){
            $this->last_error='Fixture cleanup failure';
            return false;
        }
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
$root=dirname(__DIR__).'/dispatch-target';if(!is_dir($root))mkdir($root);
file_put_contents($root.'/fixture.php',"<?php\n/*\nPlugin Name: Fixture\nVersion: 1.0\n*/\necho \$_GET['test'];\n");
for($i=0;$i<12;$i++)file_put_contents($root.'/test-'.$i.'.php',"<?php echo \$_GET['test'];\n");
$root=str_replace('\\','/',realpath($root));
$target=['scope'=>$root,'main'=>$root.'/fixture.php','single'=>false,'version'=>'1.0'];
$file='fixture/fixture.php';
$run=function($op,$token='',$gen=0,$filter='all',$page=1,$cursor='',$actor=1,$site=1)use($db,$file,$target){
    $ctrl=new ProgressiveInspectionController(new ParallelInspectionStore($db,$file),new UIBMS\WPInternals\Inspector\ProgressivePortableWorker(),function()use($target){return $target;});
    return $ctrl->dispatch($actor,$site,$op,$file,'1.0',$token,$gen,$filter,$page,5,$cursor);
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
$scope=hash_hmac('sha256',DB_NAME.':'.$db->prefix.':'.ABSPATH,wp_salt('auth'));
$key=hash('sha256',$file);
$score=function()use($db){return $db->get_var("SELECT payload FROM wp_fixture_uibms_wpi_inspect WHERE report_key='quality_index'");};
$job=function()use($db,$key){return json_decode($db->get_var("SELECT payload FROM wp_fixture_uibms_wpi_inspect_sessions WHERE plugin_key='$key'"),true);};
$path=function(array $j)use($scope,$key){
    $root=UIBMS\WPInternals\Inspector\InspectionReportStorage::plugin_root($scope,$key,$j['report_location'],false);
    return $root.'/report-'.$j['token'].'.jsonl';
};
$first=$finish($run('start'));$previous=$score();$j=$job();$p=$path($j);
proof($first['report']['retained']&&$first['report']['total']>5&&is_file($p),'Expected retained JSONL and multiple pages: '.json_encode($first));
proof((int)$db->get_var("SELECT COUNT(*) FROM wp_fixture_uibms_wpi_inspect_work")===0,'Completed scan retained work rows');
proof(filesize($p)===$j['report_bytes']&&count(glob(dirname($p).'/*.jsonl'))===1,'Expected one committed report file');
proof(strpos(str_replace('\\','/',$p),rtrim(str_replace('\\','/',realpath(ABSPATH)),'/').'/')!==0,'Public report');
$lines=file($p,FILE_IGNORE_NEW_LINES);proof(count($lines)===$first['report']['total'],'JSONL totals mismatch');
$rows=array_map(static function($line){return json_decode($line,true);},$lines);
proof(array_slice($rows,0,5)===$first['report']['findings'],'JSONL first page mismatch');
$cursor='';$all=[];
for($page=1;$page<=ceil(count($rows)/5);++$page){
    $r=$run('page',$j['token'],$j['generation'],'all',$page,$cursor);
    proof($r['code']==='incomplete'&&$r['report']['retained'],'Page failed');
    $all=array_merge($all,$r['report']['findings']);$cursor=$r['report']['next_cursor'];
}
proof($all===$rows&&$cursor==='','Signed sequential cursor lost findings');
$filter='status_review';$expected=array_values(array_filter($rows,static function($row){return $row['status']==='review';}));
$filtered=[];$cursor='';
for($page=1;$page<=max(1,ceil(count($expected)/5));++$page){
    $r=$run('page',$j['token'],$j['generation'],$filter,$page,$cursor);
    proof($r['code']==='incomplete','Filtered request failed');$filtered=array_merge($filtered,$r['report']['findings']);$cursor=$r['report']['next_cursor'];
}
proof($filtered===$expected,'Filtered cursor lost observations');
$forged=$run('page',$j['token'],$j['generation'],'all',2,'5.5.'.str_repeat('f',64));
proof($forged['report']['findings']===array_slice($rows,5,5),'Tampered cursor not ignored');
echo "PASS: single private JSONL, exact totals, filtered and sequential signed paging, forged cursor rejected.\n";
$j['expires']=$j['created'];$payload=json_encode($j,JSON_UNESCAPED_SLASHES);
$db->query($db->prepare("UPDATE wp_fixture_uibms_wpi_inspect_sessions SET payload=%s WHERE plugin_key=%s",$payload,$key));
$saved=$run('saved','',0,'all',1,'',2);
proof($saved['code']==='incomplete'&&$saved['report']['findings']===$first['report']['findings']&&$previous===$score(),'Saved report was not actor-independent or changed score after expiry');
proof($run('saved','',0,'all',1,'',1,2)['code']==='expired','Wrong-site report accessible');
$stream=null;$store=new ParallelInspectionStore($db,$file);
proof($store->exclusive(function()use($store,$file,$j,&$stream){$ref=$store->saved_report($file,'1.0',1,$j['token']);$stream=$store->download_report($ref);return 'ready';})==='ready','Download claim failed');
proof(stream_get_contents($stream['handle'],$stream['bytes'])===file_get_contents($p),'Authenticated download bytes differ');fclose($stream['handle']);
echo "PASS: saved viewing after lease expiry, site scope, and exact streamed attachment.\n";
$r=$run('start');$next=$job();$p2=$path($next);
proof(is_file($p)&&is_file($p2)&&$score()===$previous,'Previous report replaced before scan finished');
proof($run('saved')['report']['findings']===$first['report']['findings'],'Prior report unavailable while scanning');
file_put_contents($p2,"uncommitted tail\n",FILE_APPEND);
$r=$verify($r);
$pending=(int)$db->get_var("SELECT COUNT(*) FROM wp_fixture_uibms_wpi_inspect_work");
proof($pending>0&&$run('saved')['report']['retained']&&(int)$db->get_var("SELECT COUNT(*) FROM wp_fixture_uibms_wpi_inspect_work")===$pending,'Reading the prior report deleted active work');
$db->failWorkCleanup=true;
$r=$finish($r);
proof($r['report']['retained']&&$r['report']['findings']===$first['report']['findings']&&!is_file($p)&&is_file($p2),'Atomic replacement or uncommitted tail recovery failed');
proof(file($p2,FILE_IGNORE_NEW_LINES)===$lines,'Uncommitted bytes were not removed');
proof((int)$db->get_var("SELECT COUNT(*) FROM wp_fixture_uibms_wpi_inspect_work WHERE kind=2")===0,'Findings stored in SQL');
proof((int)$db->get_var("SELECT COUNT(*) FROM wp_fixture_uibms_wpi_inspect_work")>0,'Expected work rows after simulated post-commit cleanup failure');
$committedScore=$score();
$db->failWorkCleanup=false;
proof($run('saved')['report']['retained']&&$score()===$committedScore&&(int)$db->get_var("SELECT COUNT(*) FROM wp_fixture_uibms_wpi_inspect_work")===0,'Saved-report retry did not clear work and preserve the score');
echo "PASS: post-commit work cleanup recovers without changing saved grades or report access.\n";
echo "PASS: preserved previous report until successful replacement; interrupted tail removed; zero MySQL finding rows.\n";
$prior=$score();$r=$verify($run('start'));$bad=$path($job());unlink($bad);
proof($score()===$prior&&is_file($p2),'Old report lost before completion');
$r=$run('start');proof($r['code']==='ready'&&!$r['job']['report_available'],'Missing report did not degrade safely');
$r=$finish($r);proof($r['code']==='incomplete'&&!$r['report']['report_available']&&$r['report']['total']===$first['report']['total'],'Report loss changed scan outcome');
$a=$r['report']['assessment'];$b=$first['report']['assessment'];unset($a['time'],$b['time']);proof($a===$b,'Report loss changed quality rating');
echo "PASS: actual report disappearance does not interrupt or distort the source-verified score.\n";
$r=$verify($run('start'));$full=$job();$partialPath=$path($full);
// Simulate a later batch's irreversible write error with an actual previously
// committed prefix. The synthetic earlier cursor contains only three rows.
$prefixRows=array_slice($rows,0,3);
$prefixBytes=strlen(implode("\n",array_slice($lines,0,3))."\n");
$checkpoint=$full;$checkpoint['errors']=0;$checkpoint['warnings']=0;$checkpoint['report_bytes']=$prefixBytes;$checkpoint['filter_counts']=FindingAssessment::counts();
foreach($prefixRows as $row){if($row['type']==='error')++$checkpoint['errors'];else ++$checkpoint['warnings'];foreach(array_slice(FindingAssessment::row_filters($row),2) as $f)++$checkpoint['filter_counts'][$f];}
$db->query($db->prepare("UPDATE wp_fixture_uibms_wpi_inspect_sessions SET payload=%s WHERE plugin_key=%s",json_encode($checkpoint,JSON_UNESCAPED_SLASHES),$key));
$store=new ParallelInspectionStore($db,$file);
proof($store->exclusive(function()use($store,$full){$store->read();$store->discard_report('storage_report_io');$store->write($full);return 'ready';})==='ready','Simulated report failure could not be committed');
$r=$finish($r);
proof($r['report']['retained']&&$r['report']['report_partial']&&$r['report']['observed_total']===count($rows)&&$r['report']['findings']===$prefixRows,'Partial prefix not displayed');
$saved=$run('saved');proof($saved['report']['report_partial']&&$saved['report']['findings']===$prefixRows,'Partial prefix not retained after reload');
$stream=null;$store=new ParallelInspectionStore($db,$file);
proof($store->exclusive(function()use($store,$file,&$stream){$ref=$store->saved_report($file,'1.0',1);$stream=$store->download_report($ref);return 'ready';})==='ready','Partial download unavailable');
proof($stream['partial']&&$stream['bytes']===$prefixBytes&&stream_get_contents($stream['handle'],$stream['bytes'])===substr(file_get_contents($partialPath),0,$prefixBytes),'Partial download did not match committed prefix');
fclose($stream['handle']);
$a=$r['report']['assessment'];$b=$first['report']['assessment'];unset($a['time'],$b['time']);proof($a===$b,'Partial report changed the rating');
echo "PASS: verified prefix survives a simulated persistent write failure, reopens and exports exact bytes; full assessment unchanged.\n";
$allowed=false;proof($run('saved')['code']==='storage_permission','Permission bypass');$allowed=true;
echo "PASS: real permission boundary retained.\n";

$other='other/fixture.php';$otherKey=hash('sha256',$other);
$root=UIBMS\WPInternals\Inspector\InspectionReportStorage::site_root($scope,'wp-parent',true);
$blocked=$root.'/plugin-'.$otherKey;
file_put_contents($blocked,'fixture');
$otherRun=function($op,$token='',$gen=0)use($db,$other,$target){
    $ctrl=new ProgressiveInspectionController(new ParallelInspectionStore($db,$other),new UIBMS\WPInternals\Inspector\ProgressivePortableWorker(),function()use($target){return $target;});
    return $ctrl->dispatch(1,1,$op,$other,'1.0',$token,$gen);
};
$r=$otherRun('start');proof($r['code']==='ready'&&$r['job']['report_available'],'Fallback unavailable');
$otherJob=json_decode($db->get_var("SELECT payload FROM wp_fixture_uibms_wpi_inspect_sessions WHERE plugin_key='$otherKey'"),true);
proof($otherJob['report_location']==='wp-temp','Failed candidate was reused instead of verified fallback');
for($i=0;$i<30&&$r['code']==='ready';$i++)$r=$otherRun('advance',$r['job']['token'],$r['job']['generation']);
proof($r['code']==='incomplete'&&$r['report']['retained']&&file_get_contents($blocked)==='fixture','Fallback report failure or unsafe path modified');
echo "PASS: unusable preferred root safely falls back to another private directory.\n";
$otherPath=UIBMS\WPInternals\Inspector\InspectionReportStorage::plugin_root($scope,$otherKey,'wp-temp',false).'/report-'.$otherJob['token'].'.jsonl';
proof(is_file($otherPath),'Fallback report missing before reset');
// The regression: the preferred candidate is still a non-directory collision.
$rootCollision=str_replace('\\','/',realpath(sys_get_temp_dir())).'/.uibms-wpi-reports-'.$scope;
proof(!file_exists($rootCollision)&&!is_link($rootCollision),'Fixture root collision already exists');
file_put_contents($rootCollision,'unrelated fixture root');
$allowed=false;proof((new ParallelInspectionStore($db))->reset_ratings()==='restricted'&&is_file($otherPath),'Unauthorized reset changed report');$allowed=true;
$active=$run('start');$beforeBusy=$score();
proof($active['code']==='ready'&&(new ParallelInspectionStore($db))->reset_ratings()==='busy'&&$score()===$beforeBusy&&is_file($otherPath),'Active inspection reset guard failed');
proof($run('cancel',$active['job']['token'],$active['job']['generation'])['code']==='cancelled','Could not cancel isolated fixture claim');
// Production files can share this site-owned table with older report slots.
$legacyExtra = str_repeat('a',32);
$legacyPayload = '{"retained":true}';
proof($db->query($db->prepare("INSERT INTO wp_fixture_uibms_wpi_inspect (report_key,payload,updated_at) VALUES (%s,%s,%s)",$legacyExtra,$legacyPayload,'2026-12-01 00:00:00'))===1,'Could not seed an unrelated legacy slot');
$reset=(new ParallelInspectionStore($db))->reset_ratings();
proof($reset==='reset','Explicit isolated reset did not clean up JSONL reports: '.$reset);
proof($db->get_var($db->prepare("SELECT payload FROM wp_fixture_uibms_wpi_inspect WHERE report_key=%s",$legacyExtra))===$legacyPayload,'Reset deleted or changed an unrelated legacy slot');
proof(is_file($blocked)&&file_get_contents($blocked)==='fixture'&&file_get_contents($rootCollision)==='unrelated fixture root','Unrelated candidate collision modified');
unlink($blocked);unlink($rootCollision);
proof(!file_exists($otherPath)&&!file_exists($partialPath),'Completed JSONL report survived reset');
proof($otherRun('saved')['code']==='expired','Report available after reset');
proof((int)$db->get_var("SELECT COUNT(*) FROM wp_fixture_uibms_wpi_inspect_work")===0&&
    (int)$db->get_var("SELECT COUNT(*) FROM wp_fixture_uibms_wpi_inspect_sessions")===1,'Reset left traversal or lease rows');
echo "PASS: reset clears real fallback/partial JSONL files, ratings and work rows; unrelated root/plugin collisions untouched; authorization and active-claim guards retained.\n";
$next=$finish($run('start'));$nextPath=$path($job());
proof($next['report']['retained']&&is_file($nextPath),'New inspection did not work after reset');
// A malformed entry at an actual report filename must never be traversed or deleted.
$unsafe=dirname($nextPath).'/report-'.str_repeat('f',64).'.jsonl';mkdir($unsafe);
$pendingReset = new ParallelInspectionStore($db);
proof($pendingReset->reset_ratings()==='partial'&&is_dir($unsafe)&&!file_exists($nextPath),'Unsafe report entry was deleted or another verified report was skipped');
proof($pendingReset->reset_blocker()==='reports','Partial reset did not report the failed stage');
proof((int)$db->get_var("SELECT COUNT(*) FROM wp_fixture_uibms_wpi_inspect_work")===0,'Private report failure stranded traversal rows');
proof($run('start')['code']==='reset_pending','Incomplete verified cleanup did not retain reset gate');
rmdir($unsafe);
proof((new ParallelInspectionStore($db))->reset_ratings()==='reset'&&(new ParallelInspectionStore($db))->reset_ratings()==='reset','Interrupted or repeated reset failed');
echo "PASS: unsafe report entry preserved; other verified reports removed; pending reset recovers and is idempotent.\n";


// Test the production store's automatic relocation after a genuine report path fault.
$r=$run('start');$before=$job();$p=$path($before);
proof($r['code']==='ready'&&is_file($p)&&filesize($p)===0,'Expected empty preflight report');
unlink($p);mkdir($p,0700);
try{
    $resume=$run('start');$after=$job();
    proof($resume['code']==='ready'&&$resume['job']['report_available']&&$before['token']===$after['token']&&$before['report_location']!==$after['report_location'],'Empty report fault did not automatically recover: '.json_encode($resume));
    $done=$finish($resume);
    proof($done['report']['retained']&&$done['report']['total']===count($rows)&&is_dir($p),'Recovered report incomplete or unsafe collision touched');
    $dest=$path($job());proof(file($dest,FILE_IGNORE_NEW_LINES)===$lines,'Relocated report differs from original');
    proof((int)$db->get_var("SELECT COUNT(*) FROM wp_fixture_uibms_wpi_inspect_work WHERE kind=2")===0,'MySQL contains finding rows');
}finally{rmdir($p);}
echo "PASS: automatic private-location recovery through real MySQL checkpoint, same token and identical report.\n";
proof((new ParallelInspectionStore($db))->reset_ratings()==='reset','Isolated cleanup failed');

// Commit a synthetic classified row, then force a real write denial while
// leaving its committed bytes readable. Exercise the exact production store API.
$r=$run('start');$start=$job();$sourcePath=$path($start);
$appendOne=function(array $finding)use($db,$file){
    $store=new ParallelInspectionStore($db,$file);
    return $store->exclusive(function()use($store,$finding){
        $j=$store->read();$store->append($j['token'],2,[$finding]);
        ++$j[$finding['type']==='error'?'errors':'warnings'];
        foreach(array_slice(FindingAssessment::row_filters($finding),2) as $filter)++$j['filter_counts'][$filter];
        $store->write($j);return 'ready';
    });
};
proof($appendOne($rows[0])==='ready','Synthetic first checkpoint failed');
$before=$job();$prefix=file_get_contents($sourcePath);
proof(chmod($sourcePath,0400),'Cannot make disposable source read-only');
clearstatcache(true,$sourcePath);
try{
    $probe=@fopen($sourcePath,'r+b');
    if(is_resource($probe)){
        fclose($probe);
        throw new RuntimeException('Runtime does not enforce read-only fixture; write-denial proof cannot run');
    }
    proof($appendOne($rows[1])==='ready','Write denial interrupted a checkpoint');
    $after=$job();$destination=$path($after);
    proof($after['report_available']&&$after['token']===$before['token']&&$after['report_location']!==$before['report_location'],'Nonempty checkpoint did not relocate');
    proof(file_get_contents($sourcePath)===$prefix&&file($destination,FILE_IGNORE_NEW_LINES)===array_slice($lines,0,2),'Relocation did not preserve both observations or altered the old source');
    proof((int)$db->get_var("SELECT COUNT(*) FROM wp_fixture_uibms_wpi_inspect_work WHERE kind=2")===0,'MySQL contains finding rows');
}finally{chmod($sourcePath,0600);}
proof($run('cancel',$after['token'],$after['generation'])['code']==='cancelled','Synthetic job cleanup failed');
proof((new ParallelInspectionStore($db))->reset_ratings()==='reset','Relocation cleanup failed');
echo "PASS: actual write denial on a nonempty committed report recovered to a private alternate location; both rows persisted without SQL findings.\n";
