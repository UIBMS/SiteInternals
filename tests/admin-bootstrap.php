<?php
/** Compatibility entry point for the current comprehensive module ownership fixture.
 * The old pre-AJAX dashboard/route list is no longer the product contract.
 * Keep historical invocation modes working without maintaining two competing lists.
 */
$mode = $argv[1] ?? 'site';
if (!in_array($mode, array('site','ajax','network','user'), true)) {
    throw new RuntimeException('Unknown admin test context');
}
$argv[1] = $mode;
require __DIR__ . '/module-ownership.php';
