<?php
/**
 * Fixed operating policy for Site Internals.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Fixed limits for the two opt-in controls. Both counts follow attempts
 * while either control is enabled. Toggling a rule never restarts a window.
 */
final class LoginPolicy {

	const SHORT_LIMIT  = 5;
	const SHORT_WINDOW = 60;
	const LONG_LIMIT   = 10;
	const LONG_WINDOW  = 900;

	/**
	 * Evaluate one database snapshot. Re-evaluate after every revision conflict.
	 * Only rules selected by the administrator can deny a reservation.
	 *
	 * @param array $row   Current private counter row.
	 * @param array $rules Validated active rules.
	 * @param int   $now   Unix time of this reservation.
	 * @return array|null Next counters and deadlines, or null at an active limit.
	 */
	public static function next_attempt( array $row, array $rules, int $now ): ?array {
		$short_active = (int) $row['short_until'] > $now;
		$long_active  = (int) $row['long_until'] > $now;
		$short        = $short_active ? (int) $row['short_count'] : 0;
		$long         = $long_active ? (int) $row['long_count'] : 0;
		if ( ( isset( $rules['rate'] ) && $short >= self::SHORT_LIMIT )
			|| ( isset( $rules['lockout'] ) && $long >= self::LONG_LIMIT ) ) {
			return null;
		}
		return array(
			'short_count' => min( 65535, $short + 1 ),
			'long_count'  => min( 65535, $long + 1 ),
			'short_until' => $short_active ? (int) $row['short_until'] : $now + self::SHORT_WINDOW,
			'long_until'  => $long_active ? (int) $row['long_until'] : $now + self::LONG_WINDOW,
		);
	}
}
