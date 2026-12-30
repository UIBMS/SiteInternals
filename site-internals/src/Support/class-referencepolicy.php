<?php
/**
 * Site Internals shared definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Release-owned values. Changes to V1 interpretation require a new history
 * contract before increasing the sample or changing the comparison baseline.
 */
final class ReferencePolicy {

	const DATABASE_SAMPLE_V1 = 256;
	const PHP_BASELINE_V1    = 80300;
	const ADVISORY_SECONDS   = 7 * 86400;
	const LIFECYCLE_DAYS     = 180;
}
