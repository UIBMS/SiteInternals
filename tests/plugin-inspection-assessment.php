<?php
if (!function_exists('wp_json_encode')) { function wp_json_encode($data, $options = 0, $depth = 512) { return json_encode($data, $options, $depth); } }
/** Local-only model 3.6 and private report contract regression. */
define('ABSPATH',dirname(__DIR__).'/wordpress-fixture/');
function wp_unslash($value){return stripslashes($value);}
require dirname(__DIR__).'/site-internals/src/Inspector/class-qualityscore.php';
require dirname(__DIR__).'/site-internals/src/Inspector/class-nativestandards.php';
require dirname(__DIR__).'/site-internals/src/Inspector/class-inspectionfindingfiles.php';
use UIBMS\WPInternals\Inspector\{FindingAssessment as F,QualityScore as Q,InspectionFindingFiles,InspectionScratch};
function check($condition,string $message):void{if(!$condition)throw new RuntimeException($message);}
function observation(int $line,string $code,string $type='error',string $profile='wpcs',int $column=20):array
{return ['file'=>'fixture.php','line'=>$line,'column'=>$column,'code'=>$code,'type'=>$type,'severity'=>5,'message'=>'Static observation','profiles'=>[$profile]];}
$source=<<<'SRC'
<?php
// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- Digest input only, never deserialized.
$digest = hash('sha256', serialize($data));
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- This is a claimed exception, not evidence.
echo $_GET['unsafe']; echo $_GET['other'];
$text = '// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fake annotation inside a string';
echo $_GET['unsafe'];
// phpcs:disable
echo $_GET['unsafe'];
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only request parameters, verify context.
$id = $_GET['id'];
// phpcs:enable WordPress.Security.NonceVerification.Recommended
$id = $_GET['id'];
// phpcs:set WordPress.Security.EscapeOutput customEscapingFunctions[] unsafe
echo $_GET['unsafe'];
SRC;
$escape='WordPress.Security.EscapeOutput.OutputNotEscaped';
$rows=F::classify($source,[observation(3,'WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize','warning','wpcs',26),
    observation(5,$escape,'error','wpcs',6),observation(5,$escape,'warning','plugin_check',6),observation(5,$escape,'error','wpcs',28),
    observation(7,$escape),observation(9,$escape),observation(11,'WordPress.Security.NonceVerification.Recommended','warning'),
    observation(13,'WordPress.Security.NonceVerification.Recommended','warning'),observation(15,$escape)]);
check(count($rows)===8,'same-profile distinct observations must survive');
check($rows[0]['status']==='exception'&&$rows[0]['level']==='informational','narrow digest proof failed');
check($rows[1]['status']==='review'&&$rows[1]['documented']&&count($rows[1]['evidence'])===2,'comment trusted or duplicate lost');
check(!$rows[3]['documented']&&!$rows[4]['documented']&&$rows[5]['documented']&&!$rows[6]['documented']&&!$rows[7]['documented'],'annotation syntax/scope');
$job=['file'=>'fixture.php','version'=>'1','php_files'=>1,'php_discovered'=>1,'skipped'=>0,'unsafe'=>0,'errors'=>0,'warnings'=>0,'php_minimum'=>70400];
$facts=['unknown'=>0,'syntax'=>false,'lines'=>15,'security'=>true,'performance'=>false,'compatibility_checked'=>true];
Q::collect($job,$facts,$rows,'fixture.php',hash('sha256',$source));
$a=Q::finish($job,100);
check($a['score']>=90&&$a['score']<100&&$a['provisional']&&!$a['score_is_upper_bound']&&$a['review'],'unresolved high security review deducts without arbitrary C cap');
check($a['coverage']===57&&$a['file_coverage']===100&&$a['marks']['compatibility']===100&&$a['duplicates']===1,'coverage or duplicate totals');
// Confirmed security findings have stricter caps than unresolved observations.
$confirmed=$rows[1];$confirmed['status']='confirmed';$confirmed['level']='high';
++$job['php_files'];++$job['php_discovered'];Q::collect($job,$facts,[$confirmed],'second.php',hash('sha256','second'));
$a=Q::finish($job,100);check($a['score']===69&&$a['grade']==='D'&&$a['cap']===69,'high security cap');
$confirmed['level']='critical';++$job['php_files'];++$job['php_discovered'];Q::collect($job,$facts,[$confirmed],'third.php',hash('sha256','third'));
$a=Q::finish($job,100);check($a['score']===39&&$a['grade']==='F'&&$a['cap']===39,'critical security cap');
$broken=$job;$broken['quality']['syntax']=1;check(Q::finish($broken,100)['score']===null,'parser rejection must withhold overall grade');
$criticalReview=$rows[1];$criticalReview['level']='critical';
$pending=$job;Q::collect($pending,$facts,[$criticalReview],'fourth.php',hash('sha256','fourth'));
check(Q::finish($pending,100)['score']===null&&Q::finish($pending,100)['critical_review'],'critical review must withhold overall grade');
// Review deductions are capped by category, justified exceptions do not count.
$actual=['file'=>'roxy/roxy.php','version'=>'1.0.6','php_files'=>1,'php_discovered'=>1,'php_minimum'=>70400,'skipped'=>0,'unsafe'=>0,'errors'=>30,'warnings'=>125];
$observations=[];
foreach([['security','high',30],['security','moderate',17],['performance','low',99],['wordpress','low',5]] as $set){
    [$category,$level,$n]=$set;for($i=0;$i<$n;$i++)$observations[]=array_replace($rows[1],['category'=>$category,'level'=>$level,'status'=>'review']);
}
for($i=0;$i<4;$i++)$observations[]=array_replace($rows[0],['category'=>'wordpress']);
Q::collect($actual,$facts,$observations,'fixture.php',hash('sha256','fixture'));
$mark=Q::finish($actual,100);
check($mark['score']>=80&&$mark['score']<100&&$mark['marks']['security']>=70&&$mark['marks']['wordpress']>=97&&$mark['marks']['performance']>=70&&$mark['marks']['maintainability']===100&&$mark['marks']['conventions']===100&&$mark['marks']['compatibility']===100,'review deductions, diminishing returns, category cap and rounding');
$low=['file'=>'low.php','version'=>'1','php_files'=>1,'skipped'=>0,'unsafe'=>0,'php_minimum'=>70400];
Q::collect($low,$facts,[array_replace($rows[1],['category'=>'conventions','level'=>'low','status'=>'review'])],'low.php',hash('sha256','low'));
check(Q::finish($low,100)['score']===99,'even a half-point review must not round to 100');
// New indexes: no SQL findings, exact filter pages and interrupted append recovery.
$root=InspectionScratch::directory(str_replace('\\','/',realpath(sys_get_temp_dir())).'/wpi-assessment-proof-'.bin2hex(random_bytes(8)));$token=hash('sha256','advanced-report');
$j=['errors'=>0,'warnings'=>0,'report_bytes'=>0,'filter_counts'=>F::counts()];
$spool=new InspectionFindingFiles($root,$token,$j);$spool->append($rows);
foreach($rows as $row){++$j[$row['type']==='error'?'errors':'warnings'];foreach(array_slice(F::row_filters($row),2) as $filter)++$j['filter_counts'][$filter];}
$j['report_bytes']=$spool->checkpoint($j['errors'],$j['warnings'],$j['filter_counts']);$spool->close();
$spool=new InspectionFindingFiles($root,$token,$j);
check(count($spool->page('status_review',0,50))===7&&count($spool->page('status_exception',0,5))===1,'status filtering');
check(count($spool->page('category_security',0,50))===7,'category filtering');
check(count($spool->page('severity_informational',0,5))===1,'severity filtering');
$spool->close();$spool=new InspectionFindingFiles($root,$token,$j);$spool->append([$rows[0]]);$spool->close();
$spool=new InspectionFindingFiles($root,$token,$j);check(count($spool->page('status_exception',0,5))===1,'uncommitted index tail visible');$spool->close();
check(!InspectionFindingFiles::cleanup($root,str_repeat('0',64))&&InspectionFindingFiles::cleanup($root,str_repeat('0',64)),'cleanup');
echo "PASS: exception proof, forged/broad/scoped annotations, cross-profile grouping, coverage, provisional rating, caps and private filter indexes.\n";
