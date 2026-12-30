<?php
/**
 * Core report store definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

require_once dirname( __DIR__ ) . '/Inspector/class-assessmentstorage.php';

use UIBMS\WPInternals\Inspector\AssessmentStorage;

/** A fixed number of private, site-scoped report slots; no autoloaded payloads. */
final class CoreReportStore {

	const KEYS                 = array( 'session', 'working', 'integrity', 'integrity_previous', 'vulnerabilities', 'vulnerabilities_previous', 'cron', 'updates' );
	const ADVISORY_KEYS        = array( 'advisory_work', 'probe_wpvulnerability', 'probe_nvd', 'vulnerabilities_wpv', 'vulnerabilities_nvd' );
	const FILE_PARTS           = array( 'file_part_0', 'file_part_1', 'file_part_2', 'file_part_3', 'file_part_4', 'file_part_5', 'file_part_6' );
	const FILE_KEYS            = array( 'file_work', 'file_latest', 'file_baseline', 'file_usable', ...self::FILE_PARTS );
	const RUN_KEYS             = array( 'quick_latest' );
	const SECURITY_KEYS        = array( 'security_latest', 'security_usable' );
	const CRON_KEYS            = array( 'cron_test' );
	const FUNCTION_KEYS        = array( 'function_latest', 'function_usable', 'function_cache', 'function_media' );
	const MAX_BYTES            = 2097152;
	const COMPONENT_WORK_KEYS  = array( 'maintenance', 'advisory_latest', 'advisory_usable' );
	const COMPONENT_WORK_BYTES = 524288;
	/**
	 * Inspection only.
	 *
	 * @var mixed
	 */
	private $inspection_only;
	/**
	 * Inspection table.
	 *
	 * @var mixed
	 */
	private $inspection_table;
	const INSPECTION_KEYS = array( 'inspection_job', 'quality_index' );
	/**
	 * Component work only.
	 *
	 * @var mixed
	 */
	private $component_work_only;
	/**
	 * Component work table.
	 *
	 * @var mixed
	 */
	private $component_work_table;
	/**
	 * Component prefix.
	 *
	 * @var mixed
	 */
	private $component_prefix;
	/**
	 * Component site.
	 *
	 * @var mixed
	 */
	private $component_site;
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
	 * Advisory table.
	 *
	 * @var mixed
	 */
	private $advisory_table;
	/**
	 * Advisory ready.
	 *
	 * @var mixed
	 */
	private $advisory_ready = false;
	/**
	 * File table.
	 *
	 * @var mixed
	 */
	private $file_table;
	/**
	 * File ready.
	 *
	 * @var mixed
	 */
	private $file_ready = false;
	/**
	 * Run table.
	 *
	 * @var mixed
	 */
	private $run_table;
	/**
	 * Run ready.
	 *
	 * @var mixed
	 */
	private $run_ready = false;
	/**
	 * Security table.
	 *
	 * @var mixed
	 */
	private $security_table;
	/**
	 * Security ready.
	 *
	 * @var mixed
	 */
	private $security_ready = false;
	/**
	 * Cron table.
	 *
	 * @var mixed
	 */
	private $cron_table;
	/**
	 * Cron only.
	 *
	 * @var mixed
	 */
	private $cron_only;
	/**
	 * Function only.
	 *
	 * @var mixed
	 */
	private $function_only;
	/**
	 * Function table.
	 *
	 * @var mixed
	 */
	private $function_table;
	/**
	 * Lock.
	 *
	 * @var mixed
	 */
	private $lock;
	/**
	 * Locked.
	 *
	 * @var mixed
	 */
	private $locked = false;
	/**
	 * Initialize the instance.
	 *
	 * @param mixed $db Db.
	 * @param bool  $cron_only Cron only.
	 * @param bool  $function_only Function only.
	 * @param bool  $component_only Component only.
	 * @param bool  $component_work_only Component work only.
	 * @param bool  $inspection_only Inspection only.
	 * @throws \RuntimeException On failure.
	 * @throws \InvalidArgumentException On failure.
	 */
	public function __construct( $db, bool $cron_only = false, bool $function_only = false, bool $component_only = false, bool $component_work_only = false, bool $inspection_only = false ) {
		$prefix = $db->prefix;
		if ( ! is_string( $prefix ) || ! preg_match( '/\A[A-Za-z0-9_]+\z/D', $prefix ) || strlen( $prefix . 'uibms_core_advisory' ) > 64 ) {
			throw new \RuntimeException( 'Unsupported prefix' ); }
		$this->db             = $db;
		$this->table          = $prefix . 'uibms_core_reports';
		$this->advisory_table = $prefix . 'uibms_core_advisory';
		$this->file_table     = $prefix . 'uibms_core_files';
		$this->run_table      = $prefix . 'uibms_core_runs';
		$this->security_table = $prefix . 'uibms_core_security';
		if ( $component_only ) {
			throw new \InvalidArgumentException( 'Unsupported component report scope' );
		}
		if ( (int) $cron_only + (int) $function_only + (int) $component_work_only + (int) $inspection_only > 1 ) {
			throw new \InvalidArgumentException( 'Conflicting report scope' );
		}
		$this->cron_only            = $cron_only;
		$this->cron_table           = $prefix . 'uibms_core_cron';
		$this->function_only        = $function_only;
		$this->function_table       = $prefix . 'uibms_core_function';
		$this->component_prefix     = $prefix;
		$this->component_work_only  = $component_work_only;
		$this->component_work_table = $prefix . 'uibms_wpi_compwork';
		$this->inspection_only      = $inspection_only;
		$this->inspection_table     = $prefix . 'uibms_wpi_inspect';
		if ( $inspection_only && strlen( $this->inspection_table ) > 64 ) {
			throw new \RuntimeException( 'Unsupported inspection prefix' );
		}
		$this->component_site = ( $component_work_only || $inspection_only ) ? (int) get_current_blog_id() : 0;
		if ( $component_work_only && strlen( $this->component_work_table ) > 64 ) {
			throw new \RuntimeException( 'Unsupported component work prefix' );
		}
		$this->lock = ( $inspection_only ? 'wpx:' : ( $component_work_only ? 'wpw:' : ( $function_only ? 'wpf:' : ( $cron_only ? 'wpt:' : 'wpc:' ) ) ) ) . substr( hash( 'sha256', DB_NAME . ':' . $prefix ), 0, 60 );
	}
	/**
	 * Query.
	 *
	 * @param string $sql Sql.
	 * @throws \RuntimeException On failure.
	 * @return mixed
	 */
	private function query( string $sql ) {
		$r = $this->db->query( $sql );
		if ( false === $r || '' !== $this->db->last_error ) {
			throw new \RuntimeException( 'Report storage unavailable' ); }
		return $r;
	}
	/**
	 * Scalar.
	 *
	 * @param string $sql Sql.
	 * @throws \RuntimeException On failure.
	 * @return mixed
	 */
	private function scalar( string $sql ) {
		$r = $this->db->get_var( $sql );
		if ( '' !== $this->db->last_error ) {
			throw new \RuntimeException( 'Report read unavailable' ); }
		return $r;
	}
	/**
	 * Rows.
	 *
	 * @param string $sql Sql.
	 * @throws \RuntimeException On failure.
	 * @return array
	 */
	private function rows( string $sql ): array {
		$r = $this->db->get_results( $sql, ARRAY_A );
		if ( ! is_array( $r ) || '' !== $this->db->last_error ) {
			throw new \RuntimeException( 'Report schema unavailable' ); }
		return $r;
	}
	/**
	 * Component allowed.
	 *
	 * @return bool
	 */
	private function component_allowed(): bool {
		if ( ! $this->component_work_only && ! $this->inspection_only ) {
			return true;
		}
		require_once __DIR__ . '/class-componentaccess.php';
		return $this->db->prefix === $this->component_prefix && (int) get_current_blog_id() === $this->component_site &&
			( $this->inspection_only ? ( ! is_multisite() && ComponentAccess::allowed( 'components.plugins' ) ) : ComponentAccess::any() );
	}
	/**
	 * Limit.
	 *
	 * @param string $key Key.
	 * @return int
	 */
	private function limit( string $key ): int {
		if ( $this->inspection_only ) {
			return 'quality_index' === $key ? 2097152 : 16384;
		}return $this->component_work_only ? ( 'maintenance' === $key ? 16384 : self::COMPONENT_WORK_BYTES ) : ( $this->function_only ? 16384 : ( $this->cron_only ? 1024 : self::MAX_BYTES ) );}
	/**
	 * Valid key.
	 *
	 * @param string $key Key.
	 * @throws \InvalidArgumentException On failure.
	 */
	private function valid_key( string $key ): void {
		if ( ! in_array( $key, $this->inspection_only ? self::INSPECTION_KEYS : ( $this->component_work_only ? self::COMPONENT_WORK_KEYS : ( $this->function_only ? self::FUNCTION_KEYS : ( $this->cron_only ? self::CRON_KEYS : array_merge( self::KEYS, self::ADVISORY_KEYS, self::FILE_KEYS, self::RUN_KEYS, self::SECURITY_KEYS ) ) ) ), true ) ) {
			throw new \InvalidArgumentException( 'Unknown report slot' ); } }
	/**
	 * Table for.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	private function table_for( string $key ): string {
		if ( $this->inspection_only ) {
			return $this->inspection_table;
		}if ( $this->component_work_only ) {
			return $this->component_work_table;
		}if ( $this->function_only ) {
			return $this->function_table;
		}if ( $this->cron_only ) {
			return $this->cron_table;
		}return in_array( $key, self::SECURITY_KEYS, true ) ? $this->security_table : ( in_array( $key, self::RUN_KEYS, true ) ? $this->run_table : ( in_array( $key, self::FILE_KEYS, true ) ? $this->file_table : ( in_array( $key, self::ADVISORY_KEYS, true ) ? $this->advisory_table : $this->table ) ) ); }
	/**
	 * Ensure table.
	 *
	 * @param string $name Name.
	 * @param array  $keys Keys.
	 * @param bool   $create Whether to create a missing table.
	 * @param bool   $validate_slots Whether to validate stored slot names.
	 * @throws \RuntimeException On failure.
	 */
	private function ensure_table( string $name, array $keys, bool $create = true, bool $validate_slots = true ): void {
		$table = "\x60$name\x60";
		if ( $create ) {
			$charset = $this->db->get_charset_collate();
			$this->query( "CREATE TABLE IF NOT EXISTS $table (report_key varchar(32) NOT NULL, payload mediumtext NOT NULL, updated_at datetime NOT NULL, PRIMARY KEY (report_key)) ENGINE=InnoDB $charset" );
		}
		$status = $this->rows( $this->db->prepare( 'SHOW TABLE STATUS LIKE %s', $this->db->esc_like( $name ) ) );
		if ( count( $status ) !== 1 || $status[0]['Name'] !== $name || strcasecmp( (string) $status[0]['Engine'], 'InnoDB' ) !== 0 ) {
			throw new \RuntimeException( 'Unexpected report table engine' );
		}
		$columns = $this->rows( "SHOW COLUMNS FROM $table" );
		if ( array_column( $columns, 'Field' ) !== array( 'report_key', 'payload', 'updated_at' ) || array_map( 'strtolower', array_column( $columns, 'Type' ) ) !== array( 'varchar(32)', 'mediumtext', 'datetime' ) || array_column( $columns, 'Null' ) !== array( 'NO', 'NO', 'NO' ) ) {
			throw new \RuntimeException( 'Unexpected report schema' );
		}
		$indexes = $this->rows( "SHOW INDEX FROM $table" );
		if ( count( $indexes ) !== 1 || 'PRIMARY' !== $indexes[0]['Key_name'] || 'report_key' !== $indexes[0]['Column_name'] || 0 !== (int) $indexes[0]['Non_unique'] ) {
			throw new \RuntimeException( 'Unexpected report index' );
		}
		if ( ! $validate_slots ) {
			return; // The reset addresses only its named slots in this verified table.
		}
		if ( $this->component_work_only || $this->inspection_only ) {
			$observed = $this->rows( "SELECT report_key FROM $table LIMIT 5" );
			if ( count( $observed ) > count( $keys ) || array_diff( array_column( $observed, 'report_key' ), $keys ) ) {
				throw new \RuntimeException( 'Unexpected component slots' );
			}
			return;
		}
		$count = $this->scalar( "SELECT COUNT(*) FROM $table" );
		if ( (int) $count > count( $keys ) ) {
			throw new \RuntimeException( 'Unexpected report capacity' );
		}
	}
	/**
	 * Exclusive.
	 *
	 * @param callable $work Work.
	 * @param bool     $existing_cron_only Skip creation of the probe table.
	 * @param bool     $inspection_reset Preserve unrelated slots during an explicit Inspector reset.
	 * @return string
	 */
	public function exclusive( callable $work, bool $existing_cron_only = false, bool $inspection_reset = false ): string {
		if ( ! $this->component_allowed() ) {
			return 'restricted';
		}
		$previous = $this->db->suppress_errors( true );
		try {
			$locked = $this->scalar( $this->db->prepare( 'SELECT GET_LOCK(%s,0)', $this->lock ) );
			if ( '1' !== (string) $locked ) {
				return '0' === (string) $locked ? 'busy' : 'restricted';
			}
			$this->locked = true;
			if ( $this->inspection_only ) {
				if ( ! $this->component_allowed() ) {
					return 'restricted';
				}
				$this->ensure_table( $this->inspection_table, self::INSPECTION_KEYS, true, ! $inspection_reset );
			} elseif ( $this->component_work_only ) {
				if ( ! $this->component_allowed() ) {
					return 'restricted';
				}
				$this->ensure_table( $this->component_work_table, self::COMPONENT_WORK_KEYS );
			} elseif ( $existing_cron_only && $this->cron_only ) {
				$status = $this->rows( $this->db->prepare( 'SHOW TABLE STATUS LIKE %s', $this->db->esc_like( $this->cron_table ) ) );
				if ( ! $status ) {
					return 'saved';
				}
				$this->ensure_table( $this->cron_table, self::CRON_KEYS, false );
			} elseif ( $this->function_only ) {
				$this->ensure_table( $this->function_table, self::FUNCTION_KEYS );
			} else {
				$this->ensure_table( $this->cron_only ? $this->cron_table : $this->table, $this->cron_only ? self::CRON_KEYS : self::KEYS );
			}
			$this->advisory_ready = false;
			$this->file_ready     = false;
			$this->run_ready      = false;
			$this->security_ready = false;
			return $work( $this );
		} catch ( \Throwable $e ) {
			return 'restricted'; } finally {
			if ( $this->locked ) {
				$this->db->get_var( $this->db->prepare( 'SELECT RELEASE_LOCK(%s)', $this->lock ) );
				$this->locked = false; }
			$this->db->suppress_errors( $previous );
			}
	}
	/**
	 * GET does not initialize schema, write, or fetch remote data.
	 *
	 * @param string $key Key.
	 * @throws \RuntimeException On failure.
	 * @throws \Throwable On unexpected error.
	 * @return array|null
	 */
	public function get( string $key ): ?array {
		$this->valid_key( $key );
		if ( ! $this->component_allowed() ) {
			return null;
		}
		// A complete latest report serves both detail views until a partial scan replaces it.
		$aliases = array(
			'file_usable'     => 'file_latest',
			'security_usable' => 'security_latest',
			'function_usable' => 'function_latest',
		);
		if ( isset( $aliases[ $key ] ) ) {
			$latest = $this->get( $aliases[ $key ] );
			if ( true === ( $latest['complete'] ?? false ) ) {
				return $latest;
			}
		}
		$table    = $this->table_for( $key );
		$strict   = $this->locked && ( in_array( $key, array( 'session', 'security_latest', 'function_latest' ), true ) || $this->component_work_only || $this->inspection_only || ( $this->file_ready && $table === $this->file_table ) );
		$previous = $this->db->suppress_errors( true );
		try {
			$payload = $this->scalar( $this->db->prepare( "SELECT payload FROM \x60$table\x60 WHERE report_key=%s AND OCTET_LENGTH(payload)<=%d", $key, $this->limit( $key ) ) );
			if ( ! is_string( $payload ) || strlen( $payload ) > $this->limit( $key ) ) {
				if ( $strict && $this->scalar( $this->db->prepare( "SELECT report_key FROM \x60$table\x60 WHERE report_key=%s", $key ) ) !== null ) {
					throw new \RuntimeException( 'Report payload unreadable' );
				}
				return null;
			}
			$data = json_decode( $payload, true, 16 );
			if ( ! is_array( $data ) || json_last_error() !== JSON_ERROR_NONE ) {
				if ( $strict ) {
					throw new \RuntimeException( 'Report payload invalid' );
				}return null;}
			return 'quality_index' === $key ? AssessmentStorage::unpack_index( $data ) : $data;
		} catch ( \Throwable $e ) {
			if ( $strict ) {
				throw $e;
			}return null; } finally {
			$this->db->suppress_errors( $previous ); }
	}
	/**
	 * Only the locked probe can distinguish an absent row from unreadable data.
	 *
	 * @throws \RuntimeException On failure.
	 * @return bool
	 */
	public function cron_slot_exists(): bool {
		if ( ! $this->cron_only || ! $this->locked ) {
			throw new \RuntimeException( 'Cron slot check requires its lock' );
		}
		return (int) $this->scalar( $this->db->prepare( "SELECT COUNT(*) FROM \x60{$this->cron_table}\x60 WHERE report_key=%s", 'cron_test' ) ) === 1;
	}
	/**
	 * Put.
	 *
	 * @param string $key Key.
	 * @param array  $data Data.
	 * @throws \RuntimeException On failure.
	 */
	public function put( string $key, array $data ): void {
		$this->valid_key( $key );
		if ( ! $this->locked || ! $this->component_allowed() ) {
			throw new \RuntimeException( 'Report write requires lock' );
		}
		$table = $this->table_for( $key );
		if ( $table === $this->advisory_table && ! $this->advisory_ready ) {
			$this->ensure_table( $table, self::ADVISORY_KEYS );
			$this->advisory_ready = true;}
		if ( $table === $this->file_table && ! $this->file_ready ) {
			$this->prepare_files();
		}
		if ( $table === $this->run_table && ! $this->run_ready ) {
			$this->ensure_table( $table, self::RUN_KEYS );
			$this->run_ready = true;}
		if ( $table === $this->security_table && ! $this->security_ready ) {
			$this->ensure_table( $table, self::SECURITY_KEYS );
			$this->security_ready = true;}
		if ( 'quality_index' === $key ) {
			$data = AssessmentStorage::pack_index( $data );
		}
		$payload = wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION );
		if ( ! is_string( $payload ) || strlen( $payload ) > $this->limit( $key ) ) {
			throw new \RuntimeException( 'Report size limit reached' );
		}
		$guard = 'IS_USED_LOCK(%s)=CONNECTION_ID()';
		$sql   = $this->db->prepare(
			"INSERT INTO \x60$table\x60 (report_key,payload,updated_at)
            SELECT %s,%s,%s WHERE $guard
            ON DUPLICATE KEY UPDATE payload=VALUES(payload),updated_at=VALUES(updated_at)",
			$key,
			$payload,
			gmdate( 'Y-m-d H:i:s' ),
			$this->lock
		);
		$this->query( $sql );
		if ( (string) $this->scalar( $this->db->prepare( 'SELECT IS_USED_LOCK(%s)=CONNECTION_ID()', $this->lock ) ) !== '1' ) {
			throw new \RuntimeException( 'Report lock lost' );
		}
		$stored = $this->scalar( $this->db->prepare( "SELECT SHA2(payload,256) FROM \x60$table\x60 WHERE report_key=%s", $key ) );
		if ( ! is_string( $stored ) || ! hash_equals( hash( 'sha256', $payload ), strtolower( $stored ) ) ) {
			throw new \RuntimeException( 'Report verification failed' );
		}
	}
	/**
	 * Preserve the last successful report before replacing it with a partial attempt.
	 *
	 * @param string $key    Current report slot.
	 * @param array  $report New validated report.
	 * @throws \InvalidArgumentException On an unsupported slot or status.
	 */
	public function publish( string $key, array $report ): void {
		$pairs = array(
			'security_latest' => 'security_usable',
			'function_latest' => 'function_usable',
		);
		$this->valid_key( $key );
		if ( ! isset( $pairs[ $key ] ) || ! is_bool( $report['complete'] ?? null ) ) {
			throw new \InvalidArgumentException( 'Invalid report pair' );
		}
		if ( ! $report['complete'] ) {
			// A security table might not exist on a first partial result.
			if ( 'security_latest' === $key && $this->locked && ! $this->security_ready ) {
				$this->ensure_table( $this->security_table, self::SECURITY_KEYS );
				$this->security_ready = true;
			}
			$prior = $this->get( $key );
			if ( true === ( $prior['complete'] ?? false ) ) {
				$this->put( $pairs[ $key ], $prior );
			}
		}
		$this->put( $key, $report );
		if ( $report['complete'] ) {
			$this->retire( $pairs[ $key ] );
		}
	}

	/**
	 * Best-effort cleanup after a verified write under the owning site's lock.
	 * Only these five redundant or temporary slots are eligible.
	 *
	 * @param string $key Obsolete slot.
	 */
	public function retire( string $key ): void {
		if ( ! $this->locked || ! $this->component_allowed() || $this->db->prefix !== $this->component_prefix
			|| ! in_array( $key, array( 'working', 'advisory_work', 'security_usable', 'function_usable', 'advisory_usable' ), true ) ) {
			return;
		}
		$this->valid_key( $key );
		$table = $this->table_for( $key );
		try {
			if ( 'advisory_work' === $key && ! $this->advisory_ready ) {
				$this->ensure_table( $table, self::ADVISORY_KEYS, false );
				$this->advisory_ready = true;
			}
			if ( 'security_usable' === $key && ! $this->security_ready ) {
				return;
			}
			$this->query(
				$this->db->prepare(
					"DELETE FROM \x60$table\x60 WHERE report_key=%s AND IS_USED_LOCK(%s)=CONNECTION_ID()",
					$key,
					$this->lock
				)
			);
		} catch ( \Throwable $exception ) {
			// A missing table or denied DELETE cannot invalidate the committed report.
			return;
		}
	}

	/**
	 * Validate the file table before reading slots that a locked scan may replace.
	 *
	 * @throws \RuntimeException On a missing scan lock.
	 */
	public function prepare_files(): void {
		$this->valid_key( 'file_work' );
		if ( ! $this->locked ) {
			throw new \RuntimeException( 'Filesystem survey requires lock' );
		}
		if ( ! $this->file_ready ) {
			$this->ensure_table( $this->file_table, self::FILE_KEYS );
			$this->file_ready = true;
		}
	}

	/**
	 * Reclaim a superseded checkpoint only after the session transition was verified.
	 * A failed cleanup must not turn a committed step into a failed scan.
	 *
	 * @param bool $complete Whether the latest verified report replaces the fallback.
	 */
	public function release_files( bool $complete = false ): void {
		$this->valid_key( 'file_work' );
		if ( ! $this->locked ) {
			return;
		}
		try {
			if ( ! $this->file_ready ) {
				$this->ensure_table( $this->file_table, self::FILE_KEYS, false );
				$this->file_ready = true;
			}
			$keys = array_merge( array( 'file_work' ), self::FILE_PARTS );
			if ( $complete ) {
				$keys[] = 'file_usable';
			}
			$slots  = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
			$keys[] = $this->lock;
			$this->query(
				$this->db->prepare(
					"DELETE FROM \x60{$this->file_table}\x60 WHERE report_key IN ($slots) AND IS_USED_LOCK(%s)=CONNECTION_ID()",
					$keys
				)
			);
		} catch ( \Throwable $exception ) {
			// A missing table needs no cleanup. Leftover work is retried at the next scan.
			return;
		}
	}

	/**
	 * Only the Inspector's two fixed slots, under its existing verified site lock.
	 *
	 * @throws \RuntimeException On failure.
	 */
	public function clear_inspection(): void {
		if ( ! $this->inspection_only || ! $this->locked || ! $this->component_allowed() ) {
			throw new \RuntimeException( 'Inspector reset requires lock' );
		}
		$this->query(
			$this->db->prepare(
				"DELETE FROM \x60{$this->inspection_table}\x60 WHERE report_key IN (%s,%s) AND IS_USED_LOCK(%s)=CONNECTION_ID()",
				'inspection_job',
				'quality_index',
				$this->lock
			)
		);
		if ( (string) $this->scalar( $this->db->prepare( 'SELECT IS_USED_LOCK(%s)=CONNECTION_ID()', $this->lock ) ) !== '1' ||
			(int) $this->scalar(
				$this->db->prepare(
					"SELECT COUNT(*) FROM \x60{$this->inspection_table}\x60 WHERE report_key IN (%s,%s)",
					'inspection_job',
					'quality_index'
				)
			) !== 0 ) {
			throw new \RuntimeException( 'Inspector reset unconfirmed' );
		}
	}
	/**
	 * Rotate.
	 *
	 * @param string $key Key.
	 * @param array  $data Data.
	 * @throws \InvalidArgumentException On failure.
	 */
	public function rotate( string $key, array $data ): void {
		if ( ! in_array( $key, array( 'integrity', 'vulnerabilities' ), true ) ) {
			throw new \InvalidArgumentException( 'Unknown rotating report' );
		}
		$old = $this->get( $key );
		// Retry after a failed summary write must not rotate the same report twice.
		if ( null !== $old && ( $old['scan_id'] ?? null ) !== ( $data['scan_id'] ?? null ) ) {
			$usable = 'integrity' === $key ? ( ! empty( $old['inventory_complete'] ) && isset( $old['counts'], $old['expected_count'] ) && array_sum( $old['counts'] ) === $old['expected_count'] && ( $old['counts']['unverified'] ?? 1 ) === 0 ) : ( ! empty( $old['fresh'] ) && ( $old['malformed'] ?? 1 ) === 0 && empty( $old['partial'] ) );
			if ( $usable ) {
				$this->put( $key . '_previous', $old );
			}
		}
		$this->put( $key, $data );
	}
}
