# Development roadmap — WP Internals

First public alpha target: 0.1.0; development begins at 0.0.1. Original DIA-00–11 sequence follows the ten approved decisions. Dependencies are implementation sequencing, not release dates. This file records scope/milestone state, never deployment history. For the current release and evidence, see [STATUS.md](STATUS.md).

| Batch | Deliverable | Acceptance focus | Milestone state |
|---|---|---|---|
| DIA-00 | Project foundation | Specification, roadmap, inert installable bootstrap, test/CI infrastructure, repository, review | [Completed](handovers/DIA-00-2026-12-02-04.md) |
| DIA-01 | Plugin foundation and administration | Conditional admin bootstrap, guided dashboard, scoped UIBMS CSS/GEO-002, localization and permissions | [Completed](handovers/DIA-01-2026-12-02-03.md) |
| DIA-02 | Universal diagnostic and storage engine | Contracts, status/evidence, dedicated prefixed tables, migrations, retention, access controls | [Completed](handovers/DIA-02-2026-12-02.md) |
| DIA-03 | WordPress Core Diagnostics | Reuse Site Health, bounded integrity/config/REST/cron checks, clear limitations | [Completed](handovers/DIA-03-2026-12-02.md) |
| DIA-04 | MySQL/MariaDB Diagnostics | Metadata, autoload size, options, transients, revisions; bounded SQL, prefix and privilege safety | [Completed](handovers/DIA-04-2026-12-03.md) |
| DIA-05 | PHP Diagnostics and Upgrade Advisor | PHP/DB/WP version lifecycle, compatibility and staged upgrade guidance | [Completed](handovers/DIA-05-consolidation-2026-12-04.md) |
| DIA-06 | Theme and plugin diagnostics | Bounded inventory, native update preferences and confirmed updates, grouped navigation, manual component advisories, safe attribution, responsive presentation and asynchronous administration | [Completed](handovers/DIA-06-completion-2026-12-05.md) |
| DIA-07 | Frontend diagnostics | Selected-page HTML/CSS/JS and dependencies, size and source scope; no global buffering | [Completed implementation and demo acceptance](handovers/DIA-07-2026-12-18.md); owner functional review pending |
| DIA-08 | WordPress Optimizer | Opt-in native hooks, conflict detection, individual reversible controls and comparison tests | Feature scope frozen — [DIA-08.10](handovers/DIA-08-10-2026-12-20.md) retains ten native Core controls; functional acceptance pending |
| DIA-09 | Safe remediation engine | Preview, permissions, authorization, safeguards, bounded execution, verify, audit | Not started |
| DIA-10 | Diagnostic reports | Plain-language explanations, technical evidence, export and recent results | [Implemented and demo page verified](handovers/DIA-10-2026-12-20.md); export interaction/functional acceptance pending |
| DIA-11 | Public alpha validation | Full applicable CI, staging tests on shared hosting and VPS, security review, performance evidence, ZIP, documentation | Not started |

Owner-approved sequencing (2026-12-20): implement DIA-10 before DIA-09. Reporting is one selectable Full Site Report page under Site Health only; no individual export actions on diagnostic pages. Temporary live observations are not retained by this batch.

## Owner-approved additions and refinements

These are not additional original DIA milestones. Completion evidence is in the linked records, not another deployment register.

| Work | Scope | Reference |
|---|---|---|
| INF-01 | Owner-approved infrastructure correctness batch: visible cgroup v2 ancestor limits and repair of three local fixtures. | [Implementation and deployment evidence](handovers/INF-01-2026-12-26.md); v0.0.142 deployed, restricted-host diagnostic acceptance pending. |
| INF-001–005 | Read-only native hosting/cache observability, available-first scoped evidence, configurable visible live monitoring, explicit bounded read-only cache connections | [Principles](PRINCIPLES.md), [INF-005](../docs/INF-005.md) |
| WPDI-01–05 | Lightweight core advisories, bounded filesystem changes/permissions, security/privileges, Cron observation and explicit local function tests | [DIA-05 consolidation](handovers/DIA-05-consolidation-2026-12-04.md), [Core final acceptance](handovers/CORE-final-acceptance-2026-12-04.md) |
| WPDI-11 | Focused Core/multisite integration and acceptance | [Handover](handovers/WPDI-11-2026-12-04.md) |
| WPDI-07 | Universal local opt-in schedules/notifications; independently authorized digest | [Scope](../docs/WPDI-07-scope.md), [handover](handovers/WPDI-07-2026-12-04.md) |
| WPDI-08 | Bounded comparable history/change detection; no new collection | [Scope](../docs/WPDI-08-scope.md), [handover](handovers/WPDI-08-2026-12-04.md) |
| Settings | Automation relocated to Settings, legacy routes and preferences preserved | [Handover](handovers/SETTINGS-automation-2026-12-04.md) |
| DIA-06 refinement | Native maintenance and explicit plugin/theme vulnerability intelligence | [Scope](../docs/DIA-06-refinement.md), [handover](handovers/DIA-06-refinement-2026-12-05.md) |
| UI-015–025 | Readable summary/evidence, scoped geometry, available-first presentation, responsive native semantics, asynchronous navigation and compact grouped administration | [Handover index](handovers/README.md), [UI-025](../docs/UI-025-component-disclosures.md) |
| PM — WordPress Plugins management | Dedicated native installed-plugin management under WordPress, Security-style accordion and switches, explicit guarded maintenance, individual bounded public-plugin advisory checks with status pills, references and local check integrity; grouped native update checks and opt-in per-plugin public static asset aliases; inline Plugin Inspector entry with conditional isolated-worker eligibility | [Handover](handovers/PM-ASSET-PATH-2026-12-21.md); v0.0.97 source merged, deployment acceptance recorded in STATUS; action and visual acceptance pending |
| PCI — Plugin Inspector | Explicit progressive native PHP inspection, hardened bundled WPCS/Plugin Check upstream engine (`TREE_FILE_COUNT = 592`), cosmetic-only checks excluded; six-category **Model 4.1** scoring with KLOC size normalization, per-rule diminishing returns, 50% documented `phpcs:ignore` review relief, universal PHP security/compat checks for vendor dirs (unweighted **Third-party libraries** accordion), `critical_review` cap at 59 (E), plain-language `FindingExplanation`, `phpcs:ignore` developer notes & rule codes tucked inside `Original scanner evidence`, and full-width `Scan scope & limits`. Static marks are provisional, not public certification. Persist grade/coverage summaries; detailed findings use bounded private JSONL files, paginated viewing and CSV/JSON/Markdown/HTML exports. | [HANDOVER-0.0.145–0.0.173](handovers/HANDOVER-0.0.145-0.0.173-2026-12-27.md); [PCI-RESOURCES-01](handovers/PCI-RESOURCES-01-2026-12-26.md); Full Site Report integration and public-score calibration remain separate. |
| UIBMS Admin Redesign Series (`v0.0.150`–`v0.0.172`) | Consistent UIBMS-token redesign across **Plugins** (5-tab workspace, tab persistence, advisory feedback), **WordPress Security** (transparent canvas, closed-by-default accordions), and **Core Optimization** (chip + checkbox scope picker), separated 6-card KPI headers, centered **Option D Brand Pulse** AJAX loader, compact header buttons, and `390×844` mobile parity. | [HANDOVER-0.0.145–0.0.173](handovers/HANDOVER-0.0.145-0.0.173-2026-12-27.md); minor follow-ups (double-chevron `<select>`, hydrated syntax label) documented. |
| CFG — Hard-coded behavior and configuration cleanup | Sequential owner-approved recurring batches: move meaningful optional preferences into existing Settings, consolidate defaults and validation, preserve protocol/security/safety constants and prior behavior. | [CFG-01 and ordered backlog](handovers/CFG-01-2026-12-22.md). [CFG-06](handovers/CFG-06-2026-12-26.md) merged in v0.0.141. Recurring cleanup stopped by owner; CFG-07 and CFG-08 remain deferred unless explicitly restarted. Demo promotion requires separate approval. |
| HC — Hardcoded values audit | [Findings and six-batch roadmap](handovers/HC-2026-12-30.md) covering configuration, monitoring, login policy, retention, hosting and final review. | [HC-01 complete in v0.0.249](handovers/HC-01-0.0.249.md). [HC-02 through HC-06 implemented in v0.0.251](handovers/HC-02-06-0.0.251.md). Existing CFG deferrals remain in force. |
| SD — WordPress Security essentials | One native hardening page, guarded login protection, native guarded static aliases and filesystem restrictions on compatible hosts, report integration | [Handover](handovers/SD-custom-paths-2026-12-20.md); generic login switch verified, alias enforcement and restoration unresolved |
| POL-07 | Bounded site-local option metadata inspection, evidence-based database advice and individual reversible autoload flag changes with preview, confirmation, validation and recovery | [Handover](handovers/POL-07-2026-12-17.md) |

Approved deployment behavior: preserve existing authorized Automation during in-place replacement; new installations opt in. See [CI policy](CI-POLICY.md). UI-025 replaces the Design C multi-column inventory layout for Plugins and Themes only, preserving other report layouts. See [scope](../docs/UI-025-component-disclosures.md). No new diagnostics or repair approval implied.

## Product polish before DIA-07

The owner directed review and polishing of existing functionality before adding new feature categories. Start with PHP. [POL-01](handovers/POL-01-2026-12-05.md) records the approved Option A unified dashboard and exact visual reference. The performance sampling implementation is functional work, not a presentation-only exemption; existing product requirements and all applicable validation gates remain in force. No new active live tests are authorized by design selection. Owner approved return to original roadmap and DIA-07 on 2026-12-18. Original milestone count is 8/12.

## Plugin Check remediation before DIA-08

Owner directed that the 2026-12-18 Plugin Check findings be addressed in several batches. Baseline: 539 findings (220 errors, 319 warnings). PC-01–08 are corrective work, not new DIA milestones. PC-01 input normalization targets 244 findings; actual counts require fresh Plugin Check. See [PC-01 scope](../docs/PC-01-scope.md) and [handover](handovers/PC-01-2026-12-18.md). PC-02 nonce/capabilities and PC-03 SQL/connection safety combined at owner request, implemented in v0.0.58; see [handover](handovers/PC-02-03-2026-12-18.md). PC-04 output escaping implemented v0.0.59; see [handover](handovers/PC-04-2026-12-18.md). Fresh manual Plugin Check needed; next PC-05 internationalization; PC-06 filesystem/native APIs; PC-07 metadata/licensing (owner choice); PC-08 residual scanner review and verification. Routine CI remains manual-only; no active live diagnostic or mutation authorized.

## DIA-08 approved first implementation

Owner chose Option D and approved CO-08, CO-09, CO-10, CO-12, CO-13, CO-14, CO-15, CO-16 and CO-18 only. The first implementation adds WordPress > Core Optimization with nine native-style switches, defaults off and individual reversal. Restrict changes to one reviewed published page, exact resources, native hooks and explicit save; no automatic enable, deletion, global buffering, or speculative enabling. Conditional controls were reserved for later owner selection in that batch. Manual active validation and compatibility/performance evidence remain open; see [DIA-08.01](handovers/DIA-08-01-2026-12-20.md). Original milestone count remains 8/12.

## DIA-08.03 approved optimizer expansion

Owner approved the Option D Core settings and separate JavaScript, CSS, Resource Optimization and Asset Manager areas, including guarded advanced operations. v0.0.75 implements 26 individual controls: ten Core, four JavaScript, one CSS, nine Resource, and two Asset Manager. The 17 new controls default off. Advanced scope is deliberately limited to native defer/async/footer loading, existing same-package minified variants, and exact individual eligible leaf asset unloading; custom minification, interaction-delayed execution and unrestricted unloading are not implemented. Native revision retention is an explicit exception to full data reversibility, requiring a separate backup and data-loss acknowledgement. Disabling restores the plugin's behavior, not already pruned revisions. Active compatibility, performance and interaction evidence remain open. See [DIA-08.03](handovers/DIA-08-03-2026-12-20.md). Original milestone count remains 8/12.

## DIA-08.10 — owner-approved Core-only scope (2026-12-20)

Supersedes DIA-08.01/03 for retained optimization scope: ten opt-in native Core controls only. Retire JavaScript, CSS, Resource Optimization and Asset Manager as mutation engines and interfaces. Keep read-only frontend asset diagnostics and recommendations; the plugin is an intelligence and diagnostics product, not a general asset optimizer. Retain all other diagnostic and maintenance milestones. No CI tests; explicit release validation remains required. Original milestone count is 8/12.

## MOD — administrator-controlled modularity (owner requirement, 2026-12-21)

Extend DEC-04 / ENG-003 with explicit admin-level activation and deactivation of functional modules in the single installable plugin. Prioritize this foundation before commercial editions, entitlements and license-server work. This is a roadmap requirement, not an implementation or release authorization. Retain the original DIA milestones and outstanding acceptance/safety blockers.

Proposed batch sequence (detailed scope and module boundaries to be reviewed before implementation):

| Batch | Deliverable | Acceptance focus |
|---|---|---|
| MOD-01 | Read-only inventory completed for v0.0.198 | Map every existing feature, route, endpoint, hook, schedule, storage dependency and persistent side effect; identify always-on core services and safe transitions. |
| MOD-02 | [MOD-02](handovers/MOD-02-2026-12-28.md) registry and persisted state merged in v0.0.199, observation only | Stable IDs, explicit dependencies, local administrator permissions, compatibility/multisite scope and independent module state; no cloud dependency. |
| MOD-03 | Admin module manager | Proposed Settings > Modules; enable/disable available modules individually, consistent existing AJAX navigation, confirmation for consequential transitions, clear state and dependency feedback. |
| MOD-04 | Runtime enforcement | Disabled modules hide their navigation and do not load module-specific assets or register/execute diagnostic, mutation, scheduled, monitoring or frontend work; reject direct routes/actions, AJAX, CLI and job invocation server-side as applicable. Shared core services remain available. |
| MOD-05 | Safe module lifecycle | Suspend owned schedules and in-flight work safely, preserve configuration/history, handle dependencies and reversible security/optimization cleanup without lockout or unintentional site changes; fail safely if cleanup cannot be verified. Reactivation must not silently run scans, send mail, re-enable restricted schedules or reapply risky policies. Explain any irreversible prior changes. |
| MOD-06 | Migration and acceptance | Preserve behavior and existing authorized settings on upgrade; opt-in runtime behavior for new installations. Verify permissions, dependencies, direct access, activation/deactivation, native lifecycle, disabled-module overhead and ordinary shared hosting compatibility. Preserve existing compatibility identifiers. |
| MOD-07 | Future edition entitlements | Separate commercial access eligibility from administrator activation; only entitled, installed and enabled modules may execute. Edition allocation and packaging require separate owner approval. |
| MOD-08 | Future licensing integration | License lifecycle, activation limits, pricing and billing; separate approval, local-first operation and no blocking frontend network calls. |

Candidate admin groups (not individually approved): Site Information, Server Information, WordPress Diagnostics, PHP Diagnostics, Database Diagnostics, Component Intelligence, Frontend Diagnostics, Basic Optimization, Database Optimization, WordPress Hardening, Performance Monitoring, Historical Intelligence, Automation and Full Site Reporting. Inventory existing features separately from proposed capabilities; do not infer implementation from this list. Automation must only target available enabled modules, and reports must respect available/authorized evidence. Registry, shared diagnostic engine, storage, permissions and administration remain core services where needed.

No additional feature scope, code changes, new live scans, settings changes, mail, CI dispatch, deployment or commercial release authorized by this roadmap update. Detailed implementation requires separate scope approval; the existing DIA-08/DIA-10 acceptance and security alias blocker remain open.

## SRV server compatibility

Owner requirement, 29 December 2026. Start SRV-01 from [v0.0.215](https://github.com/UIBMS/SiteInternals/commit/ccceb6674a9730829115fc583b7dca6a9f62af61). **Apache, LiteSpeed Web Server (Enterprise) and Nginx each require full support.** OpenLiteSpeed, Angie, Microsoft IIS and Lighttpd are secondary compatibility targets. Track OpenLiteSpeed separately from LiteSpeed Enterprise.

### Acceptance for each mandatory server

- Provide the same existing controls with automatic detection and zero manual configuration. Customers must never have to edit server files, install a helper, configure credentials, use SSH, reload the server or contact a host to complete setup.
- Verify all three Files & Directories protections independently. Prevent directory listing, prevent PHP execution in uploads and protect sensitive files. Distinguish existing host protection from rules owned by Site Internals.
- Verify all five URL customization controls for WordPress content, plugins, themes, media uploads and core assets, plus individual plugin paths. Preserve original URLs, stored content, media, administration and executable routes. Enable only verified static mappings.
- Preserve authorization, settings, module ownership, automatic verification and rollback. Confirm activation, failed activation, disable, recovery, upgrade and deactivation on each server. Leave unrelated configuration intact. Keep idle frontend requests free of added detection, probes and database work.
- Test direct and proxied installations. A server name or WordPress permalink support alone cannot establish enforcement. Record inconclusive results honestly and leave unsupported controls inactive. Missing evidence, partial support or a manual workaround keeps the relevant milestone open.

### Work sequence

| Milestone | Deliverable |
| --- | --- |
| SRV-01 | Detect the server reported to PHP in a shared read-only component. Show a safe name in the existing Security view. Handle missing, mixed and ambiguous evidence. Preserve current rule and URL behavior. |
| SRV-02 | Determine individual capabilities independently of server identity, including host-managed protections and request routing. |
| SRV-03 | Share integration contracts for verification, ownership, failure and restoration across servers. |
| SRV-04 | Preserve Apache and LiteSpeed Web Server behavior and verify each against the mandatory criteria. |
| SRV-05 | Support automatic URL customization for all five asset groups and individual plugins. Verify static delivery and original URLs. |
| SRV-06 | Implement Nginx support and assess Angie separately. Verify which requests reach WordPress and which require enforcement by the host. |
| SRV-07 | Validate OpenLiteSpeed separately, including rule activation timing. |
| SRV-08 | Integrate Microsoft IIS where supported and verify configuration ownership. |
| SRV-09 | Integrate Lighttpd where supported and verify routing behavior. |
| SRV-10 | Verify the three Files & Directories protections across supported environments. |
| SRV-11 | Validate automatic verification, rollback, recovery and lifecycle cleanup under failures. |
| SRV-12 | Record per-server functional, compatibility and performance results. Require all mandatory criteria on each primary server before declaring full support. |

The initial implementation covers detection only. The remaining milestones describe planned work. No live changes, public release or expansion of server privileges is implied.

## WSI — Native web server intelligence (roadmap addition, 2026-12-29)

Expand the existing Infrastructure workspace with dedicated web server diagnostics; do not introduce a separate plugin or duplicate the current SRV security controls. The owner requested this workstream be added to the roadmap. Plan it before public alpha, after the current SRV compatibility work; individual implementation scopes and release timing remain subject to review.

Baseline (v0.0.226): the [Infrastructure collector](../site-internals/src/Diagnostics/class-infrastructure.php) already samples visible OS/cgroup CPU, memory, swap, storage, I/O, network counters and cache metrics; its [administration workspace](../site-internals/src/Admin/class-infrastructure.php) provides session-only trends. [Server detection](../site-internals/src/Support/class-serverdetection.php) identifies reported web server families, and [server capabilities](../site-internals/src/Security/class-servercapabilities.php) observes routing and protection evidence. Server-specific performance/status adapters are not present in the reviewed infrastructure engine. WSI adds that missing layer, not a replacement for existing OS metrics.

| Batch | Deliverable |
|---|---|
| WSI-01 | Read-only inventory of existing server, PHP, cache, frontend and security diagnostics; identify duplication, scope and permitted sources. |
| WSI-02 | Shared capability and measurement contracts: automatic detection, optional available status sources, timestamps, scope, unavailable/restricted states, bounded read-only adapters. |
| WSI-03 | Apache monitoring via already available mod_status: requests, throughput, uptime, worker utilization and aggregate traffic where reported. |
| WSI-04 | Nginx monitoring via already available stub_status; active/reading/writing/waiting connections, request counters and sampled request rates. Assess Nginx Plus separately. |
| WSI-05 | LiteSpeed Enterprise native statistics: permitted aggregate connections, requests, worker/process and cache evidence where available. |
| WSI-06 | Assess OpenLiteSpeed separately; capability-driven adapters for Angie, IIS and Lighttpd only where supported. |
| WSI-07 | HTTP protocol diagnostics: HTTP/1.1, HTTP/2, HTTP/3/QUIC, ALPN and Alt-Svc; distinguish negotiated, advertised and unverified capabilities. |
| WSI-08 | TLS and certificate diagnostics: observed protocol, certificate validity/expiry and chain validation where supported. |
| WSI-09 | Bounded site HTTP/network timing: DNS, connection, TLS handshake, TTFB, redirects, compression and response headers; distinguish origin from public edge. |
| WSI-10 | Server cache intelligence: Apache mod_cache, Nginx FastCGI cache, LiteSpeed Cache and Varnish detection, observed HIT/MISS and accessible aggregate statistics; distinguish WordPress, origin and edge caches. |
| WSI-11 | Accessible server error-log intelligence: bounded read-only collection, severity/status grouping, upstream/timeouts and redaction; never expose other tenants' information. |
| WSI-12 | Historical server performance: reuse current session monitoring and assess optional retained/scheduled observations with explicit consent and retention; no default background collection. |
| WSI-13 | Cross-layer correlation of server, PHP-FPM, database, cache and WordPress evidence; report correlations without claiming unsupported causation. Assess PHP-FPM status metrics where already available. |
| WSI-14 | Shared-host and VPS acceptance, permission/failure tests, direct/proxied scope, module lifecycle, PHP 7.4 and supported modern PHP compatibility, performance and first-party WPCS/Plugin Check review. |

Acceptance and constraints:

- Apache, Nginx and LiteSpeed Enterprise are primary; secondary servers are conditional on evidence. Do not equate server identity with available metrics. Never confuse host-wide, account-wide, container, PHP worker and site-specific data.
- Prefer existing native PHP/WordPress APIs and explicitly authorized read-only existing sources. No editing global server configuration, enabling status endpoints, exposing private status pages, installing agents, SSH/root, shell commands, broad port scans or bypassing hosting restrictions. Missing sources are unavailable, not zero or healthy.
- Reuse the existing Infrastructure UI, UIBMS design tokens, AJAX, settings, module registry, evidence model and monitoring budgets. No added frontend assets, diagnostic queries, blocking network requests or continuous scans in default mode; fast compute-only sampling remains separate.
- Protect endpoint access and credentials, constrain network destinations, response size, time and frequency, redact sensitive log content and avoid collecting unrelated tenant data. Preserve existing module lifecycle and local-first privacy safeguards.
- Native on-demand diagnostics are candidate Free functionality; advanced retained monitoring, incident correlation and authenticated third-party service connections are candidate Pro scope. Exact edition boundaries and pricing remain subject to owner approval.
- This is a roadmap-only addition. No implementation, new live probes, automatic CI, deployment, or public release is authorized by this entry.

## Proposed infrastructure discovery and host validation (2026-12-31)

Owner review pending. These labels group proposed work across existing INF, SRV, MOD and WSI milestones. Mandatory server coverage and DEC-09 remain unchanged.

- [Discovery and adaptive displays](INF-DISCOVERY.md) ships INF-CAP, INF-SCAN and INF-UI in [v0.0.258](handovers/INF-0.0.258.md). [INF-ADAPT](handovers/INF-0.0.259.md) extends the profile across admin views in v0.0.259. Host validation remains open.
- [Platform studies and test matrix](INF-COMPATIBILITY.md) tracks [v0.0.260 compatibility work](handovers/INF-0.0.260.md) for INF-WASM, INF-IIS, INF-BSD, INF-SQLITE and INF-COMPAT. Live audits and INF-VALID remain open.
- [DBE-01–08 proposed database roadmap](DBE-ROADMAP.md) connects engine and adapter detection, capability discovery, vendor studies, adaptive safeguards and cross-engine validation to INF-CAP through INF-VALID. No implementation approval or release assignment.
- [IIS-01–07 implemented, host acceptance pending](IIS-ROADMAP.md) track [partial native IIS evidence](handovers/IIS-2026-12-31.md) and cross-host follow-up.

## Commercial editions and product expansion (proposal, owner review pending — 2026-12-28)

This planning section captures a proposed product direction; it is not an approved edition definition, pricing decision, implementation scope, WordPress.org submission, or release authorization. It extends MOD-01–08. MOD-01 inventoried v0.0.198. [MOD-02](handovers/MOD-02-2026-12-28.md) shipped in observation mode on main. [MOD-04A](handovers/MOD-04A-2026-12-28.md) admin enforcement merged in 0.0.200. [MOD-04B](handovers/MOD-04B-2026-12-28.md) runtime enforcement merged in 0.0.201. Lifecycle work remains before MOD-03 switches. Do not remove or restrict functionality in the existing development build based on this proposal.

### Product principle

Proposed distinction: **Free provides useful on-demand understanding; Pro adds ongoing monitoring, automation, maintenance workflows, operational history and professional delivery.** Manual diagnostic evidence and essential security findings should remain useful in Free. Pricing, exact packaging, existing-feature allocation and customer entitlements need owner approval after the inventory and distribution review.

### Candidate edition allocation

| Capability | Candidate Free | Candidate Pro | Status / guardrail |
|---|---|---|---|
| Overview, site information, WordPress/core, PHP, database and infrastructure diagnostics | On-demand diagnostics and current evidence | Same engines, plus ongoing monitoring/alerts where added | Existing functions must be mapped and verified by MOD-01; avoid withholding basic diagnostic evidence. |
| Plugin inventory and Plugin Inspector | Manual inspection, findings, explanations and available exports | Automated batch/history/comparison workflows if added | Inspector is a proposed Free differentiator; scoring must never be sold or influenced. |
| Frontend Analyzer | Manual page/asset analysis | Batch, trend and regression monitoring if implemented | Existing analyzer is primarily static; don't present it as browser-measured Core Web Vitals. |
| WordPress security | Security configuration information and selected essential opt-in protections | Advanced activity/history and administration workflows if implemented | Never make a subscription lapse disable a protection already enabled by the site owner. Confirm technical boundaries and WordPress.org distribution fit. |
| Optimization and database maintenance | Basic diagnostics and clearly documented low-risk controls, after inventory | Advanced maintenance workflows, automation and richer history, subject to safety review | Do not move destructive operations behind payment or remove safeguards. |
| Reports and automation | Latest/local evidence and basic exports already available | Full scheduled reporting, client-ready/white-label outputs and notification workflows | Feature behavior and existing settings/storage must be inventoried; retain privacy and opt-in requirements. |
| Licensing, updates and support | Free package updates through its chosen distribution channel | Pro package updates/support and separately defined site allowances | Separate licensing and entitlement from module activation. No mandatory runtime cloud dependency or frontend network request. |

This table identifies candidate boundaries only. In particular, map the exact present-day product paths, dependencies and stored settings before deciding whether a feature belongs in either package.

### Proposed commercial work sequence

| Proposed batch | Outcome | Main review/acceptance question |
|---|---|---|
| COM-PRO-01 / MOD-01 | Read-only inventory of modules, code ownership, routes/actions, hooks, schedules, storage, data lifecycle and dependencies | Which current features can be packaged separately without duplication or behavior changes? |
| COM-PRO-02 / MOD-02–04 | Review and implement a shared module registry, explicit dependency model and server-side inactive-module enforcement | Can Free and Pro share stable module contracts while disabling unwanted work and denying direct access safely? |
| COM-PRO-03 / MOD-05–06 | Safe lifecycle, upgrade/migration plan and separate Free/Pro package generation | Are existing sites/settings preserved, and can either package install/update independently on supported shared hosting? |
| COM-PRO-04 / MOD-07–08 | Commercial entitlement and licensing/update design | What can continue locally when licensing is unreachable or a renewal expires? No runtime licensing service is assumed. |
| COM-PRO-05 | Professional reports and privacy-controlled sharing | Can an administrator produce a useful, accurate client report without exposing secrets or overstating diagnostic evidence? |
| COM-PRO-06 | Error-log viewer and recurring-error grouping | What log sources are locally readable on shared hosting, and how are secrets/redaction and retention handled? |
| COM-PRO-07 | Site Change Intelligence with time-linked diagnostic observations | Can it relate recorded changes and symptoms without claiming unproven causation or adding collection without consent? |
| COM-PRO-08 | DNS, TLS-certificate and network diagnostics | Which checks can run safely and accurately from the site without mandatory external services? |
| COM-PRO-09 | WooCommerce diagnostics | Can it detect store-specific health issues (including scheduled actions and supported database modes) without changing checkout behavior? |
| COM-PRO-10 | Sampled plugin/theme performance profiling | Can measurements be attributed accurately with low overhead and explicit privacy controls? |
| COM-PRO-11 | Hosting-panel detection and optional integrations | Does passive detection work first; can each authenticated integration remain explicit, least-privilege and optional across panels? |
| COM-PRO-12 | Safe update advisor and guided repairs | Can findings be converted into previewed, authorized, reversible actions with recovery evidence? |
| COM-PRO-13 | Public Plugin Quality Index | Is scoring reproducible, version-specific, transparent about coverage, appealable/correctable and independent of payment? |
| COM-PRO-14 | Central multi-site management | Is demand validated, and can a separately hosted service remain optional with clear data boundaries? |

The first proposed commercial additions after edition architecture are professional reports, error-log management and site-change intelligence because they build on current diagnostics and history. These priorities remain proposals and must be checked against the module inventory and customer demand.

### Candidate features to keep outside the initial editions

Do not expand Site Internals into a full SEO suite, form builder, page-cache product, backup/migration service, application firewall or malware scanner as part of this commercial plan. Some diagnostic integrations may be useful, but a separate product decision is needed before implementing those capabilities. The backup product direction is undecided; this proposal makes no decision about it.

### Pricing discussion

Previous planning considered approximately €5 per month or €50 per year for one site, with higher annual allowances for small professional and agency portfolios. These are unvalidated price hypotheses only. Do not publish prices, create entitlements or implement billing from this roadmap entry. Validate willingness to pay and support costs before adopting pricing.

### Packaging and release gates

Use the single development repository as the source of truth and evaluate generating separate Free and Pro installable packages, with a shared, reviewed extension contract and no duplicated engines. This is a candidate architecture, not a settled implementation. Before any public edition launch, complete the module/dependency and license inventory, verify distribution rules and original notices, decide package/update ownership, test upgrade/downgrade and data preservation, validate shared-host and supported PHP behavior, and obtain owner approval for edition boundaries and release. A licensing outage or expired subscription must not delete customer data or silently disable an already enabled protective control.

No code, pricing, licenses, package behavior, live settings, CI policy, demo installation or release is authorized by this planning section. The proposal does not close the existing DIA acceptance or public-distribution gates.

## Scope discipline

Return to original DIA sequence. Prioritize explanation, optimization and safe remediation over expanding scanner breadth. [WPDI-06 proposal #56](https://github.com/UIBMS/WPInternals/pull/56) is deferred without implementation approval. Keep existing basic URL/HTTPS diagnostics; reconsider only relevant, bounded public routing or mixed-content observations as part of the future DIA-07 scope. SEO/canonical auditing, unrestricted crawling, heavier malware scanning, expanded infrastructure adapters (INF-006 onward), and scheduled/history extensions are not current alpha blockers. No previously approved functionality is removed by this decision. [Owner-approved refocus](handovers/DIA-05-refocus-2026-12-04.md). Specific later scope requires separate approval; do not silently revive a deferred proposal.

## Batch acceptance

1. Scope and approved principles documented; branch and PR opened.
2. Functional implementation and automated tests reviewed.
3. Routine CI suspended; exact source review and essential local syntax/static/safety checks per [CI-POLICY.md](CI-POLICY.md). Retain comprehensive manual validation for public release; disclose untested combinations.
4. Validate frontend asset, database, network and performance budgets and relevant regressions; real shared hosting and restricted capabilities before public support claims.
5. Repairs require authorization, preview, bounded operation, recovery and verification.
6. Verify installable ZIP and required review before merge; approved batches continue through pinned demo promotion and verified installation/activation/preservation. No additional confirmation for normal authorized promotion; new active live tests require separate authorization.
7. Update canonical main STATUS and the consolidated batch record; update this roadmap only if milestone/scope changes. No routine duplicate documentation on demo. Record actual test/deployment outcomes and limitations.

## Later milestones (proposed sequencing)

- 0.2 expanded infrastructure and existing cache diagnostics (provider/account limits and inodes, Nginx, LiteSpeed, advanced Redis/Valkey/Memcached configurations and wider real-host compatibility).
- 0.3 historical monitoring and baselines; 0.4 sampled plugin/theme profiling.
- 0.5 incident correlation and advanced remediation; 0.6 optional external intelligence.
- 0.7 licensing/trial/billing; 1.0 validated Community/Professional. Ultimate ecosystem benchmarking and vulnerability intelligence later.

Specific scope, version dates and edition allocation require further approval. Do not delay the alpha for the future cloud or Ultimate infrastructure. No public release authorized. Historical decisions, precise completion evidence and prior scope changes are preserved in [handovers](handovers/README.md) and the [frozen archive](archive/README.md).

## Approved compliance and remediation batches

Execute sequentially with focused local validation. Routine automated CI remains suspended.

| Batch | Approved scope |
|---|---|
| COM-01 | Security, native login protection, request-boundary review and first local fixture repairs |
| COM-02 | Native WordPress filesystem, database and runtime APIs; low-level exception and JSONL review |
| COM-03 | Move genuinely optional administrator policies into existing Settings with safe defaults |
| COM-04 | First-party WPCS conventions, documentation and independent lint |
| COM-05 | Improve module ownership and maintainability while preserving the UI and AJAX navigation |
| COM-06 | Inspector evidence accuracy, upstream comparisons and storage/report reliability — merged v0.0.183 ([handover](handovers/COM-06-2026-12-27.md)); remaining host/full-engine acceptance in COM-08 |
| COM-07 | WordPress.org disclosures, opt-in data lifecycle, licensing and package integrity — merged v0.0.194 ([handover](handovers/COM-07-2026-12-28.md)); actual uninstall, distribution and host acceptance in COM-08 |
| COM-08 | Final compliance, compatibility and distribution validation — merged v0.0.195; local evidence complete, public distribution and live/shared-host acceptance held ([handover](handovers/COM-08-2026-12-28.md)) |
| ABOUT-01 | Read-only product About page and third-party licensing disclosures — merged v0.0.196 ([handover](handovers/ABOUT-01-2026-12-28.md)); distribution gates unchanged |

## Wasmer audit and adaptive availability proposals · 31 December 2026

The [Wasmer audit](handovers/WASMER-2026-12-31.md) informs three dedicated roadmaps. Begin [corrections and validation](WASMER-QA.md) alongside [runtime detection](RTC.md). Evaluate [per-operation availability](CAP.md) in observation mode before considering enforcement. Preserve explicit module preferences. These proposals leave MOD, SRV, WSI-14 and public alpha acceptance unchanged.
