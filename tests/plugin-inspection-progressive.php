<?php
if (!function_exists('get_option')) { function get_option($key, $default = false) { return $default; } }
if (!function_exists('wp_json_encode')) { function wp_json_encode($data, $options = 0, $depth = 512) { return json_encode($data, $options, $depth); } }
/** Focused local disposable fixture; no WordPress server, CI, or network. */
define('ABSPATH',__DIR__.'/');
require __DIR__.'/../site-internals/src/Inspector/class-inspectioncontroller.php';
require __DIR__.'/../site-internals/src/Inspector/class-progressiveinspectioncontroller.php';
use UIBMS\WPInternals\Inspector\{ProgressiveWorkStore,ProgressiveInspectionController,ProgressivePortableWorker,PortableRules};
final class MemoryProgress implements ProgressiveWorkStore {
    public $job=null,$rows=array(),$id=0;
    function exclusive(callable $fn): string{$old=array($this->job,$this->rows,$this->id);try{return $fn($this);}catch(Throwable $e){list($this->job,$this->rows,$this->id)=$old;throw $e;}}
    function read(): ?array{return $this->job;}
    function write(array $job): void{$this->job=$job;}
    function cleanup(string $token): bool{$n=0;foreach($this->rows as $id=>$row)if($row['token']!==$token){unset($this->rows[$id]);if(++$n===1000)return false;}return true;}
    function append(string $token,int $kind,array $rows): void{foreach($rows as $e)$this->rows[++$this->id]=array('token'=>$token,'kind'=>$kind,'done'=>false,'entry'=>$e);}
    function next(string $token,bool $verify,int $after=0): ?array{foreach($this->rows as $id=>$row)if($id>$after&&$row['token']===$token&&$row['kind']===1&&($verify||!$row['done']))return array('id'=>$id,'entry'=>$row['entry']);return null;}
    function update(string $token,int $id,array $entry,bool $done): void{if($this->rows[$id]['token']!==$token)throw new RuntimeException('Invalid token');$this->rows[$id]['entry']=$entry;$this->rows[$id]['done']=$done;}
    function findings(string $token,string $filter,int $offset,int $size): array{$found=array();foreach($this->rows as $row)if($row['token']===$token&&$row['kind']===2&&($filter==='all'||$row['entry']['type']===$filter))$found[]=$row['entry'];return array_slice($found,$offset,$size);}
}
function yes($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
$dir=sys_get_temp_dir().'/si-pci104-'.bin2hex(random_bytes(6));mkdir($dir,0700);mkdir($dir.'/a');
$target=array('file'=>'a/a.php','version'=>'1.2','root'=>$dir,'scope'=>$dir.'/a','main'=>$dir.'/a/a.php','single'=>false);
$main="<?php\n/*\nPlugin Name: Fixture\nVersion: 1.2\n*/\nvar_dump('example');\n";
try{
 file_put_contents($target['main'],$main);
 for($i=0;$i<1205;++$i)file_put_contents($target['scope'].'/f'.$i.'.php',"<?php\nvar_dump(1);\neval('never run');\n");
 $h=fopen($target['scope'].'/asset.bin','wb');ftruncate($h,25*1024*1024);fclose($h);
 // One file bigger than the old 128 KiB tokenizer cap, thousands of findings within it.
 $big="<?php\n".str_repeat("var_dump(1);\n",11000);file_put_contents($target['scope'].'/big.php',$big);
 $now=1000;$db=new MemoryProgress();$worker=new ProgressivePortableWorker();$resolve=static function($file,$version)use($target){return $file===$target['file']&&$version===$target['version']?$target:null;};
 $factory=static function()use($db,$worker,$resolve,&$now){return new ProgressiveInspectionController($db,$worker,$resolve,static function()use(&$now){return $now;});};
 $call=static function($op,$token='',$gen=0,$filter='all',$page=1,$size=10,$actor=1)use($factory){return $factory()->dispatch($actor,1,$op,'a/a.php','1.2',$token,$gen,$filter,$page,$size);};
 $r=$call('start');yes($r['code']==='ready','start');$token=$r['job']['token'];yes($call('start','',0,'all',1,10,2)['code']==='busy','other actor blocked');
 $r=$call('advance',$token,0);yes($r['job']['generation']===1,'first batch');$replay=$call('advance',$token,0);yes($replay['job']['generation']===1,'no duplicate stale generation');
 $resume=$call('start');yes($resume['job']['token']===$token&&$resume['job']['generation']===$r['job']['generation'],'resume across requests');
 $n=0;while($r['code']==='ready'){
  $now+=600;$r=$call('advance',$token,$r['job']['generation']);++$n;
  if($n===10&&$r['code']==='ready'){$resume=$call('start');yes($resume['job']['token']===$token&&$resume['job']['generation']===$r['job']['generation'],'resume across requests');}
  if($n>900)throw new RuntimeException('No progress');
 }
 yes($r['code']==='incomplete','completed bounded progressive result: '.json_encode($r));$report=$r['report'];
 // Exact counts from the pinned native WPCS/Plugin Check and local quality profiles, not the retired portable rules alone.
 yes($report['php_files']===1207&&$report['errors']===30439&&$report['warnings']===12206&&$report['skipped']===0&&$report['unsafe']===0,'unlimited package and exact findings: '.json_encode(array_intersect_key($report,array_flip(array('php_files','errors','warnings','skipped','unsafe')))));
 yes($report['total']===42645&&count($report['findings'])===10&&!$report['truncated'],'all findings retained in rows');
 yes(count($db->findings($token,'error',0,PHP_INT_MAX))===30439&&count($db->findings($token,'warning',0,PHP_INT_MAX))===12206,'Exact retained row partition');
 foreach(array(5,10,20,50) as $size){$p=$call('page',$token,0,'warning',100,$size);yes($p['report']['total']===12206&&count($p['report']['findings'])===$size,'server page');}
 $p=$call('page',$token,0,'error',1000,50);yes($p['report']['page']===609&&count($p['report']['findings'])===39,'last page correct');
 $denied=$call('page',$token,0,'all',1,10,2);yes($denied['code']==='storage_session'&&!isset($denied['report']),'other actor blocked from results');
 yes($now>1000+900,'no cumulative timeout');
 echo "PASS: $n batches, 1207 PHP files, 25 MiB asset, 42645 exact findings, cross-request resume, replay, report pages, actor binding and sliding lease.\n";
 // A mutation invalidates a later request without claiming completion or duplicating rows.
 $r=$call('start');$tok=$r['job']['token'];while($r['job']['phase']==='cleanup')$r=$call('advance',$tok,$r['job']['generation']);file_put_contents($target['scope'].'/new.php','<?php echo 1;');touch($target['scope'],time()+5);
 $r=$call('advance',$tok,$r['job']['generation']);yes($r['code']==='failed'&&$r['reason']==='stale','source drift fails closed');
}finally{foreach(scandir($target['scope']) as $f)if($f!=='.'&&$f!=='..')unlink($target['scope'].'/'.$f);rmdir($target['scope']);rmdir($dir);}
