# UI-REDESIGN — Findings, Site Information & Settings (`v0.0.282`–`v0.0.287`)

- Started / last verified (UTC): 2027-01-01
- Batch state: Merged (live verification completed through `v0.0.286` on `btcy.eu`; owner approved merge of `v0.0.287`)
- Approved scope / owner decision reference: Owner approved interactive HTML mockups for Findings (`findings-page-v2-mockup.html`), Site Information (`site-information-redesign.html`), and Settings (`settings-page-redesign.html`), then requested live parity fixes, Modules confirmation drawer redesign, GitHub update, merge into `main`, and completion handover.
- Related permanent principles: UI-only presentation changes; zero modifications to diagnostic engines, security allowlists, POST handlers, nonces, capabilities, or field names; zero inline `<script>` inside `#wpi-dashboard`; strictly view-scoped CSS/JS.
- Repository / branch: `UIBMS/SiteInternals` · merged from stacked branches `batch/findings-redesign-282` → `batch/site-info-redesign-284` → `batch/settings-redesign-285` into `main`.

## Scope and work

All three admin screens were aligned with the UIBMS sharp-corner (`0px`) design language — transparent workspace directly on `#f0f0f1`, floating header + 6 KPI cards, crisp hairline dividers, unified `30px` controls, single SVG chevrons (`select::picker-icon { display: none !important; }`), and light-theme `#fafafa` evidence viewers:

1. **Findings & History (`v0.0.282`–`v0.0.283`)** — commits `4ee6a40`, `819be93`
   - Added `site-internals/src/Admin/class-findingsredesignview.php`, `site-internals/assets/css/findings-redesign.css`, `site-internals/assets/js/findings-page.js` (wired via `class-dashboard.php`, `class-screenroutes.php`, `class-screenassets.php`, `navigation.js`).
   - Kept diagnostics loaded on `wpi_tab=history` so KPI counts remain consistent across sub-tabs; added single-chevron select overrides, seamless full-row striping, smart default History comparison pair, unified `30px` toolbars, and mobile timeline column hiding.

2. **Site Information (`v0.0.284`)** — commit `3dcfabc`
   - Added `site-internals/src/Admin/class-siteinforedesignview.php`, `site-internals/assets/css/site-info-redesign.css`, `site-internals/assets/js/site-info-page.js` (wired via `class-dashboard.php`, `class-screenassets.php`, `navigation.js`).
   - Reuses `SiteInformation::collect()`, `SiteInformation::groups()`, and `InformationReference::describe()` directly with zero allowlist or collection changes.
   - Adds 6 stack KPI cards, global live search across all fields, compact 4-column PHP Extensions chip grid, seamless striping, deduplicated `Version` row, per-row `Copy`, and full-width `About this snapshot` footer.

3. **Settings (`v0.0.285`–`v0.0.287`)** — commits `9cf03b3`, `17940d6`, `40fd214`
   - Added `site-internals/assets/css/settings-redesign.css` and `site-internals/assets/js/settings-page.js`; updated `class-settings.php`, `class-infrastructuresettings.php`, `class-inspectorsettings.php`, `class-modulesettings.php`, `class-screenassets.php`, `navigation.js`, and `site-internals.php`.
   - `v0.0.285`: Floating `#f0f0f1` header, 6 live read-only KPI cards (`Settings::summary_metrics()` guarded with `try/catch` and `ModuleAccess`), single cohesive left rail across all 7 categories, toggle switches on native checkboxes, compact inline `HH:MM:SS` pickers, clean accordions, contextual single Save bar (hides shared bottom bar on `Data & privacy` / `Integrations`), and consistent yellow primary Save button hierarchy.
   - `v0.0.286` (live parity fixes from `btcy.eu` `v0.0.285` audit): Eliminated all 13 double chevrons (`select::picker-icon`), hid native number spinners on `HH:MM:SS` inputs (`50px` wide), widened rail to `272px` (aligned shared Save bar `margin-inline-start: 288px`), unified active `#f3f3f1` + `3px` yellow left border across radio and link tabs, fixed `Discovery` KPI ratio (`14 / 19` + interfaces sub-label), kept single active KPI bar on `Infrastructure`, clarified `Privacy` KPI wording (`Remove`/`Retain`), styled monochrome custom radio circles, right-aligned `Save privacy preferences`, and converted `Automation` forms to a 2-column grid with right-aligned toggles and Save buttons.
   - `v0.0.287` (`Modules` disable/enable confirmation UX): Pinned module row header on a single top `52px` line, turned `<details class="wpi-module-confirm">` into a full-width inline confirmation drawer, kept `<summary>` compact (`30px`, switches label between `Disable` and `Cancel` via capture-phase `toggle` listener), added solid `#b32d2e` `Confirm disable` button, highlighted cascading dependency warnings (`.wpi-module-dep-warn`), equalized `Disable`/`Enable` button heights (`30px`) and disabled/enabled row heights (`52px`), and styled `Module settings saved.` with a green success accent.

### Explicit exclusions
- No backend security/logic changes, no new capabilities, no changes to POST actions, nonces, or field names.
- `uibms.com` was not deployed or modified.
- `ACR-08` (RequestInput callers, action-specific nonces, and capability audit noted in [ACR-0.0.281.md](ACR-0.0.281.md)) remains pending and unaffected.

## Evidence

| Gate | Exact head / artifact / SHA-256 | Actual result |
|---|---|---|
| PHP 7.4 syntax (`php -l`) | All modified/new PHP files across `v0.0.282`–`v0.0.287` | Passed (`0` syntax errors) |
| JS syntax (`node --check`) | `findings-page.js`, `site-info-page.js`, `settings-page.js`, `navigation.js` | Passed (`0` syntax errors) |
| Live verification (`btcy.eu`) | `v0.0.284` (Site Info), `v0.0.285` (all 7 Settings categories), `v0.0.286` (Modules disable/re-enable cycle on `Full Site Report`, `17/17 → 16/17 → 17/17`) | HTTP `200`, `0` PHP warnings, `0` JS console errors; `v0.0.287` package built for owner deployment |
| Local LF-safe plugin package | `site-internals-0.0.287.zip` (`2,622,566` bytes) · SHA-256 `13F9254769133D23062CE91DE26178F74182EF1BE45A8E011764AF1E4DD0C45D` | Built via `git -c core.autocrlf=false archive` |
| Merge | `batch/settings-redesign-285` fast-forwarded into `main` | Merged and pushed to `origin/main` |

## Corrections and minor notes

- On `Site Information` (`v0.0.284`), the top-shell dropdown highlights `Overview` because `wpi_view=site_info` is not yet mapped into the sections dropdown active state (cosmetic, non-blocking).
- `ci/demo/__pycache__/` remains untracked locally and was excluded from all commits.
- During `v0.0.286` live testing of `Modules`, `Full Site Report` was temporarily disabled (`16 / 17`) and cleanly re-enabled (`17 / 17`) before finishing.

## Next exact action

1. Deploy `site-internals-0.0.287.zip` to `btcy.eu` to visually confirm the new `Modules` full-width confirmation drawer and green saved notice.
2. Resume planned `ACR-08` batch from [ACR-0.0.281.md](ACR-0.0.281.md) (request handling, nonce verification, and authorization audit across handlers).
3. Optional polish: map `wpi_view=site_info` in the top navigation dropdown active matcher.

## Safety and privacy

No credentials, tokens, private site data, or unredacted logs are stored in this handover. All Settings, Site Information, Findings, and Modules operations preserve existing WordPress capability and nonce enforcement.
