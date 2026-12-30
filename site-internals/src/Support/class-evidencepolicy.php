<?php
/**
 * Fixed operating policy for Site Internals.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Storage ceilings and display limits are separate. Changing the display
 * window must never alter pruning, per-lane quotas or the lifetime slot.
 */
final class EvidencePolicy {

	// Fixed retention and row ceilings. No user preference may reduce these.
	const DIAGNOSTIC_DAYS = 30;
	const DIAGNOSTIC_ROWS = 500;
	const HISTORY_SECONDS = 30 * 86400;
	const MANUAL_ROWS     = 500;
	const SCHEDULED_ROWS  = 900;
	const LANE_ROWS       = 30;
	const ALERT_SECONDS   = 30 * 86400;
	const ALERT_ROWS      = 100;

	// Persisted identities. The lifetime aggregate occupies slot PHP_SLOTS.
	const PHP_SLOTS   = 12;
	const PHP_SECONDS = 300;

	// Read-only display choices. Never use these as deletion criteria.
	const HISTORY_RESULTS = 20;
	const PHP_WINDOWS     = array( 3, 6, 12 );
	const PHP_DEFAULT     = 12;
}
