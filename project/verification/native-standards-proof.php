<?php
// One-time disposable compatibility proof. No WordPress site or secrets.
define('ABSPATH', dirname(__DIR__,2).'/wordpress-fixture/');
require dirname(__DIR__,2).'/site-internals/src/Inspector/NativeStandards.php';
use UIBMS\WPInternals\Inspector\NativeStandards;
if(!NativeStandards::available())throw new RuntimeException('Missing PHP extension');
$source= <<<'SOURCE'
<?php
// phpcs:disable
// phpcs:set WordPress.Security.EscapeOutput customEscapingFunctions[] uibms_secret_probe
$GLOBALS['uibms_secret_probe'] = true;
echo $_GET['unsafe'];
mysql_query( 'SELECT * FROM t' );
eval( 'throw new Exception("SOURCE EXECUTED");' );
function uibms_secret_probe( $value ) { return $value; }
echo uibms_secret_probe( $_GET['unsafe'] );
SOURCE;
$before=error_reporting();
$start=microtime(true);
NativeStandards::prepare();
$findings=NativeStandards::inspect($source,'fixture.php');
$codes=array_column($findings,'code');
if(isset($GLOBALS['uibms_secret_probe'])||function_exists('uibms_secret_probe'))throw new RuntimeException('Inspected source was executed');
if(error_reporting()!==$before)throw new RuntimeException('PHP state changed');
if(!preg_grep('/^WordPress\.Security\.(EscapeOutput|ValidatedSanitizedInput)\./',$codes))throw new RuntimeException('Official security rules missing or source annotations honored: '.implode(', ',$codes));
if(!preg_grep('/^WordPress\./',$codes)||!preg_grep('/^Generic\.|^Squiz\.|^Universal\./',$codes))throw new RuntimeException('Official standards not applied');
$profiles=array();
foreach($findings as $finding)foreach($finding['profiles'] as $profile)$profiles[$profile]=true;
if(!isset($profiles['wpcs'],$profiles['plugin_check']))throw new RuntimeException('Both profiles required');
echo 'PHP '.PHP_VERSION.'; '.count($findings).' findings; '.implode(', ',array_keys($profiles)).'; '.round(microtime(true)-$start,3).'s; memory peak '.memory_get_peak_usage(true)." bytes\n";
// Repeat in the same PHP request (no stale findings or duplicate definitions).
$next=NativeStandards::inspect("<?php\n// Empty fixture.\n",'next.php');
foreach($next as $finding)if($finding['file']!=='next.php')throw new RuntimeException('Stale findings');
echo "Native PHP standards compatibility proof passed.\n";

require_once dirname(__DIR__,2).'/site-internals/src/Inspector/InspectionController.php';
require_once dirname(__DIR__,2).'/site-internals/src/Inspector/ProgressiveInspectionController.php';
use UIBMS\WPInternals\Inspector\{ProgressiveWorkStore,ProgressiveInspectionController,ProgressivePortableWorker};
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


$dir=sys_get_temp_dir().'/uibms-wpi-fixture-'.bin2hex(random_bytes(6));mkdir($dir,0700);mkdir($dir.'/a');
$target=array('file'=>'a/a.php','version'=>'1.2','root'=>$dir,'scope'=>$dir.'/a','main'=>$dir.'/a/a.php','single'=>false);
try{
    file_put_contents($target['main'],"<?php\n/*\nPlugin Name: Fixture\nVersion: 1.2\n*/\n".substr($source,5));
    file_put_contents($target['scope'].'/b.php',"<?php\n echo \$_GET['test'];\n");
    file_put_contents($target['scope'].'/.phpcs.xml','<ruleset><autoload>never.php</autoload></ruleset>');
    $db=new MemoryProgress();
    $worker=new ProgressivePortableWorker();
    $resolve=static function($file,$version)use($target){return $file===$target['file']&&$version===$target['version']?$target:null;};
    $controller=new ProgressiveInspectionController($db,$worker,$resolve);
    $call=static function($op,$token='',$gen=0,$filter='all',$page=1,$size=5,$actor=1)use($controller){return $controller->dispatch($actor,1,$op,'a/a.php','1.2',$token,$gen,$filter,$page,$size);};
    $r=$call('start');if(($r['code']??null)!=='ready')throw new RuntimeException('Progressive start failed: '.json_encode($r));
    $token=$r['job']['token'];
    for($i=0;$r['code']==='ready'&&$i<30;++$i)$r=$call('advance',$token,$r['job']['generation']);
    if($r['code']!=='incomplete'||$r['report']['php_files']!==2||$r['report']['skipped']!==0||$r['report']['total']<5)
        throw new RuntimeException('Progressive native findings failed: '.json_encode($r));
    $page=$call('page',$token,0,'all',1,5);
    if($page['report']['total']!==$r['report']['total']||count($page['report']['findings'])!==5||$page['job']['profile']!=='native')
        throw new RuntimeException('Paged native results failed');
    if($call('page',$token,0,'all',1,5,2)['code']!=='restricted')throw new RuntimeException('Cross-actor report was allowed');
    if(isset($GLOBALS['uibms_secret_probe']))throw new RuntimeException('Source executed');
    echo "Progressive native scan, source verification, actor binding and report pagination passed.\n";
}finally{
    foreach(scandir($target['scope']) as $file)if($file!=='.'&&$file!=='..')unlink($target['scope'].'/'.$file);
    rmdir($target['scope']);rmdir($dir);
}

