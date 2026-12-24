<?php
namespace UIBMS\WPInternals\Inspector;

if (!defined('ABSPATH')) exit;
require_once dirname(__DIR__,2).'/site-internals/src/Inspector/interface-inspectionworker.php';
require_once dirname(__DIR__,2).'/site-internals/src/Inspector/class-inspectiontarget.php';
require_once __DIR__.'/PortableRules.php';

use UIBMS\WPInternals\Diagnostics\LocalFilesystem as FS;

/**
 * Portable source-as-data inspection, not a substitute OS sandbox for PHPCS.
 * No external engine, executable configuration, target includes, commands, writes,
 * remote requests or target-derived callbacks. A distinct limited-coverage profile.
 */
final class PortableInspectionWorker implements InspectionWorker
{
    private const TOKEN_BYTES=131072;
    private const TOKEN_HEADROOM=50331648;
    private $deadline;
    private $entries;
    private $files;
    private $bytes;
    private $phpFiles;
    private $hashes;
    private $mainSeen;
    private $skipped;
    private $findings;
    private $reportBytes;
    private $truncated;
    private $limits;
    private $device;
    private $memory;

    public function available(): bool
    {
        foreach(array('token_get_all','hash','hash_init','hash_update','hash_final','hrtime','memory_get_usage','ini_get','json_encode',
            'fopen','fstat','fread','fclose','lstat','realpath','opendir','readdir','closedir') as $f)
            if(!is_callable($f))return false;
        return true;
    }

    private static function need(bool $ok,string $reason): void
    {if(!$ok)throw new InspectionWorkerFailure($reason);}

    private function budget(): void
    {
        self::need(hrtime(true)<$this->deadline,'limited');
        self::need(memory_get_usage(true)-$this->memory<$this->limits['memory_bytes'],'limited');
    }

    private static function same(array $a,?array $b): bool
    {return $b!==null&&FS::same($a,$b)&&$a['nlink']===$b['nlink'];}

    private static function path(string $path): bool
    {
        clearstatcache(true,$path);
        $real=realpath($path);
        return is_string($real)&&str_replace('\\','/',$real)===$path;
    }

    private static function header(string $data,string $field): string
    {
        $data=str_replace("\r","\n",substr($data,0,8192));
        if(!preg_match('/^(?:[ \t]*<\?php)?[ \t\/*#@]*'.preg_quote($field,'/').':(.*)$/im',$data,$m))return '';
        return trim(preg_replace('/\s*(?:\*\/|\?>).*/','',$m[1]));
    }

    private function read(string $path,string $relative,array $observed,string $main,string $version,bool $analyse): void
    {
        $this->budget();
        self::need(FS::kind($observed)==='file'&&$observed['nlink']===1&&$observed['dev']===$this->device,'unsupported');
        self::need(self::path($path)&&self::same($observed,FS::stat($path)),'stale');
        self::need($observed['size']>=0&&$observed['size']<=$this->limits['file_bytes'],'limited');
        ++$this->files;$this->bytes+=$observed['size'];
        self::need($this->files<=$this->limits['files']&&$this->bytes<=$this->limits['bytes'],'limited');
        $php=strtolower(substr($relative,-4))==='.php';
        if($php)self::need(FS::relative($relative),'unsupported');
        $stream=@fopen($path,'rb');
        self::need(is_resource($stream),'stale');
        $data='';$count=0;$hash=hash_init('sha256');
        $capture=$php&&$observed['size']<=self::TOKEN_BYTES&&$analyse;
        try{
            $opened=@fstat($stream);
            self::need(is_array($opened)&&self::same($observed,$opened)&&self::path($path),'stale');
            while(!feof($stream)){
                $this->budget();
                $chunk=@fread($stream,16384);
                self::need(is_string($chunk)&&($chunk!==''||feof($stream)),'stale');
                $count+=strlen($chunk);
                self::need($count<=$observed['size'],'stale');
                hash_update($hash,$chunk);
                if($capture)$data.=$chunk;
                elseif($php&&strlen($data)<8192)$data.=substr($chunk,0,8192-strlen($data));
            }
            $end=@fstat($stream);
            self::need($count===$observed['size']&&is_array($end)&&self::same($observed,$end),'stale');
        }finally{fclose($stream);}
        self::need(self::path($path)&&self::same($observed,FS::stat($path)),'stale');
        $this->hashes[$relative]=array($count,hash_final($hash));
        if(!$php)return;
        if(strpos($relative,'/')===false&&self::header($data,'Plugin Name')!==''){
            self::need($relative===$main&&self::header($data,'Version')===$version,'stale');
            $this->mainSeen=true;
        }
        if(!$analyse)return;
        if(!$capture){$this->skipped=true;return;}
        if($this->truncated)return;
        // Bound tokenizer peak independently of file count and PHP memory limit.
        $this->budget();
        $raw=ini_get('memory_limit');
        $max=self::memoryLimit(is_string($raw)?$raw:'');
        self::need($max===-1||($max>0&&$max-memory_get_usage(true)>=self::TOKEN_HEADROOM),'limited');
        ++$this->phpFiles;
        PortableRules::scan($data,$relative,function(array $finding): bool {
            $this->budget();
            $encoded=json_encode($finding,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
            self::need(is_string($encoded),'failed');
            if(count($this->findings)>=$this->limits['findings']||$this->reportBytes+strlen($encoded)>$this->limits['report_bytes']-8192){
                $this->truncated=true;return false;
            }
            $this->reportBytes+=strlen($encoded)+1;$this->findings[]=$finding;return true;
        },function(): void {$this->budget();});
        unset($data);
    }

    private static function memoryLimit(string $value): int
    {
        if(trim($value)==='-1')return -1;
        if(!preg_match('/^\s*(\d+)\s*([KMG]?)\s*$/i',$value,$m))return 0;
        $unit=array(''=>1,'K'=>1024,'M'=>1048576,'G'=>1073741824);
        $n=(float)$m[1]*$unit[strtoupper($m[2])];
        return (int)min($n,PHP_INT_MAX);
    }

    private function walk(string $path,string $prefix,int $depth,string $main,string $version,bool $analyse): void
    {
        $this->budget();
        self::need($depth<=$this->limits['depth'],'limited');
        $before=FS::stat($path);
        self::need($before!==null&&FS::kind($before)==='directory'&&$before['dev']===$this->device&&self::path($path),'unsupported');
        $dir=@opendir($path);self::need(is_resource($dir),'unsupported');
        try{
            while(($name=readdir($dir))!==false){
                if($name==='.'||$name==='..')continue;
                $this->budget();
                self::need(++$this->entries<=$this->limits['files'],'limited');
                self::need(preg_match('/\A[A-Za-z0-9_.-]{1,192}\z/D',$name)===1,'unsupported');
                $rel=$prefix.$name;$child=$path.'/'.$name;
                self::need(strlen($rel)<=192,'unsupported');
                self::need(self::path($path)&&self::same($before,FS::stat($path)),'stale');
                $stat=FS::stat($child);self::need($stat!==null,'stale');
                if(FS::kind($stat)==='directory')$this->walk($child,$rel.'/', $depth+1,$main,$version,$analyse);
                else $this->read($child,$rel,$stat,$main,$version,$analyse);
            }
        }finally{closedir($dir);}
        self::need(self::path($path)&&self::same($before,FS::stat($path)),'stale');
    }

    private function collect(array $target,bool $analyse): array
    {
        $file=$target['file'];$version=$target['version'];$root=$target['root'];
        self::need(InspectionTarget::valid($file,$version)&&FS::root($root)===$root,'stale');
        $path=FS::location($root,$file);self::need($path!==null&&self::path($path),'stale');
        $this->entries=0;$this->files=0;$this->bytes=0;$this->hashes=array();$this->mainSeen=false;
        $rootStat=FS::stat($root);self::need($rootStat!==null,'stale');$this->device=$rootStat['dev'];
        $main=basename($file);
        if(strpos($file,'/')===false){
            $st=FS::stat($path);self::need($st!==null,'stale');$this->read($path,$main,$st,$main,$version,$analyse);
        }else $this->walk(dirname($path),'',0,$main,$version,$analyse);
        self::need($this->mainSeen&&$this->files>0&&$this->bytes>0&&self::path($root)&&self::same($rootStat,FS::stat($root)),'stale');
        ksort($this->hashes,SORT_STRING);
        $encoded=json_encode($this->hashes,JSON_UNESCAPED_SLASHES);
        self::need(is_string($encoded),'failed');
        return array('digest'=>hash('sha256',$encoded),'files'=>$this->files,'bytes'=>$this->bytes);
    }

    private function init(array $limits): void
    {
        self::need($this->available(),'unavailable');
        $this->limits=$limits;$this->deadline=hrtime(true)+8000000000;
        $this->memory=memory_get_usage(true);$this->phpFiles=0;$this->skipped=false;
        $this->findings=array();$this->reportBytes=0;$this->truncated=false;
    }

    public function snapshot(array $target,array $limits): array
    {$this->init($limits);return $this->collect($target,false);}

    public function inspect(array $target,string $profile,array $manifest,array $limits): array
    {
        self::need($profile==='portable','unsupported');
        $this->init($limits);
        $before=$this->collect($target,false);
        self::need($before===$manifest,'stale');
        $checked=$this->collect($target,true);
        self::need($checked===$before,'stale');
        $after=$this->collect($target,false);
        self::need($after===$before,'stale');
        self::need($this->phpFiles>0,'limited');
        $not=array('Full.WPCS.ruleset','Full.PluginCheck.ruleset','PluginCheck.standalone_and_runtime','Advanced.context_and_dataflow');
        if($this->skipped)$not[]='PHP.files_over_128KiB';
        return $before+array('after_digest'=>$after['digest'],'php_files'=>$this->phpFiles,
            'findings'=>$this->findings,'not_evaluated'=>$not,'complete'=>false,'truncated'=>$this->truncated);
    }
}

