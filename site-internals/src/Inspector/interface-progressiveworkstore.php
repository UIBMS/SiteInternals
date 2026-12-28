<?php
/**
 * Progressive work store definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once __DIR__ . '/interface-inspectionjobstore.php';

/** Private per-inspection work rows. No source bytes or retained report history. */
interface ProgressiveWorkStore extends InspectionJobStore {

	/**
	 * Cleanup.
	 *
	 * @param string $token Token.
	 * @return bool
	 */
	public function cleanup( string $token ): bool;
	/**
	 * Append.
	 *
	 * @param string $token Token.
	 * @param int    $kind Kind.
	 * @param array  $rows Rows.
	 */
	public function append( string $token, int $kind, array $rows ): void;
	/**
	 * Next.
	 *
	 * @param string $token Token.
	 * @param bool   $verify Verify.
	 * @param int    $after After.
	 * @return array|null
	 */
	public function next( string $token, bool $verify, int $after = 0 ): ?array;
	/**
	 * Update.
	 *
	 * @param string $token Token.
	 * @param int    $id Id.
	 * @param array  $entry Entry.
	 * @param bool   $done Done.
	 */
	public function update( string $token, int $id, array $entry, bool $done ): void;
	/**
	 * Findings.
	 *
	 * @param string $token Token.
	 * @param string $filter Filter.
	 * @param int    $offset Offset.
	 * @param int    $size Size.
	 * @return array
	 */
	public function findings( string $token, string $filter, int $offset, int $size ): array;
}
