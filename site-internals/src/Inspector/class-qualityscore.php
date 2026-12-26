<?php
/**
 * Plugin quality scoring and aggregate evidence.
 *
 * @package UIBMS\WPInternals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once __DIR__ . '/class-qualityrules.php';
require_once __DIR__ . '/class-findingassessment.php';
require_once __DIR__ . '/class-php-compatibility.php';

/** Bounded, per-job quality counters. No finding text or source in the saved index. */
final class QualityScore {

	const MODEL = '3.7';
	// Half-point units avoid accumulating floating-point uncertainty.
	const REVIEW_UNITS           = array(
		'critical'      => 20,
		'high'          => 10,
		'moderate'      => 4,
		'low'           => 1,
		'informational' => 0,
	);
	const REVIEW_LIMIT           = 30;
	const HIGH_REVIEW_CAP        = 79;
	const CRITICAL_CONFIRMED_CAP = 39;
	const HIGH_CONFIRMED_CAP     = 69;
	const GRADES                 = array(
		'A+' => 95,
		'A'  => 90,
		'B'  => 80,
		'C'  => 70,
		'D'  => 60,
		'E'  => 40,
		'F'  => 0,
	);
	const WEIGHTS                = array(
		'security'        => 30,
		'wordpress'       => 30,
		'performance'     => 10,
		'maintainability' => 10,
		'conventions'     => 10,
		'compatibility'   => 10,
	);
	const DEDUCTIONS             = array(
		'critical'      => 40,
		'high'          => 20,
		'moderate'      => 8,
		'low'           => 2,
		'informational' => 0,
	);
	const FAMILIES               = array( 'php_parser', 'wpcs_static', 'plugin_check_static', 'local_static', 'plugin_check_runtime', 'advanced_dataflow', 'cross_version_compatibility' );
	const EVALUATED              = array( 'php_parser', 'wpcs_static', 'plugin_check_static', 'local_static' );

	/**
	 * Resolve the quality category for a scanner rule.
	 *
	 * @param string $code Rule identifier.
	 * @return string
	 */
	public static function category( string $code ): string {
		return FindingAssessment::category( $code );
	}

	/**
	 * Accumulate the classified evidence for one committed PHP file.
	 *
	 * @param array  $job    Committed job state.
	 * @param array  $facts  Static evidence facts.
	 * @param array  $rows   Classified findings.
	 * @param string $path   Relative file path.
	 * @param string|null $digest Source fingerprint; null for an omitted-file observation.
	 * @return void
	 */
	public static function collect( array &$job, array $facts, array $rows, string $path, ?string $digest ): void {
		if ( ! isset( $job['quality'] ) ) {
			$zero           = array_fill_keys( array_keys( self::WEIGHTS ), 0 );
			$job['quality'] = array(
				'points'              => $zero,
				'review_units'        => $zero,
				'critical_review'     => false,
				'unknown'             => 0,
				'syntax'              => 0,
				'review'              => false,
				'cap'                 => 100,
				'duplicates'          => 0,
				'raw'                 => 0,
				'documented'          => 0,
				'context_files'       => 0,
				'compatibility_files' => 0,
				'fingerprint'         => hash( 'sha256', 'UIBMS-PHP-1' ),
			);
		}
		if ( ! isset( $job['filter_counts'] ) ) {
			$job['filter_counts'] = FindingAssessment::counts();
		}
		$q                         =& $job['quality'];
		if ( null !== $digest ) {
			$q['fingerprint'] = hash( 'sha256', $q['fingerprint'] . "\0" . $path . "\0" . $digest );
		}
		$q['unknown']             += $facts['unknown'];
		$q['syntax']              += (int) $facts['syntax'];
		$q['context_files']       += (int) ( $facts['context_checked'] ?? false );
		$q['compatibility_files'] += (int) ( $facts['compatibility_checked'] ?? false );
		foreach ( $rows as $row ) {
			$category = $row['category'];
			$status   = $row['status'];
			$level    = $row['level'];
			foreach ( array_slice( FindingAssessment::row_filters( $row ), 2 ) as $filter ) {
				++$job['filter_counts'][ $filter ];
			}
			$observations = 0;
			foreach ( $row['evidence'] as $entry ) {
				$observations += count( $entry['profiles'] );
			}
			$q['raw']        += $observations;
			$q['duplicates'] += max( 0, $observations - 1 );
			if ( $row['documented'] ) {
				++$q['documented'];
			}
			if ( 'review' === $status ) {
				if ( 'security' === $category ) {
					$q['review'] = true;
					if ( 'critical' === $level ) {
						$q['critical_review'] = true;
					} elseif ( 'high' === $level ) {
						$q['cap'] = min( self::HIGH_REVIEW_CAP, $q['cap'] );
					}
				}
				if ( isset( self::WEIGHTS[ $category ] ) ) {
					$q['review_units'][ $category ] = min( 2 * self::REVIEW_LIMIT, $q['review_units'][ $category ] + self::REVIEW_UNITS[ $level ] );
				}
				continue;
			}
			if ( 'confirmed' !== $status || ! isset( self::WEIGHTS[ $category ] ) ) {
				continue;
			}
			$q['points'][ $category ] = min( 100, $q['points'][ $category ] + self::DEDUCTIONS[ $level ] );
			// Confirmed security findings impose stricter caps than unresolved observations.
			if ( 'security' === $category ) {
				if ( 'critical' === $level ) {
					$q['cap'] = min( self::CRITICAL_CONFIRMED_CAP, $q['cap'] );
				} elseif ( 'high' === $level ) {
					$q['cap'] = min( self::HIGH_CONFIRMED_CAP, $q['cap'] );
				}
			}
		}
	}

	/**
	 * Resolve a grade from the shared model thresholds.
	 *
	 * @param int|null $score Overall weighted score, or null if withheld.
	 * @return string
	 */
	public static function grade( ?int $score ): string {
		if ( null === $score ) {
			return '';
		}
		foreach ( self::GRADES as $grade => $threshold ) {
			if ( $score >= $threshold ) {
				return $grade;
			}
		}
		return '';
	}

	/**
	 * Finalize the observed evidence without granting a grade to incomplete scans.
	 *
	 * @param array $job Committed scan state.
	 * @param int   $now Assessment timestamp.
	 * @return array
	 */
	public static function finish( array $job, int $now ): array {
		$q          = $job['quality'] ?? null;
		$files      = $job['php_files'];
		$discovered = $job['php_discovered'] ?? ( $files + $job['skipped'] );
		$parsed     = max( 0, $files - ( $q['syntax'] ?? 0 ) );
		$partial    = ! $q || $job['skipped'] || $job['unsafe'] || ! $files || $files !== $discovered;
		$sum        = 0;
		$weights    = 0;
		$marks      = array();
		foreach ( self::WEIGHTS as $key => $weight ) {
			$marks[ $key ] = null;
			// Host parser rejection does not amount to passing the static rules.
			// A missing declared PHP minimum leaves the compatibility range unknown.
			if ( $partial || ! $parsed || ! empty( $q['syntax'] ) || ( 'compatibility' === $key && ( ! is_int( $job['php_minimum'] ?? null ) || $q['compatibility_files'] !== $files ) ) ) {
				continue;
			}
			// Half-point arithmetic is exact, including rounding at grade boundaries.
			$units         = max( 0, 200 - 2 * $q['points'][ $key ] - $q['review_units'][ $key ] );
			$marks[ $key ] = intdiv( $units, 2 );
			$sum          += $units * $weight;
			$weights      += $weight;
		}
		$score = array_sum( self::WEIGHTS ) === $weights && ! $partial && ! $q['syntax'] && ! $q['critical_review'] ? intdiv( $sum, 2 * $weights ) : null;
		if ( null !== $score ) {
			$score = min( $q['cap'], $score );
		}
		$grade = self::grade( $score );
		// A failed parser check is still an evaluated check, but the other three
		// complete static families were not run for that file.
		$coverage      = $discovered > 0 && ! $job['unsafe'] ? (int) round( 100 * ( $files + ( count( self::EVALUATED ) - 1 ) * $parsed ) / ( count( self::FAMILIES ) * $discovered ) ) : null;
		$file_coverage = $discovered > 0 && ! $job['unsafe'] ? ( $files === $discovered ? 100 : min( 99, (int) floor( 100 * $files / $discovered ) ) ) : null;
		return array(
			'model'                => self::MODEL,
			'bundle'               => NativeStandards::ARCHIVE_SHA256,
			'php'                  => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
			'php_runtime'          => PHP_VERSION,
			'file'                 => $job['file'],
			'version'              => $job['version'],
			'time'                 => $now,
			'files'                => $files,
			'skipped'              => $job['skipped'],
			'omissions'            => $job['omissions'] ?? null,
			'unsafe'               => $job['unsafe'],
			'partial'              => (bool) $partial,
			'fingerprint'          => $q['fingerprint'] ?? '',
			'source_stamp'         => $job['source_stamp'] ?? null,
			'unknown'              => $q['unknown'] ?? 0,
			'syntax'               => $q['syntax'] ?? 0,
			'review'               => $q['review'] ?? false,
			'provisional'          => true,
			'score_is_upper_bound' => false,
			'rated_weight'         => $weights,
			'critical_review'      => $q['critical_review'] ?? false,
			'review_deductions'    => array_map(
				static function ( $v ) {
					return $v / 2;
				},
				$q['review_units'] ?? array_fill_keys( array_keys( self::WEIGHTS ), 0 )
			),
			'publishable'          => false,
			'cap'                  => $q['cap'] ?? 100,
			'coverage'             => $coverage,
			'file_coverage'        => $file_coverage,
			'discovered'           => $discovered,
			'families'             => self::FAMILIES,
			'evaluated_families'   => self::EVALUATED,
			'limited_families'     => array_filter(
				array(
					'advanced_dataflow'           => ( $q['context_files'] ?? 0 ),
					'cross_version_compatibility' => ( $q['compatibility_files'] ?? 0 ),
				)
			),
			'php_minimum'          => $job['php_minimum'] ?? null,
			'php_maximum'          => PHP_Compatibility::MAX_VERSION,
			'wp_minimum'           => $job['wp_minimum'] ?? null,
			'counts'               => $job['filter_counts'] ?? FindingAssessment::counts(),
			'raw_findings'         => $q['raw'] ?? 0,
			'duplicates'           => $q['duplicates'] ?? 0,
			'documented'           => $q['documented'] ?? 0,
			'marks'                => $marks,
			'score'                => $score,
			'grade'                => $grade,
		);
	}

	/**
	 * Keep the newest three records per plugin. No finding text, absolute paths or source.
	 *
	 * @param array $index  Saved aggregate index.
	 * @param array $record New assessment.
	 * @return array
	 */
    /** New per-plugin row fits the existing varchar(32) key; legacy index remains readable. */
    public static function storage_key( string $file ): string {
        return substr( hash( 'sha256', $file ), 0, 32 );
    }

    /** Validate existing history before updating; refuse a key collision. */
    public static function history( array $history, string $file ): array {
        foreach ( $history as $record ) {
            if ( ! is_array( $record ) || ( $record['file'] ?? null ) !== $file ) {
                throw new \RuntimeException( 'Invalid Inspector rating history' );
            }
        }
        return $history;
    }

    public static function remember_history( array $history, array $record ): array {
        $key = hash( 'sha256', $record['file'] );
        return self::remember( array( $key => self::history( $history, $record['file'] ) ), $record )[ $key ];
    }

	public static function remember( array $index, array $record ): array {
		foreach ( $index as &$records ) {
			if ( ! is_array( $records ) ) {
				continue;
			}
			foreach ( $records as &$prior ) {
				if ( is_array( $prior ) && ! in_array( $prior['model'] ?? '', array( '3.1', '3.2', '3.3', '3.4', '3.5', '3.6', self::MODEL ), true ) ) {
					unset( $prior['counts'], $prior['lines'] );
				}
			}
			unset( $prior );
		}
		unset( $records, $prior );
		$key     = hash( 'sha256', $record['file'] );
		$history = array_slice( $index[ $key ] ?? array(), 0, 2 );
		foreach ( $history as &$previous ) {
			if ( is_array( $previous ) ) {
				unset( $previous['report_ref'] );
			}
		}
		unset( $previous );
		array_unshift( $history, $record );
		unset( $index[ $key ] );
		$index = array( $key => $history ) + $index;
		return $index;
	}
}
