# Proposed IIS batches · 31 December 2026

[Live evidence and scope](handovers/IIS-2026-12-31.md) · [Discovery](INF-DISCOVERY.md) · [Compatibility](INF-COMPATIBILITY.md)

**Proposed database checks.** Follow the [DBE-01–08 proposed database roadmap](DBE-ROADMAP.md) for INF-IIS. Record IIS, FastCGI and the actual WordPress database route independently. Keep MySQL and MariaDB controls. Windows or ASP.NET hosting alone provides no evidence of SQL Server. Treat historical SQL Server adapters as research only. Record denied metadata and working independent views under DBE-08 without changing IIS acceptance status.

IIS-01–03 implemented in [v0.0.256](handovers/IIS-0.0.256.md), pending live acceptance. IIS-04–07 implemented in [v0.0.257](handovers/IIS-0.0.257.md), pending live acceptance. These priorities describe the proposed sequence within INF-IIS. They leave the stable release and existing SRV and WSI commitments unchanged. Reproduce shared defects on Linux before attributing them to IIS.

## P0 · IIS-01 — Windows permissions

Core examined nine existing paths, one missing, zero unreadable. All nine appeared writable, group-writable and world-writable. Configuration other-read was Yes. No symlinks, ownership differences or unknown mode metadata reported. File modifications permitted.

Separate PHP process writability, mode metadata, effective NTFS ACLs and public HTTP access. Use trustworthy permitted evidence only. Without it show effective access as unverified, explain why and retain genuine warnings. Accept when mode bits alone cannot trigger a confirmed Windows exposure, restricted and missing paths remain distinct, and Unix permission checks still work. Never change permissions during diagnosis.

## P0 · IIS-02 — Saved and effective addresses

Native General Settings showed both WordPress and Site addresses using HTTP. Site Information showed HTTPS for home, application, admin and REST. Core correctly flagged that both saved addresses were not HTTPS despite matching protocols and hosts, valid structures and HTTPS admin. Default permalinks, search visibility enabled, no static front or assigned pages.

Label stored options, effective URLs, request transport and public TLS separately across Core, Site Information and reports. Explain legitimate proxy and runtime overrides. Verify HTTP-only, HTTPS-only, mixed, proxied and differing-host cases. A valid certificate must not erase a saved-address warning. Never rewrite URLs automatically.

## P0 · IIS-03 — Documentation packaging

Installed v0.0.255 showed only About under Settings. Main includes [#519](https://github.com/UIBMS/SiteInternals/pull/519). Compare the installed artifact, tag, build inputs, route registration and menu gating before assigning cause. Preserve the stable tag.

Verify the next ZIP on clean installation and upgrade. Require Documentation immediately above About, working direct and AJAX navigation, anchored help, keyboard-accessible accordions, mobile layout and UIBMS design tokens. Confirm settings survive upgrade.

## P1 · IIS-04 — FastCGI and resource displays

PHP-FPM Workers showed unavailable under IIS cgi-fcgi. Check for actual pool evidence independently of the SAPI. Suppress inapplicable FPM and Linux cgroup widgets and explain missing sources. Evaluate permitted IIS FastCGI, process and application pool readings including architecture, isolation, limits and recycling. Avoid privileged dependencies.

Require OPcache to explain what triggered High, separate wasted memory from occupancy and label uncertain shared scope. Show request count and window. Test IIS with restricted counters, Linux FPM and hosted WebAssembly. Retain accessible OPcache and filesystem readings when CPU is absent.

## P1 · IIS-05 — MariaDB Upgrade Advisor

PHP → Upgrade Advisor showed “MariaDB Not recorded” beside 10.11.20 and maintenance until 16 February 2028, including after database diagnostics and reopening PHP. Trace engine/version parsing, stored evidence and display mapping. Compare raw 10.11.20-MariaDB-log with the normalized version. Require consistent values before and after refresh across PHP, Database and reports. Test MySQL, MariaDB, stale and missing evidence. Withhold unsupported lifecycle conclusions.

## P1 · IIS-06 — Diagnostic labels and counts

Replace “Checked Not checked yet” with “Not checked yet”. Verify initial, working, success, failure and stale states including one timestamp after success. Remove duplicate unavailable labels. Clarify percentage denominators for options storage, local quick checks versus retained totals, deep stages versus saved steps, and transport availability versus detailed missing counts. Distinguish zero flagged plugins from verified coverage. Check transitions after AJAX settles and preserve meaningful zeroes.

## P1 · IIS-07 — Server enforcement and routing

Security reported automatic root rules unsupported for directory listing, PHP execution in uploads, sensitive files, and aliases for content, plugins, themes, media and core. Disabled controls and unchecked probes leave effective protection unknown.

Extend SRV-08 and WSI-06. Distinguish host-managed, inherited, plugin-owned, unsupported and unverified states. Assess IIS URL Rewrite, handler mappings and web.config ownership read-only. Verify page, missing CSS, root CSS and uploads CSS independently. Never infer static routing from a page response. Keep individual plugin aliases and original routes intact.

On separately authorized disposable hosts verify the three protections independently, validate temporary artifact cleanup on interruption, and check direct and proxy behavior. Any future managed rules require separate approval, isolation, rollback, recovery and preservation of unrelated configuration. Include W3C logs and HTTP 101 under WSI-14. No server edits in discovery.

## P2 · INF-VALID — Cross-host follow-up

Compare IIS, Wasmer and Linux using the [common checklist](INF-COMPATIBILITY.md#common-checklist). Capture first scan, restricted access, restored access, desktop/mobile navigation and frontend overhead. Recheck incomplete core advisory coverage, checksums, internal functionality and response headers separately from plugin defects. Record evidence per build. Passing a fallback leaves native support unverified.
