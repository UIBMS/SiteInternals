# RTC · Environment detection

Proposal for review · [Audit](handovers/WASMER-2026-12-31.md) W01–06 · [Availability](CAP.md)

Reuse the existing Site Information, Infrastructure, SRV and WSI collectors. Keep their collection permissions and timing. Detection describes context. It never grants access.

| Batch | Work | Acceptance |
|---|---|---|
| RTC-01 | Map existing fields, collectors, module ownership, cost and contradictions. | Trace every W01–06 value to its source. Identify duplicate reads and unknowns. |
| RTC-02 | Separate provider hints, runtime target, OS, web software, PHP handler, database, storage and public transport. | WASI/wasm32 and PHPix coexist with unknown host OS. Plugin name or domain alone cannot establish runtime. Caddy compatibility never implies native Caddy. |
| RTC-03 | Define a per-operation evidence record with site, context, source, scope, observed time, freshness, reason and confidence. | Missing, restricted, conflicting and stale evidence remain distinct from true zero. Never retain credentials, raw logs or sensitive paths in shared evidence. |
| RTC-04 | Share cheap request-local results across authorized views. Keep transient snapshots transient. Invalidate reusable evidence after host, runtime, permission or site changes. | Consistent labels across Site Information, Infrastructure, PHP, Web Server and reports for the same observation. No automatic external probes or ordinary frontend diagnostic I/O. |
| RTC-05 | Model PHP-visible transport separately from browser and public endpoint data. Label shared DB values and account quotas. | HTTP/1.1 on 8080 never determines public HTTPS/HTTP version. Preserve both database version strings and measurement time. |
| RTC-06 | Run comparisons in observation mode before enabling any behavior changes. | Compare Wasmer, restricted shared hosting, VPS, direct and proxied requests, mixed software strings and missing sources. Record mismatches and resolve false exclusions before CAP enforcement. |

Start RTC-01 alongside [QA triage](WASMER-QA.md). Register new resources under MOD. Use existing SRV verification contracts. No new polling, service discovery or host edits.
