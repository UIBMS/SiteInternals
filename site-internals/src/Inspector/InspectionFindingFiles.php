<?php
namespace UIBMS\WPInternals\Inspector;

if (!defined('ABSPATH')) exit;
require_once __DIR__.'/InspectionScratch.php';
require_once __DIR__.'/FindingAssessment.php';

/** Fixed storage fault reasons; never expose filesystem paths or native warnings. */
final class InspectionReportFailure extends \RuntimeException
{
    private $reason;
    public function __construct(string $reason)
    {
        $this->reason=in_array($reason,['storage_report_path','storage_report_lost','storage_report_io','storage_report_data'],true)?$reason:'storage_report_data';
        parent::__construct('Inspection '.$this->reason);
    }
    public function reason(): string{return $this->reason;}
}

/**
 * Private JSON lines plus fixed-width offset indexes. MySQL stores no finding rows.
 * The committed job's byte/count cursor is authoritative; interrupted appends are
 * truncated before the next write, and report pages never read uncommitted tails.
 */
final class InspectionFindingFiles
{
    const MAX_BYTES=268435456;
    private $root,$folder,$handles=[],$cursor,$writable=false;

    public function __construct(string $root,string $token,array $job)
    {
        if(PHP_INT_SIZE<8||!preg_match('/\A[a-f0-9]{64}\z/D',$token))throw new InspectionReportFailure('storage_report_data');
        $this->root=$root;$this->folder=$root.'/report-'.$token;
        $errors=$job['errors']??0;$warnings=$job['warnings']??0;$bytes=$job['report_bytes']??0;
        foreach([$errors,$warnings,$bytes] as $n)if(!is_int($n)||$n<0)throw new InspectionReportFailure('storage_report_data');
        if($bytes>self::MAX_BYTES||$errors+$warnings>intdiv(self::MAX_BYTES,8))throw new InspectionReportFailure('storage_report_data');
        $this->cursor=['rows'=>$bytes,'all'=>8*($errors+$warnings),'error'=>8*$errors,'warning'=>8*$warnings];
        if(isset($job['filter_counts'])){
            if(array_keys($job['filter_counts'])!==array_keys(FindingAssessment::counts()))throw new InspectionReportFailure('storage_report_data');
            foreach($job['filter_counts'] as $name=>$n){
                if(!is_int($n)||$n<0||$n>$errors+$warnings)throw new InspectionReportFailure('storage_report_data');
                $this->cursor[$name]=8*$n;
            }
        }
    }

    /** A verified directory listing distinguishes absence from permission denial. */
    private static function absent(string $dir,string $name): bool
    {
        clearstatcache(true,$dir.'/'.$name);
        if(@lstat($dir.'/'.$name)!==false||is_link($dir.'/'.$name))return false;
        try{InspectionScratch::directory($dir,false);}catch(\Throwable $e){throw new InspectionReportFailure('storage_report_path');}
        $entries=@scandir($dir);
        return is_array($entries)&&!in_array($name,$entries,true);
    }

    private function folder(bool $write): void
    {
        if(array_sum($this->cursor)>0&&self::absent($this->root,basename($this->folder)))
            throw new InspectionReportFailure('storage_report_lost');
        try{InspectionScratch::directory($this->folder,$write);}
        catch(\Throwable $e){throw new InspectionReportFailure('storage_report_path');}
    }

    private function verifiedHandle(string $name,bool $write)
    {
        $extent=$this->cursor[$name];
        if($extent>0&&self::absent($this->folder,$name))throw new InspectionReportFailure('storage_report_lost');
        try{$h=InspectionScratch::open($this->folder.'/'.$name,$write&&$extent===0);}
        catch(\Throwable $e){throw new InspectionReportFailure('storage_report_path');}
        try{
            $stat=@fstat($h);
            if(!$stat)throw new InspectionReportFailure('storage_report_io');
            if($stat['size']<$extent)throw new InspectionReportFailure('storage_report_lost');
            if($write){
                if($stat['size']!==$extent&&!@ftruncate($h,$extent))throw new InspectionReportFailure('storage_report_io');
                if(@fseek($h,$extent)!==0)throw new InspectionReportFailure('storage_report_io');
            }
            return $h;
        }catch(\Throwable $e){
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close only the verified native descriptor.
            @fclose($h);throw $e;
        }
    }

    /** Explicit resume checks only committed nonempty extents; no findings are read or changed. */
    public function checkCommitted(): void
    {
        if(array_sum($this->cursor)===0)return;
        $this->folder(false);
        foreach($this->cursor as $name=>$extent){
            if($extent===0)continue;
            $h=$this->verifiedHandle($name,false);
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close only the verified native descriptor.
            @fclose($h);
        }
    }

    private function open(bool $write,string $filter='all'): void
    {
        if($this->handles&&$write&&!$this->writable)throw new InspectionReportFailure('storage_report_data');
        if(!$this->handles){$this->writable=$write;$this->folder($write);}
        // An empty unrelated category index is irrelevant to a report page.
        // On append all indexes are opened and zero-extent files may be recreated.
        $names=$write?array_keys($this->cursor):['rows',$filter];
        try{
            foreach($names as $name)if(!isset($this->handles[$name]))$this->handles[$name]=$this->verifiedHandle($name,$write);
        }catch(\Throwable $e){$this->close();throw $e;}
    }

    private static function write($h,string $data): void
    {
        $length=strlen($data);$offset=0;
        while($offset<$length){
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Write to the verified native descriptor with the committed byte cursor; WP_Filesystem cannot append to a validated handle.
            $n=@fwrite($h,substr($data,$offset));
            if(!is_int($n)||$n<=0)throw new InspectionReportFailure('storage_report_io');
            $offset+=$n;
        }
    }

    public function append(array $rows): void
    {
        if(!$rows)return;
        $this->open(true);
        foreach(array_chunk($rows,64) as $group){
            $data='';$indexes=array_fill_keys(array_slice(array_keys($this->cursor),1),'');
            foreach($group as $row){
                $type=$row['type']??null;
                if(!in_array($type,['error','warning'],true))throw new InspectionReportFailure('storage_report_data');
                $encoded=json_encode($row,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
                if(!is_string($encoded)||strlen($encoded)>32768)throw new InspectionReportFailure('storage_report_data');
                $offset=$this->cursor['rows']+strlen($data);
                $index=pack('J',$offset);
                $filters=count($this->cursor)>4?FindingAssessment::rowFilters($row):['all',$type];
                foreach($filters as $filter){
                    if(!array_key_exists($filter,$indexes))throw new InspectionReportFailure('storage_report_data');
                    $indexes[$filter].=$index;
                }
                $data.=$encoded."\n";
            }
            if($this->cursor['rows']+strlen($data)>self::MAX_BYTES)throw new InspectionWorkerFailure('limited');
            self::write($this->handles['rows'],$data);$this->cursor['rows']+=strlen($data);
            foreach($indexes as $type=>$bytes){
                self::write($this->handles[$type],$bytes);$this->cursor[$type]+=strlen($bytes);
            }
        }
    }

    public function checkpoint(int $errors,int $warnings,array $counts=[]): int
    {
        if($this->cursor['error']!==8*$errors||$this->cursor['warning']!==8*$warnings||
            $this->cursor['all']!==8*($errors+$warnings))throw new InspectionReportFailure('storage_report_data');
        foreach(array_slice($this->cursor,4,null,true) as $name=>$bytes)if(!isset($counts[$name])||8*$counts[$name]!==$bytes)throw new InspectionReportFailure('storage_report_data');
        foreach($this->handles as $h)if(!@fflush($h))throw new InspectionReportFailure('storage_report_io');
        return $this->cursor['rows'];
    }

    public function page(string $filter,int $offset,int $size): array
    {
        if($filter==='rows'||!array_key_exists($filter,$this->cursor)||$offset<0||$size<1||$size>50)throw new InspectionReportFailure('storage_report_data');
        $count=min($size,max(0,intdiv($this->cursor[$filter],8)-$offset));
        if(!$count)return [];
        $this->open(false,$filter);
        $index=$this->handles[$filter];$data=$this->handles['rows'];
        if(@fseek($index,$offset*8)!==0)throw new InspectionReportFailure('storage_report_io');
        $rows=[];
        for($i=0;$i<$count;++$i){
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Read a bounded slice from the verified native file descriptor; WP_Filesystem does not expose stream reads.
            $raw=@fread($index,8);
            if(!is_string($raw)||strlen($raw)!==8)throw new InspectionReportFailure('storage_report_io');
            $at=unpack('Joffset',$raw)['offset'];
            if(!is_int($at)||$at<0||$at>=$this->cursor['rows']||@fseek($data,$at)!==0)throw new InspectionReportFailure('storage_report_data');
            $line=@fgets($data,32770);
            if(!is_string($line)||substr($line,-1)!=="\n"||@ftell($data)>$this->cursor['rows'])throw new InspectionReportFailure('storage_report_io');
            $row=json_decode($line,true,16);
            if(!is_array($row)||($filter!=='all'&&!in_array($filter,count($this->cursor)>4?FindingAssessment::rowFilters($row):[$row['type']??null],true)))throw new InspectionReportFailure('storage_report_data');
            $rows[]=$row;
        }
        return $rows;
    }

    public function close(): void
    {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the verified native descriptor; WP_Filesystem does not expose stream handles.
        foreach($this->handles as $h)@fclose($h);
        $this->handles=[];
    }
    public function __destruct(){ $this->close(); }

    /** Explicit inspection cleanup only. Never traverse arbitrary entries or symlinks. */
    public static function cleanup(string $root,string $keep): bool
    {
        $entries=@scandir($root);
        if(!is_array($entries))throw new InspectionReportFailure('storage_report_path');
        foreach($entries as $name){
            if($name==='report-'.$keep||!preg_match('/\Areport-[a-f0-9]{64}\z/D',$name))continue;
            if(self::absent($root,$name))continue;
            $dir=$keep===''?InspectionScratch::resetDirectory($root.'/'.$name,true):InspectionScratch::directory($root.'/'.$name,false);
            if($dir===null)continue; // A regular file is not a legacy report directory.
            foreach(array_merge(['rows'],FindingAssessment::filters()) as $file){
                $path=$dir.'/'.$file;
                if(!file_exists($path)&&!is_link($path))continue;
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the verified native descriptor; WP_Filesystem does not expose stream handles.
                $h=InspectionScratch::open($path,false);@fclose($h);
                // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Remove only the verified private file; wp_delete_file() permits filters to redirect the deletion.
                if(!@unlink($path)&&!self::absent($dir,$file))throw new InspectionReportFailure('storage_report_io');
            }
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Remove only this verified empty private directory; recursive filesystem deletion is not permitted.
            if(!@rmdir($dir)&&!self::absent($root,$name))throw new InspectionReportFailure('storage_report_io');
            return false;
        }
        return true;
    }
}
