<?php
/**
 * Engine definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if (!defined( 'ABSPATH' )) {
    exit;
}

require_once __DIR__ . '/Check.php';
require_once __DIR__ . '/Finding.php';
require_once __DIR__ . '/Registry.php';
require_once __DIR__ . '/Runner.php';
require_once __DIR__ . '/RuntimeCheck.php';
