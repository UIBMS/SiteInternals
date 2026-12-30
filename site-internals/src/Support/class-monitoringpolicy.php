<?php
/**
 * Fixed operating policy for Site Internals.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Support;

defined( 'ABSPATH' ) || exit;

/** Thresholds and consecutive minute samples used by collectors and views. */
final class MonitoringPolicy {

	const WARNING_PERCENT = 80;
	const SLOW_MS         = 1000;
	const SAMPLE_SECONDS  = 60;
	const MIN_ELAPSED     = self::SAMPLE_SECONDS - 1;
	const MAX_ELAPSED     = self::SAMPLE_SECONDS + 5;
	const SERIES_LENGTH   = 12;
	const SAMPLE_TTL      = 15 * self::SAMPLE_SECONDS;

	/**
	 * Compare the actual reading before formatting or clamping the gauge.
	 *
	 * @param mixed $percent Raw percentage or an unavailable reading.
	 * @return bool
	 */
	public static function warning( $percent ): bool {
		return is_numeric( $percent ) && is_finite( (float) $percent ) && $percent >= self::WARNING_PERCENT;
	}
}
