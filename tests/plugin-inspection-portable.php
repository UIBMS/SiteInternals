<?php
if (!function_exists('wp_json_encode')) { function wp_json_encode($data, $options = 0, $depth = 512) { return json_encode($data, $options, $depth); } }
// Synthetic disposable local source only, no WordPress runtime or CI.
define('ABSPATH',__DIR__.'/');
require __DIR__.'/../site-internals/src/Inspector/class-inspectioncontroller.php';
require __DIR__.'/legacy-inspector/PortableInspectionWorker.php';
use UIBMS\WPInternals\Inspector\{InspectionController,PortableInspectionWorker,InspectionWorkerFailure};
$n=0;function yes($x,$label){global $n;++$n;if(!$x)throw new RuntimeException($label);}
function fails(callable $fn,$reason){try{$fn();}catch(InspectionWorkerFailure $e){yes($e->reason()===$reason,'reason '.$e->reason().' expected '.$reason);return;}throw new RuntimeException('Unexpected success: '.$reason);}
$root=sys_get_temp_dir().'/si-pci051-'.bin2hex(random_bytes(6));mkdir($root,0700);mkdir($root.'/a');
$target=array('file'=>'a/a.php','version'=>'1.2','root'=>$root);
$main=<<<'SRC'
<?php
/**
 * Plugin Name: Fixture
 * Version: 1.2
 */
var_dump('example');
eval('throw new RuntimeException("Never execute source")');
echo $_GET['example'];
json_encode(array());
mysqli_query(null, 'some query');
class Synthetic {function var_dump(){}}
$x->var_dump(); Synthetic::var_dump(); \Example\var_dump();
function &print_r(){return $x;}
$str = 'var_dump() eval()';
// var_dump(); 
\print_r('example');
SRC;
try{
 file_put_contents($root.'/a/a.php',$main);
 file_put_contents($root.'/a/.phpcs.xml','<ruleset><autoload>never-run.php</autoload></ruleset>');
 file_put_contents($root.'/a/never-run.php','<?php throw new RuntimeException("Never include this file");');
 $w=new PortableInspectionWorker();$l=InspectionController::limits();
 yes($w->available(),'portable availability without CLI process functions');
 $s=$w->snapshot($target,$l);yes($s['files']===3,'manifest count');
 $r=$w->inspect($target,'portable',$s,$l);
 yes($r['php_files']===2&&$r['complete']===false&&!$r['truncated'],'explicit limited result');
 yes($r['after_digest']===$s['digest'],'digest');
 yes(count($r['findings'])===6,'exact six selected fixture findings: '.json_encode($r['findings']));
 $codes=array_column($r['findings'],'code');yes(in_array('Portable.Generic.PHP.ForbiddenFunctions.Found',$codes,true),'eval rule');
 yes(in_array('Portable.SiteInternals.DirectRequestOutputReview',$codes,true),'direct output review');
 yes(count(array_filter($codes,function($v){return strpos($v,'DevelopmentFunctions')!==false;}))===2,'no method, class, comment or string findings');
 yes(file_get_contents($root.'/a/a.php')===$main,'source unchanged');
 file_put_contents($root.'/a/a.php',$main."\n// changed");
 fails(function()use($w,$target,$s,$l){$w->inspect($target,'portable',$s,$l);},'stale');file_put_contents($root.'/a/a.php',$main);
 file_put_contents($root.'/a/large.php','<?php /*'.str_repeat('x',132000).'*/');
 $s=$w->snapshot($target,$l);$r=$w->inspect($target,'portable',$s,$l);
 yes(in_array('PHP.files_over_128KiB',$r['not_evaluated'],true)&&$r['php_files']===2,'large source excluded explicitly');unlink($root.'/a/large.php');
 symlink($root.'/a/a.php',$root.'/a/link.php');fails(function()use($w,$target,$l){$w->snapshot($target,$l);},'unsupported');unlink($root.'/a/link.php');
 link($root.'/a/a.php',$root.'/a/link.php');fails(function()use($w,$target,$l){$w->snapshot($target,$l);},'unsupported');unlink($root.'/a/link.php');
 file_put_contents($root.'/a/other.php',"<?php\n/*\nPlugin Name: Second\nVersion: 1.2\n*/");
 fails(function()use($w,$target,$l){$w->snapshot($target,$l);},'stale');unlink($root.'/a/other.php');
 $limits=$l;$limits['findings']=2;$s=$w->snapshot($target,$limits);$r=$w->inspect($target,'portable',$s,$limits);
 yes(count($r['findings'])===2&&$r['truncated']===true,'finding cap');
 $limits=$l;$limits['files']=1;fails(function()use($w,$target,$limits){$w->snapshot($target,$limits);},'limited');
 echo "$n portable source-as-data checks passed\n";
}finally{foreach(scandir($root.'/a') as $f)if($f!=='.'&&$f!=='..')unlink($root.'/a/'.$f);rmdir($root.'/a');rmdir($root);}

