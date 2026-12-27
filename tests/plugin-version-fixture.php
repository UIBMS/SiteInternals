<?php
/** Isolated fixtures that load admin classes without the plugin bootstrap. */
if (!defined('UIBMS_WPI_VERSION')) {
    $source = file_get_contents(dirname(__DIR__) . '/site-internals/site-internals.php');
    if (!is_string($source) || !preg_match('/^\s*\*\s*Version:\s*([0-9]+\.[0-9]+\.[0-9]+)\s*$/m', $source, $match)) {
        throw new RuntimeException('Plugin version metadata missing');
    }
    define('UIBMS_WPI_VERSION', $match[1]);
}
