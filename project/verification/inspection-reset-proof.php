<?php
/** Disposable PHP-only safety proof with isolated fake database and real private scratch files. */
define('ABSPATH',dirname(__DIR__,2).'/site-internals/');
function wp_unslash($value){return stripslashes($value);}
define('DB_NAME','fixture-'.bin2hex(random_bytes(6)));
define('ARRAY_A','ARRAY_A');
function get_current_blog_id(){return 1;}
function current_user_can($permission){return $GLOBALS['allowed'];}
function is_multisite(){return false;}
function wp_salt($scheme){return 'local-reset-proof';}
require dirname(__DIR__,2).'/site-internals/src/Inspector/InspectionController.php';
require dirname(__DIR__,2).'/site-internals/src/Inspector/ProgressiveInspectionController.php';
use UIBMS\WPInternals\Inspector\{NativeProgressiveStore,ProgressiveInspectionController,ProgressivePortableWorker,InspectionScratch,InspectionAnalysisCache};
function proof($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
class ResetDb {
    public $prefix='wp_fixture_',$last_error='',$slots=[],$rows=2,$locked=false,$forcedBusy=false,$deleted=[], $transaction=null;
    private $args=[];
    public function suppress_errors($flag){return false;}
    public function get_charset_collate(){return '';}
    public function esc_like($s){return $s;}
    public function prepare($sql,...$args){$this->args[$sql]=$args;return $sql;}
    public function get_var($sql){
        $a=$this->args[$sql]??[];
        if(strpos($sql,'GET_LOCK')!==false){if($this->forcedBusy)return '0';$this->locked=true;return '1';}
        if(strpos($sql,'RELEASE_LOCK')!==false){$this->locked=false;return '1';}
        if(strpos($sql,'IS_USED_LOCK')!==false)return $this->locked?'1':'0';
        if(strpos($sql,'SELECT payload')===0)return $this->slots[$a[0]]??null;
        if(strpos($sql,'SELECT SHA2')===0)return isset($this->slots[$a[0]])?hash('sha256',$this->slots[$a[0]]):null;
        if(strpos($sql,'SELECT report_key')===0)return isset($this->slots[$a[0]])?$a[0]:null;
        if(strpos($sql,'SELECT COUNT(*) FROM')===0)return count($this->slots);
        throw new LogicException('Unexpected scalar: '.$sql);
    }
    public function get_results($sql,$type){
        $a=$this->args[$sql]??[];
        $work=strpos($sql,'uibms_wpi_inspect_rows')!==false||($a[0]??null)===$this->prefix.'uibms_wpi_inspect_rows';
        if(strpos($sql,'SHOW TABLE STATUS')===0)return [['Name'=>$a[0],'Engine'=>'InnoDB']];
        if(strpos($sql,'SHOW COLUMNS')===0){
            $fields=$work?['row_id','job_token','kind','state','severity','payload']:['report_key','payload','updated_at'];
            $types=$work?['bigint unsigned','char(64)','tinyint unsigned','tinyint unsigned','tinyint unsigned','mediumtext']:['varchar(32)','mediumtext','datetime'];
            return array_map(static function($f,$t){return ['Field'=>$f,'Type'=>$t,'Null'=>'NO'];},$fields,$types);
        }
        if(strpos($sql,'SHOW INDEX')===0){
            $keys=$work?['PRIMARY'=>['row_id'],'job_work'=>['job_token','kind','state','row_id'],'job_findings'=>['job_token','kind','severity','row_id'],'job_entry'=>['job_token','kind','row_id']]:['PRIMARY'=>['report_key']];
            $out=[];foreach($keys as $k=>$cols)foreach($cols as $i=>$c)$out[]=['Key_name'=>$k,'Column_name'=>$c,'Seq_in_index'=>$i+1,'Non_unique'=>$k==='PRIMARY'?0:1];
            return $out;
        }
        if(strpos($sql,'SELECT report_key')===0)return array_map(static function($k){return ['report_key'=>$k];},array_keys($this->slots));
        throw new LogicException('Unexpected rows: '.$sql);
    }
    public function query($sql){
        $a=$this->args[$sql]??[];
        if(!$this->locked)throw new LogicException('Write without claim');
        if(strpos($sql,'CREATE TABLE IF NOT EXISTS')===0)return 0;
        if($sql==='START TRANSACTION'){$this->transaction=[$this->slots,$this->rows];return 0;}
        if($sql==='COMMIT'){$this->transaction=null;return 0;}
        if($sql==='ROLLBACK'){if($this->transaction)[$this->slots,$this->rows]=$this->transaction;$this->transaction=null;return 0;}
        if(strpos($sql,'INSERT INTO')===0&&strpos($sql,'uibms_wpi_inspect`')!==false){proof(in_array($a[0],['inspection_job','quality_index'],true),'unexpected slot');$this->slots[$a[0]]=$a[1];return 1;}
        if(strpos($sql,'DELETE FROM')===0&&strpos($sql,'uibms_wpi_inspect_rows`')!==false){proof(strpos($sql,'IS_USED_LOCK')!==false,'unguarded work deletion');$n=$this->rows;$this->rows=0;$this->deleted[]='work';return $n;}
        if(strpos($sql,'DELETE FROM')===0&&strpos($sql,'uibms_wpi_inspect`')!==false){proof($a[0]==='inspection_job'&&$a[1]==='quality_index'&&strpos($sql,'IS_USED_LOCK')!==false,'unsafe slot deletion');$this->slots=[];$this->deleted[]='slots';return 2;}
        throw new LogicException('Unexpected mutation: '.$sql);
    }
}
$allowed=true;$db=new ResetDb();$job=['schema'=>7,'state'=>'ready','expires'=>time()+60];$db->slots=['inspection_job'=>json_encode($job),'quality_index'=>json_encode(['old'=>[['grade'=>'A+']]])];
$store=new NativeProgressiveStore($db);
proof($store->resetRatings()==='busy'&&count($db->slots)===2&&$db->rows===2&&!$db->deleted,'active claim mutated');
$allowed=false;proof($store->resetRatings()==='restricted'&&count($db->slots)===2,'unauthorized reset');$allowed=true;
$db->forcedBusy=true;proof($store->resetRatings()==='busy'&&!$db->deleted,'concurrent lock bypassed');$db->forcedBusy=false;
$job['expires']=time()-1;$db->slots['inspection_job']=json_encode($job);
$rootMethod=new ReflectionMethod(NativeProgressiveStore::class,'root');$rootMethod->setAccessible(true);$root=$rootMethod->invoke($store);$cache=$store->analysisCache();$key=hash('sha256','cache');$cache->put($key,['lines'=>1,'unknown'=>0,'syntax'=>false,'security'=>false,'performance'=>false],[]);
$report=$root.'/report-'.hash('sha256','report');InspectionScratch::directory($report);$h=InspectionScratch::open($report.'/rows',true);fwrite($h,"fixture");fclose($h);
$other=$root.'/sentinel';$h=InspectionScratch::open($other,true);fwrite($h,'untouched');fclose($h);
$bad=$root.'/analysis-cache/000.json';$linked=@symlink($other,$bad);
if(!$linked){$linked=@link($other,$bad);}
$directoryFixture=!$linked&&DIRECTORY_SEPARATOR==='\\';
if($directoryFixture)proof(mkdir($bad,0700),'cannot create unsafe directory fixture');
else proof($linked,'cannot create unsafe link fixture');
proof($store->resetRatings()==='partial','unsafe cache entry did not fail closed');
proof(json_decode($db->slots['inspection_job'],true)['state']==='reset_pending'&&json_decode($db->slots['quality_index'],true)===[],'reset marker not retained');
proof(file_get_contents($other)==='untouched'&&(is_link($bad)||lstat($bad)['nlink']>1||($directoryFixture&&is_dir($bad)))&&$db->rows===0,'unsafe path touched');
$controller=new ProgressiveInspectionController(new NativeProgressiveStore($db),new ProgressivePortableWorker(),static function(){throw new LogicException('pending reset resolved source');});
proof($controller->dispatch(1,1,'start','fixture/fixture.php','1')['code']==='reset_pending','new scan allowed during pending reset');
if($directoryFixture)rmdir($bad);else unlink($bad);
proof((new NativeProgressiveStore($db))->resetRatings()==='reset'&&$db->slots===[]&&$db->rows===0,'retry did not reset slots');
proof(!is_dir($report)&&$cache->get($key,'fixture.php')===null&&file_get_contents($other)==='untouched','reset scope or cache');
unlink($other);rmdir($root.'/analysis-cache');rmdir($root);
echo "PASS: active/concurrent/unauthorized reset refusal, committed reset marker, unsafe entry refusal (".($directoryFixture?'directory; link permission unavailable':'link')."), retry, scoped reports, cache and rating deletion.\n";
