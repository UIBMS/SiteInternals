# Site Internals v0.0.225 stable baseline

The owner confirmed successful tests on btcy.eu and uibms.com. [PR #482](https://github.com/UIBMS/SiteInternals/pull/482) merged at 6a98ad81. Tag [v0.0.225](https://github.com/UIBMS/SiteInternals/tree/v0.0.225) points to the exact tested source eebae39f. The plugin tree on main matches the tag. A regenerated ZIP matched the tested download with SHA-256 `f82defba50e2360ce62c5edf04d55e79c1f9012bd3777cf2f0eed02bc01f40a7`.

Personal multisite display saves preserve restricted monitoring profiles. Inspector refresh now updates the findings tab and active score sorting, shares syntax labels and uses singular file counts. The PHP 8.5 null-offset issue was corrected. Local verification covered both multisite layouts, new and repeated inspections, saved report reopening and zero remaining work rows. No live deployment was performed during promotion.

## Focused follow-up on PHP 8.4

Reran the six failing fixtures from the [earlier audit](AUDIT-0.0.214-2026-12-28.md) against the tagged package. The maintained checks passed during build validation. These additional tests have separate results.

| Fixture | Result |
| --- | --- |
| inspection-display-preference.php | Passed |
| diagnostics.php | Schema-only option assertion failed |
| infrastructure.php | Overview asset assertion failed |
| cache-services.php, history-display-preference.php, report-format-preference.php | Missing ModuleAccess in fixture setup |

Reconcile expected behavior before revising tests. These results do not establish five production defects. Native server coverage gaps from [v0.0.224](SRV-0.0.224.md) remain open.
