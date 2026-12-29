# Current project status

Snapshot 29 December 2026 · [UIBMS/SiteInternals](https://github.com/UIBMS/SiteInternals) · repository ID 1481107686

**Continue from v0.0.215 on `main`.** [PR #469](https://github.com/UIBMS/SiteInternals/pull/469) merged the [uploads verification fix](handovers/UPLOADS-0.0.215-2026-12-29.md). The owner confirmed the toggle works on btcy.eu. All 784 files in plugin tree `d04f7f21d55fa121f770f9e32520f6a4e914dff5` matched the delivered ZIP.

Read the [v0.0.214 security controls and code audit](handovers/AUDIT-0.0.214-2026-12-28.md) for outstanding findings and earlier validation results.

## Current baseline

- [PR #466](https://github.com/UIBMS/SiteInternals/pull/466) merged the module lifecycle and Settings controls, the owner-supplied Database workspace and Inspector reset, recovery and work cleanup through v0.0.211.
- [PR #467](https://github.com/UIBMS/SiteInternals/pull/467) keeps one Findings link under Site Health, adjusts header sizing, preserves the bundled scanner bytes and refreshes the Inspector status, files, coverage, Rated count and average after saving.
- Local WordPress 6.4.3 and MySQL 8.0.46 tests verified preservation of a prior assessment and report on upgrade, zero work rows after completion, desktop and mobile database controls, and immediate module navigation changes. The test covered selected module transitions. Complete module-by-module and real-host acceptance remains open.
- In the v0.0.214 audit, all packaged PHP files parsed on PHP 7.4, 8.3, 8.4 and 8.5. The maintained checks passed. The wider suite passed 55 of 61 invocations per runtime. The six repeat failures also occurred on the previous main version on PHP 8.4. The audit lists the first failing assertion and remaining verification for each.
- The [demo branch manifest](https://github.com/UIBMS/SiteInternals/blob/f58fbeb6684ac20e2764c81cc6a78bc3ece11997/ci/demo/preview-release.json) still targets v0.0.200. The owner handles installation. The v0.0.214 review and merge used local fixtures only. Installed site versions require separate verification.

## Next work

The current priority is [SRV-01 server detection](ROADMAP.md#srv-server-compatibility) from v0.0.215. Keep all existing enforcement and routing decisions intact. The following audit items remain open.

1. Fix personal display saves for ordinary site administrators on multisite. Subdirectory and subdomain tests both returned an invalid-preferences notice and retained the default page size. Preserve the monitoring restrictions and update the outdated test fixture.
2. Resolve the PHP 8.5 null-offset deprecation in the Inspector, then verify classification parity on all supported runtimes.
3. Review the Findings tab count, active score sorting, syntax label and singular file wording after a new scan. Keep the saved grade, report and work cleanup checks in the regression pass.
4. Address the standards backlog and legacy harness paths in focused changes. Keep this checkpoint available for comparison.

## Scope and acceptance

- The [ten approved decisions](PRINCIPLES.md) and [roadmap](ROADMAP.md) remain the scope references. DIA-00 through DIA-07 are complete. DIA-08 runtime acceptance, DIA-09 safe remediation, DIA-10 export acceptance and DIA-11 release validation remain open. Commercial packaging and pricing are proposals.
- Keep recurring cleanup stopped. CFG-07, live diagnostic runs, repairs, deployment and public distribution require the applicable owner direction. Follow the [CI policy](CI-POLICY.md) for manual validation.
- Release review still includes multisite, restricted hosting, server rules, full official Plugin Check, production performance, physical devices, accessibility, licensing metadata and corresponding source. Earlier history and operational limitations are preserved in the [complete previous status record](https://github.com/UIBMS/SiteInternals/blob/aba5e79dd5a75ce1df3f5d28b20862718f9330b2/project/STATUS.md) and [handover index](handovers/README.md).
