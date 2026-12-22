<?php
namespace UIBMS\WPInternals\Inspector;

if (!defined('ABSPATH')) exit;
require_once __DIR__.'/InspectionWorker.php';
require_once __DIR__.'/NativeStandards.php';
require_once __DIR__.'/QualityScore.php';
require_once __DIR__.'/ProgressiveInspectionStore.php';
use UIBMS\WPInternals\Diagnostics\LocalFilesystem as FS;

/** Stable installed source as data. Each request stops at a committed work cursor. */
final class ProgressivePortableWorker
{
    const OMITTED=array('PluginCheck.standalone_and_runtime','Advanced.context_and_dataflow');
    private $until;
    public function available(): bool
    {
        foreach(array('hash','hrtime','memory_get_usage','ini_get','fopen','fstat','fread','fclose','lstat','realpath','opendir','readdir','closedir') as $f)if(!is_callable($f))return false;
        return PHP_INT_SIZE>=8&&NativeStandards::available();
    }
    private static function need(bool $ok,string $why): void
    {
        if($ok)return;
        switch($why){
            case 'stale': throw new InspectionWorkerFailure('stale');
            case 'unsupported': throw new InspectionWorkerFailure('unsupported');
            case 'limited': throw new InspectionWorkerFailure('limited');
            case 'unavailable': throw new InspectionWorkerFailure('unavailable');
            default: throw new InspectionWorkerFailure('failed');
        }
    }
    public static function relative(string $path): bool
    {
        return $path!==''&&strlen($path)<=4096&&preg_match('//u',$path)===1&&!preg_match('/[\x00-\x1f\x7f\\\\]/',$path)
            &&!array_intersect(explode('/',$path),array('','.','..'));
    }
    private static function meta(array $s): array
    {$out=array();foreach(array('dev','ino','mode','size','mtime','ctime','uid','gid','nlink') as $k)$out[$k]=$s[$k];return $out;}
    private static function canonical(string $path): bool
    {clearstatcache(true,$path);$r=realpath($path);return is_string($r)&&str_replace('\\','/',$r)===$path;}
    private static function path(array $target,string $relative): string
    {
        if($target['single']){self::need($relative===basename($target['main']),'stale');$p=$target['main'];}
        else{self::need($relative===''||self::relative($relative),'unsupported');$p=$target['scope'].($relative===''?'':'/'.$relative);}
        self::need(self::canonical($p),'stale');return $p;
    }
    private static function entry(string $path,string $kind,array $stat): array
    {return array('path'=>$path,'type'=>$kind,'meta'=>self::meta($stat),'offset'=>0,'cursor'=>null,'digest'=>null,'omitted'=>false,'verify_offset'=>0,'verify_digest'=>null);}
    public function root(array $target): array
    {
        $p=$target['scope'];$s=FS::stat($p);$kind=$target['single']?'file':'directory';
        self::need($s!==null&&FS::kind($s)===$kind&&self::canonical($p),'unsupported');
        if($kind==='file')self::need($s['nlink']===1,'unsupported');
        return self::entry($target['single']?basename($p):'',$kind,$s);
    }
    private function remaining(): bool{return hrtime(true)<$this->until;}
    private function directory(array $target,array &$e,array &$job,ProgressiveWorkStore $store): bool
    {
        $p=self::path($target,$e['path']);$dir=@opendir($p);self::need(is_resource($dir),'unsupported');
        $entries=array();$old=$e['offset'];$done=false;$seen=0;
        $digest=$e['digest']??hash('sha256','directory');
        try{
            // PHP has no portable persistent directory cookie. Replay the stable directory cursor without retaining a full list.
            for($i=0;$i<$old;++$i){self::need(readdir($dir)!==false,'stale');}
            while($seen<64&&($seen===0||$this->remaining())){
                $name=readdir($dir);if($name===false){$done=true;break;}++$e['offset'];++$seen;$digest=hash('sha256',$digest."\0".$name);
                if($name==='.'||$name==='..')continue;
                ++$job['discovered'];$relative=$e['path']===''?$name:$e['path'].'/'.$name;
                if(!self::relative($relative)){++$job['unsafe'];continue;}
                $stat=FS::stat($p.'/'.$name);self::need($stat!==null,'stale');$kind=FS::kind($stat);
                if($stat['dev']!==$job['device']||!in_array($kind,array('directory','file'),true)||($kind==='file'&&$stat['nlink']!==1)){++$job['unsafe'];continue;}
                if($kind==='directory'){++$job['dirs_pending'];$entries[]=self::entry($relative,$kind,$stat);}
                elseif(strtolower(substr($name,-4))==='.php'){++$job['php_discovered'];$entries[]=self::entry($relative,$kind,$stat);}
                // Non-PHP media and other assets are never opened or counted against source coverage.
            }
        }finally{closedir($dir);}
        self::need(self::canonical($p)&&($s=FS::stat($p))!==null&&self::meta($s)===$e['meta'],'stale');
        $e['digest']=$digest;$store->append($job['token'],1,$entries);if($done)--$job['dirs_pending'];return $done;
    }
    private static function memoryLimit(): int
    {
        $v=trim((string)ini_get('memory_limit'));if($v==='-1')return PHP_INT_MAX;
        if(!preg_match('/\A(\d+)\s*([KMG]?)\z/i',$v,$m))return 0;
        return (int)min(PHP_INT_MAX,(float)$m[1]*array(''=>1,'K'=>1024,'M'=>1048576,'G'=>1073741824)[strtoupper($m[2])]);
    }
    /** Conservative token-array peak estimate; single-source exceptions are disclosed, not whole-package cutoffs. */
    private static function fits(int $size): bool
    {
        $limit=self::memoryLimit();$free=$limit===PHP_INT_MAX?134217728:max(0,$limit-memory_get_usage(true));
        $headroom=max(0,$free-16777216);
        return $headroom>=8388608&&$size>=0&&$size<=intdiv($headroom,512);
    }
    private static function read(array $target,array $e,bool $full): string
    {
        $p=self::path($target,$e['path']);$st=FS::stat($p);
        self::need($st!==null&&FS::kind($st)==='file'&&$st['nlink']===1&&self::meta($st)===$e['meta'],'stale');
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- A native local stream is required to verify the opened inode and enforce exclusive creation or a bounded read.
        $handle=@fopen($p,'rb');self::need(is_resource($handle),'unsupported');
        try{
            $start=fstat($handle);self::need(is_array($start)&&self::meta($start)===$e['meta'],'stale');
            $size=$full?$e['meta']['size']:min($e['meta']['size'],8192);$data='';
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Read a bounded slice from the verified native file descriptor; WP_Filesystem does not expose stream reads.
            while(strlen($data)<$size){$x=fread($handle,min(65536,$size-strlen($data)));self::need(is_string($x)&&$x!=='','stale');$data.=$x;}
            $end=fstat($handle);self::need(is_array($end)&&self::meta($end)===$e['meta'],'stale');
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the verified native descriptor; WP_Filesystem does not expose stream handles.
        }finally{fclose($handle);}
        self::need(self::canonical($p)&&($s=FS::stat($p))!==null&&self::meta($s)===$e['meta'],'stale');return $data;
    }
    private static function header(string $data,string $key): string
    {
        $data=str_replace("\r","\n",substr($data,0,8192));
        return preg_match('/^(?:[ \t]*<\?php)?[ \t\/*#@]*'.preg_quote($key,'/').':(.*)$/im',$data,$m)?trim(preg_replace('/\s*(?:\*\/|\?>).*/','',$m[1])):'';
    }
    private function file(array $target,array &$e,array &$job,ProgressiveWorkStore $store): bool
    {
        $fits=self::fits($e['meta']['size']);$data=self::read($target,$e,$fits);
        if(strpos($e['path'],'/')===false&&self::header($data,'Plugin Name')!==''){
            self::need($e['path']===basename($target['main'])&&self::header($data,'Version')===$target['version'],'stale');$job['main_seen']=true;
        }
        if(!$fits){
            // Never drop findings already committed for an interrupted file: a later request can try again with sufficient memory.
            self::need($e['cursor']===null,'limited');$e['omitted']=true;++$job['skipped'];return true;
        }
        $digest=hash('sha256',$data);self::need($e['digest']===null||hash_equals($e['digest'],$digest),'stale');$e['digest']=$digest;
        // Reuse only an authenticated, unexpired analysis for this exact path, source and engine.
        $cache=($store instanceof NativeProgressiveStore||$store instanceof ParallelInspectionStore)?$store->analysisCache():null;
        $key=InspectionAnalysisCache::key($job['file'],$e['path'],$digest);
        $cached=$cache?$cache->get($key,$e['path']):null;
        if($cached!==null){$facts=$cached['facts'];$findings=$cached['rows'];++$job['cache_hits'];}
        else{
            try{NativeStandards::prepare();}catch(\Throwable $exception){throw new InspectionWorkerFailure('unavailable');}
            if(!self::fits($e['meta']['size'])){$e['omitted']=true;++$job['skipped'];return true;}
            // A single PHP file is the atomic unit for upstream static rules.
            try{
                $facts=[];
                $findings=QualityRules::inspect($data,$e['path'],$facts);
                if(!$facts['syntax'])$findings=array_merge($findings,NativeStandards::inspect($data,$e['path']));
                $findings=FindingAssessment::classify($data,$findings);
            }catch(\Throwable $exception){$e['omitted']=true;++$job['skipped'];return true;}
            if($cache)$cache->put($key,$facts,$findings);
        }
        QualityScore::collect($job,$facts,$findings,$e['path'],$digest);
        $store->append($job['token'],2,$findings);
        foreach($findings as $f){if($f['type']==='error')++$job['errors'];else ++$job['warnings'];}
        ++$job['php_files'];$job['bytes']+=$e['meta']['size'];
        return true;
    }
    private function validate(array $target,array &$e): bool
    {
        $p=self::path($target,$e['path']);$st=FS::stat($p);self::need($st!==null&&self::meta($st)===$e['meta'],'stale');
        if($e['type']==='file'){
            if(!$e['omitted']||is_string($e['digest'])){
                self::need(self::fits($e['meta']['size']),'limited');self::need(is_string($e['digest'])&&hash_equals($e['digest'],hash('sha256',self::read($target,$e,true))),'stale');
            }
            return true;
        }
        // Re-enumerate directory names in bounded slices as well as checking metadata;
        // catches same-second additions/removals that coarse stat timestamps may miss.
        $dir=@opendir($p);self::need(is_resource($dir),'unsupported');$done=false;
        $digest=$e['verify_digest']??hash('sha256','directory');
        try{
            for($i=0;$i<$e['verify_offset'];++$i){self::need(readdir($dir)!==false,'stale');}
            for($n=0;$n<256&&($n===0||$this->remaining());++$n){
                $name=readdir($dir);if($name===false){$done=true;break;}
                ++$e['verify_offset'];self::need($e['verify_offset']<=$e['offset'],'stale');$digest=hash('sha256',$digest."\0".$name);
            }
        }finally{closedir($dir);}
        self::need(self::canonical($p)&&($st=FS::stat($p))!==null&&self::meta($st)===$e['meta'],'stale');
        $e['verify_digest']=$digest;
        if($done)self::need($e['verify_offset']===$e['offset']&&hash_equals($e['digest'],$digest),'stale');
        return $done;
    }
    public function advance(array $target,array &$job,ProgressiveWorkStore $store): void
    {
        // Report active PHP scan time, excluding pauses, cleanup and final verification.
        $started=hrtime(true);$scanning=$job['phase']==='scan';
        try{
        // Request budget, not a scan lifetime/size limit. Commit each bounded unit.
        $seconds=(int)ini_get('max_execution_time');
        // Size work to the host request window, not the total inspection duration.
        $budget=$seconds>0?min(20.0,max(0.5,$seconds*0.65)):15.0;
        $this->until=hrtime(true)+(int)($budget*1000000000);
        if($job['phase']==='cleanup'){
            for($i=0;;++$i){if($store->cleanup($job['token']))break;if($i>=5||!$this->remaining())return;}
            $root=$this->root($target);self::need($root['meta']===$job['root_meta'],'stale');
            $store->append($job['token'],1,array($root));$job['phase']='scan';return;
        }
        self::need($this->root($target)['meta']===$job['root_meta'],'stale');
        // Time and per-file memory bound the request. Finding count no longer drives SQL work.
        for($n=0;$n<256&&($n===0||$this->remaining());++$n){
            $verify=$job['phase']==='verify';$r=$store->next($job['token'],$verify,$verify?$job['verify_after']:0);
            if($r===null){
                if(!$verify){self::need($job['main_seen'],'stale');$job['phase']='verify';return;}
                $job['assessment']=QualityScore::finish($job,time());unset($job['quality']);
                $job['phase']='done';$job['state']='incomplete';return;
            }
            $e=$r['entry'];$p=self::path($target,$e['path']);$stat=FS::stat($p);self::need($stat!==null&&self::meta($stat)===$e['meta'],'stale');
            if($verify){
                $before=$e;$done=$this->validate($target,$e);
                if($e['type']==='directory'&&$before!==$e)$store->update($job['token'],$r['id'],$e,true);
                if(!$done)continue;
                $job['verify_after']=$r['id'];continue;
            }
            $done=$e['type']==='directory'?$this->directory($target,$e,$job,$store):$this->file($target,$e,$job,$store);
            $store->update($job['token'],$r['id'],$e,$done);
        }
        }finally{if($scanning)$job['scan_ms']+=(int)round((hrtime(true)-$started)/1000000);}
    }
}

