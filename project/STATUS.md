# Current project status

Snapshot: 2026-12-17. Canonical on `main`. Verify live GitHub state before acting.

| Item | Last verified state |
|---|---|
| Product | WP Internals by UIBMS |
| Repository | [UIBMS/WPInternals](https://github.com/UIBMS/WPInternals) (public, verified repository metadata) |
| Approved decisions | 10/10; [principles](PRINCIPLES.md) |
| Original roadmap | DIA-00 through DIA-06 complete (7/12); [roadmap](ROADMAP.md) |
| Latest software batch | POL-08 — transparent administration canvas v0.0.54; validated and merged; deployment blocked at authentication |
| Main / demo branch plugin version | 0.0.54 / 0.0.54; identical product tree `cfed539a1fca5acbb7d7ccba31c2b423ecb2fb16` |
| Software PRs | [#150](https://github.com/UIBMS/WPInternals/pull/150) main merged; [#151](https://github.com/UIBMS/WPInternals/pull/151) demo merged |
| Applicable validation | [Main focused 2/2](https://github.com/UIBMS/WPInternals/actions/runs/50135245401), [pinned review](https://github.com/UIBMS/WPInternals/actions/runs/50135684299), [demo 8/8](https://github.com/UIBMS/WPInternals/actions/runs/50135703521) passed |
| Live demo | [btcy.eu](https://btcy.eu) — last verified active 0.0.53, [2026-12-12 11:46:45 UTC](https://github.com/UIBMS/WPInternals/actions/runs/48970135530); [0.0.54 deployment](https://github.com/UIBMS/WPInternals/actions/runs/50137034730) stopped at rejected password before installation |
| Latest software handover | [POL-08](handovers/POL-08-2026-12-17.md) — transparent wrapper; pinned deployment blocked |
| Current polish work | POL-08 merged, awaiting deployment and visual review; POL-07 Autoload Manager/optimization advisor remains separate and unimplemented |
| Next proposed original milestone | DIA-07 — Frontend Diagnostics; postponed during product polish |

## Working state

- POL-08 removes only the outer dashboard background and unused local background token; the native WordPress admin canvas shows through. Panel surfaces, scoped palette, layout and diagnostic code unchanged. POL-06 v0.0.53 refinement deployed before this batch; see its dated handover correction. No new diagnostic or maintenance operation authorized.

- POL-06 Database Maintenance & Optimization: eleven cleanup categories, four native table actions; authorized native single-site only. Five-minute user-bound single-use preview, at most eight targets per explicit execution, mandatory backup and confirmation, eligibility revalidation, advisory lock and bounded operation history. Table operations limited to known site tables up to 32 MiB estimated data/index size; MyISAM repair requires recent matching corruption evidence. No scheduled or automatic maintenance. Live initial GET verified; no maintenance preview or execution requested. See POL-06.

- POL-05 Database Task Manager: 14 selectable, explicitly started read-only metrics; at most three fixed reads per observation, at least ten seconds between requests; bounded in-document history, pause when hidden, stop/dispose on navigation. No new persistent collector; POL-05 itself adds no maintenance operations. Distinguishes WordPress connection latency from shared server counters; unknown/restricted values and invalid deltas are not zero. All six existing diagnostics retained. See POL-05.

- Native WordPress, scoped UIBMS/GEO-002 and authorized on-demand diagnostics; infrastructure monitoring remains scoped to its approved visible workspace. Existing database/PHP/Core, component, Infrastructure, Site Health and Findings capabilities retained.
- WPDI-11 Core/multisite acceptance, WPDI-07 opt-in scheduling/notifications, WPDI-08 historical diagnostics and Settings > Automation complete. UI-021 through UI-025 and POL-01–03 deployed; POL-04 validated/merged/deployed. Five clickable parents and four dropdowns with native fallback and two Findings entry points; success notices expire after five seconds, warnings remain. Six clickable Overview cards and compact versions bar use retained evidence and existing bounded PHP report; last permitted native observations retained only in current AJAX document, no extra background monitor. Owner screenshot after v0.0.49 installation showed Deep scan finished 8/8 stages, 56 saved steps, two unavailable stages; not a new assistant-initiated test.
- PHP Task Manager reads stored bounded aggregate observations and permitted native runtime status, automatically refreshing its visible display. Persistent PHP collection is separately site-opt-in; disabled at v0.0.48 initial deployment, saved rate verified unchanged during v0.0.49 through v0.0.52 replacements. Personal display interval and legacy preference preserved; seven PHP diagnostic checks retained. No raw request history, synthetic collection, scheduled collection or frontend assets. Selected observations use an isolated native database connection. See POL-03 for measurements and restrictions.
- Latest authenticated live verification: all three Automation profiles disabled, default intervals, email digest disabled; existing preferences/inbox controls unchanged. These are observed values, not required deployment defaults; preserve any existing owner-authorized settings.
- No new live database monitoring, PHP sampling, scans, maintenance actions, schedule enablement, email, public release or production changes authorized by this record.

## Open limitations

- POL-06 deliberately conservative: no multisite, arbitrary/plugin table operations, unknown taxonomy cleanup, external-cache transient removal, unbounded dependent cascades or InnoDB repair. User must independently create and verify backup and choose a quiet window. Native hooks/locks can affect related records or traffic; no universal transaction or disk-space recovery guarantee. Partial/unconfirmed outcomes require review, not automatic retry. Repair validation used a healthy disposable MyISAM table with synthetic corruption evidence; no damaged-table recovery or live mutation certified.

- POL-05 observes native MySQL/MariaDB aggregate counters only, subject to permissions and identifiable server scope; custom routing/drop-ins unsupported. No application query trace, persistent database history, host certification or live observation exercised during deployment. POL-06 bounded cleanup/table actions now implemented; autoload management and optimization advisor remain proposed POL-07 work.

- DIA-07 through DIA-11 remain; optimizer, safe remediation, report export and alpha certification are not complete. WPDI-06 deferred; no scope expansion without approval.
- POL-03 persistent collection supports a native single-site 64-bit candidate only; custom DB drop-ins/persistent connections unsupported; no history reset/delete UI. Disposable benchmarks are not real-host latency or resource certification. No live passive collection test authorized.
- Real-host wildcard DNS/domain mapping/multiple networks, restricted shared hosting, physical devices, assistive technology and production performance/security/release validation remain open. No universal certification. Existing measurement/sample/retention bounds and limitations are defined in the approved specifications and batch records, not inferred from old baseline summaries.
- CI artifacts have seven-day intermediate retention. Account-level branch protection and measured CI billing savings remain unverified. Public distribution, license, naming clearance and support claims remain unresolved.

## Next exact action

Owner must correct the existing btcy.eu deployment password secret through the GitHub Actions environment (never commit or transmit credentials). Re-run the exact failed deployment workflow after independent confirmation of the credential update; verify installation, activation, exact assets and preservation before marking POL-08 complete. Owner visual review follows. POL-07 remains separate and unimplemented. No live maintenance/scan/schedule/mail or public release authorized. Resume DIA-07 only after owner acceptance of product polish and approval of detailed scope.

## Record maintenance

[DOC-001 — consolidated documentation procedure](handovers/DOC-001-2026-12-05.md). Detailed earlier checkpoints are in [handovers](handovers/README.md) and the [frozen pre-cleanup archive](archive/README.md). Update this file only for a material current-state change; do not append deployment history. Main is canonical; the demo branch has no independent current-status record.
