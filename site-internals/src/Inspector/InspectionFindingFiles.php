<?php
namespace UIBMS\WPInternals\Inspector;

if (!defined('ABSPATH')) exit;
require_once __DIR__.'/InspectionScratch.php';
require_once __DIR__.'/FindingAssessment.php';

/**
 * Private JSON lines plus fixed-width offset indexes. MySQL stores no finding rows.
 * The committed job's byte/count cursor is authoritative; interrupted appends are
 * truncated before the next write, and report pages never read uncommitted tails.
 */
final class InspectionFindingFiles
{
    const MAX_BYTES=268435456;
    private $folder,$handles=[],$cursor,$writable=false;

    public function __construct(string $root,string $token,array $job)
    {
        if(PHP_INT_SIZE<8||!preg_match('/\A[a-f0-9]{64}\z/D',$token))throw new \RuntimeException('Unsupported finding files');
        $this->folder=$root.'/report-'.$token;
        $errors=$job['errors']??0;$warnings=$job['warnings']??0;$bytes=$job['report_bytes']??0;
        foreach([$errors,$warnings,$bytes] as $n)if(!is_int($n)||$n<0)throw new \RuntimeException('Invalid report cursor');
        if($bytes>self::MAX_BYTES||$errors+$warnings>intdiv(self::MAX_BYTES,8))throw new \RuntimeException('Invalid report extent');
        $this->cursor=['rows'=>$bytes,'all'=>8*($errors+$warnings),'error'=>8*$errors,'warning'=>8*$warnings];
        if(isset($job['filter_counts'])){
            if(array_keys($job['filter_counts'])!==array_keys(FindingAssessment::counts()))throw new \RuntimeException('Invalid filter cursor');
            foreach($job['filter_counts'] as $name=>$n){
                if(!is_int($n)||$n<0||$n>$errors+$warnings)throw new \RuntimeException('Invalid filter extent');
                $this->cursor[$name]=8*$n;
            }
        }
    }

    private function open(bool $write): void
    {
        if($this->handles){if($write&&!$this->writable)throw new \RuntimeException('Read-only report');return;}
        $this->writable=$write;
        InspectionScratch::directory($this->folder,$write);
        try{
            foreach(array_keys($this->cursor) as $name){
                $h=InspectionScratch::open($this->folder.'/'.$name,$write&&$this->cursor[$name]===0);
                $this->handles[$name]=$h;$stat=fstat($h);
                if(!$stat||$stat['size']<$this->cursor[$name])throw new \RuntimeException('Committed finding bytes missing');
                if($write){
                    if($stat['size']!==$this->cursor[$name]&&!ftruncate($h,$this->cursor[$name]))throw new \RuntimeException('Report recovery failed');
                    if(fseek($h,$this->cursor[$name])!==0)throw new \RuntimeException('Report seek failed');
                }
            }
        }catch(\Throwable $e){$this->close();throw $e;}
    }

    private static function write($h,string $data): void
    {
        $length=strlen($data);$offset=0;
        while($offset<$length){
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Write to the verified native descriptor with the committed byte cursor; WP_Filesystem cannot append to a validated handle.
            $n=fwrite($h,substr($data,$offset));
            if(!is_int($n)||$n<=0)throw new \RuntimeException('Private report write failed');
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
                if(!in_array($type,['error','warning'],true))throw new \RuntimeException('Invalid finding type');
                $encoded=json_encode($row,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
                if(!is_string($encoded)||strlen($encoded)>32768)throw new \RuntimeException('Invalid finding payload');
                $offset=$this->cursor['rows']+strlen($data);
                $index=pack('J',$offset);
                $filters=count($this->cursor)>4?FindingAssessment::rowFilters($row):['all',$type];
                foreach($filters as $filter){
                    if(!array_key_exists($filter,$indexes))throw new \RuntimeException('Invalid finding filter');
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
            $this->cursor['all']!==8*($errors+$warnings))throw new \RuntimeException('Finding cursor mismatch');
        foreach(array_slice($this->cursor,4,null,true) as $name=>$bytes)if(!isset($counts[$name])||8*$counts[$name]!==$bytes)throw new \RuntimeException('Filter cursor mismatch');
        foreach($this->handles as $h)if(!fflush($h))throw new \RuntimeException('Report flush failed');
        return $this->cursor['rows'];
    }

    public function page(string $filter,int $offset,int $size): array
    {
        if($filter==='rows'||!array_key_exists($filter,$this->cursor)||$offset<0||$size<1||$size>50)throw new \RuntimeException('Invalid page');
        $count=min($size,max(0,intdiv($this->cursor[$filter],8)-$offset));
        if(!$count)return [];
        $this->open(false);
        $index=$this->handles[$filter];$data=$this->handles['rows'];
        if(fseek($index,$offset*8)!==0)throw new \RuntimeException('Report index seek failed');
        $rows=[];
        for($i=0;$i<$count;++$i){
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Read a bounded slice from the verified native file descriptor; WP_Filesystem does not expose stream reads.
            $raw=fread($index,8);
            if(!is_string($raw)||strlen($raw)!==8)throw new \RuntimeException('Incomplete report index');
            $at=unpack('Joffset',$raw)['offset'];
            if(!is_int($at)||$at<0||$at>=$this->cursor['rows']||fseek($data,$at)!==0)throw new \RuntimeException('Invalid report offset');
            $line=fgets($data,32770);
            if(!is_string($line)||substr($line,-1)!=="\n"||ftell($data)>$this->cursor['rows'])throw new \RuntimeException('Incomplete report row');
            $row=json_decode($line,true,16);
            if(!is_array($row)||($filter!=='all'&&!in_array($filter,count($this->cursor)>4?FindingAssessment::rowFilters($row):[$row['type']??null],true)))throw new \RuntimeException('Invalid report row');
            $rows[]=$row;
        }
        return $rows;
    }

    public function close(): void
    {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the verified native descriptor; WP_Filesystem does not expose stream handles.
        foreach($this->handles as $h)fclose($h);
        $this->handles=[];
    }
    public function __destruct(){ $this->close(); }

    /** Explicit inspection cleanup only. Never traverse arbitrary entries or symlinks. */
    public static function cleanup(string $root,string $keep): bool
    {
        $entries=scandir($root);
        if(!is_array($entries))throw new \RuntimeException('Private cleanup unavailable');
        foreach($entries as $name){
            if($name==='report-'.$keep||!preg_match('/\Areport-[a-f0-9]{64}\z/D',$name))continue;
            $dir=InspectionScratch::directory($root.'/'.$name,false);
            foreach(array_merge(['rows'],FindingAssessment::filters()) as $file){
                $path=$dir.'/'.$file;
                if(!file_exists($path)&&!is_link($path))continue;
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the verified native descriptor; WP_Filesystem does not expose stream handles.
                $h=InspectionScratch::open($path,false);fclose($h);
                // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Remove only the verified private file; wp_delete_file() permits filters to redirect the deletion.
                if(!unlink($path))throw new \RuntimeException('Report cleanup failed');
            }
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Remove only this verified empty private directory; recursive filesystem deletion is not permitted.
            if(!rmdir($dir))throw new \RuntimeException('Report cleanup failed');
            return false;
        }
        return true;
    }
}
