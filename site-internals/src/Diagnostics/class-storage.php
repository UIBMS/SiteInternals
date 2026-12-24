<?php
/**
 * Storage definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if (!defined( 'ABSPATH' )) {
    exit;
}

require_once __DIR__ . '/engine.php';

/**
 * Storage class.
 */
final class Storage
{
    const OPTION = 'uibms_wpi_schema_version';
    const VERSION = 1;
    // Same physical schema. Version 2 marks the first privileged component
    // finding: older binaries do not know its access policy and must fail closed.
    const COMPONENT_ACCESS_VERSION = 2;
    /**
     * Supported version.
     *
     * @param mixed $version Version.
     * @return bool
     */
    public static function supported_version($version): bool
    {
return in_array( $version,array(self::VERSION,(string) self::VERSION,self::COMPONENT_ACCESS_VERSION,(string) self::COMPONENT_ACCESS_VERSION),true );}
    const MAX_ROWS = 500;
    const RETENTION_DAYS = 30;
    const MAX_PRUNE = 50;
    // Maximum distinct current checks (not the number of global recent rows).
    const READ_LIMIT = 128;
    const HISTORY_LIMIT = 20;
    /**
     * Db.
     *
     * @var mixed
     */
    private $db;
    /**
     * Diagnostics.
     *
     * @var mixed
     */
    private $diagnostics;
    /**
     * Events.
     *
     * @var mixed
     */
    private $events;
    /**
     * Lock.
     *
     * @var mixed
     */
    private $lock;

    /**
     * Initialize the instance.
     *
     * @param mixed $db Db.
     * @throws \RuntimeException On failure.
     */
    public function __construct($db)
    {
        $prefix = $db->prefix;
        if (!is_string( $prefix ) || preg_match( '/\A[A-Za-z0-9_]+\z/D', $prefix ) !== 1
            || strlen( $prefix . 'uibms_diagnostics' ) > 64) {
            throw new \RuntimeException( 'Unsupported database prefix' );
        }
        $this->db = $db;
        $this->diagnostics = $prefix . 'uibms_diagnostics';
        $this->events = $prefix . 'uibms_events';
        $this->lock = 'wpi:' . substr( hash( 'sha256', DB_NAME . ':' . $prefix ), 0, 60 );
    }

    /**
     * Query.
     *
     * @param string $sql Sql.
     * @throws \RuntimeException On failure.
     * @return mixed
     */
    private function query(string $sql)
    {
        $result = $this->db->query( $sql );
        if (false === $result || '' !== $this->db->last_error) {
            throw new \RuntimeException( 'Storage operation unavailable' );
        }
        return $result;
    }

    /**
     * Scalar.
     *
     * @param string $sql Sql.
     * @throws \RuntimeException On failure.
     * @return mixed
     */
    private function scalar(string $sql)
    {
        $value = $this->db->get_var( $sql );
        if ('' !== $this->db->last_error) {
            throw new \RuntimeException( 'Storage read unavailable' );
        }
        return $value;
    }

    /**
     * Rows.
     *
     * @param string $sql Sql.
     * @throws \RuntimeException On failure.
     * @return array
     */
    private function rows(string $sql): array
    {
        $rows = $this->db->get_results( $sql, ARRAY_A );
        if (!is_array( $rows ) || '' !== $this->db->last_error) {
            throw new \RuntimeException( 'Storage read unavailable' );
        }
        return $rows;
    }

    /**
     * Verify table.
     *
     * @param string $name Name.
     * @param array  $columns Columns.
     * @param array  $indexes Indexes.
     * @throws \RuntimeException On failure.
     */
    private function verify_table(string $name, array $columns, array $indexes): void
    {
        $status = $this->rows( $this->db->prepare( 'SHOW TABLE STATUS LIKE %s', $this->db->esc_like( $name ) ) );
        if (count( $status ) !== 1 || $status[0]['Name'] !== $name || strcasecmp( (string) $status[0]['Engine'], 'InnoDB' ) !== 0) {
            throw new \RuntimeException( 'Unsupported storage engine or missing table' );
        }
        $actual = $this->rows( "SHOW COLUMNS FROM \x60$name\x60" );
        if (array_column( $actual, 'Field' ) !== array_keys( $columns )) {
            throw new \RuntimeException( 'Unexpected storage schema' );
        }
        foreach ($actual as $column) {
            if (!preg_match( $columns[$column['Field']], strtolower( $column['Type'] ) )
                || 'NO' !== $column['Null'] || ('id' === $column['Field'] && 'auto_increment' !== $column['Extra'])) {
                throw new \RuntimeException( 'Incompatible storage column' );
            }
        }
        $actual_indexes = array();
        foreach ($this->rows( "SHOW INDEX FROM \x60$name\x60" ) as $index) {
            $actual_indexes[$index['Key_name']][(int) $index['Seq_in_index']] = $index['Column_name'];
            if ('PRIMARY' === $index['Key_name'] && 0 !== (int) $index['Non_unique']) {
                throw new \RuntimeException( 'Invalid primary key' );
            }
        }
        foreach ($indexes as $key => $fields) {
            if (!isset( $actual_indexes[$key] )) {
                throw new \RuntimeException( 'Missing storage index' );
            }
            ksort( $actual_indexes[$key] );
            if (array_values( $actual_indexes[$key] ) !== $fields) {
                throw new \RuntimeException( 'Incompatible storage index' );
            }
        }
    }

    // Version-zero migration is explicit, idempotent and non-destructive.
    // Unknown versions are refused; future migrations need their own tested steps.
    /**
     * Ensure schema.
     *
     * @throws \RuntimeException On failure.
     */
    private function ensure_schema(): void
    {
        $version = get_option( self::OPTION, false );
        if (false !== $version && !self::supported_version( $version )) {
            throw new \RuntimeException( 'Unsupported storage schema version' );
        }
        if (false === $version) {
            $charset = $this->db->get_charset_collate();
            $this->query(
                "CREATE TABLE IF NOT EXISTS \x60$this->diagnostics\x60 (
                id bigint unsigned NOT NULL AUTO_INCREMENT,
                run_id char(32) NOT NULL,
                check_id varchar(64) NOT NULL,
                status varchar(20) NOT NULL,
                code varchar(64) NOT NULL,
                source varchar(64) NOT NULL,
                scope varchar(24) NOT NULL,
                confidence varchar(12) NOT NULL,
                evidence varchar(1024) NOT NULL,
                measured_at datetime NOT NULL,
                PRIMARY KEY (id),
                KEY measured_at (measured_at,id),
                KEY check_id (check_id,id),
                KEY run_id (run_id,id)
            ) ENGINE=InnoDB $charset"
            );
            // Reserved for DIA-09 audit/recovery design. No events written or pruned.
            $this->query(
                "CREATE TABLE IF NOT EXISTS \x60$this->events\x60 (
                id bigint unsigned NOT NULL AUTO_INCREMENT,
                operation_id varchar(64) NOT NULL,
                event_type varchar(64) NOT NULL,
                outcome varchar(20) NOT NULL,
                created_at datetime NOT NULL,
                PRIMARY KEY (id),
                KEY operation_id (operation_id,id)
            ) ENGINE=InnoDB $charset"
            );
        }
        $big = '/\Abigint(?:\(20\))? unsigned\z/D';
        $this->verify_table(
            $this->diagnostics,
            array(
            'id' => $big, 'run_id' => '/\Achar\(32\)\z/D', 'check_id' => '/\Avarchar\(64\)\z/D',
            'status' => '/\Avarchar\(20\)\z/D', 'code' => '/\Avarchar\(64\)\z/D', 'source' => '/\Avarchar\(64\)\z/D',
            'scope' => '/\Avarchar\(24\)\z/D', 'confidence' => '/\Avarchar\(12\)\z/D',
            'evidence' => '/\Avarchar\(1024\)\z/D', 'measured_at' => '/\Adatetime\z/D',
            ),
            array('PRIMARY' => array('id'), 'measured_at' => array('measured_at', 'id'),
            'check_id' => array('check_id',
            'id',),
            'run_id' => array('run_id',
            'id',),)
        );
        $this->verify_table(
            $this->events,
            array(
            'id' => $big, 'operation_id' => '/\Avarchar\(64\)\z/D', 'event_type' => '/\Avarchar\(64\)\z/D',
            'outcome' => '/\Avarchar\(20\)\z/D', 'created_at' => '/\Adatetime\z/D',
            ),
            array('PRIMARY' => array('id'), 'operation_id' => array('operation_id', 'id'))
        );
        if (false === $version) {
            // No diagnostic history in wp_options and no autoloaded schema option.
            add_option( self::OPTION, self::VERSION, '', 'no' );
            if (!in_array( get_option( self::OPTION, false ), array(self::VERSION, (string) self::VERSION), true )) {
                throw new \RuntimeException( 'Could not record storage schema version' );
            }
        }
    }

    /**
     * Cutoff.
     *
     * @return string
     */
    private function cutoff(): string
    {
        return gmdate( 'Y-m-d H:i:s', time() - self::RETENTION_DAYS * 86400 );
    }

    /**
     * Recent.
     *
     * @return array
     */
    public function recent(): array
    {
        $previous = $this->db->suppress_errors( true );
        try {
            $version = get_option( self::OPTION, false );
            if (false === $version) {
                return array('storage' => 'uninitialized', 'findings' => array());
            }
            if (!self::supported_version( $version )) {
                return array('storage' => 'restricted', 'findings' => array());
            }
            // Timestamp first, then insertion order for same-second measurements.
            // No age filter on current results: old evidence remains visible and dated.
            $table = "\x60$this->diagnostics\x60";
            $rows = $this->rows(
                $this->db->prepare(
                    "SELECT d.check_id,d.status,d.code,d.source,d.scope,d.confidence,d.evidence,d.measured_at
                 FROM $table d WHERE NOT EXISTS (SELECT 1 FROM $table newer
                 WHERE newer.check_id=d.check_id AND (newer.measured_at>d.measured_at
                 OR (newer.measured_at=d.measured_at AND newer.id>d.id)))
                 ORDER BY d.measured_at DESC,d.id DESC LIMIT %d",
                    self::READ_LIMIT + 1
                )
            );
            if (count( $rows ) > self::READ_LIMIT) {
                return array('storage' => 'restricted', 'findings' => array());
            }
            $findings = array();
            $invalid = false;
            foreach ($rows as $row) {
                try {
                    $findings[] = Finding::from_row( $row )->data();
                } catch (\Throwable $error) {
                    $invalid = true;
                }
            }
            return array('storage' => $invalid ? 'restricted' : 'ready', 'findings' => $findings);
        } catch (\Throwable $error) {
            return array('storage' => 'restricted', 'findings' => array());
        } finally {
            $this->db->suppress_errors( $previous );
        }
    }

    /**
     * Read a bounded history for one validated identifier; never prunes or initializes on GET.
     *
     * @param string $id Id.
     * @return array
     */
    public function history(string $id): array
    {
        if (!Finding::valid_identifier( $id )) {
return array(); }
        $previous=$this->db->suppress_errors( true );
        try {
            if (!self::supported_version( get_option( self::OPTION,false ) )) {
return array(); }
            $rows=$this->rows(
                $this->db->prepare(
                    "SELECT check_id,status,code,source,scope,confidence,evidence,measured_at
                 FROM \x60$this->diagnostics\x60 WHERE check_id=%s ORDER BY measured_at DESC,id DESC LIMIT %d",
                    $id,
                    self::HISTORY_LIMIT
                )
            );
            $out=array();
            foreach ($rows as $row) {
$out[]=Finding::from_row( $row )->data(); }
            // Preserve visibility of the last usable observation even after many unsuccessful attempts.
            $usable=$this->rows(
                $this->db->prepare(
                    "SELECT check_id,status,code,source,scope,confidence,evidence,measured_at
                FROM \x60$this->diagnostics\x60 WHERE check_id=%s AND status NOT IN ('restricted','not_verified') ORDER BY measured_at DESC,id DESC LIMIT 1",
                    $id
                )
            );
            if ($usable) {
                $saved=Finding::from_row( $usable[0] )->data();
                if (!in_array( $saved,$out,true )) {
if (count( $out )>=self::HISTORY_LIMIT) {
array_pop( $out );
                } $out[]=$saved; }
            }
            return $out;
        } catch (\Throwable $error) {
return array(); } finally {
$this->db->suppress_errors( $previous ); }
    }

    /**
     * Never prune the last attempt or the last usable observation for a check.
     * Select a bounded set under the existing advisory lock, then delete only
     * those IDs in the same transaction. An unavailable retry cannot erase
     * the previous usable evidence.
     *
     * @param int  $limit Limit.
     * @param bool $expired Expired.
     * @throws \RuntimeException On failure.
     */
    private function prune_history(int $limit,bool $expired): void
    {
        $table="\x60$this->diagnostics\x60";
        $later='(n.measured_at>d.measured_at OR (n.measured_at=d.measured_at AND n.id>d.id))';
        $where="EXISTS (SELECT 1 FROM $table n WHERE n.check_id=d.check_id AND $later)
          AND (d.status IN ('restricted','not_verified') OR EXISTS
          (SELECT 1 FROM $table n WHERE n.check_id=d.check_id AND $later
          AND n.status NOT IN ('restricted','not_verified')))";
        $args=array();
        if ($expired) {
$where.=' AND d.measured_at < %s';
$args[]=$this->cutoff(); }
        $args[]=$limit;
        $rows=$this->rows( $this->db->prepare( "SELECT d.id FROM $table d WHERE $where ORDER BY d.id ASC LIMIT %d",$args ) );
        if (!$rows) {
return; }
        $ids=array();
        foreach ($rows as $row) {
            $id=(string) $row['id'];
            if (!preg_match( '/\A[1-9][0-9]{0,19}\z/D',$id )) {
throw new \RuntimeException( 'Invalid history identifier' ); }
            $ids[]=$id;
        }
        $args=array_merge( $ids,array($this->lock) );
        $sql="DELETE FROM $table WHERE id IN (".implode( ',',array_fill( 0,count( $ids ),'%s' ) ).') AND IS_USED_LOCK(%s)=CONNECTION_ID()';
        if ($this->query( $this->db->prepare( $sql,$args ) ) !== count( $ids )) {
throw new \RuntimeException( 'History cleanup unavailable' ); }
    }

    /**
     * Nonblocking per-site advisory lock. If unsupported or unavailable, do not
     * initialize, execute or write. All writers must use this boundary.
     *
     * @param callable      $collect Collect.
     * @param string        $history_producer History producer.
     * @param callable|null $after_commit After commit.
     * @param callable|null $authorized Authorized.
     * @throws \RuntimeException On failure.
     * @return string
     */
    public function record(callable $collect,string $history_producer='',?callable $after_commit=null,?callable $authorized=null): string
    {
        $previous = $this->db->suppress_errors( true );
        $locked = false;
        $transaction = false;
        $history_site='' !== $history_producer&&function_exists( 'get_current_blog_id' )?(int) get_current_blog_id():0;
        $history_prefix=$this->db->prefix;
        try {
            $lock = $this->scalar( $this->db->prepare( 'SELECT GET_LOCK(%s,0)', $this->lock ) );
            if ('1' !== (string) $lock) {
                return '0' === (string) $lock ? 'busy' : 'restricted';
            }
            $locked = true;
            if (null !== $authorized&&!$authorized()) {
return 'restricted';
            }
            $this->ensure_schema();
            $results = $collect();
            if (!is_array( $results ) || !$results || count( $results ) > Runner::MAX_CHECKS) {
                throw new \RuntimeException( 'Invalid result batch' );
            }
            if (null !== $authorized&&!$authorized()) {
return 'restricted';
            }
            foreach ($results as $finding) {
                if (!$finding instanceof Finding) {
throw new \RuntimeException( 'Invalid finding' );
                }
            }
            $run_id = bin2hex( random_bytes( 16 ) );
            $this->query( 'START TRANSACTION' );
            $transaction = true;
            // Small, indexed, bounded cleanup. Never touches audit/recovery events.
            $this->prune_history( self::MAX_PRUNE,true );
            $offset = self::MAX_ROWS - count( $results );
            $sentinel = $this->db->prepare( "SELECT id FROM \x60$this->diagnostics\x60 ORDER BY id DESC LIMIT 1 OFFSET %d", $offset );
            if ($this->scalar( $sentinel ) !== null) {
                $this->prune_history( count( $results ),false );
                if ($this->scalar( $sentinel ) !== null) {
                    // Unexpected oversized/corrupt storage: refuse growth, not an unbounded repair.
                    throw new \RuntimeException( 'Storage capacity unavailable' );
                }
            }
            foreach ($results as $finding) {
                if (!$finding instanceof Finding) {
                    throw new \RuntimeException( 'Invalid finding' );
                }
                if (null !== $authorized&&!$authorized()) {
throw new \RuntimeException( 'Authorization changed' );
                }
                $data = array_merge( array($run_id), array_values( $finding->data() ), array($this->lock) );
                // Guard the write in SQL too: wpdb may reconnect and retry a query.
                $sql = $this->db->prepare(
                    "INSERT INTO \x60$this->diagnostics\x60 (run_id,check_id,status,code,source,scope,confidence,evidence,measured_at)
                     SELECT %s,%s,%s,%s,%s,%s,%s,%s,%s WHERE IS_USED_LOCK(%s) = CONNECTION_ID()",
                    $data
                );
                if ($this->query( $sql ) !== 1) {
                    throw new \RuntimeException( 'Finding write unavailable' );
                }
            }
            // Detect a lost advisory lock (e.g. database connection replacement).
            if ((string) $this->scalar( $this->db->prepare( 'SELECT IS_USED_LOCK(%s) = CONNECTION_ID()', $this->lock ) ) !== '1') {
                throw new \RuntimeException( 'Storage lock lost' );
            }
            if (null !== $authorized&&!$authorized()) {
throw new \RuntimeException( 'Authorization changed' );
            }
            $this->query( 'COMMIT' );
            $transaction = false;
            $stored = $this->scalar(
                $this->db->prepare(
                    "SELECT COUNT(*) FROM \x60$this->diagnostics\x60 WHERE run_id = %s",
                    $run_id
                )
            );
            if (count( $results ) !== (int) $stored) {
return 'restricted';
            }
            // Primary commit confirmed. Optional companion capture must never
            // turn a successful original write into a failed scan.
            if (null !== $after_commit) {
                try {
if (null === $authorized||$authorized()) {
$after_commit( $run_id,$results );
                } } catch ( \Throwable $detail_error ) {
/* Primary commit remains authoritative. */ unset( $detail_error ); }
            }
            if ($history_site>0 && (null === $authorized||$authorized())) {
                try {
                    require_once dirname( __DIR__ ).'/History/class-service.php';
                    \UIBMS\WPInternals\History\Service::manual( $this->db,$history_prefix,$history_site,$run_id,$history_producer,$results );
                } catch ( \Throwable $history_error ) {
/* Primary data is retained. */ unset( $history_error ); }
            }
            return 'saved';
        } catch (\Throwable $error) {
            return 'restricted';
        } finally {
            try {
                if ($transaction) {
                    $this->db->query( 'ROLLBACK' );
                }
            } finally {
                try {
                    if ($locked) {
                        $this->db->get_var( $this->db->prepare( 'SELECT RELEASE_LOCK(%s)', $this->lock ) );
                    }
                } finally {
                    $this->db->suppress_errors( $previous );
                }
            }
        }
    }
}
