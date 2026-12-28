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

	const MODEL               = '4.1';
	const ANALYSIS_REVISION   = '2';
	const SIZE_BASELINE_LINES = 1000;
	const MIN_RATED_WEIGHT    = 90;
	// Half-point units retained for methodology display; internal math uses centi-points (100 = 1 point).
	const REVIEW_UNITS           = array(
		'critical'      => 20,
		'high'          => 10,
		'moderate'      => 4,
		'low'           => 1,
		'informational' => 0,
	);
	const REVIEW_LIMIT           = 30;
	const CRITICAL_REVIEW_CAP    = 59;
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
	 * Compute the logarithmic codebase size divisor (1.0 up to 1,000 LOC).
	 *
	 * @param int $lines Total inspected first-party PHP lines.
	 * @return float
	 */
	public static function size_divisor( int $lines ): float {
		if ( $lines <= self::SIZE_BASELINE_LINES ) {
			return 1.0;
		}
		return 1.0 + log( $lines / self::SIZE_BASELINE_LINES, 2.0 );
	}

	/**
	 * Diminishing-returns percentage for repeated occurrences of the same rule.
	 *
	 * @param int $occurrence 1-based occurrence count for a rule within a category.
	 * @return int Percentage weight (5 to 100).
	 */
	private static function repetition_percent( int $occurrence ): int {
		if ( $occurrence <= 1 ) {
			return 100;
		}
		if ( $occurrence <= 5 ) {
			return 50;
		}
		if ( $occurrence <= 20 ) {
			return 20;
		}
		return 5;
	}

	/**
	 * Accumulate the classified evidence for one committed PHP file.
	 *
	 * @param array       $job    Committed job state.
	 * @param array       $facts  Static evidence facts.
	 * @param array       $rows   Classified findings.
	 * @param string      $path   Relative file path.
	 * @param string|null $digest Source fingerprint; null for an omitted-file observation.
	 * @return void
	 */
	public static function collect( array &$job, array $facts, array $rows, string $path, ?string $digest ): void {
		if ( ! isset( $job['quality'] ) ) {
			$zero           = array_fill_keys( array_keys( self::WEIGHTS ), 0 );
			$job['quality'] = array(
				'confirmed_cp'        => $zero,
				'review_cp'           => $zero,
				'security_strict_cp'  => 0,
				'rule_counts'         => array(),
				'lines'               => 0,
				'vendor_files'        => 0,
				'vendor_findings'     => 0,
				'vendor_lines'        => 0,
				'vendor_confirmed_cp' => 0,
				'vendor_review_cp'    => 0,
				'vendor_strict_cp'    => 0,
				'vendor_cap'          => 100,
				'vendor_rule_counts'  => array(),
				'vendor_counts'       => array(
					'security'      => 0,
					'compatibility' => 0,
					'critical'      => 0,
					'high'          => 0,
					'moderate'      => 0,
					'low'           => 0,
				),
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
		$q =& $job['quality'];
		if ( null !== $digest ) {
			$q['fingerprint'] = hash( 'sha256', $q['fingerprint'] . "\0" . $path . "\0" . $digest );
		}
		$is_vendor = (bool) ( $facts['vendor'] ?? NativeStandards::is_vendor_path( $path ) );
		if ( $is_vendor ) {
			++$q['vendor_files'];
			$q['vendor_lines'] += max( 0, (int) ( $facts['lines'] ?? 0 ) );
		} else {
			$q['lines'] += max( 0, (int) ( $facts['lines'] ?? 0 ) );
		}
		$q['unknown']             += (int) ( $facts['unknown'] ?? 0 );
		$q['syntax']              += (int) ( $facts['syntax'] ?? 0 );
		$q['context_files']       += (int) ( $facts['context_checked'] ?? false );
		$q['compatibility_files'] += (int) ( $facts['compatibility_checked'] ?? false );
		foreach ( $rows as $row ) {
			$category = $row['category'];
			$status   = $row['status'];
			$level    = $row['level'];
			$code     = (string) ( $row['code'] ?? '' );
			foreach ( array_slice( FindingAssessment::row_filters( $row ), 2 ) as $filter ) {
				++$job['filter_counts'][ $filter ];
			}
			$observations = 0;
			foreach ( $row['evidence'] as $entry ) {
				$observations += count( $entry['profiles'] );
			}
			$q['raw']        += $observations;
			$q['duplicates'] += max( 0, $observations - 1 );
			if ( ! empty( $row['documented'] ) ) {
				++$q['documented'];
			}
			if ( $is_vendor ) {
				++$q['vendor_findings'];
				// Third-party vendor libraries are evaluated for universal PHP security and version compatibility only, not WordPress conventions.
				if ( ! in_array( $category, array( 'security', 'compatibility' ), true ) ) {
					continue;
				}
				++$q['vendor_counts'][ $category ];
				if ( isset( $q['vendor_counts'][ $level ] ) ) {
					++$q['vendor_counts'][ $level ];
				}
				$v_rule_key                             = $category . '|' . ( '' !== $code ? $code : $level );
				$v_occurrence                           = ( $q['vendor_rule_counts'][ $v_rule_key ] ?? 0 ) + 1;
				$q['vendor_rule_counts'][ $v_rule_key ] = $v_occurrence;
				$v_percent                              = self::repetition_percent( $v_occurrence );
				if ( 'review' === $status ) {
					if ( 'security' === $category && 'critical' === $level ) {
						$q['vendor_cap'] = min( self::CRITICAL_REVIEW_CAP, $q['vendor_cap'] );
					}
					$v_delta = intdiv( self::REVIEW_UNITS[ $level ] * 50 * $v_percent, 100 );
					if ( ! empty( $row['documented'] ) && 'critical' !== $level && $v_delta > 0 ) {
						$v_delta = max( 1, intdiv( $v_delta, 2 ) );
					}
					$q['vendor_review_cp'] = min( 1000000, $q['vendor_review_cp'] + $v_delta );
				} elseif ( 'confirmed' === $status ) {
					$v_base_cp = self::DEDUCTIONS[ $level ] * 100;
					if ( 'security' === $category && in_array( $level, array( 'critical', 'high' ), true ) ) {
						$v_strict_pct          = 'critical' === $level ? 100 : $v_percent;
						$q['vendor_strict_cp'] = min( 10000, $q['vendor_strict_cp'] + intdiv( $v_base_cp * $v_strict_pct, 100 ) );
						$q['vendor_cap']       = min( 'critical' === $level ? self::CRITICAL_CONFIRMED_CAP : self::HIGH_CONFIRMED_CAP, $q['vendor_cap'] );
					} else {
						$q['vendor_confirmed_cp'] = min( 1000000, $q['vendor_confirmed_cp'] + intdiv( $v_base_cp * $v_percent, 100 ) );
					}
				}
			}
			if ( ! isset( self::WEIGHTS[ $category ] ) ) {
				continue;
			}
			$rule_key                      = $category . '|' . ( '' !== $code ? $code : $level );
			$occurrence                    = ( $q['rule_counts'][ $rule_key ] ?? 0 ) + 1;
			$q['rule_counts'][ $rule_key ] = $occurrence;
			$percent                       = self::repetition_percent( $occurrence );
			if ( 'review' === $status ) {
				if ( 'security' === $category ) {
					$q['review'] = true;
					if ( 'critical' === $level ) {
						$q['critical_review'] = true;
						$q['cap']             = min( self::CRITICAL_REVIEW_CAP, $q['cap'] );
					}
				}
				$base_cp = self::REVIEW_UNITS[ $level ] * 50;
				$delta   = intdiv( $base_cp * $percent, 100 );
				if ( ! empty( $row['documented'] ) && 'critical' !== $level && $delta > 0 ) {
					$delta = max( 1, intdiv( $delta, 2 ) );
				}
				$q['review_cp'][ $category ] = min( 1000000, $q['review_cp'][ $category ] + $delta );
				continue;
			}
			if ( 'confirmed' !== $status ) {
				continue;
			}
			$base_cp = self::DEDUCTIONS[ $level ] * 100;
			if ( 'security' === $category && in_array( $level, array( 'critical', 'high' ), true ) ) {
				// Confirmed critical and high security defects are never diluted by codebase size.
				$strict_percent          = 'critical' === $level ? 100 : $percent;
				$q['security_strict_cp'] = min( 10000, $q['security_strict_cp'] + intdiv( $base_cp * $strict_percent, 100 ) );
				if ( 'critical' === $level ) {
					$q['cap'] = min( self::CRITICAL_CONFIRMED_CAP, $q['cap'] );
				} else {
					$q['cap'] = min( self::HIGH_CONFIRMED_CAP, $q['cap'] );
				}
			} else {
				$delta                          = intdiv( $base_cp * $percent, 100 );
				$q['confirmed_cp'][ $category ] = min( 1000000, $q['confirmed_cp'][ $category ] + $delta );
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
		$q                 = $job['quality'] ?? null;
		$files             = $job['php_files'];
		$discovered        = $job['php_discovered'] ?? ( $files + $job['skipped'] );
		$parsed            = max( 0, $files - ( $q['syntax'] ?? 0 ) );
		$partial           = ! $q || $job['skipped'] || $job['unsafe'] || ! $files || $files !== $discovered;
		$sum               = 0;
		$weights           = 0;
		$marks             = array();
		$review_deductions = array_fill_keys( array_keys( self::WEIGHTS ), 0.0 );
		$divisor           = $q ? self::size_divisor( (int) ( $q['lines'] ?? 0 ) ) : 1.0;
		foreach ( self::WEIGHTS as $key => $weight ) {
			$marks[ $key ] = null;
			// Host parser rejection does not amount to passing the static rules.
			// A missing declared PHP minimum leaves the compatibility range unknown.
			if ( ! $q || ! $parsed || ( 'compatibility' === $key && ( ! is_int( $job['php_minimum'] ?? null ) || $q['compatibility_files'] !== $files ) ) ) {
				continue;
			}
			$confirmed_cp = (int) round( ( $q['confirmed_cp'][ $key ] ?? 0 ) / $divisor );
			if ( 'security' === $key ) {
				$confirmed_cp += (int) ( $q['security_strict_cp'] ?? 0 );
			}
			$review_cp                 = min( self::REVIEW_LIMIT * 100, (int) round( ( $q['review_cp'][ $key ] ?? 0 ) / $divisor ) );
			$review_deductions[ $key ] = round( $review_cp / 100, 2 );
			$remaining_cp              = max( 0, 10000 - $confirmed_cp - $review_cp );
			$marks[ $key ]             = intdiv( $remaining_cp, 100 );
			$sum                      += $remaining_cp * $weight;
			$weights                  += $weight;
		}
		$score = $weights >= self::MIN_RATED_WEIGHT && ! $partial && ! $q['syntax'] ? intdiv( $sum, 100 * $weights ) : null;
		if ( null !== $score ) {
			$score = min( $q['cap'], $score );
		}
		$vendor_files = (int) ( $q['vendor_files'] ?? 0 );
		$vendor_mark  = null;
		if ( $vendor_files > 0 && $parsed ) {
			$v_divisor   = self::size_divisor( (int) ( $q['vendor_lines'] ?? 0 ) );
			$v_confirmed = (int) round( ( $q['vendor_confirmed_cp'] ?? 0 ) / $v_divisor ) + (int) ( $q['vendor_strict_cp'] ?? 0 );
			$v_review    = min( self::REVIEW_LIMIT * 100, (int) round( ( $q['vendor_review_cp'] ?? 0 ) / $v_divisor ) );
			$v_remaining = max( 0, 10000 - $v_confirmed - $v_review );
			$vendor_mark = min( (int) ( $q['vendor_cap'] ?? 100 ), intdiv( $v_remaining, 100 ) );
		}
		$vendor_counts = $q['vendor_counts'] ?? array(
			'security'      => 0,
			'compatibility' => 0,
			'critical'      => 0,
			'high'          => 0,
			'moderate'      => 0,
			'low'           => 0,
		);
		$grade         = self::grade( $score );
		// A failed parser check is still an evaluated check, but the other three
		// complete static families were not run for that file.
		$coverage      = $discovered > 0 && ! $job['unsafe'] ? (int) round( 100 * ( $files + ( count( self::EVALUATED ) - 1 ) * $parsed ) / ( count( self::FAMILIES ) * $discovered ) ) : null;
		$file_coverage = $discovered > 0 && ! $job['unsafe'] ? (int) round( 100 * $files / $discovered ) : null;
		return array(
			'model'                => self::MODEL,
			'analysis_revision'    => self::ANALYSIS_REVISION,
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
			'review_deductions'    => $review_deductions,
			'lines'                => (int) ( $q['lines'] ?? 0 ),
			'size_divisor'         => round( $divisor, 2 ),
			'first_party_files'    => max( 0, $files - $vendor_files ),
			'vendor_files'         => $vendor_files,
			'vendor_findings'      => (int) ( $q['vendor_findings'] ?? 0 ),
			'vendor_mark'          => $vendor_mark,
			'vendor_summary'       => array(
				'files'         => $vendor_files,
				'findings'      => (int) ( $q['vendor_findings'] ?? 0 ),
				'security'      => (int) ( $vendor_counts['security'] ?? 0 ),
				'compatibility' => (int) ( $vendor_counts['compatibility'] ?? 0 ),
				'critical'      => (int) ( $vendor_counts['critical'] ?? 0 ),
				'high'          => (int) ( $vendor_counts['high'] ?? 0 ),
				'moderate'      => (int) ( $vendor_counts['moderate'] ?? 0 ),
				'low'           => (int) ( $vendor_counts['low'] ?? 0 ),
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
	public static function remember( array $index, array $record ): array {
		foreach ( $index as &$records ) {
			if ( ! is_array( $records ) ) {
				continue;
			}
			foreach ( $records as &$prior ) {
				if ( is_array( $prior ) && ! in_array( $prior['model'] ?? '', array( '3.1', '3.2', '3.3', '3.4', '3.5', '3.6', '3.7', '4.0', self::MODEL ), true ) ) {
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
		return array_slice( $index, 0, 256, true );
	}
}
