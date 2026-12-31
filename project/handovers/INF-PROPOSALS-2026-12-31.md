# Infrastructure proposals · 31 December 2026

Documentation only. Stable v0.0.255 and the [release record](HEALTH-0.0.255.md) remain unchanged. The owner requested proposals. No implementation sequence, provider commitment or support claim has been approved.

1. Review [discovery and adaptive displays](../INF-DISCOVERY.md) against INF observability, SRV-02, WSI-02 and MOD. Decide scan timing, freshness, storage and visibility rules before implementation.
2. Review [platform studies and host matrix](../INF-COMPATIBILITY.md). The Wasmer observation belongs to v0.0.254. Verify native Windows hosting prerequisites before selecting an IIS host. Keep SQLite exploratory under DEC-09.
3. Reuse SRV-10 and WSI-14 evidence. The [existing checkpoint](WSI-14-2026-12-30.md) remains partial. [PR #520](https://github.com/UIBMS/SiteInternals/pull/520) closed without merge. At 9c409b8 the access parser still increments the computed status bucket directly. Reassess HTTP 101 separately.

See [current status](../STATUS.md) and [master roadmap](../ROADMAP.md). No runtime edits, version bump, CI, provisioning, host tests or deployment in this batch.
