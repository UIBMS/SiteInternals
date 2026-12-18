<?php
namespace UIBMS\WPInternals\Admin;
if (!defined('ABSPATH')) { exit; }

/** Static gettext catalogue for text selected from fixed presentation maps. */
final class TextCatalog
{
    public static function get(string $text): string
    {
        switch ($text) {
            case ' /s':
                return __(' /s', 'wp-internals');
            case ' KB/s':
                return __(' KB/s', 'wp-internals');
            case ' MiB':
                return __(' MiB', 'wp-internals');
            case ' UTC':
                return __(' UTC', 'wp-internals');
            case ' UTC · ':
                return __(' UTC · ', 'wp-internals');
            case ' and native maintenance':
                return __(' and native maintenance', 'wp-internals');
            case ' checked':
                return __(' checked', 'wp-internals');
            case ' disabled':
                return __(' disabled', 'wp-internals');
            case ' h':
                return __(' h', 'wp-internals');
            case ' memory':
                return __(' memory', 'wp-internals');
            case ' ms':
                return __(' ms', 'wp-internals');
            case ' open':
                return __(' open', 'wp-internals');
            case ' s':
                return __(' s', 'wp-internals');
            case ' selected':
                return __(' selected', 'wp-internals');
            case '%1$d loaded / %2$d not loaded':
                /* translators: %1$d is a numeric count or measurement; %2$d is a numeric count or measurement. */
                return __('%1$d loaded / %2$d not loaded', 'wp-internals');
            case '%1$s: %2$s':
                /* translators: %1$s is formatted text; %2$s is formatted text. */
                return __('%1$s: %2$s', 'wp-internals');
            case '%d / %d records observed · %d page(s)':
                /* translators: %1$d is a numeric count or measurement; %2$d is a numeric count or measurement; %3$d is a numeric count or measurement. */
                return __('%1$d / %2$d records observed · %3$d page(s)', 'wp-internals');
            case '%d / %d records, %d pages':
                /* translators: %1$d is a numeric count or measurement; %2$d is a numeric count or measurement; %3$d is a numeric count or measurement. */
                return __('%1$d / %2$d records, %3$d pages', 'wp-internals');
            case '%d / 7 recorded checks':
                /* translators: %d is a numeric count or measurement. */
                return __('%d / 7 recorded checks', 'wp-internals');
            case '%d advisory records reported for the stored core version.':
                /* translators: %d is a numeric count or measurement. */
                return __('%d advisory records reported for the stored core version.', 'wp-internals');
            case '%d available':
                /* translators: %d is a numeric count or measurement. */
                return __('%d available', 'wp-internals');
            case '%d eligible public identities. One request at a time; stops when the page is hidden or the provider is unavailable.':
                /* translators: %d is a numeric count or measurement. */
                return __('%d eligible public identities. One request at a time; stops when the page is hidden or the provider is unavailable.', 'wp-internals');
            case '%d entries shown':
                /* translators: %d is a numeric count or measurement. */
                return __('%d entries shown', 'wp-internals');
            case '%d entry shown':
                /* translators: %d is a numeric count or measurement. */
                return __('%d entry shown', 'wp-internals');
            case '%d fields shown':
                /* translators: %d is a numeric count or measurement. */
                return __('%d fields shown', 'wp-internals');
            case '%d not checked yet':
                /* translators: %d is a numeric count or measurement. */
                return __('%d not checked yet', 'wp-internals');
            case '%d observed requests · last 60 minutes · gaps are unmeasured':
                /* translators: %d is a numeric count or measurement. */
                return __('%d observed requests · last 60 minutes · gaps are unmeasured', 'wp-internals');
            case '%d options have unrecognized autoload flags.':
                /* translators: %d is a numeric count or measurement. */
                return __('%d options have unrecognized autoload flags.', 'wp-internals');
            case '%d paths observed · %d files hashed · %d hashes unavailable · %d permission/access observations':
                /* translators: %1$d is a numeric count or measurement; %2$d is a numeric count or measurement; %3$d is a numeric count or measurement; %4$d is a numeric count or measurement. */
                return __('%1$d paths observed · %2$d files hashed · %3$d hashes unavailable · %4$d permission/access observations', 'wp-internals');
            case '%d previewed targets; %d rows examined in this window; %.2f KiB of selected payload (estimate).':
                /* translators: %d is a numeric count or measurement; %d is a numeric count or measurement; %.2f is a decimal measurement. */
                return __('%d previewed targets; %d rows examined in this window; %.2f KiB of selected payload (estimate).', 'wp-internals');
            case '%d records · Page %d of %d':
                /* translators: %1$d is a numeric count or measurement; %2$d is a numeric count or measurement; %3$d is a numeric count or measurement. */
                return __('%1$d records · Page %2$d of %3$d', 'wp-internals');
            case '%d retained observations in this selection.':
                /* translators: %d is a numeric count or measurement. */
                return __('%d retained observations in this selection.', 'wp-internals');
            case '%d retained rows match this selection.':
                /* translators: %d is a numeric count or measurement. */
                return __('%d retained rows match this selection.', 'wp-internals');
            case '%d unavailable':
                /* translators: %d is a numeric count or measurement. */
                return __('%d unavailable', 'wp-internals');
            case '%d unverified':
                /* translators: %d is a numeric count or measurement. */
                return __('%d unverified', 'wp-internals');
            case '%d.%d.%d':
                /* translators: %d is a numeric count or measurement; %d is a numeric count or measurement; %d is a numeric count or measurement. */
                return __('%d.%d.%d', 'wp-internals');
            case '%s of %s':
                /* translators: %s is formatted text; %s is formatted text. */
                return __('%s of %s', 'wp-internals');
            case '%s of 5 returned metrics':
                /* translators: %s is formatted text. */
                return __('%s of 5 returned metrics', 'wp-internals');
            case '%s regular files observed; %s entries examined.':
                /* translators: %s is formatted text; %s is formatted text. */
                return __('%s regular files observed; %s entries examined.', 'wp-internals');
            case '.htaccess present':
                return __('.htaccess present', 'wp-internals');
            case '0 B':
                return __('0 B', 'wp-internals');
            case '1% (low overhead candidate)':
                return __('1% (low overhead candidate)', 'wp-internals');
            case '100% (higher load)':
                return __('100% (higher load)', 'wp-internals');
            case '12 browser-page samples':
                return __('12 browser-page samples', 'wp-internals');
            case '12 samples':
                return __('12 samples', 'wp-internals');
            case 'A base element is present; relative asset resolution was withheld.':
                return __('A base element is present; relative asset resolution was withheld.', 'wp-internals');
            case 'A callback can be registered only in a cron context. This is not evidence of an orphaned event.':
                return __('A callback can be registered only in a cron context. This is not evidence of an orphaned event.', 'wp-internals');
            case 'A change was recorded as started; completion has not been confirmed.':
                return __('A change was recorded as started; completion has not been confirmed.', 'wp-internals');
            case 'A complete successful HTML response was unavailable. Redirects are not followed.':
                return __('A complete successful HTML response was unavailable. Redirects are not followed.', 'wp-internals');
            case 'A loaded client class is evidence of client availability only.':
                return __('A loaded client class is evidence of client availability only.', 'wp-internals');
            case 'A loaded client does not prove that the cache server is connected.':
                return __('A loaded client does not prove that the cache server is connected.', 'wp-internals');
            case 'A new preview replaces the previous one. Each next window requires explicit preview and confirmation.':
                return __('A new preview replaces the previous one. Each next window requires explicit preview and confirmation.', 'wp-internals');
            case 'A recent corruption indication from the selected table check is required.':
                return __('A recent corruption indication from the selected table check is required.', 'wp-internals');
            case 'A scheduled PHP lifecycle observation reported an approaching support end date.':
                return __('A scheduled PHP lifecycle observation reported an approaching support end date.', 'wp-internals');
            case 'A scheduled PHP lifecycle observation reported an upstream security-support end date in the past.':
                return __('A scheduled PHP lifecycle observation reported an upstream security-support end date in the past.', 'wp-internals');
            case 'A scheduled check reported an issue. Review the retained scheduled evidence and its timestamp.':
                return __('A scheduled check reported an issue. Review the retained scheduled evidence and its timestamp.', 'wp-internals');
            case 'A scheduled database lifecycle observation reported a branch past its community maintenance end date.':
                return __('A scheduled database lifecycle observation reported a branch past its community maintenance end date.', 'wp-internals');
            case 'A simple SELECT 1 round trip, including local query overhead. Not connection establishment or average application query latency.':
                return __('A simple SELECT 1 round trip, including local query overhead. Not connection establishment or average application query latency.', 'wp-internals');
            case 'A simple query completed in %s ms. This includes local query overhead, not connection establishment or a workload benchmark.':
                /* translators: %s is formatted text. */
                return __('A simple query completed in %s ms. This includes local query overhead, not connection establishment or a workload benchmark.', 'wp-internals');
            case 'A timeout marker does not establish that a corresponding value exists or deletion is safe.':
                return __('A timeout marker does not establish that a corresponding value exists or deletion is safe.', 'wp-internals');
            case 'AJAX':
                return __('AJAX', 'wp-internals');
            case 'APCu':
                return __('APCu', 'wp-internals');
            case 'APCu entries':
                return __('APCu entries', 'wp-internals');
            case 'APCu instance':
                return __('APCu instance', 'wp-internals');
            case 'APCu memory':
                return __('APCu memory', 'wp-internals');
            case 'About advisory checks':
                return __('About advisory checks', 'wp-internals');
            case 'About diagnostics':
                return __('About diagnostics', 'wp-internals');
            case 'About native maintenance':
                return __('About native maintenance', 'wp-internals');
            case 'Absolute filesystem location of the installed WordPress application. It is a server path, not a web address.':
                return __('Absolute filesystem location of the installed WordPress application. It is a server path, not a web address.', 'wp-internals');
            case 'Accepted by mail transport, not delivery confirmation':
                return __('Accepted by mail transport, not delivery confirmation', 'wp-internals');
            case 'Access':
                return __('Access', 'wp-internals');
            case 'Access policies':
                return __('Access policies', 'wp-internals');
            case 'Account I/O limits':
                return __('Account I/O limits', 'wp-internals');
            case 'Account bandwidth quota':
                return __('Account bandwidth quota', 'wp-internals');
            case 'Account counts':
                return __('Account counts', 'wp-internals');
            case 'Account disk quota':
                return __('Account disk quota', 'wp-internals');
            case 'Account disk quota, inodes and resource allowances are not collected in this version. They require a separate authoritative source.':
                return __('Account disk quota, inodes and resource allowances are not collected in this version. They require a separate authoritative source.', 'wp-internals');
            case 'Account faults':
                return __('Account faults', 'wp-internals');
            case 'Account inode limit':
                return __('Account inode limit', 'wp-internals');
            case 'Account inode quota':
                return __('Account inode quota', 'wp-internals');
            case 'Account inode utilization':
                return __('Account inode utilization', 'wp-internals');
            case 'Account inodes':
                return __('Account inodes', 'wp-internals');
            case 'Account resource limits':
                return __('Account resource limits', 'wp-internals');
            case 'Account storage quotas':
                return __('Account storage quotas', 'wp-internals');
            case 'Action':
                return __('Action', 'wp-internals');
            case 'Action not authorized or current identity/offer not confirmed':
                return __('Action not authorized or current identity/offer not confirmed', 'wp-internals');
            case 'Activation reference not verified':
                return __('Activation reference not verified', 'wp-internals');
            case 'Activation state':
                return __('Activation state', 'wp-internals');
            case 'Active':
                return __('Active', 'wp-internals');
            case 'Active front page published and unprotected':
                return __('Active front page published and unprotected', 'wp-internals');
            case 'Active on current site':
                return __('Active on current site', 'wp-internals');
            case 'Active on this site':
                return __('Active on this site', 'wp-internals');
            case 'Active parent':
                return __('Active parent', 'wp-internals');
            case 'Active parent themes':
                return __('Active parent themes', 'wp-internals');
            case 'Active plugins':
                return __('Active plugins', 'wp-internals');
            case 'Active posts page published and unprotected':
                return __('Active posts page published and unprotected', 'wp-internals');
            case 'Active theme':
                return __('Active theme', 'wp-internals');
            case 'Active, inactive, must-use plugins and drop-ins':
                return __('Active, inactive, must-use plugins and drop-ins', 'wp-internals');
            case 'Active, parent and inactive themes':
                return __('Active, parent and inactive themes', 'wp-internals');
            case 'Actual connectivity':
                return __('Actual connectivity', 'wp-internals');
            case 'Additional INI file reported as loaded by the current runtime. Its contents are not read.':
                return __('Additional INI file reported as loaded by the current runtime. Its contents are not read.', 'wp-internals');
            case 'Additional runtime information':
                return __('Additional runtime information', 'wp-internals');
            case 'Additional same-hook/time events':
                return __('Additional same-hook/time events', 'wp-internals');
            case 'Address configuration':
                return __('Address configuration', 'wp-internals');
            case 'Address of the WordPress administration interface.':
                return __('Address of the WordPress administration interface.', 'wp-internals');
            case 'Address of the native WordPress sign-in screen.':
                return __('Address of the native WordPress sign-in screen.', 'wp-internals');
            case 'Address where WordPress application files are served. It can differ from the public home address.':
                return __('Address where WordPress application files are served. It can differ from the public home address.', 'wp-internals');
            case 'Adds asynchronous networking and concurrency facilities for PHP applications.':
                return __('Adds asynchronous networking and concurrency facilities for PHP applications.', 'wp-internals');
            case 'Adds interactive command-line editing and history support for compatible CLI applications.':
                return __('Adds interactive command-line editing and history support for compatible CLI applications.', 'wp-internals');
            case 'Adds one synthetic key with a requested 60-second expiry, reads and removes only that key. Same-request evidence does not establish cross-request persistence.':
                return __('Adds one synthetic key with a requested 60-second expiry, reads and removes only that key. Same-request evidence does not establish cross-request persistence.', 'wp-internals');
            case 'Administration':
                return __('Administration', 'wp-internals');
            case 'Administration directory present':
                return __('Administration directory present', 'wp-internals');
            case 'Administration directory writable':
                return __('Administration directory writable', 'wp-internals');
            case 'Administration request uses HTTPS':
                return __('Administration request uses HTTPS', 'wp-internals');
            case 'Advanced cache drop-in present':
                return __('Advanced cache drop-in present', 'wp-internals');
            case 'Advanced role definitions':
                return __('Advanced role definitions', 'wp-internals');
            case 'Advanced-cache drop-in':
                return __('Advanced-cache drop-in', 'wp-internals');
            case 'Advisories without explicit CVSS score':
                return __('Advisories without explicit CVSS score', 'wp-internals');
            case 'Advisory provider attempt':
                return __('Advisory provider attempt', 'wp-internals');
            case 'Advisory provider responses':
                return __('Advisory provider responses', 'wp-internals');
            case 'Advisory records omitted by retention limits':
                return __('Advisory records omitted by retention limits', 'wp-internals');
            case 'Advisory status':
                return __('Advisory status', 'wp-internals');
            case 'After':
                return __('After', 'wp-internals');
            case 'After saving, collect a short read-only sample during detailed Infrastructure refreshes. Never during one-second compute-only sampling.':
                return __('After saving, collect a short read-only sample during detailed Infrastructure refreshes. Never during one-second compute-only sampling.', 'wp-internals');
            case 'Age after which stored PHP session data can be eligible for garbage collection.':
                return __('Age after which stored PHP session data can be eligible for garbage collection.', 'wp-internals');
            case 'Age of the file modification timestamp, not proof of an active or failed update.':
                return __('Age of the file modification timestamp, not proof of an active or failed update.', 'wp-internals');
            case 'Age of update information':
                return __('Age of update information', 'wp-internals');
            case 'Age when the diagnostic ran, not the current age.':
                return __('Age when the diagnostic ran, not the current age.', 'wp-internals');
            case 'Aggregate cached script count; no paths collected.':
                return __('Aggregate cached script count; no paths collected.', 'wp-internals');
            case 'Aggregate keys with a reported expiry.':
                return __('Aggregate keys with a reported expiry.', 'wp-internals');
            case 'Aggregate role query; direct capabilities and custom administrator-equivalent roles are not fully enumerated.':
                return __('Aggregate role query; direct capabilities and custom administrator-equivalent roles are not fully enumerated.', 'wp-internals');
            case 'All retained observations':
                return __('All retained observations', 'wp-internals');
            case 'All states':
                return __('All states', 'wp-internals');
            case 'All test outcomes recorded':
                return __('All test outcomes recorded', 'wp-internals');
            case 'All workloads':
                return __('All workloads', 'wp-internals');
            case 'Allocation':
                return __('Allocation', 'wp-internals');
            case 'Allocations and faults':
                return __('Allocations and faults', 'wp-internals');
            case 'Allows PHP to call supported native-library functions through a foreign-function interface.':
                return __('Allows PHP to call supported native-library functions through a foreign-function interface.', 'wp-internals');
            case 'Allows WordPress to load the advanced-cache drop-in when applicable; does not prove cache hits.':
                return __('Allows WordPress to load the advanced-cache drop-in when applicable; does not prove cache hits.', 'wp-internals');
            case 'Allows local processes to access shared-memory blocks on supported operating systems.':
                return __('Allows local processes to access shared-memory blocks on supported operating systems.', 'wp-internals');
            case 'Alternate WP-Cron configured; execution not established':
                return __('Alternate WP-Cron configured; execution not established', 'wp-internals');
            case 'Alternate cron':
                return __('Alternate cron', 'wp-internals');
            case 'Alternative scheduling enabled':
                return __('Alternative scheduling enabled', 'wp-internals');
            case 'Always displayed':
                return __('Always displayed', 'wp-internals');
            case 'Always enabled':
                return __('Always enabled', 'wp-internals');
            case 'Always monitor PHP':
                return __('Always monitor PHP', 'wp-internals');
            case 'Ambiguous dependency identities':
                return __('Ambiguous dependency identities', 'wp-internals');
            case 'An intercepted HTTP response is not a verified live network result.':
                return __('An intercepted HTTP response is not a verified live network result.', 'wp-internals');
            case 'An observed component condition needs attention. Review the recorded evidence; other observations may be incomplete.':
                return __('An observed component condition needs attention. Review the recorded evidence; other observations may be incomplete.', 'wp-internals');
            case 'Analysis unavailable.':
                return __('Analysis unavailable.', 'wp-internals');
            case 'Analyze table':
                return __('Analyze table', 'wp-internals');
            case 'Another automation operation is active. No change was confirmed.':
                return __('Another automation operation is active. No change was confirmed.', 'wp-internals');
            case 'Another component operation is active':
                return __('Another component operation is active', 'wp-internals');
            case 'Another database operation is active or the database lock is unavailable.':
                return __('Another database operation is active or the database lock is unavailable.', 'wp-internals');
            case 'Another maintenance operation is active or the connection lock is unavailable.':
                return __('Another maintenance operation is active or the connection lock is unavailable.', 'wp-internals');
            case 'Any omitted records make the combined result incomplete.':
                return __('Any omitted records make the combined result incomplete.', 'wp-internals');
            case 'Apache may use this file; Nginx or another routing setup may not.':
                return __('Apache may use this file; Nginx or another routing setup may not.', 'wp-internals');
            case 'Applicable advisories':
                return __('Applicable advisories', 'wp-internals');
            case 'Applicable advisory records':
                return __('Applicable advisory records', 'wp-internals');
            case 'Application password prerequisites':
                return __('Application password prerequisites', 'wp-internals');
            case 'Applies to this page only. Save permanent preferences in Settings.':
                return __('Applies to this page only. Save permanent preferences in Settings.', 'wp-internals');
            case 'Apply':
                return __('Apply', 'wp-internals');
            case 'Approaching upstream PHP security support end':
                return __('Approaching upstream PHP security support end', 'wp-internals');
            case 'Architecture':
                return __('Architecture', 'wp-internals');
            case 'Assessment':
                return __('Assessment', 'wp-internals');
            case 'Asset declarations':
                return __('Asset declarations', 'wp-internals');
            case 'Asset inventory':
                return __('Asset inventory', 'wp-internals');
            case 'Assigned':
                return __('Assigned', 'wp-internals');
            case 'Assigned front page':
                return __('Assigned front page', 'wp-internals');
            case 'Assigned front page observed':
                return __('Assigned front page observed', 'wp-internals');
            case 'Assigned posts page':
                return __('Assigned posts page', 'wp-internals');
            case 'Assigned posts page observed':
                return __('Assigned posts page observed', 'wp-internals');
            case 'At intervals below 30 seconds, Infrastructure CPU, memory and swap gauges update separately; detailed snapshots refresh no more often than every 30 seconds. PHP display reads stored aggregates and bounded native runtime observations.':
                return __('At intervals below 30 seconds, Infrastructure CPU, memory and swap gauges update separately; detailed snapshots refresh no more often than every 30 seconds. PHP display reads stored aggregates and bounded native runtime observations.', 'wp-internals');
            case 'At most 128 current-site membership records with valid bounded role definitions. Not all network users or runtime authorization decisions.':
                return __('At most 128 current-site membership records with valid bounded role definitions. Not all network users or runtime authorization decisions.', 'wp-internals');
            case 'At or above 80% in the detailed snapshot. These are not verified hosting-account quotas; a short sample does not establish sustained pressure.':
                return __('At or above 80% in the detailed snapshot. These are not verified hosting-account quotas; a short sample does not establish sustained pressure.', 'wp-internals');
            case 'Authentication':
                return __('Authentication', 'wp-internals');
            case 'Authentication and interfaces':
                return __('Authentication and interfaces', 'wp-internals');
            case 'Authentication and transport':
                return __('Authentication and transport', 'wp-internals');
            case 'Authentication constants present':
                return __('Authentication constants present', 'wp-internals');
            case 'Authentication key and salt constants present':
                return __('Authentication key and salt constants present', 'wp-internals');
            case 'Authentication user filter registered':
                return __('Authentication user filter registered', 'wp-internals');
            case 'Author declared in the parent theme metadata.':
                return __('Author declared in the parent theme metadata.', 'wp-internals');
            case 'Author declared in the theme metadata.':
                return __('Author declared in the theme metadata.', 'wp-internals');
            case 'Auto-update':
                return __('Auto-update', 'wp-internals');
            case 'Auto-update selected':
                return __('Auto-update selected', 'wp-internals');
            case 'Autoload':
                return __('Autoload', 'wp-internals');
            case 'Autoload changes are unavailable for this configuration.':
                return __('Autoload changes are unavailable for this configuration.', 'wp-internals');
            case 'Autoloaded in window':
                return __('Autoloaded in window', 'wp-internals');
            case 'Autoloaded options':
                return __('Autoloaded options', 'wp-internals');
            case 'Autoloaded options in sample':
                return __('Autoloaded options in sample', 'wp-internals');
            case 'Autoloaded payload in window':
                return __('Autoloaded payload in window', 'wp-internals');
            case 'Automatic detection':
                return __('Automatic detection', 'wp-internals');
            case 'Automatic parent theme update setting reported by WordPress.':
                return __('Automatic parent theme update setting reported by WordPress.', 'wp-internals');
            case 'Automatic theme update setting reported by WordPress.':
                return __('Automatic theme update setting reported by WordPress.', 'wp-internals');
            case 'Automatic updater':
                return __('Automatic updater', 'wp-internals');
            case 'Automatic updater disabled by constant':
                return __('Automatic updater disabled by constant', 'wp-internals');
            case 'Automatic updater lock':
                return __('Automatic updater lock', 'wp-internals');
            case 'Automatic updater lock age':
                return __('Automatic updater lock age', 'wp-internals');
            case 'Automatic updater lock timestamp present':
                return __('Automatic updater lock timestamp present', 'wp-internals');
            case 'Automatic updater policy filter present':
                return __('Automatic updater policy filter present', 'wp-internals');
            case 'Automation':
                return __('Automation', 'wp-internals');
            case 'Automation storage unavailable':
                return __('Automation storage unavailable', 'wp-internals');
            case 'Autosave interval':
                return __('Autosave interval', 'wp-internals');
            case 'Available':
                return __('Available', 'wp-internals');
            case 'Available bytes':
                return __('Available bytes', 'wp-internals');
            case 'Available measurements':
                return __('Available measurements', 'wp-internals');
            case 'Available measurements appear first in every expanded card. Unavailable readings retain their scope and explanation.':
                return __('Available measurements appear first in every expanded card. Unavailable readings retain their scope and explanation.', 'wp-internals');
            case 'Available readings':
                return __('Available readings', 'wp-internals');
            case 'Average observed request execution':
                return __('Average observed request execution', 'wp-internals');
            case 'Average observed request memory':
                return __('Average observed request memory', 'wp-internals');
            case 'Awaiting execution':
                return __('Awaiting execution', 'wp-internals');
            case 'Back up your files and database and confirm that you can restore them.':
                return __('Back up your files and database and confirm that you can restore them.', 'wp-internals');
            case 'Background monitoring':
                return __('Background monitoring', 'wp-internals');
            case 'Backup and explicit authorization are required.':
                return __('Backup and explicit authorization are required.', 'wp-internals');
            case 'Base address of the WordPress REST API used by the editor and supported integrations.':
                return __('Base address of the WordPress REST API used by the editor and supported integrations.', 'wp-internals');
            case 'Base filesystem directory for uploaded media.':
                return __('Base filesystem directory for uploaded media.', 'wp-internals');
            case 'Base filesystem directory where WordPress locates themes.':
                return __('Base filesystem directory where WordPress locates themes.', 'wp-internals');
            case 'Base web address WordPress uses for uploaded media.':
                return __('Base web address WordPress uses for uploaded media.', 'wp-internals');
            case 'Base web address of the WordPress content directory.':
                return __('Base web address of the WordPress content directory.', 'wp-internals');
            case 'Baseline: %s UTC · %d changed paths (%d added, %d removed, %d content, %d mode, %d type, %d access/ownership observations). Categories can overlap.':
                /* translators: %1$s is formatted text; %2$d is a numeric count or measurement; %3$d is a numeric count or measurement; %4$d is a numeric count or measurement; %5$d is a numeric count or measurement; %6$d is a numeric count or measurement; %7$d is a numeric count or measurement; %8$d is a numeric count or measurement. */
                return __('Baseline: %1$s UTC · %2$d changed paths (%3$d added, %4$d removed, %5$d content, %6$d mode, %7$d type, %8$d access/ownership observations). Categories can overlap.', 'wp-internals');
            case 'Before':
                return __('Before', 'wp-internals');
            case 'Below PHP advisory baseline':
                return __('Below PHP advisory baseline', 'wp-internals');
            case 'Below PHP minimum':
                return __('Below PHP minimum', 'wp-internals');
            case 'Below WP minimum':
                return __('Below WP minimum', 'wp-internals');
            case 'Below database advisory baseline':
                return __('Below database advisory baseline', 'wp-internals');
            case 'Below declared PHP minimum':
                return __('Below declared PHP minimum', 'wp-internals');
            case 'Below declared WordPress and PHP minima':
                return __('Below declared WordPress and PHP minima', 'wp-internals');
            case 'Below declared WordPress minimum':
                return __('Below declared WordPress minimum', 'wp-internals');
            case 'Block parser and serializer':
                return __('Block parser and serializer', 'wp-internals');
            case 'Block template observed':
                return __('Block template observed', 'wp-internals');
            case 'Block themes observed':
                return __('Block themes observed', 'wp-internals');
            case 'Blocked clients':
                return __('Blocked clients', 'wp-internals');
            case 'Both WordPress URLs use HTTPS':
                return __('Both WordPress URLs use HTTPS', 'wp-internals');
            case 'Bounded inventory · separate from host quota':
                return __('Bounded inventory · separate from host quota', 'wp-internals');
            case 'Bounded local filesystem survey':
                return __('Bounded local filesystem survey', 'wp-internals');
            case 'Bounded native cron inventory; no event was executed.':
                return __('Bounded native cron inventory; no event was executed.', 'wp-internals');
            case 'Bounded standard root files and core directory traversal only; no atomic filesystem snapshot or malware guarantee.':
                return __('Bounded standard root files and core directory traversal only; no atomic filesystem snapshot or malware guarantee.', 'wp-internals');
            case 'Bounded stored-privilege and security survey':
                return __('Bounded stored-privilege and security survey', 'wp-internals');
            case 'Breaks PHP source code into language tokens for code analysis and tooling.':
                return __('Breaks PHP source code into language tokens for code analysis and tooling.', 'wp-internals');
            case 'Browser memory only, cleared when the page is left.':
                return __('Browser memory only, cleared when the page is left.', 'wp-internals');
            case 'Buffer available to sessions performing sort operations; this is not a single reserved server-wide cache.':
                return __('Buffer available to sessions performing sort operations; this is not a single reserved server-wide cache.', 'wp-internals');
            case 'Buffer pool hit ratio':
                return __('Buffer pool hit ratio', 'wp-internals');
            case 'Buffer pool occupancy':
                return __('Buffer pool occupancy', 'wp-internals');
            case 'Buffer used for certain joins and related execution operations. Several buffers can be allocated by a query.':
                return __('Buffer used for certain joins and related execution operations. Several buffers can be allocated by a query.', 'wp-internals');
            case 'Bundled fixture could not be verified. Check plugin installation.':
                return __('Bundled fixture could not be verified. Check plugin installation.', 'wp-internals');
            case 'Bundled upstream reference reviewed 2026-12-03; refresh within 180 days. Recorded support assessments apply to the measurement date. The advisor does not test installed plugin/theme compatibility or patch status.':
                return __('Bundled upstream reference reviewed 2026-12-03; refresh within 180 days. Recorded support assessments apply to the measurement date. The advisor does not test installed plugin/theme compatibility or patch status.', 'wp-internals');
            case 'Bytes read for local fingerprints':
                return __('Bytes read for local fingerprints', 'wp-internals');
            case 'Bytes read from expected files':
                return __('Bytes read from expected files', 'wp-internals');
            case 'Bytes received':
                return __('Bytes received', 'wp-internals');
            case 'Bytes sent':
                return __('Bytes sent', 'wp-internals');
            case 'CLI':
                return __('CLI', 'wp-internals');
            case 'CPU':
                return __('CPU', 'wp-internals');
            case 'CPU allocation':
                return __('CPU allocation', 'wp-internals');
            case 'CPU sample':
                return __('CPU sample', 'wp-internals');
            case 'CPU utilization':
                return __('CPU utilization', 'wp-internals');
            case 'CPU, memory, swap':
                return __('CPU, memory, swap', 'wp-internals');
            case 'Cache':
                return __('Cache', 'wp-internals');
            case 'Cache add or read was not confirmed. If add was uncertain, cleanup cannot be confirmed; a 60-second expiry was requested. No existing application key was overwritten or deleted.':
                return __('Cache add or read was not confirmed. If add was uncertain, cleanup cannot be confirmed; a 60-second expiry was requested. No existing application key was overwritten or deleted.', 'wp-internals');
            case 'Cache efficiency':
                return __('Cache efficiency', 'wp-internals');
            case 'Cache full':
                return __('Cache full', 'wp-internals');
            case 'Cache hit ratio':
                return __('Cache hit ratio', 'wp-internals');
            case 'Cache hits':
                return __('Cache hits', 'wp-internals');
            case 'Cache instance':
                return __('Cache instance', 'wp-internals');
            case 'Cache misses':
                return __('Cache misses', 'wp-internals');
            case 'Cache occupancy':
                return __('Cache occupancy', 'wp-internals');
            case 'Cache runtime evidence':
                return __('Cache runtime evidence', 'wp-internals');
            case 'Cache service connectivity':
                return __('Cache service connectivity', 'wp-internals');
            case 'Cache statistics':
                return __('Cache statistics', 'wp-internals');
            case 'Cache/version not verified':
                return __('Cache/version not verified', 'wp-internals');
            case 'Cached keys':
                return __('Cached keys', 'wp-internals');
            case 'Cached metadata stale':
                return __('Cached metadata stale', 'wp-internals');
            case 'Cached scripts':
                return __('Cached scripts', 'wp-internals');
            case 'Cached update observation':
                return __('Cached update observation', 'wp-internals');
            case 'Caches compiled PHP bytecode to avoid recompiling scripts on every request when enabled.':
                return __('Caches compiled PHP bytecode to avoid recompiling scripts on every request when enabled.', 'wp-internals');
            case 'Caching infrastructure':
                return __('Caching infrastructure', 'wp-internals');
            case 'Caching services':
                return __('Caching services', 'wp-internals');
            case 'Calculates message digests and keyed hashes for integrity checks and other security-related operations.':
                return __('Calculates message digests and keyed hashes for integrity checks and other security-related operations.', 'wp-internals');
            case 'Callback observed (UTC)':
                return __('Callback observed (UTC)', 'wp-internals');
            case 'Callback presence does not establish effective policy.':
                return __('Callback presence does not establish effective policy.', 'wp-internals');
            case 'Callback presence does not establish enforcement of an authentication policy.':
                return __('Callback presence does not establish enforcement of an authentication policy.', 'wp-internals');
            case 'Callbacks not visible in admin context':
                return __('Callbacks not visible in admin context', 'wp-internals');
            case 'Cancel preview':
                return __('Cancel preview', 'wp-internals');
            case 'Cancel this test':
                return __('Cancel this test', 'wp-internals');
            case 'Capacity and file usage':
                return __('Capacity and file usage', 'wp-internals');
            case 'Capacity minus available bytes; may include reservations':
                return __('Capacity minus available bytes; may include reservations', 'wp-internals');
            case 'Capacity sources':
                return __('Capacity sources', 'wp-internals');
            case 'Capped':
                return __('Capped', 'wp-internals');
            case 'Captured UTC':
                return __('Captured UTC', 'wp-internals');
            case 'Cgroup memory':
                return __('Cgroup memory', 'wp-internals');
            case 'Cgroup tasks':
                return __('Cgroup tasks', 'wp-internals');
            case 'Change':
                return __('Change', 'wp-internals');
            case 'Changed paths from comparable baseline':
                return __('Changed paths from comparable baseline', 'wp-internals');
            case 'Changes describe selected observations, not causes, full-site health, continuous sampling, or guaranteed improvements.':
                return __('Changes describe selected observations, not causes, full-site health, continuous sampling, or guaranteed improvements.', 'wp-internals');
            case 'Changes from the last complete comparable survey; partial coverage may omit changes. No first-scan change count is fabricated.':
                return __('Changes from the last complete comparable survey; partial coverage may omit changes. No first-scan change count is fabricated.', 'wp-internals');
            case 'Character encoding configured by WordPress for its database connection.':
                return __('Character encoding configured by WordPress for its database connection.', 'wp-internals');
            case 'Character encoding reported for the WordPress database.':
                return __('Character encoding reported for the WordPress database.', 'wp-internals');
            case 'Character set':
                return __('Character set', 'wp-internals');
            case 'Check':
                return __('Check', 'wp-internals');
            case 'Check for updates':
                return __('Check for updates', 'wp-internals');
            case 'Check native updates and refresh inventory; private/custom coverage may remain unavailable.':
                return __('Check native updates and refresh inventory; private/custom coverage may remain unavailable.', 'wp-internals');
            case 'Check table integrity':
                return __('Check table integrity', 'wp-internals');
            case 'Checks URL configuration, not certificate validity or network reachability.':
                return __('Checks URL configuration, not certificate validity or network reachability.', 'wp-internals');
            case 'Choose a cache service':
                return __('Choose a cache service', 'wp-internals');
            case 'Choose a settings category':
                return __('Choose a settings category', 'wp-internals');
            case 'Choose any duration of at least one second. The initial setting is 30 seconds. The dashboard can override it temporarily.':
                return __('Choose any duration of at least one second. The initial setting is 30 seconds. The dashboard can override it temporarily.', 'wp-internals');
            case 'Claimed; outcome not confirmed':
                return __('Claimed; outcome not confirmed', 'wp-internals');
            case 'Classic metadata':
                return __('Classic metadata', 'wp-internals');
            case 'Classic themes observed':
                return __('Classic themes observed', 'wp-internals');
            case 'Clean old auto-drafts':
                return __('Clean old auto-drafts', 'wp-internals');
            case 'Clean old autosaves':
                return __('Clean old autosaves', 'wp-internals');
            case 'Clean old revisions':
                return __('Clean old revisions', 'wp-internals');
            case 'Clean orphaned comment metadata':
                return __('Clean orphaned comment metadata', 'wp-internals');
            case 'Clean orphaned post metadata':
                return __('Clean orphaned post metadata', 'wp-internals');
            case 'Clean orphaned term metadata':
                return __('Clean orphaned term metadata', 'wp-internals');
            case 'Clean orphaned term relationships':
                return __('Clean orphaned term relationships', 'wp-internals');
            case 'Cleans and repairs markup using the HTML Tidy library.':
                return __('Cleans and repairs markup using the HTML Tidy library.', 'wp-internals');
            case 'Clear expired transients':
                return __('Clear expired transients', 'wp-internals');
            case 'Client availability does not establish server availability.':
                return __('Client availability does not establish server availability.', 'wp-internals');
            case 'Client extension only; see independent service card.':
                return __('Client extension only; see independent service card.', 'wp-internals');
            case 'Client loaded':
                return __('Client loaded', 'wp-internals');
            case 'Client not loaded':
                return __('Client not loaded', 'wp-internals');
            case 'Clients':
                return __('Clients', 'wp-internals');
            case 'Clients waiting on blocking operations.':
                return __('Clients waiting on blocking operations.', 'wp-internals');
            case 'Collapsed by default':
                return __('Collapsed by default', 'wp-internals');
            case 'Collation':
                return __('Collation', 'wp-internals');
            case 'Collation configured by WordPress for its database connection.':
                return __('Collation configured by WordPress for its database connection.', 'wp-internals');
            case 'Collation reported for the WordPress database, governing string comparisons and sorting.':
                return __('Collation reported for the WordPress database, governing string comparisons and sorting.', 'wp-internals');
            case 'Collect a bounded statistical sample during actual WordPress requests, even when the administrator is offline. No scheduled jobs or individual request logs.':
                return __('Collect a bounded statistical sample during actual WordPress requests, even when the administrator is offline. No scheduled jobs or individual request logs.', 'wp-internals');
            case 'Collection method':
                return __('Collection method', 'wp-internals');
            case 'Collection sources':
                return __('Collection sources', 'wp-internals');
            case 'Comment moderation':
                return __('Comment moderation', 'wp-internals');
            case 'Comment registration':
                return __('Comment registration', 'wp-internals');
            case 'Comment registration required':
                return __('Comment registration required', 'wp-internals');
            case 'Communicates with devices and services using the Simple Network Management Protocol.':
                return __('Communicates with devices and services using the Simple Network Management Protocol.', 'wp-internals');
            case 'Community maintenance date, not a vendor support contract.':
                return __('Community maintenance date, not a vendor support contract.', 'wp-internals');
            case 'Community maintenance ends':
                return __('Community maintenance ends', 'wp-internals');
            case 'Comparable evidence unavailable or incomplete':
                return __('Comparable evidence unavailable or incomplete', 'wp-internals');
            case 'Compare already recorded observations. This page never starts a diagnostic or changes a schedule.':
                return __('Compare already recorded observations. This page never starts a diagnostic or changes a schedule.', 'wp-internals');
            case 'Compare selected records':
                return __('Compare selected records', 'wp-internals');
            case 'Compatibility':
                return __('Compatibility', 'wp-internals');
            case 'Complete within supported observation scope':
                return __('Complete within supported observation scope', 'wp-internals');
            case 'Complete within the requested source and bounds; this does not guarantee complete security coverage.':
                return __('Complete within the requested source and bounds; this does not guarantee complete security coverage.', 'wp-internals');
            case 'Completed':
                return __('Completed', 'wp-internals');
            case 'Completion was not confirmed. Inspect the database and recovery backup; do not retry blindly.':
                return __('Completion was not confirmed. Inspect the database and recovery backup; do not retry blindly.', 'wp-internals');
            case 'Component':
                return __('Component', 'wp-internals');
            case 'Component advisory checks restricted by installation-wide permissions.':
                return __('Component advisory checks restricted by installation-wide permissions.', 'wp-internals');
            case 'Component diagnostics':
                return __('Component diagnostics', 'wp-internals');
            case 'Component diagnostics restricted. Installation-wide inventory requires native component capabilities and network authority on multisite.':
                return __('Component diagnostics restricted. Installation-wide inventory requires native component capabilities and network authority on multisite.', 'wp-internals');
            case 'Component from retained inventory':
                return __('Component from retained inventory', 'wp-internals');
            case 'Components in observed cycles':
                return __('Components in observed cycles', 'wp-internals');
            case 'Components with both minimums verified':
                return __('Components with both minimums verified', 'wp-internals');
            case 'Components with matching advisories':
                return __('Components with matching advisories', 'wp-internals');
            case 'Components with missing or unverified requirements':
                return __('Components with missing or unverified requirements', 'wp-internals');
            case 'Compresses and decompresses data using Brotli.':
                return __('Compresses and decompresses data using Brotli.', 'wp-internals');
            case 'Compresses and decompresses data using Zstandard.':
                return __('Compresses and decompresses data using Zstandard.', 'wp-internals');
            case 'Compresses and decompresses data using the zlib library.':
                return __('Compresses and decompresses data using the zlib library.', 'wp-internals');
            case 'Compute resources':
                return __('Compute resources', 'wp-internals');
            case 'Concurrent display requests':
                return __('Concurrent display requests', 'wp-internals');
            case 'Concurrent entries reported by the hosting provider.':
                return __('Concurrent entries reported by the hosting provider.', 'wp-internals');
            case 'Concurrent processes':
                return __('Concurrent processes', 'wp-internals');
            case 'Confidence':
                return __('Confidence', 'wp-internals');
            case 'Configuration':
                return __('Configuration', 'wp-internals');
            case 'Configuration above root':
                return __('Configuration above root', 'wp-internals');
            case 'Configuration file above installation root':
                return __('Configuration file above installation root', 'wp-internals');
            case 'Configuration file has other-read mode':
                return __('Configuration file has other-read mode', 'wp-internals');
            case 'Configuration file present':
                return __('Configuration file present', 'wp-internals');
            case 'Configuration group-write mode':
                return __('Configuration group-write mode', 'wp-internals');
            case 'Configuration is a symbolic link':
                return __('Configuration is a symbolic link', 'wp-internals');
            case 'Configuration metadata':
                return __('Configuration metadata', 'wp-internals');
            case 'Configuration mode inspected':
                return __('Configuration mode inspected', 'wp-internals');
            case 'Configuration other-read mode':
                return __('Configuration other-read mode', 'wp-internals');
            case 'Configuration other-write mode':
                return __('Configuration other-write mode', 'wp-internals');
            case 'Configuration saved. Review the current event and result status.':
                return __('Configuration saved. Review the current event and result status.', 'wp-internals');
            case 'Configure connections in Settings → Integrations':
                return __('Configure connections in Settings → Integrations', 'wp-internals');
            case 'Configured':
                return __('Configured', 'wp-internals');
            case 'Configured / reported enable state':
                return __('Configured / reported enable state', 'wp-internals');
            case 'Configured content directory present':
                return __('Configured content directory present', 'wp-internals');
            case 'Configured core automatic update policy':
                return __('Configured core automatic update policy', 'wp-internals');
            case 'Configured effective limit, not actual memory usage or available server RAM.':
                return __('Configured effective limit, not actual memory usage or available server RAM.', 'wp-internals');
            case 'Configured execution-time limit for a PHP script. Time spent in some operations may be excluded depending on the platform.':
                return __('Configured execution-time limit for a PHP script. Time spent in some operations may be excluded depending on the platform.', 'wp-internals');
            case 'Configured item-storage limit.':
                return __('Configured item-storage limit.', 'wp-internals');
            case 'Configured just-in-time compilation mode. This alone does not prove that JIT is active.':
                return __('Configured just-in-time compilation mode. This alone does not prove that JIT is active.', 'wp-internals');
            case 'Configured maxmemory; zero means no configured maxmemory.':
                return __('Configured maxmemory; zero means no configured maxmemory.', 'wp-internals');
            case 'Configured network upload quota (MiB)':
                return __('Configured network upload quota (MiB)', 'wp-internals');
            case 'Configured number of script keys that OPcache can cache; the internal table size can be rounded.':
                return __('Configured number of script keys that OPcache can cache; the internal table size can be rounded.', 'wp-internals');
            case 'Configured plugins directory present':
                return __('Configured plugins directory present', 'wp-internals');
            case 'Configured revision limit':
                return __('Configured revision limit', 'wp-internals');
            case 'Configured service':
                return __('Configured service', 'wp-internals');
            case 'Configured services':
                return __('Configured services', 'wp-internals');
            case 'Configured shared-memory capacity for the compiled-script cache, in megabytes.':
                return __('Configured shared-memory capacity for the compiled-script cache, in megabytes.', 'wp-internals');
            case 'Configured themes directory present':
                return __('Configured themes directory present', 'wp-internals');
            case 'Configured uploads directory exists':
                return __('Configured uploads directory exists', 'wp-internals');
            case 'Confirm and execute':
                return __('Confirm and execute', 'wp-internals');
            case 'Confirm supported PHP and database versions with your host, including any vendor security backports.':
                return __('Confirm supported PHP and database versions with your host, including any vendor security backports.', 'wp-internals');
            case 'Confirmed targets are the first reported number in this order; an interrupted target may require independent verification.':
                return __('Confirmed targets are the first reported number in this order; an interrupted target may require independent verification.', 'wp-internals');
            case 'Connected clients':
                return __('Connected clients', 'wp-internals');
            case 'Connection':
                return __('Connection', 'wp-internals');
            case 'Connection mode':
                return __('Connection mode', 'wp-internals');
            case 'Connection observation':
                return __('Connection observation', 'wp-internals');
            case 'Connection timeout':
                return __('Connection timeout', 'wp-internals');
            case 'Connections / sec':
                return __('Connections / sec', 'wp-internals');
            case 'Connects PHP applications to Microsoft SQL Server.':
                return __('Connects PHP applications to Microsoft SQL Server.', 'wp-internals');
            case 'Connects PHP applications to Oracle Database.':
                return __('Connects PHP applications to Oracle Database.', 'wp-internals');
            case 'Connects PHP applications to Redis for supported cache and data-storage operations.':
                return __('Connects PHP applications to Redis for supported cache and data-storage operations.', 'wp-internals');
            case 'Connects PHP to ImageMagick for image resizing, conversion, metadata and other image operations.':
                return __('Connects PHP to ImageMagick for image resizing, conversion, metadata and other image operations.', 'wp-internals');
            case 'Connects to LDAP directory services, often used for organizational authentication and lookup.':
                return __('Connects to LDAP directory services, often used for organizational authentication and lookup.', 'wp-internals');
            case 'Connects to Memcached servers for distributed memory caching.':
                return __('Connects to Memcached servers for distributed memory caching.', 'wp-internals');
            case 'Connects to databases through installed Open Database Connectivity drivers.':
                return __('Connects to databases through installed Open Database Connectivity drivers.', 'wp-internals');
            case 'Connects to mail servers using IMAP and supported related mail protocols.':
                return __('Connects to mail servers using IMAP and supported related mail protocols.', 'wp-internals');
            case 'Content and resource policies':
                return __('Content and resource policies', 'wp-internals');
            case 'Content directory':
                return __('Content directory', 'wp-internals');
            case 'Content directory writable':
                return __('Content directory writable', 'wp-internals');
            case 'Context and object-specific capability mapping is not evaluated.':
                return __('Context and object-specific capability mapping is not evaluated.', 'wp-internals');
            case 'Context, method or provenance is incompatible':
                return __('Context, method or provenance is incompatible', 'wp-internals');
            case 'Continue through the next bounded window, or start a fresh review above.':
                return __('Continue through the next bounded window, or start a fresh review above.', 'wp-internals');
            case 'Contract revision':
                return __('Contract revision', 'wp-internals');
            case 'Controlled operation matched the expected result.':
                return __('Controlled operation matched the expected result.', 'wp-internals');
            case 'Controlled result differed from the expected fixture. Review native filters, overrides and runtime support.':
                return __('Controlled result differed from the expected fixture. Review native filters, overrides and runtime support.', 'wp-internals');
            case 'Controls caching of table metadata to reduce repeated table definition lookups.':
                return __('Controls caching of table metadata to reduce repeated table definition lookups.', 'wp-internals');
            case 'Controls compression of applicable concatenated administration scripts.':
                return __('Controls compression of applicable concatenated administration scripts.', 'wp-internals');
            case 'Controls compression of applicable concatenated administration styles.':
                return __('Controls compression of applicable concatenated administration styles.', 'wp-internals');
            case 'Controls concatenation of applicable administration scripts.':
                return __('Controls concatenation of applicable administration scripts.', 'wp-internals');
            case 'Controls how many connection threads may be cached for reuse.':
                return __('Controls how many connection threads may be cached for reuse.', 'wp-internals');
            case 'Controls the policy for automatic WordPress core updates.':
                return __('Controls the policy for automatic WordPress core updates.', 'wp-internals');
            case 'Controls when InnoDB writes and flushes redo logs at transaction commit, affecting durability and write performance.':
                return __('Controls when InnoDB writes and flushes redo logs at transaction commit, affecting durability and write performance.', 'wp-internals');
            case 'Controls whether PHP errors are included in output. The effective destination can vary by setting.':
                return __('Controls whether PHP errors are included in output. The effective destination can vary by setting.', 'wp-internals');
            case 'Controls whether WordPress debug messages are displayed in output when debugging is enabled.':
                return __('Controls whether WordPress debug messages are displayed in output when debugging is enabled.', 'wp-internals');
            case 'Controls whether assertion code is generated and executed by PHP.':
                return __('Controls whether assertion code is generated and executed by PHP.', 'wp-internals');
            case 'Controls whether or how many post revisions WordPress retains.':
                return __('Controls whether or how many post revisions WordPress retains.', 'wp-internals');
            case 'Controls whether startup errors are displayed.':
                return __('Controls whether startup errors are displayed.', 'wp-internals');
            case 'Controls whether the WordPress automatic updater is disabled.':
                return __('Controls whether the WordPress automatic updater is disabled.', 'wp-internals');
            case 'Controls whether the legacy query-result cache is used on supporting database versions.':
                return __('Controls whether the legacy query-result cache is used on supporting database versions.', 'wp-internals');
            case 'Converts dates between supported calendar systems and Julian day numbers.':
                return __('Converts dates between supported calendar systems and Julian day numbers.', 'wp-internals');
            case 'Converts text between character encodings, including legacy encodings and Unicode.':
                return __('Converts text between character encodings, including legacy encodings and Unicode.', 'wp-internals');
            case 'Cookie expiration callback presence only; lifetime is not evaluated.':
                return __('Cookie expiration callback presence only; lifetime is not evaluated.', 'wp-internals');
            case 'Cookie expiration filter registered':
                return __('Cookie expiration filter registered', 'wp-internals');
            case 'Cooperative test budget exceeded; this result is incomplete.':
                return __('Cooperative test budget exceeded; this result is incomplete.', 'wp-internals');
            case 'Coordinates access to shared resources using System V semaphores.':
                return __('Coordinates access to shared resources using System V semaphores.', 'wp-internals');
            case 'Core and configuration files':
                return __('Core and configuration files', 'wp-internals');
            case 'Core directories observed':
                return __('Core directories observed', 'wp-internals');
            case 'Core entry file present':
                return __('Core entry file present', 'wp-internals');
            case 'Core files sampled':
                return __('Core files sampled', 'wp-internals');
            case 'Core filesystem survey complete':
                return __('Core filesystem survey complete', 'wp-internals');
            case 'Core hook':
                return __('Core hook', 'wp-internals');
            case 'Core includes directory present':
                return __('Core includes directory present', 'wp-internals');
            case 'Core includes writable':
                return __('Core includes writable', 'wp-internals');
            case 'Core inventory completed within limits':
                return __('Core inventory completed within limits', 'wp-internals');
            case 'Core paths observed':
                return __('Core paths observed', 'wp-internals');
            case 'Core posts/pages automatically drafted over seven days ago.':
                return __('Core posts/pages automatically drafted over seven days ago.', 'wp-internals');
            case 'Core tables not visible in metadata':
                return __('Core tables not visible in metadata', 'wp-internals');
            case 'Core tables with reported size':
                return __('Core tables with reported size', 'wp-internals');
            case 'Core updater lock':
                return __('Core updater lock', 'wp-internals');
            case 'Core updater lock age':
                return __('Core updater lock age', 'wp-internals');
            case 'Core updater lock timestamp present':
                return __('Core updater lock timestamp present', 'wp-internals');
            case 'Core version file present':
                return __('Core version file present', 'wp-internals');
            case 'Count of repeated nonempty values, calculated locally without retaining any secret or hash.':
                return __('Count of repeated nonempty values, calculated locally without retaining any secret or hash.', 'wp-internals');
            case 'Count only. WordPress may use runtime-generated values when constants are absent; values and hashes are never retained.':
                return __('Count only. WordPress may use runtime-generated values when constants are absent; values and hashes are never retained.', 'wp-internals');
            case 'Creates and consumes SOAP web services used by some integrations.':
                return __('Creates and consumes SOAP web services used by some integrations.', 'wp-internals');
            case 'Creates and edits raster images, including thumbnails, resizing and format conversion.':
                return __('Creates and edits raster images, including thumbnails, resizing and format conversion.', 'wp-internals');
            case 'Critical':
                return __('Critical', 'wp-internals');
            case 'Critical CVSS advisories':
                return __('Critical CVSS advisories', 'wp-internals');
            case 'Critical findings only':
                return __('Critical findings only', 'wp-internals');
            case 'Critical issue':
                return __('Critical issue', 'wp-internals');
            case 'Cron':
                return __('Cron', 'wp-internals');
            case 'Cron lock':
                return __('Cron lock', 'wp-internals');
            case 'Cumulative bytes received, not a transfer rate.':
                return __('Cumulative bytes received, not a transfer rate.', 'wp-internals');
            case 'Cumulative bytes sent, not a transfer rate.':
                return __('Cumulative bytes sent, not a transfer rate.', 'wp-internals');
            case 'Cumulative cgroup counter, not a fault count for the last day.':
                return __('Cumulative cgroup counter, not a fault count for the last day.', 'wp-internals');
            case 'Cumulative expired key count.':
                return __('Cumulative expired key count.', 'wp-internals');
            case 'Cumulative get commands.':
                return __('Cumulative get commands.', 'wp-internals');
            case 'Cumulative hit ratio':
                return __('Cumulative hit ratio', 'wp-internals');
            case 'Cumulative items stored, not current item count.':
                return __('Cumulative items stored, not current item count.', 'wp-internals');
            case 'Cumulative reported eviction count.':
                return __('Cumulative reported eviction count.', 'wp-internals');
            case 'Cumulative reported hash restarts.':
                return __('Cumulative reported hash restarts.', 'wp-internals');
            case 'Cumulative reported hits.':
                return __('Cumulative reported hits.', 'wp-internals');
            case 'Cumulative reported manual restarts.':
                return __('Cumulative reported manual restarts.', 'wp-internals');
            case 'Cumulative reported misses.':
                return __('Cumulative reported misses.', 'wp-internals');
            case 'Cumulative reported restart count.':
                return __('Cumulative reported restart count.', 'wp-internals');
            case 'Cumulative server-reported hit count.':
                return __('Cumulative server-reported hit count.', 'wp-internals');
            case 'Cumulative server-reported miss count.':
                return __('Cumulative server-reported miss count.', 'wp-internals');
            case 'Cumulative set commands.':
                return __('Cumulative set commands.', 'wp-internals');
            case 'Current PHP runtime.':
                return __('Current PHP runtime.', 'wp-internals');
            case 'Current admin request uses HTTPS':
                return __('Current admin request uses HTTPS', 'wp-internals');
            case 'Current cgroup':
                return __('Current cgroup', 'wp-internals');
            case 'Current recorded source results':
                return __('Current recorded source results', 'wp-internals');
            case 'Current reported item count.':
                return __('Current reported item count.', 'wp-internals');
            case 'Current row lock waits':
                return __('Current row lock waits', 'wp-internals');
            case 'Current site is the network main site':
                return __('Current site is the network main site', 'wp-internals');
            case 'Current-site active components':
                return __('Current-site active components', 'wp-internals');
            case 'Currently active threads; the observation itself may contribute. A sustained rise with other symptoms warrants review.':
                return __('Currently active threads; the observation itself may contribute. A sustained rise with other symptoms warrants review.', 'wp-internals');
            case 'Currently open connections. Compare with the server connection limit; sleeping connections are included.':
                return __('Currently open connections. Compare with the server connection limit; sleeping connections are included.', 'wp-internals');
            case 'Custom refresh interval':
                return __('Custom refresh interval', 'wp-internals');
            case 'Custom roles can legitimately grant elevated capabilities.':
                return __('Custom roles can legitimately grant elevated capabilities.', 'wp-internals');
            case 'Dashboard refresh interval':
                return __('Dashboard refresh interval', 'wp-internals');
            case 'Database':
                return __('Database', 'wp-internals');
            case 'Database and support':
                return __('Database and support', 'wp-internals');
            case 'Database connection':
                return __('Database connection', 'wp-internals');
            case 'Database drop-in present':
                return __('Database drop-in present', 'wp-internals');
            case 'Database operation unavailable. No success is assumed.':
                return __('Database operation unavailable. No success is assumed.', 'wp-internals');
            case 'Database response':
                return __('Database response', 'wp-internals');
            case 'Database server and connection':
                return __('Database server and connection', 'wp-internals');
            case 'Database server software version reported by the current connection.':
                return __('Database server software version reported by the current connection.', 'wp-internals');
            case 'Database vendor support unverified':
                return __('Database vendor support unverified', 'wp-internals');
            case 'Database version':
                return __('Database version', 'wp-internals');
            case 'Database version, driver, character set and limits':
                return __('Database version, driver, character set and limits', 'wp-internals');
            case 'Days WordPress retains trashed content before permanent deletion under its scheduled cleanup policy.':
                return __('Days WordPress retains trashed content before permanent deletion under its scheduled cleanup policy.', 'wp-internals');
            case 'Debug display':
                return __('Debug display', 'wp-internals');
            case 'Debug display setting':
                return __('Debug display setting', 'wp-internals');
            case 'Debug logging':
                return __('Debug logging', 'wp-internals');
            case 'Debug logging setting':
                return __('Debug logging setting', 'wp-internals');
            case 'Debug mode':
                return __('Debug mode', 'wp-internals');
            case 'Debugging':
                return __('Debugging', 'wp-internals');
            case 'Declarations with unverified file size':
                return __('Declarations with unverified file size', 'wp-internals');
            case 'Declared PHP minimum':
                return __('Declared PHP minimum', 'wp-internals');
            case 'Declared Requires Plugins headers and bounded local slug matching. Unresolved or ambiguous slugs remain unverified; no dependency version or optional integration is inferred. At most 20 issue rows are retained.':
                return __('Declared Requires Plugins headers and bounded local slug matching. Unresolved or ambiguous slugs remain unverified; no dependency version or optional integration is inferred. At most 20 issue rows are retained.', 'wp-internals');
            case 'Declared WordPress minimum':
                return __('Declared WordPress minimum', 'wp-internals');
            case 'Declared dependency not configured active in required scope':
                return __('Declared dependency not configured active in required scope', 'wp-internals');
            case 'Declared dependency not found in complete observed inventory':
                return __('Declared dependency not found in complete observed inventory', 'wp-internals');
            case 'Declared dependency references examined':
                return __('Declared dependency references examined', 'wp-internals');
            case 'Declared environment type used by WordPress and compatible extensions.':
                return __('Declared environment type used by WordPress and compatible extensions.', 'wp-internals');
            case 'Declared environment, such as production, staging, development or local.':
                return __('Declared environment, such as production, staging, development or local.', 'wp-internals');
            case 'Declared minimum WordPress and PHP versions in this execution context. Tested up to is an advisory, not a hard maximum.':
                return __('Declared minimum WordPress and PHP versions in this execution context. Tested up to is an advisory, not a hard maximum.', 'wp-internals');
            case 'Declared parent':
                return __('Declared parent', 'wp-internals');
            case 'Declared parent missing or unverified':
                return __('Declared parent missing or unverified', 'wp-internals');
            case 'Declared parent unverified':
                return __('Declared parent unverified', 'wp-internals');
            case 'Declared references':
                return __('Declared references', 'wp-internals');
            case 'Declared slugs':
                return __('Declared slugs', 'wp-internals');
            case 'Declared tested up to':
                return __('Declared tested up to', 'wp-internals');
            case 'Declares which types of WordPress development behavior should be enabled.':
                return __('Declares which types of WordPress development behavior should be enabled.', 'wp-internals');
            case 'Default':
                return __('Default', 'wp-internals');
            case 'Default comment moderation enabled':
                return __('Default comment moderation enabled', 'wp-internals');
            case 'Default comment setting for newly published content that supports comments.':
                return __('Default comment setting for newly published content that supports comments.', 'wp-internals');
            case 'Default mode':
                return __('Default mode', 'wp-internals');
            case 'Default per-account connection limit':
                return __('Default per-account connection limit', 'wp-internals');
            case 'Default preferences restored.':
                return __('Default preferences restored.', 'wp-internals');
            case 'Default refresh interval':
                return __('Default refresh interval', 'wp-internals');
            case 'Default role':
                return __('Default role', 'wp-internals');
            case 'Default role elevated':
                return __('Default role elevated', 'wp-internals');
            case 'Default role exists':
                return __('Default role exists', 'wp-internals');
            case 'Default role exists in observed definitions':
                return __('Default role exists in observed definitions', 'wp-internals');
            case 'Default role has selected elevated capabilities':
                return __('Default role has selected elevated capabilities', 'wp-internals');
            case 'Default role has selected elevated grants':
                return __('Default role has selected elevated grants', 'wp-internals');
            case 'Default set of SQL behavior and validation rules for new sessions. It can differ from the current WordPress connection.':
                return __('Default set of SQL behavior and validation rules for new sessions. It can differ from the current WordPress connection.', 'wp-internals');
            case 'Default setting for storing newly created InnoDB tables in their own tablespaces.':
                return __('Default setting for storing newly created InnoDB tables in their own tablespaces.', 'wp-internals');
            case 'Default simultaneous connections allowed per database account. Zero means no default limit; account-specific limits can override it.':
                return __('Default simultaneous connections allowed per database account. Zero means no default limit; account-specific limits can override it.', 'wp-internals');
            case 'Default storage engine':
                return __('Default storage engine', 'wp-internals');
            case 'Default text comparison and sorting rules used when no collation is specified.':
                return __('Default text comparison and sorting rules used when no collation is specified.', 'wp-internals');
            case 'Default text encoding for new databases when no character set is explicitly specified.':
                return __('Default text encoding for new databases when no character set is explicitly specified.', 'wp-internals');
            case 'Default timeout used by applicable PHP stream socket operations; not a universal HTTP timeout.':
                return __('Default timeout used by applicable PHP stream socket operations; not a universal HTTP timeout.', 'wp-internals');
            case 'Defaults: Infrastructure on · PHP display 30 seconds · site collection changed separately':
                return __('Defaults: Infrastructure on · PHP display 30 seconds · site collection changed separately', 'wp-internals');
            case 'Deferred: diagnostic busy':
                return __('Deferred: diagnostic busy', 'wp-internals');
            case 'Defined authentication constants shorter than 32 bytes':
                return __('Defined authentication constants shorter than 32 bytes', 'wp-internals');
            case 'Delete spam comments':
                return __('Delete spam comments', 'wp-internals');
            case 'Deletion of the exact owned cache key was not confirmed. Review the cache backend; no flush was attempted.':
                return __('Deletion of the exact owned cache key was not confirmed. Review the cache backend; no flush was attempted.', 'wp-internals');
            case 'Dependencies':
                return __('Dependencies', 'wp-internals');
            case 'Dependency identity ambiguous':
                return __('Dependency identity ambiguous', 'wp-internals');
            case 'Dependency not verified':
                return __('Dependency not verified', 'wp-internals');
            case 'Detailed configuration and extension versions':
                return __('Detailed configuration and extension versions', 'wp-internals');
            case 'Detailed snapshot timestamp.':
                return __('Detailed snapshot timestamp.', 'wp-internals');
            case 'Detailed snapshot · scoped resource attention':
                return __('Detailed snapshot · scoped resource attention', 'wp-internals');
            case 'Development':
                return __('Development', 'wp-internals');
            case 'Development assets':
                return __('Development assets', 'wp-internals');
            case 'Development assets enabled':
                return __('Development assets enabled', 'wp-internals');
            case 'Development channel':
                return __('Development channel', 'wp-internals');
            case 'Development context reported by WordPress, where supported.':
                return __('Development context reported by WordPress, where supported.', 'wp-internals');
            case 'Development core update filter present':
                return __('Development core update filter present', 'wp-internals');
            case 'Development mode':
                return __('Development mode', 'wp-internals');
            case 'Development update filter':
                return __('Development update filter', 'wp-internals');
            case 'Diagnostic area':
                return __('Diagnostic area', 'wp-internals');
            case 'Diagnostic connection':
                return __('Diagnostic connection', 'wp-internals');
            case 'Diagnostic result':
                return __('Diagnostic result', 'wp-internals');
            case 'Diagnostic sample':
                return __('Diagnostic sample', 'wp-internals');
            case 'Differ':
                return __('Differ', 'wp-internals');
            case 'Difference between the server clock and the native reference available to WordPress; not a new network time test.':
                return __('Difference between the server clock and the native reference available to WordPress; not a new network time test.', 'wp-internals');
            case 'Differences from current registered interval':
                return __('Differences from current registered interval', 'wp-internals');
            case 'Different collations':
                return __('Different collations', 'wp-internals');
            case 'Different hosts can be valid with domain mapping or custom routing.':
                return __('Different hosts can be valid with domain mapping or custom routing.', 'wp-internals');
            case 'Different ownership':
                return __('Different ownership', 'wp-internals');
            case 'Directories':
                return __('Directories', 'wp-internals');
            case 'Directory inventory scope':
                return __('Directory inventory scope', 'wp-internals');
            case 'Directory permissions':
                return __('Directory permissions', 'wp-internals');
            case 'Directory scope':
                return __('Directory scope', 'wp-internals');
            case 'Disable WP-Cron':
                return __('Disable WP-Cron', 'wp-internals');
            case 'Disable email digest':
                return __('Disable email digest', 'wp-internals');
            case 'Disable schedule':
                return __('Disable schedule', 'wp-internals');
            case 'Disabled':
                return __('Disabled', 'wp-internals');
            case 'Disabled by constant':
                return __('Disabled by constant', 'wp-internals');
            case 'Disabled by constants':
                return __('Disabled by constants', 'wp-internals');
            case 'Disabled mode always takes precedence.':
                return __('Disabled mode always takes precedence.', 'wp-internals');
            case 'Disables built-in plugin and theme file editors when enabled.':
                return __('Disables built-in plugin and theme file editors when enabled.', 'wp-internals');
            case 'Disallows WordPress-managed installation, updating and other applicable file modifications when enabled.':
                return __('Disallows WordPress-managed installation, updating and other applicable file modifications when enabled.', 'wp-internals');
            case 'Discovery entries examined':
                return __('Discovery entries examined', 'wp-internals');
            case 'Disk I/O':
                return __('Disk I/O', 'wp-internals');
            case 'Disk temporary tables / min':
                return __('Disk temporary tables / min', 'wp-internals');
            case 'Dismiss':
                return __('Dismiss', 'wp-internals');
            case 'Dismissed':
                return __('Dismissed', 'wp-internals');
            case 'Display errors':
                return __('Display errors', 'wp-internals');
            case 'Display the full secondary table when opening a card.':
                return __('Display the full secondary table when opening a card.', 'wp-internals');
            case 'Do not connect to this service.':
                return __('Do not connect to this service.', 'wp-internals');
            case 'Document and assets':
                return __('Document and assets', 'wp-internals');
            case 'Documentation':
                return __('Documentation', 'wp-internals');
            case 'Drop-in present':
                return __('Drop-in present', 'wp-internals');
            case 'Drop-ins':
                return __('Drop-ins', 'wp-internals');
            case 'Due (UTC)':
                return __('Due (UTC)', 'wp-internals');
            case 'Due sampled events':
                return __('Due sampled events', 'wp-internals');
            case 'Duplicate constants':
                return __('Duplicate constants', 'wp-internals');
            case 'Duplicate inode references':
                return __('Duplicate inode references', 'wp-internals');
            case 'Duration (ms)':
                return __('Duration (ms)', 'wp-internals');
            case 'EPSS %s%%':
                /* translators: %s is formatted text. */
                return __('EPSS %s%%', 'wp-internals');
            case 'Each reading shows its own scope. Visible OS, local cgroup and filesystem readings are not verified hosting-account quotas.':
                return __('Each reading shows its own scope. Visible OS, local cgroup and filesystem readings are not verified hosting-account quotas.', 'wp-internals');
            case 'Earlier observation':
                return __('Earlier observation', 'wp-internals');
            case 'Earlier recorded observation':
                return __('Earlier recorded observation', 'wp-internals');
            case 'Earlier usable result, not a new scan':
                return __('Earlier usable result, not a new scan', 'wp-internals');
            case 'Effective PHP memory limit':
                return __('Effective PHP memory limit', 'wp-internals');
            case 'Effective PHP memory limit: %1$s. WordPress requested limits: %2$s for regular requests and %3$s for administration. These are configuration values, not measured usage or available RAM.':
                /* translators: %1$s is formatted text; %2$s is formatted text; %3$s is formatted text. */
                return __('Effective PHP memory limit: %1$s. WordPress requested limits: %2$s for regular requests and %3$s for administration. These are configuration values, not measured usage or available RAM.', 'wp-internals');
            case 'Effective upload-size limit reported by WordPress after applicable constraints.':
                return __('Effective upload-size limit reported by WordPress after applicable constraints.', 'wp-internals');
            case 'Elevated':
                return __('Elevated', 'wp-internals');
            case 'Elevated members without administrator role':
                return __('Elevated members without administrator role', 'wp-internals');
            case 'Eligible recorded observation':
                return __('Eligible recorded observation', 'wp-internals');
            case 'Email':
                return __('Email', 'wp-internals');
            case 'Empty trashed comments':
                return __('Empty trashed comments', 'wp-internals');
            case 'Empty trashed posts':
                return __('Empty trashed posts', 'wp-internals');
            case 'Enable by default':
                return __('Enable by default', 'wp-internals');
            case 'Enable email digest':
                return __('Enable email digest', 'wp-internals');
            case 'Enable live monitoring by default':
                return __('Enable live monitoring by default', 'wp-internals');
            case 'Enable live view to see a short trend from actual readings. No history is stored on the server.':
                return __('Enable live view to see a short trend from actual readings. No history is stored on the server.', 'wp-internals');
            case 'Enable scheduled diagnostics':
                return __('Enable scheduled diagnostics', 'wp-internals');
            case 'Enable service monitoring':
                return __('Enable service monitoring', 'wp-internals');
            case 'Enabled':
                return __('Enabled', 'wp-internals');
            case 'Enables WordPress debugging behavior, including its PHP error-reporting configuration.':
                return __('Enables WordPress debugging behavior, including its PHP error-reporting configuration.', 'wp-internals');
            case 'Enables the alternative WP-Cron triggering mechanism when configured.':
                return __('Enables the alternative WP-Cron triggering mechanism when configured.', 'wp-internals');
            case 'Encodes and decodes JSON data used in APIs, editor data and application settings.':
                return __('Encodes and decodes JSON data used in APIs, editor data and application settings.', 'wp-internals');
            case 'Encodes and decodes XML-RPC messages for compatible remote procedure calls.':
                return __('Encodes and decodes XML-RPC messages for compatible remote procedure calls.', 'wp-internals');
            case 'Engine reported possible corruption. Review host guidance before repair.':
                return __('Engine reported possible corruption. Review host guidance before repair.', 'wp-internals');
            case 'Entries changed during observation':
                return __('Entries changed during observation', 'wp-internals');
            case 'Entries shown':
                return __('Entries shown', 'wp-internals');
            case 'Entry processes':
                return __('Entry processes', 'wp-internals');
            case 'Environment':
                return __('Environment', 'wp-internals');
            case 'Environment and debugging':
                return __('Environment and debugging', 'wp-internals');
            case 'Estimated data and index size':
                return __('Estimated data and index size', 'wp-internals');
            case 'Estimated observed core-table size':
                return __('Estimated observed core-table size', 'wp-internals');
            case 'Estimated share of logical reads served from memory during the measured interval. No logical reads means not measured.':
                return __('Estimated share of logical reads served from memory during the measured interval. No logical reads means not measured.', 'wp-internals');
            case 'Evaluated members with application-password metadata rows':
                return __('Evaluated members with application-password metadata rows', 'wp-internals');
            case 'Evaluated members with session metadata rows':
                return __('Evaluated members with session metadata rows', 'wp-internals');
            case 'Event inventory':
                return __('Event inventory', 'wp-internals');
            case 'Events overdue by over five minutes':
                return __('Events overdue by over five minutes', 'wp-internals');
            case 'Evictions':
                return __('Evictions', 'wp-internals');
            case 'Exact target IDs':
                return __('Exact target IDs', 'wp-internals');
            case 'Exchanges messages between processes through System V message queues.':
                return __('Exchanges messages between processes through System V message queues.', 'wp-internals');
            case 'Execution SAPI':
                return __('Execution SAPI', 'wp-internals');
            case 'Execution context':
                return __('Execution context', 'wp-internals');
            case 'Execution delay (seconds)':
                return __('Execution delay (seconds)', 'wp-internals');
            case 'Execution limits':
                return __('Execution limits', 'wp-internals');
            case 'Execution not observed within the test window':
                return __('Execution not observed within the test window', 'wp-internals');
            case 'Execution time':
                return __('Execution time', 'wp-internals');
            case 'Execution-time threshold for slow-query logging, subject to the other logging settings.':
                return __('Execution-time threshold for slow-query logging, subject to the other logging settings.', 'wp-internals');
            case 'Existing FPM workers':
                return __('Existing FPM workers', 'wp-internals');
            case 'Existing PHP runtime information.':
                return __('Existing PHP runtime information.', 'wp-internals');
            case 'Existing cached update metadata only, with a 24-hour freshness window. No refresh or vendor request. Auto-update selections are stored preferences, not effective policy or guaranteed execution.':
                return __('Existing cached update metadata only, with a 24-hour freshness window. No refresh or vendor request. Auto-update selections are stored preferences, not effective policy or guaranteed execution.', 'wp-internals');
            case 'Existing configuration detected':
                return __('Existing configuration detected', 'wp-internals');
            case 'Existing fixed paths examined':
                return __('Existing fixed paths examined', 'wp-internals');
            case 'Existing paths examined':
                return __('Existing paths examined', 'wp-internals');
            case 'Existing pool':
                return __('Existing pool', 'wp-internals');
            case 'Existing services only':
                return __('Existing services only', 'wp-internals');
            case 'Expected core files':
                return __('Expected core files', 'wp-internals');
            case 'Expected files':
                return __('Expected files', 'wp-internals');
            case 'Expected files processed':
                return __('Expected files processed', 'wp-internals');
            case 'Expected files: %d; matching: %d; modified: %d; missing: %d; unverified: %d; unexpected observations: %d.':
                /* translators: %1$d is a numeric count or measurement; %2$d is a numeric count or measurement; %3$d is a numeric count or measurement; %4$d is a numeric count or measurement; %5$d is a numeric count or measurement; %6$d is a numeric count or measurement. */
                return __('Expected files: %1$d; matching: %2$d; modified: %3$d; missing: %4$d; unverified: %5$d; unexpected observations: %6$d.', 'wp-internals');
            case 'Expected site core tables':
                return __('Expected site core tables', 'wp-internals');
            case 'Expired entries reclaimed by storage operations; not all expirations.':
                return __('Expired entries reclaimed by storage operations; not all expirations.', 'wp-internals');
            case 'Expired keys':
                return __('Expired keys', 'wp-internals');
            case 'Expired local database timeout/value pairs. External object caches are not touched.':
                return __('Expired local database timeout/value pairs. External object caches are not touched.', 'wp-internals');
            case 'Expired timeout markers':
                return __('Expired timeout markers', 'wp-internals');
            case 'Expired transient cleanup is unavailable while an external object cache is active.':
                return __('Expired transient cleanup is unavailable while an external object cache is active.', 'wp-internals');
            case 'Explanation':
                return __('Explanation', 'wp-internals');
            case 'Explicit operation authorization and backup confirmation are required.':
                return __('Explicit operation authorization and backup confirmation are required.', 'wp-internals');
            case 'Explicit site opt-in':
                return __('Explicit site opt-in', 'wp-internals');
            case 'Expose PHP':
                return __('Expose PHP', 'wp-internals');
            case 'Exposes supported POSIX operating-system and process information on Unix-like systems.':
                return __('Exposes supported POSIX operating-system and process information on Unix-like systems.', 'wp-internals');
            case 'External HTTP restricted by constant':
                return __('External HTTP restricted by constant', 'wp-internals');
            case 'External HTTP restriction':
                return __('External HTTP restriction', 'wp-internals');
            case 'External cache':
                return __('External cache', 'wp-internals');
            case 'External cache flag':
                return __('External cache flag', 'wp-internals');
            case 'External object cache':
                return __('External object cache', 'wp-internals');
            case 'External object cache active':
                return __('External object cache active', 'wp-internals');
            case 'External object cache active.':
                return __('External object cache active.', 'wp-internals');
            case 'External object-cache snapshot':
                return __('External object-cache snapshot', 'wp-internals');
            case 'FPM counter delta':
                return __('FPM counter delta', 'wp-internals');
            case 'FPM snapshot':
                return __('FPM snapshot', 'wp-internals');
            case 'Failed':
                return __('Failed', 'wp-internals');
            case 'Failed connections / min':
                return __('Failed connections / min', 'wp-internals');
            case 'False means counts are partial and must not be interpreted as totals.':
                return __('False means counts are partial and must not be interpreted as totals.', 'wp-internals');
            case 'Fatal error handler present':
                return __('Fatal error handler present', 'wp-internals');
            case 'Fatal-error handler':
                return __('Fatal-error handler', 'wp-internals');
            case 'Faults':
                return __('Faults', 'wp-internals');
            case 'Features that the active theme declares support for through WordPress.':
                return __('Features that the active theme declares support for through WordPress.', 'wp-internals');
            case 'Fields shown':
                return __('Fields shown', 'wp-internals');
            case 'File caches':
                return __('File caches', 'wp-internals');
            case 'File editor disabled by constants':
                return __('File editor disabled by constants', 'wp-internals');
            case 'File editor policy':
                return __('File editor policy', 'wp-internals');
            case 'File inventory':
                return __('File inventory', 'wp-internals');
            case 'File modification restriction':
                return __('File modification restriction', 'wp-internals');
            case 'File modifications':
                return __('File modifications', 'wp-internals');
            case 'File modifications disabled by constant':
                return __('File modifications disabled by constant', 'wp-internals');
            case 'File sizes are on disk, not compressed transfer sizes. Inline sizes are parsed text. Request time is not browser load time. WordPress dependency graphs, dynamic imports, runtime execution and unused code cannot be verified from HTML.':
                return __('File sizes are on disk, not compressed transfer sizes. Inline sizes are parsed text. Request time is not browser load time. WordPress dependency graphs, dynamic imports, runtime execution and unused code cannot be verified from HTML.', 'wp-internals');
            case 'Files matching checksums':
                return __('Files matching checksums', 'wp-internals');
            case 'Files not verified':
                return __('Files not verified', 'wp-internals');
            case 'Files with SHA-256 based fingerprints':
                return __('Files with SHA-256 based fingerprints', 'wp-internals');
            case 'Files with different checksums':
                return __('Files with different checksums', 'wp-internals');
            case 'Filesystem':
                return __('Filesystem', 'wp-internals');
            case 'Filesystem capacity':
                return __('Filesystem capacity', 'wp-internals');
            case 'Filesystem capacity is not the storage allowance in your hosting plan.':
                return __('Filesystem capacity is not the storage allowance in your hosting plan.', 'wp-internals');
            case 'Filesystem capacity unavailable':
                return __('Filesystem capacity unavailable', 'wp-internals');
            case 'Filesystem directory containing WordPress content, plugins, themes and other site-specific files.':
                return __('Filesystem directory containing WordPress content, plugins, themes and other site-specific files.', 'wp-internals');
            case 'Filesystem directory containing conventional WordPress plugins.':
                return __('Filesystem directory containing conventional WordPress plugins.', 'wp-internals');
            case 'Filesystem directory for automatically loaded must-use plugins.':
                return __('Filesystem directory for automatically loaded must-use plugins.', 'wp-internals');
            case 'Filesystem directory of the theme currently selected for this site.':
                return __('Filesystem directory of the theme currently selected for this site.', 'wp-internals');
            case 'Filesystem inode count':
                return __('Filesystem inode count', 'wp-internals');
            case 'Filesystem inode utilization':
                return __('Filesystem inode utilization', 'wp-internals');
            case 'Filter presence is not evidence that unauthenticated access is blocked or allowed.':
                return __('Filter presence is not evidence that unauthenticated access is blocked or allowed.', 'wp-internals');
            case 'Filter presence only; no account-specific password availability test.':
                return __('Filter presence only; no account-specific password availability test.', 'wp-internals');
            case 'Filter presence only; no application passwords are tested.':
                return __('Filter presence only; no application passwords are tested.', 'wp-internals');
            case 'Filter recorded detail':
                return __('Filter recorded detail', 'wp-internals');
            case 'First run in site timezone (optional)':
                return __('First run in site timezone (optional)', 'wp-internals');
            case 'Fixed behaviour, not extra settings.':
                return __('Fixed behaviour, not extra settings.', 'wp-internals');
            case 'Fixed observations only. Password strength, effective cookie lifetime, endpoints and runtime enforcement are not verified.':
                return __('Fixed observations only. Password strength, effective cookie lifetime, endpoints and runtime enforcement are not verified.', 'wp-internals');
            case 'Fixed paths not observed':
                return __('Fixed paths not observed', 'wp-internals');
            case 'For combined results, both sources must return usable responses. NVD timestamps describe response generation, not the freshness of the underlying database.':
                return __('For combined results, both sources must return usable responses. NVD timestamps describe response generation, not the freshness of the underlying database.', 'wp-internals');
            case 'For multiple components enable JavaScript. Individual Check buttons also work without JavaScript.':
                return __('For multiple components enable JavaScript. Individual Check buttons also work without JavaScript.', 'wp-internals');
            case 'Forced HTTPS for administration':
                return __('Forced HTTPS for administration', 'wp-internals');
            case 'Forced admin HTTPS':
                return __('Forced admin HTTPS', 'wp-internals');
            case 'Found %1$d expired database timeout markers among %2$d recent option rows. A marker does not prove a corresponding value exists or that deletion is safe. External-cache and network transients are not inspected. No cleanup was performed.':
                /* translators: %1$d is a numeric count or measurement; %2$d is a numeric count or measurement. */
                return __('Found %1$d expired database timeout markers among %2$d recent option rows. A marker does not prove a corresponding value exists or that deletion is safe. External-cache and network transients are not inspected. No cleanup was performed.', 'wp-internals');
            case 'Found %1$d revision rows among %2$d recent post rows, including autosaves. If the sample limit was reached, this is not a site-wide count. Revisions support recovery; no deletion is recommended solely from this count.':
                /* translators: %1$d is a numeric count or measurement; %2$d is a numeric count or measurement. */
                return __('Found %1$d revision rows among %2$d recent post rows, including autosaves. If the sample limit was reached, this is not a site-wide count. Revisions support recovery; no deletion is recommended solely from this count.', 'wp-internals');
            case 'Free memory':
                return __('Free memory', 'wp-internals');
            case 'Fresh official version response available':
                return __('Fresh official version response available', 'wp-internals');
            case 'Fresh version response':
                return __('Fresh version response', 'wp-internals');
            case 'Front page':
                return __('Front page', 'wp-internals');
            case 'Front page assigned':
                return __('Front page assigned', 'wp-internals');
            case 'Frontend':
                return __('Frontend', 'wp-internals');
            case 'Future adapter':
                return __('Future adapter', 'wp-internals');
            case 'Future timestamp; clock or lock anomaly':
                return __('Future timestamp; clock or lock anomaly', 'wp-internals');
            case 'Gaps, not zero':
                return __('Gaps, not zero', 'wp-internals');
            case 'Generates and manipulates universally unique identifiers.':
                return __('Generates and manipulates universally unique identifiers.', 'wp-internals');
            case 'Get commands':
                return __('Get commands', 'wp-internals');
            case 'Ghostscript version reported by the media collector, relevant to some document previews.':
                return __('Ghostscript version reported by the media collector, relevant to some document previews.', 'wp-internals');
            case 'Global SQL mode':
                return __('Global SQL mode', 'wp-internals');
            case 'Global application-password availability filter':
                return __('Global application-password availability filter', 'wp-internals');
            case 'Good':
                return __('Good', 'wp-internals');
            case 'Group-writable observed paths':
                return __('Group-writable observed paths', 'wp-internals');
            case 'HTML parsing is unavailable or failed.':
                return __('HTML parsing is unavailable or failed.', 'wp-internals');
            case 'HTML response size':
                return __('HTML response size', 'wp-internals');
            case 'HTTP protocol version reported for the current request, which may reflect a proxy-to-server connection.':
                return __('HTTP protocol version reported for the current request, which may reflect a proxy-to-server connection.', 'wp-internals');
            case 'HTTP requests observed':
                return __('HTTP requests observed', 'wp-internals');
            case 'HTTP response intercepted':
                return __('HTTP response intercepted', 'wp-internals');
            case 'HTTP-only cookie':
                return __('HTTP-only cookie', 'wp-internals');
            case 'HTTPS':
                return __('HTTPS', 'wp-internals');
            case 'Handler':
                return __('Handler', 'wp-internals');
            case 'Handles dates, time zones, intervals and formatted timestamps.':
                return __('Handles dates, time zones, intervals and formatted timestamps.', 'wp-internals');
            case 'Hash restarts':
                return __('Hash restarts', 'wp-internals');
            case 'Healthy':
                return __('Healthy', 'wp-internals');
            case 'Hidden tab':
                return __('Hidden tab', 'wp-internals');
            case 'High CVSS advisories':
                return __('High CVSS advisories', 'wp-internals');
            case 'Higher memory limit WordPress may request for administrative and other intensive tasks.':
                return __('Higher memory limit WordPress may request for administrative and other intensive tasks.', 'wp-internals');
            case 'Historical collection':
                return __('Historical collection', 'wp-internals');
            case 'Hit ratio':
                return __('Hit ratio', 'wp-internals');
            case 'Hits divided by hits plus misses; no requests means unavailable.':
                return __('Hits divided by hits plus misses; no requests means unavailable.', 'wp-internals');
            case 'Host':
                return __('Host', 'wp-internals');
            case 'Host / container':
                return __('Host / container', 'wp-internals');
            case 'Host / container / filesystem scope, not a hosting-account quota.':
                return __('Host / container / filesystem scope, not a hosting-account quota.', 'wp-internals');
            case 'Host names match':
                return __('Host names match', 'wp-internals');
            case 'Host-dependent':
                return __('Host-dependent', 'wp-internals');
            case 'Hosting Handbook':
                return __('Hosting Handbook', 'wp-internals');
            case 'Hosting account':
                return __('Hosting account', 'wp-internals');
            case 'Hosting account quotas':
                return __('Hosting account quotas', 'wp-internals');
            case 'Hosting account · not collected':
                return __('Hosting account · not collected', 'wp-internals');
            case 'Hosting environment':
                return __('Hosting environment', 'wp-internals');
            case 'Hosting limits':
                return __('Hosting limits', 'wp-internals');
            case 'Hours':
                return __('Hours', 'wp-internals');
            case 'How long the server waits for activity on a non-interactive connection before closing it. Existing sessions can have different values.':
                return __('How long the server waits for activity on a non-interactive connection before closing it. Existing sessions can have different values.', 'wp-internals');
            case 'How long the server waits for additional data from a client during a read.':
                return __('How long the server waits for additional data from a client during a read.', 'wp-internals');
            case 'How long the server waits when sending data to a client.':
                return __('How long the server waits when sending data to a client.', 'wp-internals');
            case 'I authorize daily digests to my current account: %s':
                /* translators: %s is formatted text. */
                return __('I authorize daily digests to my current account: %s', 'wp-internals');
            case 'I authorize public advisory lookup for the selected components.':
                return __('I authorize public advisory lookup for the selected components.', 'wp-internals');
            case 'I authorize this exact previewed operation and understand it may be irreversible.':
                return __('I authorize this exact previewed operation and understand it may be irreversible.', 'wp-internals');
            case 'I have a current restorable backup, a quiet maintenance window and sufficient disk space.':
                return __('I have a current restorable backup, a quiet maintenance window and sufficient disk space.', 'wp-internals');
            case 'INFO ':
                return __('INFO ', 'wp-internals');
            case 'IOPS':
                return __('IOPS', 'wp-internals');
            case 'Identifies file formats and MIME types from file content, useful for validating uploads.':
                return __('Identifies file formats and MIME types from file content, useful for validating uploads.', 'wp-internals');
            case 'Identify existing cache technology, integration and observable metrics.':
                return __('Identify existing cache technology, integration and observable metrics.', 'wp-internals');
            case 'Idle connection timeout':
                return __('Idle connection timeout', 'wp-internals');
            case 'Idle timeout used for new interactive client connections.':
                return __('Idle timeout used for new interactive client connections.', 'wp-internals');
            case 'Image and upload support':
                return __('Image and upload support', 'wp-internals');
            case 'Image editor':
                return __('Image editor', 'wp-internals');
            case 'Image editor implementation selected by WordPress for image operations.':
                return __('Image editor implementation selected by WordPress for image operations.', 'wp-internals');
            case 'Image format conversions reported as configured by WordPress.':
                return __('Image format conversions reported as configured by WordPress.', 'wp-internals');
            case 'Image formats reported as supported by GD.':
                return __('Image formats reported as supported by GD.', 'wp-internals');
            case 'Image processing and upload support':
                return __('Image processing and upload support', 'wp-internals');
            case 'ImageMagick or Imagick version reported by WordPress for the current runtime.':
                return __('ImageMagick or Imagick version reported by WordPress for the current runtime.', 'wp-internals');
            case 'Imagick':
                return __('Imagick', 'wp-internals');
            case 'Imunify360 Proactive Defense module, designed to detect or block malicious PHP execution according to its configuration. Loading it does not verify active protection.':
                return __('Imunify360 Proactive Defense module, designed to detect or block malicious PHP execution according to its configuration. Loading it does not verify active protection.', 'wp-internals');
            case 'In progress':
                return __('In progress', 'wp-internals');
            case 'In use':
                return __('In use', 'wp-internals');
            case 'In-memory resize could not be verified. Review native editor support.':
                return __('In-memory resize could not be verified. Review native editor support.', 'wp-internals');
            case 'Inactive':
                return __('Inactive', 'wp-internals');
            case 'Inactive components':
                return __('Inactive components', 'wp-internals');
            case 'Inactive declared dependencies':
                return __('Inactive declared dependencies', 'wp-internals');
            case 'Inactive plugins':
                return __('Inactive plugins', 'wp-internals');
            case 'Inactive themes':
                return __('Inactive themes', 'wp-internals');
            case 'Includes autosaves; sampled rows, not a global count.':
                return __('Includes autosaves; sampled rows, not a global count.', 'wp-internals');
            case 'Includes local query overhead, not connection establishment or a workload benchmark.':
                return __('Includes local query overhead, not connection establishment or a workload benchmark.', 'wp-internals');
            case 'Incomplete evidence':
                return __('Incomplete evidence', 'wp-internals');
            case 'Incomplete or limited detail. The recorded rows are not a complete installation inventory.':
                return __('Incomplete or limited detail. The recorded rows are not a complete installation inventory.', 'wp-internals');
            case 'Incomplete or stale':
                return __('Incomplete or stale', 'wp-internals');
            case 'Incomplete or unsupported comparison evidence':
                return __('Incomplete or unsupported comparison evidence', 'wp-internals');
            case 'Independent diagnostic connection, not proof of the active WordPress backend.':
                return __('Independent diagnostic connection, not proof of the active WordPress backend.', 'wp-internals');
            case 'Information':
                return __('Information', 'wp-internals');
            case 'Information display':
                return __('Information display', 'wp-internals');
            case 'Information structure':
                return __('Information structure', 'wp-internals');
            case 'Infrastructure':
                return __('Infrastructure', 'wp-internals');
            case 'Infrastructure information is restricted':
                return __('Infrastructure information is restricted', 'wp-internals');
            case 'Infrastructure pauses when hidden. PHP display refresh suspends; passive collection remains independent.':
                return __('Infrastructure pauses when hidden. PHP display refresh suspends; passive collection remains independent.', 'wp-internals');
            case 'Infrastructure settings are restricted':
                return __('Infrastructure settings are restricted', 'wp-internals');
            case 'Infrastructure trends':
                return __('Infrastructure trends', 'wp-internals');
            case 'Infrastructure → OPcache':
                return __('Infrastructure → OPcache', 'wp-internals');
            case 'Inline content in inspected declarations':
                return __('Inline content in inspected declarations', 'wp-internals');
            case 'InnoDB buffer pool':
                return __('InnoDB buffer pool', 'wp-internals');
            case 'InnoDB log buffer':
                return __('InnoDB log buffer', 'wp-internals');
            case 'InnoDB page size':
                return __('InnoDB page size', 'wp-internals');
            case 'InnoDB read rate':
                return __('InnoDB read rate', 'wp-internals');
            case 'InnoDB row lock waits present at observation time. Sustained waits may delay transactions.':
                return __('InnoDB row lock waits present at observation time. Sustained waits may delay transactions.', 'wp-internals');
            case 'InnoDB write rate':
                return __('InnoDB write rate', 'wp-internals');
            case 'Inode usage and limits':
                return __('Inode usage and limits', 'wp-internals');
            case 'Inspect newest options':
                return __('Inspect newest options', 'wp-internals');
            case 'Inspect next window':
                return __('Inspect next window', 'wp-internals');
            case 'Inspect unverified or external resources in browser developer tools before drawing size or performance conclusions.':
                return __('Inspect unverified or external resources in browser developer tools before drawing size or performance conclusions.', 'wp-internals');
            case 'Inspected %1$d recent option rows. Autoload payload in these rows: %2$s; largest observed option: %3$s. These are stored byte measurements, not PHP memory usage. If the sample limit was reached, totals may be incomplete. Review large settings without deleting them blindly.':
                /* translators: %1$d is a numeric count or measurement; %2$s is formatted text; %3$s is formatted text. */
                return __('Inspected %1$d recent option rows. Autoload payload in these rows: %2$s; largest observed option: %3$s. These are stored byte measurements, not PHP memory usage. If the sample limit was reached, totals may be incomplete. Review large settings without deleting them blindly.', 'wp-internals');
            case 'Inspected declarations':
                return __('Inspected declarations', 'wp-internals');
            case 'Inspected options':
                return __('Inspected options', 'wp-internals');
            case 'Inspection':
                return __('Inspection', 'wp-internals');
            case 'Inspection only':
                return __('Inspection only', 'wp-internals');
            case 'Inspects PHP classes, functions, methods and their declarations at runtime.':
                return __('Inspects PHP classes, functions, methods and their declarations at runtime.', 'wp-internals');
            case 'Installation':
                return __('Installation', 'wp-internals');
            case 'Installation URL has valid HTTP(S) structure':
                return __('Installation URL has valid HTTP(S) structure', 'wp-internals');
            case 'Installation URL structure':
                return __('Installation URL structure', 'wp-internals');
            case 'Installation directories and access permissions':
                return __('Installation directories and access permissions', 'wp-internals');
            case 'Installation root present':
                return __('Installation root present', 'wp-internals');
            case 'Installation type':
                return __('Installation type', 'wp-internals');
            case 'Installation, site addresses and core settings':
                return __('Installation, site addresses and core settings', 'wp-internals');
            case 'Installed WordPress core version. Used when evaluating compatibility and updates.':
                return __('Installed WordPress core version. Used when evaluating compatibility and updates.', 'wp-internals');
            case 'Installed parent theme version and available update information reported by WordPress.':
                return __('Installed parent theme version and available update information reported by WordPress.', 'wp-internals');
            case 'Installed regular plugin headers and current-site/network activation references. Active configuration is not proof of execution; inactive is not proof of disuse.':
                return __('Installed regular plugin headers and current-site/network activation references. Active configuration is not proof of execution; inactive is not proof of disuse.', 'wp-internals');
            case 'Installed runtime':
                return __('Installed runtime', 'wp-internals');
            case 'Installed theme headers, current stylesheet/template and observed block-template metadata. Shared or missing roots may prevent a complete observation.':
                return __('Installed theme headers, current stylesheet/template and observed block-template metadata. Shared or missing roots may prevent a complete observation.', 'wp-internals');
            case 'Installed theme that is not selected for this site. No matched local description is available.':
                return __('Installed theme that is not selected for this site. No matched local description is available.', 'wp-internals');
            case 'Installed theme version and any update information reported by WordPress.':
                return __('Installed theme version and any update information reported by WordPress.', 'wp-internals');
            case 'Installed versions':
                return __('Installed versions', 'wp-internals');
            case 'Instance connections, including other workloads and possibly this monitor.':
                return __('Instance connections, including other workloads and possibly this monitor.', 'wp-internals');
            case 'Instance statistics may include other workloads. No caching engine, cache flushing, service configuration or installation.':
                return __('Instance statistics may include other workloads. No caching engine, cache flushing, service configuration or installation.', 'wp-internals');
            case 'Instantaneous reported commands per second.':
                return __('Instantaneous reported commands per second.', 'wp-internals');
            case 'Integration and connectivity':
                return __('Integration and connectivity', 'wp-internals');
            case 'Integration and externally observed cache behavior require separate evidence.':
                return __('Integration and externally observed cache behavior require separate evidence.', 'wp-internals');
            case 'Integration flags':
                return __('Integration flags', 'wp-internals');
            case 'Integration preferences apply to this site, not just this administrator.':
                return __('Integration preferences apply to this site, not just this administrator.', 'wp-internals');
            case 'Integrations':
                return __('Integrations', 'wp-internals');
            case 'Interactive connection timeout':
                return __('Interactive connection timeout', 'wp-internals');
            case 'Internal function tests':
                return __('Internal function tests', 'wp-internals');
            case 'Internal temporary table limit':
                return __('Internal temporary table limit', 'wp-internals');
            case 'Interrupted / outcome unconfirmed':
                return __('Interrupted / outcome unconfirmed', 'wp-internals');
            case 'Interval (hours, 1–168)':
                return __('Interval (hours, 1–168)', 'wp-internals');
            case 'Interval between source-file timestamp checks when validation is enabled.':
                return __('Interval between source-file timestamp checks when validation is enabled.', 'wp-internals');
            case 'Interval in seconds used for WordPress autosaves.':
                return __('Interval in seconds used for WordPress autosaves.', 'wp-internals');
            case 'Invalid':
                return __('Invalid', 'wp-internals');
            case 'Invalid maintenance selection.':
                return __('Invalid maintenance selection.', 'wp-internals');
            case 'Invalid or missing recurring intervals':
                return __('Invalid or missing recurring intervals', 'wp-internals');
            case 'Invalid request.':
                return __('Invalid request.', 'wp-internals');
            case 'Inventory':
                return __('Inventory', 'wp-internals');
            case 'Inventory complete':
                return __('Inventory complete', 'wp-internals');
            case 'Inventory entries visited':
                return __('Inventory entries visited', 'wp-internals');
            case 'Inventory observations, not proof of malicious code. Root custom files may be legitimate.':
                return __('Inventory observations, not proof of malicious code. Root custom files may be legitimate.', 'wp-internals');
            case 'Isolated Cron execution test':
                return __('Isolated Cron execution test', 'wp-internals');
            case 'Isolated media processing test':
                return __('Isolated media processing test', 'wp-internals');
            case 'Isolated object cache test':
                return __('Isolated object cache test', 'wp-internals');
            case 'Items':
                return __('Items', 'wp-internals');
            case 'JIT active':
                return __('JIT active', 'wp-internals');
            case 'JIT enabled':
                return __('JIT enabled', 'wp-internals');
            case 'JSON round-trip':
                return __('JSON round-trip', 'wp-internals');
            case 'Join buffer':
                return __('Join buffer', 'wp-internals');
            case 'Keep revisions':
                return __('Keep revisions', 'wp-internals');
            case 'Keep unavailable readings behind a secondary disclosure.':
                return __('Keep unavailable readings behind a secondary disclosure.', 'wp-internals');
            case 'Kernel-reported elapsed time, not website uptime.':
                return __('Kernel-reported elapsed time, not website uptime.', 'wp-internals');
            case 'Keys':
                return __('Keys', 'wp-internals');
            case 'Keys with expiry':
                return __('Keys with expiry', 'wp-internals');
            case 'Keyspace':
                return __('Keyspace', 'wp-internals');
            case 'Known':
                return __('Known', 'wp-internals');
            case 'Known active plugin identities are clues, not a verified cache backend.':
                return __('Known active plugin identities are clues, not a verified cache backend.', 'wp-internals');
            case 'Known advisories':
                return __('Known advisories', 'wp-internals');
            case 'Language used by the current user in the WordPress administration interface.':
                return __('Language used by the current user in the WordPress administration interface.', 'wp-internals');
            case 'Language used by the website for default WordPress translations.':
                return __('Language used by the website for default WordPress translations.', 'wp-internals');
            case 'Largest sampled autoloaded option':
                return __('Largest sampled autoloaded option', 'wp-internals');
            case 'Largest sampled option':
                return __('Largest sampled option', 'wp-internals');
            case 'Last 24 hours':
                return __('Last 24 hours', 'wp-internals');
            case 'Last 30 days':
                return __('Last 30 days', 'wp-internals');
            case 'Last 7 days':
                return __('Last 7 days', 'wp-internals');
            case 'Last Quick check: %s · %d / %d recorded · %d unavailable · %s UTC':
                /* translators: %1$s is formatted text; %2$d is a numeric count or measurement; %3$d is a numeric count or measurement; %4$d is a numeric count or measurement; %5$s is formatted text. */
                return __('Last Quick check: %1$s · %2$d / %3$d recorded · %4$d unavailable · %5$s UTC', 'wp-internals');
            case 'Last finished':
                return __('Last finished', 'wp-internals');
            case 'Last manual survey:':
                return __('Last manual survey:', 'wp-internals');
            case 'Last manual survey; a bounded file count is not an authoritative inode quota.':
                return __('Last manual survey; a bounded file count is not an authoritative inode quota.', 'wp-internals');
            case 'Last observation in this admin session only. Open Infrastructure to measure; no sampling starts here.':
                return __('Last observation in this admin session only. Open Infrastructure to measure; no sampling starts here.', 'wp-internals');
            case 'Last recorded outcome':
                return __('Last recorded outcome', 'wp-internals');
            case 'Last retained usable detail':
                return __('Last retained usable detail', 'wp-internals');
            case 'Last retained usable detail (not a new result)':
                return __('Last retained usable detail (not a new result)', 'wp-internals');
            case 'Last retained usable observation (not a new result)':
                return __('Last retained usable observation (not a new result)', 'wp-internals');
            case 'Last started':
                return __('Last started', 'wp-internals');
            case 'Last submission attempt':
                return __('Last submission attempt', 'wp-internals');
            case 'Last usable local result':
                return __('Last usable local result', 'wp-internals');
            case 'Later observation':
                return __('Later observation', 'wp-internals');
            case 'Later recorded observation':
                return __('Later recorded observation', 'wp-internals');
            case 'Latest finding':
                return __('Latest finding', 'wp-internals');
            case 'Latest findings':
                return __('Latest findings', 'wp-internals');
            case 'Latest incomplete scheduled attempt':
                return __('Latest incomplete scheduled attempt', 'wp-internals');
            case 'Latest recorded summary':
                return __('Latest recorded summary', 'wp-internals');
            case 'Latest report':
                return __('Latest report', 'wp-internals');
            case 'Latest retained scheduled evidence':
                return __('Latest retained scheduled evidence', 'wp-internals');
            case 'Latest selected observation':
                return __('Latest selected observation', 'wp-internals');
            case 'Layout and availability':
                return __('Layout and availability', 'wp-internals');
            case 'Leave empty to start after the interval. Saving an enabled profile authorizes a new schedule. Ambiguous daylight-saving times are rejected.':
                return __('Leave empty to start after the interval. Saving an enabled profile authorizes a new schedule. Ambiguous daylight-saving times are rejected.', 'wp-internals');
            case 'Legacy / unclassified':
                return __('Legacy / unclassified', 'wp-internals');
            case 'Legacy INFO fallback':
                return __('Legacy INFO fallback', 'wp-internals');
            case 'Legacy PHP opcode and variable caching extension. Its presence does not establish compatibility with the current runtime.':
                return __('Legacy PHP opcode and variable caching extension. Its presence does not establish compatibility with the current runtime.', 'wp-internals');
            case 'Legacy checks · ':
                return __('Legacy checks · ', 'wp-internals');
            case 'Legacy query cache mode':
                return __('Legacy query cache mode', 'wp-internals');
            case 'Legacy query cache size':
                return __('Legacy query cache size', 'wp-internals');
            case 'Length indicator for explicitly defined values only, not a strength or entropy test. Values are not retained.':
                return __('Length indicator for explicitly defined values only, not a strength or entropy test. Values are not retained.', 'wp-internals');
            case 'Lifecycle / compatibility observation':
                return __('Lifecycle / compatibility observation', 'wp-internals');
            case 'Lifetime of cached resolved filesystem paths in seconds.':
                return __('Lifetime of cached resolved filesystem paths in seconds.', 'wp-internals');
            case 'Lifetime of the PHP session cookie; zero generally means until the browser session ends.':
                return __('Lifetime of the PHP session cookie; zero generally means until the browser session ends.', 'wp-internals');
            case 'Limit minus reported memory, clamped to zero. Not OS free memory or guaranteed writable bytes.':
                return __('Limit minus reported memory, clamped to zero. Not OS free memory or guaranteed writable bytes.', 'wp-internals');
            case 'Limited profile only. Active connectivity, vulnerability, integrity, cache and media tests remain manual.':
                return __('Limited profile only. Active connectivity, vulnerability, integrity, cache and media tests remain manual.', 'wp-internals');
            case 'List':
                return __('List', 'wp-internals');
            case 'Live compute gauges · disk from detailed snapshot':
                return __('Live compute gauges · disk from detailed snapshot', 'wp-internals');
            case 'Live compute gauges · other values from detailed snapshot':
                return __('Live compute gauges · other values from detailed snapshot', 'wp-internals');
            case 'Live compute sample:':
                return __('Live compute sample:', 'wp-internals');
            case 'Live sampling':
                return __('Live sampling', 'wp-internals');
            case 'Live view':
                return __('Live view', 'wp-internals');
            case 'Live view enabled by default':
                return __('Live view enabled by default', 'wp-internals');
            case 'Live view never repeats directory surveys.':
                return __('Live view never repeats directory surveys.', 'wp-internals');
            case 'Load average':
                return __('Load average', 'wp-internals');
            case 'Loaded':
                return __('Loaded', 'wp-internals');
            case 'Loaded PHP extensions':
                return __('Loaded PHP extensions', 'wp-internals');
            case 'Loaded in this PHP request. Some extensions are optional or have alternatives.':
                return __('Loaded in this PHP request. Some extensions are optional or have alternatives.', 'wp-internals');
            case 'Loaded in this PHP runtime; its purpose is not covered by the bundled reference. Consult your hosting provider or the extension developer.':
                return __('Loaded in this PHP runtime; its purpose is not covered by the bundled reference. Consult your hosting provider or the extension developer.', 'wp-internals');
            case 'Loading attributes':
                return __('Loading attributes', 'wp-internals');
            case 'Local':
                return __('Local', 'wp-internals');
            case 'Local CPU quota':
                return __('Local CPU quota', 'wp-internals');
            case 'Local OS and cgroup measurements; provider account limits are not collected.':
                return __('Local OS and cgroup measurements; provider account limits are not collected.', 'wp-internals');
            case 'Local configuration snapshot':
                return __('Local configuration snapshot', 'wp-internals');
            case 'Local functional tests':
                return __('Local functional tests', 'wp-internals');
            case 'Local inbox':
                return __('Local inbox', 'wp-internals');
            case 'Lock age (seconds)':
                return __('Lock age (seconds)', 'wp-internals');
            case 'Lock observation source':
                return __('Lock observation source', 'wp-internals');
            case 'Lock observed; timeout not verified':
                return __('Lock observed; timeout not verified', 'wp-internals');
            case 'Lock timeout (seconds)':
                return __('Lock timeout (seconds)', 'wp-internals');
            case 'Log errors':
                return __('Log errors', 'wp-internals');
            case 'Logical CPUs':
                return __('Logical CPUs', 'wp-internals');
            case 'Logical file sizes only, not allocated disk blocks. No symlink traversal, file contents, or account-wide inode claims. Database storage is available separately in Database diagnostics. The survey is not repeated by live refresh.':
                return __('Logical file sizes only, not allocated disk blocks. No symlink traversal, file contents, or account-wide inode claims. Database storage is available separately in Database diagnostics. The survey is not repeated by live refresh.', 'wp-internals');
            case 'Logical processors visible to the runtime; not an account quota.':
                return __('Logical processors visible to the runtime; not an account quota.', 'wp-internals');
            case 'Logical size':
                return __('Logical size', 'wp-internals');
            case 'Loopback':
                return __('Loopback', 'wp-internals');
            case 'Low CVSS advisories':
                return __('Low CVSS advisories', 'wp-internals');
            case 'MEMORY table limit':
                return __('MEMORY table limit', 'wp-internals');
            case 'Maintains PHP session state across requests, commonly through a session cookie and server-side storage.':
                return __('Maintains PHP session state across requests, commonly through a session cookie and server-side storage.', 'wp-internals');
            case 'Maintenance':
                return __('Maintenance', 'wp-internals');
            case 'Maintenance drop-in present':
                return __('Maintenance drop-in present', 'wp-internals');
            case 'Maintenance file modification age':
                return __('Maintenance file modification age', 'wp-internals');
            case 'Maintenance is restricted or this database configuration is unsupported.':
                return __('Maintenance is restricted or this database configuration is unsupported.', 'wp-internals');
            case 'Maintenance marker present':
                return __('Maintenance marker present', 'wp-internals');
            case 'Maintenance state':
                return __('Maintenance state', 'wp-internals');
            case 'Major core update filter present':
                return __('Major core update filter present', 'wp-internals');
            case 'Major update filter':
                return __('Major update filter', 'wp-internals');
            case 'Malformed advisory records':
                return __('Malformed advisory records', 'wp-internals');
            case 'Malformed, oversized or duplicate capability records remain unverified.':
                return __('Malformed, oversized or duplicate capability records remain unverified.', 'wp-internals');
            case 'Manifest entries outside core scope':
                return __('Manifest entries outside core scope', 'wp-internals');
            case 'Manual WP-CLI':
                return __('Manual WP-CLI', 'wp-internals');
            case 'Manual connection':
                return __('Manual connection', 'wp-internals');
            case 'Manual endpoints are defined by the site operator, not browser-submitted addresses.':
                return __('Manual endpoints are defined by the site operator, not browser-submitted addresses.', 'wp-internals');
            case 'Manual only':
                return __('Manual only', 'wp-internals');
            case 'Manual refresh available':
                return __('Manual refresh available', 'wp-internals');
            case 'Manual restarts':
                return __('Manual restarts', 'wp-internals');
            case 'Manual web':
                return __('Manual web', 'wp-internals');
            case 'MariaDB community maintenance':
                return __('MariaDB community maintenance', 'wp-internals');
            case 'MariaDB identification':
                return __('MariaDB identification', 'wp-internals');
            case 'MariaDB maintenance':
                return __('MariaDB maintenance', 'wp-internals');
            case 'MariaDB reported':
                return __('MariaDB reported', 'wp-internals');
            case 'Mark read':
                return __('Mark read', 'wp-internals');
            case 'Markup ID':
                return __('Markup ID', 'wp-internals');
            case 'Match':
                return __('Match', 'wp-internals');
            case 'Matches and transforms text using Perl-compatible regular expressions.':
                return __('Matches and transforms text using Perl-compatible regular expressions.', 'wp-internals');
            case 'Matching detailed report is unavailable for the latest summary. Earlier detail must not be interpreted as the latest result.':
                return __('Matching detailed report is unavailable for the latest summary. Earlier detail must not be interpreted as the latest result.', 'wp-internals');
            case 'Matching files':
                return __('Matching files', 'wp-internals');
            case 'Maximum 91 rows':
                return __('Maximum 91 rows', 'wp-internals');
            case 'Maximum cached keys':
                return __('Maximum cached keys', 'wp-internals');
            case 'Maximum communication packet size reported by the native database information collector.':
                return __('Maximum communication packet size reported by the native database information collector.', 'wp-internals');
            case 'Maximum configured memory per request; -1 means no PHP limit.':
                return __('Maximum configured memory per request; -1 means no PHP limit.', 'wp-internals');
            case 'Maximum connections':
                return __('Maximum connections', 'wp-internals');
            case 'Maximum depth of nested input arrays accepted by PHP.':
                return __('Maximum depth of nested input arrays accepted by PHP.', 'wp-internals');
            case 'Maximum files permitted in one PHP upload request.':
                return __('Maximum files permitted in one PHP upload request.', 'wp-internals');
            case 'Maximum individual file size reported by PHP.':
                return __('Maximum individual file size reported by PHP.', 'wp-internals');
            case 'Maximum input variables':
                return __('Maximum input variables', 'wp-internals');
            case 'Maximum memory a PHP script is permitted to allocate under this runtime setting.':
                return __('Maximum memory a PHP script is permitted to allocate under this runtime setting.', 'wp-internals');
            case 'Maximum number of files that can be uploaded in a single request.':
                return __('Maximum number of files that can be uploaded in a single request.', 'wp-internals');
            case 'Maximum number of incoming variables accepted for each input source, such as a large submitted form.':
                return __('Maximum number of incoming variables accepted for each input source, such as a large submitted form.', 'wp-internals');
            case 'Maximum packet size':
                return __('Maximum packet size', 'wp-internals');
            case 'Maximum sample rows':
                return __('Maximum sample rows', 'wp-internals');
            case 'Maximum simultaneous client connections permitted by the database server. Actual capacity can also depend on other server limits.':
                return __('Maximum simultaneous client connections permitted by the database server. Actual capacity can also depend on other server limits.', 'wp-internals');
            case 'Maximum simultaneous database connections reported by the native information collector.':
                return __('Maximum simultaneous database connections reported by the native information collector.', 'wp-internals');
            case 'Maximum size of a communication packet or generated intermediate string. Large imports may encounter this limit.':
                return __('Maximum size of a communication packet or generated intermediate string. Large imports may encounter this limit.', 'wp-internals');
            case 'Maximum size of a single uploaded file under this PHP setting.':
                return __('Maximum size of a single uploaded file under this PHP setting.', 'wp-internals');
            case 'Maximum size of user-created MEMORY tables and, in some configurations, an additional temporary-table limit.':
                return __('Maximum size of user-created MEMORY tables and, in some configurations, an additional temporary-table limit.', 'wp-internals');
            case 'Maximum total POST body size reported by PHP.':
                return __('Maximum total POST body size reported by PHP.', 'wp-internals');
            case 'Maximum total size of an HTTP POST body. Other limits can be more restrictive.':
                return __('Maximum total size of an HTTP POST body. Other limits can be more restrictive.', 'wp-internals');
            case 'Maximum upload size':
                return __('Maximum upload size', 'wp-internals');
            case 'May be intentional custom administration. Review stored grants; this is not proof of escalation.':
                return __('May be intentional custom administration. Review stored grants; this is not proof of escalation.', 'wp-internals');
            case 'May rebuild a table and reclaim space; additional disk space and locks may be required.':
                return __('May rebuild a table and reclaim space; additional disk space and locks may be required.', 'wp-internals');
            case 'Measure storage':
                return __('Measure storage', 'wp-internals');
            case 'Measurement':
                return __('Measurement', 'wp-internals');
            case 'Measurement coverage or reference differs':
                return __('Measurement coverage or reference differs', 'wp-internals');
            case 'Measurement, value, scope and explanation.':
                return __('Measurement, value, scope and explanation.', 'wp-internals');
            case 'Measurements':
                return __('Measurements', 'wp-internals');
            case 'Mechanism configured to store PHP session data.':
                return __('Mechanism configured to store PHP session data.', 'wp-internals');
            case 'Media':
                return __('Media', 'wp-internals');
            case 'Media editor resize':
                return __('Media editor resize', 'wp-internals');
            case 'Media uploads':
                return __('Media uploads', 'wp-internals');
            case 'Medium CVSS advisories':
                return __('Medium CVSS advisories', 'wp-internals');
            case 'Members assigned administrator role':
                return __('Members assigned administrator role', 'wp-internals');
            case 'Members with direct additional selected grants':
                return __('Members with direct additional selected grants', 'wp-internals');
            case 'Members with direct selected denials':
                return __('Members with direct selected denials', 'wp-internals');
            case 'Members with multiple roles':
                return __('Members with multiple roles', 'wp-internals');
            case 'Members with selected elevated stored grants':
                return __('Members with selected elevated stored grants', 'wp-internals');
            case 'Members with selected grant overrides':
                return __('Members with selected grant overrides', 'wp-internals');
            case 'Members without a recognized role':
                return __('Members without a recognized role', 'wp-internals');
            case 'Membership records evaluated':
                return __('Membership records evaluated', 'wp-internals');
            case 'Membership records examined':
                return __('Membership records examined', 'wp-internals');
            case 'Membership sample complete within limits':
                return __('Membership sample complete within limits', 'wp-internals');
            case 'Memcache extension':
                return __('Memcache extension', 'wp-internals');
            case 'Memcached':
                return __('Memcached', 'wp-internals');
            case 'Memcached extension':
                return __('Memcached extension', 'wp-internals');
            case 'Memory':
                return __('Memory', 'wp-internals');
            case 'Memory (MB)':
                return __('Memory (MB)', 'wp-internals');
            case 'Memory allocated to JIT-generated machine code when JIT is supported and active.':
                return __('Memory allocated to JIT-generated machine code when JIT is supported and active.', 'wp-internals');
            case 'Memory allocated to the InnoDB cache for table data and indexes, reducing storage reads.':
                return __('Memory allocated to the InnoDB cache for table data and indexes, reducing storage reads.', 'wp-internals');
            case 'Memory and PHP':
                return __('Memory and PHP', 'wp-internals');
            case 'Memory configured for the legacy query-result cache on servers that support it. This variable is absent on modern MySQL versions.':
                return __('Memory configured for the legacy query-result cache on servers that support it. This variable is absent on modern MySQL versions.', 'wp-internals');
            case 'Memory fragmentation ratio':
                return __('Memory fragmentation ratio', 'wp-internals');
            case 'Memory limit':
                return __('Memory limit', 'wp-internals');
            case 'Memory limit WordPress requests for ordinary operations, subject to PHP and host constraints.':
                return __('Memory limit WordPress requests for ordinary operations, subject to PHP and host constraints.', 'wp-internals');
            case 'Memory limit for caching resolved filesystem paths.':
                return __('Memory limit for caching resolved filesystem paths.', 'wp-internals');
            case 'Memory limits':
                return __('Memory limits', 'wp-internals');
            case 'Memory occupied':
                return __('Memory occupied', 'wp-internals');
            case 'Memory reading':
                return __('Memory reading', 'wp-internals');
            case 'Memory used':
                return __('Memory used', 'wp-internals');
            case 'Memory used to buffer redo log records before writing them to storage.':
                return __('Memory used to buffer redo log records before writing them to storage.', 'wp-internals');
            case 'Memory-related limit for internal temporary tables. Exact behavior depends on the database engine and version.':
                return __('Memory-related limit for internal temporary tables. Exact behavior depends on the database engine and version.', 'wp-internals');
            case 'Meta capability filter registered':
                return __('Meta capability filter registered', 'wp-internals');
            case 'Metadata estimates only; not total disk usage.':
                return __('Metadata estimates only; not total disk usage.', 'wp-internals');
            case 'Metadata row presence only, including possibly empty or expired sessions. Not an active-session count.':
                return __('Metadata row presence only, including possibly empty or expired sessions. Not an active-session count.', 'wp-internals');
            case 'Metadata row presence only, including possibly empty or revoked credentials. No values are selected.':
                return __('Metadata row presence only, including possibly empty or revoked credentials. No values are selected.', 'wp-internals');
            case 'Metadata whose referenced comment does not exist.':
                return __('Metadata whose referenced comment does not exist.', 'wp-internals');
            case 'Metadata whose referenced post does not exist.':
                return __('Metadata whose referenced post does not exist.', 'wp-internals');
            case 'Metadata whose referenced term does not exist.':
                return __('Metadata whose referenced term does not exist.', 'wp-internals');
            case 'Method':
                return __('Method', 'wp-internals');
            case 'Method provenance not recorded':
                return __('Method provenance not recorded', 'wp-internals');
            case 'Minimal official version-check request; normal updater compatibility metadata is not fully included.':
                return __('Minimal official version-check request; normal updater compatibility metadata is not fully included.', 'wp-internals');
            case 'Minimum 1 second · Maximum 99 h 59 min 59 s':
                return __('Minimum 1 second · Maximum 99 h 59 min 59 s', 'wp-internals');
            case 'Minimum interval: 1 second':
                return __('Minimum interval: 1 second', 'wp-internals');
            case 'Minimums verified':
                return __('Minimums verified', 'wp-internals');
            case 'Minor core update filter present':
                return __('Minor core update filter present', 'wp-internals');
            case 'Minor only':
                return __('Minor only', 'wp-internals');
            case 'Minor update filter':
                return __('Minor update filter', 'wp-internals');
            case 'Minutes':
                return __('Minutes', 'wp-internals');
            case 'Missing':
                return __('Missing', 'wp-internals');
            case 'Missing data is not zero or healthy.':
                return __('Missing data is not zero or healthy.', 'wp-internals');
            case 'Missing declared dependencies':
                return __('Missing declared dependencies', 'wp-internals');
            case 'Missing expected core files':
                return __('Missing expected core files', 'wp-internals');
            case 'Missing files':
                return __('Missing files', 'wp-internals');
            case 'Missing paths':
                return __('Missing paths', 'wp-internals');
            case 'Mode bits only; effective permissions depend on the host.':
                return __('Mode bits only; effective permissions depend on the host.', 'wp-internals');
            case 'Mode bits only; this does not establish access by another hosting account.':
                return __('Mode bits only; this does not establish access by another hosting account.', 'wp-internals');
            case 'Mode-bit metadata only. It is not proof that other hosting accounts or HTTP clients can access the file.':
                return __('Mode-bit metadata only. It is not proof that other hosting accounts or HTTP clients can access the file.', 'wp-internals');
            case 'Modified files':
                return __('Modified files', 'wp-internals');
            case 'Monarx runtime application self-protection extension for PHP. The loaded module alone does not establish protection status.':
                return __('Monarx runtime application self-protection extension for PHP. The loaded module alone does not establish protection status.', 'wp-internals');
            case 'Monitor this service':
                return __('Monitor this service', 'wp-internals');
            case 'Monitoring':
                return __('Monitoring', 'wp-internals');
            case 'Monitoring policy':
                return __('Monitoring policy', 'wp-internals');
            case 'Monitoring safeguards':
                return __('Monitoring safeguards', 'wp-internals');
            case 'Mounted filesystem':
                return __('Mounted filesystem', 'wp-internals');
            case 'Mounted filesystem · not collected':
                return __('Mounted filesystem · not collected', 'wp-internals');
            case 'Multiple events for the same hook and timestamp may have different arguments and can be legitimate.':
                return __('Multiple events for the same hook and timestamp may have different arguments and can be legitimate.', 'wp-internals');
            case 'Multisite':
                return __('Multisite', 'wp-internals');
            case 'Multisite enabled':
                return __('Multisite enabled', 'wp-internals');
            case 'Multisite installation':
                return __('Multisite installation', 'wp-internals');
            case 'Multisite sunrise drop-in present':
                return __('Multisite sunrise drop-in present', 'wp-internals');
            case 'Must-use loader files':
                return __('Must-use loader files', 'wp-internals');
            case 'Must-use loader files and recognized native drop-ins. Presence alone does not establish execution or cache health.':
                return __('Must-use loader files and recognized native drop-ins. Presence alone does not establish execution or cache health.', 'wp-internals');
            case 'Must-use loader present':
                return __('Must-use loader present', 'wp-internals');
            case 'Must-use loaders':
                return __('Must-use loaders', 'wp-internals');
            case 'Must-use plugin loaded automatically by WordPress. No matched local description is available.':
                return __('Must-use plugin loaded automatically by WordPress. No matched local description is available.', 'wp-internals');
            case 'Must-use plugins':
                return __('Must-use plugins', 'wp-internals');
            case 'Must-use plugins directory present':
                return __('Must-use plugins directory present', 'wp-internals');
            case 'MyISAM only, after a recent check reports corruption. InnoDB repair is not supported.':
                return __('MyISAM only, after a recent check reports corruption. InnoDB repair is not supported.', 'wp-internals');
            case 'MySQL / MariaDB':
                return __('MySQL / MariaDB', 'wp-internals');
            case 'MySQL-compatible; vendor unconfirmed':
                return __('MySQL-compatible; vendor unconfirmed', 'wp-internals');
            case 'NVD last usable':
                return __('NVD last usable', 'wp-internals');
            case 'NVD response generated: %s UTC':
                /* translators: %s is formatted text. */
                return __('NVD response generated: %s UTC', 'wp-internals');
            case 'Native':
                return __('Native', 'wp-internals');
            case 'Native CPU and memory':
                return __('Native CPU and memory', 'wp-internals');
            case 'Native PHP client driver used by supported MySQL extensions to communicate with a database server.':
                return __('Native PHP client driver used by supported MySQL extensions to communicate with a database server.', 'wp-internals');
            case 'Native PHP runtime · In-memory OPcache instance':
                return __('Native PHP runtime · In-memory OPcache instance', 'wp-internals');
            case 'Native PNG editor support unavailable; optional support is not assumed.':
                return __('Native PNG editor support unavailable; optional support is not assumed.', 'wp-internals');
            case 'Native Site Health result':
                return __('Native Site Health result', 'wp-internals');
            case 'Native Site Health summary of the site status, not a fresh independent diagnostic.':
                return __('Native Site Health summary of the site status, not a fresh independent diagnostic.', 'wp-internals');
            case 'Native WordPress check':
                return __('Native WordPress check', 'wp-internals');
            case 'Native application password prerequisites':
                return __('Native application password prerequisites', 'wp-internals');
            case 'Native autoload selection (method code)':
                return __('Native autoload selection (method code)', 'wp-internals');
            case 'Native cached count for the installation/shared user table; not a current-site membership count.':
                return __('Native cached count for the installation/shared user table; not a current-site membership count.', 'wp-internals');
            case 'Native configuration or runtime flag.':
                return __('Native configuration or runtime flag.', 'wp-internals');
            case 'Native default / other':
                return __('Native default / other', 'wp-internals');
            case 'Native environment readings do not establish the hosting type or purchased plan.':
                return __('Native environment readings do not establish the hosting type or purchased plan.', 'wp-internals');
            case 'Native event missing; reconcile':
                return __('Native event missing; reconcile', 'wp-internals');
            case 'Native external object cache flag':
                return __('Native external object cache flag', 'wp-internals');
            case 'Native external object cache flag active':
                return __('Native external object cache flag active', 'wp-internals');
            case 'Native fatal-error handler disabled':
                return __('Native fatal-error handler disabled', 'wp-internals');
            case 'Native filesystem readings':
                return __('Native filesystem readings', 'wp-internals');
            case 'Native header reads':
                return __('Native header reads', 'wp-internals');
            case 'Native information about communication with WordPress.org; this snapshot does not initiate a network test.':
                return __('Native information about communication with WordPress.org; this snapshot does not initiate a network test.', 'wp-internals');
            case 'Native local caches need no connection settings.':
                return __('Native local caches need no connection settings.', 'wp-internals');
            case 'Native maintenance':
                return __('Native maintenance', 'wp-internals');
            case 'Native measurement scope':
                return __('Native measurement scope', 'wp-internals');
            case 'Native option snapshot':
                return __('Native option snapshot', 'wp-internals');
            case 'Native reported count; it may be cached.':
                return __('Native reported count; it may be cached.', 'wp-internals');
            case 'Native reported user count (aggregate)':
                return __('Native reported user count (aggregate)', 'wp-internals');
            case 'Native request cache context.':
                return __('Native request cache context.', 'wp-internals');
            case 'Native resource measurements and available infrastructure.':
                return __('Native resource measurements and available infrastructure.', 'wp-internals');
            case 'Native result':
                return __('Native result', 'wp-internals');
            case 'Native scheduling':
                return __('Native scheduling', 'wp-internals');
            case 'Native status availability; configuration alone does not establish a working cache.':
                return __('Native status availability; configuration alone does not establish a working cache.', 'wp-internals');
            case 'Native systems':
                return __('Native systems', 'wp-internals');
            case 'Native update check requested; inspect the resulting cache':
                return __('Native update check requested; inspect the resulting cache', 'wp-internals');
            case 'Native update checks may send component metadata and site context to configured providers.':
                return __('Native update checks may send component metadata and site context to configured providers.', 'wp-internals');
            case 'Native upload configuration available':
                return __('Native upload configuration available', 'wp-internals');
            case 'Needs attention':
                return __('Needs attention', 'wp-internals');
            case 'Needs review':
                return __('Needs review', 'wp-internals');
            case 'Network counters':
                return __('Network counters', 'wp-internals');
            case 'Network input':
                return __('Network input', 'wp-internals');
            case 'Network management capability':
                return __('Network management capability', 'wp-internals');
            case 'Network output':
                return __('Network output', 'wp-internals');
            case 'Network policies':
                return __('Network policies', 'wp-internals');
            case 'Network read timeout':
                return __('Network read timeout', 'wp-internals');
            case 'Network receive rate':
                return __('Network receive rate', 'wp-internals');
            case 'Network registration enabled':
                return __('Network registration enabled', 'wp-internals');
            case 'Network send rate':
                return __('Network send rate', 'wp-internals');
            case 'Network super administrators (aggregate)':
                return __('Network super administrators (aggregate)', 'wp-internals');
            case 'Network test requested':
                return __('Network test requested', 'wp-internals');
            case 'Network upload quota check disabled':
                return __('Network upload quota check disabled', 'wp-internals');
            case 'Network write timeout':
                return __('Network write timeout', 'wp-internals');
            case 'Network-active':
                return __('Network-active', 'wp-internals');
            case 'Network-active plugins':
                return __('Network-active plugins', 'wp-internals');
            case 'Never estimated':
                return __('Never estimated', 'wp-internals');
            case 'New observed issue':
                return __('New observed issue', 'wp-internals');
            case 'Newer core upgrade offers':
                return __('Newer core upgrade offers', 'wp-internals');
            case 'Next due':
                return __('Next due', 'wp-internals');
            case 'Next page':
                return __('Next page', 'wp-internals');
            case 'No':
                return __('No', 'wp-internals');
            case 'No PHP post-size limit':
                return __('No PHP post-size limit', 'wp-internals');
            case 'No PHP time limit':
                return __('No PHP time limit', 'wp-internals');
            case 'No account usage inferred from filesystem capacity.':
                return __('No account usage inferred from filesystem capacity.', 'wp-internals');
            case 'No actionable offer confirmed':
                return __('No actionable offer confirmed', 'wp-internals');
            case 'No additional issue recorded':
                return __('No additional issue recorded', 'wp-internals');
            case 'No advisory list returned; coverage not verified':
                return __('No advisory list returned; coverage not verified', 'wp-internals');
            case 'No arbitrary network probing.':
                return __('No arbitrary network probing.', 'wp-internals');
            case 'No broad port scanning.':
                return __('No broad port scanning.', 'wp-internals');
            case 'No change among compared fields':
                return __('No change among compared fields', 'wp-internals');
            case 'No chart':
                return __('No chart', 'wp-internals');
            case 'No configured limit':
                return __('No configured limit', 'wp-internals');
            case 'No current recorded advisory coverage':
                return __('No current recorded advisory coverage', 'wp-internals');
            case 'No eligible target in this window. This does not certify the entire database.':
                return __('No eligible target in this window. This does not certify the entire database.', 'wp-internals');
            case 'No email submitted':
                return __('No email submitted', 'wp-internals');
            case 'No extra database connectivity test in this module.':
                return __('No extra database connectivity test in this module.', 'wp-internals');
            case 'No lock observed':
                return __('No lock observed', 'wp-internals');
            case 'No matching retained component detail. This is not proof that no issue exists.':
                return __('No matching retained component detail. This is not proof that no issue exists.', 'wp-internals');
            case 'No notifications yet.':
                return __('No notifications yet.', 'wp-internals');
            case 'No option rows were found in this window.':
                return __('No option rows were found in this window.', 'wp-internals');
            case 'No preceding comparable observation':
                return __('No preceding comparable observation', 'wp-internals');
            case 'No provider fault history collected.':
                return __('No provider fault history collected.', 'wp-internals');
            case 'No ratio indicators available. Reported values and diagnostic details are shown below.':
                return __('No ratio indicators available. Reported values and diagnostic details are shown below.', 'wp-internals');
            case 'No readable report in this slot. Run the corresponding check explicitly.':
                return __('No readable report in this slot. Run the corresponding check explicitly.', 'wp-internals');
            case 'No readable test record':
                return __('No readable test record', 'wp-internals');
            case 'No recent recorded request samples.':
                return __('No recent recorded request samples.', 'wp-internals');
            case 'No recorded component observation':
                return __('No recorded component observation', 'wp-internals');
            case 'No retained observations in this selection':
                return __('No retained observations in this selection', 'wp-internals');
            case 'No retained operation record.':
                return __('No retained operation record.', 'wp-internals');
            case 'No retained operation records.':
                return __('No retained operation records.', 'wp-internals');
            case 'No saved history':
                return __('No saved history', 'wp-internals');
            case 'No schedule or notification changes can be confirmed. Existing manual diagnostics are unaffected.':
                return __('No schedule or notification changes can be confirmed. Existing manual diagnostics are unaffected.', 'wp-internals');
            case 'No scheduled PHP sampling; actual WordPress requests trigger collection.':
                return __('No scheduled PHP sampling; actual WordPress requests trigger collection.', 'wp-internals');
            case 'No server connection verified.':
                return __('No server connection verified.', 'wp-internals');
            case 'No server persistence':
                return __('No server persistence', 'wp-internals');
            case 'No service installation, key access, cache flushes or credentials in the database. Complex Redis topologies, URL-only configuration, client-certificate TLS and Memcached SASL require future adapters.':
                return __('No service installation, key access, cache flushes or credentials in the database. Complex Redis topologies, URL-only configuration, client-certificate TLS and Memcached SASL require future adapters.', 'wp-internals');
            case 'No shell access, server configuration or cache mutations. Only explicitly authorized cache endpoints receive fixed diagnostic protocol commands; no telemetry.':
                return __('No shell access, server configuration or cache mutations. Only explicitly authorized cache endpoints receive fixed diagnostic protocol commands; no telemetry.', 'wp-internals');
            case 'No snapshot loaded':
                return __('No snapshot loaded', 'wp-internals');
            case 'No storage survey collected. Measure selected WordPress directories on demand.':
                return __('No storage survey collected. Measure selected WordPress directories on demand.', 'wp-internals');
            case 'No supported automatic endpoint':
                return __('No supported automatic endpoint', 'wp-internals');
            case 'No supported explicit configuration detected.':
                return __('No supported explicit configuration detected.', 'wp-internals');
            case 'No time limit':
                return __('No time limit', 'wp-internals');
            case 'No update reported by fresh cache':
                return __('No update reported by fresh cache', 'wp-internals');
            case 'No update reported by the fresh cache':
                return __('No update reported by the fresh cache', 'wp-internals');
            case 'No verified conclusion is available for this component check.':
                return __('No verified conclusion is available for this component check.', 'wp-internals');
            case 'No verified measurements in this section.':
                return __('No verified measurements in this section.', 'wp-internals');
            case 'Nominal headroom':
                return __('Nominal headroom', 'wp-internals');
            case 'Non-administrator roles with selected elevated grants':
                return __('Non-administrator roles with selected elevated grants', 'wp-internals');
            case 'Non-applicable range records':
                return __('Non-applicable range records', 'wp-internals');
            case 'Non-default permalink structure configured':
                return __('Non-default permalink structure configured', 'wp-internals');
            case 'None observed':
                return __('None observed', 'wp-internals');
            case 'None recorded':
                return __('None recorded', 'wp-internals');
            case 'None reported':
                return __('None reported', 'wp-internals');
            case 'Nonstandard release':
                return __('Nonstandard release', 'wp-internals');
            case 'Not assigned':
                return __('Not assigned', 'wp-internals');
            case 'Not available':
                return __('Not available', 'wp-internals');
            case 'Not available / not verified (%d)':
                /* translators: %d is a numeric count or measurement. */
                return __('Not available / not verified (%d)', 'wp-internals');
            case 'Not collected':
                return __('Not collected', 'wp-internals');
            case 'Not collected · provider source required':
                return __('Not collected · provider source required', 'wp-internals');
            case 'Not collected; a full account inode allowance can prevent updates even with free bytes.':
                return __('Not collected; a full account inode allowance can prevent updates even with free bytes.', 'wp-internals');
            case 'Not collected; filesystem inode counters would be separate from account inode limits.':
                return __('Not collected; filesystem inode counters would be separate from account inode limits.', 'wp-internals');
            case 'Not collected; requires an authoritative account-level inode source.':
                return __('Not collected; requires an authoritative account-level inode source.', 'wp-internals');
            case 'Not configured':
                return __('Not configured', 'wp-internals');
            case 'Not disabled':
                return __('Not disabled', 'wp-internals');
            case 'Not disabled by constant':
                return __('Not disabled by constant', 'wp-internals');
            case 'Not disabled by constants':
                return __('Not disabled by constants', 'wp-internals');
            case 'Not elevated':
                return __('Not elevated', 'wp-internals');
            case 'Not eligible':
                return __('Not eligible', 'wp-internals');
            case 'Not found':
                return __('Not found', 'wp-internals');
            case 'Not in use':
                return __('Not in use', 'wp-internals');
            case 'Not loaded':
                return __('Not loaded', 'wp-internals');
            case 'Not measured':
                return __('Not measured', 'wp-internals');
            case 'Not observed':
                return __('Not observed', 'wp-internals');
            case 'Not permitted':
                return __('Not permitted', 'wp-internals');
            case 'Not present':
                return __('Not present', 'wp-internals');
            case 'Not provided':
                return __('Not provided', 'wp-internals');
            case 'Not published or protected':
                return __('Not published or protected', 'wp-internals');
            case 'Not recent / unavailable':
                return __('Not recent / unavailable', 'wp-internals');
            case 'Not recorded':
                return __('Not recorded', 'wp-internals');
            case 'Not registered':
                return __('Not registered', 'wp-internals');
            case 'Not reported':
                return __('Not reported', 'wp-internals');
            case 'Not required':
                return __('Not required', 'wp-internals');
            case 'Not run yet':
                return __('Not run yet', 'wp-internals');
            case 'Not tested':
                return __('Not tested', 'wp-internals');
            case 'Not tested by this check':
                return __('Not tested by this check', 'wp-internals');
            case 'Not tested — no readable saved result.':
                return __('Not tested — no readable saved result.', 'wp-internals');
            case 'Not verified':
                return __('Not verified', 'wp-internals');
            case 'Not verified / restricted':
                return __('Not verified / restricted', 'wp-internals');
            case 'Not website-specific; no interface identities retained.':
                return __('Not website-specific; no interface identities retained.', 'wp-internals');
            case 'Notification preferences':
                return __('Notification preferences', 'wp-internals');
            case 'Notifications':
                return __('Notifications', 'wp-internals');
            case 'Notify about':
                return __('Notify about', 'wp-internals');
            case 'Number of WordPress networks reported by the native collector.':
                return __('Number of WordPress networks reported by the native collector.', 'wp-internals');
            case 'Number of sites reported for the WordPress network.':
                return __('Number of sites reported for the WordPress network.', 'wp-internals');
            case 'Number of users reported by the native collector for the applicable site or installation.':
                return __('Number of users reported by the native collector for the applicable site or installation.', 'wp-internals');
            case 'Numeric bitmask of PHP error categories that are reported.':
                return __('Numeric bitmask of PHP error categories that are reported.', 'wp-internals');
            case 'OPcache':
                return __('OPcache', 'wp-internals');
            case 'OPcache and APCu':
                return __('OPcache and APCu', 'wp-internals');
            case 'OPcache hit ratio':
                return __('OPcache hit ratio', 'wp-internals');
            case 'OPcache memory':
                return __('OPcache memory', 'wp-internals');
            case 'OS visible to PHP':
                return __('OS visible to PHP', 'wp-internals');
            case 'Object cache':
                return __('Object cache', 'wp-internals');
            case 'Object cache drop-in present':
                return __('Object cache drop-in present', 'wp-internals');
            case 'Object cache round-trip':
                return __('Object cache round-trip', 'wp-internals');
            case 'Object-cache drop-in':
                return __('Object-cache drop-in', 'wp-internals');
            case 'Observable environment':
                return __('Observable environment', 'wp-internals');
            case 'Observation':
                return __('Observation', 'wp-internals');
            case 'Observation deadline (UTC)':
                return __('Observation deadline (UTC)', 'wp-internals');
            case 'Observed':
                return __('Observed', 'wp-internals');
            case 'Observed average':
                return __('Observed average', 'wp-internals');
            case 'Observed constant only; native defaults, filters and hosting policy may override it.':
                return __('Observed constant only; native defaults, filters and hosting policy may override it.', 'wp-internals');
            case 'Observed declared dependency cycle':
                return __('Observed declared dependency cycle', 'wp-internals');
            case 'Observed detail':
                return __('Observed detail', 'wp-internals');
            case 'Observed directories':
                return __('Observed directories', 'wp-internals');
            case 'Observed escalation':
                return __('Observed escalation', 'wp-internals');
            case 'Observed files':
                return __('Observed files', 'wp-internals');
            case 'Observed information':
                return __('Observed information', 'wp-internals');
            case 'Observed installed':
                return __('Observed installed', 'wp-internals');
            case 'Observed installed components':
                return __('Observed installed components', 'wp-internals');
            case 'Observed logical file size':
                return __('Observed logical file size', 'wp-internals');
            case 'Observed mismatch or cleanup concern':
                return __('Observed mismatch or cleanup concern', 'wp-internals');
            case 'Observed operations per second, not provider allocation.':
                return __('Observed operations per second, not provider allocation.', 'wp-internals');
            case 'Observed rate above configured query time thresholds; individual sessions may differ. No SQL text is collected.':
                return __('Observed rate above configured query time thresholds; individual sessions may differ. No SQL text is collected.', 'wp-internals');
            case 'Observed recovery of the compared condition':
                return __('Observed recovery of the compared condition', 'wp-internals');
            case 'Observed regular files':
                return __('Observed regular files', 'wp-internals');
            case 'Observed server rate of internal temporary tables; may be a normal part of query execution.':
                return __('Observed server rate of internal temporary tables; may be a normal part of query execution.', 'wp-internals');
            case 'Observed success':
                return __('Observed success', 'wp-internals');
            case 'Observed themes':
                return __('Observed themes', 'wp-internals');
            case 'Occupied InnoDB pages, including internal use. High occupancy alone is normal and does not indicate memory pressure.':
                return __('Occupied InnoDB pages, including internal use. High occupancy alone is normal and does not indicate memory pressure.', 'wp-internals');
            case 'Occupied cache capacity':
                return __('Occupied cache capacity', 'wp-internals');
            case 'Occupied memory':
                return __('Occupied memory', 'wp-internals');
            case 'Off':
                return __('Off', 'wp-internals');
            case 'Off by default. At most one daily submission to the confirmed current administrator account, only when new alerts exist. Mail acceptance is not proof of receipt.':
                return __('Off by default. At most one daily submission to the confirmed current administrator account, only when new alerts exist. Mail acceptance is not proof of receipt.', 'wp-internals');
            case 'Offer type':
                return __('Offer type', 'wp-internals');
            case 'Offers a convenient object interface for reading and updating XML documents.':
                return __('Offers a convenient object interface for reading and updating XML documents.', 'wp-internals');
            case 'Official checksum comparison':
                return __('Official checksum comparison', 'wp-internals');
            case 'Older tested-up-to declarations':
                return __('Older tested-up-to declarations', 'wp-internals');
            case 'Oldest sampled overdue delay (seconds)':
                return __('Oldest sampled overdue delay (seconds)', 'wp-internals');
            case 'On':
                return __('On', 'wp-internals');
            case 'On-demand native component diagnostics. Opening this page never scans files, refreshes updates or changes components.':
                return __('On-demand native component diagnostics. Opening this page never scans files, refreshes updates or changes components.', 'wp-internals');
            case 'One per workspace':
                return __('One per workspace', 'wp-internals');
            case 'One selected component, metadata only, up to 2,000 visited entries, 256 directories and depth 12. Logical bytes are not disk allocation, quota or performance cost. Links are not followed.':
                return __('One selected component, metadata only, up to 2,000 visited entries, 256 directories and depth 12. Logical bytes are not disk allocation, quota or performance cost. Links are not followed.', 'wp-internals');
            case 'Only MyISAM table repair is supported.':
                return __('Only MyISAM table repair is supported.', 'wp-internals');
            case 'Only confirmed missing posts in registered post-only core taxonomies.':
                return __('Only confirmed missing posts in registered post-only core taxonomies.', 'wp-internals');
            case 'Only core posts and pages in Trash; native deletion can remove associated data.':
                return __('Only core posts and pages in Trash; native deletion can remove associated data.', 'wp-internals');
            case 'Only explicitly opted-in, sampled WordPress executions. No artificial collection or Cron dependency.':
                return __('Only explicitly opted-in, sampled WordPress executions. No artificial collection or Cron dependency.', 'wp-internals');
            case 'Only file presence was checked; contents are not read.':
                return __('Only file presence was checked; contents are not read.', 'wp-internals');
            case 'Only interface defaults, not collected readings.':
                return __('Only interface defaults, not collected readings.', 'wp-internals');
            case 'Only permitted shared-memory statistics, no cache keys.':
                return __('Only permitted shared-memory statistics, no cache keys.', 'wp-internals');
            case 'Only reported when native status supplies a JIT flag.':
                return __('Only reported when native status supplies a JIT flag.', 'wp-internals');
            case 'Only supplied credentials are tested; a successful transport alone does not establish authentication.':
                return __('Only supplied credentials are tested; a successful transport alone does not establish authentication.', 'wp-internals');
            case 'Only the listed readable roots are included.':
                return __('Only the listed readable roots are included.', 'wp-internals');
            case 'Only visible native limits and counters are shown. Provider account CPU, memory, process and throughput allowances and fault history are not collected.':
                return __('Only visible native limits and counters are shown. Provider account CPU, memory, process and throughput allowances and fault history are not collected.', 'wp-internals');
            case 'Open Database diagnostics':
                return __('Open Database diagnostics', 'wp-internals');
            case 'Open Site information':
                return __('Open Site information', 'wp-internals');
            case 'Open connections':
                return __('Open connections', 'wp-internals');
            case 'Open native Site Health tests':
                return __('Open native Site Health tests', 'wp-internals');
            case 'Open table cache':
                return __('Open table cache', 'wp-internals');
            case 'Operating system':
                return __('Operating system', 'wp-internals');
            case 'Operating-system and machine architecture reported by the server runtime.':
                return __('Operating-system and machine architecture reported by the server runtime.', 'wp-internals');
            case 'Operating-system family on which this PHP runtime is running.':
                return __('Operating-system family on which this PHP runtime is running.', 'wp-internals');
            case 'Operation':
                return __('Operation', 'wp-internals');
            case 'Operation not confirmed; review native WordPress updates and retained operation history':
                return __('Operation not confirmed; review native WordPress updates and retained operation history', 'wp-internals');
            case 'Operation not verified.':
                return __('Operation not verified.', 'wp-internals');
            case 'Operation started; completion not confirmed':
                return __('Operation started; completion not confirmed', 'wp-internals');
            case 'Operation state could not be stored or verified. Review the database before retrying.':
                return __('Operation state could not be stored or verified. Review the database before retrying.', 'wp-internals');
            case 'Operation stopped after partial progress. Review the result and make a fresh preview.':
                return __('Operation stopped after partial progress. Review the result and make a fresh preview.', 'wp-internals');
            case 'Operations':
                return __('Operations', 'wp-internals');
            case 'Operations per second':
                return __('Operations per second', 'wp-internals');
            case 'Operations per second; not a provider limit.':
                return __('Operations per second; not a provider limit.', 'wp-internals');
            case 'Opportunity':
                return __('Opportunity', 'wp-internals');
            case 'Optimization advice':
                return __('Optimization advice', 'wp-internals');
            case 'Optimization advisor':
                return __('Optimization advisor', 'wp-internals');
            case 'Optimize table':
                return __('Optimize table', 'wp-internals');
            case 'Option ID %d':
                /* translators: %d is a numeric count or measurement. */
                return __('Option ID %d', 'wp-internals');
            case 'Optional bounded numeric summaries and historical extrema; no individual requests, URLs or visitor identities.':
                return __('Optional bounded numeric summaries and historical extrema; no individual requests, URLs or visitor identities.', 'wp-internals');
            case 'Optional email digest':
                return __('Optional email digest', 'wp-internals');
            case 'Optional files':
                return __('Optional files', 'wp-internals');
            case 'Optional monitoring':
                return __('Optional monitoring', 'wp-internals');
            case 'Optional scheduled diagnostics and local notifications. Nothing runs until you explicitly enable it.':
                return __('Optional scheduled diagnostics and local notifications. Nothing runs until you explicitly enable it.', 'wp-internals');
            case 'Options and content metadata':
                return __('Options and content metadata', 'wp-internals');
            case 'Other cache technologies':
                return __('Other cache technologies', 'wp-internals');
            case 'Other events':
                return __('Other events', 'wp-internals');
            case 'Other observations':
                return __('Other observations', 'wp-internals');
            case 'Other resource indicators':
                return __('Other resource indicators', 'wp-internals');
            case 'Other services':
                return __('Other services', 'wp-internals');
            case 'Other-write mode on observed paths. Effective security depends on host permissions and access controls.':
                return __('Other-write mode on observed paths. Effective security depends on host permissions and access controls.', 'wp-internals');
            case 'Out-of-memory restarts':
                return __('Out-of-memory restarts', 'wp-internals');
            case 'Out-of-scope request blocked':
                return __('Out-of-scope request blocked', 'wp-internals');
            case 'Outcome':
                return __('Outcome', 'wp-internals');
            case 'Outcome not verified.':
                return __('Outcome not verified.', 'wp-internals');
            case 'Over 30 days old, only if a newer autosave by the same author exists.':
                return __('Over 30 days old, only if a newer autosave by the same author exists.', 'wp-internals');
            case 'Overdue':
                return __('Overdue', 'wp-internals');
            case 'Overdue observation':
                return __('Overdue observation', 'wp-internals');
            case 'Overdue recurring sampled events':
                return __('Overdue recurring sampled events', 'wp-internals');
            case 'Overview':
                return __('Overview', 'wp-internals');
            case 'Owned key cleanup not verified.':
                return __('Owned key cleanup not verified.', 'wp-internals');
            case 'Owned key cleanup verified.':
                return __('Owned key cleanup verified.', 'wp-internals');
            case 'Ownership':
                return __('Ownership', 'wp-internals');
            case 'Ownership differs from installation root':
                return __('Ownership differs from installation root', 'wp-internals');
            case 'PDO driver for Microsoft SQL Server databases.':
                return __('PDO driver for Microsoft SQL Server databases.', 'wp-internals');
            case 'PDO driver for MySQL-compatible databases, separate from the mysqli interface normally used by WordPress.':
                return __('PDO driver for MySQL-compatible databases, separate from the mysqli interface normally used by WordPress.', 'wp-internals');
            case 'PDO driver for Oracle Database.':
                return __('PDO driver for Oracle Database.', 'wp-internals');
            case 'PDO driver for PostgreSQL databases.':
                return __('PDO driver for PostgreSQL databases.', 'wp-internals');
            case 'PDO driver for SQLite file-based or in-memory databases.':
                return __('PDO driver for SQLite file-based or in-memory databases.', 'wp-internals');
            case 'PDO driver for databases accessible through ODBC.':
                return __('PDO driver for databases accessible through ODBC.', 'wp-internals');
            case 'PDO driver for supported databases using FreeTDS.':
                return __('PDO driver for supported databases using FreeTDS.', 'wp-internals');
            case 'PHP':
                return __('PHP', 'wp-internals');
            case 'PHP %1$s is approaching its upstream security-support end date (%2$s). Plan an upgrade on a staging copy.':
                /* translators: %1$s is formatted text; %2$s is formatted text. */
                return __('PHP %1$s is approaching its upstream security-support end date (%2$s). Plan an upgrade on a staging copy.', 'wp-internals');
            case 'PHP %1$s is in upstream security-only support through %2$s. Keep patches current and plan a compatible newer branch.':
                /* translators: %1$s is formatted text; %2$s is formatted text. */
                return __('PHP %1$s is in upstream security-only support through %2$s. Keep patches current and plan a compatible newer branch.', 'wp-internals');
            case 'PHP %1$s is past its upstream security-support end date (%2$s). Ask your host about supported packages and plan a tested upgrade. Vendor backports have not been verified.':
                /* translators: %1$s is formatted text; %2$s is formatted text. */
                return __('PHP %1$s is past its upstream security-support end date (%2$s). Ask your host about supported packages and plan a tested upgrade. Vendor backports have not been verified.', 'wp-internals');
            case 'PHP %1$s was within upstream active support at measurement time. Published security support ends %2$s; installed patch status is not assessed.':
                /* translators: %1$s is formatted text; %2$s is formatted text. */
                return __('PHP %1$s was within upstream active support at measurement time. Published security support ends %2$s; installed patch status is not assessed.', 'wp-internals');
            case 'PHP %s was observed in the diagnostic request. This is not a compatibility assessment.':
                /* translators: %s is formatted text. */
                return __('PHP %s was observed in the diagnostic request. This is not a compatibility assessment.', 'wp-internals');
            case 'PHP OPcache':
                return __('PHP OPcache', 'wp-internals');
            case 'PHP OPcache instance':
                return __('PHP OPcache instance', 'wp-internals');
            case 'PHP POST limit':
                return __('PHP POST limit', 'wp-internals');
            case 'PHP collection':
                return __('PHP collection', 'wp-internals');
            case 'PHP collection preference saved.':
                return __('PHP collection preference saved.', 'wp-internals');
            case 'PHP configuration / runtime':
                return __('PHP configuration / runtime', 'wp-internals');
            case 'PHP database extension reported by WordPress for its database connection.':
                return __('PHP database extension reported by WordPress for its database connection.', 'wp-internals');
            case 'PHP execution time limit':
                return __('PHP execution time limit', 'wp-internals');
            case 'PHP extensions':
                return __('PHP extensions', 'wp-internals');
            case 'PHP handler':
                return __('PHP handler', 'wp-internals');
            case 'PHP limit':
                return __('PHP limit', 'wp-internals');
            case 'PHP memory':
                return __('PHP memory', 'wp-internals');
            case 'PHP memory limit':
                return __('PHP memory limit', 'wp-internals');
            case 'PHP peak memory':
                return __('PHP peak memory', 'wp-internals');
            case 'PHP runtime':
                return __('PHP runtime', 'wp-internals');
            case 'PHP settings apply to the recorded execution context. Lifecycle assessments can change with elapsed time or the dated reference; they do not prove a software change.':
                return __('PHP settings apply to the recorded execution context. Lifecycle assessments can change with elapsed time or the dated reference; they do not prove a software change.', 'wp-internals');
            case 'PHP support dates':
                return __('PHP support dates', 'wp-internals');
            case 'PHP trends':
                return __('PHP trends', 'wp-internals');
            case 'PHP version':
                return __('PHP version', 'wp-internals');
            case 'PHP workers':
                return __('PHP workers', 'wp-internals');
            case 'PIDs controller counts tasks, not necessarily distinct processes.':
                return __('PIDs controller counts tasks, not necessarily distinct processes.', 'wp-internals');
            case 'PING command response time, excluding connect/authentication.':
                return __('PING command response time, excluding connect/authentication.', 'wp-internals');
            case 'Page %d of %d':
                /* translators: %d is a numeric count or measurement; %d is a numeric count or measurement. */
                return __('Page %d of %d', 'wp-internals');
            case 'Page cache':
                return __('Page cache', 'wp-internals');
            case 'Page cache flag':
                return __('Page cache flag', 'wp-internals');
            case 'Page size used by InnoDB for data and index storage. Established when the server instance is initialized.':
                return __('Page size used by InnoDB for data and index storage. Established when the server instance is initialized.', 'wp-internals');
            case 'Page-triggered Cron disabled; an external scheduler is required but not verified':
                return __('Page-triggered Cron disabled; an external scheduler is required but not verified', 'wp-internals');
            case 'Page-triggered Cron is disabled. Your host may provide a separate Cron trigger; execution has not been tested here.':
                return __('Page-triggered Cron is disabled. Your host may provide a separate Cron trigger; execution has not been tested here.', 'wp-internals');
            case 'Page-triggered WP-Cron not disabled; execution not established':
                return __('Page-triggered WP-Cron not disabled; execution not established', 'wp-internals');
            case 'Page-triggered cron':
                return __('Page-triggered cron', 'wp-internals');
            case 'Page-triggered scheduling disabled':
                return __('Page-triggered scheduling disabled', 'wp-internals');
            case 'Parent theme':
                return __('Parent theme', 'wp-internals');
            case 'Parent theme providing templates and other functionality inherited by this child theme.':
                return __('Parent theme providing templates and other functionality inherited by this child theme.', 'wp-internals');
            case 'Parsed responses may be stale or partial. Review the saved provider status.':
                return __('Parsed responses may be stale or partial. Review the saved provider status.', 'wp-internals');
            case 'Parses XML documents using an event-driven interface.':
                return __('Parses XML documents using an event-driven interface.', 'wp-internals');
            case 'Parses and writes YAML configuration and data documents.':
                return __('Parses and writes YAML configuration and data documents.', 'wp-internals');
            case 'Parses email messages and MIME structures.':
                return __('Parses email messages and MIME structures.', 'wp-internals');
            case 'Partial':
                return __('Partial', 'wp-internals');
            case 'Partial inventory: only the first 160 declarations were inspected.':
                return __('Partial inventory: only the first 160 declarations were inspected.', 'wp-internals');
            case 'Partial provider coverage':
                return __('Partial provider coverage', 'wp-internals');
            case 'Partial result':
                return __('Partial result', 'wp-internals');
            case 'Partial survey. Additional files may exist.':
                return __('Partial survey. Additional files may exist.', 'wp-internals');
            case 'Passive collection disabled; no recent recorded samples.':
                return __('Passive collection disabled; no recent recorded samples.', 'wp-internals');
            case 'Password-reset validation callback registered':
                return __('Password-reset validation callback registered', 'wp-internals');
            case 'Past MariaDB community maintenance':
                return __('Past MariaDB community maintenance', 'wp-internals');
            case 'Past upstream PHP security support':
                return __('Past upstream PHP security support', 'wp-internals');
            case 'Path of the main configuration file loaded by this PHP runtime. The file contents are not read.':
                return __('Path of the main configuration file loaded by this PHP runtime. The file contents are not read.', 'wp-internals');
            case 'Peak allocated memory':
                return __('Peak allocated memory', 'wp-internals');
            case 'Peak allocator usage observed during this request, not the site total.':
                return __('Peak allocator usage observed during this request, not the site total.', 'wp-internals');
            case 'Pending':
                return __('Pending', 'wp-internals');
            case 'Per PHP request':
                return __('Per PHP request', 'wp-internals');
            case 'Per administrator / site':
                return __('Per administrator / site', 'wp-internals');
            case 'Per-user application-password availability filter':
                return __('Per-user application-password availability filter', 'wp-internals');
            case 'Percentage of eligible requests':
                return __('Percentage of eligible requests', 'wp-internals');
            case 'Performance Schema':
                return __('Performance Schema', 'wp-internals');
            case 'Performance history':
                return __('Performance history', 'wp-internals');
            case 'Performs exact decimal arithmetic at arbitrary precision, useful for financial calculations and other values that must avoid floating-point rounding.':
                return __('Performs exact decimal arithmetic at arbitrary precision, useful for financial calculations and other values that must avoid floating-point rounding.', 'wp-internals');
            case 'Period':
                return __('Period', 'wp-internals');
            case 'Permalinks':
                return __('Permalinks', 'wp-internals');
            case 'Permanently remove comments already in Trash.':
                return __('Permanently remove comments already in Trash.', 'wp-internals');
            case 'Permanently remove comments currently marked as spam.':
                return __('Permanently remove comments currently marked as spam.', 'wp-internals');
            case 'Permission and ownership':
                return __('Permission and ownership', 'wp-internals');
            case 'Permission metadata unavailable':
                return __('Permission metadata unavailable', 'wp-internals');
            case 'Permission or request verification failed.':
                return __('Permission or request verification failed.', 'wp-internals');
            case 'Permitted':
                return __('Permitted', 'wp-internals');
            case 'Persistent PHP collection is not available in this environment. Native runtime status remains available to permitted administrators.':
                return __('Persistent PHP collection is not available in this environment. Native runtime status remains available to permitted administrators.', 'wp-internals');
            case 'Personal duration · visible dashboard only':
                return __('Personal duration · visible dashboard only', 'wp-internals');
            case 'Personal monitoring preferences.':
                return __('Personal monitoring preferences.', 'wp-internals');
            case 'PhpRedis extension':
                return __('PhpRedis extension', 'wp-internals');
            case 'Physical memory':
                return __('Physical memory', 'wp-internals');
            case 'Placeholder authentication constants':
                return __('Placeholder authentication constants', 'wp-internals');
            case 'Placeholder constants':
                return __('Placeholder constants', 'wp-internals');
            case 'Platform':
                return __('Platform', 'wp-internals');
            case 'Plugin directory writable':
                return __('Plugin directory writable', 'wp-internals');
            case 'Plugin inventory':
                return __('Plugin inventory', 'wp-internals');
            case 'Plugin reported active by WordPress. No matched local description is available.':
                return __('Plugin reported active by WordPress. No matched local description is available.', 'wp-internals');
            case 'Plugin reported installed but inactive. No matched local description is available.':
                return __('Plugin reported installed but inactive. No matched local description is available.', 'wp-internals');
            case 'Plugin update metadata age':
                return __('Plugin update metadata age', 'wp-internals');
            case 'Plugins':
                return __('Plugins', 'wp-internals');
            case 'Plugins directory':
                return __('Plugins directory', 'wp-internals');
            case 'Policy observations available within scope':
                return __('Policy observations available within scope', 'wp-internals');
            case 'Positive CISA catalog indicators reported by the sources. Absence of an indicator is not proof of no exploitation.':
                return __('Positive CISA catalog indicators reported by the sources. Absence of an indicator is not proof of no exploitation.', 'wp-internals');
            case 'Posts page':
                return __('Posts page', 'wp-internals');
            case 'Posts page assigned':
                return __('Posts page assigned', 'wp-internals');
            case 'Potentially stale lock; not proof of failure':
                return __('Potentially stale lock; not proof of failure', 'wp-internals');
            case 'Pre-release or customized version strings cannot be matched reliably to a stable checksum or advisory endpoint.':
                return __('Pre-release or customized version strings cannot be matched reliably to a stable checksum or advisory endpoint.', 'wp-internals');
            case 'Predis class':
                return __('Predis class', 'wp-internals');
            case 'Preference storage':
                return __('Preference storage', 'wp-internals');
            case 'Preferences saved.':
                return __('Preferences saved.', 'wp-internals');
            case 'Prerequisite restricted or unavailable':
                return __('Prerequisite restricted or unavailable', 'wp-internals');
            case 'Presence does not prove a running service.':
                return __('Presence does not prove a running service.', 'wp-internals');
            case 'Presence is not proof of a minimum password length or strength requirement.':
                return __('Presence is not proof of a minimum password length or strength requirement.', 'wp-internals');
            case 'Presence of a filter callback does not establish whether XML-RPC functionality is enabled.':
                return __('Presence of a filter callback does not establish whether XML-RPC functionality is enabled.', 'wp-internals');
            case 'Present':
                return __('Present', 'wp-internals');
            case 'Prevents the normal visitor-triggered WP-Cron spawning mechanism when enabled. External scheduling may still run tasks.':
                return __('Prevents the normal visitor-triggered WP-Cron spawning mechanism when enabled. External scheduling may still run tasks.', 'wp-internals');
            case 'Preview cancelled. No maintenance operation executed.':
                return __('Preview cancelled. No maintenance operation executed.', 'wp-internals');
            case 'Preview cancelled. Nothing has changed.':
                return __('Preview cancelled. Nothing has changed.', 'wp-internals');
            case 'Preview created':
                return __('Preview created', 'wp-internals');
            case 'Preview expired, changed, or was already consumed. Prepare a new preview.':
                return __('Preview expired, changed, or was already consumed. Prepare a new preview.', 'wp-internals');
            case 'Preview next window instead':
                return __('Preview next window instead', 'wp-internals');
            case 'Preview or execution budget reached. Review the retained result.':
                return __('Preview or execution budget reached. Review the retained result.', 'wp-internals');
            case 'Preview prepared. No cleanup or table maintenance has run.':
                return __('Preview prepared. No cleanup or table maintenance has run.', 'wp-internals');
            case 'Previewed target IDs':
                return __('Previewed target IDs', 'wp-internals');
            case 'Previous page':
                return __('Previous page', 'wp-internals');
            case 'Previous usable report':
                return __('Previous usable report', 'wp-internals');
            case 'Processed files include matching, modified, missing and unverified outcomes.':
                return __('Processed files include matching, modified, missing and unverified outcomes.', 'wp-internals');
            case 'Processes multibyte text correctly, including UTF-8 strings and character encoding conversion.':
                return __('Processes multibyte text correctly, including UTF-8 strings and character encoding conversion.', 'wp-internals');
            case 'Processor and load':
                return __('Processor and load', 'wp-internals');
            case 'Processor, physical memory and workload information.':
                return __('Processor, physical memory and workload information.', 'wp-internals');
            case 'Production':
                return __('Production', 'wp-internals');
            case 'Production debug display enabled':
                return __('Production debug display enabled', 'wp-internals');
            case 'Production environment':
                return __('Production environment', 'wp-internals');
            case 'Protected option (name hidden)':
                return __('Protected option (name hidden)', 'wp-internals');
            case 'Protocol':
                return __('Protocol', 'wp-internals');
            case 'Protocols match':
                return __('Protocols match', 'wp-internals');
            case 'Provider data timestamp (UTC)':
                return __('Provider data timestamp (UTC)', 'wp-internals');
            case 'Provider data timestamp: %s UTC':
                /* translators: %s is formatted text. */
                return __('Provider data timestamp: %s UTC', 'wp-internals');
            case 'Provider quotas and inodes':
                return __('Provider quotas and inodes', 'wp-internals');
            case 'Provider rate limit reached; previous usable results retained':
                return __('Provider rate limit reached; previous usable results retained', 'wp-internals');
            case 'Provider response not verified':
                return __('Provider response not verified', 'wp-internals');
            case 'Provider result recorded':
                return __('Provider result recorded', 'wp-internals');
            case 'Provider unavailable; previous usable results retained':
                return __('Provider unavailable; previous usable results retained', 'wp-internals');
            case 'Provider-reported limit requires an authorized source.':
                return __('Provider-reported limit requires an authorized source.', 'wp-internals');
            case 'Providers returning parsed data':
                return __('Providers returning parsed data', 'wp-internals');
            case 'Providers with complete fresh responses':
                return __('Providers with complete fresh responses', 'wp-internals');
            case 'Provides PHP integration with the LiteSpeed server interface (LSAPI). It is not proof that page caching is enabled.':
                return __('Provides PHP integration with the LiteSpeed server interface (LSAPI). It is not proof that page caching is enabled.', 'wp-internals');
            case 'Provides SSH-based network operations through the libssh2 library.':
                return __('Provides SSH-based network operations through the libssh2 library.', 'wp-internals');
            case 'Provides Unix process-control functions, primarily useful in command-line workers.':
                return __('Provides Unix process-control functions, primarily useful in command-line workers.', 'wp-internals');
            case 'Provides a common database-access interface; a suitable PDO driver is needed for each database type.':
                return __('Provides a common database-access interface; a suitable PDO driver is needed for each database type.', 'wp-internals');
            case 'Provides a common interface to supported spell-checking libraries.':
                return __('Provides a common interface to supported spell-checking libraries.', 'wp-internals');
            case 'Provides access to file-based key-value databases through supported database libraries.':
                return __('Provides access to file-based key-value databases through supported database libraries.', 'wp-internals');
            case 'Provides client operations for Memcache-compatible in-memory caches.':
                return __('Provides client operations for Memcache-compatible in-memory caches.', 'wp-internals');
            case 'Provides cryptographic operations and TLS support for secure network connections.':
                return __('Provides cryptographic operations and TLS support for secure network connections.', 'wp-internals');
            case 'Provides debugging, tracing and profiling tools for PHP development. Loading it does not establish which modes are active.':
                return __('Provides debugging, tracing and profiling tools for PHP development. Loading it does not establish which modes are active.', 'wp-internals');
            case 'Provides dictionary-based spelling checks through the supported spelling library.':
                return __('Provides dictionary-based spelling checks through the supported spelling library.', 'wp-internals');
            case 'Provides direct PHP functions for connecting to PostgreSQL databases.':
                return __('Provides direct PHP functions for connecting to PostgreSQL databases.', 'wp-internals');
            case 'Provides direct access to SQLite databases without requiring a separate database server.':
                return __('Provides direct access to SQLite databases without requiring a separate database server.', 'wp-internals');
            case 'Provides functions for validating and sanitizing input values.':
                return __('Provides functions for validating and sanitizing input values.', 'wp-internals');
            case 'Provides fundamental PHP language and runtime functionality used by all PHP applications.':
                return __('Provides fundamental PHP language and runtime functionality used by all PHP applications.', 'wp-internals');
            case 'Provides low-level network socket operations for applications with custom communication needs.':
                return __('Provides low-level network socket operations for applications with custom communication needs.', 'wp-internals');
            case 'Provides modern cryptographic operations through libsodium.':
                return __('Provides modern cryptographic operations through libsodium.', 'wp-internals');
            case 'Provides random number generation and modern randomization interfaces, including secure generators.':
                return __('Provides random number generation and modern randomization interfaces, including secure generators.', 'wp-internals');
            case 'Provides shared XML parsing facilities used by several PHP XML extensions.':
                return __('Provides shared XML parsing facilities used by several PHP XML extensions.', 'wp-internals');
            case 'Provides standard PHP interfaces, iterators and data structures used by applications and libraries.':
                return __('Provides standard PHP interfaces, iterators and data structures used by applications and libraries.', 'wp-internals');
            case 'Provides the MySQL-compatible database interface normally used by WordPress to execute SQL queries.':
                return __('Provides the MySQL-compatible database interface normally used by WordPress to execute SQL queries.', 'wp-internals');
            case 'Provides the low-level PHP driver for MongoDB databases.':
                return __('Provides the low-level PHP driver for MongoDB databases.', 'wp-internals');
            case 'Public URL has valid HTTP(S) structure':
                return __('Public URL has valid HTTP(S) structure', 'wp-internals');
            case 'Public URL structure':
                return __('Public URL structure', 'wp-internals');
            case 'Public address visitors use to open the website.':
                return __('Public address visitors use to open the website.', 'wp-internals');
            case 'Public advisory lookup only; not a malware scan or proof of security.':
                return __('Public advisory lookup only; not a malware scan or proof of security.', 'wp-internals');
            case 'Public and installation URL host match':
                return __('Public and installation URL host match', 'wp-internals');
            case 'Public and installation URL protocol match':
                return __('Public and installation URL protocol match', 'wp-internals');
            case 'Public component identity not verified':
                return __('Public component identity not verified', 'wp-internals');
            case 'Public registration':
                return __('Public registration', 'wp-internals');
            case 'Public site registration enabled':
                return __('Public site registration enabled', 'wp-internals');
            case 'Publication status and password setting only; actual anonymous access is not tested.':
                return __('Publication status and password setting only; actual anonymous access is not tested.', 'wp-internals');
            case 'Published and unprotected':
                return __('Published and unprotected', 'wp-internals');
            case 'Query completed successfully':
                return __('Query completed successfully', 'wp-internals');
            case 'REST API':
                return __('REST API', 'wp-internals');
            case 'REST API URL functionality':
                return __('REST API URL functionality', 'wp-internals');
            case 'REST URL function':
                return __('REST URL function', 'wp-internals');
            case 'REST authentication filter':
                return __('REST authentication filter', 'wp-internals');
            case 'REST authentication filter registered':
                return __('REST authentication filter registered', 'wp-internals');
            case 'Rate of client statements reported by the database server, including monitoring. Compare similar traffic periods; not an individual website query rate.':
                return __('Rate of client statements reported by the database server, including monitoring. Compare similar traffic periods; not an individual website query rate.', 'wp-internals');
            case 'Rate of failed connection attempts reported by the server, not specifically failures for this website.':
                return __('Rate of failed connection attempts reported by the server, not specifically failures for this website.', 'wp-internals');
            case 'Rate of new InnoDB row lock waits. It is not a count of affected website visitors.':
                return __('Rate of new InnoDB row lock waits. It is not a count of affected website visitors.', 'wp-internals');
            case 'Read':
                return __('Read', 'wp-internals');
            case 'Read-only':
                return __('Read-only', 'wp-internals');
            case 'Read-only information about the visible environment and services.':
                return __('Read-only information about the visible environment and services.', 'wp-internals');
            case 'Read-only monitoring policy':
                return __('Read-only monitoring policy', 'wp-internals');
            case 'Read-only section response; only approved aggregate fields retained.':
                return __('Read-only section response; only approved aggregate fields retained.', 'wp-internals');
            case 'Read-only service monitoring':
                return __('Read-only service monitoring', 'wp-internals');
            case 'Read-only · No shell access · No stored measurements':
                return __('Read-only · No shell access · No stored measurements', 'wp-internals');
            case 'Read-only. No shell access. Native readings may refer to a host, VM or container; the hosting-account allocation is not verified.':
                return __('Read-only. No shell access. Native readings may refer to a host, VM or container; the hosting-account allocation is not verified.', 'wp-internals');
            case 'Reads XML incrementally, useful when processing large XML documents.':
                return __('Reads XML incrementally, useful when processing large XML documents.', 'wp-internals');
            case 'Reads and creates PHP archive packages that can bundle application files.':
                return __('Reads and creates PHP archive packages that can bundle application files.', 'wp-internals');
            case 'Reads and creates ZIP archives, useful for plugin and theme packages, backups and exports.':
                return __('Reads and creates ZIP archives, useful for plugin and theme packages, backups and exports.', 'wp-internals');
            case 'Reads and writes bzip2-compressed data and files.':
                return __('Reads and writes bzip2-compressed data and files.', 'wp-internals');
            case 'Reads camera and orientation metadata from supported image files, helping media applications interpret photos.':
                return __('Reads camera and orientation metadata from supported image files, helping media applications interpret photos.', 'wp-internals');
            case 'Reads, creates and modifies structured XML and HTML documents.':
                return __('Reads, creates and modifies structured XML and HTML documents.', 'wp-internals');
            case 'Ready':
                return __('Ready', 'wp-internals');
            case 'Receive':
                return __('Receive', 'wp-internals');
            case 'Recent / usable':
                return __('Recent / usable', 'wp-internals');
            case 'Recent cache':
                return __('Recent cache', 'wp-internals');
            case 'Recent cached update information':
                return __('Recent cached update information', 'wp-internals');
            case 'Recent lock observed':
                return __('Recent lock observed', 'wp-internals');
            case 'Recent maintenance operations':
                return __('Recent maintenance operations', 'wp-internals');
            case 'Recent provider response / source timestamp':
                return __('Recent provider response / source timestamp', 'wp-internals');
            case 'Recent update information':
                return __('Recent update information', 'wp-internals');
            case 'Recently checked; retained result reused':
                return __('Recently checked; retained result reused', 'wp-internals');
            case 'Reclaimed items':
                return __('Reclaimed items', 'wp-internals');
            case 'Recognized active integrations':
                return __('Recognized active integrations', 'wp-internals');
            case 'Recognized backups (Updraft)':
                return __('Recognized backups (Updraft)', 'wp-internals');
            case 'Recognized core events':
                return __('Recognized core events', 'wp-internals');
            case 'Recognized debug log':
                return __('Recognized debug log', 'wp-internals');
            case 'Recognized drop-in files':
                return __('Recognized drop-in files', 'wp-internals');
            case 'Recommended improvement':
                return __('Recommended improvement', 'wp-internals');
            case 'Reconcile existing schedules':
                return __('Reconcile existing schedules', 'wp-internals');
            case 'Recorded':
                return __('Recorded', 'wp-internals');
            case 'Recorded %s UTC':
                /* translators: %s is formatted text. */
                return __('Recorded %s UTC', 'wp-internals');
            case 'Recorded %s UTC · PHP runtime':
                /* translators: %s is formatted text. */
                return __('Recorded %s UTC · PHP runtime', 'wp-internals');
            case 'Recorded %s UTC · current site':
                /* translators: %s is formatted text. */
                return __('Recorded %s UTC · current site', 'wp-internals');
            case 'Recorded (UTC)':
                return __('Recorded (UTC)', 'wp-internals');
            case 'Recorded PHP diagnostics':
                return __('Recorded PHP diagnostics', 'wp-internals');
            case 'Recorded PHP memory limit':
                return __('Recorded PHP memory limit', 'wp-internals');
            case 'Recorded WordPress version: %s. Verify that it still matches your installation.':
                /* translators: %s is formatted text. */
                return __('Recorded WordPress version: %s. Verify that it still matches your installation.', 'wp-internals');
            case 'Recorded change':
                return __('Recorded change', 'wp-internals');
            case 'Recorded check':
                return __('Recorded check', 'wp-internals');
            case 'Recorded comparison':
                return __('Recorded comparison', 'wp-internals');
            case 'Recorded component coverage':
                return __('Recorded component coverage', 'wp-internals');
            case 'Recorded component detail':
                return __('Recorded component detail', 'wp-internals');
            case 'Recorded component evidence only.':
                return __('Recorded component evidence only.', 'wp-internals');
            case 'Recorded declarations, not a compatibility assessment.':
                return __('Recorded declarations, not a compatibility assessment.', 'wp-internals');
            case 'Recorded diagnostic results':
                return __('Recorded diagnostic results', 'wp-internals');
            case 'Recorded identifier':
                return __('Recorded identifier', 'wp-internals');
            case 'Recorded inventories and cached update results; coverage may be partial.':
                return __('Recorded inventories and cached update results; coverage may be partial.', 'wp-internals');
            case 'Recorded metadata only':
                return __('Recorded metadata only', 'wp-internals');
            case 'Recorded observation':
                return __('Recorded observation', 'wp-internals');
            case 'Recorded samples':
                return __('Recorded samples', 'wp-internals');
            case 'Recorded state':
                return __('Recorded state', 'wp-internals');
            case 'Recorded value':
                return __('Recorded value', 'wp-internals');
            case 'Recorded version':
                return __('Recorded version', 'wp-internals');
            case 'Recorded within the bounded component observation. This is not a security or performance assessment.':
                return __('Recorded within the bounded component observation. This is not a security or performance assessment.', 'wp-internals');
            case 'Records linked to CISA KEV':
                return __('Records linked to CISA KEV', 'wp-internals');
            case 'Recovery mode':
                return __('Recovery mode', 'wp-internals');
            case 'Recovery mode active in this request':
                return __('Recovery mode active in this request', 'wp-internals');
            case 'Recovery state could not be confirmed. Review the current option before retrying.':
                return __('Recovery state could not be confirmed. Review the current option before retrying.', 'wp-internals');
            case 'Recurrence (seconds)':
                return __('Recurrence (seconds)', 'wp-internals');
            case 'Recurring events':
                return __('Recurring events', 'wp-internals');
            case 'Recurring events below sixty seconds':
                return __('Recurring events below sixty seconds', 'wp-internals');
            case 'Recurring events observed':
                return __('Recurring events observed', 'wp-internals');
            case 'Recurring schedules not visible in admin':
                return __('Recurring schedules not visible in admin', 'wp-internals');
            case 'Recursive core survey':
                return __('Recursive core survey', 'wp-internals');
            case 'Redis / Valkey':
                return __('Redis / Valkey', 'wp-internals');
            case 'Redo log flush policy':
                return __('Redo log flush policy', 'wp-internals');
            case 'Reference':
                return __('Reference', 'wp-internals');
            case 'Reference reviewed':
                return __('Reference reviewed', 'wp-internals');
            case 'Referenced sources: %s':
                /* translators: %s is formatted text. */
                return __('Referenced sources: %s', 'wp-internals');
            case 'Refresh and session defaults':
                return __('Refresh and session defaults', 'wp-internals');
            case 'Refresh information':
                return __('Refresh information', 'wp-internals');
            case 'Refresh information to collect a bounded, read-only snapshot.':
                return __('Refresh information to collect a bounded, read-only snapshot.', 'wp-internals');
            case 'Refresh optimizer statistics for one known core table.':
                return __('Refresh optimizer statistics for one known core table.', 'wp-internals');
            case 'Refresh this report to read the saved result. A missing observation does not identify the cause; an observed test does not certify other jobs, frequency, duration or external scheduler identity.':
                return __('Refresh this report to read the saved result. A missing observation does not identify the cause; an observed test does not certify other jobs, frequency, duration or external scheduler identity.', 'wp-internals');
            case 'Registered':
                return __('Registered', 'wp-internals');
            case 'Registered image sizes':
                return __('Registered image sizes', 'wp-internals');
            case 'Registered intermediate image sizes':
                return __('Registered intermediate image sizes', 'wp-internals');
            case 'Registered roles':
                return __('Registered roles', 'wp-internals');
            case 'Registration validation filter registered':
                return __('Registration validation filter registered', 'wp-internals');
            case 'Regular core files observed':
                return __('Regular core files observed', 'wp-internals');
            case 'Related existing diagnostics':
                return __('Related existing diagnostics', 'wp-internals');
            case 'Related existing sections':
                return __('Related existing sections', 'wp-internals');
            case 'Release':
                return __('Release', 'wp-internals');
            case 'Release type':
                return __('Release type', 'wp-internals');
            case 'Repair selected table':
                return __('Repair selected table', 'wp-internals');
            case 'Repeated URL':
                return __('Repeated URL', 'wp-internals');
            case 'Repeated asset declarations':
                return __('Repeated asset declarations', 'wp-internals');
            case 'Repeated authentication constants':
                return __('Repeated authentication constants', 'wp-internals');
            case 'Reported InnoDB data read bytes per second; not total physical disk activity.':
                return __('Reported InnoDB data read bytes per second; not total physical disk activity.', 'wp-internals');
            case 'Reported InnoDB data written bytes per second; not total physical disk activity.':
                return __('Reported InnoDB data written bytes per second; not total physical disk activity.', 'wp-internals');
            case 'Reported RSS divided by allocated memory; includes process overhead, not solely allocator fragmentation.':
                return __('Reported RSS divided by allocated memory; includes process overhead, not solely allocator fragmentation.', 'wp-internals');
            case 'Reported active network site count':
                return __('Reported active network site count', 'wp-internals');
            case 'Reported available to PHP':
                return __('Reported available to PHP', 'wp-internals');
            case 'Reported cache-full flag.':
                return __('Reported cache-full flag.', 'wp-internals');
            case 'Reported cached key count.':
                return __('Reported cached key count.', 'wp-internals');
            case 'Reported cgroup quota; ancestor or provider constraints may be stricter.':
                return __('Reported cgroup quota; ancestor or provider constraints may be stricter.', 'wp-internals');
            case 'Reported core updates':
                return __('Reported core updates', 'wp-internals');
            case 'Reported count, not site-specific.':
                return __('Reported count, not site-specific.', 'wp-internals');
            case 'Reported current usage and local memory limit.':
                return __('Reported current usage and local memory limit.', 'wp-internals');
            case 'Reported free bytes (may be shared or reusable, not guaranteed reclaimable)':
                return __('Reported free bytes (may be shared or reusable, not guaranteed reclaimable)', 'wp-internals');
            case 'Reported free shared memory.':
                return __('Reported free shared memory.', 'wp-internals');
            case 'Reported hash-table capacity; not a script count limit.':
                return __('Reported hash-table capacity; not a script count limit.', 'wp-internals');
            case 'Reported historical memory peak since service start.':
                return __('Reported historical memory peak since service start.', 'wp-internals');
            case 'Reported instance memory; not website-specific.':
                return __('Reported instance memory; not website-specific.', 'wp-internals');
            case 'Reported key counts across visible databases; no keys enumerated.':
                return __('Reported key counts across visible databases; no keys enumerated.', 'wp-internals');
            case 'Reported on-disk internal temporary tables. Counter coverage varies by engine and configuration.':
                return __('Reported on-disk internal temporary tables. Counter coverage varies by engine and configuration.', 'wp-internals');
            case 'Reported pending restart.':
                return __('Reported pending restart.', 'wp-internals');
            case 'Reported restart in progress.':
                return __('Reported restart in progress.', 'wp-internals');
            case 'Reported server: %1$s %2$d.%3$d.%4$d. This is a version observation, not an upgrade or security assessment.':
                /* translators: %1$s is formatted text; %2$d is a numeric count or measurement; %3$d is a numeric count or measurement; %4$d is a numeric count or measurement. */
                return __('Reported server: %1$s %2$d.%3$d.%4$d. This is a version observation, not an upgrade or security assessment.', 'wp-internals');
            case 'Reported service uptime.':
                return __('Reported service uptime.', 'wp-internals');
            case 'Reported unusable allocated memory.':
                return __('Reported unusable allocated memory.', 'wp-internals');
            case 'Reported updates':
                return __('Reported updates', 'wp-internals');
            case 'Reported used memory, excluding wasted bytes.':
                return __('Reported used memory, excluding wasted bytes.', 'wp-internals');
            case 'Reported version':
                return __('Reported version', 'wp-internals');
            case 'Request a native QUICK check on one known core table.':
                return __('Request a native QUICK check on one known core table.', 'wp-internals');
            case 'Request and analysis time':
                return __('Request and analysis time', 'wp-internals');
            case 'Request memory':
                return __('Request memory', 'wp-internals');
            case 'Request observations':
                return __('Request observations', 'wp-internals');
            case 'Request queue':
                return __('Request queue', 'wp-internals');
            case 'Request size':
                return __('Request size', 'wp-internals');
            case 'Request volume':
                return __('Request volume', 'wp-internals');
            case 'Request-driven':
                return __('Request-driven', 'wp-internals');
            case 'Requested (UTC)':
                return __('Requested (UTC)', 'wp-internals');
            case 'Requested HTTP timeout':
                return __('Requested HTTP timeout', 'wp-internals');
            case 'Requested WordPress limit; the host can impose a different effective limit.':
                return __('Requested WordPress limit; the host can impose a different effective limit.', 'wp-internals');
            case 'Requested administration limit; the host may impose a different limit.':
                return __('Requested administration limit; the host may impose a different limit.', 'wp-internals');
            case 'Requested change':
                return __('Requested change', 'wp-internals');
            case 'Requested transport timeout; DNS and third-party hooks can take longer.':
                return __('Requested transport timeout; DNS and third-party hooks can take longer.', 'wp-internals');
            case 'Requests development versions of WordPress core scripts and styles when available.':
                return __('Requests development versions of WordPress core scripts and styles when available.', 'wp-internals');
            case 'Required':
                return __('Required', 'wp-internals');
            case 'Required authority or an observation prerequisite is unavailable.':
                return __('Required authority or an observation prerequisite is unavailable.', 'wp-internals');
            case 'Required native functions unavailable.':
                return __('Required native functions unavailable.', 'wp-internals');
            case 'Requires HTTPS for applicable administration and login requests when enabled.':
                return __('Requires HTTPS for applicable administration and login requests when enabled.', 'wp-internals');
            case 'Requires PHP':
                return __('Requires PHP', 'wp-internals');
            case 'Requires WordPress':
                return __('Requires WordPress', 'wp-internals');
            case 'Requires a permitted account-level source.':
                return __('Requires a permitted account-level source.', 'wp-internals');
            case 'Requires a permitted provider-reported account limit.':
                return __('Requires a permitted provider-reported account limit.', 'wp-internals');
            case 'Resource snapshot':
                return __('Resource snapshot', 'wp-internals');
            case 'Resource trend':
                return __('Resource trend', 'wp-internals');
            case 'Resource utilization':
                return __('Resource utilization', 'wp-internals');
            case 'Resource-limit faults':
                return __('Resource-limit faults', 'wp-internals');
            case 'Response recency and coverage':
                return __('Response recency and coverage', 'wp-internals');
            case 'Responsive stacked rows on narrow screens.':
                return __('Responsive stacked rows on narrow screens.', 'wp-internals');
            case 'Restart in progress':
                return __('Restart in progress', 'wp-internals');
            case 'Restart pending':
                return __('Restart pending', 'wp-internals');
            case 'Restart status':
                return __('Restart status', 'wp-internals');
            case 'Restore defaults':
                return __('Restore defaults', 'wp-internals');
            case 'Restore saved default':
                return __('Restore saved default', 'wp-internals');
            case 'Restricted':
                return __('Restricted', 'wp-internals');
            case 'Restricted / reauthorization required':
                return __('Restricted / reauthorization required', 'wp-internals');
            case 'Restricts external requests made through the WordPress HTTP API when enabled, subject to exceptions.':
                return __('Restricts external requests made through the WordPress HTTP API when enabled, subject to exceptions.', 'wp-internals');
            case 'Result':
                return __('Result', 'wp-internals');
            case 'Result code':
                return __('Result code', 'wp-internals');
            case 'Retain at least the selected number of newer regular revisions per post/page. Autosaves are excluded.':
                return __('Retain at least the selected number of newer regular revisions per post/page. Autosaves are excluded.', 'wp-internals');
            case 'Retained components':
                return __('Retained components', 'wp-internals');
            case 'Retained dependency issue rows':
                return __('Retained dependency issue rows', 'wp-internals');
            case 'Retained source observation outside the selected period':
                return __('Retained source observation outside the selected period', 'wp-internals');
            case 'Retained when a newer local suite is incomplete.':
                return __('Retained when a newer local suite is incomplete.', 'wp-internals');
            case 'Retention':
                return __('Retention', 'wp-internals');
            case 'Retention and collection limits can shorten this period. Coverage before the first retained point and uncaptured attempts is unknown. No missing observations have been fabricated.':
                return __('Retention and collection limits can shorten this period. Coverage before the first retained point and uncaptured attempts is unknown. No missing observations have been fabricated.', 'wp-internals');
            case 'Retention: at least %d newer regular revisions per parent.':
                /* translators: %d is a numeric count or measurement. */
                return __('Retention: at least %d newer regular revisions per parent.', 'wp-internals');
            case 'Review':
                return __('Review', 'wp-internals');
            case 'Review disable':
                return __('Review disable', 'wp-internals');
            case 'Review enable':
                return __('Review enable', 'wp-internals');
            case 'Review larger autoloaded options only if they are rarely needed. Size does not establish that an option is unused or safe to disable.':
                return __('Review larger autoloaded options only if they are rarely needed. Size does not establish that an option is unused or safe to disable.', 'wp-internals');
            case 'Review recorded history':
                return __('Review recorded history', 'wp-internals');
            case 'Review repeated identical resource URLs and verify whether the owning component enqueues them more than once.':
                return __('Review repeated identical resource URLs and verify whether the owning component enqueues them more than once.', 'wp-internals');
            case 'Review scheduled history':
                return __('Review scheduled history', 'wp-internals');
            case 'Review script ordering, module and async/defer attributes; do not change loading strategy without verifying dependencies. No asset can be proven unused by this scan.':
                return __('Review script ordering, module and async/defer attributes; do not change loading strategy without verifying dependencies. No asset can be proven unused by this scan.', 'wp-internals');
            case 'Review the impact before proceeding.':
                return __('Review the impact before proceeding.', 'wp-internals');
            case 'Review the large HTML response and unnecessary inline content. This is a review threshold, not a speed score.':
                return __('Review the large HTML response and unnecessary inline content. This is a review threshold, not a speed score.', 'wp-internals');
            case 'Review the proposed change below. Nothing has changed.':
                return __('Review the proposed change below. Nothing has changed.', 'wp-internals');
            case 'Revision rows in sample':
                return __('Revision rows in sample', 'wp-internals');
            case 'Revisions':
                return __('Revisions', 'wp-internals');
            case 'Revisions enabled':
                return __('Revisions enabled', 'wp-internals');
            case 'Role definitions examined within limits':
                return __('Role definitions examined within limits', 'wp-internals');
            case 'Role sample complete':
                return __('Role sample complete', 'wp-internals');
            case 'Role sample complete within limits':
                return __('Role sample complete within limits', 'wp-internals');
            case 'Roles and privileges':
                return __('Roles and privileges', 'wp-internals');
            case 'Roles examined':
                return __('Roles examined', 'wp-internals');
            case 'Roles with selected elevated grants':
                return __('Roles with selected elevated grants', 'wp-internals');
            case 'Root ownership unverified':
                return __('Root ownership unverified', 'wp-internals');
            case 'Round-trip time':
                return __('Round-trip time', 'wp-internals');
            case 'Routing and pages':
                return __('Routing and pages', 'wp-internals');
            case 'Row lock waits / min':
                return __('Row lock waits / min', 'wp-internals');
            case 'Rows sampled':
                return __('Rows sampled', 'wp-internals');
            case 'Run a new Scheduled tasks check to collect execution context.':
                return __('Run a new Scheduled tasks check to collect execution context.', 'wp-internals');
            case 'Run an authorized inventory check first. Only complete retained component identities can be selected.':
                return __('Run an authorized inventory check first. Only complete retained component identities can be selected.', 'wp-internals');
            case 'Run checks in this section to collect evidence.':
                return __('Run checks in this section to collect evidence.', 'wp-internals');
            case 'Run local function tests':
                return __('Run local function tests', 'wp-internals');
            case 'Run selected check':
                return __('Run selected check', 'wp-internals');
            case 'Run the Plugins and Themes inventory checks first. No component discovery occurs on this screen.':
                return __('Run the Plugins and Themes inventory checks first. No component discovery occurs on this screen.', 'wp-internals');
            case 'Run the dedicated native REST and loopback checks in the Site Health screen.':
                return __('Run the dedicated native REST and loopback checks in the Site Health screen.', 'wp-internals');
            case 'Run the selected check to collect local evidence. No discovery occurs on this page.':
                return __('Run the selected check to collect local evidence. No discovery occurs on this page.', 'wp-internals');
            case 'Running':
                return __('Running', 'wp-internals');
            case 'Running threads':
                return __('Running threads', 'wp-internals');
            case 'Runtime':
                return __('Runtime', 'wp-internals');
            case 'Runtime JIT state when reported.':
                return __('Runtime JIT state when reported.', 'wp-internals');
            case 'Runtime and support':
                return __('Runtime and support', 'wp-internals');
            case 'Runtime disabled':
                return __('Runtime disabled', 'wp-internals');
            case 'Runtime enabled':
                return __('Runtime enabled', 'wp-internals');
            case 'Runtime filters may add or remove stored grants.':
                return __('Runtime filters may add or remove stored grants.', 'wp-internals');
            case 'Runtime status':
                return __('Runtime status', 'wp-internals');
            case 'Runtime status not reported':
                return __('Runtime status not reported', 'wp-internals');
            case 'Runtime, configuration, limits and extensions':
                return __('Runtime, configuration, limits and extensions', 'wp-internals');
            case 'Safe failure category; raw server errors and credentials are not displayed.':
                return __('Safe failure category; raw server errors and credentials are not displayed.', 'wp-internals');
            case 'SameSite policy used for PHP session cookies, governing when browsers send them across sites.':
                return __('SameSite policy used for PHP session cookies, governing when browsers send them across sites.', 'wp-internals');
            case 'Sample limit reached':
                return __('Sample limit reached', 'wp-internals');
            case 'Sample time':
                return __('Sample time', 'wp-internals');
            case 'Sampled admin request':
                return __('Sampled admin request', 'wp-internals');
            case 'Sampled autoload payload':
                return __('Sampled autoload payload', 'wp-internals');
            case 'Sampled option payload':
                return __('Sampled option payload', 'wp-internals');
            case 'Sampled option rows':
                return __('Sampled option rows', 'wp-internals');
            case 'Sampled options':
                return __('Sampled options', 'wp-internals');
            case 'Sampled paths':
                return __('Sampled paths', 'wp-internals');
            case 'Sampled revisions':
                return __('Sampled revisions', 'wp-internals');
            case 'Sampled roles with selected elevated capabilities':
                return __('Sampled roles with selected elevated capabilities', 'wp-internals');
            case 'Sampled timeout markers':
                return __('Sampled timeout markers', 'wp-internals');
            case 'Sampling may miss extremes. Selected requests use an isolated native database connection and may add latency. Custom database drop-ins and persistent connections are not supported. Increase the rate only after measuring overhead.':
                return __('Sampling may miss extremes. Selected requests use an isolated native database connection and may add latency. Custom database drop-ins and persistent connections are not supported. Increase the rate only after measuring overhead.', 'wp-internals');
            case 'Save PHP collection':
                return __('Save PHP collection', 'wp-internals');
            case 'Save integrations':
                return __('Save integrations', 'wp-internals');
            case 'Save preferences':
                return __('Save preferences', 'wp-internals');
            case 'Save schedule':
                return __('Save schedule', 'wp-internals');
            case 'Saved detailed report':
                return __('Saved detailed report', 'wp-internals');
            case 'Saved history — %s':
                /* translators: %s is formatted text. */
                return __('Saved history — %s', 'wp-internals');
            case 'Saved status':
                return __('Saved status', 'wp-internals');
            case 'Scan all eligible':
                return __('Scan all eligible', 'wp-internals');
            case 'Scan selected':
                return __('Scan selected', 'wp-internals');
            case 'Schedule isolated test':
                return __('Schedule isolated test', 'wp-internals');
            case 'Scheduled (UTC)':
                return __('Scheduled (UTC)', 'wp-internals');
            case 'Scheduled / pending':
                return __('Scheduled / pending', 'wp-internals');
            case 'Scheduled WP-CLI':
                return __('Scheduled WP-CLI', 'wp-internals');
            case 'Scheduled WP-Cron':
                return __('Scheduled WP-Cron', 'wp-internals');
            case 'Scheduled check coverage':
                return __('Scheduled check coverage', 'wp-internals');
            case 'Scheduled events':
                return __('Scheduled events', 'wp-internals');
            case 'Scheduled events observed':
                return __('Scheduled events observed', 'wp-internals');
            case 'Scheduled-event inventory complete within limits':
                return __('Scheduled-event inventory complete within limits', 'wp-internals');
            case 'Scheduler and execution context':
                return __('Scheduler and execution context', 'wp-internals');
            case 'Scheduler configuration':
                return __('Scheduler configuration', 'wp-internals');
            case 'Scheduler context':
                return __('Scheduler context', 'wp-internals');
            case 'Schedules':
                return __('Schedules', 'wp-internals');
            case 'Schedules and notifications':
                return __('Schedules and notifications', 'wp-internals');
            case 'Scope':
                return __('Scope', 'wp-internals');
            case 'Scope and source':
                return __('Scope and source', 'wp-internals');
            case 'Scope is root plus core directories; no plugin/theme or upload traversal. A sliced scan is not an atomic filesystem snapshot.':
                return __('Scope is root plus core directories; no plugin/theme or upload traversal. A sliced scan is not an atomic filesystem snapshot.', 'wp-internals');
            case 'Script cache':
                return __('Script cache', 'wp-internals');
            case 'Search and filter':
                return __('Search and filter', 'wp-internals');
            case 'Search engine visibility preference; it does not guarantee inclusion or exclusion from search results.':
                return __('Search engine visibility preference; it does not guarantee inclusion or exclusion from search results.', 'wp-internals');
            case 'Search retained names':
                return __('Search retained names', 'wp-internals');
            case 'Search visibility':
                return __('Search visibility', 'wp-internals');
            case 'Search visibility enabled by setting':
                return __('Search visibility enabled by setting', 'wp-internals');
            case 'Seconds':
                return __('Seconds', 'wp-internals');
            case 'Sections may be restricted or return only some fields. Available values are retained.':
                return __('Sections may be restricted or return only some fields. Available values are retained.', 'wp-internals');
            case 'Sections under %s':
                /* translators: %s is formatted text. */
                return __('Sections under %s', 'wp-internals');
            case 'Security':
                return __('Security', 'wp-internals');
            case 'See individual readings':
                return __('See individual readings', 'wp-internals');
            case 'See measurements':
                return __('See measurements', 'wp-internals');
            case 'Select a supported existing configuration or a server-approved endpoint. No arbitrary host probing.':
                return __('Select a supported existing configuration or a server-approved endpoint. No arbitrary host probing.', 'wp-internals');
            case 'Select an infrastructure category':
                return __('Select an infrastructure category', 'wp-internals');
            case 'Select component':
                return __('Select component', 'wp-internals');
            case 'Select for update':
                return __('Select for update', 'wp-internals');
            case 'Selected extensions not loaded: %s. Some are optional or have alternatives; review the Hosting Handbook and Site Health before changing your setup.':
                /* translators: %s is formatted text. */
                return __('Selected extensions not loaded: %s. Some are optional or have alternatives; review the Hosting Handbook and Site Health before changing your setup.', 'wp-internals');
            case 'Selected grants which differ from inherited roles, before runtime policy checks.':
                return __('Selected grants which differ from inherited roles, before runtime policy checks.', 'wp-internals');
            case 'Selected inherited grants explicitly denied in stored individual capabilities.':
                return __('Selected inherited grants explicitly denied in stored individual capabilities.', 'wp-internals');
            case 'Selected metadata was unavailable or unexpected. Review site configuration.':
                return __('Selected metadata was unavailable or unexpected. Review site configuration.', 'wp-internals');
            case 'Selected native metadata APIs returned valid shapes; feature settings may legitimately vary.':
                return __('Selected native metadata APIs returned valid shapes; feature settings may legitimately vary.', 'wp-internals');
            case 'Selected native tests only; not a complete site assessment.':
                return __('Selected native tests only; not a complete site assessment.', 'wp-internals');
            case 'Selected pair is not available in this authorized view.':
                return __('Selected pair is not available in this authorized view.', 'wp-internals');
            case 'Send':
                return __('Send', 'wp-internals');
            case 'Separate InnoDB table files':
                return __('Separate InnoDB table files', 'wp-internals');
            case 'Separate filesystem and account scopes':
                return __('Separate filesystem and account scopes', 'wp-internals');
            case 'Separate filesystem capacity, account quotas and WordPress file inventory.':
                return __('Separate filesystem capacity, account quotas and WordPress file inventory.', 'wp-internals');
            case 'Separate from physical memory.':
                return __('Separate from physical memory.', 'wp-internals');
            case 'Serialization round-trip':
                return __('Serialization round-trip', 'wp-internals');
            case 'Serializes PHP values in a compact binary format, often used by cache clients.':
                return __('Serializes PHP values in a compact binary format, often used by cache clients.', 'wp-internals');
            case 'Serializes data in the compact MessagePack binary format.':
                return __('Serializes data in the compact MessagePack binary format.', 'wp-internals');
            case 'Server':
                return __('Server', 'wp-internals');
            case 'Server API reported by PHP.':
                return __('Server API reported by PHP.', 'wp-internals');
            case 'Server Application Programming Interface: how this PHP runtime receives and executes requests.':
                return __('Server Application Programming Interface: how this PHP runtime receives and executes requests.', 'wp-internals');
            case 'Server character set':
                return __('Server character set', 'wp-internals');
            case 'Server collation':
                return __('Server collation', 'wp-internals');
            case 'Server environment':
                return __('Server environment', 'wp-internals');
            case 'Server identification':
                return __('Server identification', 'wp-internals');
            case 'Server software and environment':
                return __('Server software and environment', 'wp-internals');
            case 'Server version':
                return __('Server version', 'wp-internals');
            case 'Server, container and account resources are not equivalent.':
                return __('Server, container and account resources are not equivalent.', 'wp-internals');
            case 'Server-approved profile available':
                return __('Server-approved profile available', 'wp-internals');
            case 'Server-approved profile available.':
                return __('Server-approved profile available.', 'wp-internals');
            case 'Server-approved profile not configured':
                return __('Server-approved profile not configured', 'wp-internals');
            case 'Server-reported version. Redis-compatible identity is not assumed to be Redis or Valkey without evidence.':
                return __('Server-reported version. Redis-compatible identity is not assumed to be Redis or Valkey without evidence.', 'wp-internals');
            case 'Server-side PHP history':
                return __('Server-side PHP history', 'wp-internals');
            case 'Service connection':
                return __('Service connection', 'wp-internals');
            case 'Service statistics refresh with detailed snapshots, not compute-only live samples. A successful Settings test does not enable monitoring; use Save integrations and Refresh information.':
                return __('Service statistics refresh with detailed snapshots, not compute-only live samples. A successful Settings test does not enable monitoring; use Save integrations and Refresh information.', 'wp-internals');
            case 'Service visibility':
                return __('Service visibility', 'wp-internals');
            case 'Service-reported instantaneous receive rate.':
                return __('Service-reported instantaneous receive rate.', 'wp-internals');
            case 'Service-reported instantaneous send rate.':
                return __('Service-reported instantaneous send rate.', 'wp-internals');
            case 'Session only':
                return __('Session only', 'wp-internals');
            case 'Session-only measurements while this dashboard is open.':
                return __('Session-only measurements while this dashboard is open.', 'wp-internals');
            case 'Set commands':
                return __('Set commands', 'wp-internals');
            case 'Seven bounded local operations; no active cache or media probe.':
                return __('Seven bounded local operations; no active cache or media probe.', 'wp-internals');
            case 'Shared InnoDB instance':
                return __('Shared InnoDB instance', 'wp-internals');
            case 'Shared cache · requires an observed PHP snapshot':
                return __('Shared cache · requires an observed PHP snapshot', 'wp-internals');
            case 'Shared database server':
                return __('Shared database server', 'wp-internals');
            case 'Shared memory reserved for deduplicated internal strings, in megabytes.':
                return __('Shared memory reserved for deduplicated internal strings, in megabytes.', 'wp-internals');
            case 'Shared multisite directories are excluded.':
                return __('Shared multisite directories are excluded.', 'wp-internals');
            case 'Shares data between processes through System V shared memory.':
                return __('Shares data between processes through System V shared memory.', 'wp-internals');
            case 'Short interval aggregate of visible non-loopback interfaces; virtual interfaces may overlap.':
                return __('Short interval aggregate of visible non-loopback interfaces; virtual interfaces may overlap.', 'wp-internals');
            case 'Short interval cgroup counter delta; stacked devices may overlap.':
                return __('Short interval cgroup counter delta; stacked devices may overlap.', 'wp-internals');
            case 'Short interval delta of reported cgroup device counters. Stacked devices may overlap.':
                return __('Short interval delta of reported cgroup device counters. Stacked devices may overlap.', 'wp-internals');
            case 'Shortcode attribute parser':
                return __('Shortcode attribute parser', 'wp-internals');
            case 'Show details by default':
                return __('Show details by default', 'wp-internals');
            case 'Simple database query round-trip':
                return __('Simple database query round-trip', 'wp-internals');
            case 'Single / unknown':
                return __('Single / unknown', 'wp-internals');
            case 'Single-instance TCP, verified TLS or Unix socket.':
                return __('Single-instance TCP, verified TLS or Unix socket.', 'wp-internals');
            case 'Single-instance text protocol, TCP, verified TLS or Unix socket.':
                return __('Single-instance text protocol, TCP, verified TLS or Unix socket.', 'wp-internals');
            case 'Site Health':
                return __('Site Health', 'wp-internals');
            case 'Site Health access':
                return __('Site Health access', 'wp-internals');
            case 'Site Health permission and, on multisite, super-administrator access are required.':
                return __('Site Health permission and, on multisite, super-administrator access are required.', 'wp-internals');
            case 'Site Information → PHP':
                return __('Site Information → PHP', 'wp-internals');
            case 'Site information':
                return __('Site information', 'wp-internals');
            case 'Site settings':
                return __('Site settings', 'wp-internals');
            case 'Site-wide':
                return __('Site-wide', 'wp-internals');
            case 'Site-wide cache monitoring preferences saved.':
                return __('Site-wide cache monitoring preferences saved.', 'wp-internals');
            case 'Site-wide collection and personal display preferences.':
                return __('Site-wide collection and personal display preferences.', 'wp-internals');
            case 'Sizes are metadata estimates and bounded rolling samples, not disk usage or full database counts. Query times are single observations, not benchmarks.':
                return __('Sizes are metadata estimates and bounded rolling samples, not disk usage or full database counts. Query times are single observations, not benchmarks.', 'wp-internals');
            case 'Slow queries / min':
                return __('Slow queries / min', 'wp-internals');
            case 'Slow query logging':
                return __('Slow query logging', 'wp-internals');
            case 'Slow query threshold':
                return __('Slow query threshold', 'wp-internals');
            case 'Socket and, when selected, verified TLS handshake. Protocol success is reported separately.':
                return __('Socket and, when selected, verified TLS handshake. Protocol success is reported separately.', 'wp-internals');
            case 'Software reported for this request.':
                return __('Software reported for this request.', 'wp-internals');
            case 'Some alerts could not be recorded. Review storage capacity or permissions.':
                return __('Some alerts could not be recorded. Review storage capacity or permissions.', 'wp-internals');
            case 'Some declared requirements unavailable':
                return __('Some declared requirements unavailable', 'wp-internals');
            case 'Some evidence is incomplete or unverified. Missing data is not a healthy result.':
                return __('Some evidence is incomplete or unverified. Missing data is not a healthy result.', 'wp-internals');
            case 'Some historical storage or evidence is unavailable. No complete history can be confirmed. Existing diagnostic records are unchanged.':
                return __('Some historical storage or evidence is unavailable. No complete history can be confirmed. Existing diagnostic records are unchanged.', 'wp-internals');
            case 'Some retained observations lack comparison provenance or have no matching retained history point. Earlier coverage is unknown.':
                return __('Some retained observations lack comparison provenance or have no matching retained history point. Earlier coverage is unknown.', 'wp-internals');
            case 'Sort buffer':
                return __('Sort buffer', 'wp-internals');
            case 'Source':
                return __('Source', 'wp-internals');
            case 'Source and completeness':
                return __('Source and completeness', 'wp-internals');
            case 'Source and recorded evidence':
                return __('Source and recorded evidence', 'wp-internals');
            case 'Source order or measurement chronology is incompatible':
                return __('Source order or measurement chronology is incompatible', 'wp-internals');
            case 'Special file entries':
                return __('Special file entries', 'wp-internals');
            case 'Special-purpose WordPress drop-in. No matched local description is available.':
                return __('Special-purpose WordPress drop-in. No matched local description is available.', 'wp-internals');
            case 'Stable numeric release':
                return __('Stable numeric release', 'wp-internals');
            case 'Staging':
                return __('Staging', 'wp-internals');
            case 'Stale cached update records':
                return __('Stale cached update records', 'wp-internals');
            case 'Stale provider result':
                return __('Stale provider result', 'wp-internals');
            case 'Start collecting resource snapshots while you are viewing Infrastructure. Pausing affects only the current page.':
                return __('Start collecting resource snapshots while you are viewing Infrastructure. Pausing affects only the current page.', 'wp-internals');
            case 'Started; completion not confirmed':
                return __('Started; completion not confirmed', 'wp-internals');
            case 'Statements / sec':
                return __('Statements / sec', 'wp-internals');
            case 'Static front page':
                return __('Static front page', 'wp-internals');
            case 'Static front page configured':
                return __('Static front page configured', 'wp-internals');
            case 'Statistics request response time, excluding connection.':
                return __('Statistics request response time, excluding connection.', 'wp-internals');
            case 'Statistics sections':
                return __('Statistics sections', 'wp-internals');
            case 'Storage capacity':
                return __('Storage capacity', 'wp-internals');
            case 'Storage engine used by default for new tables unless another engine is explicitly requested.':
                return __('Storage engine used by default for new tables unless another engine is explicitly requested.', 'wp-internals');
            case 'Storage engines and collations':
                return __('Storage engines and collations', 'wp-internals');
            case 'Storage handler':
                return __('Storage handler', 'wp-internals');
            case 'Storage measurements':
                return __('Storage measurements', 'wp-internals');
            case 'Storage throughput':
                return __('Storage throughput', 'wp-internals');
            case 'Stored auto-update selection':
                return __('Stored auto-update selection', 'wp-internals');
            case 'Stored auto-update selections':
                return __('Stored auto-update selections', 'wp-internals');
            case 'Stored bytes in the selected sample, not PHP memory usage.':
                return __('Stored bytes in the selected sample, not PHP memory usage.', 'wp-internals');
            case 'Stored bytes in the selected sample, not the entire options table.':
                return __('Stored bytes in the selected sample, not the entire options table.', 'wp-internals');
            case 'Stored database bytes, not measured PHP memory. Newest option IDs first, sorted by size inside each window. Other options may exist; these are not site-wide totals.':
                return __('Stored database bytes, not measured PHP memory. Newest option IDs first, sorted by size inside each window. Other options may exist; these are not site-wide totals.', 'wp-internals');
            case 'Stored membership grants':
                return __('Stored membership grants', 'wp-internals');
            case 'Stored payload':
                return __('Stored payload', 'wp-internals');
            case 'Stored rewrite rules':
                return __('Stored rewrite rules', 'wp-internals');
            case 'Stored rules only; rules are not flushed or tested against public URLs.':
                return __('Stored rules only; rules are not flushed or tested against public URLs.', 'wp-internals');
            case 'Stores application values in shared memory on the PHP host; it is not automatically a WordPress object cache.':
                return __('Stores application values in shared memory on the PHP host; it is not automatically a WordPress object cache.', 'wp-internals');
            case 'Subdomain network configuration':
                return __('Subdomain network configuration', 'wp-internals');
            case 'Submission outcome unconfirmed':
                return __('Submission outcome unconfirmed', 'wp-internals');
            case 'Sunrise constant enabled':
                return __('Sunrise constant enabled', 'wp-internals');
            case 'Supplies common built-in PHP operations for strings, arrays, files and other everyday tasks.':
                return __('Supplies common built-in PHP operations for strings, arrays, files and other everyday tasks.', 'wp-internals');
            case 'Supported':
                return __('Supported', 'wp-internals');
            case 'Supported configuration detected.':
                return __('Supported configuration detected.', 'wp-internals');
            case 'Supports OAuth 1.0 authentication for compatible remote services.':
                return __('Supports OAuth 1.0 authentication for compatible remote services.', 'wp-internals');
            case 'Supports arbitrary-size integer arithmetic for mathematical and cryptographic applications.':
                return __('Supports arbitrary-size integer arithmetic for mathematical and cryptographic applications.', 'wp-internals');
            case 'Supports translation of application messages using GNU gettext catalogs.':
                return __('Supports translation of application messages using GNU gettext catalogs.', 'wp-internals');
            case 'Swap':
                return __('Swap', 'wp-internals');
            case 'Swap usage':
                return __('Swap usage', 'wp-internals');
            case 'Symbolic links':
                return __('Symbolic links', 'wp-internals');
            case 'Symbolic links not followed':
                return __('Symbolic links not followed', 'wp-internals');
            case 'Symbolic links observed':
                return __('Symbolic links observed', 'wp-internals');
            case 'System load':
                return __('System load', 'wp-internals');
            case 'System resources':
                return __('System resources', 'wp-internals');
            case 'System workload averages over 1, 5 and 15 minutes.':
                return __('System workload averages over 1, 5 and 15 minutes.', 'wp-internals');
            case 'Table definition cache':
                return __('Table definition cache', 'wp-internals');
            case 'Table inventory':
                return __('Table inventory', 'wp-internals');
            case 'Table is unavailable, has an unsupported engine, unknown size or exceeds the 32 MiB safety limit.':
                return __('Table is unavailable, has an unsupported engine, unknown size or exceeds the 32 MiB safety limit.', 'wp-internals');
            case 'Tables not using utf8mb4':
                return __('Tables not using utf8mb4', 'wp-internals');
            case 'Tables using other storage engines':
                return __('Tables using other storage engines', 'wp-internals');
            case 'Tables with size estimates':
                return __('Tables with size estimates', 'wp-internals');
            case 'Tables with unknown collations':
                return __('Tables with unknown collations', 'wp-internals');
            case 'Tables with unknown storage engines':
                return __('Tables with unknown storage engines', 'wp-internals');
            case 'Target number of open table instances cached by the database server.':
                return __('Target number of open table instances cached by the database server.', 'wp-internals');
            case 'Tasks':
                return __('Tasks', 'wp-internals');
            case 'Technical summary':
                return __('Technical summary', 'wp-internals');
            case 'Technical table preferences.':
                return __('Technical table preferences.', 'wp-internals');
            case 'Technical table · Available first':
                return __('Technical table · Available first', 'wp-internals');
            case 'Temporary tables / min':
                return __('Temporary tables / min', 'wp-internals');
            case 'Test':
                return __('Test', 'wp-internals');
            case 'Test callback observed':
                return __('Test callback observed', 'wp-internals');
            case 'Test callback observed after the test window':
                return __('Test callback observed after the test window', 'wp-internals');
            case 'Test cancelled':
                return __('Test cancelled', 'wp-internals');
            case 'Test compatible WordPress, plugin and theme updates on a staging copy, then test one runtime upgrade at a time.':
                return __('Test compatible WordPress, plugin and theme updates on a staging copy, then test one runtime upgrade at a time.', 'wp-internals');
            case 'Test connection':
                return __('Test connection', 'wp-internals');
            case 'Test did not return verifiable evidence. Review the relevant native API.':
                return __('Test did not return verifiable evidence. Review the relevant native API.', 'wp-internals');
            case 'Test media processing':
                return __('Test media processing', 'wp-internals');
            case 'Test object cache':
                return __('Test object cache', 'wp-internals');
            case 'Test observation':
                return __('Test observation', 'wp-internals');
            case 'Test scheduling not verified':
                return __('Test scheduling not verified', 'wp-internals');
            case 'Tested up to':
                return __('Tested up to', 'wp-internals');
            case 'Tested-up-to declaration is older':
                return __('Tested-up-to declaration is older', 'wp-internals');
            case 'Tests the selected mode once and shows the available measurements. To collect them in Infrastructure, enable monitoring and Save integrations.':
                return __('Tests the selected mode once and shows the available measurements. To collect them in Infrastructure, enable monitoring and Save integrations.', 'wp-internals');
            case 'Tests whether text contains characters of particular types, such as letters or digits.':
                return __('Tests whether text contains characters of particular types, such as letters or digits.', 'wp-internals');
            case 'Text, UTF-8 and HTML processing':
                return __('Text, UTF-8 and HTML processing', 'wp-internals');
            case 'The Site Health capability and, on multisite, super-administrator access are required. No measurements were collected.':
                return __('The Site Health capability and, on multisite, super-administrator access are required. No measurements were collected.', 'wp-internals');
            case 'The autoload flag was changed and the unchanged payload verified.':
                return __('The autoload flag was changed and the unchanged payload verified.', 'wp-internals');
            case 'The check could not be completed. Missing evidence is not a healthy result.':
                return __('The check could not be completed. Missing evidence is not a healthy result.', 'wp-internals');
            case 'The component check could not be verified.':
                return __('The component check could not be verified.', 'wp-internals');
            case 'The cooperative diagnostic budget was reached; no verified conclusion is available.':
                return __('The cooperative diagnostic budget was reached; no verified conclusion is available.', 'wp-internals');
            case 'The current account has the WordPress Site Health capability.':
                return __('The current account has the WordPress Site Health capability.', 'wp-internals');
            case 'The database engine did not report an unqualified OK. Review table status and hosting guidance.':
                return __('The database engine did not report an unqualified OK. Review table status and hosting guidance.', 'wp-internals');
            case 'The diagnostic budget was reached before this check could be verified.':
                return __('The diagnostic budget was reached before this check could be verified.', 'wp-internals');
            case 'The display setting alone does not establish that errors are visible.':
                return __('The display setting alone does not establish that errors are visible.', 'wp-internals');
            case 'The document exceeded the 512 KiB analysis limit. No partial result is presented.':
                return __('The document exceeded the 512 KiB analysis limit. No partial result is presented.', 'wp-internals');
            case 'The logging setting does not establish where logs are stored.':
                return __('The logging setting does not establish where logs are stored.', 'wp-internals');
            case 'The native editor could not open the fixed image. Review media capabilities.':
                return __('The native editor could not open the fixed image. Review media capabilities.', 'wp-internals');
            case 'The operation was not confirmed. Review permissions, stored state and native scheduling before reconciling.':
                return __('The operation was not confirmed. Review permissions, stored state and native scheduling before reconciling.', 'wp-internals');
            case 'The outcome could not be confirmed. Inspect the current option and recovery record; do not retry automatically.':
                return __('The outcome could not be confirmed. Inspect the current option and recovery record; do not retry automatically.', 'wp-internals');
            case 'The preview or recorded option changed, expired or was already used. Review fresh evidence.':
                return __('The preview or recorded option changed, expired or was already used. Review fresh evidence.', 'wp-internals');
            case 'The read-only boundary remains fixed.':
                return __('The read-only boundary remains fixed.', 'wp-internals');
            case 'The reported MariaDB branch is past its community maintenance end date (%s). Confirm vendor support and plan a backed-up, tested migration with your host.':
                /* translators: %s is formatted text. */
                return __('The reported MariaDB branch is past its community maintenance end date (%s). Confirm vendor support and plan a backed-up, tested migration with your host.', 'wp-internals');
            case 'The reported MariaDB branch was within published community maintenance at measurement time, through %s. Patch status and compatibility remain unverified.':
                /* translators: %s is formatted text. */
                return __('The reported MariaDB branch was within published community maintenance at measurement time, through %s. Patch status and compatibility remain unverified.', 'wp-internals');
            case 'The requested database reading is unavailable.':
                return __('The requested database reading is unavailable.', 'wp-internals');
            case 'The selected operation was verified. Review the retained result below.':
                return __('The selected operation was verified. Review the retained result below.', 'wp-internals');
            case 'The service cards verify independent authorized connections; they do not prove which backend WordPress uses.':
                return __('The service cards verify independent authorized connections; they do not prove which backend WordPress uses.', 'wp-internals');
            case 'The service rejected section syntax; one bounded compatibility request was used.':
                return __('The service rejected section syntax; one bounded compatibility request was used.', 'wp-internals');
            case 'The target was not inspected by this check.':
                return __('The target was not inspected by this check.', 'wp-internals');
            case 'Theme':
                return __('Theme', 'wp-internals');
            case 'Theme currently responsible for the presentation of this site.':
                return __('Theme currently responsible for the presentation of this site.', 'wp-internals');
            case 'Theme from which the active child theme inherits functionality and templates.':
                return __('Theme from which the active child theme inherits functionality and templates.', 'wp-internals');
            case 'Theme inventory':
                return __('Theme inventory', 'wp-internals');
            case 'Theme type unverified':
                return __('Theme type unverified', 'wp-internals');
            case 'Theme update metadata age':
                return __('Theme update metadata age', 'wp-internals');
            case 'Themes':
                return __('Themes', 'wp-internals');
            case 'Themes directory':
                return __('Themes directory', 'wp-internals');
            case 'These are previously saved results from their original modules, not new functional tests.':
                return __('These are previously saved results from their original modules, not new functional tests.', 'wp-internals');
            case 'These explicit tests use small synthetic fixtures. Routine scans only observe configuration. Results are saved for this site and do not certify every WordPress operation.':
                return __('These explicit tests use small synthetic fixtures. Routine scans only observe configuration. Results are saved for this site and do not certify every WordPress operation.', 'wp-internals');
            case 'This is scheduled runtime evidence, not an interactive web measurement. An incomplete later attempt may leave earlier usable evidence here.':
                return __('This is scheduled runtime evidence, not an interactive web measurement. An incomplete later attempt may leave earlier usable evidence here.', 'wp-internals');
            case 'This marker is normally absent outside maintenance operations.':
                return __('This marker is normally absent outside maintenance operations.', 'wp-internals');
            case 'This option is protected or does not meet the safety limits.':
                return __('This option is protected or does not meet the safety limits.', 'wp-internals');
            case 'This page is unavailable or could not be validated as a safe public site URL.':
                return __('This page is unavailable or could not be validated as a safe public site URL.', 'wp-internals');
            case 'This updates the display only. It never starts or stops passive collection.':
                return __('This updates the display only. It never starts or stops passive collection.', 'wp-internals');
            case 'This window alone contains at least 800 KB of autoloaded payload. Review the largest rarely used options with their owning component. This is a review threshold, not a diagnosis of site speed.':
                return __('This window alone contains at least 800 KB of autoloaded payload. Review the largest rarely used options with their owning component. This is a review threshold, not a diagnosis of site speed.', 'wp-internals');
            case 'Thread cache':
                return __('Thread cache', 'wp-internals');
            case 'Throttled periods':
                return __('Throttled periods', 'wp-internals');
            case 'Time (UTC)':
                return __('Time (UTC)', 'wp-internals');
            case 'Time allowed to parse input data before script execution. A special value can inherit the execution-time limit.':
                return __('Time allowed to parse input data before script execution. A special value can inherit the execution-time limit.', 'wp-internals');
            case 'Time of the latest connection attempt, not a stored history.':
                return __('Time of the latest connection attempt, not a stored history.', 'wp-internals');
            case 'Time the server waits for a connection handshake before rejecting it.':
                return __('Time the server waits for a connection handshake before rejecting it.', 'wp-internals');
            case 'Time zone used by WordPress when displaying dates and scheduling tasks.':
                return __('Time zone used by WordPress when displaying dates and scheduling tasks.', 'wp-internals');
            case 'Timeline':
                return __('Timeline', 'wp-internals');
            case 'Total capacity':
                return __('Total capacity', 'wp-internals');
            case 'Total items stored':
                return __('Total items stored', 'wp-internals');
            case 'Transfers data to and from remote services, including HTTP APIs used by plugins and WordPress.':
                return __('Transfers data to and from remote services, including HTTP APIs used by plugins and WordPress.', 'wp-internals');
            case 'Transfers files to and from FTP servers. FTPS is available when supported by the build.':
                return __('Transfers files to and from FTP servers. FTPS is available when supported by the build.', 'wp-internals');
            case 'Transforms XML documents into other formats using XSLT stylesheets.':
                return __('Transforms XML documents into other formats using XSLT stylesheets.', 'wp-internals');
            case 'Transient timeout markers':
                return __('Transient timeout markers', 'wp-internals');
            case 'Transport connection':
                return __('Transport connection', 'wp-internals');
            case 'Trash retention (days)':
                return __('Trash retention (days)', 'wp-internals');
            case 'Trend metric':
                return __('Trend metric', 'wp-internals');
            case 'Try a different context, check or period. Older manual results without context are shown in Legacy / unclassified. Missing history is not a healthy result.':
                return __('Try a different context, check or period. Older manual results without context are shown in Legacy / unclassified. Missing history is not a healthy result.', 'wp-internals');
            case 'Two short counter samples; not a load average.':
                return __('Two short counter samples; not a load average.', 'wp-internals');
            case 'URL and date utilities':
                return __('URL and date utilities', 'wp-internals');
            case 'URL includes':
                return __('URL includes', 'wp-internals');
            case 'URL structure used for posts and other content.':
                return __('URL structure used for posts and other content.', 'wp-internals');
            case 'Unavailable':
                return __('Unavailable', 'wp-internals');
            case 'Unavailable / total bytes · not account quota':
                return __('Unavailable / total bytes · not account quota', 'wp-internals');
            case 'Unavailable capacity':
                return __('Unavailable capacity', 'wp-internals');
            case 'Unavailable file fingerprints':
                return __('Unavailable file fingerprints', 'wp-internals');
            case 'Unavailable measurements':
                return __('Unavailable measurements', 'wp-internals');
            case 'Unavailable readings':
                return __('Unavailable readings', 'wp-internals');
            case 'Unavailable readings (%s)':
                /* translators: %s is formatted text. */
                return __('Unavailable readings (%s)', 'wp-internals');
            case 'Understand hosting resources, capacity and existing services.':
                return __('Understand hosting resources, capacity and existing services.', 'wp-internals');
            case 'Unexpected inventory entries':
                return __('Unexpected inventory entries', 'wp-internals');
            case 'Unfollowed symbolic links':
                return __('Unfollowed symbolic links', 'wp-internals');
            case 'Unique known local file sizes':
                return __('Unique known local file sizes', 'wp-internals');
            case 'Unique root verified':
                return __('Unique root verified', 'wp-internals');
            case 'Unique supported root verified':
                return __('Unique supported root verified', 'wp-internals');
            case 'Unknown':
                return __('Unknown', 'wp-internals');
            case 'Unknown activation states':
                return __('Unknown activation states', 'wp-internals');
            case 'Unknown mode metadata':
                return __('Unknown mode metadata', 'wp-internals');
            case 'Unknown operation':
                return __('Unknown operation', 'wp-internals');
            case 'Unlimited':
                return __('Unlimited', 'wp-internals');
            case 'Unlimited by this setting':
                return __('Unlimited by this setting', 'wp-internals');
            case 'Unopened special entries':
                return __('Unopened special entries', 'wp-internals');
            case 'Unread':
                return __('Unread', 'wp-internals');
            case 'Unreadable observed paths':
                return __('Unreadable observed paths', 'wp-internals');
            case 'Unreadable or unverified entries':
                return __('Unreadable or unverified entries', 'wp-internals');
            case 'Unreadable paths':
                return __('Unreadable paths', 'wp-internals');
            case 'Unreadable, oversized, changed or budget-limited regular files remain unverified.':
                return __('Unreadable, oversized, changed or budget-limited regular files remain unverified.', 'wp-internals');
            case 'Unverifiable inventory observations':
                return __('Unverifiable inventory observations', 'wp-internals');
            case 'Unverified':
                return __('Unverified', 'wp-internals');
            case 'Unverified activation references':
                return __('Unverified activation references', 'wp-internals');
            case 'Unverified dependency references':
                return __('Unverified dependency references', 'wp-internals');
            case 'Unverified files':
                return __('Unverified files', 'wp-internals');
            case 'Unverified membership records':
                return __('Unverified membership records', 'wp-internals');
            case 'Unverified minimums':
                return __('Unverified minimums', 'wp-internals');
            case 'Unverified observations':
                return __('Unverified observations', 'wp-internals');
            case 'Unverified or not checked':
                return __('Unverified or not checked', 'wp-internals');
            case 'Unverified update preferences':
                return __('Unverified update preferences', 'wp-internals');
            case 'Unverified update records':
                return __('Unverified update records', 'wp-internals');
            case 'Up to 100 notifications, retained for 30 days with bounded cleanup. Unchanged issues do not create repeated alerts.':
                return __('Up to 100 notifications, retained for 30 days with bounded cleanup. Unchanged issues do not create repeated alerts.', 'wp-internals');
            case 'Up to 100 recognized WordPress core events are retained from the bounded inventory. Custom events are counted only; arguments and custom names are not stored. Lateness is not proof of failure.':
                return __('Up to 100 recognized WordPress core events are retained from the bounded inventory. Custom events are counted only; arguments and custom names are not stored. Lateness is not proof of failure.', 'wp-internals');
            case 'Up to 12 samples in this browser page only. Different scopes are not combined. Missing readings remain gaps. Reloading or leaving the page clears the trend.':
                return __('Up to 12 samples in this browser page only. Different scopes are not combined. Missing readings remain gaps. Reloading or leaving the page clears the trend.', 'wp-internals');
            case 'Up to twelve five-minute aggregate slots per workload and one lifetime extrema row. No individual requests.':
                return __('Up to twelve five-minute aggregate slots per workload and one lifetime extrema row. No individual requests.', 'wp-internals');
            case 'Up to twenty stored results for this check, including the latest attempt and previous usable evidence. Dates are retained; old records are not fresh assessments.':
                return __('Up to twenty stored results for this check, including the latest attempt and previous usable evidence. Dates are retained; old records are not fresh assessments.', 'wp-internals');
            case 'Update':
                return __('Update', 'wp-internals');
            case 'Update policy':
                return __('Update policy', 'wp-internals');
            case 'Update reported':
                return __('Update reported', 'wp-internals');
            case 'Updater policy filter':
                return __('Updater policy filter', 'wp-internals');
            case 'Updates':
                return __('Updates', 'wp-internals');
            case 'Updates reported':
                return __('Updates reported', 'wp-internals');
            case 'Updates reported by fresh cache':
                return __('Updates reported by fresh cache', 'wp-internals');
            case 'Upgrade advisor':
                return __('Upgrade advisor', 'wp-internals');
            case 'Upgrade directory':
                return __('Upgrade directory', 'wp-internals');
            case 'Upgrade directory present':
                return __('Upgrade directory present', 'wp-internals');
            case 'Upload configuration':
                return __('Upload configuration', 'wp-internals');
            case 'Upload limit':
                return __('Upload limit', 'wp-internals');
            case 'Upload limit: %1$s; POST limit: %2$s; execution limit: %3$s seconds; input variables: %4$s. Zero execution time means no PHP execution-time limit. Zero POST limit may disable that limit for some content types. Web server and host limits can still apply.':
                /* translators: %1$s is formatted text; %2$s is formatted text; %3$s is formatted text; %4$s is formatted text. */
                return __('Upload limit: %1$s; POST limit: %2$s; execution limit: %3$s seconds; input variables: %4$s. Zero execution time means no PHP execution-time limit. Zero POST limit may disable that limit for some content types. Web server and host limits can still apply.', 'wp-internals');
            case 'Uploads directory':
                return __('Uploads directory', 'wp-internals');
            case 'Upstream PHP security support ends':
                return __('Upstream PHP security support ends', 'wp-internals');
            case 'Upstream active support':
                return __('Upstream active support', 'wp-internals');
            case 'Upstream branch support date; distribution backports and installed patches are not assessed.':
                return __('Upstream branch support date; distribution backports and installed patches are not assessed.', 'wp-internals');
            case 'Upstream security-only support':
                return __('Upstream security-only support', 'wp-internals');
            case 'Uptime':
                return __('Uptime', 'wp-internals');
            case 'Use credentials and transport from the approved configuration. Passwords are never displayed or saved here. TLS certificates must be verified.':
                return __('Use credentials and transport from the approved configuration. Passwords are never displayed or saved here. TLS certificates must be verified.', 'wp-internals');
            case 'Use native plugin administration':
                return __('Use native plugin administration', 'wp-internals');
            case 'Used / limit':
                return __('Used / limit', 'wp-internals');
            case 'Used and wasted bytes divided by total capacity.':
                return __('Used and wasted bytes divided by total capacity.', 'wp-internals');
            case 'Used memory':
                return __('Used memory', 'wp-internals');
            case 'Used plus free plus wasted bytes.':
                return __('Used plus free plus wasted bytes.', 'wp-internals');
            case 'Used versus total visible RAM.':
                return __('Used versus total visible RAM.', 'wp-internals');
            case 'User capability filter registered':
                return __('User capability filter registered', 'wp-internals');
            case 'Users with administrator role (aggregate)':
                return __('Users with administrator role (aggregate)', 'wp-internals');
            case 'Uses ICU to support locale-aware formatting, Unicode operations and internationalized text.':
                return __('Uses ICU to support locale-aware formatting, Unicode operations and internationalized text.', 'wp-internals');
            case 'Uses maximum execution time':
                return __('Uses maximum execution time', 'wp-internals');
            case 'Uses recently cached update metadata, not a new update request.':
                return __('Uses recently cached update metadata, not a new update request.', 'wp-internals');
            case 'Valid':
                return __('Valid', 'wp-internals');
            case 'Valid for five minutes.':
                return __('Valid for five minutes.', 'wp-internals');
            case 'Value':
                return __('Value', 'wp-internals');
            case 'Value reported by the information collector. No more specific explanation is available in this build.':
                return __('Value reported by the information collector. No more specific explanation is available in this build.', 'wp-internals');
            case 'Verification':
                return __('Verification', 'wp-internals');
            case 'Verified operation completed':
                return __('Verified operation completed', 'wp-internals');
            case 'Verify an unambiguous supported local root for one retained component identity. This is not attribution of runtime behavior or frontend performance.':
                return __('Verify an unambiguous supported local root for one retained component identity. This is not attribution of runtime behavior or frontend performance.', 'wp-internals');
            case 'Verify key website functions, administration, errors and performance before applying the tested change to production. Keep a rollback plan.':
                return __('Verify key website functions, administration, errors and performance before applying the tested change to production. Keep a rollback plan.', 'wp-internals');
            case 'Version':
                return __('Version', 'wp-internals');
            case 'Version of PHP executing this WordPress request, which can differ from the command-line PHP version.':
                return __('Version of PHP executing this WordPress request, which can differ from the command-line PHP version.', 'wp-internals');
            case 'Version of the GD image-processing library.':
                return __('Version of the GD image-processing library.', 'wp-internals');
            case 'Version of the PHP Imagick extension.':
                return __('Version of the PHP Imagick extension.', 'wp-internals');
            case 'Version of the Zend Engine that interprets and executes PHP code.':
                return __('Version of the Zend Engine that interprets and executes PHP code.', 'wp-internals');
            case 'Version of the cURL library reported by PHP, not the PHP extension version.':
                return __('Version of the cURL library reported by PHP, not the PHP extension version.', 'wp-internals');
            case 'Version of the client library used by PHP to communicate with the database.':
                return __('Version of the client library used by PHP to communicate with the database.', 'wp-internals');
            case 'Version of the underlying ImageMagick library.':
                return __('Version of the underlying ImageMagick library.', 'wp-internals');
            case 'Version-level advisory records grouped by shared CVE where possible; not a count of successful exploits.':
                return __('Version-level advisory records grouped by shared CVE where possible; not a count of successful exploits.', 'wp-internals');
            case 'Versions observed':
                return __('Versions observed', 'wp-internals');
            case 'Very frequent display requests may increase server load. Save preferences below.':
                return __('Very frequent display requests may increase server load. Save preferences below.', 'wp-internals');
            case 'Very short intervals may increase server load. A request must finish before the next refresh.':
                return __('Very short intervals may increase server load. A request must finish before the next refresh.', 'wp-internals');
            case 'View recorded history':
                return __('View recorded history', 'wp-internals');
            case 'Visible OS':
                return __('Visible OS', 'wp-internals');
            case 'Visible OS / cgroup':
                return __('Visible OS / cgroup', 'wp-internals');
            case 'Visible OS and optional cgroup, not inferred hosting plan.':
                return __('Visible OS and optional cgroup, not inferred hosting plan.', 'wp-internals');
            case 'Visible OS total minus available memory, or current cgroup usage and local limit; not an account memory allowance.':
                return __('Visible OS total minus available memory, or current cgroup usage and local limit; not an account memory allowance.', 'wp-internals');
            case 'Visible OS · 1 / 5 / 15 min':
                return __('Visible OS · 1 / 5 / 15 min', 'wp-internals');
            case 'Visible logical CPU count or local cgroup quota, not an account plan.':
                return __('Visible logical CPU count or local cgroup quota, not an account plan.', 'wp-internals');
            case 'Visible logical CPUs':
                return __('Visible logical CPUs', 'wp-internals');
            case 'Visible network namespace':
                return __('Visible network namespace', 'wp-internals');
            case 'Visible runtime':
                return __('Visible runtime', 'wp-internals');
            case 'Visible site core tables':
                return __('Visible site core tables', 'wp-internals');
            case 'Visible site core tables: %1$d of %2$d. Reported data and index size: %3$s, for tables with available estimates only. Missing or hidden metadata is not proof of missing tables. Review engine and collation differences before considering changes.':
                /* translators: %1$d is a numeric count or measurement; %2$d is a numeric count or measurement; %3$s is formatted text. */
                return __('Visible site core tables: %1$d of %2$d. Reported data and index size: %3$s, for tables with available estimates only. Missing or hidden metadata is not proof of missing tables. Review engine and collation differences before considering changes.', 'wp-internals');
            case 'Visited filesystem entries':
                return __('Visited filesystem entries', 'wp-internals');
            case 'Vulnerabilities':
                return __('Vulnerabilities', 'wp-internals');
            case 'WP Internals':
                return __('WP Internals', 'wp-internals');
            case 'WP Internals network activated':
                return __('WP Internals network activated', 'wp-internals');
            case 'WP memory limit':
                return __('WP memory limit', 'wp-internals');
            case 'WP-CLI context':
                return __('WP-CLI context', 'wp-internals');
            case 'WP-Cron context':
                return __('WP-Cron context', 'wp-internals');
            case 'WPVulnerability last usable':
                return __('WPVulnerability last usable', 'wp-internals');
            case 'Wait for the current browser request to finish.':
                return __('Wait for the current browser request to finish.', 'wp-internals');
            case 'Warning':
                return __('Warning', 'wp-internals');
            case 'Warnings and critical findings':
                return __('Warnings and critical findings', 'wp-internals');
            case 'Wasted bytes / total capacity':
                return __('Wasted bytes / total capacity', 'wp-internals');
            case 'Wasted bytes divided by total capacity.':
                return __('Wasted bytes divided by total capacity.', 'wp-internals');
            case 'Wasted memory':
                return __('Wasted memory', 'wp-internals');
            case 'Wasted share':
                return __('Wasted share', 'wp-internals');
            case 'Web runtime':
                return __('Web runtime', 'wp-internals');
            case 'Web server':
                return __('Web server', 'wp-internals');
            case 'Web server and runtime':
                return __('Web server and runtime', 'wp-internals');
            case 'Web server software reported to PHP for the current request.':
                return __('Web server software reported to PHP for the current request.', 'wp-internals');
            case 'Website':
                return __('Website', 'wp-internals');
            case 'Website declared by the parent theme author.':
                return __('Website declared by the parent theme author.', 'wp-internals');
            case 'Website declared by the theme author, not necessarily the product page.':
                return __('Website declared by the theme author, not necessarily the product page.', 'wp-internals');
            case 'When comparing changes, repeat the same inspection and check the affected site functionality. Use the existing database checks for transient, revision and table observations; maintenance remains separately authorized.':
                return __('When comparing changes, repeat the same inspection and check the affected site functionality. Use the existing database checks for transient, revision and table observations; maintenance remains separately authorized.', 'wp-internals');
            case 'When the cap is reached, the selected rows are not necessarily the complete dataset.':
                return __('When the cap is reached, the selected rows are not necessarily the complete dataset.', 'wp-internals');
            case 'Whether OPcache bytecode caching is configured to be enabled for this PHP runtime.':
                return __('Whether OPcache bytecode caching is configured to be enabled for this PHP runtime.', 'wp-internals');
            case 'Whether OPcache checks source-file modification times to detect changed scripts.':
                return __('Whether OPcache checks source-file modification times to detect changed scripts.', 'wp-internals');
            case 'Whether OPcache is configured for command-line PHP as well.':
                return __('Whether OPcache is configured for command-line PHP as well.', 'wp-internals');
            case 'Whether PHP accepts HTTP file uploads.':
                return __('Whether PHP accepts HTTP file uploads.', 'wp-internals');
            case 'Whether PHP accepts session identifiers only from cookies rather than other input sources.':
                return __('Whether PHP accepts session identifiers only from cookies rather than other input sources.', 'wp-internals');
            case 'Whether PHP exposes version-identifying information in applicable HTTP headers.':
                return __('Whether PHP exposes version-identifying information in applicable HTTP headers.', 'wp-internals');
            case 'Whether PHP formats displayed error messages with HTML markup.':
                return __('Whether PHP formats displayed error messages with HTML markup.', 'wp-internals');
            case 'Whether PHP is configured to log errors.':
                return __('Whether PHP is configured to log errors.', 'wp-internals');
            case 'Whether PHP is configured to propagate session identifiers in URLs.':
                return __('Whether PHP is configured to propagate session identifiers in URLs.', 'wp-internals');
            case 'Whether PHP permits URL-aware wrappers for include operations; available only on supporting versions.':
                return __('Whether PHP permits URL-aware wrappers for include operations; available only on supporting versions.', 'wp-internals');
            case 'Whether PHP refuses uninitialized session identifiers when supported by the handler.':
                return __('Whether PHP refuses uninitialized session identifiers when supported by the handler.', 'wp-internals');
            case 'Whether PHP session cookies are marked for transmission over secure connections.':
                return __('Whether PHP session cookies are marked for transmission over secure connections.', 'wp-internals');
            case 'Whether PHP session cookies are marked inaccessible to client-side scripts through ordinary cookie APIs.':
                return __('Whether PHP session cookies are marked inaccessible to client-side scripts through ordinary cookie APIs.', 'wp-internals');
            case 'Whether PHP was built with thread-safety support for compatible execution environments.':
                return __('Whether PHP was built with thread-safety support for compatible execution environments.', 'wp-internals');
            case 'Whether URL-aware stream wrappers can open supported remote resources.':
                return __('Whether URL-aware stream wrappers can open supported remote resources.', 'wp-internals');
            case 'Whether WordPress debug logging is configured; the log location and contents are not displayed.':
                return __('Whether WordPress debug logging is configured; the log location and contents are not displayed.', 'wp-internals');
            case 'Whether WordPress reports access to the PHP function for reading INI settings.':
                return __('Whether WordPress reports access to the PHP function for reading INI settings.', 'wp-internals');
            case 'Whether WordPress reports its installation directory writable by the current runtime.':
                return __('Whether WordPress reports its installation directory writable by the current runtime.', 'wp-internals');
            case 'Whether WordPress reports support for human-readable rewritten URLs.':
                return __('Whether WordPress reports support for human-readable rewritten URLs.', 'wp-internals');
            case 'Whether WordPress reports that an external object-cache implementation is in use, not a measured cache hit rate.':
                return __('Whether WordPress reports that an external object-cache implementation is in use, not a measured cache hit rate.', 'wp-internals');
            case 'Whether WordPress reports that the site uses HTTPS; this is not an independent certificate test.':
                return __('Whether WordPress reports that the site uses HTTPS; this is not an independent certificate test.', 'wp-internals');
            case 'Whether a directory-access restriction is configured. The restricted directory list is not displayed.':
                return __('Whether a directory-access restriction is configured. The restricted directory list is not displayed.', 'wp-internals');
            case 'Whether a physical robots.txt file is reported rather than solely the virtual WordPress response.':
                return __('Whether a physical robots.txt file is reported rather than solely the virtual WordPress response.', 'wp-internals');
            case 'Whether an explicit PHP disabled-functions list is configured. The list itself is not displayed.':
                return __('Whether an explicit PHP disabled-functions list is configured. The list itself is not displayed.', 'wp-internals');
            case 'Whether an explicit PHP error-log destination is configured. Its actual path is not displayed.':
                return __('Whether an explicit PHP error-log destination is configured. Its actual path is not displayed.', 'wp-internals');
            case 'Whether database instrumentation through Performance Schema is enabled.':
                return __('Whether database instrumentation through Performance Schema is enabled.', 'wp-internals');
            case 'Whether documentation comments are retained in cached scripts; some libraries depend on them.':
                return __('Whether documentation comments are retained in cached scripts; some libraries depend on them.', 'wp-internals');
            case 'Whether native information indicates extra rules in the Apache-style .htaccess file, when applicable.':
                return __('Whether native information indicates extra rules in the Apache-style .htaccess file, when applicable.', 'wp-internals');
            case 'Whether the PHP binary was compiled as a debugging build.':
                return __('Whether the PHP binary was compiled as a debugging build.', 'wp-internals');
            case 'Whether the WordPress fonts directory is writable by the current runtime.':
                return __('Whether the WordPress fonts directory is writable by the current runtime.', 'wp-internals');
            case 'Whether the content directory is writable by the current runtime.':
                return __('Whether the content directory is writable by the current runtime.', 'wp-internals');
            case 'Whether the conventional plugins directory is writable by the current runtime.':
                return __('Whether the conventional plugins directory is writable by the current runtime.', 'wp-internals');
            case 'Whether the global slow-query logging setting is enabled. No query text or log locations are collected.':
                return __('Whether the global slow-query logging setting is enabled. No query text or log locations are collected.', 'wp-internals');
            case 'Whether the must-use plugins directory is writable by the current runtime.':
                return __('Whether the must-use plugins directory is writable by the current runtime.', 'wp-internals');
            case 'Whether the native collector reports ImageMagick integration available.':
                return __('Whether the native collector reports ImageMagick integration available.', 'wp-internals');
            case 'Whether the native collector reports the Suhosin PHP hardening extension.':
                return __('Whether the native collector reports the Suhosin PHP hardening extension.', 'wp-internals');
            case 'Whether the themes directory is writable by the current runtime.':
                return __('Whether the themes directory is writable by the current runtime.', 'wp-internals');
            case 'Whether the uploads directory is writable by the current runtime.':
                return __('Whether the uploads directory is writable by the current runtime.', 'wp-internals');
            case 'Whether this installation manages a network of WordPress sites.':
                return __('Whether this installation manages a network of WordPress sites.', 'wp-internals');
            case 'Whether visitors may register accounts through WordPress.':
                return __('Whether visitors may register accounts through WordPress.', 'wp-internals');
            case 'Width of PHP integers on this build, not a measurement of installed RAM.':
                return __('Width of PHP integers on this build, not a measurement of installed RAM.', 'wp-internals');
            case 'With matching advisories':
                return __('With matching advisories', 'wp-internals');
            case 'WordPress':
                return __('WordPress', 'wp-internals');
            case 'WordPress Cron is best-effort. Low traffic or hosting restrictions may delay execution. Intervals use elapsed hours, not a fixed wall-clock time. No external requests, repairs or complete Deep scans are scheduled.':
                return __('WordPress Cron is best-effort. Low traffic or hosting restrictions may delay execution. Intervals use elapsed hours, not a fixed wall-clock time. No external requests, repairs or complete Deep scans are scheduled.', 'wp-internals');
            case 'WordPress admin files':
                return __('WordPress admin files', 'wp-internals');
            case 'WordPress administration memory limit':
                return __('WordPress administration memory limit', 'wp-internals');
            case 'WordPress cache setting enabled':
                return __('WordPress cache setting enabled', 'wp-internals');
            case 'WordPress can construct REST API URLs. This is not a connectivity test.':
                return __('WordPress can construct REST API URLs. This is not a connectivity test.', 'wp-internals');
            case 'WordPress classification translated into WP Internals terminology.':
                return __('WordPress classification translated into WP Internals terminology.', 'wp-internals');
            case 'WordPress constants':
                return __('WordPress constants', 'wp-internals');
            case 'WordPress constants, maintenance and caching':
                return __('WordPress constants, maintenance and caching', 'wp-internals');
            case 'WordPress database connection':
                return __('WordPress database connection', 'wp-internals');
            case 'WordPress debugging':
                return __('WordPress debugging', 'wp-internals');
            case 'WordPress development mode configured':
                return __('WordPress development mode configured', 'wp-internals');
            case 'WordPress directory':
                return __('WordPress directory', 'wp-internals');
            case 'WordPress file inventory':
                return __('WordPress file inventory', 'wp-internals');
            case 'WordPress file modifications permitted':
                return __('WordPress file modifications permitted', 'wp-internals');
            case 'WordPress filesystem':
                return __('WordPress filesystem', 'wp-internals');
            case 'WordPress includes':
                return __('WordPress includes', 'wp-internals');
            case 'WordPress installation':
                return __('WordPress installation', 'wp-internals');
            case 'WordPress may legitimately load its configuration file from the parent directory.':
                return __('WordPress may legitimately load its configuration file from the parent directory.', 'wp-internals');
            case 'WordPress memory limit':
                return __('WordPress memory limit', 'wp-internals');
            case 'WordPress object cache':
                return __('WordPress object cache', 'wp-internals');
            case 'WordPress readiness':
                return __('WordPress readiness', 'wp-internals');
            case 'WordPress reports an external cache integration, not connectivity.':
                return __('WordPress reports an external cache integration, not connectivity.', 'wp-internals');
            case 'WordPress request':
                return __('WordPress request', 'wp-internals');
            case 'WordPress requirements':
                return __('WordPress requirements', 'wp-internals');
            case 'WordPress root':
                return __('WordPress root', 'wp-internals');
            case 'WordPress root writable':
                return __('WordPress root writable', 'wp-internals');
            case 'WordPress running':
                return __('WordPress running', 'wp-internals');
            case 'WordPress storage breakdown':
                return __('WordPress storage breakdown', 'wp-internals');
            case 'WordPress version':
                return __('WordPress version', 'wp-internals');
            case 'WordPress visibility preference, not proof that search engines index this site.':
                return __('WordPress visibility preference, not proof that search engines index this site.', 'wp-internals');
            case 'WordPress.org connection':
                return __('WordPress.org connection', 'wp-internals');
            case 'WordPress.org update-service attempt':
                return __('WordPress.org update-service attempt', 'wp-internals');
            case 'World-writable paths':
                return __('World-writable paths', 'wp-internals');
            case 'Writable paths':
                return __('Writable paths', 'wp-internals');
            case 'Writable sampled paths':
                return __('Writable sampled paths', 'wp-internals');
            case 'Writes structured XML documents through a streaming interface.':
                return __('Writes structured XML documents through a streaming interface.', 'wp-internals');
            case 'XML-RPC enabled filter registered':
                return __('XML-RPC enabled filter registered', 'wp-internals');
            case 'XML-RPC filter':
                return __('XML-RPC filter', 'wp-internals');
            case 'Y-m-d H:i:s':
                return __('Y-m-d H:i:s', 'wp-internals');
            case 'Yes':
                return __('Yes', 'wp-internals');
            case 'Zero can disable this limit for some content types; host limits still apply.':
                return __('Zero can disable this limit for some content types; host limits still apply.', 'wp-internals');
            case 'Zero means PHP does not impose an execution-time limit here.':
                return __('Zero means PHP does not impose an execution-time limit here.', 'wp-internals');
            case 'Zero total means not configured, not an unknown measurement.':
                return __('Zero total means not configured, not an unknown measurement.', 'wp-internals');
            case 'cURL version':
                return __('cURL version', 'wp-internals');
            case 'cgroup v2 visible':
                return __('cgroup v2 visible', 'wp-internals');
            case 'cores (cgroup quota)':
                return __('cores (cgroup quota)', 'wp-internals');
            case 'files observed':
                return __('files observed', 'wp-internals');
            case 'panel disclosure':
                return __('panel disclosure', 'wp-internals');
            case 'panel related':
                return __('panel related', 'wp-internals');
            case 'panel stack':
                return __('panel stack', 'wp-internals');
            case 'rotate(-90 60 60)':
                return __('rotate(-90 60 60)', 'wp-internals');
            case 'visible logical CPUs':
                return __('visible logical CPUs', 'wp-internals');
            case 'zend opcache':
                return __('zend opcache', 'wp-internals');
            default:
                return $text;
        }
    }
}
