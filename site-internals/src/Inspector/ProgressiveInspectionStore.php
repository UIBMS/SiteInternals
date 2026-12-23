<?php
namespace UIBMS\WPInternals\Inspector;

if (!defined('ABSPATH')) exit;
require_once __DIR__.'/InspectionJobStore.php';
require_once __DIR__.'/InspectionFindingFiles.php';
require_once __DIR__.'/InspectionAnalysisCache.php';

/** Private per-inspection work rows. No source bytes or retained report history. */
interface ProgressiveWorkStore extends InspectionJobStore
{
    public function cleanup(string $token): bool;
    public function append(string $token,int $kind,array $rows): void;
    public function next(string $token,bool $verify,int $after=0): ?array;
    public function update(string $token,int $id,array $entry,bool $done): void;
    public function findings(string $token,string $filter,int $offset,int $size): array;
}

/** Stable administrator-facing fault categories; raw database errors never leave PHP. */
final class InspectionStorageFailure extends \RuntimeException
{
    private $reason;
    public function __construct(string $reason)
    {
        $this->reason=in_array($reason,['storage_retry','storage_database','storage_schema','storage_session','storage_report','storage_report_path','storage_report_lost','storage_report_io','storage_report_data','storage_rating','storage_permission','storage_cursor'],true)?$reason:'storage_database';
        parent::__construct('Inspection '.$this->reason);
    }
    public function reason(): string{return $this->reason;}
    public static function report(\Throwable $e): self
    {return new self($e instanceof InspectionReportFailure?$e->reason():'storage_report');}
    public static function database(string $message,int $number=0): self
    {
        // Recognize only known transient MySQL/MariaDB conditions; never retry
        // access denial, unsupported SQL, missing tables or data-integrity errors.
        $temporary=in_array($number,[1205,1213,1927,2006,2013,2055],true)||
            preg_match('/lock wait timeout exceeded|deadlock found|mysql server has gone away|lost connection to (?:mysql|mariadb) server|connection (?:was )?killed/i',$message)===1;
        return new self($temporary?'storage_retry':'storage_database');
    }
}

final class NativeProgressiveStore implements ProgressiveWorkStore
{
    private $core,$db,$table,$lock,$scope,$root,$job,$spool,$cache,$cacheSecret;
    public function __construct($db)
    {
        $prefix=$db->prefix;
        if(!is_string($prefix)||!preg_match('/\A[A-Za-z0-9_]+\z/D',$prefix)||strlen($prefix.'uibms_wpi_inspect_rows')>64)throw new \RuntimeException('Unsupported prefix');
        $this->db=$db;$this->table=$prefix.'uibms_wpi_inspect_rows';
        $this->lock='wpx:'.substr(hash('sha256',DB_NAME.':'.$prefix),0,60);
        $this->core=new NativeInspectionJobStore($db);
        $salt=wp_salt('auth');
        $this->scope=hash_hmac('sha256',DB_NAME.':'.$prefix.':'.ABSPATH,$salt);
        $this->cacheSecret=hash_hmac('sha256','inspection-cache:'.$this->scope,$salt);
    }
    private function root(): string
    {if($this->root===null)$this->root=InspectionScratch::root($this->scope);return $this->root;}
    public function analysisCache(): ?InspectionAnalysisCache
    {
        if($this->cache===null){try{$this->cache=new InspectionAnalysisCache($this->root(),$this->cacheSecret);}catch(\Throwable $e){return null;}}
        return $this->cache;
    }
    private function spool(string $token): InspectionFindingFiles
    {
        if(!is_array($this->job)||($this->job['token']??null)!==$token||($this->job['schema']??null)!==ProgressiveInspectionController::SCHEMA)throw new \RuntimeException('Report job mismatch');
        if($this->spool===null)$this->spool=new InspectionFindingFiles($this->root(),$token,$this->job);
        return $this->spool;
    }
    private function query(string $sql): int
    {$r=$this->db->query($sql);if($r===false||$this->db->last_error!=='')throw new \RuntimeException('Inspector storage unavailable');return (int)$r;}
    private function rows(string $sql): array
    {$r=$this->db->get_results($sql,ARRAY_A);if(!is_array($r)||$this->db->last_error!=='')throw new \RuntimeException('Inspector storage unavailable');return $r;}
    private function guard(): void
    {if((string)$this->db->get_var($this->db->prepare('SELECT IS_USED_LOCK(%s)=CONNECTION_ID()',$this->lock))!=='1'||$this->db->last_error!=='')throw new \RuntimeException('Inspector lock lost');}
    private function ensure(): void
    {
        $t="\x60{$this->table}\x60";$charset=$this->db->get_charset_collate();
        $this->query("CREATE TABLE IF NOT EXISTS $t (row_id bigint unsigned NOT NULL AUTO_INCREMENT, job_token char(64) NOT NULL, kind tinyint unsigned NOT NULL, state tinyint unsigned NOT NULL, severity tinyint unsigned NOT NULL, payload mediumtext NOT NULL, PRIMARY KEY (row_id), KEY job_work (job_token,kind,state,row_id), KEY job_findings (job_token,kind,severity,row_id), KEY job_entry (job_token,kind,row_id)) ENGINE=InnoDB $charset");
        $status=$this->rows($this->db->prepare('SHOW TABLE STATUS LIKE %s',$this->db->esc_like($this->table)));
        $columns=$this->rows("SHOW COLUMNS FROM $t");$indexes=$this->rows("SHOW INDEX FROM $t");
        $types=array_map(static function($v){return preg_replace('/\(\d+\)(?= unsigned$)/','',strtolower($v));},array_column($columns,'Type'));
        $keys=array();foreach($indexes as $index)$keys[$index['Key_name']][(int)$index['Seq_in_index']]=$index['Column_name'];
        foreach($keys as &$key){ksort($key);$key=array_values($key);}unset($key);ksort($keys);
        if(count($status)!==1||$status[0]['Name']!==$this->table||strcasecmp((string)$status[0]['Engine'],'InnoDB')!==0||
            array_column($columns,'Field')!==array('row_id','job_token','kind','state','severity','payload')||
            $types!==array('bigint unsigned','char(64)','tinyint unsigned','tinyint unsigned','tinyint unsigned','mediumtext')||
            array_column($columns,'Null')!==array('NO','NO','NO','NO','NO','NO')||
            $keys!==array('PRIMARY'=>array('row_id'),'job_entry'=>array('job_token','kind','row_id'),'job_findings'=>array('job_token','kind','severity','row_id'),'job_work'=>array('job_token','kind','state','row_id')))
            throw new \RuntimeException('Unexpected Inspector work schema');
    }
    public function exclusive(callable $work): string
    {
        $failure=null;
        $result=$this->core->exclusive(function()use($work,&$failure){
            $this->guard();$this->ensure();$this->guard();$this->query('START TRANSACTION');
            try{$result=$work($this);$this->guard();$this->query('COMMIT');return $result;}
            catch(\Throwable $e){$this->db->query('ROLLBACK');$failure=$e;return 'restricted';}
        });
        if($this->spool!==null){$this->spool->close();$this->spool=null;}
        if($failure!==null)throw $failure;return $result;
    }
    /** A claimed or paused unexpired scan must never be interrupted by reset. */
    public static function resetBlocked(?array $job,int $now): bool
    {
        if($job===null||($job['state']??null)==='reset_pending')return false;
        $state=$job['state']??null;
        if(!in_array($state,['preparing','ready','running','complete','incomplete','cancelled','stale','failed','expired'],true)||
            !is_int($job['expires']??null))throw new \RuntimeException('Inspector job state unavailable');
        return in_array($state,['preparing','ready','running'],true)&&$job['expires']>$now;
    }

    /** Explicit site-only reset. Invalidate all ratings and leases before deleting
     * temporary evidence. A committed reset_pending marker blocks subsequent
     * inspections until cleanup succeeds, including after an interrupted request. */
    public function resetRatings(): string
    {
        return $this->core->exclusive(function(){
            $this->guard();
            if(self::resetBlocked($this->core->read(),time()))return 'busy';
            $this->ensure();$this->guard();
            // Phase 1 atomically invalidates all saved grades and active report tokens.
            $this->query('START TRANSACTION');
            try{$this->core->beginReset();$this->guard();$this->query('COMMIT');}
            catch(\Throwable $e){$this->db->query('ROLLBACK');throw $e;}
            // Phase 2 removes only site-scoped Inspector traversal rows, report files
            // and disposable analysis slots. Bounded work; retry explicitly if partial.
            try{
                $done=false;
                for($i=0;$i<10;++$i){
                    $this->guard();
                    $n=$this->query($this->db->prepare("DELETE FROM \x60{$this->table}\x60 WHERE IS_USED_LOCK(%s)=CONNECTION_ID() ORDER BY row_id LIMIT 10000",$this->lock));
                    $this->guard();if($n<10000){$done=true;break;}
                }
                if(!$done)return 'partial';
                $root=InspectionScratch::root($this->scope,false);
                if($root!==null){
                    $done=false;
                    for($i=0;$i<64;++$i){
                        $this->guard();
                        if(InspectionFindingFiles::cleanup($root,'')){$done=true;break;}
                    }
                    if(!$done)return 'partial';
                    $this->guard();
                    if(InspectionScratch::resetDirectory($root.'/analysis-cache')!==null)
                        (new InspectionAnalysisCache($root,$this->cacheSecret))->clear();
                }
                $this->guard();
                // Do not remove the marker until all cleanup is confirmed.
                $this->core->finishReset();
                return 'reset';
            }catch(\Throwable $e){return 'partial';}
        });
    }
    public function read(): ?array{$this->job=$this->core->read();return $this->job;}
    public function write(array $job): void
    {
        $this->guard();
        if($this->spool!==null){
            if(($this->job['token']??null)!==$job['token'])throw new \RuntimeException('Report job changed');
            $job['report_bytes']=$this->spool->checkpoint($job['errors'],$job['warnings'],$job['filter_counts']);
        }
        $this->core->write($job);$this->job=$job;
    }
    private function payload(array $row): string
    {$p=json_encode($row,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);if(!is_string($p)||strlen($p)>32768)throw new \RuntimeException('Invalid work row');return $p;}
    private function decode(string $p): array
    {$r=json_decode($p,true,16);if(!is_array($r)||strlen($p)>32768)throw new \RuntimeException('Invalid work row');return $r;}
    public function cleanup(string $token): bool
    {
        $this->guard();$n=$this->query($this->db->prepare("DELETE FROM \x60{$this->table}\x60 WHERE job_token<>%s ORDER BY row_id LIMIT 10000",$token));$this->guard();$cache=$this->analysisCache();$pruned=$cache===null||$cache->prune();
        return InspectionFindingFiles::cleanup($this->root(),$token)&&$n<10000&&$pruned;
    }
    public function append(string $token,int $kind,array $rows): void
    {
        if($kind===2){$this->spool($token)->append($rows);return;}
        if($kind!==1)throw new \RuntimeException('Invalid work kind');
        // Only file/directory traversal metadata is written to the work table.
        foreach(array_chunk($rows,64) as $chunk){
            $params=array();$values=array();foreach($chunk as $r){$values[]='(%s,%d,0,%d,%s)';array_push($params,$token,$kind,0,$this->payload($r));}
            $this->guard();$n=$this->query($this->db->prepare("INSERT INTO \x60{$this->table}\x60 (job_token,kind,state,severity,payload) VALUES ".implode(',',$values),$params));
            if($n!==count($chunk))throw new \RuntimeException('Inspector row write unconfirmed');$this->guard();
        }
    }
    public function next(string $token,bool $verify,int $after=0): ?array
    {
        $sql=$verify?"SELECT row_id,payload FROM \x60{$this->table}\x60 WHERE job_token=%s AND kind=1 AND row_id>%d ORDER BY row_id LIMIT 1":"SELECT row_id,payload FROM \x60{$this->table}\x60 WHERE job_token=%s AND kind=1 AND state=0 AND row_id>%d ORDER BY row_id LIMIT 1";
        $r=$this->rows($this->db->prepare($sql,$token,$after));return $r?array('id'=>(int)$r[0]['row_id'],'entry'=>$this->decode($r[0]['payload'])):null;
    }
    public function update(string $token,int $id,array $entry,bool $done): void
    {
        $this->guard();$n=$this->query($this->db->prepare("UPDATE \x60{$this->table}\x60 SET payload=%s,state=%d WHERE job_token=%s AND kind=1 AND row_id=%d",$this->payload($entry),$done?1:0,$token,$id));
        if($n!==1)throw new \RuntimeException('Inspector cursor write unconfirmed');$this->guard();
    }
    public function findings(string $token,string $filter,int $offset,int $size): array
    {
        if(!in_array($filter,FindingAssessment::filters(),true)||!in_array($size,array(5,10,20,50),true)||$offset<0)throw new \RuntimeException('Invalid page');
        return $this->spool($token)->page($filter,$offset,$size);
    }
}
