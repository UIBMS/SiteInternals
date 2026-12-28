# Commercial editions and product expansion — proposal

Date: 2026-12-28. Documentation-only proposal based on the commercial product discussion following Site Internals v0.0.198. This record and its roadmap section are planning, not approval of implementation, edition boundaries, prices, licensing terms, WordPress.org submission or public release.

## Recommendation

Do not manually fork and strip a copy of the current plugin. First inventory exact modules, dependencies, hooks, routes, settings and stored data under the already planned MOD-01. Then assess whether one canonical codebase can generate separate Free and Pro packages using a shared extension contract. Do not duplicate diagnostic engines or assume all features can be extracted without changes.

Candidate Free focus: useful on-demand WordPress, PHP, database and infrastructure diagnostics; manual Plugin Inspector with complete covered findings; static Frontend Analyzer; and meaningful essential security information/protections. Candidate Pro value: persistent monitoring, automation, advanced maintenance, historical/change intelligence, scheduled professional reporting and optional multi-site workflows. Keep essential diagnostics and protections useful in Free. Never sell/influence Inspector scores or disable an enabled protective control on expiry. Exact allocations remain pending code and distribution review.

## Proposed sequence

1. **COM-PRO-01 / MOD-01:** read-only map of actual modules, runtime entry points, dependencies, storage and lifecycle.
2. **COM-PRO-02 / MOD-02–04:** review shared module registry, dependencies, inactive runtime enforcement and Free/Pro package boundaries.
3. **COM-PRO-03 / MOD-05–06:** safe lifecycle, upgrade/downgrade and separate package generation, with existing settings/history preservation.
4. **COM-PRO-04 / MOD-07–08:** local-first license/update and entitlement design; no blocking runtime service requirement.
5. **COM-PRO-05–08:** reporting, error logs, change intelligence, and DNS/TLS/network diagnostics.
6. **COM-PRO-09–12:** WooCommerce diagnostics, sampled performance profiling, optional hosting integrations, and reviewed safe update/repair guidance.
7. **COM-PRO-13–14:** public Plugin Quality Index only after scoring transparency, reproducibility, correction and version-history policy; centralized multi-site management only after demand and data boundaries are established.

The roadmap records acceptance questions for each batch. Reports, error logs and change intelligence are proposed first additions because they build on existing diagnostic engines and recorded evidence.

## Open choices

- Candidate pricing discussed: about €5/month or €50/year for one site and higher annual portfolio tiers. This is unvalidated; publish or implement no price until owner review.
- Whether Free and Pro should be separate packages, exact module allocation, license outage/expiry behavior and WordPress.org distribution strategy all require review.
- Keep full SEO, forms, a page cache engine, backup/migration, firewall and malware scanning outside the initial Site Internals editions. Backup product direction remains undecided.
- Exact public Plugin Index methodology and hosting panel integrations require separate technical and trust reviews.

## State and limits

This is a documentation-only roadmap proposal on canonical main. It changes no plugin code or current v0.0.198 behavior and authorizes no pricing, licensing, product packaging, CI, demo deployment, live settings change or public release. Existing release and compatibility gates remain. MOD-01 is a proposed next step, not started by this record.
