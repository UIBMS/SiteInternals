<?php
/**
 * Check definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if (!defined( 'ABSPATH' )) {
    exit;
}

/**
 * Trusted, locally implemented check contract. No remote rules or arbitrary SQL.
 * A check must itself be bounded; the runner checks cooperative budgets between
 * checks, not a hard interruption of PHP or database calls.
 */
interface Check
{
    /**
     * Id.
     *
     * @return string
     */
    public function id(): string;
    /**
     * Available.
     *
     * @return bool
     */
    public function available(): bool;
    /**
     * Run.
     *
     * @return Finding
     */
    public function run(): Finding;
}
