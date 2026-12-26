<?php
/**
 * Text catalog definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

if (!defined( 'ABSPATH' )) {
exit; }

/** Static gettext catalogue for text selected from fixed presentation maps. */
final class TextCatalog
{
    /**
     * Get.
     *
     * @param string $text Text.
     * @return string
     */
    public static function get(string $text): string
    {
        switch ($text) {
            case ' /s':
                return __( ' /s', 'site-internals' );
            case ' KB/s':
                return __( ' KB/s', 'site-internals' );
            case ' MiB':
                return __( ' MiB', 'site-internals' );
            case ' UTC':
                return __( ' UTC', 'site-internals' );
            case ' UTC · ':
                return __( ' UTC · ', 'site-internals' );
            case ' and native maintenance':
                return __( ' and native maintenance', 'site-internals' );
            case ' checked':
                return __( ' checked', 'site-internals' );
            case ' disabled':
                return __( ' disabled', 'site-internals' );
            case ' h':
                return __( ' h', 'site-internals' );
            case ' memory':
                return __( ' memory', 'site-internals' );
            case ' ms':
                return __( ' ms', 'site-internals' );
            case ' open':
                return __( ' open', 'site-internals' );
            case ' s':
                return __( ' s', 'site-internals' );
            case ' selected':
                return __( ' selected', 'site-internals' );
            case '%1$d loaded / %2$d not loaded':
                /* translators: %1$d is a numeric count or measurement; %2$d is a numeric count or measurement. */
                return __( '%1$d loaded / %2$d not loaded', 'site-internals' );
            case '%1$s: %2$s':
                /* translators: %1$s is formatted text; %2$s is formatted text. */
                return __( '%1$s: %2$s', 'site-internals' );
            case '%d / %d records observed · %d page(s)':
                /* translators: %1$d is a numeric count or measurement; %2$d is a numeric count or measurement; %3$d is a numeric count or measurement. */
                return __( '%1$d / %2$d records observed · %3$d page(s)', 'site-internals' );
            case '%d / %d records, %d pages':
                /* translators: %1$d is a numeric count or measurement; %2$d is a numeric count or measurement; %3$d is a numeric count or measurement. */
                return __( '%1$d / %2$d records, %3$d pages', 'site-internals' );
            case '%d / 7 recorded checks':
                /* translators: %d is a numeric count or measurement. */
                return __( '%d / 7 recorded checks', 'site-internals' );
            case '%d advisory records reported for the stored core version.':
                /* translators: %d is a numeric count or measurement. */
                return __( '%d advisory records reported for the stored core version.', 'site-internals' );
            case '%d available':
                /* translators: %d is a numeric count or measurement. */
                return __( '%d available', 'site-internals' );
            case '%d eligible public identities. One request at a time; stops when the page is hidden or the provider is unavailable.':
                /* translators: %d is a numeric count or measurement. */
                return __( '%d eligible public identities. One request at a time; stops when the page is hidden or the provider is unavailable.', 'site-internals' );
            case '%d entries shown':
                /* translators: %d is a numeric count or measurement. */
                return __( '%d entries shown', 'site-internals' );
            case '%d entry shown':
                /* translators: %d is a numeric count or measurement. */
                return __( '%d entry shown', 'site-internals' );
            case '%d fields shown':
                /* translators: %d is a numeric count or measurement. */
                return __( '%d fields shown', 'site-internals' );
            case '%d not checked yet':
                /* translators: %d is a numeric count or measurement. */
                return __( '%d not checked yet', 'site-internals' );
            case '%d observed requests · last 60 minutes · gaps are unmeasured':
                /* translators: %d is a numeric count or measurement. */
                return __( '%d observed requests · last 60 minutes · gaps are unmeasured', 'site-internals' );
            case '%d options have unrecognized autoload flags.':
                /* translators: %d is a numeric count or measurement. */
                return __( '%d options have unrecognized autoload flags.', 'site-internals' );
            case '%d paths observed · %d files hashed · %d hashes unavailable · %d permission/access observations':
                /* translators: %1$d is a numeric count or measurement; %2$d is a numeric count or measurement; %3$d is a numeric count or measurement; %4$d is a numeric count or measurement. */
                return __( '%1$d paths observed · %2$d files hashed · %3$d hashes unavailable · %4$d permission/access observations', 'site-internals' );
            case '%d previewed targets; %d rows examined in this window; %.2f KiB of selected payload (estimate).':
                /* translators: %1$d: number of previewed targets; %2$d: examined rows; %3$.2f: estimated payload in KiB. */
                return __( '%1$d previewed targets; %2$d rows examined in this window; %3$.2f KiB of selected payload (estimate).', 'site-internals' );
            case '%d records · Page %d of %d':
                /* translators: %1$d is a numeric count or measurement; %2$d is a numeric count or measurement; %3$d is a numeric count or measurement. */
                return __( '%1$d records · Page %2$d of %3$d', 'site-internals' );
            case '%d retained observations in this selection.':
                /* translators: %d is a numeric count or measurement. */
                return __( '%d retained observations in this selection.', 'site-internals' );
            case '%d retained rows match this selection.':
                /* translators: %d is a numeric count or measurement. */
                return __( '%d retained rows match this selection.', 'site-internals' );
            case '%d unavailable':
                /* translators: %d is a numeric count or measurement. */
                return __( '%d unavailable', 'site-internals' );
            case '%d unverified':
                /* translators: %d is a numeric count or measurement. */
                return __( '%d unverified', 'site-internals' );
            case '%d.%d.%d':
                /* translators: %1$d: major version; %2$d: minor version; %3$d: patch version. */
                return __( '%1$d.%2$d.%3$d', 'site-internals' );
            case '%s of %s':
                /* translators: %1$s: number of available readings; %2$s: total readings. */
                return __( '%1$s of %2$s', 'site-internals' );
            case '%s of 5 returned metrics':
                /* translators: %s is formatted text. */
                return __( '%s of 5 returned metrics', 'site-internals' );
            case '%s regular files observed; %s entries examined.':
                /* translators: %1$s: formatted number of regular files; %2$s: formatted number of examined entries. */
                return __( '%1$s regular files observed; %2$s entries examined.', 'site-internals' );
            case '.htaccess present':
                return __( '.htaccess present', 'site-internals' );
            case '0 B':
                return __( '0 B', 'site-internals' );
            case '1% (low overhead candidate)':
                return __( '1% (low overhead candidate)', 'site-internals' );
            case '100% (higher load)':
                return __( '100% (higher load)', 'site-internals' );
            case '12 browser-page samples':
                return __( '12 browser-page samples', 'site-internals' );
            case '12 samples':
                return __( '12 samples', 'site-internals' );
            case 'A base element is present; relative asset resolution was withheld.':
                return __( 'A base element is present; relative asset resolution was withheld.', 'site-internals' );
            case 'A callback can be registered only in a cron context. This is not evidence of an orphaned event.':
                return __( 'A callback can be registered only in a cron context. This is not evidence of an orphaned event.', 'site-internals' );
            case 'A change was recorded as started; completion has not been confirmed.':
                return __( 'A change was recorded as started; completion has not been confirmed.', 'site-internals' );
            case 'A complete successful HTML response was unavailable. Redirects are not followed.':
                return __( 'A complete successful HTML response was unavailable. Redirects are not followed.', 'site-internals' );
            case 'A loaded client class is evidence of client availability only.':
                return __( 'A loaded client class is evidence of client availability only.', 'site-internals' );
            case 'A loaded client does not prove that the cache server is connected.':
                return __( 'A loaded client does not prove that the cache server is connected.', 'site-internals' );
            case 'A new preview replaces the previous one. Each next window requires explicit preview and confirmation.':
                return __( 'A new preview replaces the previous one. Each next window requires explicit preview and confirmation.', 'site-internals' );
            case 'A recent corruption indication from the selected table check is required.':
                return __( 'A recent corruption indication from the selected table check is required.', 'site-internals' );
            case 'A scheduled PHP lifecycle observation reported an approaching support end date.':
                return __( 'A scheduled PHP lifecycle observation reported an approaching support end date.', 'site-internals' );
            case 'A scheduled PHP lifecycle observation reported an upstream security-support end date in the past.':
                return __( 'A scheduled PHP lifecycle observation reported an upstream security-support end date in the past.', 'site-internals' );
            case 'A scheduled check reported an issue. Review the retained scheduled evidence and its timestamp.':
                return __( 'A scheduled check reported an issue. Review the retained scheduled evidence and its timestamp.', 'site-internals' );
            case 'A scheduled database lifecycle observation reported a branch past its community maintenance end date.':
                return __( 'A scheduled database lifecycle observation reported a branch past its community maintenance end date.', 'site-internals' );
            case 'A simple SELECT 1 round trip, including local query overhead. Not connection establishment or average application query latency.':
                return __( 'A simple SELECT 1 round trip, including local query overhead. Not connection establishment or average application query latency.', 'site-internals' );
            case 'A simple query completed in %s ms. This includes local query overhead, not connection establishment or a workload benchmark.':
                /* translators: %s is formatted text. */
                return __( 'A simple query completed in %s ms. This includes local query overhead, not connection establishment or a workload benchmark.', 'site-internals' );
            case 'A timeout marker does not establish that a corresponding value exists or deletion is safe.':
                return __( 'A timeout marker does not establish that a corresponding value exists or deletion is safe.', 'site-internals' );
            case 'AJAX':
                return __( 'AJAX', 'site-internals' );
            case 'APCu':
                return __( 'APCu', 'site-internals' );
            case 'APCu entries':
                return __( 'APCu entries', 'site-internals' );
            case 'APCu instance':
                return __( 'APCu instance', 'site-internals' );
            case 'APCu memory':
                return __( 'APCu memory', 'site-internals' );
            case 'About advisory checks':
                return __( 'About advisory checks', 'site-internals' );
            case 'About diagnostics':
                return __( 'About diagnostics', 'site-internals' );
            case 'About native maintenance':
                return __( 'About native maintenance', 'site-internals' );
            case 'Absolute filesystem location of the installed WordPress application. It is a server path, not a web address.':
                return __( 'Absolute filesystem location of the installed WordPress application. It is a server path, not a web address.', 'site-internals' );
            case 'Accepted by mail transport, not delivery confirmation':
                return __( 'Accepted by mail transport, not delivery confirmation', 'site-internals' );
            case 'Access':
                return __( 'Access', 'site-internals' );
            case 'Access policies':
                return __( 'Access policies', 'site-internals' );
            case 'Account I/O limits':
                return __( 'Account I/O limits', 'site-internals' );
            case 'Account bandwidth quota':
                return __( 'Account bandwidth quota', 'site-internals' );
            case 'Account counts':
                return __( 'Account counts', 'site-internals' );
            case 'Account disk quota':
                return __( 'Account disk quota', 'site-internals' );
            case 'Account disk quota, inodes and resource allowances are not collected in this version. They require a separate authoritative source.':
                return __( 'Account disk quota, inodes and resource allowances are not collected in this version. They require a separate authoritative source.', 'site-internals' );
            case 'Account faults':
                return __( 'Account faults', 'site-internals' );
            case 'Account inode limit':
                return __( 'Account inode limit', 'site-internals' );
            case 'Account inode quota':
                return __( 'Account inode quota', 'site-internals' );
            case 'Account inode utilization':
                return __( 'Account inode utilization', 'site-internals' );
            case 'Account inodes':
                return __( 'Account inodes', 'site-internals' );
            case 'Account resource limits':
                return __( 'Account resource limits', 'site-internals' );
            case 'Account storage quotas':
                return __( 'Account storage quotas', 'site-internals' );
            case 'Action':
                return __( 'Action', 'site-internals' );
            case 'Action not authorized or current identity/offer not confirmed':
                return __( 'Action not authorized or current identity/offer not confirmed', 'site-internals' );
            case 'Activation reference not verified':
                return __( 'Activation reference not verified', 'site-internals' );
            case 'Activation state':
                return __( 'Activation state', 'site-internals' );
            case 'Active':
                return __( 'Active', 'site-internals' );
            case 'Active front page published and unprotected':
                return __( 'Active front page published and unprotected', 'site-internals' );
            case 'Active on current site':
                return __( 'Active on current site', 'site-internals' );
            case 'Active on this site':
                return __( 'Active on this site', 'site-internals' );
            case 'Active parent':
                return __( 'Active parent', 'site-internals' );
            case 'Active parent themes':
                return __( 'Active parent themes', 'site-internals' );
            case 'Active plugins':
                return __( 'Active plugins', 'site-internals' );
            case 'Active posts page published and unprotected':
                return __( 'Active posts page published and unprotected', 'site-internals' );
            case 'Active theme':
                return __( 'Active theme', 'site-internals' );
            case 'Active, inactive, must-use plugins and drop-ins':
                return __( 'Active, inactive, must-use plugins and drop-ins', 'site-internals' );
            case 'Active, parent and inactive themes':
                return __( 'Active, parent and inactive themes', 'site-internals' );
            case 'Actual connectivity':
                return __( 'Actual connectivity', 'site-internals' );
            case 'Additional INI file reported as loaded by the current runtime. Its contents are not read.':
                return __( 'Additional INI file reported as loaded by the current runtime. Its contents are not read.', 'site-internals' );
            case 'Additional runtime information':
                return __( 'Additional runtime information', 'site-internals' );
            case 'Additional same-hook/time events':
                return __( 'Additional same-hook/time events', 'site-internals' );
            case 'Address configuration':
                return __( 'Address configuration', 'site-internals' );
            case 'Address of the WordPress administration interface.':
                return __( 'Address of the WordPress administration interface.', 'site-internals' );
            case 'Address of the native WordPress sign-in screen.':
                return __( 'Address of the native WordPress sign-in screen.', 'site-internals' );
            case 'Address where WordPress application files are served. It can differ from the public home address.':
                return __( 'Address where WordPress application files are served. It can differ from the public home address.', 'site-internals' );
            case 'Adds asynchronous networking and concurrency facilities for PHP applications.':
                return __( 'Adds asynchronous networking and concurrency facilities for PHP applications.', 'site-internals' );
            case 'Adds interactive command-line editing and history support for compatible CLI applications.':
                return __( 'Adds interactive command-line editing and history support for compatible CLI applications.', 'site-internals' );
            case 'Adds one synthetic key with a requested 60-second expiry, reads and removes only that key. Same-request evidence does not establish cross-request persistence.':
                return __( 'Adds one synthetic key with a requested 60-second expiry, reads and removes only that key. Same-request evidence does not establish cross-request persistence.', 'site-internals' );
            case 'Administration':
                return __( 'Administration', 'site-internals' );
            case 'Administration directory present':
                return __( 'Administration directory present', 'site-internals' );
            case 'Administration directory writable':
                return __( 'Administration directory writable', 'site-internals' );
            case 'Administration request uses HTTPS':
                return __( 'Administration request uses HTTPS', 'site-internals' );
            case 'Advanced cache drop-in present':
                return __( 'Advanced cache drop-in present', 'site-internals' );
            case 'Advanced role definitions':
                return __( 'Advanced role definitions', 'site-internals' );
            case 'Advanced-cache drop-in':
                return __( 'Advanced-cache drop-in', 'site-internals' );
            case 'Advisories without explicit CVSS score':
                return __( 'Advisories without explicit CVSS score', 'site-internals' );
            case 'Advisory provider attempt':
                return __( 'Advisory provider attempt', 'site-internals' );
            case 'Advisory provider responses':
                return __( 'Advisory provider responses', 'site-internals' );
            case 'Advisory records omitted by retention limits':
                return __( 'Advisory records omitted by retention limits', 'site-internals' );
            case 'Advisory status':
                return __( 'Advisory status', 'site-internals' );
            case 'After':
                return __( 'After', 'site-internals' );
            case 'After saving, collect a short read-only sample during detailed Infrastructure refreshes. Never during one-second compute-only sampling.':
                return __( 'After saving, collect a short read-only sample during detailed Infrastructure refreshes. Never during one-second compute-only sampling.', 'site-internals' );
            case 'Age after which stored PHP session data can be eligible for garbage collection.':
                return __( 'Age after which stored PHP session data can be eligible for garbage collection.', 'site-internals' );
            case 'Age of the file modification timestamp, not proof of an active or failed update.':
                return __( 'Age of the file modification timestamp, not proof of an active or failed update.', 'site-internals' );
            case 'Age of update information':
                return __( 'Age of update information', 'site-internals' );
            case 'Age when the diagnostic ran, not the current age.':
                return __( 'Age when the diagnostic ran, not the current age.', 'site-internals' );
            case 'Aggregate cached script count; no paths collected.':
                return __( 'Aggregate cached script count; no paths collected.', 'site-internals' );
            case 'Aggregate keys with a reported expiry.':
                return __( 'Aggregate keys with a reported expiry.', 'site-internals' );
            case 'Aggregate role query; direct capabilities and custom administrator-equivalent roles are not fully enumerated.':
                return __( 'Aggregate role query; direct capabilities and custom administrator-equivalent roles are not fully enumerated.', 'site-internals' );
            case 'All retained observations':
                return __( 'All retained observations', 'site-internals' );
            case 'All states':
                return __( 'All states', 'site-internals' );
            case 'All test outcomes recorded':
                return __( 'All test outcomes recorded', 'site-internals' );
            case 'All workloads':
                return __( 'All workloads', 'site-internals' );
            case 'Allocation':
                return __( 'Allocation', 'site-internals' );
            case 'Allocations and faults':
                return __( 'Allocations and faults', 'site-internals' );
            case 'Allows PHP to call supported native-library functions through a foreign-function interface.':
                return __( 'Allows PHP to call supported native-library functions through a foreign-function interface.', 'site-internals' );
            case 'Allows WordPress to load the advanced-cache drop-in when applicable; does not prove cache hits.':
                return __( 'Allows WordPress to load the advanced-cache drop-in when applicable; does not prove cache hits.', 'site-internals' );
            case 'Allows local processes to access shared-memory blocks on supported operating systems.':
                return __( 'Allows local processes to access shared-memory blocks on supported operating systems.', 'site-internals' );
            case 'Alternate WP-Cron configured; execution not established':
                return __( 'Alternate WP-Cron configured; execution not established', 'site-internals' );
            case 'Alternate cron':
                return __( 'Alternate cron', 'site-internals' );
            case 'Alternative scheduling enabled':
                return __( 'Alternative scheduling enabled', 'site-internals' );
            case 'Always displayed':
                return __( 'Always displayed', 'site-internals' );
            case 'Always enabled':
                return __( 'Always enabled', 'site-internals' );
            case 'Always monitor PHP':
                return __( 'Always monitor PHP', 'site-internals' );
            case 'Ambiguous dependency identities':
                return __( 'Ambiguous dependency identities', 'site-internals' );
            case 'An intercepted HTTP response is not a verified live network result.':
                return __( 'An intercepted HTTP response is not a verified live network result.', 'site-internals' );
            case 'An observed component condition needs attention. Review the recorded evidence; other observations may be incomplete.':
                return __( 'An observed component condition needs attention. Review the recorded evidence; other observations may be incomplete.', 'site-internals' );
            case 'Analysis unavailable.':
                return __( 'Analysis unavailable.', 'site-internals' );
            case 'Analyze table':
                return __( 'Analyze table', 'site-internals' );
            case 'Another automation operation is active. No change was confirmed.':
                return __( 'Another automation operation is active. No change was confirmed.', 'site-internals' );
            case 'Another component operation is active':
                return __( 'Another component operation is active', 'site-internals' );
            case 'Another database operation is active or the database lock is unavailable.':
                return __( 'Another database operation is active or the database lock is unavailable.', 'site-internals' );
            case 'Another maintenance operation is active or the connection lock is unavailable.':
                return __( 'Another maintenance operation is active or the connection lock is unavailable.', 'site-internals' );
            case 'Any omitted records make the combined result incomplete.':
                return __( 'Any omitted records make the combined result incomplete.', 'site-internals' );
            case 'Apache may use this file; Nginx or another routing setup may not.':
                return __( 'Apache may use this file; Nginx or another routing setup may not.', 'site-internals' );
            case 'Applicable advisories':
                return __( 'Applicable advisories', 'site-internals' );
            case 'Applicable advisory records':
                return __( 'Applicable advisory records', 'site-internals' );
            case 'Application password prerequisites':
                return __( 'Application password prerequisites', 'site-internals' );
            case 'Applies to this page only. Save permanent preferences in Settings.':
                return __( 'Applies to this page only. Save permanent preferences in Settings.', 'site-internals' );
            case 'Apply':
                return __( 'Apply', 'site-internals' );
            case 'Approaching upstream PHP security support end':
                return __( 'Approaching upstream PHP security support end', 'site-internals' );
            case 'Architecture':
                return __( 'Architecture', 'site-internals' );
            case 'Assessment':
                return __( 'Assessment', 'site-internals' );
            case 'Asset declarations':
                return __( 'Asset declarations', 'site-internals' );
            case 'Asset inventory':
                return __( 'Asset inventory', 'site-internals' );
            case 'Assigned':
                return __( 'Assigned', 'site-internals' );
            case 'Assigned front page':
                return __( 'Assigned front page', 'site-internals' );
            case 'Assigned front page observed':
                return __( 'Assigned front page observed', 'site-internals' );
            case 'Assigned posts page':
                return __( 'Assigned posts page', 'site-internals' );
            case 'Assigned posts page observed':
                return __( 'Assigned posts page observed', 'site-internals' );
            case 'At intervals below 30 seconds, Infrastructure CPU, memory and swap gauges update separately; detailed snapshots refresh no more often than every 30 seconds. PHP display reads stored aggregates and bounded native runtime observations.':
                return __( 'At intervals below 30 seconds, Infrastructure CPU, memory and swap gauges update separately; detailed snapshots refresh no more often than every 30 seconds. PHP display reads stored aggregates and bounded native runtime observations.', 'site-internals' );
            case 'At most 128 current-site membership records with valid bounded role definitions. Not all network users or runtime authorization decisions.':
                return __( 'At most 128 current-site membership records with valid bounded role definitions. Not all network users or runtime authorization decisions.', 'site-internals' );
            case 'At or above 80% in the detailed snapshot. These are not verified hosting-account quotas; a short sample does not establish sustained pressure.':
                return __( 'At or above 80% in the detailed snapshot. These are not verified hosting-account quotas; a short sample does not establish sustained pressure.', 'site-internals' );
            case 'Authentication':
                return __( 'Authentication', 'site-internals' );
            case 'Authentication and interfaces':
                return __( 'Authentication and interfaces', 'site-internals' );
            case 'Authentication and transport':
                return __( 'Authentication and transport', 'site-internals' );
            case 'Authentication constants present':
                return __( 'Authentication constants present', 'site-internals' );
            case 'Authentication key and salt constants present':
                return __( 'Authentication key and salt constants present', 'site-internals' );
            case 'Authentication user filter registered':
                return __( 'Authentication user filter registered', 'site-internals' );
            case 'Author declared in the parent theme metadata.':
                return __( 'Author declared in the parent theme metadata.', 'site-internals' );
            case 'Author declared in the theme metadata.':
                return __( 'Author declared in the theme metadata.', 'site-internals' );
            case 'Auto-update':
                return __( 'Auto-update', 'site-internals' );
            case 'Auto-update selected':
                return __( 'Auto-update selected', 'site-internals' );
            case 'Autoload':
                return __( 'Autoload', 'site-internals' );
            case 'Autoload changes are unavailable for this configuration.':
                return __( 'Autoload changes are unavailable for this configuration.', 'site-internals' );
            case 'Autoloaded in window':
                return __( 'Autoloaded in window', 'site-internals' );
            case 'Autoloaded options':
                return __( 'Autoloaded options', 'site-internals' );
            case 'Autoloaded options in sample':
                return __( 'Autoloaded options in sample', 'site-internals' );
            case 'Autoloaded payload in window':
                return __( 'Autoloaded payload in window', 'site-internals' );
            case 'Automatic detection':
                return __( 'Automatic detection', 'site-internals' );
            case 'Automatic parent theme update setting reported by WordPress.':
                return __( 'Automatic parent theme update setting reported by WordPress.', 'site-internals' );
            case 'Automatic theme update setting reported by WordPress.':
                return __( 'Automatic theme update setting reported by WordPress.', 'site-internals' );
            case 'Automatic updater':
                return __( 'Automatic updater', 'site-internals' );
            case 'Automatic updater disabled by constant':
                return __( 'Automatic updater disabled by constant', 'site-internals' );
            case 'Automatic updater lock':
                return __( 'Automatic updater lock', 'site-internals' );
            case 'Automatic updater lock age':
                return __( 'Automatic updater lock age', 'site-internals' );
            case 'Automatic updater lock timestamp present':
                return __( 'Automatic updater lock timestamp present', 'site-internals' );
            case 'Automatic updater policy filter present':
                return __( 'Automatic updater policy filter present', 'site-internals' );
            case 'Automation':
                return __( 'Automation', 'site-internals' );
            case 'Automation storage unavailable':
                return __( 'Automation storage unavailable', 'site-internals' );
            case 'Autosave interval':
                return __( 'Autosave interval', 'site-internals' );
            case 'Available':
                return __( 'Available', 'site-internals' );
            case 'Available bytes':
                return __( 'Available bytes', 'site-internals' );
            case 'Available measurements':
                return __( 'Available measurements', 'site-internals' );
            case 'Available measurements appear first in every expanded card. Unavailable readings retain their scope and explanation.':
                return __( 'Available measurements appear first in every expanded card. Unavailable readings retain their scope and explanation.', 'site-internals' );
            case 'Available readings':
                return __( 'Available readings', 'site-internals' );
            case 'Average observed request execution':
                return __( 'Average observed request execution', 'site-internals' );
            case 'Average observed request memory':
                return __( 'Average observed request memory', 'site-internals' );
            case 'Awaiting execution':
                return __( 'Awaiting execution', 'site-internals' );
            case 'Back up your files and database and confirm that you can restore them.':
                return __( 'Back up your files and database and confirm that you can restore them.', 'site-internals' );
            case 'Background monitoring':
                return __( 'Background monitoring', 'site-internals' );
            case 'Backup and explicit authorization are required.':
                return __( 'Backup and explicit authorization are required.', 'site-internals' );
            case 'Base address of the WordPress REST API used by the editor and supported integrations.':
                return __( 'Base address of the WordPress REST API used by the editor and supported integrations.', 'site-internals' );
            case 'Base filesystem directory for uploaded media.':
                return __( 'Base filesystem directory for uploaded media.', 'site-internals' );
            case 'Base filesystem directory where WordPress locates themes.':
                return __( 'Base filesystem directory where WordPress locates themes.', 'site-internals' );
            case 'Base web address WordPress uses for uploaded media.':
                return __( 'Base web address WordPress uses for uploaded media.', 'site-internals' );
            case 'Base web address of the WordPress content directory.':
                return __( 'Base web address of the WordPress content directory.', 'site-internals' );
            case 'Baseline: %s · %d changed paths (%d added, %d removed, %d content, %d mode, %d type, %d access/ownership observations). Categories can overlap.':
                /* translators: %1$s is formatted text; %2$d is a numeric count or measurement; %3$d is a numeric count or measurement; %4$d is a numeric count or measurement; %5$d is a numeric count or measurement; %6$d is a numeric count or measurement; %7$d is a numeric count or measurement; %8$d is a numeric count or measurement. */
                return __( 'Baseline: %1$s · %2$d changed paths (%3$d added, %4$d removed, %5$d content, %6$d mode, %7$d type, %8$d access/ownership observations). Categories can overlap.', 'site-internals' );
            case 'Before':
                return __( 'Before', 'site-internals' );
            case 'Below PHP advisory baseline':
                return __( 'Below PHP advisory baseline', 'site-internals' );
            case 'Below PHP minimum':
                return __( 'Below PHP minimum', 'site-internals' );
            case 'Below WP minimum':
                return __( 'Below WP minimum', 'site-internals' );
            case 'Below database advisory baseline':
                return __( 'Below database advisory baseline', 'site-internals' );
            case 'Below declared PHP minimum':
                return __( 'Below declared PHP minimum', 'site-internals' );
            case 'Below declared WordPress and PHP minima':
                return __( 'Below declared WordPress and PHP minima', 'site-internals' );
            case 'Below declared WordPress minimum':
                return __( 'Below declared WordPress minimum', 'site-internals' );
            case 'Block parser and serializer':
                return __( 'Block parser and serializer', 'site-internals' );
            case 'Block template observed':
                return __( 'Block template observed', 'site-internals' );
            case 'Block themes observed':
                return __( 'Block themes observed', 'site-internals' );
            case 'Blocked clients':
                return __( 'Blocked clients', 'site-internals' );
            case 'Both WordPress URLs use HTTPS':
                return __( 'Both WordPress URLs use HTTPS', 'site-internals' );
            case 'Bounded inventory · separate from host quota':
                return __( 'Bounded inventory · separate from host quota', 'site-internals' );
            case 'Bounded local filesystem survey':
                return __( 'Bounded local filesystem survey', 'site-internals' );
            case 'Bounded native cron inventory; no event was executed.':
                return __( 'Bounded native cron inventory; no event was executed.', 'site-internals' );
            case 'Bounded standard root files and core directory traversal only; no atomic filesystem snapshot or malware guarantee.':
                return __( 'Bounded standard root files and core directory traversal only; no atomic filesystem snapshot or malware guarantee.', 'site-internals' );
            case 'Bounded stored-privilege and security survey':
                return __( 'Bounded stored-privilege and security survey', 'site-internals' );
            case 'Breaks PHP source code into language tokens for code analysis and tooling.':
                return __( 'Breaks PHP source code into language tokens for code analysis and tooling.', 'site-internals' );
            case 'Browser memory only, cleared when the page is left.':
                return __( 'Browser memory only, cleared when the page is left.', 'site-internals' );
            case 'Buffer available to sessions performing sort operations; this is not a single reserved server-wide cache.':
                return __( 'Buffer available to sessions performing sort operations; this is not a single reserved server-wide cache.', 'site-internals' );
            case 'Buffer pool hit ratio':
                return __( 'Buffer pool hit ratio', 'site-internals' );
            case 'Buffer pool occupancy':
                return __( 'Buffer pool occupancy', 'site-internals' );
            case 'Buffer used for certain joins and related execution operations. Several buffers can be allocated by a query.':
                return __( 'Buffer used for certain joins and related execution operations. Several buffers can be allocated by a query.', 'site-internals' );
            case 'Bundled fixture could not be verified. Check plugin installation.':
                return __( 'Bundled fixture could not be verified. Check plugin installation.', 'site-internals' );
            case 'Bundled upstream reference reviewed 2026-12-03; refresh within 180 days. Recorded support assessments apply to the measurement date. The advisor does not test installed plugin/theme compatibility or patch status.':
                return __( 'Bundled upstream reference reviewed 2026-12-03; refresh within 180 days. Recorded support assessments apply to the measurement date. The advisor does not test installed plugin/theme compatibility or patch status.', 'site-internals' );
            case 'Bytes read for local fingerprints':
                return __( 'Bytes read for local fingerprints', 'site-internals' );
            case 'Bytes read from expected files':
                return __( 'Bytes read from expected files', 'site-internals' );
            case 'Bytes received':
                return __( 'Bytes received', 'site-internals' );
            case 'Bytes sent':
                return __( 'Bytes sent', 'site-internals' );
            case 'CLI':
                return __( 'CLI', 'site-internals' );
            case 'CPU':
                return __( 'CPU', 'site-internals' );
            case 'CPU allocation':
                return __( 'CPU allocation', 'site-internals' );
            case 'CPU sample':
                return __( 'CPU sample', 'site-internals' );
            case 'CPU utilization':
                return __( 'CPU utilization', 'site-internals' );
            case 'CPU, memory, swap':
                return __( 'CPU, memory, swap', 'site-internals' );
            case 'Cache':
                return __( 'Cache', 'site-internals' );
            case 'Cache add or read was not confirmed. If add was uncertain, cleanup cannot be confirmed; a 60-second expiry was requested. No existing application key was overwritten or deleted.':
                return __( 'Cache add or read was not confirmed. If add was uncertain, cleanup cannot be confirmed; a 60-second expiry was requested. No existing application key was overwritten or deleted.', 'site-internals' );
            case 'Cache efficiency':
                return __( 'Cache efficiency', 'site-internals' );
            case 'Cache full':
                return __( 'Cache full', 'site-internals' );
            case 'Cache hit ratio':
                return __( 'Cache hit ratio', 'site-internals' );
            case 'Cache hits':
                return __( 'Cache hits', 'site-internals' );
            case 'Cache instance':
                return __( 'Cache instance', 'site-internals' );
            case 'Cache misses':
                return __( 'Cache misses', 'site-internals' );
            case 'Cache occupancy':
                return __( 'Cache occupancy', 'site-internals' );
            case 'Cache runtime evidence':
                return __( 'Cache runtime evidence', 'site-internals' );
            case 'Cache service connectivity':
                return __( 'Cache service connectivity', 'site-internals' );
            case 'Cache statistics':
                return __( 'Cache statistics', 'site-internals' );
            case 'Cache/version not verified':
                return __( 'Cache/version not verified', 'site-internals' );
            case 'Cached keys':
                return __( 'Cached keys', 'site-internals' );
            case 'Cached metadata stale':
                return __( 'Cached metadata stale', 'site-internals' );
            case 'Cached scripts':
                return __( 'Cached scripts', 'site-internals' );
            case 'Cached update observation':
                return __( 'Cached update observation', 'site-internals' );
            case 'Caches compiled PHP bytecode to avoid recompiling scripts on every request when enabled.':
                return __( 'Caches compiled PHP bytecode to avoid recompiling scripts on every request when enabled.', 'site-internals' );
            case 'Caching infrastructure':
                return __( 'Caching infrastructure', 'site-internals' );
            case 'Caching services':
                return __( 'Caching services', 'site-internals' );
            case 'Calculates message digests and keyed hashes for integrity checks and other security-related operations.':
                return __( 'Calculates message digests and keyed hashes for integrity checks and other security-related operations.', 'site-internals' );
            case 'Callback observed':
                return __( 'Callback observed', 'site-internals' );
            case 'Callback presence does not establish effective policy.':
                return __( 'Callback presence does not establish effective policy.', 'site-internals' );
            case 'Callback presence does not establish enforcement of an authentication policy.':
                return __( 'Callback presence does not establish enforcement of an authentication policy.', 'site-internals' );
            case 'Callbacks not visible in admin context':
                return __( 'Callbacks not visible in admin context', 'site-internals' );
            case 'Cancel preview':
                return __( 'Cancel preview', 'site-internals' );
            case 'Cancel this test':
                return __( 'Cancel this test', 'site-internals' );
            case 'Capacity and file usage':
                return __( 'Capacity and file usage', 'site-internals' );
            case 'Capacity minus available bytes; may include reservations':
                return __( 'Capacity minus available bytes; may include reservations', 'site-internals' );
            case 'Capacity sources':
                return __( 'Capacity sources', 'site-internals' );
            case 'Capped':
                return __( 'Capped', 'site-internals' );
            case 'Captured':
                return __( 'Captured', 'site-internals' );
            case 'Cgroup memory':
                return __( 'Cgroup memory', 'site-internals' );
            case 'Cgroup tasks':
                return __( 'Cgroup tasks', 'site-internals' );
            case 'Change':
                return __( 'Change', 'site-internals' );
            case 'Changed paths from comparable baseline':
                return __( 'Changed paths from comparable baseline', 'site-internals' );
            case 'Changes describe selected observations, not causes, full-site health, continuous sampling, or guaranteed improvements.':
                return __( 'Changes describe selected observations, not causes, full-site health, continuous sampling, or guaranteed improvements.', 'site-internals' );
            case 'Changes from the last complete comparable survey; partial coverage may omit changes. No first-scan change count is fabricated.':
                return __( 'Changes from the last complete comparable survey; partial coverage may omit changes. No first-scan change count is fabricated.', 'site-internals' );
            case 'Character encoding configured by WordPress for its database connection.':
                return __( 'Character encoding configured by WordPress for its database connection.', 'site-internals' );
            case 'Character encoding reported for the WordPress database.':
                return __( 'Character encoding reported for the WordPress database.', 'site-internals' );
            case 'Character set':
                return __( 'Character set', 'site-internals' );
            case 'Check':
                return __( 'Check', 'site-internals' );
            case 'Check for updates':
                return __( 'Check for updates', 'site-internals' );
            case 'Check native updates and refresh inventory; private/custom coverage may remain unavailable.':
                return __( 'Check native updates and refresh inventory; private/custom coverage may remain unavailable.', 'site-internals' );
            case 'Check table integrity':
                return __( 'Check table integrity', 'site-internals' );
            case 'Checks URL configuration, not certificate validity or network reachability.':
                return __( 'Checks URL configuration, not certificate validity or network reachability.', 'site-internals' );
            case 'Choose a cache service':
                return __( 'Choose a cache service', 'site-internals' );
            case 'Choose a settings category':
                return __( 'Choose a settings category', 'site-internals' );
            case 'Choose any duration of at least one second. The initial setting is 30 seconds. The dashboard can override it temporarily.':
                return __( 'Choose any duration of at least one second. The initial setting is 30 seconds. The dashboard can override it temporarily.', 'site-internals' );
            case 'Claimed; outcome not confirmed':
                return __( 'Claimed; outcome not confirmed', 'site-internals' );
            case 'Classic metadata':
                return __( 'Classic metadata', 'site-internals' );
            case 'Classic themes observed':
                return __( 'Classic themes observed', 'site-internals' );
            case 'Clean old auto-drafts':
                return __( 'Clean old auto-drafts', 'site-internals' );
            case 'Clean old autosaves':
                return __( 'Clean old autosaves', 'site-internals' );
            case 'Clean old revisions':
                return __( 'Clean old revisions', 'site-internals' );
            case 'Clean orphaned comment metadata':
                return __( 'Clean orphaned comment metadata', 'site-internals' );
            case 'Clean orphaned post metadata':
                return __( 'Clean orphaned post metadata', 'site-internals' );
            case 'Clean orphaned term metadata':
                return __( 'Clean orphaned term metadata', 'site-internals' );
            case 'Clean orphaned term relationships':
                return __( 'Clean orphaned term relationships', 'site-internals' );
            case 'Cleans and repairs markup using the HTML Tidy library.':
                return __( 'Cleans and repairs markup using the HTML Tidy library.', 'site-internals' );
            case 'Clear expired transients':
                return __( 'Clear expired transients', 'site-internals' );
            case 'Client availability does not establish server availability.':
                return __( 'Client availability does not establish server availability.', 'site-internals' );
            case 'Client extension only; see independent service card.':
                return __( 'Client extension only; see independent service card.', 'site-internals' );
            case 'Client loaded':
                return __( 'Client loaded', 'site-internals' );
            case 'Client not loaded':
                return __( 'Client not loaded', 'site-internals' );
            case 'Clients':
                return __( 'Clients', 'site-internals' );
            case 'Clients waiting on blocking operations.':
                return __( 'Clients waiting on blocking operations.', 'site-internals' );
            case 'Collapsed by default':
                return __( 'Collapsed by default', 'site-internals' );
            case 'Collation':
                return __( 'Collation', 'site-internals' );
            case 'Collation configured by WordPress for its database connection.':
                return __( 'Collation configured by WordPress for its database connection.', 'site-internals' );
            case 'Collation reported for the WordPress database, governing string comparisons and sorting.':
                return __( 'Collation reported for the WordPress database, governing string comparisons and sorting.', 'site-internals' );
            case 'Collect a bounded statistical sample during actual WordPress requests, even when the administrator is offline. No scheduled jobs or individual request logs.':
                return __( 'Collect a bounded statistical sample during actual WordPress requests, even when the administrator is offline. No scheduled jobs or individual request logs.', 'site-internals' );
            case 'Collection method':
                return __( 'Collection method', 'site-internals' );
            case 'Collection sources':
                return __( 'Collection sources', 'site-internals' );
            case 'Comment moderation':
                return __( 'Comment moderation', 'site-internals' );
            case 'Comment registration':
                return __( 'Comment registration', 'site-internals' );
            case 'Comment registration required':
                return __( 'Comment registration required', 'site-internals' );
            case 'Communicates with devices and services using the Simple Network Management Protocol.':
                return __( 'Communicates with devices and services using the Simple Network Management Protocol.', 'site-internals' );
            case 'Community maintenance date, not a vendor support contract.':
                return __( 'Community maintenance date, not a vendor support contract.', 'site-internals' );
            case 'Community maintenance ends':
                return __( 'Community maintenance ends', 'site-internals' );
            case 'Comparable evidence unavailable or incomplete':
                return __( 'Comparable evidence unavailable or incomplete', 'site-internals' );
            case 'Compare already recorded observations. This page never starts a diagnostic or changes a schedule.':
                return __( 'Compare already recorded observations. This page never starts a diagnostic or changes a schedule.', 'site-internals' );
            case 'Compare selected records':
                return __( 'Compare selected records', 'site-internals' );
            case 'Compatibility':
                return __( 'Compatibility', 'site-internals' );
            case 'Complete within supported observation scope':
                return __( 'Complete within supported observation scope', 'site-internals' );
            case 'Complete within the requested source and bounds; this does not guarantee complete security coverage.':
                return __( 'Complete within the requested source and bounds; this does not guarantee complete security coverage.', 'site-internals' );
            case 'Completed':
                return __( 'Completed', 'site-internals' );
            case 'Completion was not confirmed. Inspect the database and recovery backup; do not retry blindly.':
                return __( 'Completion was not confirmed. Inspect the database and recovery backup; do not retry blindly.', 'site-internals' );
            case 'Component':
                return __( 'Component', 'site-internals' );
            case 'Component advisory checks restricted by installation-wide permissions.':
                return __( 'Component advisory checks restricted by installation-wide permissions.', 'site-internals' );
            case 'Component diagnostics':
                return __( 'Component diagnostics', 'site-internals' );
            case 'Component diagnostics restricted. Installation-wide inventory requires native component capabilities and network authority on multisite.':
                return __( 'Component diagnostics restricted. Installation-wide inventory requires native component capabilities and network authority on multisite.', 'site-internals' );
            case 'Component from retained inventory':
                return __( 'Component from retained inventory', 'site-internals' );
            case 'Components in observed cycles':
                return __( 'Components in observed cycles', 'site-internals' );
            case 'Components with both minimums verified':
                return __( 'Components with both minimums verified', 'site-internals' );
            case 'Components with matching advisories':
                return __( 'Components with matching advisories', 'site-internals' );
            case 'Components with missing or unverified requirements':
                return __( 'Components with missing or unverified requirements', 'site-internals' );
            case 'Compresses and decompresses data using Brotli.':
                return __( 'Compresses and decompresses data using Brotli.', 'site-internals' );
            case 'Compresses and decompresses data using Zstandard.':
                return __( 'Compresses and decompresses data using Zstandard.', 'site-internals' );
            case 'Compresses and decompresses data using the zlib library.':
                return __( 'Compresses and decompresses data using the zlib library.', 'site-internals' );
            case 'Compute resources':
                return __( 'Compute resources', 'site-internals' );
            case 'Concurrent display requests':
                return __( 'Concurrent display requests', 'site-internals' );
            case 'Concurrent entries reported by the hosting provider.':
                return __( 'Concurrent entries reported by the hosting provider.', 'site-internals' );
            case 'Concurrent processes':
                return __( 'Concurrent processes', 'site-internals' );
            case 'Confidence':
                return __( 'Confidence', 'site-internals' );
            case 'Configuration':
                return __( 'Configuration', 'site-internals' );
            case 'Configuration above root':
                return __( 'Configuration above root', 'site-internals' );
            case 'Configuration file above installation root':
                return __( 'Configuration file above installation root', 'site-internals' );
            case 'Configuration file has other-read mode':
                return __( 'Configuration file has other-read mode', 'site-internals' );
            case 'Configuration file present':
                return __( 'Configuration file present', 'site-internals' );
            case 'Configuration group-write mode':
                return __( 'Configuration group-write mode', 'site-internals' );
            case 'Configuration is a symbolic link':
                return __( 'Configuration is a symbolic link', 'site-internals' );
            case 'Configuration metadata':
                return __( 'Configuration metadata', 'site-internals' );
            case 'Configuration mode inspected':
                return __( 'Configuration mode inspected', 'site-internals' );
            case 'Configuration other-read mode':
                return __( 'Configuration other-read mode', 'site-internals' );
            case 'Configuration other-write mode':
                return __( 'Configuration other-write mode', 'site-internals' );
            case 'Configuration saved. Review the current event and result status.':
                return __( 'Configuration saved. Review the current event and result status.', 'site-internals' );
            case 'Configure connections in Settings → Integrations':
                return __( 'Configure connections in Settings → Integrations', 'site-internals' );
            case 'Configured':
                return __( 'Configured', 'site-internals' );
            case 'Configured / reported enable state':
                return __( 'Configured / reported enable state', 'site-internals' );
            case 'Configured content directory present':
                return __( 'Configured content directory present', 'site-internals' );
            case 'Configured core automatic update policy':
                return __( 'Configured core automatic update policy', 'site-internals' );
            case 'Configured effective limit, not actual memory usage or available server RAM.':
                return __( 'Configured effective limit, not actual memory usage or available server RAM.', 'site-internals' );
            case 'Configured execution-time limit for a PHP script. Time spent in some operations may be excluded depending on the platform.':
                return __( 'Configured execution-time limit for a PHP script. Time spent in some operations may be excluded depending on the platform.', 'site-internals' );
            case 'Configured item-storage limit.':
                return __( 'Configured item-storage limit.', 'site-internals' );
            case 'Configured just-in-time compilation mode. This alone does not prove that JIT is active.':
                return __( 'Configured just-in-time compilation mode. This alone does not prove that JIT is active.', 'site-internals' );
            case 'Configured maxmemory; zero means no configured maxmemory.':
                return __( 'Configured maxmemory; zero means no configured maxmemory.', 'site-internals' );
            case 'Configured network upload quota (MiB)':
                return __( 'Configured network upload quota (MiB)', 'site-internals' );
            case 'Configured number of script keys that OPcache can cache; the internal table size can be rounded.':
                return __( 'Configured number of script keys that OPcache can cache; the internal table size can be rounded.', 'site-internals' );
            case 'Configured plugins directory present':
                return __( 'Configured plugins directory present', 'site-internals' );
            case 'Configured revision limit':
                return __( 'Configured revision limit', 'site-internals' );
            case 'Configured service':
                return __( 'Configured service', 'site-internals' );
            case 'Configured services':
                return __( 'Configured services', 'site-internals' );
            case 'Configured shared-memory capacity for the compiled-script cache, in megabytes.':
                return __( 'Configured shared-memory capacity for the compiled-script cache, in megabytes.', 'site-internals' );
            case 'Configured themes directory present':
                return __( 'Configured themes directory present', 'site-internals' );
            case 'Configured uploads directory exists':
                return __( 'Configured uploads directory exists', 'site-internals' );
            case 'Confirm and execute':
                return __( 'Confirm and execute', 'site-internals' );
            case 'Confirm supported PHP and database versions with your host, including any vendor security backports.':
                return __( 'Confirm supported PHP and database versions with your host, including any vendor security backports.', 'site-internals' );
            case 'Confirmed targets are the first reported number in this order; an interrupted target may require independent verification.':
                return __( 'Confirmed targets are the first reported number in this order; an interrupted target may require independent verification.', 'site-internals' );
            case 'Connected clients':
                return __( 'Connected clients', 'site-internals' );
            case 'Connection':
                return __( 'Connection', 'site-internals' );
            case 'Connection mode':
                return __( 'Connection mode', 'site-internals' );
            case 'Connection observation':
                return __( 'Connection observation', 'site-internals' );
            case 'Connection timeout':
                return __( 'Connection timeout', 'site-internals' );
            case 'Connections / sec':
                return __( 'Connections / sec', 'site-internals' );
            case 'Connects PHP applications to Microsoft SQL Server.':
                return __( 'Connects PHP applications to Microsoft SQL Server.', 'site-internals' );
            case 'Connects PHP applications to Oracle Database.':
                return __( 'Connects PHP applications to Oracle Database.', 'site-internals' );
            case 'Connects PHP applications to Redis for supported cache and data-storage operations.':
                return __( 'Connects PHP applications to Redis for supported cache and data-storage operations.', 'site-internals' );
            case 'Connects PHP to ImageMagick for image resizing, conversion, metadata and other image operations.':
                return __( 'Connects PHP to ImageMagick for image resizing, conversion, metadata and other image operations.', 'site-internals' );
            case 'Connects to LDAP directory services, often used for organizational authentication and lookup.':
                return __( 'Connects to LDAP directory services, often used for organizational authentication and lookup.', 'site-internals' );
            case 'Connects to Memcached servers for distributed memory caching.':
                return __( 'Connects to Memcached servers for distributed memory caching.', 'site-internals' );
            case 'Connects to databases through installed Open Database Connectivity drivers.':
                return __( 'Connects to databases through installed Open Database Connectivity drivers.', 'site-internals' );
            case 'Connects to mail servers using IMAP and supported related mail protocols.':
                return __( 'Connects to mail servers using IMAP and supported related mail protocols.', 'site-internals' );
            case 'Content and resource policies':
                return __( 'Content and resource policies', 'site-internals' );
            case 'Content directory':
                return __( 'Content directory', 'site-internals' );
            case 'Content directory writable':
                return __( 'Content directory writable', 'site-internals' );
            case 'Context and object-specific capability mapping is not evaluated.':
                return __( 'Context and object-specific capability mapping is not evaluated.', 'site-internals' );
            case 'Context, method or provenance is incompatible':
                return __( 'Context, method or provenance is incompatible', 'site-internals' );
            case 'Continue through the next bounded window, or start a fresh review above.':
                return __( 'Continue through the next bounded window, or start a fresh review above.', 'site-internals' );
            case 'Contract revision':
                return __( 'Contract revision', 'site-internals' );
            case 'Controlled operation matched the expected result.':
                return __( 'Controlled operation matched the expected result.', 'site-internals' );
            case 'Controlled result differed from the expected fixture. Review native filters, overrides and runtime support.':
                return __( 'Controlled result differed from the expected fixture. Review native filters, overrides and runtime support.', 'site-internals' );
            case 'Controls caching of table metadata to reduce repeated table definition lookups.':
                return __( 'Controls caching of table metadata to reduce repeated table definition lookups.', 'site-internals' );
            case 'Controls compression of applicable concatenated administration scripts.':
                return __( 'Controls compression of applicable concatenated administration scripts.', 'site-internals' );
            case 'Controls compression of applicable concatenated administration styles.':
                return __( 'Controls compression of applicable concatenated administration styles.', 'site-internals' );
            case 'Controls concatenation of applicable administration scripts.':
                return __( 'Controls concatenation of applicable administration scripts.', 'site-internals' );
            case 'Controls how many connection threads may be cached for reuse.':
                return __( 'Controls how many connection threads may be cached for reuse.', 'site-internals' );
            case 'Controls the policy for automatic WordPress core updates.':
                return __( 'Controls the policy for automatic WordPress core updates.', 'site-internals' );
            case 'Controls when InnoDB writes and flushes redo logs at transaction commit, affecting durability and write performance.':
                return __( 'Controls when InnoDB writes and flushes redo logs at transaction commit, affecting durability and write performance.', 'site-internals' );
            case 'Controls whether PHP errors are included in output. The effective destination can vary by setting.':
                return __( 'Controls whether PHP errors are included in output. The effective destination can vary by setting.', 'site-internals' );
            case 'Controls whether WordPress debug messages are displayed in output when debugging is enabled.':
                return __( 'Controls whether WordPress debug messages are displayed in output when debugging is enabled.', 'site-internals' );
            case 'Controls whether assertion code is generated and executed by PHP.':
                return __( 'Controls whether assertion code is generated and executed by PHP.', 'site-internals' );
            case 'Controls whether or how many post revisions WordPress retains.':
                return __( 'Controls whether or how many post revisions WordPress retains.', 'site-internals' );
            case 'Controls whether startup errors are displayed.':
                return __( 'Controls whether startup errors are displayed.', 'site-internals' );
            case 'Controls whether the WordPress automatic updater is disabled.':
                return __( 'Controls whether the WordPress automatic updater is disabled.', 'site-internals' );
            case 'Controls whether the legacy query-result cache is used on supporting database versions.':
                return __( 'Controls whether the legacy query-result cache is used on supporting database versions.', 'site-internals' );
            case 'Converts dates between supported calendar systems and Julian day numbers.':
                return __( 'Converts dates between supported calendar systems and Julian day numbers.', 'site-internals' );
            case 'Converts text between character encodings, including legacy encodings and Unicode.':
                return __( 'Converts text between character encodings, including legacy encodings and Unicode.', 'site-internals' );
            case 'Cookie expiration callback presence only; lifetime is not evaluated.':
                return __( 'Cookie expiration callback presence only; lifetime is not evaluated.', 'site-internals' );
            case 'Cookie expiration filter registered':
                return __( 'Cookie expiration filter registered', 'site-internals' );
            case 'Cooperative test budget exceeded; this result is incomplete.':
                return __( 'Cooperative test budget exceeded; this result is incomplete.', 'site-internals' );
            case 'Coordinates access to shared resources using System V semaphores.':
                return __( 'Coordinates access to shared resources using System V semaphores.', 'site-internals' );
            case 'Core and configuration files':
                return __( 'Core and configuration files', 'site-internals' );
            case 'Core directories observed':
                return __( 'Core directories observed', 'site-internals' );
            case 'Core entry file present':
                return __( 'Core entry file present', 'site-internals' );
            case 'Core files sampled':
                return __( 'Core files sampled', 'site-internals' );
            case 'Core filesystem survey complete':
                return __( 'Core filesystem survey complete', 'site-internals' );
            case 'Core hook':
                return __( 'Core hook', 'site-internals' );
            case 'Core includes directory present':
                return __( 'Core includes directory present', 'site-internals' );
            case 'Core includes writable':
                return __( 'Core includes writable', 'site-internals' );
            case 'Core inventory completed within limits':
                return __( 'Core inventory completed within limits', 'site-internals' );
            case 'Core paths observed':
                return __( 'Core paths observed', 'site-internals' );
            case 'Core posts/pages automatically drafted over seven days ago.':
                return __( 'Core posts/pages automatically drafted over seven days ago.', 'site-internals' );
            case 'Core tables not visible in metadata':
                return __( 'Core tables not visible in metadata', 'site-internals' );
            case 'Core tables with reported size':
                return __( 'Core tables with reported size', 'site-internals' );
            case 'Core updater lock':
                return __( 'Core updater lock', 'site-internals' );
            case 'Core updater lock age':
                return __( 'Core updater lock age', 'site-internals' );
            case 'Core updater lock timestamp present':
                return __( 'Core updater lock timestamp present', 'site-internals' );
            case 'Core version file present':
                return __( 'Core version file present', 'site-internals' );
            case 'Count of repeated nonempty values, calculated locally without retaining any secret or hash.':
                return __( 'Count of repeated nonempty values, calculated locally without retaining any secret or hash.', 'site-internals' );
            case 'Count only. WordPress may use runtime-generated values when constants are absent; values and hashes are never retained.':
                return __( 'Count only. WordPress may use runtime-generated values when constants are absent; values and hashes are never retained.', 'site-internals' );
            case 'Creates and consumes SOAP web services used by some integrations.':
                return __( 'Creates and consumes SOAP web services used by some integrations.', 'site-internals' );
            case 'Creates and edits raster images, including thumbnails, resizing and format conversion.':
                return __( 'Creates and edits raster images, including thumbnails, resizing and format conversion.', 'site-internals' );
            case 'Critical':
                return __( 'Critical', 'site-internals' );
            case 'Critical CVSS advisories':
                return __( 'Critical CVSS advisories', 'site-internals' );
            case 'Critical findings only':
                return __( 'Critical findings only', 'site-internals' );
            case 'Critical issue':
                return __( 'Critical issue', 'site-internals' );
            case 'Cron':
                return __( 'Cron', 'site-internals' );
            case 'Cron lock':
                return __( 'Cron lock', 'site-internals' );
            case 'Cumulative bytes received, not a transfer rate.':
                return __( 'Cumulative bytes received, not a transfer rate.', 'site-internals' );
            case 'Cumulative bytes sent, not a transfer rate.':
                return __( 'Cumulative bytes sent, not a transfer rate.', 'site-internals' );
            case 'Cumulative cgroup counter, not a fault count for the last day.':
                return __( 'Cumulative cgroup counter, not a fault count for the last day.', 'site-internals' );
            case 'Cumulative expired key count.':
                return __( 'Cumulative expired key count.', 'site-internals' );
            case 'Cumulative get commands.':
                return __( 'Cumulative get commands.', 'site-internals' );
            case 'Cumulative hit ratio':
                return __( 'Cumulative hit ratio', 'site-internals' );
            case 'Cumulative items stored, not current item count.':
                return __( 'Cumulative items stored, not current item count.', 'site-internals' );
            case 'Cumulative reported eviction count.':
                return __( 'Cumulative reported eviction count.', 'site-internals' );
            case 'Cumulative reported hash restarts.':
                return __( 'Cumulative reported hash restarts.', 'site-internals' );
            case 'Cumulative reported hits.':
                return __( 'Cumulative reported hits.', 'site-internals' );
            case 'Cumulative reported manual restarts.':
                return __( 'Cumulative reported manual restarts.', 'site-internals' );
            case 'Cumulative reported misses.':
                return __( 'Cumulative reported misses.', 'site-internals' );
            case 'Cumulative reported restart count.':
                return __( 'Cumulative reported restart count.', 'site-internals' );
            case 'Cumulative server-reported hit count.':
                return __( 'Cumulative server-reported hit count.', 'site-internals' );
            case 'Cumulative server-reported miss count.':
                return __( 'Cumulative server-reported miss count.', 'site-internals' );
            case 'Cumulative set commands.':
                return __( 'Cumulative set commands.', 'site-internals' );
            case 'Current PHP runtime.':
                return __( 'Current PHP runtime.', 'site-internals' );
            case 'Current admin request uses HTTPS':
                return __( 'Current admin request uses HTTPS', 'site-internals' );
            case 'Current cgroup':
                return __( 'Current cgroup', 'site-internals' );
            case 'Current recorded source results':
                return __( 'Current recorded source results', 'site-internals' );
            case 'Current reported item count.':
                return __( 'Current reported item count.', 'site-internals' );
            case 'Current row lock waits':
                return __( 'Current row lock waits', 'site-internals' );
            case 'Current site is the network main site':
                return __( 'Current site is the network main site', 'site-internals' );
            case 'Current-site active components':
                return __( 'Current-site active components', 'site-internals' );
            case 'Currently active threads; the observation itself may contribute. A sustained rise with other symptoms warrants review.':
                return __( 'Currently active threads; the observation itself may contribute. A sustained rise with other symptoms warrants review.', 'site-internals' );
            case 'Currently open connections. Compare with the server connection limit; sleeping connections are included.':
                return __( 'Currently open connections. Compare with the server connection limit; sleeping connections are included.', 'site-internals' );
            case 'Custom refresh interval':
                return __( 'Custom refresh interval', 'site-internals' );
            case 'Custom roles can legitimately grant elevated capabilities.':
                return __( 'Custom roles can legitimately grant elevated capabilities.', 'site-internals' );
            case 'Dashboard refresh interval':
                return __( 'Dashboard refresh interval', 'site-internals' );
            case 'Database':
                return __( 'Database', 'site-internals' );
            case 'Database and support':
                return __( 'Database and support', 'site-internals' );
            case 'Database connection':
                return __( 'Database connection', 'site-internals' );
            case 'Database drop-in present':
                return __( 'Database drop-in present', 'site-internals' );
            case 'Database operation unavailable. No success is assumed.':
                return __( 'Database operation unavailable. No success is assumed.', 'site-internals' );
            case 'Database response':
                return __( 'Database response', 'site-internals' );
            case 'Database server and connection':
                return __( 'Database server and connection', 'site-internals' );
            case 'Database server software version reported by the current connection.':
                return __( 'Database server software version reported by the current connection.', 'site-internals' );
            case 'Database vendor support unverified':
                return __( 'Database vendor support unverified', 'site-internals' );
            case 'Database version':
                return __( 'Database version', 'site-internals' );
            case 'Database version, driver, character set and limits':
                return __( 'Database version, driver, character set and limits', 'site-internals' );
            case 'Days WordPress retains trashed content before permanent deletion under its scheduled cleanup policy.':
                return __( 'Days WordPress retains trashed content before permanent deletion under its scheduled cleanup policy.', 'site-internals' );
            case 'Debug display':
                return __( 'Debug display', 'site-internals' );
            case 'Debug display setting':
                return __( 'Debug display setting', 'site-internals' );
            case 'Debug logging':
                return __( 'Debug logging', 'site-internals' );
            case 'Debug logging setting':
                return __( 'Debug logging setting', 'site-internals' );
            case 'Debug mode':
                return __( 'Debug mode', 'site-internals' );
            case 'Debugging':
                return __( 'Debugging', 'site-internals' );
            case 'Declarations with unverified file size':
                return __( 'Declarations with unverified file size', 'site-internals' );
            case 'Declared PHP minimum':
                return __( 'Declared PHP minimum', 'site-internals' );
            case 'Declared Requires Plugins headers and bounded local slug matching. Unresolved or ambiguous slugs remain unverified; no dependency version or optional integration is inferred. At most 20 issue rows are retained.':
                return __( 'Declared Requires Plugins headers and bounded local slug matching. Unresolved or ambiguous slugs remain unverified; no dependency version or optional integration is inferred. At most 20 issue rows are retained.', 'site-internals' );
            case 'Declared WordPress minimum':
                return __( 'Declared WordPress minimum', 'site-internals' );
            case 'Declared dependency not configured active in required scope':
                return __( 'Declared dependency not configured active in required scope', 'site-internals' );
            case 'Declared dependency not found in complete observed inventory':
                return __( 'Declared dependency not found in complete observed inventory', 'site-internals' );
            case 'Declared dependency references examined':
                return __( 'Declared dependency references examined', 'site-internals' );
            case 'Declared environment type used by WordPress and compatible extensions.':
                return __( 'Declared environment type used by WordPress and compatible extensions.', 'site-internals' );
            case 'Declared environment, such as production, staging, development or local.':
                return __( 'Declared environment, such as production, staging, development or local.', 'site-internals' );
            case 'Declared minimum WordPress and PHP versions in this execution context. Tested up to is an advisory, not a hard maximum.':
                return __( 'Declared minimum WordPress and PHP versions in this execution context. Tested up to is an advisory, not a hard maximum.', 'site-internals' );
            case 'Declared parent':
                return __( 'Declared parent', 'site-internals' );
            case 'Declared parent missing or unverified':
                return __( 'Declared parent missing or unverified', 'site-internals' );
            case 'Declared parent unverified':
                return __( 'Declared parent unverified', 'site-internals' );
            case 'Declared references':
                return __( 'Declared references', 'site-internals' );
            case 'Declared slugs':
                return __( 'Declared slugs', 'site-internals' );
            case 'Declared tested up to':
                return __( 'Declared tested up to', 'site-internals' );
            case 'Declares which types of WordPress development behavior should be enabled.':
                return __( 'Declares which types of WordPress development behavior should be enabled.', 'site-internals' );
            case 'Default':
                return __( 'Default', 'site-internals' );
            case 'Default comment moderation enabled':
                return __( 'Default comment moderation enabled', 'site-internals' );
            case 'Default comment setting for newly published content that supports comments.':
                return __( 'Default comment setting for newly published content that supports comments.', 'site-internals' );
            case 'Default mode':
                return __( 'Default mode', 'site-internals' );
            case 'Default per-account connection limit':
                return __( 'Default per-account connection limit', 'site-internals' );
            case 'Default preferences restored.':
                return __( 'Default preferences restored.', 'site-internals' );
            case 'Default refresh interval':
                return __( 'Default refresh interval', 'site-internals' );
            case 'Default role':
                return __( 'Default role', 'site-internals' );
            case 'Default role elevated':
                return __( 'Default role elevated', 'site-internals' );
            case 'Default role exists':
                return __( 'Default role exists', 'site-internals' );
            case 'Default role exists in observed definitions':
                return __( 'Default role exists in observed definitions', 'site-internals' );
            case 'Default role has selected elevated capabilities':
                return __( 'Default role has selected elevated capabilities', 'site-internals' );
            case 'Default role has selected elevated grants':
                return __( 'Default role has selected elevated grants', 'site-internals' );
            case 'Default set of SQL behavior and validation rules for new sessions. It can differ from the current WordPress connection.':
                return __( 'Default set of SQL behavior and validation rules for new sessions. It can differ from the current WordPress connection.', 'site-internals' );
            case 'Default setting for storing newly created InnoDB tables in their own tablespaces.':
                return __( 'Default setting for storing newly created InnoDB tables in their own tablespaces.', 'site-internals' );
            case 'Default simultaneous connections allowed per database account. Zero means no default limit; account-specific limits can override it.':
                return __( 'Default simultaneous connections allowed per database account. Zero means no default limit; account-specific limits can override it.', 'site-internals' );
            case 'Default storage engine':
                return __( 'Default storage engine', 'site-internals' );
            case 'Default text comparison and sorting rules used when no collation is specified.':
                return __( 'Default text comparison and sorting rules used when no collation is specified.', 'site-internals' );
            case 'Default text encoding for new databases when no character set is explicitly specified.':
                return __( 'Default text encoding for new databases when no character set is explicitly specified.', 'site-internals' );
            case 'Default timeout used by applicable PHP stream socket operations; not a universal HTTP timeout.':
                return __( 'Default timeout used by applicable PHP stream socket operations; not a universal HTTP timeout.', 'site-internals' );
            case 'Defaults: Infrastructure on · PHP display 30 seconds · site collection changed separately':
                return __( 'Defaults: Infrastructure on · PHP display 30 seconds · site collection changed separately', 'site-internals' );
            case 'Deferred: diagnostic busy':
                return __( 'Deferred: diagnostic busy', 'site-internals' );
            case 'Defined authentication constants shorter than 32 bytes':
                return __( 'Defined authentication constants shorter than 32 bytes', 'site-internals' );
            case 'Delete spam comments':
                return __( 'Delete spam comments', 'site-internals' );
            case 'Deletion of the exact owned cache key was not confirmed. Review the cache backend; no flush was attempted.':
                return __( 'Deletion of the exact owned cache key was not confirmed. Review the cache backend; no flush was attempted.', 'site-internals' );
            case 'Dependencies':
                return __( 'Dependencies', 'site-internals' );
            case 'Dependency identity ambiguous':
                return __( 'Dependency identity ambiguous', 'site-internals' );
            case 'Dependency not verified':
                return __( 'Dependency not verified', 'site-internals' );
            case 'Detailed configuration and extension versions':
                return __( 'Detailed configuration and extension versions', 'site-internals' );
            case 'Detailed snapshot timestamp.':
                return __( 'Detailed snapshot timestamp.', 'site-internals' );
            case 'Detailed snapshot · scoped resource attention':
                return __( 'Detailed snapshot · scoped resource attention', 'site-internals' );
            case 'Development':
                return __( 'Development', 'site-internals' );
            case 'Development assets':
                return __( 'Development assets', 'site-internals' );
            case 'Development assets enabled':
                return __( 'Development assets enabled', 'site-internals' );
            case 'Development channel':
                return __( 'Development channel', 'site-internals' );
            case 'Development context reported by WordPress, where supported.':
                return __( 'Development context reported by WordPress, where supported.', 'site-internals' );
            case 'Development core update filter present':
                return __( 'Development core update filter present', 'site-internals' );
            case 'Development mode':
                return __( 'Development mode', 'site-internals' );
            case 'Development update filter':
                return __( 'Development update filter', 'site-internals' );
            case 'Diagnostic area':
                return __( 'Diagnostic area', 'site-internals' );
            case 'Diagnostic connection':
                return __( 'Diagnostic connection', 'site-internals' );
            case 'Diagnostic result':
                return __( 'Diagnostic result', 'site-internals' );
            case 'Diagnostic sample':
                return __( 'Diagnostic sample', 'site-internals' );
            case 'Differ':
                return __( 'Differ', 'site-internals' );
            case 'Difference between the server clock and the native reference available to WordPress; not a new network time test.':
                return __( 'Difference between the server clock and the native reference available to WordPress; not a new network time test.', 'site-internals' );
            case 'Differences from current registered interval':
                return __( 'Differences from current registered interval', 'site-internals' );
            case 'Different collations':
                return __( 'Different collations', 'site-internals' );
            case 'Different hosts can be valid with domain mapping or custom routing.':
                return __( 'Different hosts can be valid with domain mapping or custom routing.', 'site-internals' );
            case 'Different ownership':
                return __( 'Different ownership', 'site-internals' );
            case 'Directories':
                return __( 'Directories', 'site-internals' );
            case 'Directory inventory scope':
                return __( 'Directory inventory scope', 'site-internals' );
            case 'Directory permissions':
                return __( 'Directory permissions', 'site-internals' );
            case 'Directory scope':
                return __( 'Directory scope', 'site-internals' );
            case 'Disable WP-Cron':
                return __( 'Disable WP-Cron', 'site-internals' );
            case 'Disable email digest':
                return __( 'Disable email digest', 'site-internals' );
            case 'Disable schedule':
                return __( 'Disable schedule', 'site-internals' );
            case 'Disabled':
                return __( 'Disabled', 'site-internals' );
            case 'Disabled by constant':
                return __( 'Disabled by constant', 'site-internals' );
            case 'Disabled by constants':
                return __( 'Disabled by constants', 'site-internals' );
            case 'Disabled mode always takes precedence.':
                return __( 'Disabled mode always takes precedence.', 'site-internals' );
            case 'Disables built-in plugin and theme file editors when enabled.':
                return __( 'Disables built-in plugin and theme file editors when enabled.', 'site-internals' );
            case 'Disallows WordPress-managed installation, updating and other applicable file modifications when enabled.':
                return __( 'Disallows WordPress-managed installation, updating and other applicable file modifications when enabled.', 'site-internals' );
            case 'Discovery entries examined':
                return __( 'Discovery entries examined', 'site-internals' );
            case 'Disk I/O':
                return __( 'Disk I/O', 'site-internals' );
            case 'Disk temporary tables / min':
                return __( 'Disk temporary tables / min', 'site-internals' );
            case 'Dismiss':
                return __( 'Dismiss', 'site-internals' );
            case 'Dismissed':
                return __( 'Dismissed', 'site-internals' );
            case 'Display errors':
                return __( 'Display errors', 'site-internals' );
            case 'Display the full secondary table when opening a card.':
                return __( 'Display the full secondary table when opening a card.', 'site-internals' );
            case 'Do not connect to this service.':
                return __( 'Do not connect to this service.', 'site-internals' );
            case 'Document and assets':
                return __( 'Document and assets', 'site-internals' );
            case 'Documentation':
                return __( 'Documentation', 'site-internals' );
            case 'Drop-in present':
                return __( 'Drop-in present', 'site-internals' );
            case 'Drop-ins':
                return __( 'Drop-ins', 'site-internals' );
            case 'Due':
                return __( 'Due', 'site-internals' );
            case 'Due sampled events':
                return __( 'Due sampled events', 'site-internals' );
            case 'Duplicate constants':
                return __( 'Duplicate constants', 'site-internals' );
            case 'Duplicate inode references':
                return __( 'Duplicate inode references', 'site-internals' );
            case 'Duration (ms)':
                return __( 'Duration (ms)', 'site-internals' );
            case 'EPSS %s%%':
                /* translators: %s is formatted text. */
                return __( 'EPSS %s%%', 'site-internals' );
            case 'Each reading shows its own scope. Visible OS, local cgroup and filesystem readings are not verified hosting-account quotas.':
                return __( 'Each reading shows its own scope. Visible OS, local cgroup and filesystem readings are not verified hosting-account quotas.', 'site-internals' );
            case 'Earlier observation':
                return __( 'Earlier observation', 'site-internals' );
            case 'Earlier recorded observation':
                return __( 'Earlier recorded observation', 'site-internals' );
            case 'Earlier usable result, not a new scan':
                return __( 'Earlier usable result, not a new scan', 'site-internals' );
            case 'Effective PHP memory limit':
                return __( 'Effective PHP memory limit', 'site-internals' );
            case 'Effective PHP memory limit: %1$s. WordPress requested limits: %2$s for regular requests and %3$s for administration. These are configuration values, not measured usage or available RAM.':
                /* translators: %1$s is formatted text; %2$s is formatted text; %3$s is formatted text. */
                return __( 'Effective PHP memory limit: %1$s. WordPress requested limits: %2$s for regular requests and %3$s for administration. These are configuration values, not measured usage or available RAM.', 'site-internals' );
            case 'Effective upload-size limit reported by WordPress after applicable constraints.':
                return __( 'Effective upload-size limit reported by WordPress after applicable constraints.', 'site-internals' );
            case 'Elevated':
                return __( 'Elevated', 'site-internals' );
            case 'Elevated members without administrator role':
                return __( 'Elevated members without administrator role', 'site-internals' );
            case 'Eligible recorded observation':
                return __( 'Eligible recorded observation', 'site-internals' );
            case 'Email':
                return __( 'Email', 'site-internals' );
            case 'Empty trashed comments':
                return __( 'Empty trashed comments', 'site-internals' );
            case 'Empty trashed posts':
                return __( 'Empty trashed posts', 'site-internals' );
            case 'Enable by default':
                return __( 'Enable by default', 'site-internals' );
            case 'Enable email digest':
                return __( 'Enable email digest', 'site-internals' );
            case 'Enable live monitoring by default':
                return __( 'Enable live monitoring by default', 'site-internals' );
            case 'Enable live view to see a short trend from actual readings. No history is stored on the server.':
                return __( 'Enable live view to see a short trend from actual readings. No history is stored on the server.', 'site-internals' );
            case 'Enable scheduled diagnostics':
                return __( 'Enable scheduled diagnostics', 'site-internals' );
            case 'Enable service monitoring':
                return __( 'Enable service monitoring', 'site-internals' );
            case 'Enabled':
                return __( 'Enabled', 'site-internals' );
            case 'Enables WordPress debugging behavior, including its PHP error-reporting configuration.':
                return __( 'Enables WordPress debugging behavior, including its PHP error-reporting configuration.', 'site-internals' );
            case 'Enables the alternative WP-Cron triggering mechanism when configured.':
                return __( 'Enables the alternative WP-Cron triggering mechanism when configured.', 'site-internals' );
            case 'Encodes and decodes JSON data used in APIs, editor data and application settings.':
                return __( 'Encodes and decodes JSON data used in APIs, editor data and application settings.', 'site-internals' );
            case 'Encodes and decodes XML-RPC messages for compatible remote procedure calls.':
                return __( 'Encodes and decodes XML-RPC messages for compatible remote procedure calls.', 'site-internals' );
            case 'Engine reported possible corruption. Review host guidance before repair.':
                return __( 'Engine reported possible corruption. Review host guidance before repair.', 'site-internals' );
            case 'Entries changed during observation':
                return __( 'Entries changed during observation', 'site-internals' );
            case 'Entries shown':
                return __( 'Entries shown', 'site-internals' );
            case 'Entry processes':
                return __( 'Entry processes', 'site-internals' );
            case 'Environment':
                return __( 'Environment', 'site-internals' );
            case 'Environment and debugging':
                return __( 'Environment and debugging', 'site-internals' );
            case 'Estimated data and index size':
                return __( 'Estimated data and index size', 'site-internals' );
            case 'Estimated observed core-table size':
                return __( 'Estimated observed core-table size', 'site-internals' );
            case 'Estimated share of logical reads served from memory during the measured interval. No logical reads means not measured.':
                return __( 'Estimated share of logical reads served from memory during the measured interval. No logical reads means not measured.', 'site-internals' );
            case 'Evaluated members with application-password metadata rows':
                return __( 'Evaluated members with application-password metadata rows', 'site-internals' );
            case 'Evaluated members with session metadata rows':
                return __( 'Evaluated members with session metadata rows', 'site-internals' );
            case 'Event inventory':
                return __( 'Event inventory', 'site-internals' );
            case 'Events overdue by over five minutes':
                return __( 'Events overdue by over five minutes', 'site-internals' );
            case 'Evictions':
                return __( 'Evictions', 'site-internals' );
            case 'Exact target IDs':
                return __( 'Exact target IDs', 'site-internals' );
            case 'Exchanges messages between processes through System V message queues.':
                return __( 'Exchanges messages between processes through System V message queues.', 'site-internals' );
            case 'Execution SAPI':
                return __( 'Execution SAPI', 'site-internals' );
            case 'Execution context':
                return __( 'Execution context', 'site-internals' );
            case 'Execution delay (seconds)':
                return __( 'Execution delay (seconds)', 'site-internals' );
            case 'Execution limits':
                return __( 'Execution limits', 'site-internals' );
            case 'Execution not observed within the test window':
                return __( 'Execution not observed within the test window', 'site-internals' );
            case 'Execution time':
                return __( 'Execution time', 'site-internals' );
            case 'Execution-time threshold for slow-query logging, subject to the other logging settings.':
                return __( 'Execution-time threshold for slow-query logging, subject to the other logging settings.', 'site-internals' );
            case 'Existing FPM workers':
                return __( 'Existing FPM workers', 'site-internals' );
            case 'Existing PHP runtime information.':
                return __( 'Existing PHP runtime information.', 'site-internals' );
            case 'Existing cached update metadata only, with a 24-hour freshness window. No refresh or vendor request. Auto-update selections are stored preferences, not effective policy or guaranteed execution.':
                return __( 'Existing cached update metadata only, with a 24-hour freshness window. No refresh or vendor request. Auto-update selections are stored preferences, not effective policy or guaranteed execution.', 'site-internals' );
            case 'Existing configuration detected':
                return __( 'Existing configuration detected', 'site-internals' );
            case 'Existing fixed paths examined':
                return __( 'Existing fixed paths examined', 'site-internals' );
            case 'Existing paths examined':
                return __( 'Existing paths examined', 'site-internals' );
            case 'Existing pool':
                return __( 'Existing pool', 'site-internals' );
            case 'Existing services only':
                return __( 'Existing services only', 'site-internals' );
            case 'Expected core files':
                return __( 'Expected core files', 'site-internals' );
            case 'Expected files':
                return __( 'Expected files', 'site-internals' );
            case 'Expected files processed':
                return __( 'Expected files processed', 'site-internals' );
            case 'Expected files: %d; matching: %d; modified: %d; missing: %d; unverified: %d; unexpected observations: %d.':
                /* translators: %1$d is a numeric count or measurement; %2$d is a numeric count or measurement; %3$d is a numeric count or measurement; %4$d is a numeric count or measurement; %5$d is a numeric count or measurement; %6$d is a numeric count or measurement. */
                return __( 'Expected files: %1$d; matching: %2$d; modified: %3$d; missing: %4$d; unverified: %5$d; unexpected observations: %6$d.', 'site-internals' );
            case 'Expected site core tables':
                return __( 'Expected site core tables', 'site-internals' );
            case 'Expired entries reclaimed by storage operations; not all expirations.':
                return __( 'Expired entries reclaimed by storage operations; not all expirations.', 'site-internals' );
            case 'Expired keys':
                return __( 'Expired keys', 'site-internals' );
            case 'Expired local database timeout/value pairs. External object caches are not touched.':
                return __( 'Expired local database timeout/value pairs. External object caches are not touched.', 'site-internals' );
            case 'Expired timeout markers':
                return __( 'Expired timeout markers', 'site-internals' );
            case 'Expired transient cleanup is unavailable while an external object cache is active.':
                return __( 'Expired transient cleanup is unavailable while an external object cache is active.', 'site-internals' );
            case 'Explanation':
                return __( 'Explanation', 'site-internals' );
            case 'Explicit operation authorization and backup confirmation are required.':
                return __( 'Explicit operation authorization and backup confirmation are required.', 'site-internals' );
            case 'Explicit site opt-in':
                return __( 'Explicit site opt-in', 'site-internals' );
            case 'Expose PHP':
                return __( 'Expose PHP', 'site-internals' );
            case 'Exposes supported POSIX operating-system and process information on Unix-like systems.':
                return __( 'Exposes supported POSIX operating-system and process information on Unix-like systems.', 'site-internals' );
            case 'External HTTP restricted by constant':
                return __( 'External HTTP restricted by constant', 'site-internals' );
            case 'External HTTP restriction':
                return __( 'External HTTP restriction', 'site-internals' );
            case 'External cache':
                return __( 'External cache', 'site-internals' );
            case 'External cache flag':
                return __( 'External cache flag', 'site-internals' );
            case 'External object cache':
                return __( 'External object cache', 'site-internals' );
            case 'External object cache active':
                return __( 'External object cache active', 'site-internals' );
            case 'External object cache active.':
                return __( 'External object cache active.', 'site-internals' );
            case 'External object-cache snapshot':
                return __( 'External object-cache snapshot', 'site-internals' );
            case 'FPM counter delta':
                return __( 'FPM counter delta', 'site-internals' );
            case 'FPM snapshot':
                return __( 'FPM snapshot', 'site-internals' );
            case 'Failed':
                return __( 'Failed', 'site-internals' );
            case 'Failed connections / min':
                return __( 'Failed connections / min', 'site-internals' );
            case 'False means counts are partial and must not be interpreted as totals.':
                return __( 'False means counts are partial and must not be interpreted as totals.', 'site-internals' );
            case 'Fatal error handler present':
                return __( 'Fatal error handler present', 'site-internals' );
            case 'Fatal-error handler':
                return __( 'Fatal-error handler', 'site-internals' );
            case 'Faults':
                return __( 'Faults', 'site-internals' );
            case 'Features that the active theme declares support for through WordPress.':
                return __( 'Features that the active theme declares support for through WordPress.', 'site-internals' );
            case 'Fields shown':
                return __( 'Fields shown', 'site-internals' );
            case 'File caches':
                return __( 'File caches', 'site-internals' );
            case 'File editor disabled by constants':
                return __( 'File editor disabled by constants', 'site-internals' );
            case 'File editor policy':
                return __( 'File editor policy', 'site-internals' );
            case 'File inventory':
                return __( 'File inventory', 'site-internals' );
            case 'File modification restriction':
                return __( 'File modification restriction', 'site-internals' );
            case 'File modifications':
                return __( 'File modifications', 'site-internals' );
            case 'File modifications disabled by constant':
                return __( 'File modifications disabled by constant', 'site-internals' );
            case 'File sizes are on disk, not compressed transfer sizes. Inline sizes are parsed text. Request time is not browser load time. WordPress dependency graphs, dynamic imports, runtime execution and unused code cannot be verified from HTML.':
                return __( 'File sizes are on disk, not compressed transfer sizes. Inline sizes are parsed text. Request time is not browser load time. WordPress dependency graphs, dynamic imports, runtime execution and unused code cannot be verified from HTML.', 'site-internals' );
            case 'Files matching checksums':
                return __( 'Files matching checksums', 'site-internals' );
            case 'Files not verified':
                return __( 'Files not verified', 'site-internals' );
            case 'Files with SHA-256 based fingerprints':
                return __( 'Files with SHA-256 based fingerprints', 'site-internals' );
            case 'Files with different checksums':
                return __( 'Files with different checksums', 'site-internals' );
            case 'Filesystem':
                return __( 'Filesystem', 'site-internals' );
            case 'Filesystem capacity':
                return __( 'Filesystem capacity', 'site-internals' );
            case 'Filesystem capacity is not the storage allowance in your hosting plan.':
                return __( 'Filesystem capacity is not the storage allowance in your hosting plan.', 'site-internals' );
            case 'Filesystem capacity unavailable':
                return __( 'Filesystem capacity unavailable', 'site-internals' );
            case 'Filesystem directory containing WordPress content, plugins, themes and other site-specific files.':
                return __( 'Filesystem directory containing WordPress content, plugins, themes and other site-specific files.', 'site-internals' );
            case 'Filesystem directory containing conventional WordPress plugins.':
                return __( 'Filesystem directory containing conventional WordPress plugins.', 'site-internals' );
            case 'Filesystem directory for automatically loaded must-use plugins.':
                return __( 'Filesystem directory for automatically loaded must-use plugins.', 'site-internals' );
            case 'Filesystem directory of the theme currently selected for this site.':
                return __( 'Filesystem directory of the theme currently selected for this site.', 'site-internals' );
            case 'Filesystem inode count':
                return __( 'Filesystem inode count', 'site-internals' );
            case 'Filesystem inode utilization':
                return __( 'Filesystem inode utilization', 'site-internals' );
            case 'Filter presence is not evidence that unauthenticated access is blocked or allowed.':
                return __( 'Filter presence is not evidence that unauthenticated access is blocked or allowed.', 'site-internals' );
            case 'Filter presence only; no account-specific password availability test.':
                return __( 'Filter presence only; no account-specific password availability test.', 'site-internals' );
            case 'Filter presence only; no application passwords are tested.':
                return __( 'Filter presence only; no application passwords are tested.', 'site-internals' );
            case 'Filter recorded detail':
                return __( 'Filter recorded detail', 'site-internals' );
            case 'First run in site timezone (optional)':
                return __( 'First run in site timezone (optional)', 'site-internals' );
            case 'Fixed behaviour, not extra settings.':
                return __( 'Fixed behaviour, not extra settings.', 'site-internals' );
            case 'Fixed observations only. Password strength, effective cookie lifetime, endpoints and runtime enforcement are not verified.':
                return __( 'Fixed observations only. Password strength, effective cookie lifetime, endpoints and runtime enforcement are not verified.', 'site-internals' );
            case 'Fixed paths not observed':
                return __( 'Fixed paths not observed', 'site-internals' );
            case 'For combined results, both sources must return usable responses. NVD timestamps describe response generation, not the freshness of the underlying database.':
                return __( 'For combined results, both sources must return usable responses. NVD timestamps describe response generation, not the freshness of the underlying database.', 'site-internals' );
            case 'For multiple components enable JavaScript. Individual Check buttons also work without JavaScript.':
                return __( 'For multiple components enable JavaScript. Individual Check buttons also work without JavaScript.', 'site-internals' );
            case 'Forced HTTPS for administration':
                return __( 'Forced HTTPS for administration', 'site-internals' );
            case 'Forced admin HTTPS':
                return __( 'Forced admin HTTPS', 'site-internals' );
            case 'Found %1$d expired database timeout markers among %2$d recent option rows. A marker does not prove a corresponding value exists or that deletion is safe. External-cache and network transients are not inspected. No cleanup was performed.':
                /* translators: %1$d is a numeric count or measurement; %2$d is a numeric count or measurement. */
                return __( 'Found %1$d expired database timeout markers among %2$d recent option rows. A marker does not prove a corresponding value exists or that deletion is safe. External-cache and network transients are not inspected. No cleanup was performed.', 'site-internals' );
            case 'Found %1$d revision rows among %2$d recent post rows, including autosaves. If the sample limit was reached, this is not a site-wide count. Revisions support recovery; no deletion is recommended solely from this count.':
                /* translators: %1$d is a numeric count or measurement; %2$d is a numeric count or measurement. */
                return __( 'Found %1$d revision rows among %2$d recent post rows, including autosaves. If the sample limit was reached, this is not a site-wide count. Revisions support recovery; no deletion is recommended solely from this count.', 'site-internals' );
            case 'Free memory':
                return __( 'Free memory', 'site-internals' );
            case 'Fresh official version response available':
                return __( 'Fresh official version response available', 'site-internals' );
            case 'Fresh version response':
                return __( 'Fresh version response', 'site-internals' );
            case 'Front page':
                return __( 'Front page', 'site-internals' );
            case 'Front page assigned':
                return __( 'Front page assigned', 'site-internals' );
            case 'Frontend':
                return __( 'Frontend', 'site-internals' );
            case 'Future adapter':
                return __( 'Future adapter', 'site-internals' );
            case 'Future timestamp; clock or lock anomaly':
                return __( 'Future timestamp; clock or lock anomaly', 'site-internals' );
            case 'Gaps, not zero':
                return __( 'Gaps, not zero', 'site-internals' );
            case 'Generates and manipulates universally unique identifiers.':
                return __( 'Generates and manipulates universally unique identifiers.', 'site-internals' );
            case 'Get commands':
                return __( 'Get commands', 'site-internals' );
            case 'Ghostscript version reported by the media collector, relevant to some document previews.':
                return __( 'Ghostscript version reported by the media collector, relevant to some document previews.', 'site-internals' );
            case 'Global SQL mode':
                return __( 'Global SQL mode', 'site-internals' );
            case 'Global application-password availability filter':
                return __( 'Global application-password availability filter', 'site-internals' );
            case 'Good':
                return __( 'Good', 'site-internals' );
            case 'Group-writable observed paths':
                return __( 'Group-writable observed paths', 'site-internals' );
            case 'HTML parsing is unavailable or failed.':
                return __( 'HTML parsing is unavailable or failed.', 'site-internals' );
            case 'HTML response size':
                return __( 'HTML response size', 'site-internals' );
            case 'HTTP protocol version reported for the current request, which may reflect a proxy-to-server connection.':
                return __( 'HTTP protocol version reported for the current request, which may reflect a proxy-to-server connection.', 'site-internals' );
            case 'HTTP requests observed':
                return __( 'HTTP requests observed', 'site-internals' );
            case 'HTTP response intercepted':
                return __( 'HTTP response intercepted', 'site-internals' );
            case 'HTTP-only cookie':
                return __( 'HTTP-only cookie', 'site-internals' );
            case 'HTTPS':
                return __( 'HTTPS', 'site-internals' );
            case 'Handler':
                return __( 'Handler', 'site-internals' );
            case 'Handles dates, time zones, intervals and formatted timestamps.':
                return __( 'Handles dates, time zones, intervals and formatted timestamps.', 'site-internals' );
            case 'Hash restarts':
                return __( 'Hash restarts', 'site-internals' );
            case 'Healthy':
                return __( 'Healthy', 'site-internals' );
            case 'Hidden tab':
                return __( 'Hidden tab', 'site-internals' );
            case 'High CVSS advisories':
                return __( 'High CVSS advisories', 'site-internals' );
            case 'Higher memory limit WordPress may request for administrative and other intensive tasks.':
                return __( 'Higher memory limit WordPress may request for administrative and other intensive tasks.', 'site-internals' );
            case 'Historical collection':
                return __( 'Historical collection', 'site-internals' );
            case 'Hit ratio':
                return __( 'Hit ratio', 'site-internals' );
            case 'Hits divided by hits plus misses; no requests means unavailable.':
                return __( 'Hits divided by hits plus misses; no requests means unavailable.', 'site-internals' );
            case 'Host':
                return __( 'Host', 'site-internals' );
            case 'Host / container':
                return __( 'Host / container', 'site-internals' );
            case 'Host / container / filesystem scope, not a hosting-account quota.':
                return __( 'Host / container / filesystem scope, not a hosting-account quota.', 'site-internals' );
            case 'Host names match':
                return __( 'Host names match', 'site-internals' );
            case 'Host-dependent':
                return __( 'Host-dependent', 'site-internals' );
            case 'Hosting Handbook':
                return __( 'Hosting Handbook', 'site-internals' );
            case 'Hosting account':
                return __( 'Hosting account', 'site-internals' );
            case 'Hosting account quotas':
                return __( 'Hosting account quotas', 'site-internals' );
            case 'Hosting account · not collected':
                return __( 'Hosting account · not collected', 'site-internals' );
            case 'Hosting environment':
                return __( 'Hosting environment', 'site-internals' );
            case 'Hosting limits':
                return __( 'Hosting limits', 'site-internals' );
            case 'Hours':
                return __( 'Hours', 'site-internals' );
            case 'How long the server waits for activity on a non-interactive connection before closing it. Existing sessions can have different values.':
                return __( 'How long the server waits for activity on a non-interactive connection before closing it. Existing sessions can have different values.', 'site-internals' );
            case 'How long the server waits for additional data from a client during a read.':
                return __( 'How long the server waits for additional data from a client during a read.', 'site-internals' );
            case 'How long the server waits when sending data to a client.':
                return __( 'How long the server waits when sending data to a client.', 'site-internals' );
            case 'I authorize daily digests to my current account: %s':
                /* translators: %s is formatted text. */
                return __( 'I authorize daily digests to my current account: %s', 'site-internals' );
            case 'I authorize public advisory lookup for the selected components.':
                return __( 'I authorize public advisory lookup for the selected components.', 'site-internals' );
            case 'I authorize this exact previewed operation and understand it may be irreversible.':
                return __( 'I authorize this exact previewed operation and understand it may be irreversible.', 'site-internals' );
            case 'I have a current restorable backup, a quiet maintenance window and sufficient disk space.':
                return __( 'I have a current restorable backup, a quiet maintenance window and sufficient disk space.', 'site-internals' );
            case 'INFO ':
                return __( 'INFO ', 'site-internals' );
            case 'IOPS':
                return __( 'IOPS', 'site-internals' );
            case 'Identifies file formats and MIME types from file content, useful for validating uploads.':
                return __( 'Identifies file formats and MIME types from file content, useful for validating uploads.', 'site-internals' );
            case 'Identify existing cache technology, integration and observable metrics.':
                return __( 'Identify existing cache technology, integration and observable metrics.', 'site-internals' );
            case 'Idle connection timeout':
                return __( 'Idle connection timeout', 'site-internals' );
            case 'Idle timeout used for new interactive client connections.':
                return __( 'Idle timeout used for new interactive client connections.', 'site-internals' );
            case 'Image and upload support':
                return __( 'Image and upload support', 'site-internals' );
            case 'Image editor':
                return __( 'Image editor', 'site-internals' );
            case 'Image editor implementation selected by WordPress for image operations.':
                return __( 'Image editor implementation selected by WordPress for image operations.', 'site-internals' );
            case 'Image format conversions reported as configured by WordPress.':
                return __( 'Image format conversions reported as configured by WordPress.', 'site-internals' );
            case 'Image formats reported as supported by GD.':
                return __( 'Image formats reported as supported by GD.', 'site-internals' );
            case 'Image processing and upload support':
                return __( 'Image processing and upload support', 'site-internals' );
            case 'ImageMagick or Imagick version reported by WordPress for the current runtime.':
                return __( 'ImageMagick or Imagick version reported by WordPress for the current runtime.', 'site-internals' );
            case 'Imagick':
                return __( 'Imagick', 'site-internals' );
            case 'Imunify360 Proactive Defense module, designed to detect or block malicious PHP execution according to its configuration. Loading it does not verify active protection.':
                return __( 'Imunify360 Proactive Defense module, designed to detect or block malicious PHP execution according to its configuration. Loading it does not verify active protection.', 'site-internals' );
            case 'In progress':
                return __( 'In progress', 'site-internals' );
            case 'In use':
                return __( 'In use', 'site-internals' );
            case 'In-memory resize could not be verified. Review native editor support.':
                return __( 'In-memory resize could not be verified. Review native editor support.', 'site-internals' );
            case 'Inactive':
                return __( 'Inactive', 'site-internals' );
            case 'Inactive components':
                return __( 'Inactive components', 'site-internals' );
            case 'Inactive declared dependencies':
                return __( 'Inactive declared dependencies', 'site-internals' );
            case 'Inactive plugins':
                return __( 'Inactive plugins', 'site-internals' );
            case 'Inactive themes':
                return __( 'Inactive themes', 'site-internals' );
            case 'Includes autosaves; sampled rows, not a global count.':
                return __( 'Includes autosaves; sampled rows, not a global count.', 'site-internals' );
            case 'Includes local query overhead, not connection establishment or a workload benchmark.':
                return __( 'Includes local query overhead, not connection establishment or a workload benchmark.', 'site-internals' );
            case 'Incomplete evidence':
                return __( 'Incomplete evidence', 'site-internals' );
            case 'Incomplete or limited detail. The recorded rows are not a complete installation inventory.':
                return __( 'Incomplete or limited detail. The recorded rows are not a complete installation inventory.', 'site-internals' );
            case 'Incomplete or stale':
                return __( 'Incomplete or stale', 'site-internals' );
            case 'Incomplete or unsupported comparison evidence':
                return __( 'Incomplete or unsupported comparison evidence', 'site-internals' );
            case 'Independent diagnostic connection, not proof of the active WordPress backend.':
                return __( 'Independent diagnostic connection, not proof of the active WordPress backend.', 'site-internals' );
            case 'Information':
                return __( 'Information', 'site-internals' );
            case 'Information display':
                return __( 'Information display', 'site-internals' );
            case 'Information structure':
                return __( 'Information structure', 'site-internals' );
            case 'Infrastructure':
                return __( 'Infrastructure', 'site-internals' );
            case 'Infrastructure information is restricted':
                return __( 'Infrastructure information is restricted', 'site-internals' );
            case 'Infrastructure pauses when hidden. PHP display refresh suspends; passive collection remains independent.':
                return __( 'Infrastructure pauses when hidden. PHP display refresh suspends; passive collection remains independent.', 'site-internals' );
            case 'Infrastructure settings are restricted':
                return __( 'Infrastructure settings are restricted', 'site-internals' );
            case 'Infrastructure trends':
                return __( 'Infrastructure trends', 'site-internals' );
            case 'Infrastructure → OPcache':
                return __( 'Infrastructure → OPcache', 'site-internals' );
            case 'Inline content in inspected declarations':
                return __( 'Inline content in inspected declarations', 'site-internals' );
            case 'InnoDB buffer pool':
                return __( 'InnoDB buffer pool', 'site-internals' );
            case 'InnoDB log buffer':
                return __( 'InnoDB log buffer', 'site-internals' );
            case 'InnoDB page size':
                return __( 'InnoDB page size', 'site-internals' );
            case 'InnoDB read rate':
                return __( 'InnoDB read rate', 'site-internals' );
            case 'InnoDB row lock waits present at observation time. Sustained waits may delay transactions.':
                return __( 'InnoDB row lock waits present at observation time. Sustained waits may delay transactions.', 'site-internals' );
            case 'InnoDB write rate':
                return __( 'InnoDB write rate', 'site-internals' );
            case 'Inode usage and limits':
                return __( 'Inode usage and limits', 'site-internals' );
            case 'Inspect newest options':
                return __( 'Inspect newest options', 'site-internals' );
            case 'Inspect next window':
                return __( 'Inspect next window', 'site-internals' );
            case 'Inspect unverified or external resources in browser developer tools before drawing size or performance conclusions.':
                return __( 'Inspect unverified or external resources in browser developer tools before drawing size or performance conclusions.', 'site-internals' );
            case 'Inspected %1$d recent option rows. Autoload payload in these rows: %2$s; largest observed option: %3$s. These are stored byte measurements, not PHP memory usage. If the sample limit was reached, totals may be incomplete. Review large settings without deleting them blindly.':
                /* translators: %1$d is a numeric count or measurement; %2$s is formatted text; %3$s is formatted text. */
                return __( 'Inspected %1$d recent option rows. Autoload payload in these rows: %2$s; largest observed option: %3$s. These are stored byte measurements, not PHP memory usage. If the sample limit was reached, totals may be incomplete. Review large settings without deleting them blindly.', 'site-internals' );
            case 'Inspected declarations':
                return __( 'Inspected declarations', 'site-internals' );
            case 'Inspected options':
                return __( 'Inspected options', 'site-internals' );
            case 'Inspection':
                return __( 'Inspection', 'site-internals' );
            case 'Inspection only':
                return __( 'Inspection only', 'site-internals' );
            case 'Inspects PHP classes, functions, methods and their declarations at runtime.':
                return __( 'Inspects PHP classes, functions, methods and their declarations at runtime.', 'site-internals' );
            case 'Installation':
                return __( 'Installation', 'site-internals' );
            case 'Installation URL has valid HTTP(S) structure':
                return __( 'Installation URL has valid HTTP(S) structure', 'site-internals' );
            case 'Installation URL structure':
                return __( 'Installation URL structure', 'site-internals' );
            case 'Installation directories and access permissions':
                return __( 'Installation directories and access permissions', 'site-internals' );
            case 'Installation root present':
                return __( 'Installation root present', 'site-internals' );
            case 'Installation type':
                return __( 'Installation type', 'site-internals' );
            case 'Installation, site addresses and core settings':
                return __( 'Installation, site addresses and core settings', 'site-internals' );
            case 'Installed WordPress core version. Used when evaluating compatibility and updates.':
                return __( 'Installed WordPress core version. Used when evaluating compatibility and updates.', 'site-internals' );
            case 'Installed parent theme version and available update information reported by WordPress.':
                return __( 'Installed parent theme version and available update information reported by WordPress.', 'site-internals' );
            case 'Installed regular plugin headers and current-site/network activation references. Active configuration is not proof of execution; inactive is not proof of disuse.':
                return __( 'Installed regular plugin headers and current-site/network activation references. Active configuration is not proof of execution; inactive is not proof of disuse.', 'site-internals' );
            case 'Installed runtime':
                return __( 'Installed runtime', 'site-internals' );
            case 'Installed theme headers, current stylesheet/template and observed block-template metadata. Shared or missing roots may prevent a complete observation.':
                return __( 'Installed theme headers, current stylesheet/template and observed block-template metadata. Shared or missing roots may prevent a complete observation.', 'site-internals' );
            case 'Installed theme that is not selected for this site. No matched local description is available.':
                return __( 'Installed theme that is not selected for this site. No matched local description is available.', 'site-internals' );
            case 'Installed theme version and any update information reported by WordPress.':
                return __( 'Installed theme version and any update information reported by WordPress.', 'site-internals' );
            case 'Installed versions':
                return __( 'Installed versions', 'site-internals' );
            case 'Instance connections, including other workloads and possibly this monitor.':
                return __( 'Instance connections, including other workloads and possibly this monitor.', 'site-internals' );
            case 'Instance statistics may include other workloads. No caching engine, cache flushing, service configuration or installation.':
                return __( 'Instance statistics may include other workloads. No caching engine, cache flushing, service configuration or installation.', 'site-internals' );
            case 'Instantaneous reported commands per second.':
                return __( 'Instantaneous reported commands per second.', 'site-internals' );
            case 'Integration and connectivity':
                return __( 'Integration and connectivity', 'site-internals' );
            case 'Integration and externally observed cache behavior require separate evidence.':
                return __( 'Integration and externally observed cache behavior require separate evidence.', 'site-internals' );
            case 'Integration flags':
                return __( 'Integration flags', 'site-internals' );
            case 'Integration preferences apply to this site, not just this administrator.':
                return __( 'Integration preferences apply to this site, not just this administrator.', 'site-internals' );
            case 'Integrations':
                return __( 'Integrations', 'site-internals' );
            case 'Interactive connection timeout':
                return __( 'Interactive connection timeout', 'site-internals' );
            case 'Internal function tests':
                return __( 'Internal function tests', 'site-internals' );
            case 'Internal temporary table limit':
                return __( 'Internal temporary table limit', 'site-internals' );
            case 'Interrupted / outcome unconfirmed':
                return __( 'Interrupted / outcome unconfirmed', 'site-internals' );
            case 'Interval (hours, 1–168)':
                return __( 'Interval (hours, 1–168)', 'site-internals' );
            case 'Interval between source-file timestamp checks when validation is enabled.':
                return __( 'Interval between source-file timestamp checks when validation is enabled.', 'site-internals' );
            case 'Interval in seconds used for WordPress autosaves.':
                return __( 'Interval in seconds used for WordPress autosaves.', 'site-internals' );
            case 'Invalid':
                return __( 'Invalid', 'site-internals' );
            case 'Invalid maintenance selection.':
                return __( 'Invalid maintenance selection.', 'site-internals' );
            case 'Invalid or missing recurring intervals':
                return __( 'Invalid or missing recurring intervals', 'site-internals' );
            case 'Invalid request.':
                return __( 'Invalid request.', 'site-internals' );
            case 'Inventory':
                return __( 'Inventory', 'site-internals' );
            case 'Inventory complete':
                return __( 'Inventory complete', 'site-internals' );
            case 'Inventory entries visited':
                return __( 'Inventory entries visited', 'site-internals' );
            case 'Inventory observations, not proof of malicious code. Root custom files may be legitimate.':
                return __( 'Inventory observations, not proof of malicious code. Root custom files may be legitimate.', 'site-internals' );
            case 'Isolated Cron execution test':
                return __( 'Isolated Cron execution test', 'site-internals' );
            case 'Isolated media processing test':
                return __( 'Isolated media processing test', 'site-internals' );
            case 'Isolated object cache test':
                return __( 'Isolated object cache test', 'site-internals' );
            case 'Items':
                return __( 'Items', 'site-internals' );
            case 'JIT active':
                return __( 'JIT active', 'site-internals' );
            case 'JIT enabled':
                return __( 'JIT enabled', 'site-internals' );
            case 'JSON round-trip':
                return __( 'JSON round-trip', 'site-internals' );
            case 'Join buffer':
                return __( 'Join buffer', 'site-internals' );
            case 'Keep revisions':
                return __( 'Keep revisions', 'site-internals' );
            case 'Keep unavailable readings behind a secondary disclosure.':
                return __( 'Keep unavailable readings behind a secondary disclosure.', 'site-internals' );
            case 'Kernel-reported elapsed time, not website uptime.':
                return __( 'Kernel-reported elapsed time, not website uptime.', 'site-internals' );
            case 'Keys':
                return __( 'Keys', 'site-internals' );
            case 'Keys with expiry':
                return __( 'Keys with expiry', 'site-internals' );
            case 'Keyspace':
                return __( 'Keyspace', 'site-internals' );
            case 'Known':
                return __( 'Known', 'site-internals' );
            case 'Known active plugin identities are clues, not a verified cache backend.':
                return __( 'Known active plugin identities are clues, not a verified cache backend.', 'site-internals' );
            case 'Known advisories':
                return __( 'Known advisories', 'site-internals' );
            case 'Language used by the current user in the WordPress administration interface.':
                return __( 'Language used by the current user in the WordPress administration interface.', 'site-internals' );
            case 'Language used by the website for default WordPress translations.':
                return __( 'Language used by the website for default WordPress translations.', 'site-internals' );
            case 'Largest sampled autoloaded option':
                return __( 'Largest sampled autoloaded option', 'site-internals' );
            case 'Largest sampled option':
                return __( 'Largest sampled option', 'site-internals' );
            case 'Last 24 hours':
                return __( 'Last 24 hours', 'site-internals' );
            case 'Last 30 days':
                return __( 'Last 30 days', 'site-internals' );
            case 'Last 7 days':
                return __( 'Last 7 days', 'site-internals' );
            case 'Last Quick check: %s · %d / %d recorded · %d unavailable · %s':
                /* translators: %1$s is formatted text; %2$d is a numeric count or measurement; %3$d is a numeric count or measurement; %4$d is a numeric count or measurement; %5$s is formatted text. */
                return __( 'Last Quick check: %1$s · %2$d / %3$d recorded · %4$d unavailable · %5$s', 'site-internals' );
            case 'Last finished':
                return __( 'Last finished', 'site-internals' );
            case 'Last manual survey:':
                return __( 'Last manual survey:', 'site-internals' );
            case 'Last manual survey; a bounded file count is not an authoritative inode quota.':
                return __( 'Last manual survey; a bounded file count is not an authoritative inode quota.', 'site-internals' );
            case 'Last observation in this admin session only. Open Infrastructure to measure; no sampling starts here.':
                return __( 'Last observation in this admin session only. Open Infrastructure to measure; no sampling starts here.', 'site-internals' );
            case 'Last recorded outcome':
                return __( 'Last recorded outcome', 'site-internals' );
            case 'Last retained usable detail':
                return __( 'Last retained usable detail', 'site-internals' );
            case 'Last retained usable detail (not a new result)':
                return __( 'Last retained usable detail (not a new result)', 'site-internals' );
            case 'Last retained usable observation (not a new result)':
                return __( 'Last retained usable observation (not a new result)', 'site-internals' );
            case 'Last started':
                return __( 'Last started', 'site-internals' );
            case 'Last submission attempt':
                return __( 'Last submission attempt', 'site-internals' );
            case 'Last usable local result':
                return __( 'Last usable local result', 'site-internals' );
            case 'Later observation':
                return __( 'Later observation', 'site-internals' );
            case 'Later recorded observation':
                return __( 'Later recorded observation', 'site-internals' );
            case 'Latest finding':
                return __( 'Latest finding', 'site-internals' );
            case 'Latest findings':
                return __( 'Latest findings', 'site-internals' );
            case 'Latest incomplete scheduled attempt':
                return __( 'Latest incomplete scheduled attempt', 'site-internals' );
            case 'Latest recorded summary':
                return __( 'Latest recorded summary', 'site-internals' );
            case 'Latest report':
                return __( 'Latest report', 'site-internals' );
            case 'Latest retained scheduled evidence':
                return __( 'Latest retained scheduled evidence', 'site-internals' );
            case 'Latest selected observation':
                return __( 'Latest selected observation', 'site-internals' );
            case 'Layout and availability':
                return __( 'Layout and availability', 'site-internals' );
            case 'Leave empty to start after the interval. Saving an enabled profile authorizes a new schedule. Ambiguous daylight-saving times are rejected.':
                return __( 'Leave empty to start after the interval. Saving an enabled profile authorizes a new schedule. Ambiguous daylight-saving times are rejected.', 'site-internals' );
            case 'Legacy / unclassified':
                return __( 'Legacy / unclassified', 'site-internals' );
            case 'Legacy INFO fallback':
                return __( 'Legacy INFO fallback', 'site-internals' );
            case 'Legacy PHP opcode and variable caching extension. Its presence does not establish compatibility with the current runtime.':
                return __( 'Legacy PHP opcode and variable caching extension. Its presence does not establish compatibility with the current runtime.', 'site-internals' );
            case 'Legacy checks · ':
                return __( 'Legacy checks · ', 'site-internals' );
            case 'Legacy query cache mode':
                return __( 'Legacy query cache mode', 'site-internals' );
            case 'Legacy query cache size':
                return __( 'Legacy query cache size', 'site-internals' );
            case 'Length indicator for explicitly defined values only, not a strength or entropy test. Values are not retained.':
                return __( 'Length indicator for explicitly defined values only, not a strength or entropy test. Values are not retained.', 'site-internals' );
            case 'Lifecycle / compatibility observation':
                return __( 'Lifecycle / compatibility observation', 'site-internals' );
            case 'Lifetime of cached resolved filesystem paths in seconds.':
                return __( 'Lifetime of cached resolved filesystem paths in seconds.', 'site-internals' );
            case 'Lifetime of the PHP session cookie; zero generally means until the browser session ends.':
                return __( 'Lifetime of the PHP session cookie; zero generally means until the browser session ends.', 'site-internals' );
            case 'Limit minus reported memory, clamped to zero. Not OS free memory or guaranteed writable bytes.':
                return __( 'Limit minus reported memory, clamped to zero. Not OS free memory or guaranteed writable bytes.', 'site-internals' );
            case 'Limited profile only. Active connectivity, vulnerability, integrity, cache and media tests remain manual.':
                return __( 'Limited profile only. Active connectivity, vulnerability, integrity, cache and media tests remain manual.', 'site-internals' );
            case 'List':
                return __( 'List', 'site-internals' );
            case 'Live compute gauges · disk from detailed snapshot':
                return __( 'Live compute gauges · disk from detailed snapshot', 'site-internals' );
            case 'Live compute gauges · other values from detailed snapshot':
                return __( 'Live compute gauges · other values from detailed snapshot', 'site-internals' );
            case 'Live compute sample:':
                return __( 'Live compute sample:', 'site-internals' );
            case 'Live sampling':
                return __( 'Live sampling', 'site-internals' );
            case 'Live view':
                return __( 'Live view', 'site-internals' );
            case 'Live view enabled by default':
                return __( 'Live view enabled by default', 'site-internals' );
            case 'Live view never repeats directory surveys.':
                return __( 'Live view never repeats directory surveys.', 'site-internals' );
            case 'Load average':
                return __( 'Load average', 'site-internals' );
            case 'Loaded':
                return __( 'Loaded', 'site-internals' );
            case 'Loaded PHP extensions':
                return __( 'Loaded PHP extensions', 'site-internals' );
            case 'Loaded in this PHP request. Some extensions are optional or have alternatives.':
                return __( 'Loaded in this PHP request. Some extensions are optional or have alternatives.', 'site-internals' );
            case 'Loaded in this PHP runtime; its purpose is not covered by the bundled reference. Consult your hosting provider or the extension developer.':
                return __( 'Loaded in this PHP runtime; its purpose is not covered by the bundled reference. Consult your hosting provider or the extension developer.', 'site-internals' );
            case 'Loading attributes':
                return __( 'Loading attributes', 'site-internals' );
            case 'Local':
                return __( 'Local', 'site-internals' );
            case 'Local CPU quota':
                return __( 'Local CPU quota', 'site-internals' );
            case 'Local OS and cgroup measurements; provider account limits are not collected.':
                return __( 'Local OS and cgroup measurements; provider account limits are not collected.', 'site-internals' );
            case 'Local configuration snapshot':
                return __( 'Local configuration snapshot', 'site-internals' );
            case 'Local functional tests':
                return __( 'Local functional tests', 'site-internals' );
            case 'Local inbox':
                return __( 'Local inbox', 'site-internals' );
            case 'Lock age (seconds)':
                return __( 'Lock age (seconds)', 'site-internals' );
            case 'Lock observation source':
                return __( 'Lock observation source', 'site-internals' );
            case 'Lock observed; timeout not verified':
                return __( 'Lock observed; timeout not verified', 'site-internals' );
            case 'Lock timeout (seconds)':
                return __( 'Lock timeout (seconds)', 'site-internals' );
            case 'Log errors':
                return __( 'Log errors', 'site-internals' );
            case 'Logical CPUs':
                return __( 'Logical CPUs', 'site-internals' );
            case 'Logical file sizes only, not allocated disk blocks. No symlink traversal, file contents, or account-wide inode claims. Database storage is available separately in Database diagnostics. The survey is not repeated by live refresh.':
                return __( 'Logical file sizes only, not allocated disk blocks. No symlink traversal, file contents, or account-wide inode claims. Database storage is available separately in Database diagnostics. The survey is not repeated by live refresh.', 'site-internals' );
            case 'Logical processors visible to the runtime; not an account quota.':
                return __( 'Logical processors visible to the runtime; not an account quota.', 'site-internals' );
            case 'Logical size':
                return __( 'Logical size', 'site-internals' );
            case 'Loopback':
                return __( 'Loopback', 'site-internals' );
            case 'Low CVSS advisories':
                return __( 'Low CVSS advisories', 'site-internals' );
            case 'MEMORY table limit':
                return __( 'MEMORY table limit', 'site-internals' );
            case 'Maintains PHP session state across requests, commonly through a session cookie and server-side storage.':
                return __( 'Maintains PHP session state across requests, commonly through a session cookie and server-side storage.', 'site-internals' );
            case 'Maintenance':
                return __( 'Maintenance', 'site-internals' );
            case 'Maintenance drop-in present':
                return __( 'Maintenance drop-in present', 'site-internals' );
            case 'Maintenance file modification age':
                return __( 'Maintenance file modification age', 'site-internals' );
            case 'Maintenance is restricted or this database configuration is unsupported.':
                return __( 'Maintenance is restricted or this database configuration is unsupported.', 'site-internals' );
            case 'Maintenance marker present':
                return __( 'Maintenance marker present', 'site-internals' );
            case 'Maintenance state':
                return __( 'Maintenance state', 'site-internals' );
            case 'Major core update filter present':
                return __( 'Major core update filter present', 'site-internals' );
            case 'Major update filter':
                return __( 'Major update filter', 'site-internals' );
            case 'Malformed advisory records':
                return __( 'Malformed advisory records', 'site-internals' );
            case 'Malformed, oversized or duplicate capability records remain unverified.':
                return __( 'Malformed, oversized or duplicate capability records remain unverified.', 'site-internals' );
            case 'Manifest entries outside core scope':
                return __( 'Manifest entries outside core scope', 'site-internals' );
            case 'Manual WP-CLI':
                return __( 'Manual WP-CLI', 'site-internals' );
            case 'Manual connection':
                return __( 'Manual connection', 'site-internals' );
            case 'Manual endpoints are defined by the site operator, not browser-submitted addresses.':
                return __( 'Manual endpoints are defined by the site operator, not browser-submitted addresses.', 'site-internals' );
            case 'Manual only':
                return __( 'Manual only', 'site-internals' );
            case 'Manual refresh available':
                return __( 'Manual refresh available', 'site-internals' );
            case 'Manual restarts':
                return __( 'Manual restarts', 'site-internals' );
            case 'Manual web':
                return __( 'Manual web', 'site-internals' );
            case 'MariaDB community maintenance':
                return __( 'MariaDB community maintenance', 'site-internals' );
            case 'MariaDB identification':
                return __( 'MariaDB identification', 'site-internals' );
            case 'MariaDB maintenance':
                return __( 'MariaDB maintenance', 'site-internals' );
            case 'MariaDB reported':
                return __( 'MariaDB reported', 'site-internals' );
            case 'Mark read':
                return __( 'Mark read', 'site-internals' );
            case 'Markup ID':
                return __( 'Markup ID', 'site-internals' );
            case 'Match':
                return __( 'Match', 'site-internals' );
            case 'Matches and transforms text using Perl-compatible regular expressions.':
                return __( 'Matches and transforms text using Perl-compatible regular expressions.', 'site-internals' );
            case 'Matching detailed report is unavailable for the latest summary. Earlier detail must not be interpreted as the latest result.':
                return __( 'Matching detailed report is unavailable for the latest summary. Earlier detail must not be interpreted as the latest result.', 'site-internals' );
            case 'Matching files':
                return __( 'Matching files', 'site-internals' );
            case 'Maximum 91 rows':
                return __( 'Maximum 91 rows', 'site-internals' );
            case 'Maximum cached keys':
                return __( 'Maximum cached keys', 'site-internals' );
            case 'Maximum communication packet size reported by the native database information collector.':
                return __( 'Maximum communication packet size reported by the native database information collector.', 'site-internals' );
            case 'Maximum configured memory per request; -1 means no PHP limit.':
                return __( 'Maximum configured memory per request; -1 means no PHP limit.', 'site-internals' );
            case 'Maximum connections':
                return __( 'Maximum connections', 'site-internals' );
            case 'Maximum depth of nested input arrays accepted by PHP.':
                return __( 'Maximum depth of nested input arrays accepted by PHP.', 'site-internals' );
            case 'Maximum files permitted in one PHP upload request.':
                return __( 'Maximum files permitted in one PHP upload request.', 'site-internals' );
            case 'Maximum individual file size reported by PHP.':
                return __( 'Maximum individual file size reported by PHP.', 'site-internals' );
            case 'Maximum input variables':
                return __( 'Maximum input variables', 'site-internals' );
            case 'Maximum memory a PHP script is permitted to allocate under this runtime setting.':
                return __( 'Maximum memory a PHP script is permitted to allocate under this runtime setting.', 'site-internals' );
            case 'Maximum number of files that can be uploaded in a single request.':
                return __( 'Maximum number of files that can be uploaded in a single request.', 'site-internals' );
            case 'Maximum number of incoming variables accepted for each input source, such as a large submitted form.':
                return __( 'Maximum number of incoming variables accepted for each input source, such as a large submitted form.', 'site-internals' );
            case 'Maximum packet size':
                return __( 'Maximum packet size', 'site-internals' );
            case 'Maximum sample rows':
                return __( 'Maximum sample rows', 'site-internals' );
            case 'Maximum simultaneous client connections permitted by the database server. Actual capacity can also depend on other server limits.':
                return __( 'Maximum simultaneous client connections permitted by the database server. Actual capacity can also depend on other server limits.', 'site-internals' );
            case 'Maximum simultaneous database connections reported by the native information collector.':
                return __( 'Maximum simultaneous database connections reported by the native information collector.', 'site-internals' );
            case 'Maximum size of a communication packet or generated intermediate string. Large imports may encounter this limit.':
                return __( 'Maximum size of a communication packet or generated intermediate string. Large imports may encounter this limit.', 'site-internals' );
            case 'Maximum size of a single uploaded file under this PHP setting.':
                return __( 'Maximum size of a single uploaded file under this PHP setting.', 'site-internals' );
            case 'Maximum size of user-created MEMORY tables and, in some configurations, an additional temporary-table limit.':
                return __( 'Maximum size of user-created MEMORY tables and, in some configurations, an additional temporary-table limit.', 'site-internals' );
            case 'Maximum total POST body size reported by PHP.':
                return __( 'Maximum total POST body size reported by PHP.', 'site-internals' );
            case 'Maximum total size of an HTTP POST body. Other limits can be more restrictive.':
                return __( 'Maximum total size of an HTTP POST body. Other limits can be more restrictive.', 'site-internals' );
            case 'Maximum upload size':
                return __( 'Maximum upload size', 'site-internals' );
            case 'May be intentional custom administration. Review stored grants; this is not proof of escalation.':
                return __( 'May be intentional custom administration. Review stored grants; this is not proof of escalation.', 'site-internals' );
            case 'May rebuild a table and reclaim space; additional disk space and locks may be required.':
                return __( 'May rebuild a table and reclaim space; additional disk space and locks may be required.', 'site-internals' );
            case 'Measure storage':
                return __( 'Measure storage', 'site-internals' );
            case 'Measurement':
                return __( 'Measurement', 'site-internals' );
            case 'Measurement coverage or reference differs':
                return __( 'Measurement coverage or reference differs', 'site-internals' );
            case 'Measurement, value, scope and explanation.':
                return __( 'Measurement, value, scope and explanation.', 'site-internals' );
            case 'Measurements':
                return __( 'Measurements', 'site-internals' );
            case 'Mechanism configured to store PHP session data.':
                return __( 'Mechanism configured to store PHP session data.', 'site-internals' );
            case 'Media':
                return __( 'Media', 'site-internals' );
            case 'Media editor resize':
                return __( 'Media editor resize', 'site-internals' );
            case 'Media uploads':
                return __( 'Media uploads', 'site-internals' );
            case 'Medium CVSS advisories':
                return __( 'Medium CVSS advisories', 'site-internals' );
            case 'Members assigned administrator role':
                return __( 'Members assigned administrator role', 'site-internals' );
            case 'Members with direct additional selected grants':
                return __( 'Members with direct additional selected grants', 'site-internals' );
            case 'Members with direct selected denials':
                return __( 'Members with direct selected denials', 'site-internals' );
            case 'Members with multiple roles':
                return __( 'Members with multiple roles', 'site-internals' );
            case 'Members with selected elevated stored grants':
                return __( 'Members with selected elevated stored grants', 'site-internals' );
            case 'Members with selected grant overrides':
                return __( 'Members with selected grant overrides', 'site-internals' );
            case 'Members without a recognized role':
                return __( 'Members without a recognized role', 'site-internals' );
            case 'Membership records evaluated':
                return __( 'Membership records evaluated', 'site-internals' );
            case 'Membership records examined':
                return __( 'Membership records examined', 'site-internals' );
            case 'Membership sample complete within limits':
                return __( 'Membership sample complete within limits', 'site-internals' );
            case 'Memcache extension':
                return __( 'Memcache extension', 'site-internals' );
            case 'Memcached':
                return __( 'Memcached', 'site-internals' );
            case 'Memcached extension':
                return __( 'Memcached extension', 'site-internals' );
            case 'Memory':
                return __( 'Memory', 'site-internals' );
            case 'Memory (MB)':
                return __( 'Memory (MB)', 'site-internals' );
            case 'Memory allocated to JIT-generated machine code when JIT is supported and active.':
                return __( 'Memory allocated to JIT-generated machine code when JIT is supported and active.', 'site-internals' );
            case 'Memory allocated to the InnoDB cache for table data and indexes, reducing storage reads.':
                return __( 'Memory allocated to the InnoDB cache for table data and indexes, reducing storage reads.', 'site-internals' );
            case 'Memory and PHP':
                return __( 'Memory and PHP', 'site-internals' );
            case 'Memory configured for the legacy query-result cache on servers that support it. This variable is absent on modern MySQL versions.':
                return __( 'Memory configured for the legacy query-result cache on servers that support it. This variable is absent on modern MySQL versions.', 'site-internals' );
            case 'Memory fragmentation ratio':
                return __( 'Memory fragmentation ratio', 'site-internals' );
            case 'Memory limit':
                return __( 'Memory limit', 'site-internals' );
            case 'Memory limit WordPress requests for ordinary operations, subject to PHP and host constraints.':
                return __( 'Memory limit WordPress requests for ordinary operations, subject to PHP and host constraints.', 'site-internals' );
            case 'Memory limit for caching resolved filesystem paths.':
                return __( 'Memory limit for caching resolved filesystem paths.', 'site-internals' );
            case 'Memory limits':
                return __( 'Memory limits', 'site-internals' );
            case 'Memory occupied':
                return __( 'Memory occupied', 'site-internals' );
            case 'Memory reading':
                return __( 'Memory reading', 'site-internals' );
            case 'Memory used':
                return __( 'Memory used', 'site-internals' );
            case 'Memory used to buffer redo log records before writing them to storage.':
                return __( 'Memory used to buffer redo log records before writing them to storage.', 'site-internals' );
            case 'Memory-related limit for internal temporary tables. Exact behavior depends on the database engine and version.':
                return __( 'Memory-related limit for internal temporary tables. Exact behavior depends on the database engine and version.', 'site-internals' );
            case 'Meta capability filter registered':
                return __( 'Meta capability filter registered', 'site-internals' );
            case 'Metadata estimates only; not total disk usage.':
                return __( 'Metadata estimates only; not total disk usage.', 'site-internals' );
            case 'Metadata row presence only, including possibly empty or expired sessions. Not an active-session count.':
                return __( 'Metadata row presence only, including possibly empty or expired sessions. Not an active-session count.', 'site-internals' );
            case 'Metadata row presence only, including possibly empty or revoked credentials. No values are selected.':
                return __( 'Metadata row presence only, including possibly empty or revoked credentials. No values are selected.', 'site-internals' );
            case 'Metadata whose referenced comment does not exist.':
                return __( 'Metadata whose referenced comment does not exist.', 'site-internals' );
            case 'Metadata whose referenced post does not exist.':
                return __( 'Metadata whose referenced post does not exist.', 'site-internals' );
            case 'Metadata whose referenced term does not exist.':
                return __( 'Metadata whose referenced term does not exist.', 'site-internals' );
            case 'Method':
                return __( 'Method', 'site-internals' );
            case 'Method provenance not recorded':
                return __( 'Method provenance not recorded', 'site-internals' );
            case 'Minimal official version-check request; normal updater compatibility metadata is not fully included.':
                return __( 'Minimal official version-check request; normal updater compatibility metadata is not fully included.', 'site-internals' );
            case 'Minimum 1 second · Maximum 99 h 59 min 59 s':
                return __( 'Minimum 1 second · Maximum 99 h 59 min 59 s', 'site-internals' );
            case 'Minimum interval: 1 second':
                return __( 'Minimum interval: 1 second', 'site-internals' );
            case 'Minimums verified':
                return __( 'Minimums verified', 'site-internals' );
            case 'Minor core update filter present':
                return __( 'Minor core update filter present', 'site-internals' );
            case 'Minor only':
                return __( 'Minor only', 'site-internals' );
            case 'Minor update filter':
                return __( 'Minor update filter', 'site-internals' );
            case 'Minutes':
                return __( 'Minutes', 'site-internals' );
            case 'Missing':
                return __( 'Missing', 'site-internals' );
            case 'Missing data is not zero or healthy.':
                return __( 'Missing data is not zero or healthy.', 'site-internals' );
            case 'Missing declared dependencies':
                return __( 'Missing declared dependencies', 'site-internals' );
            case 'Missing expected core files':
                return __( 'Missing expected core files', 'site-internals' );
            case 'Missing files':
                return __( 'Missing files', 'site-internals' );
            case 'Missing paths':
                return __( 'Missing paths', 'site-internals' );
            case 'Mode bits only; effective permissions depend on the host.':
                return __( 'Mode bits only; effective permissions depend on the host.', 'site-internals' );
            case 'Mode bits only; this does not establish access by another hosting account.':
                return __( 'Mode bits only; this does not establish access by another hosting account.', 'site-internals' );
            case 'Mode-bit metadata only. It is not proof that other hosting accounts or HTTP clients can access the file.':
                return __( 'Mode-bit metadata only. It is not proof that other hosting accounts or HTTP clients can access the file.', 'site-internals' );
            case 'Modified files':
                return __( 'Modified files', 'site-internals' );
            case 'Monarx runtime application self-protection extension for PHP. The loaded module alone does not establish protection status.':
                return __( 'Monarx runtime application self-protection extension for PHP. The loaded module alone does not establish protection status.', 'site-internals' );
            case 'Monitor this service':
                return __( 'Monitor this service', 'site-internals' );
            case 'Monitoring':
                return __( 'Monitoring', 'site-internals' );
            case 'Monitoring policy':
                return __( 'Monitoring policy', 'site-internals' );
            case 'Monitoring safeguards':
                return __( 'Monitoring safeguards', 'site-internals' );
            case 'Mounted filesystem':
                return __( 'Mounted filesystem', 'site-internals' );
            case 'Mounted filesystem · not collected':
                return __( 'Mounted filesystem · not collected', 'site-internals' );
            case 'Multiple events for the same hook and timestamp may have different arguments and can be legitimate.':
                return __( 'Multiple events for the same hook and timestamp may have different arguments and can be legitimate.', 'site-internals' );
            case 'Multisite':
                return __( 'Multisite', 'site-internals' );
            case 'Multisite enabled':
                return __( 'Multisite enabled', 'site-internals' );
            case 'Multisite installation':
                return __( 'Multisite installation', 'site-internals' );
            case 'Multisite sunrise drop-in present':
                return __( 'Multisite sunrise drop-in present', 'site-internals' );
            case 'Must-use loader files':
                return __( 'Must-use loader files', 'site-internals' );
            case 'Must-use loader files and recognized native drop-ins. Presence alone does not establish execution or cache health.':
                return __( 'Must-use loader files and recognized native drop-ins. Presence alone does not establish execution or cache health.', 'site-internals' );
            case 'Must-use loader present':
                return __( 'Must-use loader present', 'site-internals' );
            case 'Must-use loaders':
                return __( 'Must-use loaders', 'site-internals' );
            case 'Must-use plugin loaded automatically by WordPress. No matched local description is available.':
                return __( 'Must-use plugin loaded automatically by WordPress. No matched local description is available.', 'site-internals' );
            case 'Must-use plugins':
                return __( 'Must-use plugins', 'site-internals' );
            case 'Must-use plugins directory present':
                return __( 'Must-use plugins directory present', 'site-internals' );
            case 'MyISAM only, after a recent check reports corruption. InnoDB repair is not supported.':
                return __( 'MyISAM only, after a recent check reports corruption. InnoDB repair is not supported.', 'site-internals' );
            case 'MySQL / MariaDB':
                return __( 'MySQL / MariaDB', 'site-internals' );
            case 'MySQL-compatible; vendor unconfirmed':
                return __( 'MySQL-compatible; vendor unconfirmed', 'site-internals' );
            case 'NVD last usable':
                return __( 'NVD last usable', 'site-internals' );
            case 'NVD response generated: %s':
                /* translators: %s is formatted text. */
                return __( 'NVD response generated: %s', 'site-internals' );
            case 'Native':
                return __( 'Native', 'site-internals' );
            case 'Native CPU and memory':
                return __( 'Native CPU and memory', 'site-internals' );
            case 'Native PHP client driver used by supported MySQL extensions to communicate with a database server.':
                return __( 'Native PHP client driver used by supported MySQL extensions to communicate with a database server.', 'site-internals' );
            case 'Native PHP runtime · In-memory OPcache instance':
                return __( 'Native PHP runtime · In-memory OPcache instance', 'site-internals' );
            case 'Native PNG editor support unavailable; optional support is not assumed.':
                return __( 'Native PNG editor support unavailable; optional support is not assumed.', 'site-internals' );
            case 'Native Site Health result':
                return __( 'Native Site Health result', 'site-internals' );
            case 'Native Site Health summary of the site status, not a fresh independent diagnostic.':
                return __( 'Native Site Health summary of the site status, not a fresh independent diagnostic.', 'site-internals' );
            case 'Native WordPress check':
                return __( 'Native WordPress check', 'site-internals' );
            case 'Native application password prerequisites':
                return __( 'Native application password prerequisites', 'site-internals' );
            case 'Native autoload selection (method code)':
                return __( 'Native autoload selection (method code)', 'site-internals' );
            case 'Native cached count for the installation/shared user table; not a current-site membership count.':
                return __( 'Native cached count for the installation/shared user table; not a current-site membership count.', 'site-internals' );
            case 'Native configuration or runtime flag.':
                return __( 'Native configuration or runtime flag.', 'site-internals' );
            case 'Native default / other':
                return __( 'Native default / other', 'site-internals' );
            case 'Native environment readings do not establish the hosting type or purchased plan.':
                return __( 'Native environment readings do not establish the hosting type or purchased plan.', 'site-internals' );
            case 'Native event missing; reconcile':
                return __( 'Native event missing; reconcile', 'site-internals' );
            case 'Native external object cache flag':
                return __( 'Native external object cache flag', 'site-internals' );
            case 'Native external object cache flag active':
                return __( 'Native external object cache flag active', 'site-internals' );
            case 'Native fatal-error handler disabled':
                return __( 'Native fatal-error handler disabled', 'site-internals' );
            case 'Native filesystem readings':
                return __( 'Native filesystem readings', 'site-internals' );
            case 'Native header reads':
                return __( 'Native header reads', 'site-internals' );
            case 'Native information about communication with WordPress.org; this snapshot does not initiate a network test.':
                return __( 'Native information about communication with WordPress.org; this snapshot does not initiate a network test.', 'site-internals' );
            case 'Native local caches need no connection settings.':
                return __( 'Native local caches need no connection settings.', 'site-internals' );
            case 'Native maintenance':
                return __( 'Native maintenance', 'site-internals' );
            case 'Native measurement scope':
                return __( 'Native measurement scope', 'site-internals' );
            case 'Native option snapshot':
                return __( 'Native option snapshot', 'site-internals' );
            case 'Native reported count; it may be cached.':
                return __( 'Native reported count; it may be cached.', 'site-internals' );
            case 'Native reported user count (aggregate)':
                return __( 'Native reported user count (aggregate)', 'site-internals' );
            case 'Native request cache context.':
                return __( 'Native request cache context.', 'site-internals' );
            case 'Native resource measurements and available infrastructure.':
                return __( 'Native resource measurements and available infrastructure.', 'site-internals' );
            case 'Native result':
                return __( 'Native result', 'site-internals' );
            case 'Native scheduling':
                return __( 'Native scheduling', 'site-internals' );
            case 'Native status availability; configuration alone does not establish a working cache.':
                return __( 'Native status availability; configuration alone does not establish a working cache.', 'site-internals' );
            case 'Native systems':
                return __( 'Native systems', 'site-internals' );
            case 'Native update check requested; inspect the resulting cache':
                return __( 'Native update check requested; inspect the resulting cache', 'site-internals' );
            case 'Native update checks may send component metadata and site context to configured providers.':
                return __( 'Native update checks may send component metadata and site context to configured providers.', 'site-internals' );
            case 'Native upload configuration available':
                return __( 'Native upload configuration available', 'site-internals' );
            case 'Needs attention':
                return __( 'Needs attention', 'site-internals' );
            case 'Needs review':
                return __( 'Needs review', 'site-internals' );
            case 'Network counters':
                return __( 'Network counters', 'site-internals' );
            case 'Network input':
                return __( 'Network input', 'site-internals' );
            case 'Network management capability':
                return __( 'Network management capability', 'site-internals' );
            case 'Network output':
                return __( 'Network output', 'site-internals' );
            case 'Network policies':
                return __( 'Network policies', 'site-internals' );
            case 'Network read timeout':
                return __( 'Network read timeout', 'site-internals' );
            case 'Network receive rate':
                return __( 'Network receive rate', 'site-internals' );
            case 'Network registration enabled':
                return __( 'Network registration enabled', 'site-internals' );
            case 'Network send rate':
                return __( 'Network send rate', 'site-internals' );
            case 'Network super administrators (aggregate)':
                return __( 'Network super administrators (aggregate)', 'site-internals' );
            case 'Network test requested':
                return __( 'Network test requested', 'site-internals' );
            case 'Network upload quota check disabled':
                return __( 'Network upload quota check disabled', 'site-internals' );
            case 'Network write timeout':
                return __( 'Network write timeout', 'site-internals' );
            case 'Network-active':
                return __( 'Network-active', 'site-internals' );
            case 'Network-active plugins':
                return __( 'Network-active plugins', 'site-internals' );
            case 'Never estimated':
                return __( 'Never estimated', 'site-internals' );
            case 'New observed issue':
                return __( 'New observed issue', 'site-internals' );
            case 'Newer core upgrade offers':
                return __( 'Newer core upgrade offers', 'site-internals' );
            case 'Next due':
                return __( 'Next due', 'site-internals' );
            case 'Next page':
                return __( 'Next page', 'site-internals' );
            case 'No':
                return __( 'No', 'site-internals' );
            case 'No PHP post-size limit':
                return __( 'No PHP post-size limit', 'site-internals' );
            case 'No PHP time limit':
                return __( 'No PHP time limit', 'site-internals' );
            case 'No account usage inferred from filesystem capacity.':
                return __( 'No account usage inferred from filesystem capacity.', 'site-internals' );
            case 'No actionable offer confirmed':
                return __( 'No actionable offer confirmed', 'site-internals' );
            case 'No additional issue recorded':
                return __( 'No additional issue recorded', 'site-internals' );
            case 'No advisory list returned; coverage not verified':
                return __( 'No advisory list returned; coverage not verified', 'site-internals' );
            case 'No arbitrary network probing.':
                return __( 'No arbitrary network probing.', 'site-internals' );
            case 'No broad port scanning.':
                return __( 'No broad port scanning.', 'site-internals' );
            case 'No change among compared fields':
                return __( 'No change among compared fields', 'site-internals' );
            case 'No chart':
                return __( 'No chart', 'site-internals' );
            case 'No configured limit':
                return __( 'No configured limit', 'site-internals' );
            case 'No current recorded advisory coverage':
                return __( 'No current recorded advisory coverage', 'site-internals' );
            case 'No eligible target in this window. This does not certify the entire database.':
                return __( 'No eligible target in this window. This does not certify the entire database.', 'site-internals' );
            case 'No email submitted':
                return __( 'No email submitted', 'site-internals' );
            case 'No extra database connectivity test in this module.':
                return __( 'No extra database connectivity test in this module.', 'site-internals' );
            case 'No lock observed':
                return __( 'No lock observed', 'site-internals' );
            case 'No matching retained component detail. This is not proof that no issue exists.':
                return __( 'No matching retained component detail. This is not proof that no issue exists.', 'site-internals' );
            case 'No notifications yet.':
                return __( 'No notifications yet.', 'site-internals' );
            case 'No option rows were found in this window.':
                return __( 'No option rows were found in this window.', 'site-internals' );
            case 'No preceding comparable observation':
                return __( 'No preceding comparable observation', 'site-internals' );
            case 'No provider fault history collected.':
                return __( 'No provider fault history collected.', 'site-internals' );
            case 'No ratio indicators available. Reported values and diagnostic details are shown below.':
                return __( 'No ratio indicators available. Reported values and diagnostic details are shown below.', 'site-internals' );
            case 'No readable report in this slot. Run the corresponding check explicitly.':
                return __( 'No readable report in this slot. Run the corresponding check explicitly.', 'site-internals' );
            case 'No readable test record':
                return __( 'No readable test record', 'site-internals' );
            case 'No recent recorded request samples.':
                return __( 'No recent recorded request samples.', 'site-internals' );
            case 'No recorded component observation':
                return __( 'No recorded component observation', 'site-internals' );
            case 'No retained observations in this selection':
                return __( 'No retained observations in this selection', 'site-internals' );
            case 'No retained operation record.':
                return __( 'No retained operation record.', 'site-internals' );
            case 'No retained operation records.':
                return __( 'No retained operation records.', 'site-internals' );
            case 'No saved history':
                return __( 'No saved history', 'site-internals' );
            case 'No schedule or notification changes can be confirmed. Existing manual diagnostics are unaffected.':
                return __( 'No schedule or notification changes can be confirmed. Existing manual diagnostics are unaffected.', 'site-internals' );
            case 'No scheduled PHP sampling; actual WordPress requests trigger collection.':
                return __( 'No scheduled PHP sampling; actual WordPress requests trigger collection.', 'site-internals' );
            case 'No server connection verified.':
                return __( 'No server connection verified.', 'site-internals' );
            case 'No server persistence':
                return __( 'No server persistence', 'site-internals' );
            case 'No service installation, key access, cache flushes or credentials in the database. Complex Redis topologies, URL-only configuration, client-certificate TLS and Memcached SASL require future adapters.':
                return __( 'No service installation, key access, cache flushes or credentials in the database. Complex Redis topologies, URL-only configuration, client-certificate TLS and Memcached SASL require future adapters.', 'site-internals' );
            case 'No shell access, server configuration or cache mutations. Only explicitly authorized cache endpoints receive fixed diagnostic protocol commands; no telemetry.':
                return __( 'No shell access, server configuration or cache mutations. Only explicitly authorized cache endpoints receive fixed diagnostic protocol commands; no telemetry.', 'site-internals' );
            case 'No snapshot loaded':
                return __( 'No snapshot loaded', 'site-internals' );
            case 'No storage survey collected. Measure selected WordPress directories on demand.':
                return __( 'No storage survey collected. Measure selected WordPress directories on demand.', 'site-internals' );
            case 'No supported automatic endpoint':
                return __( 'No supported automatic endpoint', 'site-internals' );
            case 'No supported explicit configuration detected.':
                return __( 'No supported explicit configuration detected.', 'site-internals' );
            case 'No time limit':
                return __( 'No time limit', 'site-internals' );
            case 'No update reported by fresh cache':
                return __( 'No update reported by fresh cache', 'site-internals' );
            case 'No update reported by the fresh cache':
                return __( 'No update reported by the fresh cache', 'site-internals' );
            case 'No verified conclusion is available for this component check.':
                return __( 'No verified conclusion is available for this component check.', 'site-internals' );
            case 'No verified measurements in this section.':
                return __( 'No verified measurements in this section.', 'site-internals' );
            case 'Nominal headroom':
                return __( 'Nominal headroom', 'site-internals' );
            case 'Non-administrator roles with selected elevated grants':
                return __( 'Non-administrator roles with selected elevated grants', 'site-internals' );
            case 'Non-applicable range records':
                return __( 'Non-applicable range records', 'site-internals' );
            case 'Non-default permalink structure configured':
                return __( 'Non-default permalink structure configured', 'site-internals' );
            case 'None observed':
                return __( 'None observed', 'site-internals' );
            case 'None recorded':
                return __( 'None recorded', 'site-internals' );
            case 'None reported':
                return __( 'None reported', 'site-internals' );
            case 'Nonstandard release':
                return __( 'Nonstandard release', 'site-internals' );
            case 'Not assigned':
                return __( 'Not assigned', 'site-internals' );
            case 'Not available':
                return __( 'Not available', 'site-internals' );
            case 'Not available / not verified (%d)':
                /* translators: %d is a numeric count or measurement. */
                return __( 'Not available / not verified (%d)', 'site-internals' );
            case 'Not collected':
                return __( 'Not collected', 'site-internals' );
            case 'Not collected · provider source required':
                return __( 'Not collected · provider source required', 'site-internals' );
            case 'Not collected; a full account inode allowance can prevent updates even with free bytes.':
                return __( 'Not collected; a full account inode allowance can prevent updates even with free bytes.', 'site-internals' );
            case 'Not collected; filesystem inode counters would be separate from account inode limits.':
                return __( 'Not collected; filesystem inode counters would be separate from account inode limits.', 'site-internals' );
            case 'Not collected; requires an authoritative account-level inode source.':
                return __( 'Not collected; requires an authoritative account-level inode source.', 'site-internals' );
            case 'Not configured':
                return __( 'Not configured', 'site-internals' );
            case 'Not disabled':
                return __( 'Not disabled', 'site-internals' );
            case 'Not disabled by constant':
                return __( 'Not disabled by constant', 'site-internals' );
            case 'Not disabled by constants':
                return __( 'Not disabled by constants', 'site-internals' );
            case 'Not elevated':
                return __( 'Not elevated', 'site-internals' );
            case 'Not eligible':
                return __( 'Not eligible', 'site-internals' );
            case 'Not found':
                return __( 'Not found', 'site-internals' );
            case 'Not in use':
                return __( 'Not in use', 'site-internals' );
            case 'Not loaded':
                return __( 'Not loaded', 'site-internals' );
            case 'Not measured':
                return __( 'Not measured', 'site-internals' );
            case 'Not observed':
                return __( 'Not observed', 'site-internals' );
            case 'Not permitted':
                return __( 'Not permitted', 'site-internals' );
            case 'Not present':
                return __( 'Not present', 'site-internals' );
            case 'Not provided':
                return __( 'Not provided', 'site-internals' );
            case 'Not published or protected':
                return __( 'Not published or protected', 'site-internals' );
            case 'Not recent / unavailable':
                return __( 'Not recent / unavailable', 'site-internals' );
            case 'Not recorded':
                return __( 'Not recorded', 'site-internals' );
            case 'Not registered':
                return __( 'Not registered', 'site-internals' );
            case 'Not reported':
                return __( 'Not reported', 'site-internals' );
            case 'Not required':
                return __( 'Not required', 'site-internals' );
            case 'Not run yet':
                return __( 'Not run yet', 'site-internals' );
            case 'Not tested':
                return __( 'Not tested', 'site-internals' );
            case 'Not tested by this check':
                return __( 'Not tested by this check', 'site-internals' );
            case 'Not tested — no readable saved result.':
                return __( 'Not tested — no readable saved result.', 'site-internals' );
            case 'Not verified':
                return __( 'Not verified', 'site-internals' );
            case 'Not verified / restricted':
                return __( 'Not verified / restricted', 'site-internals' );
            case 'Not website-specific; no interface identities retained.':
                return __( 'Not website-specific; no interface identities retained.', 'site-internals' );
            case 'Notification preferences':
                return __( 'Notification preferences', 'site-internals' );
            case 'Notifications':
                return __( 'Notifications', 'site-internals' );
            case 'Notify about':
                return __( 'Notify about', 'site-internals' );
            case 'Number of WordPress networks reported by the native collector.':
                return __( 'Number of WordPress networks reported by the native collector.', 'site-internals' );
            case 'Number of sites reported for the WordPress network.':
                return __( 'Number of sites reported for the WordPress network.', 'site-internals' );
            case 'Number of users reported by the native collector for the applicable site or installation.':
                return __( 'Number of users reported by the native collector for the applicable site or installation.', 'site-internals' );
            case 'Numeric bitmask of PHP error categories that are reported.':
                return __( 'Numeric bitmask of PHP error categories that are reported.', 'site-internals' );
            case 'OPcache':
                return __( 'OPcache', 'site-internals' );
            case 'OPcache and APCu':
                return __( 'OPcache and APCu', 'site-internals' );
            case 'OPcache hit ratio':
                return __( 'OPcache hit ratio', 'site-internals' );
            case 'OPcache memory':
                return __( 'OPcache memory', 'site-internals' );
            case 'OS visible to PHP':
                return __( 'OS visible to PHP', 'site-internals' );
            case 'Object cache':
                return __( 'Object cache', 'site-internals' );
            case 'Object cache drop-in present':
                return __( 'Object cache drop-in present', 'site-internals' );
            case 'Object cache round-trip':
                return __( 'Object cache round-trip', 'site-internals' );
            case 'Object-cache drop-in':
                return __( 'Object-cache drop-in', 'site-internals' );
            case 'Observable environment':
                return __( 'Observable environment', 'site-internals' );
            case 'Observation':
                return __( 'Observation', 'site-internals' );
            case 'Observation deadline':
                return __( 'Observation deadline', 'site-internals' );
            case 'Observed':
                return __( 'Observed', 'site-internals' );
            case 'Observed average':
                return __( 'Observed average', 'site-internals' );
            case 'Observed constant only; native defaults, filters and hosting policy may override it.':
                return __( 'Observed constant only; native defaults, filters and hosting policy may override it.', 'site-internals' );
            case 'Observed declared dependency cycle':
                return __( 'Observed declared dependency cycle', 'site-internals' );
            case 'Observed detail':
                return __( 'Observed detail', 'site-internals' );
            case 'Observed directories':
                return __( 'Observed directories', 'site-internals' );
            case 'Observed escalation':
                return __( 'Observed escalation', 'site-internals' );
            case 'Observed files':
                return __( 'Observed files', 'site-internals' );
            case 'Observed information':
                return __( 'Observed information', 'site-internals' );
            case 'Observed installed':
                return __( 'Observed installed', 'site-internals' );
            case 'Observed installed components':
                return __( 'Observed installed components', 'site-internals' );
            case 'Observed logical file size':
                return __( 'Observed logical file size', 'site-internals' );
            case 'Observed mismatch or cleanup concern':
                return __( 'Observed mismatch or cleanup concern', 'site-internals' );
            case 'Observed operations per second, not provider allocation.':
                return __( 'Observed operations per second, not provider allocation.', 'site-internals' );
            case 'Observed rate above configured query time thresholds; individual sessions may differ. No SQL text is collected.':
                return __( 'Observed rate above configured query time thresholds; individual sessions may differ. No SQL text is collected.', 'site-internals' );
            case 'Observed recovery of the compared condition':
                return __( 'Observed recovery of the compared condition', 'site-internals' );
            case 'Observed regular files':
                return __( 'Observed regular files', 'site-internals' );
            case 'Observed server rate of internal temporary tables; may be a normal part of query execution.':
                return __( 'Observed server rate of internal temporary tables; may be a normal part of query execution.', 'site-internals' );
            case 'Observed success':
                return __( 'Observed success', 'site-internals' );
            case 'Observed themes':
                return __( 'Observed themes', 'site-internals' );
            case 'Occupied InnoDB pages, including internal use. High occupancy alone is normal and does not indicate memory pressure.':
                return __( 'Occupied InnoDB pages, including internal use. High occupancy alone is normal and does not indicate memory pressure.', 'site-internals' );
            case 'Occupied cache capacity':
                return __( 'Occupied cache capacity', 'site-internals' );
            case 'Occupied memory':
                return __( 'Occupied memory', 'site-internals' );
            case 'Off':
                return __( 'Off', 'site-internals' );
            case 'Off by default. At most one daily submission to the confirmed current administrator account, only when new alerts exist. Mail acceptance is not proof of receipt.':
                return __( 'Off by default. At most one daily submission to the confirmed current administrator account, only when new alerts exist. Mail acceptance is not proof of receipt.', 'site-internals' );
            case 'Offer type':
                return __( 'Offer type', 'site-internals' );
            case 'Offers a convenient object interface for reading and updating XML documents.':
                return __( 'Offers a convenient object interface for reading and updating XML documents.', 'site-internals' );
            case 'Official checksum comparison':
                return __( 'Official checksum comparison', 'site-internals' );
            case 'Older tested-up-to declarations':
                return __( 'Older tested-up-to declarations', 'site-internals' );
            case 'Oldest sampled overdue delay (seconds)':
                return __( 'Oldest sampled overdue delay (seconds)', 'site-internals' );
            case 'On':
                return __( 'On', 'site-internals' );
            case 'On-demand native component diagnostics. Opening this page never scans files, refreshes updates or changes components.':
                return __( 'On-demand native component diagnostics. Opening this page never scans files, refreshes updates or changes components.', 'site-internals' );
            case 'One per workspace':
                return __( 'One per workspace', 'site-internals' );
            case 'One selected component, metadata only, up to 2,000 visited entries, 256 directories and depth 12. Logical bytes are not disk allocation, quota or performance cost. Links are not followed.':
                return __( 'One selected component, metadata only, up to 2,000 visited entries, 256 directories and depth 12. Logical bytes are not disk allocation, quota or performance cost. Links are not followed.', 'site-internals' );
            case 'Only MyISAM table repair is supported.':
                return __( 'Only MyISAM table repair is supported.', 'site-internals' );
            case 'Only confirmed missing posts in registered post-only core taxonomies.':
                return __( 'Only confirmed missing posts in registered post-only core taxonomies.', 'site-internals' );
            case 'Only core posts and pages in Trash; native deletion can remove associated data.':
                return __( 'Only core posts and pages in Trash; native deletion can remove associated data.', 'site-internals' );
            case 'Only explicitly opted-in, sampled WordPress executions. No artificial collection or Cron dependency.':
                return __( 'Only explicitly opted-in, sampled WordPress executions. No artificial collection or Cron dependency.', 'site-internals' );
            case 'Only file presence was checked; contents are not read.':
                return __( 'Only file presence was checked; contents are not read.', 'site-internals' );
            case 'Only interface defaults, not collected readings.':
                return __( 'Only interface defaults, not collected readings.', 'site-internals' );
            case 'Only permitted shared-memory statistics, no cache keys.':
                return __( 'Only permitted shared-memory statistics, no cache keys.', 'site-internals' );
            case 'Only reported when native status supplies a JIT flag.':
                return __( 'Only reported when native status supplies a JIT flag.', 'site-internals' );
            case 'Only supplied credentials are tested; a successful transport alone does not establish authentication.':
                return __( 'Only supplied credentials are tested; a successful transport alone does not establish authentication.', 'site-internals' );
            case 'Only the listed readable roots are included.':
                return __( 'Only the listed readable roots are included.', 'site-internals' );
            case 'Only visible native limits and counters are shown. Provider account CPU, memory, process and throughput allowances and fault history are not collected.':
                return __( 'Only visible native limits and counters are shown. Provider account CPU, memory, process and throughput allowances and fault history are not collected.', 'site-internals' );
            case 'Open Database diagnostics':
                return __( 'Open Database diagnostics', 'site-internals' );
            case 'Open Site information':
                return __( 'Open Site information', 'site-internals' );
            case 'Open connections':
                return __( 'Open connections', 'site-internals' );
            case 'Open native Site Health tests':
                return __( 'Open native Site Health tests', 'site-internals' );
            case 'Open table cache':
                return __( 'Open table cache', 'site-internals' );
            case 'Operating system':
                return __( 'Operating system', 'site-internals' );
            case 'Operating-system and machine architecture reported by the server runtime.':
                return __( 'Operating-system and machine architecture reported by the server runtime.', 'site-internals' );
            case 'Operating-system family on which this PHP runtime is running.':
                return __( 'Operating-system family on which this PHP runtime is running.', 'site-internals' );
            case 'Operation':
                return __( 'Operation', 'site-internals' );
            case 'Operation not confirmed; review native WordPress updates and retained operation history':
                return __( 'Operation not confirmed; review native WordPress updates and retained operation history', 'site-internals' );
            case 'Operation not verified.':
                return __( 'Operation not verified.', 'site-internals' );
            case 'Operation started; completion not confirmed':
                return __( 'Operation started; completion not confirmed', 'site-internals' );
            case 'Operation state could not be stored or verified. Review the database before retrying.':
                return __( 'Operation state could not be stored or verified. Review the database before retrying.', 'site-internals' );
            case 'Operation stopped after partial progress. Review the result and make a fresh preview.':
                return __( 'Operation stopped after partial progress. Review the result and make a fresh preview.', 'site-internals' );
            case 'Operations':
                return __( 'Operations', 'site-internals' );
            case 'Operations per second':
                return __( 'Operations per second', 'site-internals' );
            case 'Operations per second; not a provider limit.':
                return __( 'Operations per second; not a provider limit.', 'site-internals' );
            case 'Opportunity':
                return __( 'Opportunity', 'site-internals' );
            case 'Optimization advice':
                return __( 'Optimization advice', 'site-internals' );
            case 'Optimization advisor':
                return __( 'Optimization advisor', 'site-internals' );
            case 'Optimize table':
                return __( 'Optimize table', 'site-internals' );
            case 'Option ID %d':
                /* translators: %d is a numeric count or measurement. */
                return __( 'Option ID %d', 'site-internals' );
            case 'Optional bounded numeric summaries and historical extrema; no individual requests, URLs or visitor identities.':
                return __( 'Optional bounded numeric summaries and historical extrema; no individual requests, URLs or visitor identities.', 'site-internals' );
            case 'Optional email digest':
                return __( 'Optional email digest', 'site-internals' );
            case 'Optional files':
                return __( 'Optional files', 'site-internals' );
            case 'Optional monitoring':
                return __( 'Optional monitoring', 'site-internals' );
            case 'Optional scheduled diagnostics and local notifications. Nothing runs until you explicitly enable it.':
                return __( 'Optional scheduled diagnostics and local notifications. Nothing runs until you explicitly enable it.', 'site-internals' );
            case 'Options and content metadata':
                return __( 'Options and content metadata', 'site-internals' );
            case 'Other cache technologies':
                return __( 'Other cache technologies', 'site-internals' );
            case 'Other events':
                return __( 'Other events', 'site-internals' );
            case 'Other observations':
                return __( 'Other observations', 'site-internals' );
            case 'Other resource indicators':
                return __( 'Other resource indicators', 'site-internals' );
            case 'Other services':
                return __( 'Other services', 'site-internals' );
            case 'Other-write mode on observed paths. Effective security depends on host permissions and access controls.':
                return __( 'Other-write mode on observed paths. Effective security depends on host permissions and access controls.', 'site-internals' );
            case 'Out-of-memory restarts':
                return __( 'Out-of-memory restarts', 'site-internals' );
            case 'Out-of-scope request blocked':
                return __( 'Out-of-scope request blocked', 'site-internals' );
            case 'Outcome':
                return __( 'Outcome', 'site-internals' );
            case 'Outcome not verified.':
                return __( 'Outcome not verified.', 'site-internals' );
            case 'Over 30 days old, only if a newer autosave by the same author exists.':
                return __( 'Over 30 days old, only if a newer autosave by the same author exists.', 'site-internals' );
            case 'Overdue':
                return __( 'Overdue', 'site-internals' );
            case 'Overdue observation':
                return __( 'Overdue observation', 'site-internals' );
            case 'Overdue recurring sampled events':
                return __( 'Overdue recurring sampled events', 'site-internals' );
            case 'Overview':
                return __( 'Overview', 'site-internals' );
            case 'Owned key cleanup not verified.':
                return __( 'Owned key cleanup not verified.', 'site-internals' );
            case 'Owned key cleanup verified.':
                return __( 'Owned key cleanup verified.', 'site-internals' );
            case 'Ownership':
                return __( 'Ownership', 'site-internals' );
            case 'Ownership differs from installation root':
                return __( 'Ownership differs from installation root', 'site-internals' );
            case 'PDO driver for Microsoft SQL Server databases.':
                return __( 'PDO driver for Microsoft SQL Server databases.', 'site-internals' );
            case 'PDO driver for MySQL-compatible databases, separate from the mysqli interface normally used by WordPress.':
                return __( 'PDO driver for MySQL-compatible databases, separate from the mysqli interface normally used by WordPress.', 'site-internals' );
            case 'PDO driver for Oracle Database.':
                return __( 'PDO driver for Oracle Database.', 'site-internals' );
            case 'PDO driver for PostgreSQL databases.':
                return __( 'PDO driver for PostgreSQL databases.', 'site-internals' );
            case 'PDO driver for SQLite file-based or in-memory databases.':
                return __( 'PDO driver for SQLite file-based or in-memory databases.', 'site-internals' );
            case 'PDO driver for databases accessible through ODBC.':
                return __( 'PDO driver for databases accessible through ODBC.', 'site-internals' );
            case 'PDO driver for supported databases using FreeTDS.':
                return __( 'PDO driver for supported databases using FreeTDS.', 'site-internals' );
            case 'PHP':
                return __( 'PHP', 'site-internals' );
            case 'PHP %1$s is approaching its upstream security-support end date (%2$s). Plan an upgrade on a staging copy.':
                /* translators: %1$s is formatted text; %2$s is formatted text. */
                return __( 'PHP %1$s is approaching its upstream security-support end date (%2$s). Plan an upgrade on a staging copy.', 'site-internals' );
            case 'PHP %1$s is in upstream security-only support through %2$s. Keep patches current and plan a compatible newer branch.':
                /* translators: %1$s is formatted text; %2$s is formatted text. */
                return __( 'PHP %1$s is in upstream security-only support through %2$s. Keep patches current and plan a compatible newer branch.', 'site-internals' );
            case 'PHP %1$s is past its upstream security-support end date (%2$s). Ask your host about supported packages and plan a tested upgrade. Vendor backports have not been verified.':
                /* translators: %1$s is formatted text; %2$s is formatted text. */
                return __( 'PHP %1$s is past its upstream security-support end date (%2$s). Ask your host about supported packages and plan a tested upgrade. Vendor backports have not been verified.', 'site-internals' );
            case 'PHP %1$s was within upstream active support at measurement time. Published security support ends %2$s; installed patch status is not assessed.':
                /* translators: %1$s is formatted text; %2$s is formatted text. */
                return __( 'PHP %1$s was within upstream active support at measurement time. Published security support ends %2$s; installed patch status is not assessed.', 'site-internals' );
            case 'PHP %s was observed in the diagnostic request. This is not a compatibility assessment.':
                /* translators: %s is formatted text. */
                return __( 'PHP %s was observed in the diagnostic request. This is not a compatibility assessment.', 'site-internals' );
            case 'PHP OPcache':
                return __( 'PHP OPcache', 'site-internals' );
            case 'PHP OPcache instance':
                return __( 'PHP OPcache instance', 'site-internals' );
            case 'PHP POST limit':
                return __( 'PHP POST limit', 'site-internals' );
            case 'PHP collection':
                return __( 'PHP collection', 'site-internals' );
            case 'PHP collection preference saved.':
                return __( 'PHP collection preference saved.', 'site-internals' );
            case 'PHP configuration / runtime':
                return __( 'PHP configuration / runtime', 'site-internals' );
            case 'PHP database extension reported by WordPress for its database connection.':
                return __( 'PHP database extension reported by WordPress for its database connection.', 'site-internals' );
            case 'PHP execution time limit':
                return __( 'PHP execution time limit', 'site-internals' );
            case 'PHP extensions':
                return __( 'PHP extensions', 'site-internals' );
            case 'PHP handler':
                return __( 'PHP handler', 'site-internals' );
            case 'PHP limit':
                return __( 'PHP limit', 'site-internals' );
            case 'PHP memory':
                return __( 'PHP memory', 'site-internals' );
            case 'PHP memory limit':
                return __( 'PHP memory limit', 'site-internals' );
            case 'PHP peak memory':
                return __( 'PHP peak memory', 'site-internals' );
            case 'PHP runtime':
                return __( 'PHP runtime', 'site-internals' );
            case 'PHP settings apply to the recorded execution context. Lifecycle assessments can change with elapsed time or the dated reference; they do not prove a software change.':
                return __( 'PHP settings apply to the recorded execution context. Lifecycle assessments can change with elapsed time or the dated reference; they do not prove a software change.', 'site-internals' );
            case 'PHP support dates':
                return __( 'PHP support dates', 'site-internals' );
            case 'PHP trends':
                return __( 'PHP trends', 'site-internals' );
            case 'PHP version':
                return __( 'PHP version', 'site-internals' );
            case 'PHP workers':
                return __( 'PHP workers', 'site-internals' );
            case 'PIDs controller counts tasks, not necessarily distinct processes.':
                return __( 'PIDs controller counts tasks, not necessarily distinct processes.', 'site-internals' );
            case 'PING command response time, excluding connect/authentication.':
                return __( 'PING command response time, excluding connect/authentication.', 'site-internals' );
            case 'Page %d of %d':
                /* translators: %1$d: current page; %2$d: total pages. */
                return __( 'Page %1$d of %2$d', 'site-internals' );
            case 'Page cache':
                return __( 'Page cache', 'site-internals' );
            case 'Page cache flag':
                return __( 'Page cache flag', 'site-internals' );
            case 'Page size used by InnoDB for data and index storage. Established when the server instance is initialized.':
                return __( 'Page size used by InnoDB for data and index storage. Established when the server instance is initialized.', 'site-internals' );
            case 'Page-triggered Cron disabled; an external scheduler is required but not verified':
                return __( 'Page-triggered Cron disabled; an external scheduler is required but not verified', 'site-internals' );
            case 'Page-triggered Cron is disabled. Your host may provide a separate Cron trigger; execution has not been tested here.':
                return __( 'Page-triggered Cron is disabled. Your host may provide a separate Cron trigger; execution has not been tested here.', 'site-internals' );
            case 'Page-triggered WP-Cron not disabled; execution not established':
                return __( 'Page-triggered WP-Cron not disabled; execution not established', 'site-internals' );
            case 'Page-triggered cron':
                return __( 'Page-triggered cron', 'site-internals' );
            case 'Page-triggered scheduling disabled':
                return __( 'Page-triggered scheduling disabled', 'site-internals' );
            case 'Parent theme':
                return __( 'Parent theme', 'site-internals' );
            case 'Parent theme providing templates and other functionality inherited by this child theme.':
                return __( 'Parent theme providing templates and other functionality inherited by this child theme.', 'site-internals' );
            case 'Parsed responses may be stale or partial. Review the saved provider status.':
                return __( 'Parsed responses may be stale or partial. Review the saved provider status.', 'site-internals' );
            case 'Parses XML documents using an event-driven interface.':
                return __( 'Parses XML documents using an event-driven interface.', 'site-internals' );
            case 'Parses and writes YAML configuration and data documents.':
                return __( 'Parses and writes YAML configuration and data documents.', 'site-internals' );
            case 'Parses email messages and MIME structures.':
                return __( 'Parses email messages and MIME structures.', 'site-internals' );
            case 'Partial':
                return __( 'Partial', 'site-internals' );
            case 'Partial inventory: only the first 160 declarations were inspected.':
                return __( 'Partial inventory: only the first 160 declarations were inspected.', 'site-internals' );
            case 'Partial provider coverage':
                return __( 'Partial provider coverage', 'site-internals' );
            case 'Partial result':
                return __( 'Partial result', 'site-internals' );
            case 'Partial survey. Additional files may exist.':
                return __( 'Partial survey. Additional files may exist.', 'site-internals' );
            case 'Passive collection disabled; no recent recorded samples.':
                return __( 'Passive collection disabled; no recent recorded samples.', 'site-internals' );
            case 'Password-reset validation callback registered':
                return __( 'Password-reset validation callback registered', 'site-internals' );
            case 'Past MariaDB community maintenance':
                return __( 'Past MariaDB community maintenance', 'site-internals' );
            case 'Past upstream PHP security support':
                return __( 'Past upstream PHP security support', 'site-internals' );
            case 'Path of the main configuration file loaded by this PHP runtime. The file contents are not read.':
                return __( 'Path of the main configuration file loaded by this PHP runtime. The file contents are not read.', 'site-internals' );
            case 'Peak allocated memory':
                return __( 'Peak allocated memory', 'site-internals' );
            case 'Peak allocator usage observed during this request, not the site total.':
                return __( 'Peak allocator usage observed during this request, not the site total.', 'site-internals' );
            case 'Pending':
                return __( 'Pending', 'site-internals' );
            case 'Per PHP request':
                return __( 'Per PHP request', 'site-internals' );
            case 'Per administrator / site':
                return __( 'Per administrator / site', 'site-internals' );
            case 'Per-user application-password availability filter':
                return __( 'Per-user application-password availability filter', 'site-internals' );
            case 'Percentage of eligible requests':
                return __( 'Percentage of eligible requests', 'site-internals' );
            case 'Performance Schema':
                return __( 'Performance Schema', 'site-internals' );
            case 'Performance history':
                return __( 'Performance history', 'site-internals' );
            case 'Performs exact decimal arithmetic at arbitrary precision, useful for financial calculations and other values that must avoid floating-point rounding.':
                return __( 'Performs exact decimal arithmetic at arbitrary precision, useful for financial calculations and other values that must avoid floating-point rounding.', 'site-internals' );
            case 'Period':
                return __( 'Period', 'site-internals' );
            case 'Permalinks':
                return __( 'Permalinks', 'site-internals' );
            case 'Permanently remove comments already in Trash.':
                return __( 'Permanently remove comments already in Trash.', 'site-internals' );
            case 'Permanently remove comments currently marked as spam.':
                return __( 'Permanently remove comments currently marked as spam.', 'site-internals' );
            case 'Permission and ownership':
                return __( 'Permission and ownership', 'site-internals' );
            case 'Permission metadata unavailable':
                return __( 'Permission metadata unavailable', 'site-internals' );
            case 'Permission or request verification failed.':
                return __( 'Permission or request verification failed.', 'site-internals' );
            case 'Permitted':
                return __( 'Permitted', 'site-internals' );
            case 'Persistent PHP collection is not available in this environment. Native runtime status remains available to permitted administrators.':
                return __( 'Persistent PHP collection is not available in this environment. Native runtime status remains available to permitted administrators.', 'site-internals' );
            case 'Personal duration · visible dashboard only':
                return __( 'Personal duration · visible dashboard only', 'site-internals' );
            case 'Personal monitoring preferences.':
                return __( 'Personal monitoring preferences.', 'site-internals' );
            case 'PhpRedis extension':
                return __( 'PhpRedis extension', 'site-internals' );
            case 'Physical memory':
                return __( 'Physical memory', 'site-internals' );
            case 'Placeholder authentication constants':
                return __( 'Placeholder authentication constants', 'site-internals' );
            case 'Placeholder constants':
                return __( 'Placeholder constants', 'site-internals' );
            case 'Platform':
                return __( 'Platform', 'site-internals' );
            case 'Plugin directory writable':
                return __( 'Plugin directory writable', 'site-internals' );
            case 'Plugin inventory':
                return __( 'Plugin inventory', 'site-internals' );
            case 'Plugin reported active by WordPress. No matched local description is available.':
                return __( 'Plugin reported active by WordPress. No matched local description is available.', 'site-internals' );
            case 'Plugin reported installed but inactive. No matched local description is available.':
                return __( 'Plugin reported installed but inactive. No matched local description is available.', 'site-internals' );
            case 'Plugin update metadata age':
                return __( 'Plugin update metadata age', 'site-internals' );
            case 'Plugins':
                return __( 'Plugins', 'site-internals' );
            case 'Plugins directory':
                return __( 'Plugins directory', 'site-internals' );
            case 'Policy observations available within scope':
                return __( 'Policy observations available within scope', 'site-internals' );
            case 'Positive CISA catalog indicators reported by the sources. Absence of an indicator is not proof of no exploitation.':
                return __( 'Positive CISA catalog indicators reported by the sources. Absence of an indicator is not proof of no exploitation.', 'site-internals' );
            case 'Posts page':
                return __( 'Posts page', 'site-internals' );
            case 'Posts page assigned':
                return __( 'Posts page assigned', 'site-internals' );
            case 'Potentially stale lock; not proof of failure':
                return __( 'Potentially stale lock; not proof of failure', 'site-internals' );
            case 'Pre-release or customized version strings cannot be matched reliably to a stable checksum or advisory endpoint.':
                return __( 'Pre-release or customized version strings cannot be matched reliably to a stable checksum or advisory endpoint.', 'site-internals' );
            case 'Predis class':
                return __( 'Predis class', 'site-internals' );
            case 'Preference storage':
                return __( 'Preference storage', 'site-internals' );
            case 'Preferences saved.':
                return __( 'Preferences saved.', 'site-internals' );
            case 'Prerequisite restricted or unavailable':
                return __( 'Prerequisite restricted or unavailable', 'site-internals' );
            case 'Presence does not prove a running service.':
                return __( 'Presence does not prove a running service.', 'site-internals' );
            case 'Presence is not proof of a minimum password length or strength requirement.':
                return __( 'Presence is not proof of a minimum password length or strength requirement.', 'site-internals' );
            case 'Presence of a filter callback does not establish whether XML-RPC functionality is enabled.':
                return __( 'Presence of a filter callback does not establish whether XML-RPC functionality is enabled.', 'site-internals' );
            case 'Present':
                return __( 'Present', 'site-internals' );
            case 'Prevents the normal visitor-triggered WP-Cron spawning mechanism when enabled. External scheduling may still run tasks.':
                return __( 'Prevents the normal visitor-triggered WP-Cron spawning mechanism when enabled. External scheduling may still run tasks.', 'site-internals' );
            case 'Preview cancelled. No maintenance operation executed.':
                return __( 'Preview cancelled. No maintenance operation executed.', 'site-internals' );
            case 'Preview cancelled. Nothing has changed.':
                return __( 'Preview cancelled. Nothing has changed.', 'site-internals' );
            case 'Preview created':
                return __( 'Preview created', 'site-internals' );
            case 'Preview expired, changed, or was already consumed. Prepare a new preview.':
                return __( 'Preview expired, changed, or was already consumed. Prepare a new preview.', 'site-internals' );
            case 'Preview next window instead':
                return __( 'Preview next window instead', 'site-internals' );
            case 'Preview or execution budget reached. Review the retained result.':
                return __( 'Preview or execution budget reached. Review the retained result.', 'site-internals' );
            case 'Preview prepared. No cleanup or table maintenance has run.':
                return __( 'Preview prepared. No cleanup or table maintenance has run.', 'site-internals' );
            case 'Previewed target IDs':
                return __( 'Previewed target IDs', 'site-internals' );
            case 'Previous page':
                return __( 'Previous page', 'site-internals' );
            case 'Previous usable report':
                return __( 'Previous usable report', 'site-internals' );
            case 'Processed files include matching, modified, missing and unverified outcomes.':
                return __( 'Processed files include matching, modified, missing and unverified outcomes.', 'site-internals' );
            case 'Processes multibyte text correctly, including UTF-8 strings and character encoding conversion.':
                return __( 'Processes multibyte text correctly, including UTF-8 strings and character encoding conversion.', 'site-internals' );
            case 'Processor and load':
                return __( 'Processor and load', 'site-internals' );
            case 'Processor, physical memory and workload information.':
                return __( 'Processor, physical memory and workload information.', 'site-internals' );
            case 'Production':
                return __( 'Production', 'site-internals' );
            case 'Production debug display enabled':
                return __( 'Production debug display enabled', 'site-internals' );
            case 'Production environment':
                return __( 'Production environment', 'site-internals' );
            case 'Protected option (name hidden)':
                return __( 'Protected option (name hidden)', 'site-internals' );
            case 'Protocol':
                return __( 'Protocol', 'site-internals' );
            case 'Protocols match':
                return __( 'Protocols match', 'site-internals' );
            case 'Provider data timestamp':
                return __( 'Provider data timestamp', 'site-internals' );
            case 'Provider data timestamp: %s':
                /* translators: %s is formatted text. */
                return __( 'Provider data timestamp: %s', 'site-internals' );
            case 'Provider quotas and inodes':
                return __( 'Provider quotas and inodes', 'site-internals' );
            case 'Provider rate limit reached; previous usable results retained':
                return __( 'Provider rate limit reached; previous usable results retained', 'site-internals' );
            case 'Provider response not verified':
                return __( 'Provider response not verified', 'site-internals' );
            case 'Provider result recorded':
                return __( 'Provider result recorded', 'site-internals' );
            case 'Provider unavailable; previous usable results retained':
                return __( 'Provider unavailable; previous usable results retained', 'site-internals' );
            case 'Provider-reported limit requires an authorized source.':
                return __( 'Provider-reported limit requires an authorized source.', 'site-internals' );
            case 'Providers returning parsed data':
                return __( 'Providers returning parsed data', 'site-internals' );
            case 'Providers with complete fresh responses':
                return __( 'Providers with complete fresh responses', 'site-internals' );
            case 'Provides PHP integration with the LiteSpeed server interface (LSAPI). It is not proof that page caching is enabled.':
                return __( 'Provides PHP integration with the LiteSpeed server interface (LSAPI). It is not proof that page caching is enabled.', 'site-internals' );
            case 'Provides SSH-based network operations through the libssh2 library.':
                return __( 'Provides SSH-based network operations through the libssh2 library.', 'site-internals' );
            case 'Provides Unix process-control functions, primarily useful in command-line workers.':
                return __( 'Provides Unix process-control functions, primarily useful in command-line workers.', 'site-internals' );
            case 'Provides a common database-access interface; a suitable PDO driver is needed for each database type.':
                return __( 'Provides a common database-access interface; a suitable PDO driver is needed for each database type.', 'site-internals' );
            case 'Provides a common interface to supported spell-checking libraries.':
                return __( 'Provides a common interface to supported spell-checking libraries.', 'site-internals' );
            case 'Provides access to file-based key-value databases through supported database libraries.':
                return __( 'Provides access to file-based key-value databases through supported database libraries.', 'site-internals' );
            case 'Provides client operations for Memcache-compatible in-memory caches.':
                return __( 'Provides client operations for Memcache-compatible in-memory caches.', 'site-internals' );
            case 'Provides cryptographic operations and TLS support for secure network connections.':
                return __( 'Provides cryptographic operations and TLS support for secure network connections.', 'site-internals' );
            case 'Provides debugging, tracing and profiling tools for PHP development. Loading it does not establish which modes are active.':
                return __( 'Provides debugging, tracing and profiling tools for PHP development. Loading it does not establish which modes are active.', 'site-internals' );
            case 'Provides dictionary-based spelling checks through the supported spelling library.':
                return __( 'Provides dictionary-based spelling checks through the supported spelling library.', 'site-internals' );
            case 'Provides direct PHP functions for connecting to PostgreSQL databases.':
                return __( 'Provides direct PHP functions for connecting to PostgreSQL databases.', 'site-internals' );
            case 'Provides direct access to SQLite databases without requiring a separate database server.':
                return __( 'Provides direct access to SQLite databases without requiring a separate database server.', 'site-internals' );
            case 'Provides functions for validating and sanitizing input values.':
                return __( 'Provides functions for validating and sanitizing input values.', 'site-internals' );
            case 'Provides fundamental PHP language and runtime functionality used by all PHP applications.':
                return __( 'Provides fundamental PHP language and runtime functionality used by all PHP applications.', 'site-internals' );
            case 'Provides low-level network socket operations for applications with custom communication needs.':
                return __( 'Provides low-level network socket operations for applications with custom communication needs.', 'site-internals' );
            case 'Provides modern cryptographic operations through libsodium.':
                return __( 'Provides modern cryptographic operations through libsodium.', 'site-internals' );
            case 'Provides random number generation and modern randomization interfaces, including secure generators.':
                return __( 'Provides random number generation and modern randomization interfaces, including secure generators.', 'site-internals' );
            case 'Provides shared XML parsing facilities used by several PHP XML extensions.':
                return __( 'Provides shared XML parsing facilities used by several PHP XML extensions.', 'site-internals' );
            case 'Provides standard PHP interfaces, iterators and data structures used by applications and libraries.':
                return __( 'Provides standard PHP interfaces, iterators and data structures used by applications and libraries.', 'site-internals' );
            case 'Provides the MySQL-compatible database interface normally used by WordPress to execute SQL queries.':
                return __( 'Provides the MySQL-compatible database interface normally used by WordPress to execute SQL queries.', 'site-internals' );
            case 'Provides the low-level PHP driver for MongoDB databases.':
                return __( 'Provides the low-level PHP driver for MongoDB databases.', 'site-internals' );
            case 'Public URL has valid HTTP(S) structure':
                return __( 'Public URL has valid HTTP(S) structure', 'site-internals' );
            case 'Public URL structure':
                return __( 'Public URL structure', 'site-internals' );
            case 'Public address visitors use to open the website.':
                return __( 'Public address visitors use to open the website.', 'site-internals' );
            case 'Public advisory lookup only; not a malware scan or proof of security.':
                return __( 'Public advisory lookup only; not a malware scan or proof of security.', 'site-internals' );
            case 'Public and installation URL host match':
                return __( 'Public and installation URL host match', 'site-internals' );
            case 'Public and installation URL protocol match':
                return __( 'Public and installation URL protocol match', 'site-internals' );
            case 'Public component identity not verified':
                return __( 'Public component identity not verified', 'site-internals' );
            case 'Public registration':
                return __( 'Public registration', 'site-internals' );
            case 'Public site registration enabled':
                return __( 'Public site registration enabled', 'site-internals' );
            case 'Publication status and password setting only; actual anonymous access is not tested.':
                return __( 'Publication status and password setting only; actual anonymous access is not tested.', 'site-internals' );
            case 'Published and unprotected':
                return __( 'Published and unprotected', 'site-internals' );
            case 'Query completed successfully':
                return __( 'Query completed successfully', 'site-internals' );
            case 'REST API':
                return __( 'REST API', 'site-internals' );
            case 'REST API URL functionality':
                return __( 'REST API URL functionality', 'site-internals' );
            case 'REST URL function':
                return __( 'REST URL function', 'site-internals' );
            case 'REST authentication filter':
                return __( 'REST authentication filter', 'site-internals' );
            case 'REST authentication filter registered':
                return __( 'REST authentication filter registered', 'site-internals' );
            case 'Rate of client statements reported by the database server, including monitoring. Compare similar traffic periods; not an individual website query rate.':
                return __( 'Rate of client statements reported by the database server, including monitoring. Compare similar traffic periods; not an individual website query rate.', 'site-internals' );
            case 'Rate of failed connection attempts reported by the server, not specifically failures for this website.':
                return __( 'Rate of failed connection attempts reported by the server, not specifically failures for this website.', 'site-internals' );
            case 'Rate of new InnoDB row lock waits. It is not a count of affected website visitors.':
                return __( 'Rate of new InnoDB row lock waits. It is not a count of affected website visitors.', 'site-internals' );
            case 'Read':
                return __( 'Read', 'site-internals' );
            case 'Read-only':
                return __( 'Read-only', 'site-internals' );
            case 'Read-only information about the visible environment and services.':
                return __( 'Read-only information about the visible environment and services.', 'site-internals' );
            case 'Read-only monitoring policy':
                return __( 'Read-only monitoring policy', 'site-internals' );
            case 'Read-only section response; only approved aggregate fields retained.':
                return __( 'Read-only section response; only approved aggregate fields retained.', 'site-internals' );
            case 'Read-only service monitoring':
                return __( 'Read-only service monitoring', 'site-internals' );
            case 'Read-only · No shell access · No stored measurements':
                return __( 'Read-only · No shell access · No stored measurements', 'site-internals' );
            case 'Read-only. No shell access. Native readings may refer to a host, VM or container; the hosting-account allocation is not verified.':
                return __( 'Read-only. No shell access. Native readings may refer to a host, VM or container; the hosting-account allocation is not verified.', 'site-internals' );
            case 'Reads XML incrementally, useful when processing large XML documents.':
                return __( 'Reads XML incrementally, useful when processing large XML documents.', 'site-internals' );
            case 'Reads and creates PHP archive packages that can bundle application files.':
                return __( 'Reads and creates PHP archive packages that can bundle application files.', 'site-internals' );
            case 'Reads and creates ZIP archives, useful for plugin and theme packages, backups and exports.':
                return __( 'Reads and creates ZIP archives, useful for plugin and theme packages, backups and exports.', 'site-internals' );
            case 'Reads and writes bzip2-compressed data and files.':
                return __( 'Reads and writes bzip2-compressed data and files.', 'site-internals' );
            case 'Reads camera and orientation metadata from supported image files, helping media applications interpret photos.':
                return __( 'Reads camera and orientation metadata from supported image files, helping media applications interpret photos.', 'site-internals' );
            case 'Reads, creates and modifies structured XML and HTML documents.':
                return __( 'Reads, creates and modifies structured XML and HTML documents.', 'site-internals' );
            case 'Ready':
                return __( 'Ready', 'site-internals' );
            case 'Receive':
                return __( 'Receive', 'site-internals' );
            case 'Recent / usable':
                return __( 'Recent / usable', 'site-internals' );
            case 'Recent cache':
                return __( 'Recent cache', 'site-internals' );
            case 'Recent cached update information':
                return __( 'Recent cached update information', 'site-internals' );
            case 'Recent lock observed':
                return __( 'Recent lock observed', 'site-internals' );
            case 'Recent maintenance operations':
                return __( 'Recent maintenance operations', 'site-internals' );
            case 'Recent provider response / source timestamp':
                return __( 'Recent provider response / source timestamp', 'site-internals' );
            case 'Recent update information':
                return __( 'Recent update information', 'site-internals' );
            case 'Recently checked; retained result reused':
                return __( 'Recently checked; retained result reused', 'site-internals' );
            case 'Reclaimed items':
                return __( 'Reclaimed items', 'site-internals' );
            case 'Recognized active integrations':
                return __( 'Recognized active integrations', 'site-internals' );
            case 'Recognized backups (Updraft)':
                return __( 'Recognized backups (Updraft)', 'site-internals' );
            case 'Recognized core events':
                return __( 'Recognized core events', 'site-internals' );
            case 'Recognized debug log':
                return __( 'Recognized debug log', 'site-internals' );
            case 'Recognized drop-in files':
                return __( 'Recognized drop-in files', 'site-internals' );
            case 'Recommended improvement':
                return __( 'Recommended improvement', 'site-internals' );
            case 'Reconcile existing schedules':
                return __( 'Reconcile existing schedules', 'site-internals' );
            case 'Recorded':
                return __( 'Recorded', 'site-internals' );
            case 'Recorded %s':
                /* translators: %s is formatted text. */
                return __( 'Recorded %s', 'site-internals' );
            case 'Recorded %s · PHP runtime':
                /* translators: %s is formatted text. */
                return __( 'Recorded %s · PHP runtime', 'site-internals' );
            case 'Recorded %s · current site':
                /* translators: %s is formatted text. */
                return __( 'Recorded %s · current site', 'site-internals' );
            case 'Recorded':
                return __( 'Recorded', 'site-internals' );
            case 'Recorded PHP diagnostics':
                return __( 'Recorded PHP diagnostics', 'site-internals' );
            case 'Recorded PHP memory limit':
                return __( 'Recorded PHP memory limit', 'site-internals' );
            case 'Recorded WordPress version: %s. Verify that it still matches your installation.':
                /* translators: %s is formatted text. */
                return __( 'Recorded WordPress version: %s. Verify that it still matches your installation.', 'site-internals' );
            case 'Recorded change':
                return __( 'Recorded change', 'site-internals' );
            case 'Recorded check':
                return __( 'Recorded check', 'site-internals' );
            case 'Recorded comparison':
                return __( 'Recorded comparison', 'site-internals' );
            case 'Recorded component coverage':
                return __( 'Recorded component coverage', 'site-internals' );
            case 'Recorded component detail':
                return __( 'Recorded component detail', 'site-internals' );
            case 'Recorded component evidence only.':
                return __( 'Recorded component evidence only.', 'site-internals' );
            case 'Recorded declarations, not a compatibility assessment.':
                return __( 'Recorded declarations, not a compatibility assessment.', 'site-internals' );
            case 'Recorded diagnostic results':
                return __( 'Recorded diagnostic results', 'site-internals' );
            case 'Recorded identifier':
                return __( 'Recorded identifier', 'site-internals' );
            case 'Recorded inventories and cached update results; coverage may be partial.':
                return __( 'Recorded inventories and cached update results; coverage may be partial.', 'site-internals' );
            case 'Recorded metadata only':
                return __( 'Recorded metadata only', 'site-internals' );
            case 'Recorded observation':
                return __( 'Recorded observation', 'site-internals' );
            case 'Recorded samples':
                return __( 'Recorded samples', 'site-internals' );
            case 'Recorded state':
                return __( 'Recorded state', 'site-internals' );
            case 'Recorded value':
                return __( 'Recorded value', 'site-internals' );
            case 'Recorded version':
                return __( 'Recorded version', 'site-internals' );
            case 'Recorded within the bounded component observation. This is not a security or performance assessment.':
                return __( 'Recorded within the bounded component observation. This is not a security or performance assessment.', 'site-internals' );
            case 'Records linked to CISA KEV':
                return __( 'Records linked to CISA KEV', 'site-internals' );
            case 'Recovery mode':
                return __( 'Recovery mode', 'site-internals' );
            case 'Recovery mode active in this request':
                return __( 'Recovery mode active in this request', 'site-internals' );
            case 'Recovery state could not be confirmed. Review the current option before retrying.':
                return __( 'Recovery state could not be confirmed. Review the current option before retrying.', 'site-internals' );
            case 'Recurrence (seconds)':
                return __( 'Recurrence (seconds)', 'site-internals' );
            case 'Recurring events':
                return __( 'Recurring events', 'site-internals' );
            case 'Recurring events below sixty seconds':
                return __( 'Recurring events below sixty seconds', 'site-internals' );
            case 'Recurring events observed':
                return __( 'Recurring events observed', 'site-internals' );
            case 'Recurring schedules not visible in admin':
                return __( 'Recurring schedules not visible in admin', 'site-internals' );
            case 'Recursive core survey':
                return __( 'Recursive core survey', 'site-internals' );
            case 'Redis / Valkey':
                return __( 'Redis / Valkey', 'site-internals' );
            case 'Redo log flush policy':
                return __( 'Redo log flush policy', 'site-internals' );
            case 'Reference':
                return __( 'Reference', 'site-internals' );
            case 'Reference reviewed':
                return __( 'Reference reviewed', 'site-internals' );
            case 'Referenced sources: %s':
                /* translators: %s is formatted text. */
                return __( 'Referenced sources: %s', 'site-internals' );
            case 'Refresh and session defaults':
                return __( 'Refresh and session defaults', 'site-internals' );
            case 'Refresh information':
                return __( 'Refresh information', 'site-internals' );
            case 'Refresh information to collect a bounded, read-only snapshot.':
                return __( 'Refresh information to collect a bounded, read-only snapshot.', 'site-internals' );
            case 'Refresh optimizer statistics for one known core table.':
                return __( 'Refresh optimizer statistics for one known core table.', 'site-internals' );
            case 'Refresh this report to read the saved result. A missing observation does not identify the cause; an observed test does not certify other jobs, frequency, duration or external scheduler identity.':
                return __( 'Refresh this report to read the saved result. A missing observation does not identify the cause; an observed test does not certify other jobs, frequency, duration or external scheduler identity.', 'site-internals' );
            case 'Registered':
                return __( 'Registered', 'site-internals' );
            case 'Registered image sizes':
                return __( 'Registered image sizes', 'site-internals' );
            case 'Registered intermediate image sizes':
                return __( 'Registered intermediate image sizes', 'site-internals' );
            case 'Registered roles':
                return __( 'Registered roles', 'site-internals' );
            case 'Registration validation filter registered':
                return __( 'Registration validation filter registered', 'site-internals' );
            case 'Regular core files observed':
                return __( 'Regular core files observed', 'site-internals' );
            case 'Related existing diagnostics':
                return __( 'Related existing diagnostics', 'site-internals' );
            case 'Related existing sections':
                return __( 'Related existing sections', 'site-internals' );
            case 'Release':
                return __( 'Release', 'site-internals' );
            case 'Release type':
                return __( 'Release type', 'site-internals' );
            case 'Repair selected table':
                return __( 'Repair selected table', 'site-internals' );
            case 'Repeated URL':
                return __( 'Repeated URL', 'site-internals' );
            case 'Repeated asset declarations':
                return __( 'Repeated asset declarations', 'site-internals' );
            case 'Repeated authentication constants':
                return __( 'Repeated authentication constants', 'site-internals' );
            case 'Reported InnoDB data read bytes per second; not total physical disk activity.':
                return __( 'Reported InnoDB data read bytes per second; not total physical disk activity.', 'site-internals' );
            case 'Reported InnoDB data written bytes per second; not total physical disk activity.':
                return __( 'Reported InnoDB data written bytes per second; not total physical disk activity.', 'site-internals' );
            case 'Reported RSS divided by allocated memory; includes process overhead, not solely allocator fragmentation.':
                return __( 'Reported RSS divided by allocated memory; includes process overhead, not solely allocator fragmentation.', 'site-internals' );
            case 'Reported active network site count':
                return __( 'Reported active network site count', 'site-internals' );
            case 'Reported available to PHP':
                return __( 'Reported available to PHP', 'site-internals' );
            case 'Reported cache-full flag.':
                return __( 'Reported cache-full flag.', 'site-internals' );
            case 'Reported cached key count.':
                return __( 'Reported cached key count.', 'site-internals' );
            case 'Reported cgroup quota; ancestor or provider constraints may be stricter.':
                return __( 'Reported cgroup quota; ancestor or provider constraints may be stricter.', 'site-internals' );
            case 'Reported core updates':
                return __( 'Reported core updates', 'site-internals' );
            case 'Reported count, not site-specific.':
                return __( 'Reported count, not site-specific.', 'site-internals' );
            case 'Reported current usage and local memory limit.':
                return __( 'Reported current usage and local memory limit.', 'site-internals' );
            case 'Reported free bytes (may be shared or reusable, not guaranteed reclaimable)':
                return __( 'Reported free bytes (may be shared or reusable, not guaranteed reclaimable)', 'site-internals' );
            case 'Reported free shared memory.':
                return __( 'Reported free shared memory.', 'site-internals' );
            case 'Reported hash-table capacity; not a script count limit.':
                return __( 'Reported hash-table capacity; not a script count limit.', 'site-internals' );
            case 'Reported historical memory peak since service start.':
                return __( 'Reported historical memory peak since service start.', 'site-internals' );
            case 'Reported instance memory; not website-specific.':
                return __( 'Reported instance memory; not website-specific.', 'site-internals' );
            case 'Reported key counts across visible databases; no keys enumerated.':
                return __( 'Reported key counts across visible databases; no keys enumerated.', 'site-internals' );
            case 'Reported on-disk internal temporary tables. Counter coverage varies by engine and configuration.':
                return __( 'Reported on-disk internal temporary tables. Counter coverage varies by engine and configuration.', 'site-internals' );
            case 'Reported pending restart.':
                return __( 'Reported pending restart.', 'site-internals' );
            case 'Reported restart in progress.':
                return __( 'Reported restart in progress.', 'site-internals' );
            case 'Reported server: %1$s %2$d.%3$d.%4$d. This is a version observation, not an upgrade or security assessment.':
                /* translators: %1$s is formatted text; %2$d is a numeric count or measurement; %3$d is a numeric count or measurement; %4$d is a numeric count or measurement. */
                return __( 'Reported server: %1$s %2$d.%3$d.%4$d. This is a version observation, not an upgrade or security assessment.', 'site-internals' );
            case 'Reported service uptime.':
                return __( 'Reported service uptime.', 'site-internals' );
            case 'Reported unusable allocated memory.':
                return __( 'Reported unusable allocated memory.', 'site-internals' );
            case 'Reported updates':
                return __( 'Reported updates', 'site-internals' );
            case 'Reported used memory, excluding wasted bytes.':
                return __( 'Reported used memory, excluding wasted bytes.', 'site-internals' );
            case 'Reported version':
                return __( 'Reported version', 'site-internals' );
            case 'Request a native QUICK check on one known core table.':
                return __( 'Request a native QUICK check on one known core table.', 'site-internals' );
            case 'Request and analysis time':
                return __( 'Request and analysis time', 'site-internals' );
            case 'Request memory':
                return __( 'Request memory', 'site-internals' );
            case 'Request observations':
                return __( 'Request observations', 'site-internals' );
            case 'Request queue':
                return __( 'Request queue', 'site-internals' );
            case 'Request size':
                return __( 'Request size', 'site-internals' );
            case 'Request volume':
                return __( 'Request volume', 'site-internals' );
            case 'Request-driven':
                return __( 'Request-driven', 'site-internals' );
            case 'Requested':
                return __( 'Requested', 'site-internals' );
            case 'Requested HTTP timeout':
                return __( 'Requested HTTP timeout', 'site-internals' );
            case 'Requested WordPress limit; the host can impose a different effective limit.':
                return __( 'Requested WordPress limit; the host can impose a different effective limit.', 'site-internals' );
            case 'Requested administration limit; the host may impose a different limit.':
                return __( 'Requested administration limit; the host may impose a different limit.', 'site-internals' );
            case 'Requested change':
                return __( 'Requested change', 'site-internals' );
            case 'Requested transport timeout; DNS and third-party hooks can take longer.':
                return __( 'Requested transport timeout; DNS and third-party hooks can take longer.', 'site-internals' );
            case 'Requests development versions of WordPress core scripts and styles when available.':
                return __( 'Requests development versions of WordPress core scripts and styles when available.', 'site-internals' );
            case 'Required':
                return __( 'Required', 'site-internals' );
            case 'Required authority or an observation prerequisite is unavailable.':
                return __( 'Required authority or an observation prerequisite is unavailable.', 'site-internals' );
            case 'Required native functions unavailable.':
                return __( 'Required native functions unavailable.', 'site-internals' );
            case 'Requires HTTPS for applicable administration and login requests when enabled.':
                return __( 'Requires HTTPS for applicable administration and login requests when enabled.', 'site-internals' );
            case 'Requires PHP':
                return __( 'Requires PHP', 'site-internals' );
            case 'Requires WordPress':
                return __( 'Requires WordPress', 'site-internals' );
            case 'Requires a permitted account-level source.':
                return __( 'Requires a permitted account-level source.', 'site-internals' );
            case 'Requires a permitted provider-reported account limit.':
                return __( 'Requires a permitted provider-reported account limit.', 'site-internals' );
            case 'Resource snapshot':
                return __( 'Resource snapshot', 'site-internals' );
            case 'Resource trend':
                return __( 'Resource trend', 'site-internals' );
            case 'Resource utilization':
                return __( 'Resource utilization', 'site-internals' );
            case 'Resource-limit faults':
                return __( 'Resource-limit faults', 'site-internals' );
            case 'Response recency and coverage':
                return __( 'Response recency and coverage', 'site-internals' );
            case 'Responsive stacked rows on narrow screens.':
                return __( 'Responsive stacked rows on narrow screens.', 'site-internals' );
            case 'Restart in progress':
                return __( 'Restart in progress', 'site-internals' );
            case 'Restart pending':
                return __( 'Restart pending', 'site-internals' );
            case 'Restart status':
                return __( 'Restart status', 'site-internals' );
            case 'Restore defaults':
                return __( 'Restore defaults', 'site-internals' );
            case 'Restore saved default':
                return __( 'Restore saved default', 'site-internals' );
            case 'Restricted':
                return __( 'Restricted', 'site-internals' );
            case 'Restricted / reauthorization required':
                return __( 'Restricted / reauthorization required', 'site-internals' );
            case 'Restricts external requests made through the WordPress HTTP API when enabled, subject to exceptions.':
                return __( 'Restricts external requests made through the WordPress HTTP API when enabled, subject to exceptions.', 'site-internals' );
            case 'Result':
                return __( 'Result', 'site-internals' );
            case 'Result code':
                return __( 'Result code', 'site-internals' );
            case 'Retain at least the selected number of newer regular revisions per post/page. Autosaves are excluded.':
                return __( 'Retain at least the selected number of newer regular revisions per post/page. Autosaves are excluded.', 'site-internals' );
            case 'Retained components':
                return __( 'Retained components', 'site-internals' );
            case 'Retained dependency issue rows':
                return __( 'Retained dependency issue rows', 'site-internals' );
            case 'Retained source observation outside the selected period':
                return __( 'Retained source observation outside the selected period', 'site-internals' );
            case 'Retained when a newer local suite is incomplete.':
                return __( 'Retained when a newer local suite is incomplete.', 'site-internals' );
            case 'Retention':
                return __( 'Retention', 'site-internals' );
            case 'Retention and collection limits can shorten this period. Coverage before the first retained point and uncaptured attempts is unknown. No missing observations have been fabricated.':
                return __( 'Retention and collection limits can shorten this period. Coverage before the first retained point and uncaptured attempts is unknown. No missing observations have been fabricated.', 'site-internals' );
            case 'Retention: at least %d newer regular revisions per parent.':
                /* translators: %d is a numeric count or measurement. */
                return __( 'Retention: at least %d newer regular revisions per parent.', 'site-internals' );
            case 'Review':
                return __( 'Review', 'site-internals' );
            case 'Review disable':
                return __( 'Review disable', 'site-internals' );
            case 'Review enable':
                return __( 'Review enable', 'site-internals' );
            case 'Review larger autoloaded options only if they are rarely needed. Size does not establish that an option is unused or safe to disable.':
                return __( 'Review larger autoloaded options only if they are rarely needed. Size does not establish that an option is unused or safe to disable.', 'site-internals' );
            case 'Review recorded history':
                return __( 'Review recorded history', 'site-internals' );
            case 'Review repeated identical resource URLs and verify whether the owning component enqueues them more than once.':
                return __( 'Review repeated identical resource URLs and verify whether the owning component enqueues them more than once.', 'site-internals' );
            case 'Review scheduled history':
                return __( 'Review scheduled history', 'site-internals' );
            case 'Review script ordering, module and async/defer attributes; do not change loading strategy without verifying dependencies. No asset can be proven unused by this scan.':
                return __( 'Review script ordering, module and async/defer attributes; do not change loading strategy without verifying dependencies. No asset can be proven unused by this scan.', 'site-internals' );
            case 'Review the impact before proceeding.':
                return __( 'Review the impact before proceeding.', 'site-internals' );
            case 'Review the large HTML response and unnecessary inline content. This is a review threshold, not a speed score.':
                return __( 'Review the large HTML response and unnecessary inline content. This is a review threshold, not a speed score.', 'site-internals' );
            case 'Review the proposed change below. Nothing has changed.':
                return __( 'Review the proposed change below. Nothing has changed.', 'site-internals' );
            case 'Revision rows in sample':
                return __( 'Revision rows in sample', 'site-internals' );
            case 'Revisions':
                return __( 'Revisions', 'site-internals' );
            case 'Revisions enabled':
                return __( 'Revisions enabled', 'site-internals' );
            case 'Role definitions examined within limits':
                return __( 'Role definitions examined within limits', 'site-internals' );
            case 'Role sample complete':
                return __( 'Role sample complete', 'site-internals' );
            case 'Role sample complete within limits':
                return __( 'Role sample complete within limits', 'site-internals' );
            case 'Roles and privileges':
                return __( 'Roles and privileges', 'site-internals' );
            case 'Roles examined':
                return __( 'Roles examined', 'site-internals' );
            case 'Roles with selected elevated grants':
                return __( 'Roles with selected elevated grants', 'site-internals' );
            case 'Root ownership unverified':
                return __( 'Root ownership unverified', 'site-internals' );
            case 'Round-trip time':
                return __( 'Round-trip time', 'site-internals' );
            case 'Routing and pages':
                return __( 'Routing and pages', 'site-internals' );
            case 'Row lock waits / min':
                return __( 'Row lock waits / min', 'site-internals' );
            case 'Rows sampled':
                return __( 'Rows sampled', 'site-internals' );
            case 'Run a new Scheduled tasks check to collect execution context.':
                return __( 'Run a new Scheduled tasks check to collect execution context.', 'site-internals' );
            case 'Run an authorized inventory check first. Only complete retained component identities can be selected.':
                return __( 'Run an authorized inventory check first. Only complete retained component identities can be selected.', 'site-internals' );
            case 'Run checks in this section to collect evidence.':
                return __( 'Run checks in this section to collect evidence.', 'site-internals' );
            case 'Run local function tests':
                return __( 'Run local function tests', 'site-internals' );
            case 'Run selected check':
                return __( 'Run selected check', 'site-internals' );
            case 'Run the Plugins and Themes inventory checks first. No component discovery occurs on this screen.':
                return __( 'Run the Plugins and Themes inventory checks first. No component discovery occurs on this screen.', 'site-internals' );
            case 'Run the dedicated native REST and loopback checks in the Site Health screen.':
                return __( 'Run the dedicated native REST and loopback checks in the Site Health screen.', 'site-internals' );
            case 'Run the selected check to collect local evidence. No discovery occurs on this page.':
                return __( 'Run the selected check to collect local evidence. No discovery occurs on this page.', 'site-internals' );
            case 'Running':
                return __( 'Running', 'site-internals' );
            case 'Running threads':
                return __( 'Running threads', 'site-internals' );
            case 'Runtime':
                return __( 'Runtime', 'site-internals' );
            case 'Runtime JIT state when reported.':
                return __( 'Runtime JIT state when reported.', 'site-internals' );
            case 'Runtime and support':
                return __( 'Runtime and support', 'site-internals' );
            case 'Runtime disabled':
                return __( 'Runtime disabled', 'site-internals' );
            case 'Runtime enabled':
                return __( 'Runtime enabled', 'site-internals' );
            case 'Runtime filters may add or remove stored grants.':
                return __( 'Runtime filters may add or remove stored grants.', 'site-internals' );
            case 'Runtime status':
                return __( 'Runtime status', 'site-internals' );
            case 'Runtime status not reported':
                return __( 'Runtime status not reported', 'site-internals' );
            case 'Runtime, configuration, limits and extensions':
                return __( 'Runtime, configuration, limits and extensions', 'site-internals' );
            case 'Safe failure category; raw server errors and credentials are not displayed.':
                return __( 'Safe failure category; raw server errors and credentials are not displayed.', 'site-internals' );
            case 'SameSite policy used for PHP session cookies, governing when browsers send them across sites.':
                return __( 'SameSite policy used for PHP session cookies, governing when browsers send them across sites.', 'site-internals' );
            case 'Sample limit reached':
                return __( 'Sample limit reached', 'site-internals' );
            case 'Sample time':
                return __( 'Sample time', 'site-internals' );
            case 'Sampled admin request':
                return __( 'Sampled admin request', 'site-internals' );
            case 'Sampled autoload payload':
                return __( 'Sampled autoload payload', 'site-internals' );
            case 'Sampled option payload':
                return __( 'Sampled option payload', 'site-internals' );
            case 'Sampled option rows':
                return __( 'Sampled option rows', 'site-internals' );
            case 'Sampled options':
                return __( 'Sampled options', 'site-internals' );
            case 'Sampled paths':
                return __( 'Sampled paths', 'site-internals' );
            case 'Sampled revisions':
                return __( 'Sampled revisions', 'site-internals' );
            case 'Sampled roles with selected elevated capabilities':
                return __( 'Sampled roles with selected elevated capabilities', 'site-internals' );
            case 'Sampled timeout markers':
                return __( 'Sampled timeout markers', 'site-internals' );
            case 'Sampling may miss extremes. Selected requests use an isolated native database connection and may add latency. Custom database drop-ins and persistent connections are not supported. Increase the rate only after measuring overhead.':
                return __( 'Sampling may miss extremes. Selected requests use an isolated native database connection and may add latency. Custom database drop-ins and persistent connections are not supported. Increase the rate only after measuring overhead.', 'site-internals' );
            case 'Save PHP collection':
                return __( 'Save PHP collection', 'site-internals' );
            case 'Save integrations':
                return __( 'Save integrations', 'site-internals' );
            case 'Save preferences':
                return __( 'Save preferences', 'site-internals' );
            case 'Save schedule':
                return __( 'Save schedule', 'site-internals' );
            case 'Saved detailed report':
                return __( 'Saved detailed report', 'site-internals' );
            case 'Saved history — %s':
                /* translators: %s is formatted text. */
                return __( 'Saved history — %s', 'site-internals' );
            case 'Saved status':
                return __( 'Saved status', 'site-internals' );
            case 'Scan all eligible':
                return __( 'Scan all eligible', 'site-internals' );
            case 'Scan selected':
                return __( 'Scan selected', 'site-internals' );
            case 'Schedule isolated test':
                return __( 'Schedule isolated test', 'site-internals' );
            case 'Scheduled':
                return __( 'Scheduled', 'site-internals' );
            case 'Scheduled / pending':
                return __( 'Scheduled / pending', 'site-internals' );
            case 'Scheduled WP-CLI':
                return __( 'Scheduled WP-CLI', 'site-internals' );
            case 'Scheduled WP-Cron':
                return __( 'Scheduled WP-Cron', 'site-internals' );
            case 'Scheduled check coverage':
                return __( 'Scheduled check coverage', 'site-internals' );
            case 'Scheduled events':
                return __( 'Scheduled events', 'site-internals' );
            case 'Scheduled events observed':
                return __( 'Scheduled events observed', 'site-internals' );
            case 'Scheduled-event inventory complete within limits':
                return __( 'Scheduled-event inventory complete within limits', 'site-internals' );
            case 'Scheduler and execution context':
                return __( 'Scheduler and execution context', 'site-internals' );
            case 'Scheduler configuration':
                return __( 'Scheduler configuration', 'site-internals' );
            case 'Scheduler context':
                return __( 'Scheduler context', 'site-internals' );
            case 'Schedules':
                return __( 'Schedules', 'site-internals' );
            case 'Schedules and notifications':
                return __( 'Schedules and notifications', 'site-internals' );
            case 'Scope':
                return __( 'Scope', 'site-internals' );
            case 'Scope and source':
                return __( 'Scope and source', 'site-internals' );
            case 'Scope is root plus core directories; no plugin/theme or upload traversal. A sliced scan is not an atomic filesystem snapshot.':
                return __( 'Scope is root plus core directories; no plugin/theme or upload traversal. A sliced scan is not an atomic filesystem snapshot.', 'site-internals' );
            case 'Script cache':
                return __( 'Script cache', 'site-internals' );
            case 'Search and filter':
                return __( 'Search and filter', 'site-internals' );
            case 'Search engine visibility preference; it does not guarantee inclusion or exclusion from search results.':
                return __( 'Search engine visibility preference; it does not guarantee inclusion or exclusion from search results.', 'site-internals' );
            case 'Search retained names':
                return __( 'Search retained names', 'site-internals' );
            case 'Search visibility':
                return __( 'Search visibility', 'site-internals' );
            case 'Search visibility enabled by setting':
                return __( 'Search visibility enabled by setting', 'site-internals' );
            case 'Seconds':
                return __( 'Seconds', 'site-internals' );
            case 'Sections may be restricted or return only some fields. Available values are retained.':
                return __( 'Sections may be restricted or return only some fields. Available values are retained.', 'site-internals' );
            case 'Sections under %s':
                /* translators: %s is formatted text. */
                return __( 'Sections under %s', 'site-internals' );
            case 'Security':
                return __( 'Security', 'site-internals' );
            case 'See individual readings':
                return __( 'See individual readings', 'site-internals' );
            case 'See measurements':
                return __( 'See measurements', 'site-internals' );
            case 'Select a supported existing configuration or a server-approved endpoint. No arbitrary host probing.':
                return __( 'Select a supported existing configuration or a server-approved endpoint. No arbitrary host probing.', 'site-internals' );
            case 'Select an infrastructure category':
                return __( 'Select an infrastructure category', 'site-internals' );
            case 'Select component':
                return __( 'Select component', 'site-internals' );
            case 'Select for update':
                return __( 'Select for update', 'site-internals' );
            case 'Selected extensions not loaded: %s. Some are optional or have alternatives; review the Hosting Handbook and Site Health before changing your setup.':
                /* translators: %s is formatted text. */
                return __( 'Selected extensions not loaded: %s. Some are optional or have alternatives; review the Hosting Handbook and Site Health before changing your setup.', 'site-internals' );
            case 'Selected grants which differ from inherited roles, before runtime policy checks.':
                return __( 'Selected grants which differ from inherited roles, before runtime policy checks.', 'site-internals' );
            case 'Selected inherited grants explicitly denied in stored individual capabilities.':
                return __( 'Selected inherited grants explicitly denied in stored individual capabilities.', 'site-internals' );
            case 'Selected metadata was unavailable or unexpected. Review site configuration.':
                return __( 'Selected metadata was unavailable or unexpected. Review site configuration.', 'site-internals' );
            case 'Selected native metadata APIs returned valid shapes; feature settings may legitimately vary.':
                return __( 'Selected native metadata APIs returned valid shapes; feature settings may legitimately vary.', 'site-internals' );
            case 'Selected native tests only; not a complete site assessment.':
                return __( 'Selected native tests only; not a complete site assessment.', 'site-internals' );
            case 'Selected pair is not available in this authorized view.':
                return __( 'Selected pair is not available in this authorized view.', 'site-internals' );
            case 'Send':
                return __( 'Send', 'site-internals' );
            case 'Separate InnoDB table files':
                return __( 'Separate InnoDB table files', 'site-internals' );
            case 'Separate filesystem and account scopes':
                return __( 'Separate filesystem and account scopes', 'site-internals' );
            case 'Separate filesystem capacity, account quotas and WordPress file inventory.':
                return __( 'Separate filesystem capacity, account quotas and WordPress file inventory.', 'site-internals' );
            case 'Separate from physical memory.':
                return __( 'Separate from physical memory.', 'site-internals' );
            case 'Serialization round-trip':
                return __( 'Serialization round-trip', 'site-internals' );
            case 'Serializes PHP values in a compact binary format, often used by cache clients.':
                return __( 'Serializes PHP values in a compact binary format, often used by cache clients.', 'site-internals' );
            case 'Serializes data in the compact MessagePack binary format.':
                return __( 'Serializes data in the compact MessagePack binary format.', 'site-internals' );
            case 'Server':
                return __( 'Server', 'site-internals' );
            case 'Server API reported by PHP.':
                return __( 'Server API reported by PHP.', 'site-internals' );
            case 'Server Application Programming Interface: how this PHP runtime receives and executes requests.':
                return __( 'Server Application Programming Interface: how this PHP runtime receives and executes requests.', 'site-internals' );
            case 'Server character set':
                return __( 'Server character set', 'site-internals' );
            case 'Server collation':
                return __( 'Server collation', 'site-internals' );
            case 'Server environment':
                return __( 'Server environment', 'site-internals' );
            case 'Server identification':
                return __( 'Server identification', 'site-internals' );
            case 'Server software and environment':
                return __( 'Server software and environment', 'site-internals' );
            case 'Server version':
                return __( 'Server version', 'site-internals' );
            case 'Server, container and account resources are not equivalent.':
                return __( 'Server, container and account resources are not equivalent.', 'site-internals' );
            case 'Server-approved profile available':
                return __( 'Server-approved profile available', 'site-internals' );
            case 'Server-approved profile available.':
                return __( 'Server-approved profile available.', 'site-internals' );
            case 'Server-approved profile not configured':
                return __( 'Server-approved profile not configured', 'site-internals' );
            case 'Server-reported version. Redis-compatible identity is not assumed to be Redis or Valkey without evidence.':
                return __( 'Server-reported version. Redis-compatible identity is not assumed to be Redis or Valkey without evidence.', 'site-internals' );
            case 'Server-side PHP history':
                return __( 'Server-side PHP history', 'site-internals' );
            case 'Service connection':
                return __( 'Service connection', 'site-internals' );
            case 'Service statistics refresh with detailed snapshots, not compute-only live samples. A successful Settings test does not enable monitoring; use Save integrations and Refresh information.':
                return __( 'Service statistics refresh with detailed snapshots, not compute-only live samples. A successful Settings test does not enable monitoring; use Save integrations and Refresh information.', 'site-internals' );
            case 'Service visibility':
                return __( 'Service visibility', 'site-internals' );
            case 'Service-reported instantaneous receive rate.':
                return __( 'Service-reported instantaneous receive rate.', 'site-internals' );
            case 'Service-reported instantaneous send rate.':
                return __( 'Service-reported instantaneous send rate.', 'site-internals' );
            case 'Session only':
                return __( 'Session only', 'site-internals' );
            case 'Session-only measurements while this dashboard is open.':
                return __( 'Session-only measurements while this dashboard is open.', 'site-internals' );
            case 'Set commands':
                return __( 'Set commands', 'site-internals' );
            case 'Seven bounded local operations; no active cache or media probe.':
                return __( 'Seven bounded local operations; no active cache or media probe.', 'site-internals' );
            case 'Shared InnoDB instance':
                return __( 'Shared InnoDB instance', 'site-internals' );
            case 'Shared cache · requires an observed PHP snapshot':
                return __( 'Shared cache · requires an observed PHP snapshot', 'site-internals' );
            case 'Shared database server':
                return __( 'Shared database server', 'site-internals' );
            case 'Shared memory reserved for deduplicated internal strings, in megabytes.':
                return __( 'Shared memory reserved for deduplicated internal strings, in megabytes.', 'site-internals' );
            case 'Shared multisite directories are excluded.':
                return __( 'Shared multisite directories are excluded.', 'site-internals' );
            case 'Shares data between processes through System V shared memory.':
                return __( 'Shares data between processes through System V shared memory.', 'site-internals' );
            case 'Short interval aggregate of visible non-loopback interfaces; virtual interfaces may overlap.':
                return __( 'Short interval aggregate of visible non-loopback interfaces; virtual interfaces may overlap.', 'site-internals' );
            case 'Short interval cgroup counter delta; stacked devices may overlap.':
                return __( 'Short interval cgroup counter delta; stacked devices may overlap.', 'site-internals' );
            case 'Short interval delta of reported cgroup device counters. Stacked devices may overlap.':
                return __( 'Short interval delta of reported cgroup device counters. Stacked devices may overlap.', 'site-internals' );
            case 'Shortcode attribute parser':
                return __( 'Shortcode attribute parser', 'site-internals' );
            case 'Show details by default':
                return __( 'Show details by default', 'site-internals' );
            case 'Simple database query round-trip':
                return __( 'Simple database query round-trip', 'site-internals' );
            case 'Single / unknown':
                return __( 'Single / unknown', 'site-internals' );
            case 'Single-instance TCP, verified TLS or Unix socket.':
                return __( 'Single-instance TCP, verified TLS or Unix socket.', 'site-internals' );
            case 'Single-instance text protocol, TCP, verified TLS or Unix socket.':
                return __( 'Single-instance text protocol, TCP, verified TLS or Unix socket.', 'site-internals' );
            case 'Site Health':
                return __( 'Site Health', 'site-internals' );
            case 'Site Health access':
                return __( 'Site Health access', 'site-internals' );
            case 'Site Health permission and, on multisite, super-administrator access are required.':
                return __( 'Site Health permission and, on multisite, super-administrator access are required.', 'site-internals' );
            case 'Site Information → PHP':
                return __( 'Site Information → PHP', 'site-internals' );
            case 'Site information':
                return __( 'Site information', 'site-internals' );
            case 'Site settings':
                return __( 'Site settings', 'site-internals' );
            case 'Site-wide':
                return __( 'Site-wide', 'site-internals' );
            case 'Site-wide cache monitoring preferences saved.':
                return __( 'Site-wide cache monitoring preferences saved.', 'site-internals' );
            case 'Site-wide collection and personal display preferences.':
                return __( 'Site-wide collection and personal display preferences.', 'site-internals' );
            case 'Sizes are metadata estimates and bounded rolling samples, not disk usage or full database counts. Query times are single observations, not benchmarks.':
                return __( 'Sizes are metadata estimates and bounded rolling samples, not disk usage or full database counts. Query times are single observations, not benchmarks.', 'site-internals' );
            case 'Slow queries / min':
                return __( 'Slow queries / min', 'site-internals' );
            case 'Slow query logging':
                return __( 'Slow query logging', 'site-internals' );
            case 'Slow query threshold':
                return __( 'Slow query threshold', 'site-internals' );
            case 'Socket and, when selected, verified TLS handshake. Protocol success is reported separately.':
                return __( 'Socket and, when selected, verified TLS handshake. Protocol success is reported separately.', 'site-internals' );
            case 'Software reported for this request.':
                return __( 'Software reported for this request.', 'site-internals' );
            case 'Some alerts could not be recorded. Review storage capacity or permissions.':
                return __( 'Some alerts could not be recorded. Review storage capacity or permissions.', 'site-internals' );
            case 'Some declared requirements unavailable':
                return __( 'Some declared requirements unavailable', 'site-internals' );
            case 'Some evidence is incomplete or unverified. Missing data is not a healthy result.':
                return __( 'Some evidence is incomplete or unverified. Missing data is not a healthy result.', 'site-internals' );
            case 'Some historical storage or evidence is unavailable. No complete history can be confirmed. Existing diagnostic records are unchanged.':
                return __( 'Some historical storage or evidence is unavailable. No complete history can be confirmed. Existing diagnostic records are unchanged.', 'site-internals' );
            case 'Some retained observations lack comparison provenance or have no matching retained history point. Earlier coverage is unknown.':
                return __( 'Some retained observations lack comparison provenance or have no matching retained history point. Earlier coverage is unknown.', 'site-internals' );
            case 'Sort buffer':
                return __( 'Sort buffer', 'site-internals' );
            case 'Source':
                return __( 'Source', 'site-internals' );
            case 'Source and completeness':
                return __( 'Source and completeness', 'site-internals' );
            case 'Source and recorded evidence':
                return __( 'Source and recorded evidence', 'site-internals' );
            case 'Source order or measurement chronology is incompatible':
                return __( 'Source order or measurement chronology is incompatible', 'site-internals' );
            case 'Special file entries':
                return __( 'Special file entries', 'site-internals' );
            case 'Special-purpose WordPress drop-in. No matched local description is available.':
                return __( 'Special-purpose WordPress drop-in. No matched local description is available.', 'site-internals' );
            case 'Stable numeric release':
                return __( 'Stable numeric release', 'site-internals' );
            case 'Staging':
                return __( 'Staging', 'site-internals' );
            case 'Stale cached update records':
                return __( 'Stale cached update records', 'site-internals' );
            case 'Stale provider result':
                return __( 'Stale provider result', 'site-internals' );
            case 'Start collecting resource snapshots while you are viewing Infrastructure. Pausing affects only the current page.':
                return __( 'Start collecting resource snapshots while you are viewing Infrastructure. Pausing affects only the current page.', 'site-internals' );
            case 'Started; completion not confirmed':
                return __( 'Started; completion not confirmed', 'site-internals' );
            case 'Statements / sec':
                return __( 'Statements / sec', 'site-internals' );
            case 'Static front page':
                return __( 'Static front page', 'site-internals' );
            case 'Static front page configured':
                return __( 'Static front page configured', 'site-internals' );
            case 'Statistics request response time, excluding connection.':
                return __( 'Statistics request response time, excluding connection.', 'site-internals' );
            case 'Statistics sections':
                return __( 'Statistics sections', 'site-internals' );
            case 'Storage capacity':
                return __( 'Storage capacity', 'site-internals' );
            case 'Storage engine used by default for new tables unless another engine is explicitly requested.':
                return __( 'Storage engine used by default for new tables unless another engine is explicitly requested.', 'site-internals' );
            case 'Storage engines and collations':
                return __( 'Storage engines and collations', 'site-internals' );
            case 'Storage handler':
                return __( 'Storage handler', 'site-internals' );
            case 'Storage measurements':
                return __( 'Storage measurements', 'site-internals' );
            case 'Storage throughput':
                return __( 'Storage throughput', 'site-internals' );
            case 'Stored auto-update selection':
                return __( 'Stored auto-update selection', 'site-internals' );
            case 'Stored auto-update selections':
                return __( 'Stored auto-update selections', 'site-internals' );
            case 'Stored bytes in the selected sample, not PHP memory usage.':
                return __( 'Stored bytes in the selected sample, not PHP memory usage.', 'site-internals' );
            case 'Stored bytes in the selected sample, not the entire options table.':
                return __( 'Stored bytes in the selected sample, not the entire options table.', 'site-internals' );
            case 'Stored database bytes, not measured PHP memory. Newest option IDs first, sorted by size inside each window. Other options may exist; these are not site-wide totals.':
                return __( 'Stored database bytes, not measured PHP memory. Newest option IDs first, sorted by size inside each window. Other options may exist; these are not site-wide totals.', 'site-internals' );
            case 'Stored membership grants':
                return __( 'Stored membership grants', 'site-internals' );
            case 'Stored payload':
                return __( 'Stored payload', 'site-internals' );
            case 'Stored rewrite rules':
                return __( 'Stored rewrite rules', 'site-internals' );
            case 'Stored rules only; rules are not flushed or tested against public URLs.':
                return __( 'Stored rules only; rules are not flushed or tested against public URLs.', 'site-internals' );
            case 'Stores application values in shared memory on the PHP host; it is not automatically a WordPress object cache.':
                return __( 'Stores application values in shared memory on the PHP host; it is not automatically a WordPress object cache.', 'site-internals' );
            case 'Subdomain network configuration':
                return __( 'Subdomain network configuration', 'site-internals' );
            case 'Submission outcome unconfirmed':
                return __( 'Submission outcome unconfirmed', 'site-internals' );
            case 'Sunrise constant enabled':
                return __( 'Sunrise constant enabled', 'site-internals' );
            case 'Supplies common built-in PHP operations for strings, arrays, files and other everyday tasks.':
                return __( 'Supplies common built-in PHP operations for strings, arrays, files and other everyday tasks.', 'site-internals' );
            case 'Supported':
                return __( 'Supported', 'site-internals' );
            case 'Supported configuration detected.':
                return __( 'Supported configuration detected.', 'site-internals' );
            case 'Supports OAuth 1.0 authentication for compatible remote services.':
                return __( 'Supports OAuth 1.0 authentication for compatible remote services.', 'site-internals' );
            case 'Supports arbitrary-size integer arithmetic for mathematical and cryptographic applications.':
                return __( 'Supports arbitrary-size integer arithmetic for mathematical and cryptographic applications.', 'site-internals' );
            case 'Supports translation of application messages using GNU gettext catalogs.':
                return __( 'Supports translation of application messages using GNU gettext catalogs.', 'site-internals' );
            case 'Swap':
                return __( 'Swap', 'site-internals' );
            case 'Swap usage':
                return __( 'Swap usage', 'site-internals' );
            case 'Symbolic links':
                return __( 'Symbolic links', 'site-internals' );
            case 'Symbolic links not followed':
                return __( 'Symbolic links not followed', 'site-internals' );
            case 'Symbolic links observed':
                return __( 'Symbolic links observed', 'site-internals' );
            case 'System load':
                return __( 'System load', 'site-internals' );
            case 'System resources':
                return __( 'System resources', 'site-internals' );
            case 'System workload averages over 1, 5 and 15 minutes.':
                return __( 'System workload averages over 1, 5 and 15 minutes.', 'site-internals' );
            case 'Table definition cache':
                return __( 'Table definition cache', 'site-internals' );
            case 'Table inventory':
                return __( 'Table inventory', 'site-internals' );
            case 'Table is unavailable, has an unsupported engine, unknown size or exceeds the 32 MiB safety limit.':
                return __( 'Table is unavailable, has an unsupported engine, unknown size or exceeds the 32 MiB safety limit.', 'site-internals' );
            case 'Tables not using utf8mb4':
                return __( 'Tables not using utf8mb4', 'site-internals' );
            case 'Tables using other storage engines':
                return __( 'Tables using other storage engines', 'site-internals' );
            case 'Tables with size estimates':
                return __( 'Tables with size estimates', 'site-internals' );
            case 'Tables with unknown collations':
                return __( 'Tables with unknown collations', 'site-internals' );
            case 'Tables with unknown storage engines':
                return __( 'Tables with unknown storage engines', 'site-internals' );
            case 'Target number of open table instances cached by the database server.':
                return __( 'Target number of open table instances cached by the database server.', 'site-internals' );
            case 'Tasks':
                return __( 'Tasks', 'site-internals' );
            case 'Print / Save as PDF':
                return __( 'Print / Save as PDF', 'site-internals' );
            case 'Technical summary':
                return __( 'Technical summary', 'site-internals' );
            case 'Technical table preferences.':
                return __( 'Technical table preferences.', 'site-internals' );
            case 'Technical table · Available first':
                return __( 'Technical table · Available first', 'site-internals' );
            case 'Temporary tables / min':
                return __( 'Temporary tables / min', 'site-internals' );
            case 'Test':
                return __( 'Test', 'site-internals' );
            case 'Test callback observed':
                return __( 'Test callback observed', 'site-internals' );
            case 'Test callback observed after the test window':
                return __( 'Test callback observed after the test window', 'site-internals' );
            case 'Test cancelled':
                return __( 'Test cancelled', 'site-internals' );
            case 'Test compatible WordPress, plugin and theme updates on a staging copy, then test one runtime upgrade at a time.':
                return __( 'Test compatible WordPress, plugin and theme updates on a staging copy, then test one runtime upgrade at a time.', 'site-internals' );
            case 'Test connection':
                return __( 'Test connection', 'site-internals' );
            case 'Test did not return verifiable evidence. Review the relevant native API.':
                return __( 'Test did not return verifiable evidence. Review the relevant native API.', 'site-internals' );
            case 'Test media processing':
                return __( 'Test media processing', 'site-internals' );
            case 'Test object cache':
                return __( 'Test object cache', 'site-internals' );
            case 'Test observation':
                return __( 'Test observation', 'site-internals' );
            case 'Test scheduling not verified':
                return __( 'Test scheduling not verified', 'site-internals' );
            case 'Tested up to':
                return __( 'Tested up to', 'site-internals' );
            case 'Tested-up-to declaration is older':
                return __( 'Tested-up-to declaration is older', 'site-internals' );
            case 'Tests the selected mode once and shows the available measurements. To collect them in Infrastructure, enable monitoring and Save integrations.':
                return __( 'Tests the selected mode once and shows the available measurements. To collect them in Infrastructure, enable monitoring and Save integrations.', 'site-internals' );
            case 'Tests whether text contains characters of particular types, such as letters or digits.':
                return __( 'Tests whether text contains characters of particular types, such as letters or digits.', 'site-internals' );
            case 'Text, UTF-8 and HTML processing':
                return __( 'Text, UTF-8 and HTML processing', 'site-internals' );
            case 'The Site Health capability and, on multisite, super-administrator access are required. No measurements were collected.':
                return __( 'The Site Health capability and, on multisite, super-administrator access are required. No measurements were collected.', 'site-internals' );
            case 'The autoload flag was changed and the unchanged payload verified.':
                return __( 'The autoload flag was changed and the unchanged payload verified.', 'site-internals' );
            case 'The check could not be completed. Missing evidence is not a healthy result.':
                return __( 'The check could not be completed. Missing evidence is not a healthy result.', 'site-internals' );
            case 'The component check could not be verified.':
                return __( 'The component check could not be verified.', 'site-internals' );
            case 'The cooperative diagnostic budget was reached; no verified conclusion is available.':
                return __( 'The cooperative diagnostic budget was reached; no verified conclusion is available.', 'site-internals' );
            case 'The current account has the WordPress Site Health capability.':
                return __( 'The current account has the WordPress Site Health capability.', 'site-internals' );
            case 'The database engine did not report an unqualified OK. Review table status and hosting guidance.':
                return __( 'The database engine did not report an unqualified OK. Review table status and hosting guidance.', 'site-internals' );
            case 'The diagnostic budget was reached before this check could be verified.':
                return __( 'The diagnostic budget was reached before this check could be verified.', 'site-internals' );
            case 'The display setting alone does not establish that errors are visible.':
                return __( 'The display setting alone does not establish that errors are visible.', 'site-internals' );
            case 'The document exceeded the 512 KiB analysis limit. No partial result is presented.':
                return __( 'The document exceeded the 512 KiB analysis limit. No partial result is presented.', 'site-internals' );
            case 'The logging setting does not establish where logs are stored.':
                return __( 'The logging setting does not establish where logs are stored.', 'site-internals' );
            case 'The native editor could not open the fixed image. Review media capabilities.':
                return __( 'The native editor could not open the fixed image. Review media capabilities.', 'site-internals' );
            case 'The operation was not confirmed. Review permissions, stored state and native scheduling before reconciling.':
                return __( 'The operation was not confirmed. Review permissions, stored state and native scheduling before reconciling.', 'site-internals' );
            case 'The outcome could not be confirmed. Inspect the current option and recovery record; do not retry automatically.':
                return __( 'The outcome could not be confirmed. Inspect the current option and recovery record; do not retry automatically.', 'site-internals' );
            case 'The preview or recorded option changed, expired or was already used. Review fresh evidence.':
                return __( 'The preview or recorded option changed, expired or was already used. Review fresh evidence.', 'site-internals' );
            case 'The read-only boundary remains fixed.':
                return __( 'The read-only boundary remains fixed.', 'site-internals' );
            case 'The reported MariaDB branch is past its community maintenance end date (%s). Confirm vendor support and plan a backed-up, tested migration with your host.':
                /* translators: %s is formatted text. */
                return __( 'The reported MariaDB branch is past its community maintenance end date (%s). Confirm vendor support and plan a backed-up, tested migration with your host.', 'site-internals' );
            case 'The reported MariaDB branch was within published community maintenance at measurement time, through %s. Patch status and compatibility remain unverified.':
                /* translators: %s is formatted text. */
                return __( 'The reported MariaDB branch was within published community maintenance at measurement time, through %s. Patch status and compatibility remain unverified.', 'site-internals' );
            case 'The requested database reading is unavailable.':
                return __( 'The requested database reading is unavailable.', 'site-internals' );
            case 'The selected operation was verified. Review the retained result below.':
                return __( 'The selected operation was verified. Review the retained result below.', 'site-internals' );
            case 'The service cards verify independent authorized connections; they do not prove which backend WordPress uses.':
                return __( 'The service cards verify independent authorized connections; they do not prove which backend WordPress uses.', 'site-internals' );
            case 'The service rejected section syntax; one bounded compatibility request was used.':
                return __( 'The service rejected section syntax; one bounded compatibility request was used.', 'site-internals' );
            case 'The target was not inspected by this check.':
                return __( 'The target was not inspected by this check.', 'site-internals' );
            case 'Theme':
                return __( 'Theme', 'site-internals' );
            case 'Theme currently responsible for the presentation of this site.':
                return __( 'Theme currently responsible for the presentation of this site.', 'site-internals' );
            case 'Theme from which the active child theme inherits functionality and templates.':
                return __( 'Theme from which the active child theme inherits functionality and templates.', 'site-internals' );
            case 'Theme inventory':
                return __( 'Theme inventory', 'site-internals' );
            case 'Theme type unverified':
                return __( 'Theme type unverified', 'site-internals' );
            case 'Theme update metadata age':
                return __( 'Theme update metadata age', 'site-internals' );
            case 'Themes':
                return __( 'Themes', 'site-internals' );
            case 'Themes directory':
                return __( 'Themes directory', 'site-internals' );
            case 'These are previously saved results from their original modules, not new functional tests.':
                return __( 'These are previously saved results from their original modules, not new functional tests.', 'site-internals' );
            case 'These explicit tests use small synthetic fixtures. Routine scans only observe configuration. Results are saved for this site and do not certify every WordPress operation.':
                return __( 'These explicit tests use small synthetic fixtures. Routine scans only observe configuration. Results are saved for this site and do not certify every WordPress operation.', 'site-internals' );
            case 'This is scheduled runtime evidence, not an interactive web measurement. An incomplete later attempt may leave earlier usable evidence here.':
                return __( 'This is scheduled runtime evidence, not an interactive web measurement. An incomplete later attempt may leave earlier usable evidence here.', 'site-internals' );
            case 'This marker is normally absent outside maintenance operations.':
                return __( 'This marker is normally absent outside maintenance operations.', 'site-internals' );
            case 'This option is protected or does not meet the safety limits.':
                return __( 'This option is protected or does not meet the safety limits.', 'site-internals' );
            case 'This page is unavailable or could not be validated as a safe public site URL.':
                return __( 'This page is unavailable or could not be validated as a safe public site URL.', 'site-internals' );
            case 'This updates the display only. It never starts or stops passive collection.':
                return __( 'This updates the display only. It never starts or stops passive collection.', 'site-internals' );
            case 'This window alone contains at least 800 KB of autoloaded payload. Review the largest rarely used options with their owning component. This is a review threshold, not a diagnosis of site speed.':
                return __( 'This window alone contains at least 800 KB of autoloaded payload. Review the largest rarely used options with their owning component. This is a review threshold, not a diagnosis of site speed.', 'site-internals' );
            case 'Thread cache':
                return __( 'Thread cache', 'site-internals' );
            case 'Throttled periods':
                return __( 'Throttled periods', 'site-internals' );
            case 'Time':
                return __( 'Time', 'site-internals' );
            case 'Time allowed to parse input data before script execution. A special value can inherit the execution-time limit.':
                return __( 'Time allowed to parse input data before script execution. A special value can inherit the execution-time limit.', 'site-internals' );
            case 'Time of the latest connection attempt, not a stored history.':
                return __( 'Time of the latest connection attempt, not a stored history.', 'site-internals' );
            case 'Time the server waits for a connection handshake before rejecting it.':
                return __( 'Time the server waits for a connection handshake before rejecting it.', 'site-internals' );
            case 'Time zone used by WordPress when displaying dates and scheduling tasks.':
                return __( 'Time zone used by WordPress when displaying dates and scheduling tasks.', 'site-internals' );
            case 'Timeline':
                return __( 'Timeline', 'site-internals' );
            case 'Total capacity':
                return __( 'Total capacity', 'site-internals' );
            case 'Total items stored':
                return __( 'Total items stored', 'site-internals' );
            case 'Transfers data to and from remote services, including HTTP APIs used by plugins and WordPress.':
                return __( 'Transfers data to and from remote services, including HTTP APIs used by plugins and WordPress.', 'site-internals' );
            case 'Transfers files to and from FTP servers. FTPS is available when supported by the build.':
                return __( 'Transfers files to and from FTP servers. FTPS is available when supported by the build.', 'site-internals' );
            case 'Transforms XML documents into other formats using XSLT stylesheets.':
                return __( 'Transforms XML documents into other formats using XSLT stylesheets.', 'site-internals' );
            case 'Transient timeout markers':
                return __( 'Transient timeout markers', 'site-internals' );
            case 'Transport connection':
                return __( 'Transport connection', 'site-internals' );
            case 'Trash retention (days)':
                return __( 'Trash retention (days)', 'site-internals' );
            case 'Trend metric':
                return __( 'Trend metric', 'site-internals' );
            case 'Try a different context, check or period. Older manual results without context are shown in Legacy / unclassified. Missing history is not a healthy result.':
                return __( 'Try a different context, check or period. Older manual results without context are shown in Legacy / unclassified. Missing history is not a healthy result.', 'site-internals' );
            case 'Two short counter samples; not a load average.':
                return __( 'Two short counter samples; not a load average.', 'site-internals' );
            case 'URL and date utilities':
                return __( 'URL and date utilities', 'site-internals' );
            case 'URL includes':
                return __( 'URL includes', 'site-internals' );
            case 'URL structure used for posts and other content.':
                return __( 'URL structure used for posts and other content.', 'site-internals' );
            case 'Unavailable':
                return __( 'Unavailable', 'site-internals' );
            case 'Unavailable / total bytes · not account quota':
                return __( 'Unavailable / total bytes · not account quota', 'site-internals' );
            case 'Unavailable capacity':
                return __( 'Unavailable capacity', 'site-internals' );
            case 'Unavailable file fingerprints':
                return __( 'Unavailable file fingerprints', 'site-internals' );
            case 'Unavailable measurements':
                return __( 'Unavailable measurements', 'site-internals' );
            case 'Unavailable readings':
                return __( 'Unavailable readings', 'site-internals' );
            case 'Unavailable readings (%s)':
                /* translators: %s is formatted text. */
                return __( 'Unavailable readings (%s)', 'site-internals' );
            case 'Understand hosting resources, capacity and existing services.':
                return __( 'Understand hosting resources, capacity and existing services.', 'site-internals' );
            case 'Unexpected inventory entries':
                return __( 'Unexpected inventory entries', 'site-internals' );
            case 'Unfollowed symbolic links':
                return __( 'Unfollowed symbolic links', 'site-internals' );
            case 'Unique known local file sizes':
                return __( 'Unique known local file sizes', 'site-internals' );
            case 'Unique root verified':
                return __( 'Unique root verified', 'site-internals' );
            case 'Unique supported root verified':
                return __( 'Unique supported root verified', 'site-internals' );
            case 'Unknown':
                return __( 'Unknown', 'site-internals' );
            case 'Unknown activation states':
                return __( 'Unknown activation states', 'site-internals' );
            case 'Unknown mode metadata':
                return __( 'Unknown mode metadata', 'site-internals' );
            case 'Unknown operation':
                return __( 'Unknown operation', 'site-internals' );
            case 'Unlimited':
                return __( 'Unlimited', 'site-internals' );
            case 'Unlimited by this setting':
                return __( 'Unlimited by this setting', 'site-internals' );
            case 'Unopened special entries':
                return __( 'Unopened special entries', 'site-internals' );
            case 'Unread':
                return __( 'Unread', 'site-internals' );
            case 'Unreadable observed paths':
                return __( 'Unreadable observed paths', 'site-internals' );
            case 'Unreadable or unverified entries':
                return __( 'Unreadable or unverified entries', 'site-internals' );
            case 'Unreadable paths':
                return __( 'Unreadable paths', 'site-internals' );
            case 'Unreadable, oversized, changed or budget-limited regular files remain unverified.':
                return __( 'Unreadable, oversized, changed or budget-limited regular files remain unverified.', 'site-internals' );
            case 'Unverifiable inventory observations':
                return __( 'Unverifiable inventory observations', 'site-internals' );
            case 'Unverified':
                return __( 'Unverified', 'site-internals' );
            case 'Unverified activation references':
                return __( 'Unverified activation references', 'site-internals' );
            case 'Unverified dependency references':
                return __( 'Unverified dependency references', 'site-internals' );
            case 'Unverified files':
                return __( 'Unverified files', 'site-internals' );
            case 'Unverified membership records':
                return __( 'Unverified membership records', 'site-internals' );
            case 'Unverified minimums':
                return __( 'Unverified minimums', 'site-internals' );
            case 'Unverified observations':
                return __( 'Unverified observations', 'site-internals' );
            case 'Unverified or not checked':
                return __( 'Unverified or not checked', 'site-internals' );
            case 'Unverified update preferences':
                return __( 'Unverified update preferences', 'site-internals' );
            case 'Unverified update records':
                return __( 'Unverified update records', 'site-internals' );
            case 'Up to 100 notifications, retained for 30 days with bounded cleanup. Unchanged issues do not create repeated alerts.':
                return __( 'Up to 100 notifications, retained for 30 days with bounded cleanup. Unchanged issues do not create repeated alerts.', 'site-internals' );
            case 'Up to 100 recognized WordPress core events are retained from the bounded inventory. Custom events are counted only; arguments and custom names are not stored. Lateness is not proof of failure.':
                return __( 'Up to 100 recognized WordPress core events are retained from the bounded inventory. Custom events are counted only; arguments and custom names are not stored. Lateness is not proof of failure.', 'site-internals' );
            case 'Up to 12 samples in this browser page only. Different scopes are not combined. Missing readings remain gaps. Reloading or leaving the page clears the trend.':
                return __( 'Up to 12 samples in this browser page only. Different scopes are not combined. Missing readings remain gaps. Reloading or leaving the page clears the trend.', 'site-internals' );
            case 'Up to twelve five-minute aggregate slots per workload and one lifetime extrema row. No individual requests.':
                return __( 'Up to twelve five-minute aggregate slots per workload and one lifetime extrema row. No individual requests.', 'site-internals' );
            case 'Up to twenty stored results for this check, including the latest attempt and previous usable evidence. Dates are retained; old records are not fresh assessments.':
                return __( 'Up to twenty stored results for this check, including the latest attempt and previous usable evidence. Dates are retained; old records are not fresh assessments.', 'site-internals' );
            case 'Update':
                return __( 'Update', 'site-internals' );
            case 'Update policy':
                return __( 'Update policy', 'site-internals' );
            case 'Update reported':
                return __( 'Update reported', 'site-internals' );
            case 'Updater policy filter':
                return __( 'Updater policy filter', 'site-internals' );
            case 'Updates':
                return __( 'Updates', 'site-internals' );
            case 'Updates reported':
                return __( 'Updates reported', 'site-internals' );
            case 'Updates reported by fresh cache':
                return __( 'Updates reported by fresh cache', 'site-internals' );
            case 'Upgrade advisor':
                return __( 'Upgrade advisor', 'site-internals' );
            case 'Upgrade directory':
                return __( 'Upgrade directory', 'site-internals' );
            case 'Upgrade directory present':
                return __( 'Upgrade directory present', 'site-internals' );
            case 'Upload configuration':
                return __( 'Upload configuration', 'site-internals' );
            case 'Upload limit':
                return __( 'Upload limit', 'site-internals' );
            case 'Upload limit: %1$s; POST limit: %2$s; execution limit: %3$s seconds; input variables: %4$s. Zero execution time means no PHP execution-time limit. Zero POST limit may disable that limit for some content types. Web server and host limits can still apply.':
                /* translators: %1$s is formatted text; %2$s is formatted text; %3$s is formatted text; %4$s is formatted text. */
                return __( 'Upload limit: %1$s; POST limit: %2$s; execution limit: %3$s seconds; input variables: %4$s. Zero execution time means no PHP execution-time limit. Zero POST limit may disable that limit for some content types. Web server and host limits can still apply.', 'site-internals' );
            case 'Uploads directory':
                return __( 'Uploads directory', 'site-internals' );
            case 'Upstream PHP security support ends':
                return __( 'Upstream PHP security support ends', 'site-internals' );
            case 'Upstream active support':
                return __( 'Upstream active support', 'site-internals' );
            case 'Upstream branch support date; distribution backports and installed patches are not assessed.':
                return __( 'Upstream branch support date; distribution backports and installed patches are not assessed.', 'site-internals' );
            case 'Upstream security-only support':
                return __( 'Upstream security-only support', 'site-internals' );
            case 'Uptime':
                return __( 'Uptime', 'site-internals' );
            case 'Use credentials and transport from the approved configuration. Passwords are never displayed or saved here. TLS certificates must be verified.':
                return __( 'Use credentials and transport from the approved configuration. Passwords are never displayed or saved here. TLS certificates must be verified.', 'site-internals' );
            case 'Use native plugin administration':
                return __( 'Use native plugin administration', 'site-internals' );
            case 'Used / limit':
                return __( 'Used / limit', 'site-internals' );
            case 'Used and wasted bytes divided by total capacity.':
                return __( 'Used and wasted bytes divided by total capacity.', 'site-internals' );
            case 'Used memory':
                return __( 'Used memory', 'site-internals' );
            case 'Used plus free plus wasted bytes.':
                return __( 'Used plus free plus wasted bytes.', 'site-internals' );
            case 'Used versus total visible RAM.':
                return __( 'Used versus total visible RAM.', 'site-internals' );
            case 'User capability filter registered':
                return __( 'User capability filter registered', 'site-internals' );
            case 'Users with administrator role (aggregate)':
                return __( 'Users with administrator role (aggregate)', 'site-internals' );
            case 'Uses ICU to support locale-aware formatting, Unicode operations and internationalized text.':
                return __( 'Uses ICU to support locale-aware formatting, Unicode operations and internationalized text.', 'site-internals' );
            case 'Uses maximum execution time':
                return __( 'Uses maximum execution time', 'site-internals' );
            case 'Uses recently cached update metadata, not a new update request.':
                return __( 'Uses recently cached update metadata, not a new update request.', 'site-internals' );
            case 'Valid':
                return __( 'Valid', 'site-internals' );
            case 'Valid for five minutes.':
                return __( 'Valid for five minutes.', 'site-internals' );
            case 'Value':
                return __( 'Value', 'site-internals' );
            case 'Value reported by the information collector. No more specific explanation is available in this build.':
                return __( 'Value reported by the information collector. No more specific explanation is available in this build.', 'site-internals' );
            case 'Verification':
                return __( 'Verification', 'site-internals' );
            case 'Verified operation completed':
                return __( 'Verified operation completed', 'site-internals' );
            case 'Verify an unambiguous supported local root for one retained component identity. This is not attribution of runtime behavior or frontend performance.':
                return __( 'Verify an unambiguous supported local root for one retained component identity. This is not attribution of runtime behavior or frontend performance.', 'site-internals' );
            case 'Verify key website functions, administration, errors and performance before applying the tested change to production. Keep a rollback plan.':
                return __( 'Verify key website functions, administration, errors and performance before applying the tested change to production. Keep a rollback plan.', 'site-internals' );
            case 'Version':
                return __( 'Version', 'site-internals' );
            case 'Version of PHP executing this WordPress request, which can differ from the command-line PHP version.':
                return __( 'Version of PHP executing this WordPress request, which can differ from the command-line PHP version.', 'site-internals' );
            case 'Version of the GD image-processing library.':
                return __( 'Version of the GD image-processing library.', 'site-internals' );
            case 'Version of the PHP Imagick extension.':
                return __( 'Version of the PHP Imagick extension.', 'site-internals' );
            case 'Version of the Zend Engine that interprets and executes PHP code.':
                return __( 'Version of the Zend Engine that interprets and executes PHP code.', 'site-internals' );
            case 'Version of the cURL library reported by PHP, not the PHP extension version.':
                return __( 'Version of the cURL library reported by PHP, not the PHP extension version.', 'site-internals' );
            case 'Version of the client library used by PHP to communicate with the database.':
                return __( 'Version of the client library used by PHP to communicate with the database.', 'site-internals' );
            case 'Version of the underlying ImageMagick library.':
                return __( 'Version of the underlying ImageMagick library.', 'site-internals' );
            case 'Version-level advisory records grouped by shared CVE where possible; not a count of successful exploits.':
                return __( 'Version-level advisory records grouped by shared CVE where possible; not a count of successful exploits.', 'site-internals' );
            case 'Versions observed':
                return __( 'Versions observed', 'site-internals' );
            case 'Very frequent display requests may increase server load. Save preferences below.':
                return __( 'Very frequent display requests may increase server load. Save preferences below.', 'site-internals' );
            case 'Very short intervals may increase server load. A request must finish before the next refresh.':
                return __( 'Very short intervals may increase server load. A request must finish before the next refresh.', 'site-internals' );
            case 'View recorded history':
                return __( 'View recorded history', 'site-internals' );
            case 'Visible OS':
                return __( 'Visible OS', 'site-internals' );
            case 'Visible OS / cgroup':
                return __( 'Visible OS / cgroup', 'site-internals' );
            case 'Visible OS and optional cgroup, not inferred hosting plan.':
                return __( 'Visible OS and optional cgroup, not inferred hosting plan.', 'site-internals' );
            case 'Visible OS total minus available memory, or current cgroup usage and local limit; not an account memory allowance.':
                return __( 'Visible OS total minus available memory, or current cgroup usage and local limit; not an account memory allowance.', 'site-internals' );
            case 'Visible OS · 1 / 5 / 15 min':
                return __( 'Visible OS · 1 / 5 / 15 min', 'site-internals' );
            case 'Visible logical CPU count or local cgroup quota, not an account plan.':
                return __( 'Visible logical CPU count or local cgroup quota, not an account plan.', 'site-internals' );
            case 'Visible logical CPUs':
                return __( 'Visible logical CPUs', 'site-internals' );
            case 'Visible network namespace':
                return __( 'Visible network namespace', 'site-internals' );
            case 'Visible runtime':
                return __( 'Visible runtime', 'site-internals' );
            case 'Visible site core tables':
                return __( 'Visible site core tables', 'site-internals' );
            case 'Visible site core tables: %1$d of %2$d. Reported data and index size: %3$s, for tables with available estimates only. Missing or hidden metadata is not proof of missing tables. Review engine and collation differences before considering changes.':
                /* translators: %1$d is a numeric count or measurement; %2$d is a numeric count or measurement; %3$s is formatted text. */
                return __( 'Visible site core tables: %1$d of %2$d. Reported data and index size: %3$s, for tables with available estimates only. Missing or hidden metadata is not proof of missing tables. Review engine and collation differences before considering changes.', 'site-internals' );
            case 'Visited filesystem entries':
                return __( 'Visited filesystem entries', 'site-internals' );
            case 'Vulnerabilities':
                return __( 'Vulnerabilities', 'site-internals' );
            case 'WP Internals':
            case 'Site Internals':
                return __( 'Site Internals', 'site-internals' );
            case 'WP Internals network activated':
            case 'Site Internals network activated':
                return __( 'Site Internals network activated', 'site-internals' );
            case 'WP memory limit':
                return __( 'WP memory limit', 'site-internals' );
            case 'WP-CLI context':
                return __( 'WP-CLI context', 'site-internals' );
            case 'WP-Cron context':
                return __( 'WP-Cron context', 'site-internals' );
            case 'WPVulnerability last usable':
                return __( 'WPVulnerability last usable', 'site-internals' );
            case 'Wait for the current browser request to finish.':
                return __( 'Wait for the current browser request to finish.', 'site-internals' );
            case 'Warning':
                return __( 'Warning', 'site-internals' );
            case 'Warnings and critical findings':
                return __( 'Warnings and critical findings', 'site-internals' );
            case 'Wasted bytes / total capacity':
                return __( 'Wasted bytes / total capacity', 'site-internals' );
            case 'Wasted bytes divided by total capacity.':
                return __( 'Wasted bytes divided by total capacity.', 'site-internals' );
            case 'Wasted memory':
                return __( 'Wasted memory', 'site-internals' );
            case 'Wasted share':
                return __( 'Wasted share', 'site-internals' );
            case 'Web runtime':
                return __( 'Web runtime', 'site-internals' );
            case 'Web server':
                return __( 'Web server', 'site-internals' );
            case 'Web server and runtime':
                return __( 'Web server and runtime', 'site-internals' );
            case 'Web server software reported to PHP for the current request.':
                return __( 'Web server software reported to PHP for the current request.', 'site-internals' );
            case 'Website':
                return __( 'Website', 'site-internals' );
            case 'Website declared by the parent theme author.':
                return __( 'Website declared by the parent theme author.', 'site-internals' );
            case 'Website declared by the theme author, not necessarily the product page.':
                return __( 'Website declared by the theme author, not necessarily the product page.', 'site-internals' );
            case 'When comparing changes, repeat the same inspection and check the affected site functionality. Use the existing database checks for transient, revision and table observations; maintenance remains separately authorized.':
                return __( 'When comparing changes, repeat the same inspection and check the affected site functionality. Use the existing database checks for transient, revision and table observations; maintenance remains separately authorized.', 'site-internals' );
            case 'When the cap is reached, the selected rows are not necessarily the complete dataset.':
                return __( 'When the cap is reached, the selected rows are not necessarily the complete dataset.', 'site-internals' );
            case 'Whether OPcache bytecode caching is configured to be enabled for this PHP runtime.':
                return __( 'Whether OPcache bytecode caching is configured to be enabled for this PHP runtime.', 'site-internals' );
            case 'Whether OPcache checks source-file modification times to detect changed scripts.':
                return __( 'Whether OPcache checks source-file modification times to detect changed scripts.', 'site-internals' );
            case 'Whether OPcache is configured for command-line PHP as well.':
                return __( 'Whether OPcache is configured for command-line PHP as well.', 'site-internals' );
            case 'Whether PHP accepts HTTP file uploads.':
                return __( 'Whether PHP accepts HTTP file uploads.', 'site-internals' );
            case 'Whether PHP accepts session identifiers only from cookies rather than other input sources.':
                return __( 'Whether PHP accepts session identifiers only from cookies rather than other input sources.', 'site-internals' );
            case 'Whether PHP exposes version-identifying information in applicable HTTP headers.':
                return __( 'Whether PHP exposes version-identifying information in applicable HTTP headers.', 'site-internals' );
            case 'Whether PHP formats displayed error messages with HTML markup.':
                return __( 'Whether PHP formats displayed error messages with HTML markup.', 'site-internals' );
            case 'Whether PHP is configured to log errors.':
                return __( 'Whether PHP is configured to log errors.', 'site-internals' );
            case 'Whether PHP is configured to propagate session identifiers in URLs.':
                return __( 'Whether PHP is configured to propagate session identifiers in URLs.', 'site-internals' );
            case 'Whether PHP permits URL-aware wrappers for include operations; available only on supporting versions.':
                return __( 'Whether PHP permits URL-aware wrappers for include operations; available only on supporting versions.', 'site-internals' );
            case 'Whether PHP refuses uninitialized session identifiers when supported by the handler.':
                return __( 'Whether PHP refuses uninitialized session identifiers when supported by the handler.', 'site-internals' );
            case 'Whether PHP session cookies are marked for transmission over secure connections.':
                return __( 'Whether PHP session cookies are marked for transmission over secure connections.', 'site-internals' );
            case 'Whether PHP session cookies are marked inaccessible to client-side scripts through ordinary cookie APIs.':
                return __( 'Whether PHP session cookies are marked inaccessible to client-side scripts through ordinary cookie APIs.', 'site-internals' );
            case 'Whether PHP was built with thread-safety support for compatible execution environments.':
                return __( 'Whether PHP was built with thread-safety support for compatible execution environments.', 'site-internals' );
            case 'Whether URL-aware stream wrappers can open supported remote resources.':
                return __( 'Whether URL-aware stream wrappers can open supported remote resources.', 'site-internals' );
            case 'Whether WordPress debug logging is configured; the log location and contents are not displayed.':
                return __( 'Whether WordPress debug logging is configured; the log location and contents are not displayed.', 'site-internals' );
            case 'Whether WordPress reports access to the PHP function for reading INI settings.':
                return __( 'Whether WordPress reports access to the PHP function for reading INI settings.', 'site-internals' );
            case 'Whether WordPress reports its installation directory writable by the current runtime.':
                return __( 'Whether WordPress reports its installation directory writable by the current runtime.', 'site-internals' );
            case 'Whether WordPress reports support for human-readable rewritten URLs.':
                return __( 'Whether WordPress reports support for human-readable rewritten URLs.', 'site-internals' );
            case 'Whether WordPress reports that an external object-cache implementation is in use, not a measured cache hit rate.':
                return __( 'Whether WordPress reports that an external object-cache implementation is in use, not a measured cache hit rate.', 'site-internals' );
            case 'Whether WordPress reports that the site uses HTTPS; this is not an independent certificate test.':
                return __( 'Whether WordPress reports that the site uses HTTPS; this is not an independent certificate test.', 'site-internals' );
            case 'Whether a directory-access restriction is configured. The restricted directory list is not displayed.':
                return __( 'Whether a directory-access restriction is configured. The restricted directory list is not displayed.', 'site-internals' );
            case 'Whether a physical robots.txt file is reported rather than solely the virtual WordPress response.':
                return __( 'Whether a physical robots.txt file is reported rather than solely the virtual WordPress response.', 'site-internals' );
            case 'Whether an explicit PHP disabled-functions list is configured. The list itself is not displayed.':
                return __( 'Whether an explicit PHP disabled-functions list is configured. The list itself is not displayed.', 'site-internals' );
            case 'Whether an explicit PHP error-log destination is configured. Its actual path is not displayed.':
                return __( 'Whether an explicit PHP error-log destination is configured. Its actual path is not displayed.', 'site-internals' );
            case 'Whether database instrumentation through Performance Schema is enabled.':
                return __( 'Whether database instrumentation through Performance Schema is enabled.', 'site-internals' );
            case 'Whether documentation comments are retained in cached scripts; some libraries depend on them.':
                return __( 'Whether documentation comments are retained in cached scripts; some libraries depend on them.', 'site-internals' );
            case 'Whether native information indicates extra rules in the Apache-style .htaccess file, when applicable.':
                return __( 'Whether native information indicates extra rules in the Apache-style .htaccess file, when applicable.', 'site-internals' );
            case 'Whether the PHP binary was compiled as a debugging build.':
                return __( 'Whether the PHP binary was compiled as a debugging build.', 'site-internals' );
            case 'Whether the WordPress fonts directory is writable by the current runtime.':
                return __( 'Whether the WordPress fonts directory is writable by the current runtime.', 'site-internals' );
            case 'Whether the content directory is writable by the current runtime.':
                return __( 'Whether the content directory is writable by the current runtime.', 'site-internals' );
            case 'Whether the conventional plugins directory is writable by the current runtime.':
                return __( 'Whether the conventional plugins directory is writable by the current runtime.', 'site-internals' );
            case 'Whether the global slow-query logging setting is enabled. No query text or log locations are collected.':
                return __( 'Whether the global slow-query logging setting is enabled. No query text or log locations are collected.', 'site-internals' );
            case 'Whether the must-use plugins directory is writable by the current runtime.':
                return __( 'Whether the must-use plugins directory is writable by the current runtime.', 'site-internals' );
            case 'Whether the native collector reports ImageMagick integration available.':
                return __( 'Whether the native collector reports ImageMagick integration available.', 'site-internals' );
            case 'Whether the native collector reports the Suhosin PHP hardening extension.':
                return __( 'Whether the native collector reports the Suhosin PHP hardening extension.', 'site-internals' );
            case 'Whether the themes directory is writable by the current runtime.':
                return __( 'Whether the themes directory is writable by the current runtime.', 'site-internals' );
            case 'Whether the uploads directory is writable by the current runtime.':
                return __( 'Whether the uploads directory is writable by the current runtime.', 'site-internals' );
            case 'Whether this installation manages a network of WordPress sites.':
                return __( 'Whether this installation manages a network of WordPress sites.', 'site-internals' );
            case 'Whether visitors may register accounts through WordPress.':
                return __( 'Whether visitors may register accounts through WordPress.', 'site-internals' );
            case 'Width of PHP integers on this build, not a measurement of installed RAM.':
                return __( 'Width of PHP integers on this build, not a measurement of installed RAM.', 'site-internals' );
            case 'With matching advisories':
                return __( 'With matching advisories', 'site-internals' );
            case 'WordPress':
                return __( 'WordPress', 'site-internals' );
            case 'WordPress Cron is best-effort. Low traffic or hosting restrictions may delay execution. Intervals use elapsed hours, not a fixed wall-clock time. No external requests, repairs or complete Deep scans are scheduled.':
                return __( 'WordPress Cron is best-effort. Low traffic or hosting restrictions may delay execution. Intervals use elapsed hours, not a fixed wall-clock time. No external requests, repairs or complete Deep scans are scheduled.', 'site-internals' );
            case 'WordPress admin files':
                return __( 'WordPress admin files', 'site-internals' );
            case 'WordPress administration memory limit':
                return __( 'WordPress administration memory limit', 'site-internals' );
            case 'WordPress cache setting enabled':
                return __( 'WordPress cache setting enabled', 'site-internals' );
            case 'WordPress can construct REST API URLs. This is not a connectivity test.':
                return __( 'WordPress can construct REST API URLs. This is not a connectivity test.', 'site-internals' );
            case 'WordPress classification translated into WP Internals terminology.':
            case 'WordPress classification translated into Site Internals terminology.':
                return __( 'WordPress classification translated into Site Internals terminology.', 'site-internals' );
            case 'WordPress constants':
                return __( 'WordPress constants', 'site-internals' );
            case 'WordPress constants, maintenance and caching':
                return __( 'WordPress constants, maintenance and caching', 'site-internals' );
            case 'WordPress database connection':
                return __( 'WordPress database connection', 'site-internals' );
            case 'WordPress debugging':
                return __( 'WordPress debugging', 'site-internals' );
            case 'WordPress development mode configured':
                return __( 'WordPress development mode configured', 'site-internals' );
            case 'WordPress directory':
                return __( 'WordPress directory', 'site-internals' );
            case 'WordPress file inventory':
                return __( 'WordPress file inventory', 'site-internals' );
            case 'WordPress file modifications permitted':
                return __( 'WordPress file modifications permitted', 'site-internals' );
            case 'WordPress filesystem':
                return __( 'WordPress filesystem', 'site-internals' );
            case 'WordPress includes':
                return __( 'WordPress includes', 'site-internals' );
            case 'WordPress installation':
                return __( 'WordPress installation', 'site-internals' );
            case 'WordPress may legitimately load its configuration file from the parent directory.':
                return __( 'WordPress may legitimately load its configuration file from the parent directory.', 'site-internals' );
            case 'WordPress memory limit':
                return __( 'WordPress memory limit', 'site-internals' );
            case 'WordPress object cache':
                return __( 'WordPress object cache', 'site-internals' );
            case 'WordPress readiness':
                return __( 'WordPress readiness', 'site-internals' );
            case 'WordPress reports an external cache integration, not connectivity.':
                return __( 'WordPress reports an external cache integration, not connectivity.', 'site-internals' );
            case 'WordPress request':
                return __( 'WordPress request', 'site-internals' );
            case 'WordPress requirements':
                return __( 'WordPress requirements', 'site-internals' );
            case 'WordPress root':
                return __( 'WordPress root', 'site-internals' );
            case 'WordPress root writable':
                return __( 'WordPress root writable', 'site-internals' );
            case 'WordPress running':
                return __( 'WordPress running', 'site-internals' );
            case 'WordPress storage breakdown':
                return __( 'WordPress storage breakdown', 'site-internals' );
            case 'WordPress version':
                return __( 'WordPress version', 'site-internals' );
            case 'WordPress visibility preference, not proof that search engines index this site.':
                return __( 'WordPress visibility preference, not proof that search engines index this site.', 'site-internals' );
            case 'WordPress.org connection':
                return __( 'WordPress.org connection', 'site-internals' );
            case 'WordPress.org update-service attempt':
                return __( 'WordPress.org update-service attempt', 'site-internals' );
            case 'World-writable paths':
                return __( 'World-writable paths', 'site-internals' );
            case 'Writable paths':
                return __( 'Writable paths', 'site-internals' );
            case 'Writable sampled paths':
                return __( 'Writable sampled paths', 'site-internals' );
            case 'Writes structured XML documents through a streaming interface.':
                return __( 'Writes structured XML documents through a streaming interface.', 'site-internals' );
            case 'XML-RPC enabled filter registered':
                return __( 'XML-RPC enabled filter registered', 'site-internals' );
            case 'XML-RPC filter':
                return __( 'XML-RPC filter', 'site-internals' );
            case 'Y-m-d H:i:s':
                return __( 'Y-m-d H:i:s', 'site-internals' );
            case 'Yes':
                return __( 'Yes', 'site-internals' );
            case 'Zero can disable this limit for some content types; host limits still apply.':
                return __( 'Zero can disable this limit for some content types; host limits still apply.', 'site-internals' );
            case 'Zero means PHP does not impose an execution-time limit here.':
                return __( 'Zero means PHP does not impose an execution-time limit here.', 'site-internals' );
            case 'Zero total means not configured, not an unknown measurement.':
                return __( 'Zero total means not configured, not an unknown measurement.', 'site-internals' );
            case 'cURL version':
                return __( 'cURL version', 'site-internals' );
            case 'cgroup v2 visible':
                return __( 'cgroup v2 visible', 'site-internals' );
            case 'cores (cgroup quota)':
                return __( 'cores (cgroup quota)', 'site-internals' );
            case 'files observed':
                return __( 'files observed', 'site-internals' );
            case 'panel disclosure':
                return __( 'panel disclosure', 'site-internals' );
            case 'panel related':
                return __( 'panel related', 'site-internals' );
            case 'panel stack':
                return __( 'panel stack', 'site-internals' );
            case 'rotate(-90 60 60)':
                return __( 'rotate(-90 60 60)', 'site-internals' );
            case 'visible logical CPUs':
                return __( 'visible logical CPUs', 'site-internals' );
            case 'zend opcache':
                return __( 'zend opcache', 'site-internals' );
            default:
                return $text;
        }
    }
}
