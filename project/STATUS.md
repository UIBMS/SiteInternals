# Current project status

Stable baseline · [UIBMS/SiteInternals](https://github.com/UIBMS/SiteInternals) · repository ID 1481107686

**Continue from [v0.0.226](https://github.com/UIBMS/SiteInternals/tree/v0.0.226) on main.** The owner confirmed successful testing on btcy.eu and uibms.com. [PR #484](https://github.com/UIBMS/SiteInternals/pull/484) merged the regression test repairs. See the [stable handover](handovers/STABLE-0.0.226.md).

Read the [v0.0.214 security controls and code audit](handovers/AUDIT-0.0.214-2026-12-28.md) for outstanding findings and earlier validation results.

## Current baseline

- [PR #466](https://github.com/UIBMS/SiteInternals/pull/466) merged the module lifecycle and Settings controls, the owner-supplied Database workspace and Inspector reset, recovery and work cleanup through v0.0.211.
- [PR #467](https://github.com/UIBMS/SiteInternals/pull/467) keeps one Findings link under Site Health, adjusts header sizing, preserves the bundled scanner bytes and refreshes the Inspector status, files, coverage, Rated count and average after saving.
- Local WordPress 6.4.3 and MySQL 8.0.46 tests verified preservation of a prior assessment and report on upgrade, zero work rows after completion, desktop and mobile database controls, and immediate module navigation changes. The test covered selected module transitions. Complete module-by-module and real-host acceptance remains open.
- In the v0.0.214 audit, all packaged PHP files parsed on PHP 7.4, 8.3, 8.4 and 8.5. The maintained checks passed. The wider suite passed 55 of 61 invocations per runtime. The six repeat failures also occurred on the previous main version on PHP 8.4. The audit lists the first failing assertion and remaining verification for each.
- The [demo branch manifest](https://github.com/UIBMS/SiteInternals/blob/f58fbeb6684ac20e2764c81cc6a78bc3ece11997/ci/demo/preview-release.json) still targets v0.0.200. The owner handles installation. The v0.0.214 review and merge used local fixtures only. Installed site versions require separate verification.

## Next work

**Proposed v0.0.227 — SRV-10 verification of Files & Directories protections.** Prioritize Apache, Nginx and LiteSpeed Enterprise. Preserve the existing interface and zero-configuration requirement.

1. Test directory listing, uploads PHP blocking and sensitive file protection independently on isolated hosts. Confirm normal asset delivery.
2. Distinguish host protection from plugin rules. Verify that disabling each control preserves unrelated rules and existing host protections.
3. Record direct and proxied results per server. Keep unavailable native environments open. Carry failure recovery into SRV-11 and performance measurements into SRV-12. Track coding standards separately.

## Scope and acceptance

- The [ten approved decisions](PRINCIPLES.md) and [roadmap](ROADMAP.md) remain the scope references. DIA-00 through DIA-07 are complete. DIA-08 runtime acceptance, DIA-09 safe remediation, DIA-10 export acceptance and DIA-11 release validation remain open. Commercial packaging and pricing are proposals.
- Keep recurring cleanup stopped. CFG-07, live diagnostic runs, repairs, deployment and public distribution require the applicable owner direction. Follow the [CI policy](CI-POLICY.md) for manual validation.
- Release review still includes multisite, restricted hosting, server rules, full official Plugin Check, production performance, physical devices, accessibility, licensing metadata and corresponding source. Earlier history and operational limitations are preserved in the [complete previous status record](https://github.com/UIBMS/SiteInternals/blob/aba5e79dd5a75ce1df3f5d28b20862718f9330b2/project/STATUS.md) and [handover index](handovers/README.md).
