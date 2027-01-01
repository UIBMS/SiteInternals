# Proposed roadmap for infrastructure discovery and adaptive displays

[HAR, DBI and SIR](NEXT-ROADMAP.md) extend existing capabilities with scope, units, freshness and confidence. Keep manual discovery in Settings > Infrastructure. [Quota evidence](handovers/HAR-01.md) remains provisional.

[v0.0.258 implementation](handovers/INF-0.0.258.md) covers local discovery and adaptive presentation. [v0.0.259](handovers/INF-0.0.259.md) adds INF-ADAPT. Host acceptance remains open.

The [DBE-01–08 proposed database roadmap](DBE-ROADMAP.md) extends INF-CAP with separate engine, adapter, permissions and per-operation evidence. INF-SCAN uses bounded read-only observations. INF-UI and INF-ADAPT consume DBE-07 decisions without changing module preferences. A missing database metric must not disable independent features. Recheck each write at execution and submit cross-engine results to INF-VALID through DBE-08.

31 December 2026 · Owner review pending · [Master roadmap](ROADMAP.md) · [Host matrix and acceptance](INF-COMPATIBILITY.md)

A site can expose PHP and MySQL while withholding host CPU and disk quotas. Show what the installation can measure and explain each gap. Two sites with the same server name can expose different evidence.

These four proposals extend INF-001–005, INF-01, SRV-02 and WSI-02. Inventory existing collectors, module ownership, status vocabulary, expiry and Server Compatibility checks first. Reuse those contracts and record only the gaps. The [approved principles](PRINCIPLES.md) remain binding.

## INF-CAP — Shared capability inventory

Resolve each measurement and action independently. Keep server identity, permission to read, ability to act and evidence that a protection works separate. Record the measurement ID, source, scope, observation time, freshness, result, reason and safe next step. Label host, container, account, PHP process, WordPress site, origin and public edge separately. Keep host totals distinct from account or cgroup limits.

| Evidence | Dashboard behavior | Explanation or recovery |
|---|---|---|
| Available, including a measured zero | Show value, units, scope and age | Identify the source |
| Confirmed unavailable or unsupported | Hide the empty measurement | Explain which source is absent |
| Access restricted | Hide only the confirmed inaccessible metric | Explain the permission boundary without revealing paths or secrets |
| Not applicable | Omit irrelevant controls or metrics | Explain why this environment does not use them |
| Unverified or scan incomplete | Keep pending status | Offer a safe check where possible |
| Temporary failure or expired result | Keep the prior value visibly dated or show unknown | Offer retry and preserve warnings |
| Previously verified protection lost or uncertain | Keep a prominent warning and recovery route | Explain the change even when its metric is hidden |

Never substitute zero for missing data, infer support from a provider name, claim a protection from a header, or score an unknown result as a pass or failure.

## INF-SCAN — First activation and rescan

The [IIS audit](handovers/IIS-2026-12-31.md) adds an acceptance case for INF-CAP, INF-UI and INF-ADAPT. With 8/68 passive readings and four empty categories, retain the useful public connection action, hide only confirmed gaps and explain inapplicable cgroup and FPM panels. Keep saved versus runtime URL evidence and permission warnings visible. See [IIS batches](IIS-ROADMAP.md).

1. On first activation mark discovery pending. Offer an **Initial infrastructure scan** button. Start the bounded read-only survey when an authorized administrator selects it. Keep activation fast and allow normal use during partial discovery.
2. Cover the full enabled inventory in [the common checklist](INF-COMPATIBILITY.md#common-checklist). Reuse fresh evidence. Skip disabled modules and checks requiring separate consent. No external calls, privileged helpers, server edits, repairs, Inspector scans or recurring tasks as a side effect.
3. Propose a compact, site-scoped snapshot with schema version and timestamps. Register resources and cleanup under MOD before implementation. Isolate multisite data, check capabilities and nonces, and omit credentials and raw diagnostic payloads.
4. Provide a manual rescan with progress, cancellation or interruption recovery and a last-checked time. Reassess stale evidence after hosting, runtime, permission or module changes. Keep the last complete result until fresh evidence replaces it. Preserve settings, history and automation consent.

Acceptance requires repeatable results, no duplicate work during concurrent requests, no new idle frontend cost, and safe recovery from a timeout, migration or disabled module. Decide expiry and storage details during review.

## INF-UI — Available measurements first

Hide confirmed unavailable rows and collapse cards or categories only when no useful content remains. Keep mixed cards, navigation to explanations and active warnings. Add an accessible **Unavailable measurements** section grouped by module, with affected item, reason, scope, last check, recovery guidance and rescan. Use existing UIBMS design tokens, keyboard controls, responsive layouts and universal AJAX navigation.

For example, show “CPU usage unavailable. This PHP environment does not expose a CPU counter.” Keep memory visible if independently measured. Recover the CPU row automatically after a successful rescan. A timeout alone must never empty the dashboard.

## INF-ADAPT — Consistent behavior across modules

Apply the same evidence to dashboards, Infrastructure, Web Server, PHP, Database, Security, Site Health, history and reports. Skip unsupported collectors and disable unsafe dependent actions with a reason. Recheck authorization and prerequisites on the server for each action. Preserve module choices and existing protections. Keep diagnostics free of host-specific assumptions and prevent gaps from becoming false alerts, misleading charts or fabricated trends.

Review with mixed availability, complete restriction, real zeroes, transient failures, lost protection and restored access. Compare full-page and AJAX results on desktop and mobile, including deep links and reports. Hand off platform-specific exceptions to INF-VALID.
