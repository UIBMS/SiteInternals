<?php
/**
 * Reversible storage for Inspector grades. No changes to the scoring model.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

defined( 'ABSPATH' ) || exit;

/** Versioned field order. Never change V1 when adding new assessment fields. */
final class AssessmentStorage {
	private const V1 = array(
		'model',
		'analysis_revision',
		'bundle',
		'php',
		'php_runtime',
		'file',
		'version',
		'time',
		'files',
		'skipped',
		'omissions',
		'unsafe',
		'partial',
		'fingerprint',
		'source_stamp',
		'unknown',
		'syntax',
		'review',
		'provisional',
		'score_is_upper_bound',
		'rated_weight',
		'critical_review',
		'review_deductions',
		'lines',
		'size_divisor',
		'first_party_files',
		'vendor_files',
		'vendor_findings',
		'vendor_mark',
		'vendor_summary',
		'publishable',
		'cap',
		'coverage',
		'file_coverage',
		'discovered',
		'families',
		'evaluated_families',
		'limited_families',
		'php_minimum',
		'php_maximum',
		'wp_minimum',
		'counts',
		'raw_findings',
		'duplicates',
		'documented',
		'marks',
		'score',
		'grade',
	);

	/**
	 * Pack only exact known layouts. Keep private download metadata separate.
	 *
	 * @param array $record Assessment.
	 */
	public static function pack( array $record ): array {
		$fields  = self::V1;
		$has_ref = array_key_exists( 'report_ref', $record );
		if ( $has_ref ) {
			$fields[] = 'report_ref';
		}
		if ( array_keys( $record ) !== $fields ) {
			return $record;
		}
		$ref = $record['report_ref'] ?? null;
		unset( $record['report_ref'] );
		$out = array( 'assessment_v1' => array_values( $record ) );
		if ( $has_ref ) {
			$out['report_ref'] = $ref;
		}
		return $out;
	}

	/**
	 * Restore the original fields before any readers, history rotation or scoring.
	 *
	 * @param array $record Stored assessment.
	 * @throws \RuntimeException On a malformed packed record.
	 */
	public static function unpack( array $record ): array {
		if ( ! array_key_exists( 'assessment_v1', $record ) ) {
			return $record;
		}
		$values = $record['assessment_v1'];
		if ( ! is_array( $values ) || array_keys( $values ) !== array_keys( self::V1 )
			|| array_diff( array_keys( $record ), array( 'assessment_v1', 'report_ref' ) ) ) {
			throw new \RuntimeException( 'Invalid Inspector assessment' );
		}
		$out = array_combine( self::V1, $values );
		if ( array_key_exists( 'report_ref', $record ) ) {
			$out['report_ref'] = $record['report_ref'];
		}
		return $out;
	}

	/**
	 * Encode an index for storage.
	 *
	 * @param array $index Ratings.
	 */
	public static function pack_index( array $index ): array {
		return self::transform( $index, true );
	}

	/**
	 * Restore legacy, mixed and compact histories.
	 *
	 * @param array $index Ratings.
	 */
	public static function unpack_index( array $index ): array {
		return self::transform( $index, false );
	}

	/**
	 * Retain plugin keys, chronology, numeric types and every historical entry.
	 *
	 * @param array $index Ratings.
	 * @param bool  $pack  Encode when true.
	 * @throws \RuntimeException On excessive packed rows.
	 */
	private static function transform( array $index, bool $pack ): array {
		$packed = 0;
		foreach ( $index as $key => $history ) {
			if ( ! is_array( $history ) ) {
				continue;
			}
			foreach ( $history as $position => $record ) {
				if ( ! is_array( $record ) ) {
					continue;
				}
				$row = $pack ? self::pack( $record ) : self::unpack( $record );
				// QualityScore retains at most three assessments for each of 256 plugins.
				if ( isset( $record['assessment_v1'] ) || isset( $row['assessment_v1'] ) ) {
					++$packed;
				}
				if ( $packed > 768 ) {
					throw new \RuntimeException( 'Invalid Inspector history' );
				}
				$index[ $key ][ $position ] = $row;
			}
		}
		return $index;
	}
}
