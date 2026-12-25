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

require_once __DIR__ . '/interface-check.php';
require_once __DIR__ . '/class-finding.php';
require_once __DIR__ . '/class-registry.php';
require_once __DIR__ . '/class-runner.php';
require_once __DIR__ . '/class-runtimecheck.php';
require_once __DIR__ . '/class-coreconfig.php';
