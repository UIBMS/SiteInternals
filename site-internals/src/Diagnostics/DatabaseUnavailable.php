<?php
namespace UIBMS\WPInternals\Diagnostics;

if (!defined( 'ABSPATH' )) {
    exit;
}

final class DatabaseUnavailable extends \RuntimeException {}
