<?php
namespace UIBMS\WPInternals\Inspector;

if (!defined('ABSPATH')) exit;
require_once __DIR__.'/InspectionWorker.php';

final class InspectionWorkerFailure extends \RuntimeException
{
    private $reason;
    public function __construct(string $reason)
    {
        $this->reason=in_array($reason,array('unavailable','limited','unsupported','stale','failed'),true)?$reason:'failed';
        parent::__construct('Inspection worker '.$this->reason);
    }
    public function reason(): string {return $this->reason;}
}

/** Trusted, fixed Linux supervisor; no runtime installation or in-process fallback. */
final class LocalInspectionWorker implements InspectionWorker
{
    private const PYTHON='/usr/bin/python3';
    private const BWRAP='/usr/bin/bwrap';
    private const PHP='/usr/bin/php';

    private static function native(string $path): bool
    {
        $real=@realpath($path);
        if(!is_string($real)||strpos($real,'/usr/')!==0||!@is_file($real)||!@is_executable($real))return false;
        $mode=@fileperms($real);
        return @fileowner($real)===0&&is_int($mode)&&($mode&0022)===0;
    }

    private static function enginePath(): string {return dirname(__DIR__,2).'/inspector-engine';}

    public function available(): bool
    {
        if(PHP_OS_FAMILY!=='Linux'||!is_callable('php_uname')||!in_array(php_uname('m'),array('x86_64','aarch64'),true))return false;
        foreach(array('proc_open','proc_get_status','proc_terminate','proc_close','stream_select') as $function)
            if(!is_callable($function))return false;
        foreach(array(self::PYTHON,self::BWRAP,self::PHP) as $path)if(!self::native($path))return false;
        return @is_readable(self::enginePath().'/worker.py')&&@is_readable(self::enginePath().'/official-sources.tar.gz');
    }

    /**
     * Fixed argv, only bounded JSON from the controller, no shell or inherited WP environment.
     * Supervisor enforces independent wall/CPU/output and sandbox limits; parent also kills on timeout.
     */
    private function run(string $operation,array $target,string $profile,array $manifest,array $limits): array
    {
        if(!$this->available())throw new InspectionWorkerFailure('unavailable');
        $payload=json_encode(array('operation'=>$operation,'profile'=>$profile,'manifest'=>$manifest,
            'target'=>array('root'=>$target['root'],'file'=>$target['file'],'version'=>$target['version'])),JSON_UNESCAPED_SLASHES);
        if(!is_string($payload)||strlen($payload)>8192)throw new InspectionWorkerFailure('failed');
        $proc=@proc_open(array(self::PYTHON,'-I','-S','-B',self::enginePath().'/worker.py'),
            array(0=>array('pipe','r'),1=>array('pipe','w'),2=>array('pipe','w')),$pipes,'/',
            array('PATH'=>'/usr/bin:/bin','LANG'=>'C','LC_ALL'=>'C'),array('bypass_shell'=>true));
        if(!is_resource($proc))throw new InspectionWorkerFailure('unavailable');
        $out='';$err='';$written=0;$exit=null;$deadline=hrtime(true)+9500000000;
        try{
            foreach($pipes as $pipe)stream_set_blocking($pipe,false);
            while(true){
                if(hrtime(true)>$deadline)throw new InspectionWorkerFailure('limited');
                if(is_resource($pipes[0])&&$written===strlen($payload)){fclose($pipes[0]);$pipes[0]=null;}
                $read=array();foreach(array(1,2) as $i)if(is_resource($pipes[$i])&&!feof($pipes[$i]))$read[]=$pipes[$i];
                $write=is_resource($pipes[0])?array($pipes[0]):array();$except=null;
                if($read||$write){
                    $selected=@stream_select($read,$write,$except,0,50000);
                    if($selected===false)throw new InspectionWorkerFailure('failed');
                    if($write){$n=@fwrite($pipes[0],substr($payload,$written));if($n===false)throw new InspectionWorkerFailure('failed');$written+=$n;}
                    foreach($read as $pipe){
                        $chunk=@fread($pipe,16384);if($chunk===false)throw new InspectionWorkerFailure('failed');
                        if($pipe===$pipes[1])$out.=$chunk;else $err.=$chunk;
                    }
                    if(strlen($out)>$limits['report_bytes']||strlen($err)>65536)throw new InspectionWorkerFailure('limited');
                }else{usleep(10000);}
                $status=proc_get_status($proc);
                if(!$status['running']&&$exit===null)$exit=$status['exitcode'];
                if($exit!==null&&feof($pipes[1])&&feof($pipes[2]))break;
            }
        }finally{
            foreach($pipes as $pipe)if(is_resource($pipe))fclose($pipe);
            if($exit===null)@proc_terminate($proc,9);
            @proc_close($proc);
        }
        if($exit!==0||$err!=='')throw new InspectionWorkerFailure('unavailable');
        $decoded=json_decode($out,true,32);
        if(!is_array($decoded)||json_last_error()!==JSON_ERROR_NONE)throw new InspectionWorkerFailure('failed');
        if(is_string($decoded['error']??null))throw new InspectionWorkerFailure($decoded['error']);
        if(!is_array($decoded['result']??null))throw new InspectionWorkerFailure('failed');
        return $decoded['result'];
    }

    public function snapshot(array $target,array $limits): array
    {return $this->run('snapshot',$target,'wpcs',array(),$limits);}

    public function inspect(array $target,string $profile,array $manifest,array $limits): array
    {return $this->run('inspect',$target,$profile,$manifest,$limits);}
}
