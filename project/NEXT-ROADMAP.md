# Next roadmap for Site Internals

[v0.0.269 storage implementation and outstanding acceptance](handovers/HAR-0.0.269.md)

1 January 2027 · Proposed work after [v0.0.266](handovers/INFRA-0.0.266.md) · [Master roadmap](ROADMAP.md) · [Status](STATUS.md)

The goal is to explain what actually limits a WordPress site, how reliable each measurement is and what an administrator can safely do. Keep the default experience lightweight. These 56 planning units may be combined when dependencies and review permit. They do not assign versions, approve software changes or commit every feature to public alpha.

## Order of work

1. **P0** Validate [HAR-01 evidence](handovers/HAR-01.md) against the hosting panel and investigate the Windows duplicate-counting and symlink test failure before trusting filesystem estimates. Preserve existing IIS, WSI-14, SRV, MOD, COM, DBSO and infrastructure acceptance work.
2. **P1** Define the common capability record from HAR-09 first. Prioritize HAR-02 and HAR-05 for native storage and inode evidence, then HAR-03/04 for CPU and memory. Reuse [INF discovery](INF-DISCOVERY.md), INF-ADAPT and [DBE-01–03](DBE-ROADMAP.md) for DBI-01–03. Resolve outstanding security and reliability defects alongside this work.
3. **P2** Extend supported providers, database analysis and optional integrations. Add history only after scope and collection cost are validated. Correlate findings after individual sources pass acceptance.
4. **P3** Audit the mature measurement inventory with SIR before feature freeze. Complete per-provider compliance and [host validation](INF-COMPATIBILITY.md) throughout development.
5. **Release** Freeze scope, explicitly initiate comprehensive validation, then progress through controlled private alpha, private beta and release candidate. Keep the existing 0.1.0 public alpha target subject to separate approval.

## HAR · Hosting account resources

Use the existing administrator-initiated Settings > Infrastructure scan and rescan. Do not trigger collection on every page load. Distinguish filesystem, hosting account, container, web service, process, PHP request, database account, schema and WordPress installation. Record source, units, scope, timestamp, confidence, capability and reason for missing data. Preserve zero. Distinguish unlimited, unavailable, stale, restricted and transient failure. Conflicting sources require explanation. Never fill an unknown allocation with a broader measurement.

| Batch | Deliverable and acceptance evidence |
|---|---|
| HAR-01 | Reproduce the account cache observation and complete the comparison checklist in the research handover. Record mismatches and refresh behavior. |
| HAR-02 | Linux disk and inode providers. Verify filesystem boundaries, units, hard and soft limits, grace periods, hard links and symlinks. Label bounded estimates separately and discard incomplete totals. |
| HAR-03 | Cgroups v1/v2. Resolve controller mounts, process membership, ancestors, CPU quota/period, cpusets and memory restrictions. Demonstrate handling of shared and inaccessible groups. |
| HAR-04 | CloudLinux LVE. Validate account attribution for CPU, RAM, I/O, IOPS, entry processes, process counts and faults through supported interfaces. Report restrictions without bypass attempts. |
| HAR-05 | cPanel native cache and optional authenticated API. Validate identity, ownership, schema, freshness and arithmetic. Cover unsupported versions and API denial. |
| HAR-06 | Plesk. Verify subscription versus domain scope, shared allowances and denied access on a native host. |
| HAR-07 | DirectAdmin. Check user versus reseller scope, unlimited values and restricted interfaces. |
| HAR-08 | Windows/IIS. Distinguish application pool, process and volume restrictions from account quotas. Verify junctions and duplicate counting. |
| HAR-09 | Extend the capability registry with shared provider contracts, provenance, scope-aware selection and conflict handling. Register resources and fixtures under the Module Registry rules. |
| HAR-10 | Show supported account utilization, warning thresholds and evidence age. Explain unavailable data compactly. Test mobile, keyboard, AJAX and manual rescan. |
| HAR-11 | Record opt-in utilization and fault history with bounded retention. Mark gaps, resets and package changes. |
| HAR-12 | Correlate resource pressure with database, PHP and web server events over matching time windows. Show uncertainty and avoid unsupported causal claims. |
| HAR-13 | Review permissions, nonces, path safety, redaction, performance, WPCS and Inspector results. Keep credentials and raw account paths out of reports. |
| HAR-14 | Compare independent native hosts and restricted environments with panel evidence. Publish supported scope, discrepancies, unsupported states and overhead. |

Prefer verified local read-only evidence. Optional authenticated connections require explicit configuration and least privilege. No mandatory external service, automatic shell commands, broad home scans or inspection of other accounts. Raw probes stay outside the distribution.

## DBI · Database intelligence

Build on existing connectivity, version and engine detection, latency, counters, table/index explorer, autoload, transients, revisions, orphan cleanup and guarded maintenance. Inventory current counters and variables before extending them. DBE owns engine and operation compatibility. DBSO owns storage efficiency. Use the same capability checks for display and execution.

| Batch | Deliverable and acceptance evidence |
|---|---|
| DBI-01 | Map DBE permissions to each diagnostic. Exercise restricted accounts and unsupported adapters without generating repeated errors. |
| DBI-02 | Separate server ceilings, global user defaults, effective session limits, observed usage and provider storage restrictions. Document shared users and unknowns. |
| DBI-03 | Extend vendor-aware counters for connection pressure, temporary tables, buffers, dirty pages, redo, replication and binary logs where relevant. Detect restarts before deriving rates. |
| DBI-04 | Explain configuration tradeoffs using observed workloads and evidence windows. Separate host-controlled settings from administrator actions. |
| DBI-05 | Assess accessible privilege, transport, version and error exposure evidence. Avoid logging credentials or declaring unknown security states safe. |
| DBI-06 | Provide explicit, time-bounded WordPress query profiling. Measure overhead and prove idle mode adds no frontend diagnostic queries. |
| DBI-07 | Attribute work to plugins, themes and core with confidence and an unknown bucket. Check shared call stacks and prevent double counting. |
| DBI-08 | Group normalized query shapes to identify slow, duplicate and N+1 patterns. Exclude literals and sensitive payloads. |
| DBI-09 | Explain candidate missing, duplicate and redundant indexes with workload evidence, write cost and limitations. No automatic DDL. |
| DBI-10 | Track estimated schema/table growth and component attribution through bounded DBSO storage. Handle shared tables, resets and migrations. |
| DBI-11 | Diagnose lock waits, deadlocks and long transactions where permissions allow. Protect other sessions and avoid intervention. |
| DBI-12 | Detect WooCommerce, HPOS, order metadata and Action Scheduler workloads. Cover absent, legacy and migrated stores. |
| DBI-13 | Align database contention with HAR-12, request latency and component activity. Validate with controlled examples and counterexamples. |
| DBI-14 | Provide safe recommendations, prerequisites, verification and recovery guidance. Retain guarded operations and exclude unrestricted SQL, arbitrary editing and automatic schema changes. |
| DBI-15 | Review relevance, collection cost, data minimization and retention. Exclude continuous raw query logging. |
| DBI-16 | Validate across the DBE matrix with restricted permissions, vendor differences, unsupported operations, WPCS and Inspector evidence. |

## SIR · Server information relevance

Classify each item as essential, diagnostic, advanced, on demand or a removal candidate. Retain internal evidence needed for diagnosis even if hidden from the dashboard. Show concise reasons for unsupported measurements. An error on one request must remain recoverable.

| Batch | Deliverable and acceptance evidence |
|---|---|
| SIR-01 | Inventory every metric, consumer, source, scope, refresh trigger and owner across infrastructure, web server, PHP and database. |
| SIR-02 | Record the WordPress decision or troubleshooting question each item answers and who can act. |
| SIR-03 | Measure cold and warm time, memory, queries, filesystem work and network activity across representative hosts. |
| SIR-04 | Verify scope, unit conversions, freshness, privacy and confidence against independent evidence. |
| SIR-05 | Assign the five visibility levels. Prioritize versions, verified resource pressure and service health. Put workers, cache and connection details in diagnostics and technical configuration in advanced views. |
| SIR-06 | Make expensive log, process and filesystem analysis explicit. Define refresh, cancellation and stale-data behavior. |
| SIR-07 | Review removals with the owner after checking correlations, alerts, reports, history, help and integrations. Remove unused collection at source. |
| SIR-08 | Verify zero values, intermittent failures, restricted hosts, mobile layouts, AJAX navigation, accessibility and performance after changes. |

## QA · Release readiness

These two-digit work packages complement the permanent QA-001–014 rules in [Principles](PRINCIPLES.md). Record the commit, package digest, environment, expected and actual outcomes, defects, retests and open evidence for each gate. A missing or incomplete scan cannot pass.

| Batch | Required evidence |
|---|---|
| QA-01 | Architecture and source review, dependency inventory, module registration and resource ownership. |
| QA-02 | Security review of capabilities, nonces, validation, escaping, filesystem boundaries, dependencies and recovery. |
| QA-03 | Full 100% WPCS and Site Internals Plugin Inspector compliance target plus official WordPress Plugin Check validation. Record rulesets, versions, coverage, errors and warnings. Resolve findings without score manipulation, hidden exclusions or special treatment. Fix false positives consistently and retest. |
| QA-04 | Database and filesystem integrity across interruption, retry, symlinks, duplicate counting, large files and partial failures. |
| QA-05 | Module disablement removes navigation, hooks, scheduled work and frontend effects. Verify safe reactivation and cleanup. |
| QA-06 | Compare diagnostics with independent sources, including quotas, units, zero, stale and unavailable states. |
| QA-07 | Exercise shared hosts, supported web servers and restricted runtimes using the infrastructure matrix. Keep native and simulated evidence separate. |
| QA-08 | Validate supported WordPress, multisite, PHP and database combinations using the release matrix. |
| QA-09 | Test representative plugins, themes, object caches, security tools and WooCommerce combinations. |
| QA-10 | Compare baseline and enabled resource costs. Verify default frontend behavior, storage bounds and performance budgets. |
| QA-11 | Verify responsive UI, keyboard and accessibility, AJAX navigation, autosave persistence, help links and browser/PHP errors. |
| QA-12 | Verify clean install, upgrade, activation, deactivation, uninstall, settings preservation and recovery. |
| QA-13 | Rehearse interrupted jobs, permission denial, timeouts, rollback and safe retries without data loss. |
| QA-14 | Run long-duration checks for memory growth, stale locks, storage growth, missed jobs and duplicate scheduling. |
| QA-15 | Review privacy, exports, logs, retention, consent, deletion, external requests and distribution disclosures. |
| QA-16 | Independent technical review with recorded dispositions and regression evidence. |
| QA-17 | Controlled private alpha followed by broader private beta. Track host diversity, reported defects, fixes and retests. |
| QA-18 | Certify the exact release candidate, reproducible artifact, documentation, support and rollback readiness. Require zero known unresolved defects or vulnerabilities and explicit owner release approval. |

Follow [CI policy](CI-POLICY.md). Routine CI stays suspended during active development. Retain targeted local checks and exact change review. Plan comprehensive explicitly initiated CI at feature freeze, regression and compatibility checks during private testing, full candidate validation and ongoing release protection. Future automation requires a policy decision. Passing evidence cannot guarantee absence of unknown bugs.

## Product direction for review

Prioritize useful native information for site owners, agencies and hosting support. Consider free native quotas, essential database and security information and on-demand diagnostics. Evaluate authenticated hosting integrations, advanced profiling, monitoring, alerts, reporting, history and guided repairs for paid editions. Preserve existing commercial decisions pending owner review. The €5 monthly or €50 annual discussion remains exploratory here.

Coordinate with existing component inspection, security, error logs, site changes, DNS/TLS/network, optimization and multisite work. Keep AI-assisted interpretation, Cloudflare, optional telemetry, licensing and Stripe lifecycle, centralized management, a public Plugin Quality Index and database backup/recovery as separate planning topics. This roadmap authorizes no subscriptions, outbound data collection, remote repairs or deployment.
