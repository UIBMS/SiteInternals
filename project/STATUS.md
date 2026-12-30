# Current project status

Stable baseline · [UIBMS/SiteInternals](https://github.com/UIBMS/SiteInternals) · repository ID 1481107686

**Owner-tested stable baseline [v0.0.249](https://github.com/UIBMS/SiteInternals/tree/v0.0.249) on main.** The owner confirmed both installations. [PR #512](https://github.com/UIBMS/SiteInternals/pull/512) completed HC-01. See the [configuration handover](handovers/HC-01-0.0.249.md) for validation and limits.

The [v0.0.248 resource inventory](handovers/MODULES-0.0.248.md) remains read-only. Factory reset is deferred. The v0.0.247 installed database checks remain open.

Read the [v0.0.214 security controls and code audit](handovers/AUDIT-0.0.214-2026-12-28.md) for outstanding findings and earlier validation results.

## Current baseline

- [PR #466](https://github.com/UIBMS/SiteInternals/pull/466) merged the module lifecycle and Settings controls, the owner-supplied Database workspace and Inspector reset, recovery and work cleanup through v0.0.211.
- [PR #467](https://github.com/UIBMS/SiteInternals/pull/467) keeps one Findings link under Site Health, adjusts header sizing, preserves the bundled scanner bytes and refreshes the Inspector status, files, coverage, Rated count and average after saving.
- Local WordPress 6.4.3 and MySQL 8.0.46 tests verified preservation of a prior assessment and report on upgrade, zero work rows after completion, desktop and mobile database controls, and immediate module navigation changes. The test covered selected module transitions. Complete module-by-module and real-host acceptance remains open.
- In the v0.0.214 audit, all packaged PHP files parsed on PHP 7.4, 8.3, 8.4 and 8.5. The maintained checks passed. The wider suite passed 55 of 61 invocations per runtime. The six repeat failures also occurred on the previous main version on PHP 8.4. The audit lists the first failing assertion and remaining verification for each.
- The [demo branch manifest](https://github.com/UIBMS/SiteInternals/blob/f58fbeb6684ac20e2764c81cc6a78bc3ece11997/ci/demo/preview-release.json) still targets v0.0.200. The owner handles installation. The v0.0.214 review and merge used local fixtures only. Installed site versions require separate verification.

## Next work

**HC-02 · Infrastructure and Web Server** is next for v0.0.250. Start with consistent warning and slow-request thresholds on initial display and live refresh. Follow the [configuration plan](handovers/HC-2026-12-30.md#ordered-roadmap-and-acceptance). Sampling changes require compatible collection and display logic.

**Storage acceptance.** Follow the [history upgrade checklist](handovers/DBSO-0.0.247.md) and [Core and Inspector checks](handovers/DBSO-0.0.246.md). Take a database backup before upgrading. Earlier builds cannot read new compact evidence.

**WSI-14 acceptance remains open.** Continue with host-specific acceptance and the standards review. See [v0.0.241 runtime checks](handovers/WSI-0.0.241.md) and [remaining scenarios](handovers/WSI-0.0.239.md).

**Public connection acceptance.** Compare browser and PHP protocol evidence, the anonymous public endpoint, TLS verification, redirect and timing behavior on authorized direct and proxied installations. Verify restricted hosts and mobile AJAX with the [v0.0.237 checklist](handovers/WSI-0.0.237.md).

**Server Compatibility acceptance.** Verify navigation, manual checks, result expiry and settings preservation in WordPress on desktop and mobile. Follow the [v0.0.236 checklist](handovers/WSI-0.0.236.md#live-acceptance-pending).

**Web Server acceptance.** Verify PHP visibility of scoped logs, loopback status and LiteSpeed reports on authorized hosts. Check the first and twelfth minutes, rotation, and restricted hosting.

Keep native LiteSpeed Enterprise and the outstanding SRV-10 host combinations open. The [WSI roadmap](ROADMAP.md) follows the SRV compatibility work.

## Scope and acceptance

- The [ten approved decisions](PRINCIPLES.md) and [roadmap](ROADMAP.md) remain the scope references. DIA-00 through DIA-07 are complete. DIA-08 runtime acceptance, DIA-09 safe remediation, DIA-10 export acceptance and DIA-11 release validation remain open. Commercial packaging and pricing are proposals.
- Keep recurring cleanup stopped. CFG-07, live diagnostic runs, repairs, deployment and public distribution require the applicable owner direction. Follow the [CI policy](CI-POLICY.md) for manual validation.
- Release review still includes multisite, restricted hosting, server rules, full official Plugin Check, production performance, physical devices, accessibility, licensing metadata and corresponding source. Earlier history and operational limitations are preserved in the [complete previous status record](https://github.com/UIBMS/SiteInternals/blob/aba5e79dd5a75ce1df3f5d28b20862718f9330b2/project/STATUS.md) and [handover index](handovers/README.md).
