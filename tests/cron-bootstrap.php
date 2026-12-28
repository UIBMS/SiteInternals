<?php
/** Compatibility entry point for the current full bootstrap/context proof. */
if (!in_array($argv[1] ?? '',array('cron','cli'),true)) throw new RuntimeException('Supply cron or cli context');
require __DIR__.'/module-ownership.php';
