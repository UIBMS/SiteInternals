# Server Compatibility · v0.0.236

[Software PR #495](https://github.com/UIBMS/SiteInternals/pull/495) · [Merged source](https://github.com/UIBMS/SiteInternals/commit/be6c8338b4bd95480f57aab83544988fab29387e) · [Previous Web Server work](WSI-0.0.235.md)

## What changed

- Open Infrastructure → Web Server → Server Compatibility for the detailed report and manual Check capabilities action. The WordPress Security footer links to the same diagnostic. When Infrastructure is disabled, the shortcut uses the Security view.
- The Security page now shows the last available sample for directory listing, PHP execution in uploads and sensitive files beside each control. The separate recovery guide remains in place.
- Results use the existing five-minute, per-administrator transient. The report reader rechecks server family, site context and settings revision. A blocked sample alone does not establish which layer blocked it. Loading a view does not run a new probe.
- The changes are confined to administration views, scoped styles and version metadata. No changes to enforcement, storage schema, scheduled jobs or the 25 control definitions.

## Verification

The delivered ZIP contains 802 files. Seven files changed from v0.0.235. Their Git blob hashes match the software PR. SHA-256 of the delivered site-internals-0.0.236.zip is `575fabeb94cfe9229beda7cb22d066c3b541f1b398d728aadd0fa5e509196b30`.

Local PHP 8.2 syntax checks and ZIP integrity checks passed. PHP fixtures covered blocked and accessible samples, stale revisions, access restrictions and module fallback. Chromium compared the rendered controls and header geometry at 320, 390, 768 and 1280 pixels. These checks used simulated WordPress dependencies.

No CI, deployment, live host probes, full WPCS or Plugin Check run for this update. The owner-tested baseline remains [v0.0.233](SRV-0.0.233.md).

## Live acceptance pending

1. On an authorized WordPress installation, compare saved settings before and after the upgrade. Check both entry points, AJAX navigation, browser history and mobile layout.
2. Run the manual check only with host authorization. Confirm the three observations match the report, including warnings for accessible samples. Reload after five minutes and confirm expired results disappear.
3. Verify that disabled Security hides the diagnostic and disabled Infrastructure retains the Security shortcut. Check toggles and autosave on a disposable site.
4. Keep the outstanding [native server checks](WSI-0.0.235.md) open.
