# Current project status

Stable baseline · [UIBMS/SiteInternals](https://github.com/UIBMS/SiteInternals) · repository ID 1481107686

**Development build v0.0.240 on main.** [Web Server standards and security input validation](handovers/WSI-0.0.240.md) resolves the 43 WPCS warnings and five bundled Plugin Check errors from the six Web Server files. [WSI-14 local validation and repairs](handovers/WSI-0.0.239.md) covers restricted hosting, sampling, rotation and navigation. [WSI-10 through WSI-13](handovers/WSI-0.0.238.md) adds cache and upstream evidence, error groups and session comparisons. [WSI-07–09](handovers/WSI-0.0.237.md) adds on-demand public connection checks under Infrastructure → Web Server. [Server Compatibility](handovers/WSI-0.0.236.md) is available under Infrastructure → Web Server. WordPress Security shows recent observations beside the affected controls. See [v0.0.235](handovers/WSI-0.0.235.md) for native data sources. The last owner-tested baseline remains [v0.0.233](handovers/SRV-0.0.233.md).

Read the [v0.0.214 security controls and code audit](handovers/AUDIT-0.0.214-2026-12-28.md) for outstanding findings and earlier validation results.

## Current baseline

- [PR #466](https://github.com/UIBMS/SiteInternals/pull/466) merged the module lifecycle and Settings controls, the owner-supplied Database workspace and Inspector reset, recovery and work cleanup through v0.0.211.
- [PR #467](https://github.com/UIBMS/SiteInternals/pull/467) keeps one Findings link under Site Health, adjusts header sizing, preserves the bundled scanner bytes and refreshes the Inspector status, files, coverage, Rated count and average after saving.
- Local WordPress 6.4.3 and MySQL 8.0.46 tests verified preservation of a prior assessment and report on upgrade, zero work rows after completion, desktop and mobile database controls, and immediate module navigation changes. The test covered selected module transitions. Complete module-by-module and real-host acceptance remains open.
- In the v0.0.214 audit, all packaged PHP files parsed on PHP 7.4, 8.3, 8.4 and 8.5. The maintained checks passed. The wider suite passed 55 of 61 invocations per runtime. The six repeat failures also occurred on the previous main version on PHP 8.4. The audit lists the first failing assertion and remaining verification for each.
- The [demo branch manifest](https://github.com/UIBMS/SiteInternals/blob/f58fbeb6684ac20e2764c81cc6a78bc3ece11997/ci/demo/preview-release.json) still targets v0.0.200. The owner handles installation. The v0.0.214 review and merge used local fixtures only. Installed site versions require separate verification.

## Next work

**WSI-14 acceptance remains open.** See [v0.0.240 local checks](handovers/WSI-0.0.240.md) and the [v0.0.239 evidence and remaining checks](handovers/WSI-0.0.239.md). PHP 8.2 and 8.4 local checks passed. Live host acceptance, other supported PHP versions and full standards review remain outstanding. No automatic CI or deployment.

**Public connection acceptance.** Compare browser and PHP protocol evidence, the anonymous public endpoint, TLS verification, redirect and timing behavior on authorized direct and proxied installations. Verify restricted hosts and mobile AJAX with the [v0.0.237 checklist](handovers/WSI-0.0.237.md).

**Server Compatibility acceptance.** Verify navigation, manual checks, result expiry and settings preservation in WordPress on desktop and mobile. Follow the [v0.0.236 checklist](handovers/WSI-0.0.236.md#live-acceptance-pending).

**Web Server acceptance.** Verify PHP visibility of scoped logs, loopback status and LiteSpeed reports on authorized hosts. Check the first and twelfth minutes, rotation, and restricted hosting.

Keep native LiteSpeed Enterprise and the outstanding SRV-10 host combinations open. The [WSI roadmap](ROADMAP.md) follows the SRV compatibility work.

## Scope and acceptance

- The [ten approved decisions](PRINCIPLES.md) and [roadmap](ROADMAP.md) remain the scope references. DIA-00 through DIA-07 are complete. DIA-08 runtime acceptance, DIA-09 safe remediation, DIA-10 export acceptance and DIA-11 release validation remain open. Commercial packaging and pricing are proposals.
- Keep recurring cleanup stopped. CFG-07, live diagnostic runs, repairs, deployment and public distribution require the applicable owner direction. Follow the [CI policy](CI-POLICY.md) for manual validation.
- Release review still includes multisite, restricted hosting, server rules, full official Plugin Check, production performance, physical devices, accessibility, licensing metadata and corresponding source. Earlier history and operational limitations are preserved in the [complete previous status record](https://github.com/UIBMS/SiteInternals/blob/aba5e79dd5a75ce1df3f5d28b20862718f9330b2/project/STATUS.md) and [handover index](handovers/README.md).
