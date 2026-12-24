<?php
if (!function_exists('wp_json_encode')) { function wp_json_encode($data, $options = 0, $depth = 512) { return json_encode($data, $options, $depth); } }
// Standalone local contract fixture; no real plugin scan, DB or CI.
define('ABSPATH',__DIR__.'/');
require __DIR__.'/../site-internals/src/Inspector/class-inspectioncontroller.php';
use UIBMS\WPInternals\Inspector\{InspectionController,InspectionJobStore,InspectionWorker,UnavailableWorker};
final class Store implements InspectionJobStore {
 public $job; public $busy=false; public $calls=0; public $fail=false;
 public function exclusive(callable $work): string {++$this->calls;return $this->busy?'busy':$work();}
 public function read(): ?array{return $this->job;}
 public function write(array $job): void {if($this->fail)throw new RuntimeException();$this->job=$job;}
}
final class Worker implements InspectionWorker {
 public $digest; public $after; public $omit=array(); public $findings=array(); public $calls=0;
 public function __construct(){$this->digest=$this->after=str_repeat('a',64);}
 public function available(): bool{return true;}
 public function snapshot(array $target,array $limits): array{return ['digest'=>$this->digest,'files'=>1,'bytes'=>123];}
 public function inspect(array $target,string $profile,array $manifest,array $limits): array{++$this->calls;return $this->snapshot($target,$limits)+['after_digest'=>$this->after,'php_files'=>1,'findings'=>$this->findings,'not_evaluated'=>$this->omit,'complete'=>true,'truncated'=>false];}
}
$n=0; function check($actual,$expected){global $n;++$n;if($actual!==$expected)throw new RuntimeException('check '.$n.': '.var_export($actual,true).' expected '.var_export($expected,true));}
$store=new Store();$w=new Worker();$now=1000;$exists=true;
$resolve=function($f,$v)use(&$exists){return $exists?['file'=>$f,'version'=>$v]:null;};
$clock=function()use(&$now){return $now;};
$ctrl=new InspectionController($store,$w,$resolve,$clock);
$off=new InspectionController($store,new UnavailableWorker(),$resolve,$clock);
check($off->dispatch(1,1,'start','p/p.php','1.0','wpcs')['code'],'unavailable');check($store->calls,0);
$run=function($op,$token='', $actor=1,$site=1,$file='p/p.php',$version='1.0',$profile='wpcs')use($ctrl){return $ctrl->dispatch($actor,$site,$op,$file,$version,$profile,$token);};
check($run('start','',1,1,'../p.php')['code'],'restricted');
check($run('start','',1,1,'p/p.php','1.0','arbitrary')['code'],'restricted');
$job=$run('start');check($job['code'],'ready');$token=$job['job']['token'];check(strlen($token),64);
check($run('start')['code'],'busy');
check($run('status',$token,2)['code'],'restricted');
check($run('status',$token,1,2)['code'],'restricted');
check($run('status',$token,1,1,'p/p.php','2.0')['code'],'restricted');
check($run('status',$token,1,1,'p/p.php','1.0','plugin_check')['code'],'restricted');
check($run('status',str_repeat('b',64))['code'],'restricted');
check($run('status',$token)['code'],'ready');
$store->busy=true;check($run('advance',$token)['code'],'busy');$store->busy=false;check($w->calls,0);
$w->findings=[['file'=>'p.php','line'=>1,'column'=>2,'code'=>'WordPress.Security.Example','type'=>'warning','severity'=>5,'message'=>'Example finding']];
$result=$run('advance',$token);check($result['code'],'complete');check($result['report']['warnings'],1);check($result['report']['findings'],$w->findings);check(isset($store->job['report']),false);
check($run('advance',$token)['code'],'restricted');check($w->calls,1);
$token=$run('start')['job']['token'];$w->after=str_repeat('b',64);check($run('advance',$token)['code'],'stale');$w->after=$w->digest;
$token=$run('start')['job']['token'];$exists=false;check($run('advance',$token)['code'],'stale');$exists=true;
$token=$run('start')['job']['token'];$w->omit=['WordPress.Excluded'];$r=$run('advance',$token);check($r['code'],'incomplete');check($r['report']['complete'],false);$w->omit=[];
$token=$run('start')['job']['token'];$w->findings[0]['file']='/absolute.php';check($run('advance',$token)['code'],'failed');$w->findings=[];
$token=$run('start')['job']['token'];$w->findings=array_fill(0,2001,[]);check($run('advance',$token)['code'],'failed');$w->findings=[];
$token=$run('start')['job']['token'];check($run('cancel',$token)['code'],'cancelled');check($run('advance',$token)['code'],'restricted');
$token=$run('start')['job']['token'];$now+=900;check($run('status',$token)['code'],'expired');
$token=$run('start')['job']['token'];$store->fail=true;check($run('advance',$token)['code'],'restricted');$store->fail=false;
$store->job=['corrupt'=>true];check($run('start')['code'],'restricted');
echo "$n local controller checks passed\n";
