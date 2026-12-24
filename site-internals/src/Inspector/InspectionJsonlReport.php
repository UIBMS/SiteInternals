<?php
namespace UIBMS\WPInternals\Inspector;

if (!defined('ABSPATH')) exit;
require_once __DIR__.'/InspectionFindingFiles.php';

/** Fixed server-derived candidates; never accept a browser-supplied path. */
final class InspectionReportStorage
{
    const LOCATIONS=['web-parent','wp-parent','wp-temp','system-temp'];

    private static function webRoots(): array
    {
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Server-provided path, resolved and verified as a local directory, never used as a URL.
        $document=isset($_SERVER['DOCUMENT_ROOT'])&&is_string($_SERVER['DOCUMENT_ROOT'])?wp_unslash($_SERVER['DOCUMENT_ROOT']):'';
        $roots=[];
        foreach([ABSPATH,$document] as $path){
            if($path==='')continue;
            $real=@realpath($path);
            if(!is_string($real)||!is_dir($real))throw new InspectionReportFailure('storage_report_path');
            $roots[]=rtrim(InspectionScratch::canonical($real),'/');
        }
        return $roots;
    }
    private static function base(string $location): ?string
    {
        $roots=self::webRoots();
        $path=$location==='web-parent'&&isset($roots[1])?dirname($roots[1]):
            ($location==='wp-parent'?dirname($roots[0]):
            ($location==='wp-temp'&&defined('WP_TEMP_DIR')&&is_string(WP_TEMP_DIR)?WP_TEMP_DIR:
            ($location==='system-temp'?sys_get_temp_dir():'')));
        if($path==='')return null;
        $real=@realpath($path);
        if(!is_string($real)||!is_dir($real))return null;
        $real=rtrim(InspectionScratch::canonical($real),'/');
        if($real===''||preg_match('/\A[A-Za-z]:\z/D',$real)||$real===dirname($real))return null;
        $check=DIRECTORY_SEPARATOR==='\\'?strtolower($real):$real;
        foreach($roots as $web){
            $web=DIRECTORY_SEPARATOR==='\\'?strtolower($web):$web;
            if($check===$web||strpos($check,$web.'/')===0)return null;
        }
        return $real;
    }
    public static function siteRoot(string $scope,string $location,bool $create,bool $reset=false): ?string
    {
        if(!preg_match('/\A[a-f0-9]{64}\z/D',$scope)||!in_array($location,self::LOCATIONS,true))
            throw new InspectionReportFailure('storage_report_path');
        $base=self::base($location);if($base===null)return null;
        $path=$base.'/.uibms-wpi-reports-'.$scope;
        clearstatcache(true,$path);
        if(!$create&&!file_exists($path)&&!is_link($path))return null;
        try{return $reset?InspectionScratch::resetDirectory($path):InspectionScratch::directory($path,$create);}
        catch(\Throwable $e){throw new InspectionReportFailure('storage_report_path');}
    }
    public static function pluginRoot(string $scope,string $plugin,string $location,bool $create): ?string
    {
        if(!preg_match('/\A[a-f0-9]{64}\z/D',$plugin))throw new InspectionReportFailure('storage_report_path');
        $root=self::siteRoot($scope,$location,$create);if($root===null)return null;
        $path=$root.'/plugin-'.$plugin;clearstatcache(true,$path);
        if(!$create&&!file_exists($path)&&!is_link($path))return null;
        try{return InspectionScratch::directory($path,$create);}
        catch(\Throwable $e){throw new InspectionReportFailure('storage_report_path');}
    }
}

/** One newline-delimited JSON finding file per lease. SQL commits the exact byte
 * extent and aggregate counts; a failed batch's tail is truncated before reuse.
 * No per-category index files. Signed cursors make sequential paging linear. */
final class InspectionJsonlReport
{
    const FORMAT='jsonl1';
    const MAX_BYTES=PHP_INT_MAX; // Native stream offset range, not an arbitrary report-size limit.
    /** Bound individual I/O buffers, never total report size or finding count. */
    private const STREAM_CHUNK_BYTES = 65536;
    private $path,$token,$bytes,$counts,$handle=null,$write=false;

    public function __construct(string $root,array $job)
    {
        $this->token=$job['token']??'';
        $this->bytes=$job['report_bytes']??0;
        if(!preg_match('/\A[a-f0-9]{64}\z/D',$this->token)||!is_int($this->bytes)||$this->bytes<0||$this->bytes>self::MAX_BYTES)
            throw new InspectionReportFailure('storage_report_data');
        $this->path=$root.'/report-'.$this->token.'.jsonl';
        $this->counts=['all'=>($job['errors']??0)+($job['warnings']??0),'error'=>$job['errors']??0,'warning'=>$job['warnings']??0]+($job['filter_counts']??FindingAssessment::counts());
        if(array_keys($this->counts)!==FindingAssessment::filters())throw new InspectionReportFailure('storage_report_data');
        foreach($this->counts as $n)if(!is_int($n)||$n<0||$n>$this->counts['all'])throw new InspectionReportFailure('storage_report_data');
    }
    private function open(bool $write,bool $create=false): void
    {
        if(is_resource($this->handle)){
            if($write&&!$this->write)throw new InspectionReportFailure('storage_report_data');
            return;
        }
        clearstatcache(true,$this->path);
        if(!$create&&!file_exists($this->path)&&!is_link($this->path))throw new InspectionReportFailure('storage_report_lost');
        try{$this->handle=InspectionScratch::open($this->path,$create,$write,$create);}
        catch(\Throwable $e){throw new InspectionReportFailure('storage_report_path');}
        $this->write=$write;
        $stat=@fstat($this->handle);
        if(!$stat)throw new InspectionReportFailure('storage_report_io');
        if($stat['size']<$this->bytes)throw new InspectionReportFailure('storage_report_lost');
        if($write){
            if($stat['size']!==$this->bytes&&!@ftruncate($this->handle,$this->bytes))throw new InspectionReportFailure('storage_report_io');
            if(@fseek($this->handle,$this->bytes)!==0)throw new InspectionReportFailure('storage_report_io');
        }
    }
    private function writeBytes(string $data): void
    {
        for($offset=0,$length=strlen($data);$offset<$length;){
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Write to verified local descriptor; offsets must match committed bytes.
            $n=@fwrite($this->handle,substr( $data, $offset, self::STREAM_CHUNK_BYTES ));
            if(!is_int($n)||$n<=0)throw new InspectionReportFailure('storage_report_io');
            $offset+=$n;
        }
    }
    /** Preflight the actual new report file, not just is_writable(). */
    public function initialize(): void
    {
        if($this->bytes!==0||$this->counts['all']!==0||file_exists($this->path)||is_link($this->path))
            throw new InspectionReportFailure('storage_report_data');
        try{
            $this->open(true,true);$probe="{\"probe\":true}\n";$this->writeBytes($probe);
            if(!@fflush($this->handle)||@fseek($this->handle,0)!==0||@fgets($this->handle,32)!==$probe||
                !@ftruncate($this->handle,0)||!@fflush($this->handle)||@fseek($this->handle,0)!==0)
                throw new InspectionReportFailure('storage_report_io');
            $stat=@fstat($this->handle);if(!$stat||$stat['size']!==0)throw new InspectionReportFailure('storage_report_io');
        }finally{$this->close();}
    }
    public function append(array $rows): void
    {
        if(!$rows)return;
        // A retry starts at the preceding complete file, not at a partly written JSON line.
        $bytes=$this->bytes;$counts=$this->counts;
        for($attempt=0;;++$attempt){
            try{$this->appendRows($rows);$this->flush();return;}
            catch(InspectionReportFailure $e){
                $this->close();$this->bytes=$bytes;$this->counts=$counts;
                if($attempt>=1||$e->reason()==='storage_report_data')throw $e;
            }
        }
    }
    /**
     * Encode one finding. Preserve invalid UTF-8 message bytes as base64 alongside
     * the displayable text rather than discarding an entire plugin report.
     *
     * @param array $row Classified finding.
     * @return string
     */
    private static function encode_row( array $row ): string {
        if ( ! in_array( $row['type'] ?? null, array( 'error', 'warning' ), true ) ||
            ! in_array( $row['category'] ?? null, FindingAssessment::CATEGORIES, true ) ||
            ! in_array( $row['status'] ?? null, FindingAssessment::STATUSES, true ) ||
            ! in_array( $row['level'] ?? null, FindingAssessment::LEVELS, true ) ) {
            throw new InspectionReportFailure( 'storage_report_data' );
        }
        $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
        // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Native JSON error status is needed to preserve invalid UTF-8 bytes before substitution.
        $encoded = json_encode( $row, $flags );
        if ( false === $encoded && JSON_ERROR_UTF8 === json_last_error() ) {
            if ( is_string( $row['message'] ?? null ) && 1 !== preg_match( '//u', $row['message'] ) ) {
                // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Preserve the exact non-UTF-8 diagnostic bytes as inert report evidence.
                $row['original_message_base64'] = base64_encode( $row['message'] );
            }
            foreach ( $row['evidence'] ?? array() as $key => $evidence ) {
                if ( is_string( $evidence['message'] ?? null ) && 1 !== preg_match( '//u', $evidence['message'] ) ) {
                    // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Preserve the exact non-UTF-8 diagnostic bytes as inert report evidence.
                    $row['evidence'][ $key ]['original_message_base64'] = base64_encode( $evidence['message'] );
                }
            }
            $row['encoding_repaired'] = true;
            // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Encode with native invalid UTF-8 substitution after preserving the original diagnostic bytes.
            $encoded = json_encode( $row, $flags | JSON_INVALID_UTF8_SUBSTITUTE );
        }
        if ( ! is_string( $encoded ) ) {
            throw new InspectionReportFailure( 'storage_report_data' );
        }
        return $encoded;
    }

    /**
     * Write complete JSON lines without a finding-size cutoff. The write buffer
     * is bounded independently of the size of any individual finding.
     *
     * @param array $rows Classified findings.
     * @return void
     */
    private function appendRows( array $rows ): void {
        clearstatcache( true, $this->path );
        // A vanished empty preflight file has no evidence to lose.
        $create = 0 === $this->bytes && ! file_exists( $this->path ) && ! is_link( $this->path );
        $this->open( true, $create );
        $data = '';
        foreach ( $rows as $row ) {
            $line = self::encode_row( $row ) . "\n";
            if ( strlen( $line ) > self::MAX_BYTES - $this->bytes - strlen( $data ) ) {
                throw new InspectionWorkerFailure( 'limited' );
            }
            foreach ( FindingAssessment::rowFilters( $row ) as $filter ) {
                if ( ! array_key_exists( $filter, $this->counts ) ) {
                    throw new InspectionReportFailure( 'storage_report_data' );
                }
                ++$this->counts[ $filter ];
            }
            if ( strlen( $data ) + strlen( $line ) > self::STREAM_CHUNK_BYTES && '' !== $data ) {
                $this->writeBytes( $data );
                $this->bytes += strlen( $data );
                $data = '';
            }
            if ( strlen( $line ) >= self::STREAM_CHUNK_BYTES ) {
                $this->writeBytes( $line );
                $this->bytes += strlen( $line );
            } else {
                $data .= $line;
            }
        }
        if ( '' !== $data ) {
            $this->writeBytes( $data );
            $this->bytes += strlen( $data );
        }
    }

    /**
     * Check that a relocation can retain every already recorded finding.
     * An absent empty preflight file is recoverable; a lost nonempty file is not.
     *
     * @return void
     */
    public function verify_relocation_source(): void {
        $this->close();
        if ( 0 === $this->bytes ) {
            if ( 0 !== $this->counts['all'] ) {
                throw new InspectionReportFailure( 'storage_report_data' );
            }
            return;
        }
        try {
            $this->checkCommitted();
        } finally {
            $this->close();
        }
    }

    /**
     * Copy the exact verified prefix to another private report root. The old
     * file is retained until the database commits the new location.
     *
     * @param string $root Verified destination plugin root.
     * @return self
     */
    public function relocate( string $root ): self {
        $root = InspectionScratch::directory( $root, false );
        if ( InspectionScratch::canonical( dirname( $this->path ) ) === InspectionScratch::canonical( $root ) ) {
            throw new InspectionReportFailure( 'storage_report_path' );
        }
        $this->close();
        $new = new self( $root, array( 'token' => $this->token ) );
        try {
            if ( $this->bytes > 0 ) {
                $this->checkCommitted();
                if ( 0 !== @fseek( $this->handle, 0 ) ) {
                    throw new InspectionReportFailure( 'storage_report_io' );
                }
            }
            // A previous rolled-back migration may have left this token here.
            // Only a verified private regular file is reused and truncated.
            clearstatcache( true, $new->path );
            $new->open( true, ! file_exists( $new->path ) && ! is_link( $new->path ) );
            while ( $new->bytes < $this->bytes ) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Read only the verified checkpoint extent.
                $part = @fread( $this->handle, min( self::STREAM_CHUNK_BYTES, $this->bytes - $new->bytes ) );
                if ( ! is_string( $part ) || '' === $part ) {
                    throw new InspectionReportFailure( 'storage_report_io' );
                }
                $new->writeBytes( $part );
                $new->bytes += strlen( $part );
            }
            $new->counts = $this->counts;
            $new->flush();
            $new->checkCommitted();
            if ( 0 !== @fseek( $new->handle, $new->bytes ) ) {
                throw new InspectionReportFailure( 'storage_report_io' );
            }
            return $new;
        } catch ( \Throwable $exception ) {
            $new->close();
            throw $exception;
        } finally {
            $this->close();
        }
    }

    /**
     * Read a complete line in bounded stream chunks, never past the SQL extent.
     *
     * @param int $byte Current byte offset, updated after the read.
     * @return string
     */
    private function read_line( int &$byte ): string {
        $line = '';
        while ( $byte < $this->bytes ) {
            $part = @fgets( $this->handle, min( self::STREAM_CHUNK_BYTES, $this->bytes - $byte ) + 1 );
            if ( ! is_string( $part ) || '' === $part ) {
                throw new InspectionReportFailure( 'storage_report_io' );
            }
            $byte += strlen( $part );
            $line .= $part;
            if ( "\n" === substr( $part, -1 ) ) {
                return $line;
            }
        }
        throw new InspectionReportFailure( 'storage_report_io' );
    }
    public function checkpoint(int $errors,int $warnings,array $counts=[]): int
    {
        if($this->counts!==(['all'=>$errors+$warnings,'error'=>$errors,'warning'=>$warnings]+$counts))
            throw new InspectionReportFailure('storage_report_data');
        $this->flush();
        return $this->bytes;
    }
    private function flush(): void
    {
        if(is_resource($this->handle)&&$this->write){
            if(!@fflush($this->handle))throw new InspectionReportFailure('storage_report_io');
            // Flush succeeded; clear cached path metadata before checking the descriptor.
            clearstatcache(true,$this->path);
            $stat=@fstat($this->handle);
            if(!$stat||$stat['size']!==$this->bytes)throw new InspectionReportFailure('storage_report_io');
        }
    }
    public function checkCommitted(): void
    {
        $this->open(false);
        if($this->bytes===0){if($this->counts['all']!==0)throw new InspectionReportFailure('storage_report_data');return;}
        if(@fseek($this->handle,$this->bytes-1)!==0||@fgetc($this->handle)!=="\n")throw new InspectionReportFailure('storage_report_io');
    }
    /** Return a verified read descriptor for streaming exactly the committed bytes. */
    public function download(): array
    {
        $this->checkCommitted();
        if(@fseek($this->handle,0)!==0)throw new InspectionReportFailure('storage_report_io');
        $handle=$this->handle;$this->handle=null;
        return ['handle'=>$handle,'bytes'=>$this->bytes];
    }
    private function signature(string $filter,int $offset,int $byte): string
    {return hash_hmac('sha256',implode("\n",[$this->token,$this->bytes,$filter,$offset,$byte]),wp_salt('auth'));}
    private function cursor(string $filter,int $offset,int $byte): string
    {return $offset.'.'.$byte.'.'.$this->signature($filter,$offset,$byte);}
    /** Invalid/unrelated cursors are harmless: start from verified byte zero. */
    private function resume(string $cursor,string $filter,int $offset): array
    {
        if(preg_match('/\A([0-9]{1,14})\.([0-9]{1,14})\.([a-f0-9]{64})\z/D',$cursor,$m)!==1)return [0,0];
        $n=(int)$m[1];$byte=(int)$m[2];
        if($n>$offset||$byte>$this->bytes||!hash_equals($this->signature($filter,$n,$byte),$m[3]))return [0,0];
        return [$n,$byte];
    }
    public function slice(string $filter,int $offset,int $size,string $cursor=''): array
    {
        if(!array_key_exists($filter,$this->counts)||$offset<0||$size<1||$size>50)
            throw new InspectionReportFailure('storage_report_data');
        $wanted=min($size,max(0,$this->counts[$filter]-$offset));$rows=[];
        $this->checkCommitted();
        if(!$wanted)return ['rows'=>[],'next_cursor'=>''];[$matched,$byte]=$this->resume($cursor,$filter,$offset);
        if(@fseek($this->handle,$byte)!==0)throw new InspectionReportFailure('storage_report_io');
        while($byte<$this->bytes&&count($rows)<$wanted){
            $line = $this->read_line( $byte );
            $row = json_decode( $line, true, 16 );
            if(!is_array($row)||!in_array($row['type']??null,['error','warning'],true)||!in_array($row['category']??null,FindingAssessment::CATEGORIES,true)||!in_array($row['status']??null,FindingAssessment::STATUSES,true)||!in_array($row['level']??null,FindingAssessment::LEVELS,true))
                throw new InspectionReportFailure('storage_report_data');
            if($filter!=='all'&&!in_array($filter,FindingAssessment::rowFilters($row),true))continue;
            if($matched++>=$offset)$rows[]=$row;
        }
        if(count($rows)!==$wanted)throw new InspectionReportFailure('storage_report_data');
        return ['rows'=>$rows,'next_cursor'=>$offset+$wanted<$this->counts[$filter]?$this->cursor($filter,$offset+$wanted,$byte):''];
    }
    public function close(): void
    {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close verified descriptor.
        if(is_resource($this->handle))@fclose($this->handle);
        $this->handle=null;
    }
    public function __destruct(){$this->close();}

    /** Only known report files in the exact verified plugin root. Never remove unknown entries. */
    public static function cleanup(string $root,array $keep,bool $strict=false): void
    {
        $entries=@scandir($root);
        if(!is_array($entries))throw new InspectionReportFailure('storage_report_path');
        $failed=false;
        foreach($entries as $name){
            if(!preg_match('/\Areport-([a-f0-9]{64})\.jsonl\z/D',$name,$m)||in_array($m[1],$keep,true))continue;
            $path=$root.'/'.$name;
            try{
                if(!file_exists($path)&&!is_link($path))continue;
                $h=InspectionScratch::open($path,false,false);
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close verified descriptor before removing on Windows.
                @fclose($h);
                // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Remove only this verified plugin report file; no filtered path or recursive removal.
                if(!@unlink($path)&&file_exists($path))throw new InspectionReportFailure('storage_report_io');
            }catch(\Throwable $e){$failed=true;}
        }
        if($strict&&$failed)throw new InspectionReportFailure('storage_report_path');
    }
}
