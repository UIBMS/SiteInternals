<?php
/**
 * Unavailable worker definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Inspector;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Fail-closed sentinel for unavailable workers; no unsafe fallback. */
final class UnavailableWorker implements InspectionWorker {

	/**
	 * Available.
	 *
	 * @return bool
	 */
	public function available(): bool {
		return false; }
	/**
	 * Snapshot.
	 *
	 * @param array $target Target.
	 * @param array $limits Limits.
	 * @throws \RuntimeException On failure.
	 */
	public function snapshot( array $target, array $limits ): array {
		throw new \RuntimeException( 'Inspection worker unavailable' ); }
	/**
	 * Inspect.
	 *
	 * @param array  $target Target.
	 * @param string $profile Profile.
	 * @param array  $manifest Manifest.
	 * @param array  $limits Limits.
	 * @throws \RuntimeException On failure.
	 */
	public function inspect( array $target, string $profile, array $manifest, array $limits ): array {
		throw new \RuntimeException( 'Inspection worker unavailable' ); }
}
