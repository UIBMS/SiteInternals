<?php
/** Focused local regression proof; no target execution, network or site writes. */
require __DIR__ . '/inspector-scoring-proof.php';
require_once dirname(__DIR__) . '/site-internals/src/Inspector/class-inspectionreportfailure.php';
require_once dirname(__DIR__) . '/site-internals/src/Inspector/class-inspectionexport.php';

use UIBMS\WPInternals\Inspector\QualityRules;
use UIBMS\WPInternals\Inspector\QualityScore;
use UIBMS\WPInternals\Inspector\Source_Context;
use UIBMS\WPInternals\Inspector\PHP_Compatibility;
use UIBMS\WPInternals\Inspector\InspectionExport;
use UIBMS\WPInternals\Inspector\InspectionReportFailure;

foreach ( array(
    'return [true => 1, 1 => 2, false => 3, 0 => 4];' => 2,
    'RETURN [-1 => 1, -0x1 => 2, 0x10 => 3, 16 => 4];' => 2,
    'return [null => 1, "" => 2, 0b10 => 3, 02 => 4];' => 2,
) as $fixture => $expected ) {
    $facts = array();
    $rows = QualityRules::inspect( '<?php function fixture() { ' . $fixture . ' }', 'fixture.inc', $facts );
    verify_score( $expected === count( array_filter( $rows, static function ($r) { return 'UIBMS.PHP.DuplicateArrayKey' === $r['code']; } ) ), 'Literal keys: ' . $fixture );
}
$facts = array();
$rows = QualityRules::inspect( '<?php namespace Fixture; function wp_cache_set($a,$b,$c,$d) {} wp_cache_set("key", 1, "test", 60);', 'fixture.php', $facts );
verify_score( !in_array('UIBMS.Performance.CacheExpiry', array_column($rows,'code'), true), 'Local shadow is not a WP API' );
foreach ( array('PHP_VERSION_ID < 80300', 'version_compare(PHP_VERSION, "8.3", "<")') as $condition ) {
    $context = new Source_Context( '<?php if (' . $condition . ') {} else { json_validate($json); }' );
    $rows = UIBMS\WPInternals\Inspector\FindingAssessment::classify('<?php if (' . $condition . ') {} else { json_validate($json); }', PHP_Compatibility::inspect($context,'fixture.php',70400), $context);
    verify_score( count(array_filter($rows,static function($r){return 'php_version_guard' === ($r['basis'] ?? '');})) > 0, 'Valid else version guard: ' . $condition );
}
$r = result(array(),70400,array('php_files'=>3842,'php_discovered'=>3843));
verify_score(99 === $r['file_coverage'] && null === $r['score'] && !array_filter($r['marks'],static function($m){return null !== $m;}),'Incomplete scan cannot display full coverage or passing category');
$index = array();
$keys = array();
for ($i=0;$i<300;$i++) {
    $record = array_merge(result(),array('file'=>'fixture-'.$i.'/main.php'));
    $key = QualityScore::storage_key($record['file']);
    $keys[$key] = QualityScore::remember_history(array(),$record);
    $index = QualityScore::remember($index,$record);
}
verify_score(count($index)===300 && count($keys)===300,'300 distinct ratings retained, no global 256 cap');
try { QualityScore::history(reset($keys),'wrong.php'); throw new RuntimeException('Identity collision accepted'); } catch (RuntimeException $e) { verify_score($e->getMessage()==='Invalid Inspector rating history','Wrong exception'); }

$row = array('type'=>'warning','message'=>'=<script>alert(1)</script> | [x]','file'=>'fixture.php','code'=>'Fixture','line'=>1);
$line = json_encode($row) . "\n";
$meta = array('plugin'=>'fixture/fixture.php','errors'=>0,'warnings'=>1);
foreach (array('json','csv','html','markdown') as $format) {
    $handle = tmpfile(); fwrite($handle,$line); rewind($handle);
    $out=''; InspectionExport::stream($handle,strlen($line),$format,$meta,static function($part)use(&$out){$out.=$part;}); fclose($handle);
    if ($format==='json') { $decoded=json_decode($out,true); verify_score($decoded['export_complete']===true && $decoded['findings'][0]===$row,'JSON fidelity'); }
    elseif ($format==='csv') { verify_score(strpos($out,"'=<script>")!==false && strpos($out,'"complete"')!==false,'CSV safety and marker'); }
    else { verify_score(strpos($out,'<script>')===false && strpos($out,'Export complete.')!==false,'Escaped output, completion'); }
}
$handle=tmpfile();
$large=json_encode(array_merge($row,array('message'=>str_repeat('x',32768))))."\n";
$count=2100;
for($i=0;$i<$count;$i++) fwrite($handle,$large);
$bytes=ftell($handle); rewind($handle);
verify_score($bytes > 64*1024*1024,'Large retained fixture');
$emitted=0; $tail='';
InspectionExport::stream($handle,$bytes,'json',array('errors'=>0,'warnings'=>$count),static function($part)use(&$emitted,&$tail){$emitted+=strlen($part);$tail=$part;});
verify_score($emitted>64*1024*1024 && $tail==='],"export_complete":true}','Streaming export exceeds former browser limit');
rewind($handle); $tail='';
try { InspectionExport::stream($handle,$bytes-1,'json',array('errors'=>0,'warnings'=>$count),static function($part)use(&$tail){$tail=$part;}); throw new RuntimeException('Missing report accepted'); }
catch(InspectionReportFailure $e){verify_score(strpos($tail,'export_complete')===false,'No false successful completion');}
fclose($handle);
echo "PASS: scalar keys, local WordPress shadow, else guards, incomplete rating, 300 histories and >64 MiB retained export.\n";
