<?php
/**
 * Site-scoped server rule management.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Security;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Only an integration that owns reversible changes can implement this interface. */
interface ServerIntegration {

	const ABSENT      = 'absent';
	const MATCHED     = 'matched';
	const CHANGED     = 'changed';
	const AMBIGUOUS   = 'ambiguous';
	const UNAVAILABLE = 'unavailable';

	/**
	 * Inspect the owned configuration locally. Never infer ownership from
	 * the server name, an anonymous HTTP result or a saved switch alone.
	 *
	 * @param array $state Expected security policy, including drafts.
	 * @return string One of the ownership states above.
	 */
	public function ownership( array $state ): string;

	/**
	 * Apply just the owned change. Public verification is required for
	 * activation. Keep rollback data until commit. Never persist settings.
	 *
	 * @param array  $old    Previous policy.
	 * @param array  $next   Candidate policy.
	 * @param string $id     Control or plugin path identifier.
	 * @param bool   $enable Whether this activates a public rule.
	 * @return string 'saved' or a bounded failure code.
	 */
	public function apply( array $old, array $next, string $id, bool $enable ): string;

	/**
	 * Confirm local ownership and the exact intended directives or removal.
	 *
	 * @param array $state Candidate policy.
	 * @return bool
	 */
	public function verify( array $state ): bool;

	/** Release rollback data only after both resources have been confirmed. */
	public function commit(): void;

	/**
	 * Restore the prior owned state without reverting concurrent third-party
	 * changes. Safe to repeat when apply already restored its own changes.
	 *
	 * @return bool Whether restoration is confirmed or no change was made.
	 */
	public function rollback(): bool;
}
