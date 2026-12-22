<?php
/** Disposable real-MySQL concurrency proof. Never use a production database. */
if(PHP_SAPI!=='cli'||!isset($argv[1])||!preg_match('/\A[0-9]{4,5}\z/D',$argv[1]))throw new RuntimeException('Supply the disposable loopback MySQL port');
define('ABSPATH',dirname(__DIR__,2).'/site-internals/');
define('DB_NAME','inspector_fixture');
define('ARRAY_A','ARRAY_A');
function wp_unslash($s){return stripslashes($s);}
function wp_salt($scheme){return 'isolated-parallel-proof';}
function current_user_can($permission){return $GLOBALS['allowed'];}
function get_current_blog_id(){return 1;}
function is_multisite(){return false;}
require dirname(__DIR__,2).'/site-internals/src/Inspector/InspectionController.php';
require dirname(__DIR__,2).'/site-internals/src/Inspector/ProgressiveInspectionController.php';
require dirname(__DIR__,2).'/site-internals/src/Inspector/ParallelInspectionStore.php';
use UIBMS\WPInternals\Inspector\{ParallelInspectionStore,ProgressiveInspectionController,NativeProgressiveStore,FindingAssessment,QualityScore,InspectionScratch,InspectionStorageFailure,ProgressivePortableWorker};
function proof($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
final class FixtureDb {
    public $prefix='wp_fixture_',$last_error='';
    private $conn,$port,$replay;
    function __construct(int $port){$this->port=$port;mysqli_report(MYSQLI_REPORT_OFF);$this->connect();}
    private function connect(){
        $this->conn=new mysqli('127.0.0.1','root','',DB_NAME,$this->port);
        proof(!$this->conn->connect_errno,'disposable database inaccessible');
        $this->conn->set_charset('utf8mb4');
        $this->conn->query('SET SESSION innodb_lock_wait_timeout=3');
    }
    function reconnectOn(string $prefix,bool $after=false){$this->replay=[$prefix,$after];}
    private function reconnect(){ $this->conn->close();$this->connect(); }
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
        if($this->replay!==null&&strpos($sql,$this->replay[0])===0){
            $after=$this->replay[1];$this->replay=null;
            // WordPress can reconnect and replay a query. Simulate both a
            // lost transaction and a successful commit with lost acknowledgement.
            if($after)proof($this->conn->query($sql)!==false,'pre-reconnect query failed');
            $this->reconnect();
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
function job(string $file,string $token): array {
    $now=time();
    return ['schema'=>ProgressiveInspectionController::SCHEMA,'file'=>$file,'version'=>'1.0','profile'=>'native','token'=>$token,'state'=>'ready','phase'=>'scan','actor'=>1,'site'=>1,'created'=>$now,'expires'=>$now+900,
        'device'=>1,'discovered'=>0,'php_files'=>0,'bytes'=>0,'skipped'=>0,'unsafe'=>0,'errors'=>0,'warnings'=>0,'verify_after'=>0,'generation'=>0,'report_bytes'=>0,'php_discovered'=>1,'dirs_pending'=>0,'scan_ms'=>0,'cache_hits'=>0,'main_seen'=>true,'root_meta'=>[],'filter_counts'=>FindingAssessment::counts()];
}
function row(string $message): array {
    return ['type'=>'error','file'=>'a.php','code'=>'Fixture.Security.Rule','line'=>1,'column'=>1,'message'=>$message,'severity'=>5,'profiles'=>['wpcs'],'category'=>'security','status'=>'review','level'=>'high','basis'=>'context_required','documented'=>false,'evidence'=>[['profiles'=>['wpcs'],'type'=>'error','severity'=>5,'column'=>1]]];
}
function appendFinding(ParallelInspectionStore $store,array $j,string $message): array {
    $r=row($message);$store->append($j['token'],2,[$r]);++$j['errors'];++$j['php_files'];++$j['generation'];
    QualityScore::collect($j,['unknown'=>0,'syntax'=>false],[$r],'a.php',hash('sha256',$message));
    $store->write($j);return $j;
}
$allowed=true;$port=(int)$argv[1];$dbA=new FixtureDb($port);$dbB=new FixtureDb($port);$dbC=new FixtureDb($port);
proof(count($dbA->get_results('SHOW TABLES',ARRAY_A))===0,'refusing nonempty database');
$a=new ParallelInspectionStore($dbA,'a/a.php');$b=new ParallelInspectionStore($dbB,'b/b.php');$duplicate=new ParallelInspectionStore($dbC,'a/a.php');
$tokenA=hash('sha256','a');$tokenB=hash('sha256','b');
proof($a->exclusive(function($store)use($b,$duplicate,$tokenA,$tokenB){
    proof($store->read()===null,'unexpected first job');$j=job('a/a.php',$tokenA);$store->write($j);$store->append($tokenA,1,[['path'=>'a.php']]);
    // A keeps its transaction and plugin claim while B commits through another connection.
    proof($duplicate->exclusive(function(){throw new RuntimeException('duplicate write entered');})==='busy','same plugin claim unprotected');
    proof($b->exclusive(function($other)use($tokenB){
        proof($other->read()===null,'B saw A job');$j=job('b/b.php',$tokenB);$other->write($j);
        proof($other->cleanup($tokenB),'B cleanup');$other->append($tokenB,1,[['path'=>'b.php']]);appendFinding($other,$j,'B only');return 'ready';
    })==='ready','independent B batch blocked');
    proof($store->next($tokenA,false)['entry']['path']==='a.php','B cleanup removed A work');appendFinding($store,$j,'A only');return 'ready';
})==='ready','A batch failed');
$reset=new ParallelInspectionStore($dbC);proof($reset->resetRatings()==='busy','active jobs failed to block explicit reset');
foreach([[$dbA,'a/a.php',$tokenA,'A only'],[$dbB,'b/b.php',$tokenB,'B only']] as [$db,$file,$token,$message]){
    $s=new ParallelInspectionStore($db,$file);
    proof($s->exclusive(function($store)use($file,$token,$message){
        $j=$store->read();proof($j['file']===$file&&$j['token']===$token&&$j['errors']===1,'job identity changed');
        proof($store->findings($token,'all',0,5)[0]['message']===$message,'report cross-contamination');
        $j['assessment']=QualityScore::finish($j,time());unset($j['quality']);$j['phase']='done';$j['state']='incomplete';$store->write($j);return 'incomplete';
    })==='incomplete','completed rating not saved');
}
$index=json_decode($dbA->get_var("SELECT payload FROM wp_fixture_uibms_wpi_inspect WHERE report_key='quality_index'"),true);
proof(isset($index[hash('sha256','a/a.php')],$index[hash('sha256','b/b.php')]),'concurrent ratings lost');
$again=new ParallelInspectionStore($dbA,'a/a.php');$new=hash('sha256','a2');
proof($again->exclusive(function($store)use($new){$old=$store->read();proof($old['state']==='incomplete','old A missing');$store->write(job('a/a.php',$new));while(!$store->cleanup($new)){}return 'ready';})==='ready','A replacement failed');
$other=new ParallelInspectionStore($dbB,'b/b.php');
proof($other->exclusive(function($store)use($tokenB){$store->read();proof($store->findings($tokenB,'all',0,5)[0]['message']==='B only','A replacement deleted B report');return 'incomplete';})==='incomplete','B report unavailable');
$again=new ParallelInspectionStore($dbA,'a/a.php');proof($again->exclusive(function($store){$j=$store->read();$j['state']='cancelled';$store->write($j);return 'cancelled';})==='cancelled','cancel failed');
proof((new ParallelInspectionStore($dbC))->resetRatings()==='reset','explicit site reset failed');
proof(!$dbC->get_var("SELECT COUNT(*) FROM wp_fixture_uibms_wpi_inspect_work"),'work remains');
proof((int)$dbC->get_var("SELECT COUNT(*) FROM wp_fixture_uibms_wpi_inspect_sessions")===1,'session rows remain');
proof(!$dbC->get_var("SELECT payload FROM wp_fixture_uibms_wpi_inspect WHERE report_key='quality_index'"),'saved rating remains');
echo "PASS: real MySQL independent concurrent transactions, duplicate-claim refusal, scoped work and reports, both scores retained, replacement isolation and guarded site reset.\n";

function expectStorage(callable $work,string $reason): void {
    try{$work();}catch(InspectionStorageFailure $e){proof($e->reason()===$reason,'wrong storage classification: '.$e->reason());return;}
    throw new RuntimeException('Expected storage failure was not raised');
}
function readyStore(FixtureDb $db,string $file): ParallelInspectionStore {return new ParallelInspectionStore($db,$file);}
$file='recovery/recovery.php';$token=hash('sha256','recovery');
proof(readyStore($dbA,$file)->exclusive(function($store)use($file,$token){
    $store->write(job($file,$token));$store->append($token,1,[['path'=>'initial.php']]);return 'ready';
})==='ready','recovery start');
$read=function(int $generation,int $rows)use($dbB,$file,$token){
    proof(readyStore($dbB,$file)->exclusive(function($store)use($generation,$rows,$token){
        $j=$store->read();proof($j['generation']===$generation&&$j['errors']===$rows,'committed cursor changed after connection loss');
        proof(count($store->findings($token,'all',0,5))===$rows,'uncommitted findings became visible');
        return 'ready';
    })==='ready','status read failed');
};
$add=function(string $message)use($dbA,$file){
    return readyStore($dbA,$file)->exclusive(function($store)use($message){appendFinding($store,$store->read(),$message);return 'ready';});
};
$read(0,0);
// A replayed mutation must not insert metadata outside its original transaction.
$dbA->reconnectOn('INSERT INTO `wp_fixture_uibms_wpi_inspect_work`');
expectStorage(function()use($dbA,$file,$token){readyStore($dbA,$file)->exclusive(function($store)use($token){$store->read();$store->append($token,1,[['path'=>'must-not-commit.php']]);return 'ready';});},'storage_retry');
proof((int)$dbB->get_var("SELECT COUNT(*) FROM wp_fixture_uibms_wpi_inspect_work")===1,'replayed work inserted without claim');
$dbA->reconnectOn('INSERT INTO `wp_fixture_uibms_wpi_inspect_sessions`');
expectStorage(function()use($add){$add('first');},'storage_retry');
$read(0,0);
proof($add('first')==='ready','failed to resume after guarded session replay');$read(1,1);
$dbA->reconnectOn('COMMIT');
expectStorage(function()use($add){$add('second');},'storage_retry');
$read(1,1);
proof($add('second')==='ready','failed to resume after lost commit');$read(2,2);
$dbA->reconnectOn('COMMIT',true);
expectStorage(function()use($add){$add('third');},'storage_retry');
$read(3,3);
$controller=new ProgressiveInspectionController(readyStore($dbA,$file),new ProgressivePortableWorker(),static function(){throw new RuntimeException('status must not resolve source');});
$dbA->reconnectOn('INSERT INTO `wp_fixture_uibms_wpi_inspect_sessions`');
$result=$controller->dispatch(1,1,'status',$file,'1.0',$token,3);
proof($result['code']==='storage_retry','controller failed to expose recoverable storage code');
$result=$controller->dispatch(1,1,'status',$file,'1.0',$token,3);
proof($result['code']==='ready'&&$result['job']['generation']===3,'status failed to reconcile committed generation');
expectStorage(function()use($dbA,$file){readyStore($dbA,$file)->exclusive(function($store){$j=$store->read();$GLOBALS['allowed']=false;$store->write($j);return 'ready';});},'storage_permission');
$GLOBALS['allowed']=true;
$read(3,3);
proof(InspectionStorageFailure::database('Lock wait timeout exceeded; try restarting transaction')->reason()==='storage_retry','lock wait not recoverable');
proof(InspectionStorageFailure::database('Deadlock found when trying to get lock')->reason()==='storage_retry','deadlock not recoverable');
proof(InspectionStorageFailure::database('Access denied for user')->reason()==='storage_database','permission SQL failure must not retry');
proof(InspectionStorageFailure::database('Table does not exist')->reason()==='storage_database','missing table must not retry');
$finish=function()use($dbA,$file,$token){return readyStore($dbA,$file)->exclusive(function($store)use($token){
    $j=$store->read();$rows=$store->findings($token,'all',0,5);
    proof(array_column($rows,'message')===['first','second','third'],'findings lost or duplicated after replay');
    $j['assessment']=QualityScore::finish($j,time());unset($j['quality']);$j['phase']='done';$j['state']='incomplete';$store->write($j);return 'incomplete';
});};
// Hold the shared score slot through another real connection until the
// finalization request gets a real InnoDB lock wait timeout.
$dbC->query('START TRANSACTION');
proof($dbC->query("INSERT INTO wp_fixture_uibms_wpi_inspect (report_key,payload,updated_at) VALUES ('quality_index','[]',NOW())")===1,'fixture score lock failed');
try{expectStorage($finish,'storage_retry');}finally{$dbC->query('ROLLBACK');}
$read(3,3);
$dbA->reconnectOn('COMMIT');
expectStorage($finish,'storage_retry');
$read(3,3);
proof(!$dbB->get_var("SELECT payload FROM wp_fixture_uibms_wpi_inspect WHERE report_key='quality_index'"),'uncommitted quality score became visible');
$dbA->reconnectOn('COMMIT',true);
expectStorage($finish,'storage_retry');
$controller=new ProgressiveInspectionController(readyStore($dbA,$file),new ProgressivePortableWorker(),static function(){throw new RuntimeException('status must not resolve source');});
$result=$controller->dispatch(1,1,'status',$file,'1.0',$token,3);
proof($result['code']==='incomplete','completed cursor was not recovered after final acknowledgement loss');
$result=$controller->dispatch(1,1,'page',$file,'1.0',$token,3);
proof($result['code']==='incomplete'&&count($result['report']['findings'])===3,'committed result could not be recovered');
$index=json_decode($dbB->get_var("SELECT payload FROM wp_fixture_uibms_wpi_inspect WHERE report_key='quality_index'"),true);
proof(count($index[hash('sha256',$file)])===1,'recovered score duplicated');
echo "PASS: real MySQL reconnect/replay, guarded mutations, lost commit and lost acknowledgement, committed findings and rating, transient/permanent classification.\n";
