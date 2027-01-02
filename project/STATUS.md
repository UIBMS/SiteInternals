# Current project status

**v0.0.290 ACR-13–18** · [Inspector results, open reviews and validation](handovers/ACR-0.0.290.md). Eight reviews remain, including one high-priority POST review. No confirmed findings. Finish active scans before updating and run a fresh inspection afterward. Live acceptance pending.

**v0.0.289 ACR-08–12** · [Inspector checks, remaining reviews and update instructions](handovers/ACR-0.0.289.md). Local self-inspection found 12 review items, 13 verified exceptions and zero confirmed findings. Live acceptance pending. Finish active scans before updating and run a fresh inspection afterward.

**v0.0.288 RDR-01–03** · [Redesign repairs and checks](handovers/RDR-0.0.288.md). Local WPCS and QualityRules clear. Inspector has 18 reviews and seven verified exceptions. Live acceptance pending. Next is ACR-08.

**v0.0.287 UI redesign baseline** · [Findings, Site Information & Settings redesign](handovers/UI-REDESIGN-0.0.287.md) (`v0.0.282`–`v0.0.287` merged into `main`). Live-verified through `v0.0.286` on `btcy.eu`; `ACR-08` request/nonce audit remains next.

**v0.0.281 stable baseline** · [ACR-07 verified exceptions](handovers/ACR-0.0.281.md) includes [ACR-05 and ACR-06](handovers/ACR-0.0.280.md). Next is ACR-08 v0.0.282, request handling and nonce verification.

**v0.0.279 stable baseline** · [ACR-04 Inspector runtime isolation](handovers/ACR-0.0.279.md). Owner accepted on both websites.

**v0.0.278 stable baseline** · [ACR-02 and ACR-03](handovers/ACR-0.0.278.md). Owner confirmed both websites work. Proposed next batch is the remaining ACR-04 runtime isolation work.

**v0.0.277 stable baseline** · [Inspector source viewer](handovers/VIEWER-0.0.277.md). Owner confirmed both websites work.

**v0.0.276 stable baseline** · [Plugin Check follow-up](handovers/PC-0.0.276.md). Owner confirmed both websites work.

**v0.0.275 ACR-01 and partial ACR-04** · [Decoding and runtime isolation](handovers/ACR-0.0.275.md). Inspector reports 23 review items and two verified exceptions from 41 raw observations. Live acceptance pending.

**v0.0.274 CMP-09 review build** · [All 45 reports reviewed](handovers/CMP-0.0.274.md). Five resolved. Inspector retains 40 profile reports across 24 review items. WPCS is clear with one new documented exception. Live acceptance pending.

**v0.0.273 CMP-07 and CMP-08 review build** · [Runtime and PHP quality checks](handovers/CMP-0.0.273.md). 45 reports remain after overlap, including one WPCS warning. Live acceptance pending.

**v0.0.272 CMP-05 and CMP-06 review build** · [Local streams, warning handling and verification](handovers/CMP-0.0.272.md). 94 reports remain after overlap, including 18 native file reports. Live acceptance pending.

**v0.0.271 CMP-04 review build** · [Database changes and verification](handovers/CMP-0.0.271.md). Two writer reports remain. Live acceptance pending.

**v0.0.270 CMP-01–03 review build** · [Changes, counts and remaining checks](handovers/CMP-0.0.270.md). Formatting and documentation categories clear. Seven request and login findings remain across four locations. Keep v0.0.268 as the accepted baseline.

**v0.0.269 HAR storage review build** · [Implementation, local checks and open gates](handovers/HAR-0.0.269.md). Compare provisional quota readings with the hosting panel and resolve outstanding compliance findings before promotion.

**v0.0.268 stable baseline** [DBE-01 and DBE-02 handover](handovers/DBE-0.0.268.md). Owner accepted on both sites. Infrastructure scan headings belong only in Settings > Infrastructure.

**v0.0.266 stable baseline** [Infrastructure handover](handovers/INFRA-0.0.266.md). Accepted on btcy.eu and uibms.com.

**Next planning checkpoint** · [56 proposed batches](NEXT-ROADMAP.md) · [HAR-01 evidence and checklist](handovers/HAR-01.md). Compare cPanel cache fields against the same account’s dashboard. Resolve the Windows duplicate-counting and symlink test failure recorded in the stable handover. No software version change or release approval.

**v0.0.264 · AUD-FIX-01–04 combined review build** [Verification and pending acceptance](handovers/AUD-FIX-0.0.264.md). All twelve audit findings have implementation changes. Native host acceptance remains open.

**v0.0.263 · AUD-FIX-03** [Implementation and verification](handovers/AUD-FIX-0.0.263.md).

**v0.0.262 · AUD-FIX-02** [Implementation and verification](handovers/AUD-FIX-0.0.262.md).

**v0.0.261 · AUD-FIX-01** [Implementation and verification](handovers/AUD-FIX-0.0.261.md).

**v0.0.260 · Platform compatibility** [Local implementation and pending audit matrix](handovers/INF-0.0.260.md). No native acceptance claimed.

**v0.0.259 · INF-ADAPT** [Cross-module availability and local INF-VALID checks](handovers/INF-0.0.259.md). Native acceptance remains open.

**v0.0.258 · INF-CAP, INF-SCAN and INF-UI** [Package, scope and pending host verification](handovers/INF-0.0.258.md).

Stable baseline · [UIBMS/SiteInternals](https://github.com/UIBMS/SiteInternals) · repository ID 1481107686

**Stable baseline [v0.0.255](https://github.com/UIBMS/SiteInternals/tree/v0.0.255).** The owner confirmed the tagged Site Health V9 package on btcy.eu and uibms.com. Continue development from main, which also retains the administrator documentation from #519. [Release handover](handovers/HEALTH-0.0.255.md).

The [v0.0.248 resource inventory](handovers/MODULES-0.0.248.md) remains read-only. Factory reset is deferred.

Read the [v0.0.214 security controls and code audit](handovers/AUDIT-0.0.214-2026-12-28.md) for outstanding findings and earlier validation results.

## Current baseline

- [PR #466](https://github.com/UIBMS/SiteInternals/pull/466) merged the module lifecycle and Settings controls, the owner-supplied Database workspace and Inspector reset, recovery and work cleanup through v0.0.211.
- [PR #467](https://github.com/UIBMS/SiteInternals/pull/467) keeps one Findings link under Site Health, adjusts header sizing, preserves the bundled scanner bytes and refreshes the Inspector status, files, coverage, Rated count and average after saving.
- Local WordPress 6.4.3 and MySQL 8.0.46 tests verified preservation of a prior assessment and report on upgrade, zero work rows after completion, desktop and mobile database controls, and immediate module navigation changes. The test covered selected module transitions. Complete module-by-module and real-host acceptance remains open.
- In the v0.0.214 audit, all packaged PHP files parsed on PHP 7.4, 8.3, 8.4 and 8.5. The maintained checks passed. The wider suite passed 55 of 61 invocations per runtime. The six repeat failures also occurred on the previous main version on PHP 8.4. The audit lists the first failing assertion and remaining verification for each.
- The [demo branch manifest](https://github.com/UIBMS/SiteInternals/blob/f58fbeb6684ac20e2764c81cc6a78bc3ece11997/ci/demo/preview-release.json) still targets v0.0.200. The owner handles installation. The v0.0.214 review and merge used local fixtures only. Installed site versions require separate verification.

## Next work

**v0.0.257 · IIS-04–07** [Package and remaining checks](handovers/IIS-0.0.257.md). Native acceptance pending.

**v0.0.256 · IIS-01–03** [Implementation and package verification](handovers/IIS-0.0.256.md). Native acceptance pending. Last owner-confirmed version remains v0.0.255.

**Partial native IIS review.** [Audit and limits](handovers/IIS-2026-12-31.md) · [Seven IIS batches](IIS-ROADMAP.md). Automatic enforcement, routing and full host acceptance remain open. No release change.

**WSI-14 follow-up.** Verify HTTP 101 classification using the new W3C fixture and authorized host evidence. The closed #520 was not merged.

The [six HC batches](handovers/HC-2026-12-30.md) are implemented. No further HC batch is scheduled. The separate acceptance checks below remain open.

**Storage follow-up.** [MySQL and MariaDB upgrade checks](handovers/DBSO-0.0.252.md) passed locally. Full multisite, SQL DELETE restrictions, process interruption, live scheduler dispatch and browser downloads remain open. Back up before upgrading from older formats.

**WSI-14 host acceptance · partial, still open.** [Local host and standards checkpoint](handovers/WSI-14-2026-12-30.md) records Apache/Nginx native parser and loopback proxy checks. v0.0.257 initializes the informational response counter. Native log acceptance remains open. Installed WordPress, remaining hosts and full standards review remain open.

**Public connection acceptance.** Compare browser and PHP protocol evidence, the anonymous public endpoint, TLS verification, redirect and timing behavior on authorized direct and proxied installations. Verify restricted hosts and mobile AJAX with the [v0.0.237 checklist](handovers/WSI-0.0.237.md).

**Server Compatibility acceptance.** Verify navigation, manual checks, result expiry and settings preservation in WordPress on desktop and mobile. Follow the [v0.0.236 checklist](handovers/WSI-0.0.236.md#live-acceptance-pending).

**Web Server acceptance.** Verify PHP visibility of scoped logs, loopback status and LiteSpeed reports on authorized hosts. Check the first and twelfth minutes, rotation, and restricted hosting.

Keep native LiteSpeed Enterprise and the outstanding SRV-10 host combinations open. The [WSI roadmap](ROADMAP.md) follows the SRV compatibility work.

**Proposed work for owner review.** [Infrastructure discovery and cross-host testing](handovers/INF-PROPOSALS-2026-12-31.md) leaves release sequencing and open host checks unchanged.

**Proposed 2027-01-01.** [DBE-01–08 proposed database roadmap](DBE-ROADMAP.md) · [Scope and handover](handovers/DBE-2027-01-01.md). Documentation only. Existing release and host acceptance gates remain unchanged.

## Scope and acceptance

- The [ten approved decisions](PRINCIPLES.md) and [roadmap](ROADMAP.md) remain the scope references. DIA-00 through DIA-07 are complete. DIA-08 runtime acceptance, DIA-09 safe remediation, DIA-10 export acceptance and DIA-11 release validation remain open. Commercial packaging and pricing are proposals.
- Keep recurring cleanup stopped. CFG-07, live diagnostic runs, repairs, deployment and public distribution require the applicable owner direction. Follow the [CI policy](CI-POLICY.md) for manual validation.
- Release review still includes multisite, restricted hosting, server rules, full official Plugin Check, production performance, physical devices, accessibility, licensing metadata and corresponding source. Earlier history and operational limitations are preserved in the [complete previous status record](https://github.com/UIBMS/SiteInternals/blob/aba5e79dd5a75ce1df3f5d28b20862718f9330b2/project/STATUS.md) and [handover index](handovers/README.md).
