# Current project status

Snapshot: 2026-12-18. Canonical on `main`. Verify live GitHub state before acting.

| Item | Last verified state |
|---|---|
| Product | Site Internals by UIBMS (previously WP Internals) |
| Repository | [UIBMS/WPInternals](https://github.com/UIBMS/WPInternals) (public, verified repository metadata) |
| Approved decisions | 10/10; [principles](PRINCIPLES.md) |
| Original roadmap | DIA-00 through DIA-07 complete (8/12); DIA-07 user functional review pending; [roadmap](ROADMAP.md) |
| Latest software batch | PC-11 — identity rebrand v0.0.65; source and demo promotion merged; live migration pending owner decision |
| Main / demo branch plugin version | 0.0.65 / 0.0.65; identical pinned product tree `1baac7175bf7b958e4c7546f93b12273a9336466` under site-internals |
| Software PRs | [#187](https://github.com/UIBMS/WPInternals/pull/187) main merged; [#188](https://github.com/UIBMS/WPInternals/pull/188) demo merged |
| Applicable validation | No routine CI; exact 89-file package tree reviewed, PHP packaging syntax and pinned ZIP/recovery integrity passed. Authenticated prior active version verified; live identity migration stopped before upload because existing passive PHP collection consent would be revoked. |
| Live demo | btcy.eu WP Internals v0.0.64 remains active; prior version and GET screens confirmed at 18:55:37 UTC via [run 50365330112](https://github.com/UIBMS/WPInternals/actions/runs/50365330112), attempt 2. v0.0.65 not installed or activated; no settings changed. Awaiting owner decision. |
| Latest software handover | [PC-11](handovers/PC-11-2026-12-18.md) — rebrand and guarded migration status |
| Current polish work | POL-08 accepted; POL-07 previously verified, owner returned to original roadmap |
| Next proposed original milestone | DIA-08 — WordPress Optimizer; complete PC-11 demo migration and fresh manual Plugin Check first; scope approval required |

## Working state

- PC-11: owner approved Site Internals by UIBMS, package slug and text domain `site-internals`, v0.0.65. Public directory search found no exact listing; slug reservation or trademark clearance unconfirmed. Keep existing admin URL, namespaces, persisted option/table/action/nonce keys and repository URL. Source and demo product trees identical; archive and PHP package syntax passed. Prior active v0.0.64 verified over authenticated native GET; migration stopped before upload because passive PHP sampling was enabled and native activation/deactivation revokes that grant. Await owner decision before changing sampling preference. No CI, active diagnostics, maintenance, new schedules or email.

- PC-10: latest owner-provided Plugin Check report for v0.0.63 records 0 errors and 4 warnings (one SQL replacement-count flag and three branding flags). Replaced the array argument with 29 explicit positional arguments to the same fixed read-only allowlisted query; existing count guard and security protections unchanged. No additional suppression or rename. Target after recheck: 0 errors, 3 retained branding warnings; not a fresh verified count. Live v0.0.64 Site Information AJAX refresh populated cards including database settings; no CI, maintenance, new scan, schedule or email initiated.

- PC-F01: owner reported Site Information Load information failure on v0.0.61 and reproduced on v0.0.62. PC-04 transform accidentally removed icon and cardHeader helpers and overwrote cardIcon. Restored exact mappings and escaped header; retained literal SVG switch. Broader source static review found no other unresolved method removals/calls, argument-count/format or missing include flags, no JS syntax errors. Exact live AJAX refresh returned populated snapshot and owner manually confirmed. No new maintenance, settings changes, schedule enablement, email or CI. Other operation paths require controlled verification.

- PC-09: user supplied v0.0.61 Plugin Check reports (46 errors, 18 warnings; down from 220/319). Corrected 44 i18n observations, reviewed 13 request-boundary flags with narrow explanations, 3 SQL/cache findings and added owner-confirmed WordPress 7.2 Tested up to. Three branding warnings retained, no rename or suppression; actual final count requires fresh scan. No security guard, permission or behavior removed. No routine CI, public release, or new live diagnostic actions.

- PC-07/08: owner-approved GPL-2.0-or-later in plugin header/readme and full license files; MIT CSS notice retained; WordPress-format readme and external service disclosure, prefix bootstrap global variables. All 539 original observations mapped across batches. Two WP name/slug flags reviewed against published guidance; no rename/suppression, directory acceptance pending. Fresh report reconciled in PC-09; Contributors still awaits verified account.

- PC-05/06: combined owner-approved remediation for the original i18n and filesystem/native API findings. Static gettext catalogue and translator comments, positional placeholders, native URL parsing/writability checks, bounded stream/socket exceptions with call-specific justifications. 33 changed product files. Fresh Plugin Check needed to verify residuals. PC-07/08 subsequently implemented; fresh residual verification pending.

- PC-04: 63 original EscapeOutput findings targeted across 10 admin source files with late native URL/attribute escaping, explicit fixed button/card attributes, and static literal icon markup with the same original shapes. No CSS, JS, permissions, routing or database changes; only additional version metadata. No new suppressions. Fresh Plugin Check needed to confirm residuals. PC-05/06 subsequently deployed.

- PC-02/03: combined owner-approved security/SQL remediation, 51 nonce warnings and 32 database findings reviewed against the original v0.0.56 report. Native POST-body nonce guard, earlier header checks, explicit view capabilities, prepared values/identifiers, fixed schema and report columns. Necessary statement-specific exceptions for direct fresh reads, explicit plugin-owned schema and isolated writer lifecycle. No blanket suppressions, schema migration, enabled collection or live actions. Fresh Plugin Check needed to reconcile residuals and validate counts. PC-04 and PC-05/06 subsequently implemented.

- PC-01: 122 missing unslashing and 122 unsanitized-input findings targeted across 19 existing source files with a shared native request-normalization boundary. Baseline 539 findings (220 errors / 319 warnings). No blanket suppression or change to existing nonce/capability checks. Fresh manual Plugin Check required to confirm actual counts; do not infer a 244-finding reduction. PC-02/03 followed in the combined batch; remaining batches per [scope](../docs/PC-01-scope.md).

- DIA-07: explicit same-origin anonymous homepage/published-page HTML inspection, 512 KiB body and 160 CSS/JS declaration bounds, markup ID/loading attributes, duplicate URLs and safe local file-size metadata; no external asset fetching, persistent report or dependency graph claim. No new public runtime path. Routine CI manual-only from DIA-07; exact source review, essential local checks, packaging and deployment verification retained.

- POL-07: explicit site-local 64-row indexed option metadata inspection, sorted by stored size inside each window, native autoload interpretation and recorded database advice. Individual Enable/Disable/Restore only on eligible native single-site configurations, no external cache writes. Five-minute user-bound single-use preview, backup/compatibility attestation, conditional flag-only change and unchanged payload verification, bounded 20-operation history and fresh guarded restore. No values displayed, automatic optimization, new frontend assets, monitoring or schedules.

- POL-08 removes only the outer dashboard background and unused local background token; the native WordPress admin canvas shows through. Panel surfaces, scoped palette, layout and diagnostic code unchanged. POL-06 v0.0.53 refinement deployed before this batch; see its dated handover correction. No new diagnostic or maintenance operation authorized.

- POL-06 Database Maintenance & Optimization: eleven cleanup categories, four native table actions; authorized native single-site only. Five-minute user-bound single-use preview, at most eight targets per explicit execution, mandatory backup and confirmation, eligibility revalidation, advisory lock and bounded operation history. Table operations limited to known site tables up to 32 MiB estimated data/index size; MyISAM repair requires recent matching corruption evidence. No scheduled or automatic maintenance. Live initial GET verified; no maintenance preview or execution requested. See POL-06.

- POL-05 Database Task Manager: 14 selectable, explicitly started read-only metrics; at most three fixed reads per observation, at least ten seconds between requests; bounded in-document history, pause when hidden, stop/dispose on navigation. No new persistent collector; POL-05 itself adds no maintenance operations. Distinguishes WordPress connection latency from shared server counters; unknown/restricted values and invalid deltas are not zero. All six existing diagnostics retained. See POL-05.

- Native WordPress, scoped UIBMS/GEO-002 and authorized on-demand diagnostics; infrastructure monitoring remains scoped to its approved visible workspace. Existing database/PHP/Core, component, Infrastructure, Site Health and Findings capabilities retained.
- WPDI-11 Core/multisite acceptance, WPDI-07 opt-in scheduling/notifications, WPDI-08 historical diagnostics and Settings > Automation complete. UI-021 through UI-025 and POL-01–03 deployed; POL-04 validated/merged/deployed. Five clickable parents and four dropdowns with native fallback and two Findings entry points; success notices expire after five seconds, warnings remain. Six clickable Overview cards and compact versions bar use retained evidence and existing bounded PHP report; last permitted native observations retained only in current AJAX document, no extra background monitor. Owner screenshot after v0.0.49 installation showed Deep scan finished 8/8 stages, 56 saved steps, two unavailable stages; not a new assistant-initiated test.
- PHP Task Manager reads stored bounded aggregate observations and permitted native runtime status, automatically refreshing its visible display. Persistent PHP collection is separately site-opt-in; disabled at v0.0.48 initial deployment, saved rate verified unchanged during v0.0.49 through v0.0.61 replacements. Personal display interval and legacy preference preserved; seven PHP diagnostic checks retained. No raw request history, synthetic collection, scheduled collection or frontend assets. Selected observations use an isolated native database connection. See POL-03 for measurements and restrictions.
- Latest authenticated live verification: all three Automation profiles disabled, default intervals, email digest disabled; existing preferences/inbox controls unchanged. These are observed values, not required deployment defaults; preserve any existing owner-authorized settings.
- No new live database monitoring, PHP sampling, scans, maintenance actions, schedule enablement, email, public release or production changes authorized by this record.

## Open limitations

- POL-07 is not a complete global inventory or payload total; names and size do not prove ownership or usage. Core/registered/sensitive or ambiguous options are protected; large enable candidates, multisite, external cache writes, custom routing and filtered autoload selection are excluded. Recovery retention is capped and requires matching unchanged option state and independently verified backup. No universal compatibility, performance gain or production recovery claim; no live inspection or mutation authorized.

- POL-06 deliberately conservative: no multisite, arbitrary/plugin table operations, unknown taxonomy cleanup, external-cache transient removal, unbounded dependent cascades or InnoDB repair. User must independently create and verify backup and choose a quiet window. Native hooks/locks can affect related records or traffic; no universal transaction or disk-space recovery guarantee. Partial/unconfirmed outcomes require review, not automatic retry. Repair validation used a healthy disposable MyISAM table with synthetic corruption evidence; no damaged-table recovery or live mutation certified.

- POL-05 observes native MySQL/MariaDB aggregate counters only, subject to permissions and identifiable server scope; custom routing/drop-ins unsupported. No application query trace, persistent database history, host certification or live observation exercised during deployment. POL-06 maintenance and POL-07 autoload review remain separate from database monitoring.

- DIA-08 through DIA-11 remain; optimizer, safe remediation, report export and alpha certification are not complete. WPDI-06 deferred; no scope expansion without approval.
- POL-03 persistent collection supports a native single-site 64-bit candidate only; custom DB drop-ins/persistent connections unsupported; no history reset/delete UI. Disposable benchmarks are not real-host latency or resource certification. No live passive collection test authorized.
- Real-host wildcard DNS/domain mapping/multiple networks, restricted shared hosting, physical devices, assistive technology and production performance/security/release validation remain open. No universal certification. Existing measurement/sample/retention bounds and limitations are defined in the approved specifications and batch records, not inferred from old baseline summaries.
- CI artifacts have seven-day intermediate retention. Account-level branch protection and measured CI billing savings remain unverified. GPL-2.0-or-later accepted; public release, naming clearance and support claims remain unresolved.

## Next exact action

Complete PC-11 guarded native identity migration after the owner decides how to handle the existing passive PHP collection consent. Require exclusive new activation, preserved visible controls and record history; do not activate both packages. Then fresh manual Plugin Check on v0.0.65 and owner functional review. Confirm WordPress.org contributor account, actual slug assignment and directory acceptance before submission. Propose DIA-08 after residual review. Before public release, align retained legacy test fixtures to the new package path and execute comprehensive manual release validation.

## Record maintenance

[DOC-001 — consolidated documentation procedure](handovers/DOC-001-2026-12-05.md). Detailed earlier checkpoints are in [handovers](handovers/README.md) and the [frozen pre-cleanup archive](archive/README.md). Update this file only for a material current-state change; do not append deployment history. Main is canonical; the demo branch has no independent current-status record.
