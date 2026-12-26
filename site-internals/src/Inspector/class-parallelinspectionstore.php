<?php
/**
 * Parallel inspection store definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' )) {
exit;
}
require_once __DIR__ . '/class-nativeprogressivestore.php';
require_once __DIR__ . '/class-inspectionjsonlreport.php';
require_once dirname( __DIR__ ) . '/Diagnostics/class-componentaccess.php';
use UIBMS\WPInternals\Diagnostics\ComponentAccess;

/**
 * Independent plugin claims and work rows. The site gate is a shared row lock
 * during ordinary batches, exclusive only for an explicitly confirmed reset.
 * Findings stay in separate private files. The existing rating index is locked
 * briefly only when a completed assessment is saved.
 */
final class ParallelInspectionStore implements ProgressiveWorkStore
{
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
     * Sessions.
     *
     * @var mixed
     */
    private $sessions;
    /**
     * Scores.
     *
     * @var mixed
     */
    private $scores;
    /**
     * Key.
     *
     * @var mixed
     */
    private $key;
    /**
     * Lock.
     *
     * @var mixed
     */
    private $lock;
    /**
     * Site scope.
     *
     * @var mixed
     */
    private $site_scope;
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
     * Report failed.
     *
     * @var mixed
     */
    private $report_failed = false;
    /**
     * Completed report.
     *
     * @var mixed
     */
    private $completed_report = false;
    /**
     * Report fault.
     *
     * @var mixed
     */
    private $report_fault = '';
    /**
     * Report location.
     *
     * @var mixed
     */
    private $report_location = null;
    private const GATE = '0000000000000000000000000000000000000000000000000000000000000000';
    private const READY = '{"state":"ready"}';
    private const PENDING = '{"state":"reset_pending"}';

    /**
     * Initialize the instance.
     *
     * @param mixed  $db Db.
     * @param string $file File.
     * @throws InspectionStorageFailure On failure.
     */
    public function __construct( $db, string $file = '' )
    {
        $prefix = $db->prefix;
        if ( ! is_string( $prefix ) || ! preg_match( '/\A[A-Za-z0-9_]+\z/D',$prefix ) || strlen( $prefix . 'uibms_wpi_inspect_sessions' ) > 64) {
throw new InspectionStorageFailure( 'storage_schema' );
        }
        $this->db = $db;
$this->table = $prefix . 'uibms_wpi_inspect_work';
$this->sessions = $prefix . 'uibms_wpi_inspect_sessions';
$this->scores = $prefix . 'uibms_wpi_inspect';
        $this->key = '' === $file ? self::GATE : hash( 'sha256',$file );
        $this->lock = 'wpxp:' . substr( hash( 'sha256',DB_NAME . ':' . $prefix . ':' . $this->key ),0,59 );
        $salt = wp_salt( 'auth' );
$this->site_scope = hash_hmac( 'sha256',DB_NAME . ':' . $prefix . ':' . ABSPATH,$salt );
        $this->cache_secret = hash_hmac( 'sha256','inspection-cache:' . $this->site_scope . ':' . $this->key,$salt );
    }
    /**
     * Allowed.
     *
     * @return bool
     */
    private function allowed(): bool
    {
return ! is_multisite() && ComponentAccess::allowed( 'components.plugins' );}
    /**
     * Site root.
     *
     * @return string
     */
    private function site_root(): string
    {
return InspectionScratch::root( $this->site_scope );}
    /**
     * Root.
     *
     * @throws InspectionStorageFailure On failure.
     * @return string
     */
    private function root(): string
    {
        if (self::GATE === $this->key) {
throw new InspectionStorageFailure( 'storage_session' );
        }
        if ( null === $this->root ) {
            try {
                $this->root = InspectionScratch::directory( $this->site_root() . '/plugin-' . $this->key );} catch ( \Throwable $e ) {
                throw new InspectionStorageFailure( 'storage_report_path' );}
        }
        return $this->root;
    }
    /**
     * Analysis cache.
     *
     * @return InspectionAnalysisCache|null
     */
    public function analysis_cache(): ?InspectionAnalysisCache
    {
        if ($this->report_failed || ($this->job['report_available'] ?? true) === false) {
return null;
        }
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
     * @throws InspectionStorageFailure On failure.
     * @throws InspectionWorkerFailure On worker limit failure.
     * @return mixed
     */
    private function spool( string $token )
    {
        if ( ! is_array( $this->job ) || ($this->job['token'] ?? null) !== $token || ($this->job['schema'] ?? null) !== ProgressiveInspectionController::SCHEMA) {
throw new InspectionStorageFailure( 'storage_session' );
        }
        if ( null === $this->spool ) {
            try {
                $this->spool = $this->jsonl_job( $this->job ) ? $this->jsonl( $this->job ) : new InspectionFindingFiles( $this->root(),$token,$this->job );} catch ( InspectionWorkerFailure $e ) {
                throw $e;} catch ( \Throwable $e ) {
                    $failure = InspectionStorageFailure::report( $e );
                    throw $failure;}
        }
        return $this->spool;
    }
    /**
     * Jsonl job.
     *
     * @param array $job Job.
     * @return bool
     */
    private function jsonl_job( array $job ): bool
    {
return ($job['report_format'] ?? null) === InspectionJsonlReport::FORMAT;}
    /**
     * Jsonl.
     *
     * @param array $job Job.
     * @param bool  $create Create.
     * @throws InspectionReportFailure On failure.
     * @return InspectionJsonlReport
     */
    private function jsonl( array $job, bool $create = false ): InspectionJsonlReport
    {
        $root = InspectionReportStorage::plugin_root( $this->site_scope,$this->key,$job['report_location'],$create );
        if (null === $root) {
throw new InspectionReportFailure( 'storage_report_path' );
        }
        return new InspectionJsonlReport( $root,$job );
    }
    /**
     * Recover a failed JSONL write on another verified private filesystem.
     * The old report stays intact until a database checkpoint commits the new
     * location. A missing nonempty source cannot be reconstructed.
     *
     * @param array $rows Findings to append after copying the prior extent.
     * @return bool Whether the complete prefix and new findings were retained.
     */
    private function recover_report( array $rows ): bool {
        if ( ! $this->jsonl_job( $this->job ) ) {
            return false;
        }
        $this->guard();
        $source = $this->spool;
        $location = $this->report_location ?? $this->job['report_location'];
        if ( null === $source && ( $this->job['report_bytes'] ?? 0 ) > 0 ) {
            try {
                $source = $this->jsonl( $this->job );
            } catch ( \Throwable $exception ) {
                return false;
            }
        }
        if ( null !== $source ) {
            try {
                $source->verify_relocation_source();
            } catch ( \Throwable $exception ) {
                return false;
            }
        }
        foreach ( InspectionReportStorage::LOCATIONS as $candidate_location ) {
            if ( $location === $candidate_location ) {
                continue;
            }
            $candidate = null;
            try {
                $root = InspectionReportStorage::plugin_root( $this->site_scope, $this->key, $candidate_location, true );
                if ( null === $root ) {
                    continue;
                }
                $candidate = null !== $source ? $source->relocate( $root ) : new InspectionJsonlReport( $root, $this->job );
                if ( null === $source && ! $rows ) {
                    $candidate->initialize();
                }
                $candidate->append( $rows );
                $this->spool = $candidate;
                $this->report_location = $candidate_location;
                return true;
            } catch ( \Throwable $exception ) {
                if ( null !== $candidate ) {
                    $candidate->close();
                }
            }
        }
        return false;
    }

    /**
     * Prepare report.
     *
     * @param array $job Job.
     */
    public function prepare_report( array &$job ): void
    {
        $this->guard();
        $job['report_format'] = InspectionJsonlReport::FORMAT;
        foreach ( InspectionReportStorage::LOCATIONS as $location ) {
            $job['report_location'] = $location;
            try {
                $this->jsonl( $job,true )->initialize();
return;
} catch ( \Throwable $e ) {
/* Try next verified private location. */ unset( $e ); }
        }
        $job['report_location'] = '';
$job['report_available'] = false;
$job['report_fault'] = 'storage_report_path';
    }
    /**
     * The saved record is site scoped and can be reopened by any authorized plugin administrator.
     *
     * @param string $file File.
     * @param string $version Version.
     * @param int    $site Site.
     * @param string $token Token.
     * @return array|null
     */
    public function saved_report( string $file, string $version, int $site, string $token = '' ): ?array
    {
        $this->guard();
        $history = $this->rating_history( $file );
        $score = $history[0] ?? null;
        $ref = $score['report_ref'] ?? null;
        if ( ! is_array( $score ) || ! is_array( $ref ) || ($score['file'] ?? null) !== $file || ($score['version'] ?? null) !== $version ||
            ($ref['site'] ?? null) !== $site || ($ref['format'] ?? null) !== InspectionJsonlReport::FORMAT ||
            ! in_array( $ref['location'] ?? null,InspectionReportStorage::LOCATIONS,true ) ||
            ! is_string( $ref['token'] ?? null ) || ! preg_match( '/\A[a-f0-9]{64}\z/D',$ref['token'] ) || ('' !== $token && ! hash_equals( $ref['token'],$token ))) {
return null;
        }
        foreach (array('bytes','generation','errors','warnings') as $k) {
if ( ! is_int( $ref[ $k ] ?? null ) || $ref[ $k ] < 0) {
return null;
        }
        }
        $counts = $ref['counts'] ?? ($score['counts'] ?? null);
        $partial = ($ref['partial'] ?? false) === true;
        if ($ref['bytes'] > InspectionJsonlReport::MAX_BYTES || ! is_array( $counts ) || array_keys( $counts ) !== array_keys( FindingAssessment::counts() )) {
return null;
        }
        foreach ($counts as $n) {
if ( ! is_int( $n ) || $n < 0 || $n > $ref['errors'] + $ref['warnings']) {
return null;
        }
        }
        if ($partial && ( ! is_int( $ref['observed_total'] ?? null ) || $ref['observed_total'] <= $ref['errors'] + $ref['warnings'])) {
return null;
        }
        foreach (array('files','time','skipped','unsafe') as $k) {
if ( ! is_int( $score[ $k ] ?? null ) || $score[ $k ] < 0) {
return null;
        }
        }
        unset( $score['report_ref'] );
        return array(
        'token' => $ref['token'],
        'file' => $file,
        'version' => $version,
        'profile' => 'native',
        'state' => 'incomplete',
        'phase' => 'done',
        'created' => $score['time'],
        'expires' => 0,
            'generation' => $ref['generation'],
        'php_files' => $score['files'],
        'errors' => $ref['errors'],
        'warnings' => $ref['warnings'],
            'skipped' => $score['skipped'],
        'unsafe' => $score['unsafe'],
        'report_bytes' => $ref['bytes'],
        'report_format' => $ref['format'],
        'report_location' => $ref['location'],
            'report_available' => true,
        'filter_counts' => $counts,
        'assessment' => $score,
        'report_partial' => $partial,
        'report_fault' => in_array( $ref['fault'] ?? '', InspectorResources::REPORT_FAULTS, true ) ? $ref['fault'] : '',
        'observed_total' => $ref['observed_total'] ?? ($ref['errors'] + $ref['warnings']),);
    }
    /**
     * Report page.
     *
     * @param array  $job Job.
     * @param string $filter Filter.
     * @param int    $offset Offset.
     * @param int    $size Size.
     * @param string $cursor Cursor.
     * @throws InspectionStorageFailure On failure.
     * @return array
     */
    public function report_page( array $job, string $filter, int $offset, int $size, string $cursor ): array
    {
        $this->guard();
        if ( ! $this->jsonl_job( $job )) {
return array(
        'rows' => $this->findings( $job['token'],$filter,$offset,$size ),
        'next_cursor' => '',
        );
        }
        try {
            return $this->jsonl( $job )->slice( $filter,$offset,$size,$cursor );} catch ( \Throwable $e ) {
            $failure = InspectionStorageFailure::report( $e );
            throw $failure;}
    }
    /**
     * Download report.
     *
     * @param array $job Job.
     * @throws InspectionStorageFailure On failure.
     * @return array
     */
    public function download_report( array $job ): array
    {
        $this->guard();
        try {
            return $this->jsonl( $job )->download() + array('partial' => ($job['report_partial'] ?? false) === true);} catch ( \Throwable $e ) {
            $failure = InspectionStorageFailure::report( $e );
            throw $failure;}
    }
    /**
     * Prune jsonl.
     *
     * @param array $keep Keep.
     */
    private function prune_jsonl( array $keep ): void
    {
        $seen = array();
        foreach ( InspectionReportStorage::LOCATIONS as $location ) {
            try {
                $root = InspectionReportStorage::plugin_root( $this->site_scope,$this->key,$location,false );
                if ( null !== $root && ! isset( $seen[ $root ] ) ) {
                    $seen[ $root ] = true;
InspectionJsonlReport::cleanup( $root,$keep );}
            } catch ( \Throwable $e ) {
/* The committed assessment must survive an inaccessible old report. */ unset( $e ); }
        }
    }
    /**
     * Stop writing after a persistent report fault; retain only a verified committed prefix.
     *
     * @param string $reason Reason.
     */
    public function discard_report( string $reason = 'storage_report' ): void
    {
        $this->guard();
        $this->report_failed = true;
if ('' === $this->report_fault) {
$this->report_fault = $reason;
        }
        if ( null !== $this->spool ) {
            $this->spool->close();
$this->spool = null;}
    }
    /**
     * Is report failure.
     *
     * @param InspectionStorageFailure $e E.
     * @return bool
     */
    public static function is_report_failure( InspectionStorageFailure $e ): bool
    {
return in_array( $e->reason(),array('storage_report','storage_report_path','storage_report_lost','storage_report_io','storage_report_data','storage_report_budget'),true );}
    /**
     * Translate a retained prefix into the same bounded paging descriptor as a full report.
     *
     * @param array $job Job.
     * @return array
     */
    public static function detail_job( array $job ): array
    {
        if ( ($job['report_available'] ?? true) === false && isset( $job['report_prefix'] ) ) {
            $prefix = $job['report_prefix'];
            $total = $job['errors'] + $job['warnings'];
$stored = $prefix['errors'] + $prefix['warnings'];
            if ( $stored > 0 && $stored <= $total ) {
                $job = array_replace( $job,$prefix );
                $job['report_available'] = true;
$job['report_partial'] = $stored < $total;
$job['observed_total'] = $total;
            }
        }
        return $job;
    }
    /**
     * Return the job as written inside the current transaction, including optional report status.
     *
     * @return array
     */
    public function written_job(): array
    {
return $this->job;}
    /**
     * Check an explicitly resumed or finished report without making the score depend on it.
     *
     * @param array $job Job.
     * @throws InspectionStorageFailure On failure.
     */
    public function check_report( array $job ): void
    {
        $this->guard();
        if ($this->report_failed || ($job['report_available'] ?? true) === false) {
return;
        }
        if ( ! $this->jsonl_job( $job ) && ($job['report_bytes'] ?? 0) === 0 && ($job['errors'] ?? 0) === 0 && ($job['warnings'] ?? 0) === 0) {
return;
        }
        try {
            ($this->jsonl_job( $job ) ? $this->jsonl( $job ) : new InspectionFindingFiles( $this->root(),$job['token'],$job ))->check_committed();} catch ( InspectionStorageFailure $e ) {
            if ( ! self::is_report_failure( $e ) ) {
                throw $e;
            }
            if ( 'storage_report_data' === $e->reason() || ! $this->recover_report( array() ) ) {
                $this->discard_report( $e->reason() );
            }
            } catch ( InspectionReportFailure $e ) {
                if ( 'storage_report_data' === $e->reason() || ! $this->recover_report( array() ) ) {
                    $this->discard_report( $e->reason() );
                }
            }
    }
    /**
     * Query.
     *
     * @param string $sql Sql.
     * @throws InspectionStorageFailure On database error.
     * @return int
     */
    private function query( string $sql ): int
    {
        try {
            $r = $this->db->query( $sql );} catch ( \mysqli_sql_exception $e ) {
            $failure = InspectionStorageFailure::database( $e->getMessage(),(int) $e->getCode() );
            throw $failure;}
            if ( false === $r || '' !== $this->db->last_error ) {
                $failure = InspectionStorageFailure::database( (string) $this->db->last_error );
                throw $failure;
            }
            return (int) $r;
    }
    /**
     * Rows.
     *
     * @param string $sql Sql.
     * @throws InspectionStorageFailure On database error.
     * @return array
     */
    private function rows( string $sql ): array
    {
        try {
            $r = $this->db->get_results( $sql,ARRAY_A );} catch ( \mysqli_sql_exception $e ) {
            $failure = InspectionStorageFailure::database( $e->getMessage(),(int) $e->getCode() );
            throw $failure;}
            if ( ! is_array( $r ) || '' !== $this->db->last_error ) {
                $failure = InspectionStorageFailure::database( (string) $this->db->last_error );
                throw $failure;
            }
            return $r;
    }
    /**
     * Scalar.
     *
     * @param string $sql Sql.
     * @throws InspectionStorageFailure On database error.
     * @return mixed
     */
    private function scalar( string $sql )
    {
        try {
            $r = $this->db->get_var( $sql );} catch ( \mysqli_sql_exception $e ) {
            $failure = InspectionStorageFailure::database( $e->getMessage(),(int) $e->getCode() );
            throw $failure;}
            if ( '' !== $this->db->last_error ) {
                $failure = InspectionStorageFailure::database( (string) $this->db->last_error );
                throw $failure;
            }
            return $r;
    }
    /**
     * Guard.
     *
     * @throws InspectionStorageFailure On failure.
     */
    private function guard(): void
    {
        if ( ! $this->allowed()) {
throw new InspectionStorageFailure( 'storage_permission' );
        }
        if ((string) $this->scalar( $this->db->prepare( 'SELECT IS_USED_LOCK(%s)=CONNECTION_ID()',$this->lock ) ) !== '1') {
throw new InspectionStorageFailure( 'storage_retry' );
        }
    }
    /**
     * Acquire.
     *
     * @throws InspectionStorageFailure On failure.
     * @return bool
     */
    private function acquire(): bool
    {
        $result = (string) $this->scalar( $this->db->prepare( 'SELECT GET_LOCK(%s,0)',$this->lock ) );
        if ('0' !== $result && '1' !== $result) {
throw new InspectionStorageFailure( 'storage_database' );
        }
        return '1' === $result;
    }
    /**
     * Release.
     */
    private function release(): void
    {
try {
            $this->db->get_var( $this->db->prepare( 'SELECT RELEASE_LOCK(%s)',$this->lock ) );
} catch ( \Throwable $e ) {
/* Request teardown releases the original connection's claim. */ unset( $e ); }}
    /**
     * Rollback.
     */
    private function rollback(): void
    {
try {
            $this->db->query( 'ROLLBACK' );
} catch ( \Throwable $e ) {
/* Preserve the original failure; a lost connection rolls back its own transaction. */ unset( $e ); }}
    /**
     * Commit.
     */
    private function commit(): void
    {
        $this->guard();
$this->query( 'COMMIT' );
        // wpdb can reconnect and replay a query. COMMIT on a new connection
        // is not proof of the old transaction: reconcile its cursor on retry.
        $this->guard();
    }
    /**
     * Confirmed hash.
     *
     * @param string $expected Expected.
     * @param mixed  $actual Actual.
     * @param string $reason Reason.
     * @throws InspectionStorageFailure On failure.
     */
    private function confirmed_hash( string $expected, $actual, string $reason ): void
    {
        $this->guard();
        if ( ! is_string( $actual ) || ! hash_equals( hash( 'sha256',$expected ),strtolower( $actual ) ) ) {
            switch ( $reason ) {
                case 'storage_rating':
                    throw new InspectionStorageFailure( 'storage_rating' );
                case 'storage_session':
                    throw new InspectionStorageFailure( 'storage_session' );
                default:
                    throw new InspectionStorageFailure( 'storage_database' );
            }
        }
    }

    /**
     * Create only missing tables; DDL must never run inside the work transaction.
     *
     * @param string $name Name.
     * @param string $definition Definition.
     * @param array  $fields Fields.
     * @param array  $types Types.
     * @param array  $expected_keys Expected keys.
     * @throws InspectionStorageFailure On failure.
     */
    private function ensure_table( string $name, string $definition, array $fields, array $types, array $expected_keys ): void
    {
        $t = "\x60$name\x60";
$charset = $this->db->get_charset_collate();
        $status = $this->rows( $this->db->prepare( 'SHOW TABLE STATUS LIKE %s',$this->db->esc_like( $name ) ) );
        if ( ! $status ) {
            $this->query( "CREATE TABLE IF NOT EXISTS $t ($definition) ENGINE=InnoDB $charset" );
            $status = $this->rows( $this->db->prepare( 'SHOW TABLE STATUS LIKE %s',$this->db->esc_like( $name ) ) );
        }
        $columns = $this->rows( "SHOW COLUMNS FROM $t" );
$indexes = $this->rows( "SHOW INDEX FROM $t" );
        $actual = array_map(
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
ksort( $expected_keys );
        if (count( $status ) !== 1 || $status[0]['Name'] !== $name || strcasecmp( (string) $status[0]['Engine'],'InnoDB' ) !== 0 ||
            array_column( $columns,'Field' ) !== $fields || $actual !== $types || array_column( $columns,'Null' ) !== array_fill( 0,count( $fields ),'NO' ) || $keys !== $expected_keys) {
            throw new InspectionStorageFailure( 'storage_schema' );
        }
    }
    /**
     * Ensure.
     */
    private function ensure(): void
    {
        $this->ensure_table(
            $this->scores,
            'report_key varchar(32) NOT NULL, payload mediumtext NOT NULL, updated_at datetime NOT NULL, PRIMARY KEY (report_key)',
            array('report_key','payload','updated_at'),
            array('varchar(32)','mediumtext','datetime'),
            array('PRIMARY' => array('report_key'))
        );
        $this->ensure_table(
            $this->sessions,
            'plugin_key char(64) NOT NULL, payload mediumtext NOT NULL, PRIMARY KEY (plugin_key)',
            array('plugin_key','payload'),
            array('char(64)','mediumtext'),
            array('PRIMARY' => array('plugin_key'))
        );
        $this->ensure_table(
            $this->table,
            'row_id bigint unsigned NOT NULL AUTO_INCREMENT, plugin_key char(64) NOT NULL, job_token char(64) NOT NULL, kind tinyint unsigned NOT NULL, state tinyint unsigned NOT NULL, severity tinyint unsigned NOT NULL, payload mediumtext NOT NULL, PRIMARY KEY (row_id), KEY plugin_work (plugin_key,job_token,kind,state,row_id), KEY plugin_entry (plugin_key,job_token,kind,row_id)',
            array('row_id','plugin_key','job_token','kind','state','severity','payload'),
            array('bigint unsigned','char(64)','char(64)','tinyint unsigned','tinyint unsigned','tinyint unsigned','mediumtext'),
            array(
            'PRIMARY' => array('row_id'),
            'plugin_work' => array('plugin_key','job_token','kind','state','row_id'),
            'plugin_entry' => array('plugin_key','job_token','kind','row_id'),
            )
        );
        // A missing gate/index is initialized once, not locked exclusively on each scan.
        if ($this->scalar( $this->db->prepare( "SELECT payload FROM \x60{$this->sessions}\x60 WHERE plugin_key=%s",self::GATE ) ) === null) {
            $this->query( $this->db->prepare( "INSERT IGNORE INTO \x60{$this->sessions}\x60 (plugin_key,payload) VALUES (%s,%s)",self::GATE,self::READY ) );
        }
    }
    /**
     * Begin.
     */
    private function begin(): void
    {
$this->query( 'SET TRANSACTION ISOLATION LEVEL READ COMMITTED' );
$this->query( 'START TRANSACTION' );
$this->guard();}
    /**
     * Gate.
     *
     * @param bool $exclusive Exclusive.
     * @throws InspectionStorageFailure On failure.
     * @return string
     */
    private function gate( bool $exclusive ): string
    {
        $suffix = $exclusive ? ' FOR UPDATE' : ' LOCK IN SHARE MODE';
        $state = $this->scalar( $this->db->prepare( "SELECT payload FROM \x60{$this->sessions}\x60 WHERE plugin_key=%s",self::GATE ) . $suffix );
        if ( ! in_array( $state,array(self::READY,self::PENDING),true )) {
throw new InspectionStorageFailure( 'storage_session' );
        }
        return $state;
    }
    /**
     * Job data.
     *
     * @param mixed $payload Payload.
     * @throws InspectionStorageFailure On failure.
     * @return array|null
     */
    private function job_data( $payload ): ?array
    {
        if (null === $payload) {
return null;
        }
        if ( ! is_string( $payload ) || strlen( $payload ) > 32768) {
throw new InspectionStorageFailure( 'storage_session' );
        }
        $j = json_decode( $payload,true,16 );
        if ( ! is_array( $j ) || ! ProgressiveInspectionController::valid_job( $j )) {
throw new InspectionStorageFailure( 'storage_session' );
        }
        return $j;
    }
    /**
     * Exclusive.
     *
     * @param callable $work Work.
     * @throws \Throwable On unexpected error.
     * @return string
     */
    public function exclusive( callable $work ): string
    {
        if (self::GATE === $this->key || ! $this->allowed()) {
return 'storage_permission';
        }
        $previous = $this->db->suppress_errors( true );
$locked = false;
$transaction = false;
        try {
            if ( ! $this->acquire()) {
return 'busy';
            }$locked = true;
$this->ensure();
$this->guard();
            $transaction = true;
$this->begin();
            if ( $this->gate( false ) === self::PENDING ) {
                $this->commit();
$transaction = false;
return 'reset_pending';}
            // Honor a pending pre-upgrade reset as well.
            $legacy = $this->scalar( $this->db->prepare( "SELECT payload FROM \x60{$this->scores}\x60 WHERE report_key=%s",'inspection_job' ) );
            if ( is_string( $legacy ) && ((json_decode( $legacy,true )['state'] ?? null) === 'reset_pending') ) {
                $this->commit();
$transaction = false;
return 'reset_pending';}
            $result = $work( $this );
$this->commit();
$transaction = false;
            if ( $this->completed_report && null !== $this->job ) {
                if ( null !== $this->spool ) {
                    $this->spool->close();
$this->spool = null;}
                $this->prune_jsonl( array($this->job['token']) );
            }
            return $result;
        } catch ( \Throwable $e ) {
            if ($transaction) {
$this->rollback();
            }throw $e;} finally {
            if ( null !== $this->spool ) {
                $this->spool->close();
$this->spool = null;}
            if ($locked) {
$this->release();
            }$this->db->suppress_errors( $previous );
            }
    }
    /**
     * Read.
     *
     * @throws InspectionStorageFailure On failure.
     * @return array|null
     */
    public function read(): ?array
    {
        $this->guard();
$payload = $this->scalar( $this->db->prepare( "SELECT payload FROM \x60{$this->sessions}\x60 WHERE plugin_key=%s FOR UPDATE",$this->key ) );
        $this->job = $this->job_data( $payload );
$this->report_failed = false;
$this->report_fault = '';
$this->report_location = null;
$this->completed_report = false;
        if (null !== $this->job && ! hash_equals( $this->key,hash( 'sha256',$this->job['file'] ) )) {
throw new InspectionStorageFailure( 'storage_session' );
        }
        return $this->job;
    }
    /**
     * Remember.
     *
     * @param array $assessment Assessment.
     * @throws InspectionStorageFailure On failure.
     */
    /** Prefer the per-plugin row, with read-only legacy fallback. */
    private function rating_history( string $file ): array {
        $key = QualityScore::storage_key( $file );
        $payload = $this->scalar( $this->db->prepare( "SELECT payload FROM `{$this->scores}` WHERE report_key=%s", $key ) );
        if ( null === $payload ) {
            $legacy = $this->scalar( $this->db->prepare( "SELECT payload FROM `{$this->scores}` WHERE report_key=%s", 'quality_index' ) );
            if ( null === $legacy ) { return array(); }
            if ( ! is_string( $legacy ) || strlen( $legacy ) > 2097152 ) { throw new InspectionStorageFailure( 'storage_rating' ); }
            $index = json_decode( $legacy, true, 16 );
            if ( ! is_array( $index ) ) { throw new InspectionStorageFailure( 'storage_rating' ); }
            $history = $index[ hash( 'sha256', $file ) ] ?? array();
        } else {
            if ( ! is_string( $payload ) || strlen( $payload ) > 32768 ) { throw new InspectionStorageFailure( 'storage_rating' ); }
            $history = json_decode( $payload, true, 16 );
            if ( ! is_array( $history ) ) { throw new InspectionStorageFailure( 'storage_rating' ); }
        }
        try { return QualityScore::history( $history, $file ); }
        catch ( \Throwable $e ) { throw new InspectionStorageFailure( 'storage_rating' ); }
    }

    private function remember( array $assessment ): void {
        $key = QualityScore::storage_key( $assessment['file'] );
        $history = $this->rating_history( $assessment['file'] );
        $new = wp_json_encode( QualityScore::remember_history( $history, $assessment ), JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION );
        if ( ! is_string( $new ) || strlen( $new ) > 32768 ) { throw new InspectionStorageFailure( 'storage_rating' ); }
        $this->guard();
        $this->query( $this->db->prepare( "INSERT INTO `{$this->scores}` (report_key,payload,updated_at) SELECT %s,%s,%s WHERE IS_USED_LOCK(%s)=CONNECTION_ID() ON DUPLICATE KEY UPDATE payload=VALUES(payload),updated_at=VALUES(updated_at)", $key, $new, gmdate( 'Y-m-d H:i:s' ), $this->lock ) );
        $this->confirmed_hash( $new, $this->scalar( $this->db->prepare( "SELECT SHA2(payload,256) FROM `{$this->scores}` WHERE report_key=%s", $key ) ), 'storage_rating' );
    }
    /**
     * Write.
     *
     * @param array $job Job.
     * @throws InspectionStorageFailure On failure.
     */
    public function write( array $job ): void
    {
        $this->guard();
        if ( ! ProgressiveInspectionController::valid_job( $job ) || ! hash_equals( $this->key,hash( 'sha256',$job['file'] ) )) {
throw new InspectionStorageFailure( 'storage_session' );
        }
        if ( null !== $this->spool ) {
            if (($this->job['token'] ?? null) !== $job['token']) {
throw new InspectionStorageFailure( 'storage_session' );
            }
            try {
                $job['report_bytes'] = $this->spool->checkpoint( $job['errors'],$job['warnings'],$job['filter_counts'] );} catch ( InspectionReportFailure $e ) {
                if ( 'storage_report_data' !== $e->reason() && $this->recover_report( array() ) ) {
                    try {
                        $job['report_bytes'] = $this->spool->checkpoint( $job['errors'], $job['warnings'], $job['filter_counts'] );
                    } catch ( InspectionReportFailure $retry ) {
                        $this->discard_report( $retry->reason() );
                    }
                } else {
                    $this->discard_report( $e->reason() );
                }
                }
                if ( ! $this->report_failed && null !== $this->report_location ) {
                    $job['report_location'] = $this->report_location;
                }
        }
        $finished = isset( $job['assessment'] ) && 'incomplete' === $job['state'] && ($this->job['state'] ?? null) === 'ready';
        if ( $finished ) {
            $this->check_report( $job );
            if ( ! $this->report_failed && null !== $this->report_location ) {
                $job['report_location'] = $this->report_location;
            }
        }
        // The aggregate counters and source verification are authoritative, not the optional findings spool.
        $job['report_available'] = ($job['report_available'] ?? true) && ! $this->report_failed;
        if ( ! $job['report_available'] ) {
            $job['report_fault'] = $job['report_fault'] ?? ('' !== $this->report_fault ? $this->report_fault : 'storage_report');
            // The prior SQL checkpoint identifies a complete verified prefix, even if a later
            // write in the same transaction failed. Never expose a speculative tail.
            if ( ! isset( $job['report_prefix'] ) && ($this->job['token'] ?? null) === $job['token'] && ($this->job['report_bytes'] ?? 0) > 0 && $this->jsonl_job( $this->job ) ) {
                try {
                    $this->jsonl( $this->job )->check_committed();
                    $job['report_prefix'] = array(
                    'report_bytes' => $this->job['report_bytes'],
                    'errors' => $this->job['errors'],
                    'warnings' => $this->job['warnings'],
                    'filter_counts' => $this->job['filter_counts'],
                    );
                    // The prefix belongs to the last committed location, not a failed relocation.
                    $job['report_location'] = $this->job['report_location'];
                } catch ( \Throwable $e ) {
/* A missing or unreadable prefix must not be presented. */ unset( $e ); }
            }
            $job['report_bytes'] = 0;
        }
        if ( $finished ) {
            $assessment = $job['assessment'];
            if ( $this->jsonl_job( $job ) ) {
                $detail = self::detail_job( $job );
                if ( $detail['report_available'] ) {
                    try {
                        $this->jsonl( $detail )->check_committed();
                        $assessment['report_ref'] = array(
                        'format' => $job['report_format'],
                        'location' => $job['report_location'],
                        'token' => $job['token'],
                            'site' => $job['site'],
                        'bytes' => $detail['report_bytes'],
                        'generation' => $job['generation'],
                        'errors' => $detail['errors'],
                        'warnings' => $detail['warnings'],);
                        if ( ! empty( $detail['report_partial'] )) {
$assessment['report_ref'] += array(
                        'partial' => true,
                        'counts' => $detail['filter_counts'],
                        'observed_total' => $detail['observed_total'],
                        'fault' => $job['report_fault'] ?? 'storage_report',
                        );
                        }
                        $this->completed_report = true;
                    } catch ( \Throwable $e ) {
                        unset( $job['report_prefix'] );
$job['report_available'] = false;
$job['report_bytes'] = 0;
$job['report_fault'] = $job['report_fault'] ?? 'storage_report_lost';}
                }
            }
            if ( ! empty( $job['report_fault'] ) && in_array( $job['report_fault'], InspectorResources::REPORT_FAULTS, true ) ) {
                $assessment['report_fault'] = $job['report_fault'];
            }
            $job['assessment'] = $assessment;
            unset( $job['assessment']['report_ref'] );
            $this->remember( $assessment );
        }
        $payload = wp_json_encode( $job,JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION );
        if ( ! is_string( $payload ) || strlen( $payload ) > 32768) {
throw new InspectionStorageFailure( 'storage_session' );
        }
        $this->guard();
        $this->query( $this->db->prepare( "INSERT INTO \x60{$this->sessions}\x60 (plugin_key,payload) SELECT %s,%s WHERE IS_USED_LOCK(%s)=CONNECTION_ID() ON DUPLICATE KEY UPDATE payload=VALUES(payload)",$this->key,$payload,$this->lock ) );
        $this->confirmed_hash( $payload,$this->scalar( $this->db->prepare( "SELECT SHA2(payload,256) FROM \x60{$this->sessions}\x60 WHERE plugin_key=%s",$this->key ) ),'storage_session' );
        $this->job = $job;
    }

    /**
     * Explicit reset: take the exclusive gate, then preserve the pending marker throughout cleanup.
     *
     * @throws \RuntimeException On failure.
     * @return string
     */
    public function reset_ratings(): string
    {
        if (self::GATE !== $this->key || ! $this->allowed()) {
return 'restricted';
        }
        $previous = $this->db->suppress_errors( true );
$locked = false;
$transaction = false;
$invalidated = false;
        try {
            if ( ! $this->acquire()) {
return 'busy';
            }$locked = true;
$this->ensure();
$this->guard();
            $transaction = true;
$this->begin();
$gate = $this->gate( true );
            if ( self::READY === $gate ) {
                $rows = $this->rows( $this->db->prepare( "SELECT plugin_key,payload FROM \x60{$this->sessions}\x60 WHERE plugin_key<>%s",self::GATE ) );
                foreach ( $rows as $row ) {
                    // Reset owns the exclusive site gate; old or invalid cursor schemas
                    // cannot resume and must not prevent clearing Inspector-owned data.
                    // Preserve recognizable unexpired claims regardless of cursor version.
                    $j = json_decode( $row['payload'],true,16 );
                    if ( NativeProgressiveStore::reset_blocked( is_array( $j ) ? $j : null,time() ) ) {
                        $this->commit();
$transaction = false;
return 'busy';}
                }
                $legacy = $this->scalar( $this->db->prepare( "SELECT payload FROM \x60{$this->scores}\x60 WHERE report_key=%s",'inspection_job' ) );
                $legacy_job = is_string( $legacy ) ? json_decode( $legacy,true,16 ) : null;
                if ( NativeProgressiveStore::reset_blocked( is_array( $legacy_job ) ? $legacy_job : null,time() ) ) {
                    $this->commit();
$transaction = false;
return 'busy';}
                $this->query( $this->db->prepare( "UPDATE \x60{$this->sessions}\x60 SET payload=%s WHERE plugin_key=%s AND IS_USED_LOCK(%s)=CONNECTION_ID()",self::PENDING,self::GATE,$this->lock ) );
                $this->query( $this->db->prepare( "UPDATE \x60{$this->scores}\x60 SET payload=%s,updated_at=%s WHERE report_key=%s AND IS_USED_LOCK(%s)=CONNECTION_ID()",'[]',gmdate( 'Y-m-d H:i:s' ),'quality_index',$this->lock ) );
                $this->query( $this->db->prepare( "DELETE FROM `{$this->scores}` WHERE report_key REGEXP '^[a-f0-9]{32}$' AND IS_USED_LOCK(%s)=CONNECTION_ID()", $this->lock ) );
            }
            $this->commit();
$transaction = false;
$invalidated = true;
            // Existing explicit reset clears the old singleton, its work rows and private files.
            // No new plugin batch can begin while the new gate is pending.
            $clean = true;
            try {
                if ((new NativeProgressiveStore( $this->db ))->reset_ratings() !== 'reset') {
$clean = false;
                }} catch ( \Throwable $e ) {
                $clean = false;}
                $this->guard();
$transaction = true;
$this->begin();
                if ($this->gate( true ) !== self::PENDING) {
throw new \RuntimeException( 'Reset gate changed' );
                }
            // Verify current private roots without creating missing legacy/cache directories.
            // One unusable candidate must not prevent cleanup of other verified reports.
            try {
                    $root = InspectionScratch::root( $this->site_scope,false );
                    if ( null !== $root ) {
                        $entries = @scandir( $root );
if ( ! is_array( $entries )) {
throw new \RuntimeException( 'Private reset unavailable' );
                        }
                        foreach ( $entries as $name ) {
                            if ( ! preg_match( '/\Aplugin-[a-f0-9]{64}\z/D',$name )) {
continue;
                            }
                            $this->guard();
                            try {
                                $dir = InspectionScratch::reset_directory( $root . '/' . $name,true );
if (null === $dir) {
continue;
                                }
                                $done = false;for ($i = 0;$i < 64;++$i) {
if ( InspectionFindingFiles::cleanup( $dir,'' ) ) {
                                    $done = true;
break;}
                                }
                                if ( ! $done) {
throw new \RuntimeException( 'Report reset incomplete' );
                                }
                                if (InspectionScratch::reset_directory( $dir . '/analysis-cache' ) !== null) {
( new InspectionAnalysisCache( $dir,'' ) )->clear();
                                }
                            } catch ( \Throwable $e ) {
                                $clean = false;}
                        }
                    }
                } catch ( \Throwable $e ) {
                    $clean = false;}
                $seen = array();
                foreach ( InspectionReportStorage::LOCATIONS as $location ) {
                    $this->guard();
                    try {
                        $report_root = InspectionReportStorage::site_root( $this->site_scope,$location,false,true );
                        if (null === $report_root || isset( $seen[ $report_root ] )) {
continue;
                        }
                        $seen[ $report_root ] = true;
                        $entries = @scandir( $report_root );
if ( ! is_array( $entries )) {
throw new \RuntimeException( 'Private reset unavailable' );
                        }
                        foreach ($entries as $name) {
if ( preg_match( '/\Aplugin-[a-f0-9]{64}\z/D',$name ) ) {
                            $this->guard();
                            try {
                                $dir = InspectionScratch::reset_directory( $report_root . '/' . $name,true );
                                if (null !== $dir) {
InspectionJsonlReport::cleanup( $dir,array(),true );
                                }
                            } catch ( \Throwable $e ) {
                                $clean = false;}
                        }
                        }
                    } catch ( \Throwable $e ) {
                        $clean = false;}
                }
                if ( ! $clean) {
throw new \RuntimeException( 'Private reset incomplete' );
                }
                $this->guard();
$this->query( $this->db->prepare( "DELETE FROM \x60{$this->table}\x60 WHERE IS_USED_LOCK(%s)=CONNECTION_ID()",$this->lock ) );
                $this->query( $this->db->prepare( "DELETE FROM \x60{$this->sessions}\x60 WHERE plugin_key<>%s AND IS_USED_LOCK(%s)=CONNECTION_ID()",self::GATE,$this->lock ) );
                $this->query( $this->db->prepare( "UPDATE \x60{$this->sessions}\x60 SET payload=%s WHERE plugin_key=%s AND IS_USED_LOCK(%s)=CONNECTION_ID()",self::READY,self::GATE,$this->lock ) );
                $this->commit();
$transaction = false;
return 'reset';
        } catch ( \Throwable $e ) {
            if ($transaction) {
$this->rollback();
            }return $invalidated ? 'partial' : ($e instanceof InspectionStorageFailure ? $e->reason() : 'inspection_internal');} finally {
            if ($locked) {
$this->release();
            }$this->db->suppress_errors( $previous );}
    }
    /**
     * Payload.
     *
     * @param array $row Row.
     * @throws InspectionStorageFailure On failure.
     * @return string
     */
    private function payload( array $row ): string
    {
$p = wp_json_encode( $row,JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
if ( ! is_string( $p ) || strlen( $p ) > 32768) {
throw new InspectionStorageFailure( 'storage_cursor' );
    }return $p;}
    /**
     * Decode.
     *
     * @param string $p P.
     * @throws InspectionStorageFailure On failure.
     * @return array
     */
    private function decode( string $p ): array
    {
$r = json_decode( $p,true,16 );
if ( ! is_array( $r ) || strlen( $p ) > 32768) {
throw new InspectionStorageFailure( 'storage_cursor' );
    }return $r;}
    /**
     * Cleanup.
     *
     * @param string $token Token.
     * @throws InspectionStorageFailure On failure.
     * @return bool
     */
    public function cleanup( string $token ): bool
    {
        $this->guard();
        // Select scoped row IDs without locking another plugin's work through a primary-index scan.
        $rows = $this->rows( $this->db->prepare( "SELECT row_id FROM \x60{$this->table}\x60 WHERE plugin_key=%s AND job_token<>%s LIMIT 10000",$this->key,$token ) );
        $n = count( $rows );
        foreach ( array_chunk( array_column( $rows,'row_id' ),128 ) as $ids ) {
            $this->guard();
$params = array_merge( $ids,array($this->key,$token,$this->lock) );
            $this->query( $this->db->prepare( "DELETE FROM \x60{$this->table}\x60 WHERE row_id IN (" . implode( ',',array_fill( 0,count( $ids ),'%d' ) ) . ') AND plugin_key=%s AND job_token<>%s AND IS_USED_LOCK(%s)=CONNECTION_ID()',$params ) );
        }
        $this->guard();
        if ($this->report_failed || ($this->job['report_available'] ?? true) === false) {
return $n < 10000;
        }
        $cache = $this->analysis_cache();
$pruned = null === $cache || $cache->prune();
        if ( $this->jsonl_job( $this->job ) ) {
            try {
                InspectionFindingFiles::cleanup( $this->root(),$token );
} catch ( \Throwable $e ) {
/* Legacy temporary files are independent of the JSONL report. */ unset( $e ); }
                return $n < 10000;
        }
        try {
            return InspectionFindingFiles::cleanup( $this->root(),$token ) && $n < 10000 && $pruned;} catch ( InspectionStorageFailure $e ) {
            if ( ! self::is_report_failure( $e )) {
throw $e;
            }$this->discard_report( $e->reason() );} catch ( \Throwable $e ) {
                $this->discard_report();}
            return $n < 10000;
    }
    /**
     * Append.
     *
     * @param string $token Token.
     * @param int    $kind Kind.
     * @param array  $rows Rows.
     * @throws InspectionStorageFailure On failure.
     * @throws InspectionWorkerFailure On worker limit failure.
     */
    public function append( string $token, int $kind, array $rows ): void
    {
        if ( 2 === $kind ) {
            if ($this->report_failed || ($this->job['report_available'] ?? true) === false || ! $rows) {
return;
            }
            try {
                $this->spool( $token )->append( $rows );} catch ( InspectionWorkerFailure $e ) {
                if ($e->reason() !== 'limited') {
throw $e;
                }$this->discard_report( $e->reason() );} catch ( InspectionStorageFailure $e ) {
                    if ( ! self::is_report_failure( $e ) ) {
                        throw $e;
                    }
                    if ( in_array( $e->reason(), array( 'storage_report_data', 'storage_report_budget' ), true ) || ! $this->recover_report( $rows ) ) {
                        $this->discard_report( $e->reason() );
                    }
                } catch ( InspectionReportFailure $e ) {
                    if ( in_array( $e->reason(), array( 'storage_report_data', 'storage_report_budget' ), true ) || ! $this->recover_report( $rows ) ) {
                        $this->discard_report( $e->reason() );
                    }
                }
                return;
        }
        if (1 !== $kind) {
throw new InspectionStorageFailure( 'storage_cursor' );
        }
        // Only file/directory traversal metadata is written to the work table.
        foreach ( array_chunk( $rows,64 ) as $chunk ) {
            $params = array();
$values = array();foreach ( $chunk as $r ) {
                $values[] = 'SELECT %s,%s,%d,0,%d,%s WHERE IS_USED_LOCK(%s)=CONNECTION_ID()';
array_push( $params,$this->key,$token,$kind,0,$this->payload( $r ),$this->lock );}
            $this->guard();
$n = $this->query( $this->db->prepare( "INSERT INTO \x60{$this->table}\x60 (plugin_key,job_token,kind,state,severity,payload) " . implode( ' UNION ALL ',$values ),$params ) );
            $this->guard();
if (count( $chunk ) !== $n) {
throw new InspectionStorageFailure( 'storage_cursor' );
            }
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
        $sql = $verify ? "SELECT row_id,payload FROM \x60{$this->table}\x60 WHERE plugin_key=%s AND job_token=%s AND kind=1 AND row_id>%d ORDER BY row_id LIMIT 1" : "SELECT row_id,payload FROM \x60{$this->table}\x60 WHERE plugin_key=%s AND job_token=%s AND kind=1 AND state=0 AND row_id>%d ORDER BY row_id LIMIT 1";
        $r = $this->rows( $this->db->prepare( $sql,$this->key,$token,$after ) );return $r ? array(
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
     * @throws InspectionStorageFailure On failure.
     */
    public function update( string $token, int $id, array $entry, bool $done ): void
    {
        $this->guard();
$n = $this->query( $this->db->prepare( "UPDATE \x60{$this->table}\x60 SET payload=%s,state=%d WHERE plugin_key=%s AND job_token=%s AND kind=1 AND row_id=%d AND IS_USED_LOCK(%s)=CONNECTION_ID()",$this->payload( $entry ),$done ? 1 : 0,$this->key,$token,$id,$this->lock ) );
        $this->guard();
if (1 !== $n) {
throw new InspectionStorageFailure( 'storage_cursor' );
        }
    }
    /**
     * Findings.
     *
     * @param string $token Token.
     * @param string $filter Filter.
     * @param int    $offset Offset.
     * @param int    $size Size.
     * @throws InspectionStorageFailure On failure.
     * @throws InspectionWorkerFailure On worker limit failure.
     * @return array
     */
    public function findings( string $token, string $filter, int $offset, int $size ): array
    {
        if ( ! in_array( $filter,FindingAssessment::filters(),true ) || ! in_array( $size,array(5,10,20,50),true ) || $offset < 0) {
throw new InspectionStorageFailure( 'storage_report_data' );
        }
        try {
            $spool = $this->spool( $token );
return $spool instanceof InspectionJsonlReport ? $spool->slice( $filter,$offset,$size )['rows'] : $spool->page( $filter,$offset,$size );} catch ( InspectionWorkerFailure $e ) {
            throw $e;} catch ( InspectionStorageFailure $e ) {
                throw $e;} catch ( \Throwable $e ) {
                $failure = InspectionStorageFailure::report( $e );
                throw $failure;}
    }
}
