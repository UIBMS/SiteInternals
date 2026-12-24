# PCI-DESIGN — responsive Inspector polish

Date: 2026-12-24 UTC. Owner approved correcting the screenshot-reported visual issues without damaging existing code or behavior. Three separately scoped presentation passes combined into one software release.

## Changes

1. Responsive: preserve the native desktop table; at <=720px Plugins workspace width, stack category/severity/status, finding, evidence and file location within each native row. Explicit table/row/cell semantics preserve the original column relationships when styled as blocks. Compact two-column filters, wrapping pagination/export controls, separately sized modal title and action, plugin identity on its own row, preserved focus indicator, viewport-constrained and content-sized scroll log.
2. Visual: preserve UIBMS light and sharp-corner tokens; compact large grade, thinner meters, no meter for N/A, better metadata and saved-report/assessment action alignment. Structure Model 3.1 methodology as weights, deductions, grade scale and coverage/limitations. Weights read from the existing constant; all original caps and qualifications retained. No grade recalculation.
3. Activity: actual discovery/analysis transition from server phase/directory counters, time/message columns, real final evaluated-file and observed counts, saved assessment and full retained/downloadable report messages only when supported by the actual response. Partial/unavailable remain distinct; hide minimize hint on completion. Keep prior retry, progress, Escape/backdrop, minimize/reopen, completion and export contracts.

No engine/score/rules/session/storage/database/authorization/export/pagination logic changes. No change to Infrastructure, other diagnostics, native grade column or frontend assets. Storage failures require separate diagnosis; this release does not recover missing findings.

## Validation

- Local PHP 7.4.33 lint: PluginInspectionView, PluginQuality, Menu, main plugin bootstrap; JS syntax passed.
- Exact local PHP-rendered fixture with actual shipped UIBMS CSS, isolated responses and candidate JS in Chromium, viewport widths 320/390/600/1000/1280 px: responsive row stacking, no measured overflow at results/filter/paging/table/modal, N/A meter hidden, long plugin name separate from action, saved-report load and modal minimize/reopen without duplicate request, true stage and final totals, completion hint hidden, explicit close. Inspected local 390px/1280px full-page captures and 320px modal. Mock report/WordPress functions, not a real host or physical-device certification; dashicons not provided by fixture. Initial direct Chrome launcher failed, Playwright isolated Chromium succeeded. Existing Node modal proof extended to exercise full, partial and unavailable (all passed; no false report-saved claim), saved-report/signed pagination/authenticated JSONL proof passed. No routine CI, full Plugin Check, live scan or reset.
- Exact source review: [PR #393](https://github.com/UIBMS/SiteInternals/pull/393), candidate `2865a75cb1bd1d8e933675a95cd1e1e2e53be39f`, merged `6754feaf7ae090e0bbddcca65fdb91eac21d1be7`, product `6e5693164a9fafef982cd0933adcdf42f1fb729a`. Seven plugin files including 3 metadata/presentation version files and one isolated proof only; no scanner/storage/rating changes.
- Pinned demo promotion `bc4fc72af7cd72ba9596884f9056777ce36d9ea1`; [workflow 51533398252](https://github.com/UIBMS/SiteInternals/actions/runs/51533398252/job/159264849401). 

Package SHA256 `ad89ea3ffb7ffbd1e8d5716c96d66952501b691f15ae648457e755412c6376b9`; previous v0.0.124 recovery digest and exact Git archive verified. Deployment workflow succeeded, native in-place installation 07:13:18 UTC, final exact active 0.0.125 at 07:14:09 UTC. Read-only pre/post comparison retained saved rating timestamps, existing Security, Core, plugin asset paths, automation/notification and monitoring/display preferences. Inspector inline controls/filters/page sizes and 17/17 eligibility confirmed. No new inspection or reset.

## Next action

Owner refreshes and reviews the actual mobile Inspector on their device; checks saved report and modal when they choose to inspect. The original host-specific partial report I/O error is separate, not fixed by this presentation release; full live scan and reset acceptance remain pending. No new assistant-initiated live scan/reset. No public release authorized.
