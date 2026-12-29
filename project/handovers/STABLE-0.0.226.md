# Site Internals v0.0.226 stable baseline

The owner confirmed successful testing on btcy.eu and uibms.com. [PR #484](https://github.com/UIBMS/SiteInternals/pull/484) merged at 9711ae25. The [v0.0.226 tag](https://github.com/UIBMS/SiteInternals/tree/v0.0.226) points to the exact tested source 433628a5. The merged tree matched that commit. Rebuilding the 793-file ZIP reproduced SHA-256 `0740c0bb928cea7562cf62a6c17be3873110bfceee3ef9788fb95961fd5125b7`.

Only version identifiers changed in the plugin relative to [v0.0.225](STABLE-0.0.225.md). Repository changes repaired module setup, diagnostic option checks, dashboard asset expectations and current package references. All six previously failing fixtures now pass.

Local validation passed 67 scenarios on each of PHP 7.4, 8.3, 8.4 and 8.5, plus four JavaScript tests. Local WordPress checks covered the upgrade, About rendering, Apache rules, Nginx routing and lifecycle behavior. No live deployment was performed during promotion.

Native LiteSpeed Enterprise, IIS and Angie coverage remains open. See [server limitations](SRV-0.0.224.md) and the [roadmap](../ROADMAP.md).
