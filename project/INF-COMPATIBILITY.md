# Proposed roadmap for cross-host compatibility

[Next host validation](NEXT-ROADMAP.md) adds HAR-14 and QA-07. Compare provider readings with independent account evidence, including restricted hosts. Track the [Windows filesystem failure](handovers/INFRA-0.0.266.md) separately from host acceptance.

31 December 2026 · [v0.0.260 local implementation](handovers/INF-0.0.260.md) · Live verification deferred · [Master roadmap](ROADMAP.md) · [Capability model](INF-DISCOVERY.md)

Select installations for distinct evidence. Record the observed stack for each run. A provider listing, simulated log, local parser test or successful installation alone cannot establish compatibility.

## INF-WASM — Separate hosted and browser WebAssembly

The owner installed WordPress and Site Internals on Wasmer. The earlier read-only v0.0.254 review reported working PHP, OPcache, MySQL, plugin information and history. CPU, memory, OS, filesystem and quota measurements were unavailable. That observation concerns visibility on one installation. It establishes neither a platform-wide limitation nor acceptance of v0.0.255.

Repeat with an identified build. Check sandboxed PHP, virtual paths, permitted writes, persistence across requests and restarts, outgoing and loopback requests, cron and AJAX. Verify useful panels remain visible and gaps are explained. Compare separately with browser-based WordPress Playground, including reload and storage mode. Isolate runtime effects from database differences.

## INF-IIS — Native Windows acceptance under SRV-08 and WSI-06

[First native review](handovers/IIS-2026-12-31.md) confirmed IIS 10 with PHP FastCGI and MariaDB on one installation. [IIS-01–07](IIS-ROADMAP.md) cover remaining issues. Repeat the comparison on Linux and Wasmer under INF-VALID.

For replication use a real Windows Server installation serving WordPress through Microsoft IIS, PHP FastCGI and MySQL or MariaDB. Verify custom plugin upload, writable site storage and database access first. ASP.NET branding, Linux App Service or SQL Server alone cannot prove this combination. Use a local Windows VM with IIS if free hosting cannot supply it.

- Confirm Windows and IIS versions, PHP SAPI, 32/64-bit runtime, Windows extensions, application pool identity boundaries, recycling and visible resource limits. Separate FastCGI processes from PHP-FPM assumptions.
- Check drive letters, backslashes, path case, temporary paths, NTFS access, disk space and quotas. Verify CPU, RAM and process counters only where exposed.
- Check IIS URL Rewrite, permalinks, static mappings, upload execution restrictions, directory listings and sensitive-file protections. Distinguish inherited and site-owned web.config behavior. Avoid Apache .htaccess assumptions. Keep discovery read-only.
- Compare permitted W3C logs, response classification including HTTP 101, direct and proxied requests, AJAX, errors and unavailable controls. Preserve protection warnings. A W3C fixture alone leaves native acceptance open.

## INF-BSD — FreeBSD

Try Serv00 first for an independent OS comparison. Verify OS hints, filesystem paths, permissions, quotas, CPU/load, memory, processes, network counters and scheduler availability without requiring Linux /proc, /sys, cgroups or shell access. Distinguish jail or account boundaries from physical host totals. Repeat with restricted PHP functions and record unknowns.

## INF-SQLITE — WordPress database compatibility study

Compare Playground with MySQL and MariaDB controls. Record the active WordPress database integration and actual engine. Review settings, reads, schema creation and upgrades, dialect-specific metadata and maintenance SQL, transactions, locks, history and cleanup on disposable data. Verify graceful behavior before any incompatible query runs, including activation. Document unsupported features and preserve working diagnostics. DEC-09 still governs plugin storage. A new SQLite storage engine, object cache, conversion or migration needs a separate decision.

The [DBE-01–08 proposed database roadmap](DBE-ROADMAP.md) extends this study. DBE-03 supplies MySQL, MariaDB and Percona controls. DBE-04 targets SQLite parity where safe. DBE-05 evaluates PostgreSQL adapters and DBE-06 covers managed and distributed routes. Record each engine, adapter and host combination separately under DBE-08 and INF-VALID. Limited SQLite mode remains the baseline until verified.

## INF-COMPAT — Candidate environments

The following are leads from the discussion, grouped by the question to test. Verify current eligibility, region, account inactivity, duration, payment requirements, traffic, PHP functions, plugin upload limits, storage, database and egress before use. Prefer free access. Do not incur charges or create accounts from this plan. Record actual versions and panel evidence. Deduplicate identical backends.

| Candidate group | Intended comparison |
|---|---|
| Wasmer and WordPress Playground | Hosted serverless WebAssembly versus browser PHP and SQLite |
| Serv00 | FreeBSD, DevilWEB and optional SSH availability |
| GoogieHost, x10Hosting | LiteSpeed Enterprise, CloudLinux limits and DirectAdmin where confirmed |
| HelioHost, alwaysdata | Plesk versus managed Linux with configurable runtimes |
| InfinityFree, ByetHost, ProFreeHost, AeonFree | Restricted shared hosting, VistaPanel and possible shared iFastNet infrastructure |
| AwardSpace, WebHostMost, FreeHosting, Freehostia, FreeHostingNoAds | Custom panels, restricted PHP, conventional or clustered hosting and small database quotas |
| MonsterASP.NET, Namhost, myASP.NET, Somee | Native IIS candidates in that order. Check Plesk on Namhost, trial expiry on myASP.NET and PHP plus MySQL availability on Somee |
| Oracle Cloud, Google Compute Engine, Microsoft Azure | VPS, ARM64 versus AMD64, Windows versus Linux, App Service and separate database costs |
| Render, Koyeb, Google Cloud Run | Container sleep, ephemeral storage, serverless scaling and persistent database requirements |
| Red Hat Developer Sandbox | Temporary OpenShift and Kubernetes limits |
| TasteWP, WPSandbox, InstaWP, SupportHost | Temporary installs, PHP versions, multisite, managed hosting and Apache versus LiteSpeed with cPanel |

For MonsterASP.NET, recheck the discussed Windows Server 2025, IIS 10, PHP 8.x and MariaDB 10.10 combination. Verify the advertised 256 MB memory, 5 GB storage, 1 GB database, dedicated pool, monitoring, architecture switch, Germany location, WordPress installer, FTP/SFTP, free subdomain, SSL request, advertising and card requirements before selection. These are screening questions only.

Suggested sequence for broad coverage is Serv00, GoogieHost, HelioHost, InfinityFree, alwaysdata, x10Hosting, Playground, Oracle Cloud and SupportHost, with Wasmer as a repeat comparison. Use the existing IIS installation for follow-up where authorized. Reuse existing shared and Ubuntu/Nginx installations where authorized.

| Coverage axis | Variants to record |
|---|---|
| Mandatory SRV servers | Apache, Nginx and native LiteSpeed Enterprise individually |
| Secondary SRV targets | OpenLiteSpeed separately, Angie, Microsoft IIS, Lighttpd |
| Exploratory alternatives | Caddy, FrankenPHP, OpenResty |
| OS and isolation | Ubuntu, Debian, AlmaLinux, CloudLinux, Alpine Linux in a container, FreeBSD, Windows, shared accounts, VPS, containers, Kubernetes, serverless and browser sandbox |
| Runtime and network | ARM64/AMD64, PHP 7.4 compatibility target and supported modern PHP, restricted and unrestricted permissions, direct origin, reverse proxy and CDN |
| WordPress and storage | Single site and multisite, MySQL, MariaDB and exploratory SQLite, persistent and ephemeral filesystems |

## Common checklist

1. Record plugin build, WordPress, OS, architecture, panel, server, PHP version and SAPI, database, topology and permissions. Compare first discovery and rescan against independently visible evidence.
2. Check CPU, RAM, swap, disk, inodes, I/O, quotas, processes, network and account limits. Exercise disabled functions, missing extensions, execution limits, filesystem permissions, OPcache, object cache and persistent storage.
3. Check database diagnostics and optimization eligibility, web server detection, scoped logs, security rules, URL controls and origin versus edge evidence. Reuse SRV-10 and WSI-14 for protected routes, rotation, monitoring, public protocols, TLS, caching and timing.
4. Verify activation, upgrade, settings retention, module disable/enable, deactivation, recovery, role boundaries, AJAX navigation, background jobs and manual Plugin Inspector performance. Compare frontend time, memory, queries, assets and network work with the plugin disabled. Record scanner throughput and interruption behavior separately.
5. Exercise restricted, unavailable, inapplicable, pending, stale and restored states. Check mobile, desktop, keyboard navigation, reports and history. Require no PHP errors, broken screens, false success, lost warnings or cross-tenant exposure.

## INF-VALID — Evidence and decision

Use one row per capability and environment. Attach sanitized evidence to the applicable existing milestone. Keep missing access and untested combinations open.

| Build / date / host ID | Stack and scope | Check and expected result | Observed value, source and time | UI and fallback | Outcome and follow-up |
|---|---|---|---|---|---|
| [v0.0.260](handovers/INF-0.0.260.md) · 2026-12-31 | WASM, Windows, FreeBSD, SQLite, shared hosting | Validate against local evidence and controls | No live observations for this build | Limited SQLite route, compatibility panel | Untested on native hosts |
| [v0.0.259](handovers/INF-0.0.259.md) · 2026-12-31 · local | Node, simulated UI | Missing, zero and restored readings | 12 visibility assertions, 6 navigation cases, 20 runtime combinations | Local fallback checks only | Pass locally. Native hosts untested |

Use pass, fail, blocked, untested or inapplicable with a reason. A correct fallback can pass while native collection remains unverified. Repeat after access changes. Link defects and retests. Compare each mandatory server independently against SRV-10 and [WSI-14](handovers/WSI-14-2026-12-30.md), then report coverage, overhead, regressions and outstanding gaps for owner review before support claims. No live checks, automated CI, deployment or release are authorized here.
