<?php
/**
 * Progressive inspection store definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' )) {
exit;
}
require_once __DIR__ . '/interface-inspectionjobstore.php';
require_once __DIR__ . '/class-inspectionfindingfiles.php';
require_once __DIR__ . '/class-inspectionanalysiscache.php';
require_once __DIR__ . '/interface-progressiveworkstore.php';
require_once __DIR__ . '/class-inspectionstoragefailure.php';

/**
 * Native progressive store class.
 */
final class NativeProgressiveStore implements ProgressiveWorkStore
{
    /**
     * Core.
     *
     * @var mixed
     */
    private $core;
    /**
     * Db.
     *
     * @var mixed
     */
    private $db;
    /**
     * Table.
     *
     * @var mixed
     */
    private $table;
    /**
     * Lock.
     *
     * @var mixed
     */
    private $lock;
    /**
     * Scope.
     *
     * @var mixed
     */
    private $scope;
    /**
     * Root.
     *
     * @var mixed
     */
    private $root;
    /**
     * Job.
     *
     * @var mixed
     */
    private $job;
    /**
     * Spool.
     *
     * @var mixed
     */
    private $spool;
    /**
     * Cache.
     *
     * @var mixed
     */
    private $cache;
    /**
     * Cache secret.
     *
     * @var mixed
     */
    private $cache_secret;
    /**
     * Initialize the instance.
     *
     * @param mixed $db Db.
     * @throws \RuntimeException On failure.
     */
    public function __construct( $db )
    {
        $prefix = $db->prefix;
        if ( ! is_string( $prefix ) || ! preg_match( '/\A[A-Za-z0-9_]+\z/D',$prefix ) || strlen( $prefix . 'uibms_wpi_inspect_rows' ) > 64) {
throw new \RuntimeException( 'Unsupported prefix' );
        }
        $this->db = $db;
$this->table = $prefix . 'uibms_wpi_inspect_rows';
        $this->lock = 'wpx:' . substr( hash( 'sha256',DB_NAME . ':' . $prefix ),0,60 );
        $this->core = new NativeInspectionJobStore( $db );
        $salt = wp_salt( 'auth' );
        $this->scope = hash_hmac( 'sha256',DB_NAME . ':' . $prefix . ':' . ABSPATH,$salt );
        $this->cache_secret = hash_hmac( 'sha256','inspection-cache:' . $this->scope,$salt );
    }
    /**
     * Root.
     *
     * @return string
     */
    private function root(): string
    {
if (null === $this->root) {
$this->root = InspectionScratch::root( $this->scope );
    }return $this->root;}
    /**
     * Analysis cache.
     *
     * @return InspectionAnalysisCache|null
     */
    public function analysis_cache(): ?InspectionAnalysisCache
    {
        if ( null === $this->cache ) {
            try {
                $this->cache = new InspectionAnalysisCache( $this->root(),$this->cache_secret );} catch ( \Throwable $e ) {
                return null;}
        }
        return $this->cache;
    }
    /**
     * Spool.
     *
     * @param string $token Token.
     * @throws \RuntimeException On failure.
     * @return InspectionFindingFiles
     */
    private function spool( string $token ): InspectionFindingFiles
    {
        if ( ! is_array( $this->job ) || ($this->job['token'] ?? null) !== $token || ($this->job['schema'] ?? null) !== ProgressiveInspectionController::SCHEMA) {
throw new \RuntimeException( 'Report job mismatch' );
        }
        if (null === $this->spool) {
$this->spool = new InspectionFindingFiles( $this->root(),$token,$this->job );
        }
        return $this->spool;
    }
    /**
     * Query.
     *
     * @param string $sql Sql.
     * @throws \RuntimeException On failure.
     * @return int
     */
    private function query( string $sql ): int
    {
$r = $this->db->query( $sql );
if (false === $r || '' !== $this->db->last_error) {
throw new \RuntimeException( 'Inspector storage unavailable' );
    }return (int) $r;}
    /**
     * Rows.
     *
     * @param string $sql Sql.
     * @throws \RuntimeException On failure.
     * @return array
     */
    private function rows( string $sql ): array
    {
$r = $this->db->get_results( $sql,ARRAY_A );
if ( ! is_array( $r ) || '' !== $this->db->last_error) {
throw new \RuntimeException( 'Inspector storage unavailable' );
    }return $r;}
    /**
     * Guard.
     *
     * @throws \RuntimeException On failure.
     */
    private function guard(): void
    {
if ((string) $this->db->get_var( $this->db->prepare( 'SELECT IS_USED_LOCK(%s)=CONNECTION_ID()',$this->lock ) ) !== '1' || '' !== $this->db->last_error) {
throw new \RuntimeException( 'Inspector lock lost' );
    }}
    /**
     * Ensure.
     *
     * @throws \RuntimeException On failure.
     */
    private function ensure(): void
    {
        $t = "\x60{$this->table}\x60";
$charset = $this->db->get_charset_collate();
        $this->query( "CREATE TABLE IF NOT EXISTS $t (row_id bigint unsigned NOT NULL AUTO_INCREMENT, job_token char(64) NOT NULL, kind tinyint unsigned NOT NULL, state tinyint unsigned NOT NULL, severity tinyint unsigned NOT NULL, payload mediumtext NOT NULL, PRIMARY KEY (row_id), KEY job_work (job_token,kind,state,row_id), KEY job_findings (job_token,kind,severity,row_id), KEY job_entry (job_token,kind,row_id)) ENGINE=InnoDB $charset" );
        $status = $this->rows( $this->db->prepare( 'SHOW TABLE STATUS LIKE %s',$this->db->esc_like( $this->table ) ) );
        $columns = $this->rows( "SHOW COLUMNS FROM $t" );
$indexes = $this->rows( "SHOW INDEX FROM $t" );
        $types = array_map(
            static function ( $v ) {
            return preg_replace( '/\(\d+\)(?= unsigned$)/','',strtolower( $v ) );
            },
            array_column( $columns,'Type' ) 
        );
        $keys = array();
foreach ($indexes as $index) {
$keys[ $index['Key_name'] ][ (int) $index['Seq_in_index'] ] = $index['Column_name'];
        }
        foreach ( $keys as &$key ) {
            ksort( $key );
$key = array_values( $key );
}unset( $key );
ksort( $keys );
        $expected_keys = array(
            'PRIMARY' => array( 'row_id' ),
            'job_entry' => array( 'job_token', 'kind', 'row_id' ),
            'job_findings' => array( 'job_token', 'kind', 'severity', 'row_id' ),
            'job_work' => array( 'job_token', 'kind', 'state', 'row_id' ),
        );
        if ( 1 !== count( $status ) || $status[0]['Name'] !== $this->table || 0 !== strcasecmp( (string) $status[0]['Engine'], 'InnoDB' ) ||
            array( 'row_id', 'job_token', 'kind', 'state', 'severity', 'payload' ) !== array_column( $columns, 'Field' ) ||
            array( 'bigint unsigned', 'char(64)', 'tinyint unsigned', 'tinyint unsigned', 'tinyint unsigned', 'mediumtext' ) !== $types ||
            array( 'NO', 'NO', 'NO', 'NO', 'NO', 'NO' ) !== array_column( $columns, 'Null' ) ||
            $expected_keys !== $keys ) {
            throw new \RuntimeException( 'Unexpected Inspector work schema' );
        }
    }
    /**
     * Exclusive.
     *
     * @param callable $work Work.
     * @throws InspectionStorageFailure On failure.
     * @return string
     */
    public function exclusive( callable $work ): string
    {
        $failure = null;
        $result = $this->core->exclusive(
            function () use ( $work, &$failure ) {
                $this->guard();
            $this->ensure();
            $this->guard();
            $this->query( 'START TRANSACTION' );
                try {
                    $result = $work( $this );
            $this->guard();
            $this->query( 'COMMIT' );
            return $result;} catch ( \Throwable $e ) {
                    $this->db->query( 'ROLLBACK' );
            $failure = $e;
            return 'restricted';}
            }
        );
        if ( null !== $this->spool ) {
            $this->spool->close();
$this->spool = null;}
        if (null !== $failure) {
throw $failure;
        }return $result;
    }
    /**
     * A claimed or paused unexpired scan must never be interrupted by reset.
     *
     * @param array|null $job Job.
     * @param int        $now Now.
     * @return bool
     */
    public static function reset_blocked( ?array $job, int $now ): bool
    {
        // Only a recognizable live lease can block explicit reset. Historical,
        // terminal or malformed cursors are not resumable by the current scanner.
        // The exclusive reset gate/legacy lock already prevents in-flight writes.
        if (null === $job) {
return false;
        }
        return in_array( $job['state'] ?? null,array('preparing','ready','running'),true ) &&
            is_int( $job['expires'] ?? null ) && $job['expires'] > $now;
    }

    /**
     * Explicit site-only reset. Invalidate all ratings and leases before deleting
     * temporary evidence. A committed reset_pending marker blocks subsequent
     * inspections until cleanup succeeds, including after an interrupted request.
     *
     * @return string
     */
    public function reset_ratings(): string
    {
        return $this->core->exclusive(
            function () {
                $this->guard();
                if (self::reset_blocked( $this->core->read(),time() )) {
            return 'busy';
                }
                $this->ensure();
            $this->guard();
            // Phase 1 atomically invalidates all saved grades and active report tokens.
            $this->query( 'START TRANSACTION' );
                try {
                    $this->core->begin_reset();
            $this->guard();
            $this->query( 'COMMIT' );} catch ( \Throwable $e ) {
                    $this->db->query( 'ROLLBACK' );
            throw $e;}
            // Phase 2 removes only site-scoped Inspector traversal rows, report files
            // and disposable analysis slots. Bounded work; retry explicitly if partial.
            try {
                        $done = false;
                        for ( $i = 0;$i < 10;++$i ) {
                            $this->guard();
                            $n = $this->query( $this->db->prepare( "DELETE FROM \x60{$this->table}\x60 WHERE IS_USED_LOCK(%s)=CONNECTION_ID() ORDER BY row_id LIMIT 10000",$this->lock ) );
                            $this->guard();if ( $n < 10000 ) {
                                $done = true;
            break;}
                        }
                        if ( ! $done) {
            return 'partial';
                        }
                        $root = InspectionScratch::root( $this->scope,false );
                        if ( null !== $root ) {
                            $done = false;
                            for ( $i = 0;$i < 64;++$i ) {
                                $this->guard();
                                if ( InspectionFindingFiles::cleanup( $root,'' ) ) {
                                    $done = true;
            break;}
                            }
                            if ( ! $done) {
            return 'partial';
                            }
                            $this->guard();
                            if (InspectionScratch::reset_directory( $root . '/analysis-cache' ) !== null) {
            ( new InspectionAnalysisCache( $root,$this->cache_secret ) )->clear();
                            }
                        }
                        $this->guard();
                // Do not remove the marker until all cleanup is confirmed.
                $this->core->finish_reset();
                        return 'reset';
                    } catch ( \Throwable $e ) {
                        return 'partial';}
            }
        );
    }
    /**
     * Read.
     *
     * @return array|null
     */
    public function read(): ?array{
$this->job = $this->core->read();
return $this->job;}
    /**
     * Write.
     *
     * @param array $job Job.
     * @throws \RuntimeException On failure.
     */
    public function write( array $job ): void
    {
        $this->guard();
        if ( null !== $this->spool ) {
            if (($this->job['token'] ?? null) !== $job['token']) {
throw new \RuntimeException( 'Report job changed' );
            }
            $job['report_bytes'] = $this->spool->checkpoint( $job['errors'],$job['warnings'],$job['filter_counts'] );
        }
        $this->core->write( $job );
$this->job = $job;
    }
    /**
     * Payload.
     *
     * @param array $row Row.
     * @throws \RuntimeException On failure.
     * @return string
     */
    private function payload( array $row ): string
    {
$p = wp_json_encode( $row,JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
if ( ! is_string( $p ) || strlen( $p ) > 32768) {
throw new \RuntimeException( 'Invalid work row' );
    }return $p;}
    /**
     * Decode.
     *
     * @param string $p P.
     * @throws \RuntimeException On failure.
     * @return array
     */
    private function decode( string $p ): array
    {
$r = json_decode( $p,true,16 );
if ( ! is_array( $r ) || strlen( $p ) > 32768) {
throw new \RuntimeException( 'Invalid work row' );
    }return $r;}
    /**
     * Cleanup.
     *
     * @param string $token Token.
     * @return bool
     */
    public function cleanup( string $token ): bool
    {
        $this->guard();
$n = $this->query( $this->db->prepare( "DELETE FROM \x60{$this->table}\x60 WHERE job_token<>%s ORDER BY row_id LIMIT 10000",$token ) );
$this->guard();
$cache = $this->analysis_cache();
$pruned = null === $cache || $cache->prune();
        return InspectionFindingFiles::cleanup( $this->root(),$token ) && $n < 10000 && $pruned;
    }
    /**
     * Append.
     *
     * @param string $token Token.
     * @param int    $kind Kind.
     * @param array  $rows Rows.
     * @throws \RuntimeException On failure.
     */
    public function append( string $token, int $kind, array $rows ): void
    {
        if ( 2 === $kind ) {
            $this->spool( $token )->append( $rows );
return;}
        if (1 !== $kind) {
throw new \RuntimeException( 'Invalid work kind' );
        }
        // Only file/directory traversal metadata is written to the work table.
        foreach ( array_chunk( $rows,64 ) as $chunk ) {
            $params = array();
$values = array();foreach ( $chunk as $r ) {
                $values[] = '(%s,%d,0,%d,%s)';
array_push( $params,$token,$kind,0,$this->payload( $r ) );}
            $this->guard();
$n = $this->query( $this->db->prepare( "INSERT INTO \x60{$this->table}\x60 (job_token,kind,state,severity,payload) VALUES " . implode( ',',$values ),$params ) );
            if (count( $chunk ) !== $n) {
throw new \RuntimeException( 'Inspector row write unconfirmed' );
            }$this->guard();
        }
    }
    /**
     * Next.
     *
     * @param string $token Token.
     * @param bool   $verify Verify.
     * @param int    $after After.
     * @return array|null
     */
    public function next( string $token, bool $verify, int $after = 0 ): ?array
    {
        $sql = $verify ? "SELECT row_id,payload FROM \x60{$this->table}\x60 WHERE job_token=%s AND kind=1 AND row_id>%d ORDER BY row_id LIMIT 1" : "SELECT row_id,payload FROM \x60{$this->table}\x60 WHERE job_token=%s AND kind=1 AND state=0 AND row_id>%d ORDER BY row_id LIMIT 1";
        $r = $this->rows( $this->db->prepare( $sql,$token,$after ) );return $r ? array(
        'id' => (int) $r[0]['row_id'],
        'entry' => $this->decode( $r[0]['payload'] ),
        ) : null;
    }
    /**
     * Update.
     *
     * @param string $token Token.
     * @param int    $id Id.
     * @param array  $entry Entry.
     * @param bool   $done Done.
     * @throws \RuntimeException On failure.
     */
    public function update( string $token, int $id, array $entry, bool $done ): void
    {
        $this->guard();
$n = $this->query( $this->db->prepare( "UPDATE \x60{$this->table}\x60 SET payload=%s,state=%d WHERE job_token=%s AND kind=1 AND row_id=%d",$this->payload( $entry ),$done ? 1 : 0,$token,$id ) );
        if (1 !== $n) {
throw new \RuntimeException( 'Inspector cursor write unconfirmed' );
        }$this->guard();
    }
    /**
     * Findings.
     *
     * @param string $token Token.
     * @param string $filter Filter.
     * @param int    $offset Offset.
     * @param int    $size Size.
     * @throws \RuntimeException On failure.
     * @return array
     */
    public function findings( string $token, string $filter, int $offset, int $size ): array
    {
        if ( ! in_array( $filter,FindingAssessment::filters(),true ) || ! in_array( $size,array(5,10,20,50),true ) || $offset < 0) {
throw new \RuntimeException( 'Invalid page' );
        }
        return $this->spool( $token )->page( $filter,$offset,$size );
    }
}
