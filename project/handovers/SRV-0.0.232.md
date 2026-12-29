# Site Internals v0.0.232

[PR #489](https://github.com/UIBMS/SiteInternals/pull/489) merged at 885fbd8d. [Tag v0.0.232](https://github.com/UIBMS/SiteInternals/tree/v0.0.232) points to 9d04f04b. The 796-file ZIP has SHA-256 `93965222dbdc1322411c63953b05ab093b72c74961c7c398e6abfea6f256b920`.

SRV-11 in v0.0.231 added recovery of missed checks on authorized Security visits, shutdown handling for interrupted writes and recovery across both guards. This covers normal PHP shutdown callbacks. Hard process termination remains unverified.

The owner supplied 15 errors and 30 warnings. v0.0.232 corrects translation context, Security template prefixes, recovery input handling and direct access to the pre-WordPress uploads guard. Targeted PHPCS exceptions document native operations where exclusive creation, local permissions, exact deletion or a pre-bootstrap script path must be preserved.

WordPress Plugin Check 2.2.0 returned no errors or warnings locally on WordPress 6.4.3. Standalone WPCS flagged two local file reads with remote URL guidance. These bounded local reads remain unchanged. All 69 scenarios on each of PHP 7.4, 8.3, 8.4 and 8.5 and four JavaScript tests passed. Apache and Nginx/PHP-FPM fixtures covered direct guard denial, missing timers, combined rollback, interrupted reset, late probe failure and deactivation. The rerun waited for the stored cache deadline instead of a fixed sleep.

No live deployment or acceptance is claimed. Carry forward the [v0.0.230 coverage limits](STABLE-0.0.230.md), including native LiteSpeed Enterprise, into SRV-12.
