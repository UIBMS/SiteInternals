<?php
/**
 * Inspection finding files definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

use UIBMS\WPInternals\Diagnostics\LocalStreams;
use UIBMS\WPInternals\Diagnostics\NativeProbe;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once dirname( __DIR__ ) . '/Diagnostics/class-localstreams.php';
require_once __DIR__ . '/class-inspectionscratch.php';
require_once __DIR__ . '/class-findingassessment.php';
require_once __DIR__ . '/class-inspectionreportfailure.php';

/**
 * Private JSON lines plus fixed-width offset indexes. MySQL stores no finding rows.
 * The committed job's byte/count cursor is authoritative; interrupted appends are
 * truncated before the next write, and report pages never read uncommitted tails.
 */
final class InspectionFindingFiles {

	const MAX_BYTES = 268435456;
	/**
	 * Root.
	 *
	 * @var mixed
	 */
	private $root;
	/**
	 * Folder.
	 *
	 * @var mixed
	 */
	private $folder;
	/**
	 * Handles.
	 *
	 * @var mixed
	 */
	private $handles = array();
	/**
	 * Cursor.
	 *
	 * @var mixed
	 */
	private $cursor;
	/**
	 * Writable.
	 *
	 * @var mixed
	 */
	private $writable = false;

	/**
	 * Initialize the instance.
	 *
	 * @param string $root Root.
	 * @param string $token Token.
	 * @param array  $job Job.
	 * @throws InspectionReportFailure On failure.
	 */
	public function __construct( string $root, string $token, array $job ) {
		if ( PHP_INT_SIZE < 8 || ! preg_match( '/\A[a-f0-9]{64}\z/D', $token ) ) {
			throw new InspectionReportFailure( 'storage_report_data' );
		}
		$this->root   = $root;
		$this->folder = $root . '/report-' . $token;
		$errors       = $job['errors'] ?? 0;
		$warnings     = $job['warnings'] ?? 0;
		$bytes        = $job['report_bytes'] ?? 0;
		foreach ( array( $errors, $warnings, $bytes ) as $n ) {
			if ( ! is_int( $n ) || $n < 0 ) {
				throw new InspectionReportFailure( 'storage_report_data' );
			}
		}
		if ( $bytes > self::MAX_BYTES || $errors + $warnings > intdiv( self::MAX_BYTES, 8 ) ) {
			throw new InspectionReportFailure( 'storage_report_data' );
		}
		$this->cursor = array(
			'rows'    => $bytes,
			'all'     => 8 * ( $errors + $warnings ),
			'error'   => 8 * $errors,
			'warning' => 8 * $warnings,
		);
		if ( isset( $job['filter_counts'] ) ) {
			if ( array_keys( $job['filter_counts'] ) !== array_keys( FindingAssessment::counts() ) ) {
				throw new InspectionReportFailure( 'storage_report_data' );
			}
			foreach ( $job['filter_counts'] as $name => $n ) {
				if ( ! is_int( $n ) || $n < 0 || $n > $errors + $warnings ) {
					throw new InspectionReportFailure( 'storage_report_data' );
				}
				$this->cursor[ $name ] = 8 * $n;
			}
		}
	}

	/**
	 * A verified directory listing distinguishes absence from permission denial.
	 *
	 * @param string $dir Dir.
	 * @param string $name Name.
	 * @throws InspectionReportFailure On failure.
	 * @return bool
	 */
	private static function absent( string $dir, string $name ): bool {
		clearstatcache( true, $dir . '/' . $name );
		if ( NativeProbe::attempt( static fn() => lstat( $dir . '/' . $name ) ) !== false || is_link( $dir . '/' . $name ) ) {
			return false;
		}
		try {
			InspectionScratch::directory( $dir, false );} catch ( \Throwable $e ) {
			throw new InspectionReportFailure( 'storage_report_path' );}
			$entries = NativeProbe::attempt( static fn() => scandir( $dir ) );
			return is_array( $entries ) && ! in_array( $name, $entries, true );
	}

	/**
	 * Folder.
	 *
	 * @param bool $write Write.
	 * @throws InspectionReportFailure On failure.
	 */
	private function folder( bool $write ): void {
		if ( array_sum( $this->cursor ) > 0 && self::absent( $this->root, basename( $this->folder ) ) ) {
			throw new InspectionReportFailure( 'storage_report_lost' );
		}
		try {
			InspectionScratch::directory( $this->folder, $write );} catch ( \Throwable $e ) {
			throw new InspectionReportFailure( 'storage_report_path' );}
	}

	/**
	 * Verified handle.
	 *
	 * @param string $name Name.
	 * @param bool   $write Write.
	 * @throws InspectionReportFailure On failure.
	 * @throws \Throwable On unexpected error.
	 * @return mixed
	 */
	private function verified_handle( string $name, bool $write ) {
		$extent = $this->cursor[ $name ];
		if ( $extent > 0 && self::absent( $this->folder, $name ) ) {
			throw new InspectionReportFailure( 'storage_report_lost' );
		}
		try {
			$h = InspectionScratch::open( $this->folder . '/' . $name, $write && 0 === $extent );} catch ( \Throwable $e ) {
			throw new InspectionReportFailure( 'storage_report_path' );}
			try {
				$stat = NativeProbe::attempt( static fn() => fstat( $h ) );
				if ( ! $stat ) {
					throw new InspectionReportFailure( 'storage_report_io' );
				}
				if ( $stat['size'] < $extent ) {
					throw new InspectionReportFailure( 'storage_report_lost' );
				}
				if ( $write ) {
					if ( $stat['size'] !== $extent && ! NativeProbe::attempt( static fn() => ftruncate( $h, $extent ) ) ) {
						throw new InspectionReportFailure( 'storage_report_io' );
					}
					if ( NativeProbe::attempt( static fn() => fseek( $h, $extent ) ) !== 0 ) {
						throw new InspectionReportFailure( 'storage_report_io' );
					}
				}
				return $h;
			} catch ( \Throwable $e ) {
				LocalStreams::close( $h );
				throw $e;
			}
	}

	/**
	 * Explicit resume checks only committed nonempty extents; no findings are read or changed.
	 */
	public function check_committed(): void {
		if ( array_sum( $this->cursor ) === 0 ) {
			return;
		}
		$this->folder( false );
		foreach ( $this->cursor as $name => $extent ) {
			if ( 0 === $extent ) {
				continue;
			}
			$h = $this->verified_handle( $name, false );
			LocalStreams::close( $h );
		}
	}

	/**
	 * Open.
	 *
	 * @param bool   $write Write.
	 * @param string $filter Filter.
	 * @throws InspectionReportFailure On failure.
	 * @throws \Throwable On unexpected error.
	 */
	private function open( bool $write, string $filter = 'all' ): void {
		if ( $this->handles && $write && ! $this->writable ) {
			throw new InspectionReportFailure( 'storage_report_data' );
		}
		if ( ! $this->handles ) {
			$this->writable = $write;
			$this->folder( $write );}
		// An empty unrelated category index is irrelevant to a report page.
		// On append all indexes are opened and zero-extent files may be recreated.
		$names = $write ? array_keys( $this->cursor ) : array( 'rows', $filter );
		try {
			foreach ( $names as $name ) {
				if ( ! isset( $this->handles[ $name ] ) ) {
					$this->handles[ $name ] = $this->verified_handle( $name, $write );
				}
			}
		} catch ( \Throwable $e ) {
			$this->close();
			throw $e;}
	}

	/**
	 * Write.
	 *
	 * @param mixed  $h H.
	 * @param string $data Data.
	 * @throws InspectionReportFailure On failure.
	 */
	private static function write( $h, string $data ): void {
		$length = strlen( $data );
		$offset = 0;
		while ( $offset < $length ) {
			$n = LocalStreams::write( $h, substr( $data, $offset ) );
			if ( ! is_int( $n ) || $n <= 0 ) {
				throw new InspectionReportFailure( 'storage_report_io' );
			}
			$offset += $n;
		}
	}

	/**
	 * Append.
	 *
	 * @param array $rows Rows.
	 * @throws InspectionReportFailure On failure.
	 * @throws InspectionWorkerFailure On failure.
	 */
	public function append( array $rows ): void {
		if ( ! $rows ) {
			return;
		}
		$this->open( true );
		foreach ( array_chunk( $rows, 64 ) as $group ) {
			$data    = '';
			$indexes = array_fill_keys( array_slice( array_keys( $this->cursor ), 1 ), '' );
			foreach ( $group as $row ) {
				$type = $row['type'] ?? null;
				if ( ! in_array( $type, array( 'error', 'warning' ), true ) ) {
					throw new InspectionReportFailure( 'storage_report_data' );
				}
				$encoded = wp_json_encode( $row, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
				if ( ! is_string( $encoded ) || strlen( $encoded ) > 32768 ) {
					throw new InspectionReportFailure( 'storage_report_data' );
				}
				$offset  = $this->cursor['rows'] + strlen( $data );
				$index   = pack( 'J', $offset );
				$filters = count( $this->cursor ) > 4 ? FindingAssessment::row_filters( $row ) : array( 'all', $type );
				foreach ( $filters as $filter ) {
					if ( ! array_key_exists( $filter, $indexes ) ) {
						throw new InspectionReportFailure( 'storage_report_data' );
					}
					$indexes[ $filter ] .= $index;
				}
				$data .= $encoded . "\n";
			}
			if ( $this->cursor['rows'] + strlen( $data ) > self::MAX_BYTES ) {
				throw new InspectionWorkerFailure( 'limited' );
			}
			self::write( $this->handles['rows'], $data );
			$this->cursor['rows'] += strlen( $data );
			foreach ( $indexes as $type => $bytes ) {
				self::write( $this->handles[ $type ], $bytes );
				$this->cursor[ $type ] += strlen( $bytes );
			}
		}
	}

	/**
	 * Checkpoint.
	 *
	 * @param int   $errors Errors.
	 * @param int   $warnings Warnings.
	 * @param array $counts Counts.
	 * @throws InspectionReportFailure On failure.
	 * @return int
	 */
	public function checkpoint( int $errors, int $warnings, array $counts = array() ): int {
		if ( 8 * $errors !== $this->cursor['error'] || 8 * $warnings !== $this->cursor['warning'] ||
			8 * ( $errors + $warnings ) !== $this->cursor['all'] ) {
			throw new InspectionReportFailure( 'storage_report_data' );
		}
		foreach ( array_slice( $this->cursor, 4, null, true ) as $name => $bytes ) {
			if ( ! isset( $counts[ $name ] ) || 8 * $counts[ $name ] !== $bytes ) {
				throw new InspectionReportFailure( 'storage_report_data' );
			}
		}
		foreach ( $this->handles as $h ) {
			if ( ! NativeProbe::attempt( static fn() => fflush( $h ) ) ) {
				throw new InspectionReportFailure( 'storage_report_io' );
			}
		}
		return $this->cursor['rows'];
	}

	/**
	 * Page.
	 *
	 * @param string $filter Filter.
	 * @param int    $offset Offset.
	 * @param int    $size Size.
	 * @throws InspectionReportFailure On failure.
	 * @return array
	 */
	public function page( string $filter, int $offset, int $size ): array {
		if ( 'rows' === $filter || ! array_key_exists( $filter, $this->cursor ) || $offset < 0 || $size < 1 || $size > 50 ) {
			throw new InspectionReportFailure( 'storage_report_data' );
		}
		$count = min( $size, max( 0, intdiv( $this->cursor[ $filter ], 8 ) - $offset ) );
		if ( ! $count ) {
			return array();
		}
		$this->open( false, $filter );
		$index = $this->handles[ $filter ];
		$data  = $this->handles['rows'];
		if ( NativeProbe::attempt( static fn() => fseek( $index, $offset * 8 ) ) !== 0 ) {
			throw new InspectionReportFailure( 'storage_report_io' );
		}
		$rows = array();
		for ( $i = 0;$i < $count;++$i ) {
			$raw = LocalStreams::read( $index, 8 );
			if ( ! is_string( $raw ) || strlen( $raw ) !== 8 ) {
				throw new InspectionReportFailure( 'storage_report_io' );
			}
			$at = unpack( 'Joffset', $raw )['offset'];
			if ( ! is_int( $at ) || $at < 0 || $at >= $this->cursor['rows'] || NativeProbe::attempt( static fn() => fseek( $data, $at ) ) !== 0 ) {
				throw new InspectionReportFailure( 'storage_report_data' );
			}
			$line = NativeProbe::attempt( static fn() => fgets( $data, 32770 ) );
			// A failed position read must not be interpreted as offset zero.
			$position = NativeProbe::attempt( static fn() => ftell( $data ) );
			if ( ! is_string( $line ) || substr( $line, -1 ) !== "\n" || ! is_int( $position ) || $position !== $at + strlen( $line ) || $position > $this->cursor['rows'] ) {
				throw new InspectionReportFailure( 'storage_report_io' );
			}
			$row = json_decode( $line, true, 16 );
			if ( ! is_array( $row ) || ( 'all' !== $filter && ! in_array( $filter, count( $this->cursor ) > 4 ? FindingAssessment::row_filters( $row ) : array( $row['type'] ?? null ), true ) ) ) {
				throw new InspectionReportFailure( 'storage_report_data' );
			}
			$rows[] = $row;
		}
		return $rows;
	}

	/**
	 * Close.
	 */
	public function close(): void {
		foreach ( $this->handles as $h ) {
			LocalStreams::close( $h );
		}
		$this->handles = array();
	}
	/**
	 * Clean up resources on destruction.
	 */
	public function __destruct() {
		$this->close(); }

	/**
	 * Explicit inspection cleanup only. Never traverse arbitrary entries or symlinks.
	 *
	 * @param string $root Root.
	 * @param string $keep Keep.
	 * @throws InspectionReportFailure On failure.
	 * @return bool
	 */
	public static function cleanup( string $root, string $keep ): bool {
		$entries = NativeProbe::attempt( static fn() => scandir( $root ) );
		if ( ! is_array( $entries ) ) {
			throw new InspectionReportFailure( 'storage_report_path' );
		}
		foreach ( $entries as $name ) {
			if ( 'report-' . $keep === $name || ! preg_match( '/\Areport-[a-f0-9]{64}\z/D', $name ) ) {
				continue;
			}
			if ( self::absent( $root, $name ) ) {
				continue;
			}
			$dir = '' === $keep ? InspectionScratch::reset_directory( $root . '/' . $name, true ) : InspectionScratch::directory( $root . '/' . $name, false );
			if ( null === $dir ) {
				continue; // A regular file is not a legacy report directory.
			}
			$identity = NativeProbe::attempt( static fn() => lstat( $dir ) );
			if ( ! $identity ) {
				throw new InspectionReportFailure( 'storage_report_path' );
			}
			foreach ( array_merge( array( 'rows' ), FindingAssessment::filters() ) as $file ) {
				$path = $dir . '/' . $file;
				if ( ! file_exists( $path ) && ! is_link( $path ) ) {
					continue;
				}
				if ( ! InspectionScratch::discard( $path ) && ! self::absent( $dir, $file ) ) {
					throw new InspectionReportFailure( 'storage_report_io' );
				}
			}
			clearstatcache( true, $dir );
			$current = NativeProbe::attempt( static fn() => lstat( $dir ) );
			if ( ! $current && self::absent( $root, $name ) ) {
				return false;
			}
			if ( ! $current || $current['dev'] !== $identity['dev'] || $current['ino'] !== $identity['ino']
				|| $current['uid'] !== $identity['uid'] || InspectionScratch::directory( $dir, false ) !== $dir ) {
				throw new InspectionReportFailure( 'storage_report_path' );
			}
			if ( ! LocalStreams::remove_directory( $dir ) && ! self::absent( $root, $name ) ) {
				throw new InspectionReportFailure( 'storage_report_io' );
			}
			return false;
		}
		return true;
	}
}
