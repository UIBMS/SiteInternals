<?php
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
    public function id(): string;
    public function available(): bool;
    public function run(): Finding;
}
