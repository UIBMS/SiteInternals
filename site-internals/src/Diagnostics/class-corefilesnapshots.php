<?php
/**
 * Storage format for resumable filesystem surveys.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

defined( 'ABSPATH' ) || exit;

/** Existing flat snapshots remain readable. Only the storage boundary knows about parts. */
final class CoreFileSnapshots {
	const PART_SIZE = 1000;

	/**
	 * Hash the ordered records, including paths and all metadata.
	 *
	 * @param array $records Survey records.
	 * @throws \RuntimeException On invalid or oversized data.
	 */
	private static function digest( array $records ): string {
		$json = wp_json_encode( $records, JSON_UNESCAPED_SLASHES );
		if ( ! is_string( $json ) || strlen( $json ) > CoreFilesystemSurvey::MAX_SNAPSHOT_BYTES ) {
			throw new \RuntimeException( 'Invalid filesystem inventory' );
		}
		return hash( 'sha256', $json );
	}

	/**
	 * Save immutable blocks before publishing their references. A failed write
	 * leaves the previously committed checkpoint and its blocks intact.
	 *
	 * @param CoreReportStore $store Locked report store.
	 * @param array           $work  Survey state.
	 */
	public static function checkpoint( CoreReportStore $store, array $work ): void {
		$parts     = $work['parts'] ?? array();
		$tail      = array_slice( $work['records'], count( $parts ) * self::PART_SIZE, null, true );
		$remaining = count( $tail );
		$capacity  = count( CoreReportStore::FILE_PARTS );
		for ( $index = count( $parts ); $remaining > self::PART_SIZE && $index < $capacity; ++$index ) {
			$remaining -= self::PART_SIZE;
			$block      = array_slice( $tail, 0, self::PART_SIZE, true );
			$tail       = array_slice( $tail, self::PART_SIZE, null, true );
			$store->put(
				CoreReportStore::FILE_PARTS[ $index ],
				array(
					'scan_id' => $work['scan_id'],
					'records' => $block,
				)
			);
			$parts[] = self::digest( $block );
		}
		$work['checkpoint_count'] = count( $work['records'] );
		$work['parts']            = $parts;
		$work['records']          = $tail;
		$store->put( 'file_work', $work );
	}

	/**
	 * Resume only the requested scan. Never compare a subset of a damaged checkpoint.
	 *
	 * @param CoreReportStore $store Locked report store.
	 * @param string          $id    Active scan.
	 * @throws \RuntimeException On missing, mismatched or duplicate records.
	 */
	public static function resume( CoreReportStore $store, string $id ): ?array {
		$work = $store->get( 'file_work' );
		if ( ( $work['scan_id'] ?? null ) !== $id ) {
			return null;
		}
		$parts = $work['parts'] ?? array();
		if ( ! is_array( $parts ) || count( $parts ) > count( CoreReportStore::FILE_PARTS ) || ! is_array( $work['records'] ?? null ) ) {
			throw new \RuntimeException( 'Invalid filesystem checkpoint' );
		}
		$records = array();
		foreach ( array_values( $parts ) as $index => $digest ) {
			$part = $store->get( CoreReportStore::FILE_PARTS[ $index ] );
			if ( ( $part['scan_id'] ?? null ) !== $id || ! is_array( $part['records'] ?? null )
				|| self::PART_SIZE !== count( $part['records'] ) || self::digest( $part['records'] ) !== $digest ) {
				throw new \RuntimeException( 'Invalid filesystem block' );
			}
			$records += $part['records'];
		}
		$count           = count( $parts ) * self::PART_SIZE + count( $work['records'] );
		$work['records'] = $records + $work['records'];
		if ( count( $work['records'] ) !== $count || $count > CoreFilesystemSurvey::MAX_ENTRIES
			|| ( isset( $work['parts'] ) && ( $work['checkpoint_count'] ?? null ) !== $count ) ) {
			throw new \RuntimeException( 'Invalid filesystem record count' );
		}
		unset( $work['checkpoint_count'] );
		return $work;
	}

	/**
	 * Store each directory prefix once. Fall back to the original format if
	 * grouping would reorder records or increase the payload.
	 *
	 * @param array $baseline Complete baseline.
	 */
	public static function compact( array $baseline ): array {
		$groups = array();
		foreach ( $baseline['records'] as $path => $row ) {
			$slash = strrpos( $path, '/' );
			$start = false === $slash ? 0 : $slash + 1;
			$groups[ substr( $path, 0, $start ) ][ substr( $path, $start ) ] = $row;
		}
		$packed = $baseline;
		unset( $packed['records'] );
		$packed['directories']    = $groups;
		$packed['inventory_hash'] = self::digest( $baseline['records'] );
		if ( strlen( wp_json_encode( $packed, JSON_UNESCAPED_SLASHES ) ) >= strlen( wp_json_encode( $baseline, JSON_UNESCAPED_SLASHES ) ) ) {
			return $baseline;
		}
		try {
			return self::expand( $packed ) === $baseline ? $packed : $baseline;
		} catch ( \RuntimeException $exception ) {
			return $baseline;
		}
	}

	/**
	 * Recover the exact original path keys before comparing fingerprints.
	 *
	 * @param array|null $baseline Stored reference or null for a first scan.
	 * @throws \RuntimeException On invalid or oversized inventory.
	 */
	public static function expand( ?array $baseline ): ?array {
		if ( ! isset( $baseline['directories'] ) ) {
			return $baseline;
		}
		if ( ! is_array( $baseline['directories'] ) ) {
			throw new \RuntimeException( 'Invalid filesystem reference' );
		}
		$bytes   = 0;
		$records = array();
		foreach ( $baseline['directories'] as $prefix => $entries ) {
			if ( ! is_array( $entries ) ) {
				throw new \RuntimeException( 'Invalid filesystem directory' );
			}
			foreach ( $entries as $name => $row ) {
				$bytes += strlen( $prefix ) + strlen( (string) $name );
				if ( $bytes > CoreFilesystemSurvey::MAX_SNAPSHOT_BYTES || count( $records ) >= CoreFilesystemSurvey::MAX_ENTRIES ) {
					throw new \RuntimeException( 'Oversized filesystem reference' );
				}
				$records[ $prefix . $name ] = $row;
			}
		}
		if ( self::digest( $records ) !== ( $baseline['inventory_hash'] ?? null ) ) {
			throw new \RuntimeException( 'Invalid filesystem reference' );
		}
		unset( $baseline['directories'], $baseline['inventory_hash'] );
		$baseline['records'] = $records;
		return $baseline;
	}
}
