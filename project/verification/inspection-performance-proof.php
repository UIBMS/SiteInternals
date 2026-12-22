<?php
/** Disposable PHP-only proof; no WordPress server, live plugin or CI. */
define('ABSPATH',dirname(__DIR__,2).'/site-internals/');
function wp_unslash($value){return stripslashes($value);}
require dirname(__DIR__,2).'/site-internals/src/Inspector/InspectionController.php';
require dirname(__DIR__,2).'/site-internals/src/Inspector/ProgressiveInspectionController.php';
use UIBMS\WPInternals\Inspector\{InspectionScratch,InspectionFindingFiles,NativeStandards,NativeProgressiveStore,FindingAssessment};
function requireProof($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
$scope=$argv[1]??hash('sha256','disposable-performance-proof');
$root=InspectionScratch::root($scope);
$mode=$argv[2]??'report';
if($mode==='library'){
    $start=microtime(true);
    NativeStandards::prepare();
    $elapsed=microtime(true)-$start;
    $code="<?php\nfunction fixture( \$x ) {\n echo \$_GET['x'];  \n\n}\n";
    $rows=NativeStandards::inspect($code,'fixture.php');
    requireProof((bool)preg_grep('/^WordPress\.Security\./',array_column($rows,'code')),'security checks retained');
    foreach($rows as $row)foreach(NativeStandards::COSMETIC as $rule)
        requireProof(strpos($row['code'],$rule.'.')!==0,'cosmetic rule executed');
    echo 'Verified bundled library setup '.round($elapsed,3).'s; '.count($rows)." findings\n";exit;
}
if($mode==='reject'){
    try{NativeStandards::prepare();}catch(Throwable $e){echo "Modified library rejected before loading.\n";exit;}
    throw new RuntimeException('Modified bundled library was accepted');
}
$token=hash('sha256','report-test');
$job=['token'=>$token,'schema'=>6,'errors'=>0,'warnings'=>0,'report_bytes'=>0];
$rows=[];
for($i=0;$i<5000;$i++)$rows[]=['type'=>$i%2?'error':'warning','file'=>'a.php','code'=>'Fixture.Rule','line'=>$i+1,'message'=>'Evidence '.$i];
$start=microtime(true);
$s=new InspectionFindingFiles($root,$token,$job);
$s->append($rows);$job['report_bytes']=$s->checkpoint(2500,2500);$job['errors']=$job['warnings']=2500;
requireProof($s->page('all',4995,5)[4]['line']===5000,'all page');
requireProof($s->page('warning',2495,5)[4]['line']===4999,'warning page');
requireProof($s->page('error',2495,5)[4]['line']===5000,'error page');
$s->close();
echo '5000 findings appended and indexed in '.round(microtime(true)-$start,3)."s\n";
// Simulate a process interrupted after appending but before publishing its DB cursor.
$s=new InspectionFindingFiles($root,$token,$job);$s->append([$rows[0]]);$s->close();
$s=new InspectionFindingFiles($root,$token,$job);
requireProof(count($s->page('all',4999,5))===1,'uncommitted tail invisible');$s->close();
$s=new InspectionFindingFiles($root,$token,$job);$s->append([$rows[1]]);$job['report_bytes']=$s->checkpoint(2501,2500);$s->close();
$job['errors']=2501;
$s=new InspectionFindingFiles($root,$token,$job);
requireProof($s->page('all',5000,5)[0]['type']==='error','recovery truncated old tail');
requireProof($s->page('error',2500,5)[0]['type']==='error','recovery index');
$s->close();
// A committed report whose storage was lost must fail closed.
$p=$root.'/report-'.$token.'/rows';$h=fopen($p,'r+b');ftruncate($h,1);fclose($h);
$s=new InspectionFindingFiles($root,$token,$job);
try{$s->page('all',0,5);throw new LogicException('missing committed data accepted');}catch(RuntimeException $e){}
$s->close();
requireProof(!InspectionFindingFiles::cleanup($root,str_repeat('0',64))&&InspectionFindingFiles::cleanup($root,str_repeat('0',64)),'cleanup');
echo "Private report pagination, recovery, missing-data rejection and cleanup passed.\n";

define('DB_NAME','fixture');
function wp_salt($scheme){return 'fixture-only-not-a-real-secret';}
function get_current_blog_id(){return 1;}
$db=new class {public $prefix='wp_fixture_';public function query($sql){throw new LogicException('Finding written to SQL');}};
$native=new NativeProgressiveStore($db);
$ref=new ReflectionClass($native);
foreach(['root'=>$root,'job'=>['schema'=>\UIBMS\WPInternals\Inspector\ProgressiveInspectionController::SCHEMA,'token'=>$token,'report_bytes'=>0,'errors'=>0,'warnings'=>0,'filter_counts'=>FindingAssessment::counts()]] as $key=>$value){
    $property=$ref->getProperty($key);$property->setAccessible(true);$property->setValue($native,$value);
}
$classified=array_map(static function($r){return $r+['category'=>'security','status'=>'review','level'=>'high'];},[$rows[0],$rows[1]]);
$native->append($token,2,$classified);
$counts=FindingAssessment::counts();$counts['category_security']=$counts['status_review']=$counts['severity_high']=2;
$property=$ref->getProperty('spool');$property->setAccessible(true);$spool=$property->getValue($native);
requireProof($spool->checkpoint(1,1,$counts)>0&&count($native->findings($token,'all',0,5))===2,'native file dispatch failed');
$spool->close();
InspectionFindingFiles::cleanup($root,str_repeat('0',64));
echo "Native store dispatch writes findings to files without SQL.\n";

use UIBMS\WPInternals\Inspector\InspectionAnalysisCache;
$cache=new InspectionAnalysisCache($root,'fixture-cache-key');
$key=InspectionAnalysisCache::key('fixture/fixture.php','a.php',hash('sha256','source-a'));
$cacheRow=['type'=>'error','file'=>'a.php','code'=>'Fixture.Rule','line'=>1,'column'=>1,'severity'=>5,'message'=>'Evidence','profiles'=>['wpcs']];
$cacheRow=FindingAssessment::classify('<?php echo 1;',[$cacheRow])[0];
$facts=['lines'=>1,'unknown'=>0,'syntax'=>false,'security'=>false,'performance'=>false];
$cache->put($key,$facts,[$cacheRow]);
requireProof($cache->get($key,'a.php')===['facts'=>$facts,'rows'=>[$cacheRow]],'cache hit');
requireProof($cache->get(InspectionAnalysisCache::key('fixture/fixture.php','a.php',hash('sha256','source-b')),'a.php')===null,'modified code cache hit');
requireProof($cache->get($key,'b.php')===null,'different path cache hit');
$slot=$root.'/analysis-cache/'.substr($key,0,3).'.json';
file_put_contents($slot,'altered');requireProof($cache->get($key,'a.php')===null,'unauthenticated analysis accepted');
$cache->put($key,$facts,[$cacheRow]);touch($slot,time()-InspectionAnalysisCache::TTL-10);
requireProof($cache->prune()&&!file_exists($slot),'expired cache not cleaned');
echo "Authenticated incremental cache, content/path invalidation and expiry cleanup passed.\n";
