<?php
/**
 * Database unavailable definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if (!defined( 'ABSPATH' )) {
    exit;
}

/**
 * Database unavailable class.
 */
final class DatabaseUnavailable extends \RuntimeException {}
