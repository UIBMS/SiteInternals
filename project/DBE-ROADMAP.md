# Database engine detection and compatibility

[DBI-01–16](NEXT-ROADMAP.md) consumes DBE engine and permission evidence for account limits, workload analysis and safe guidance. DBE retains ownership of adapter compatibility.

**Proposed · 1 January 2027 · DBE-01 through DBE-08**
[Master roadmap](ROADMAP.md) · [Discovery](INF-DISCOVERY.md) · [Host matrix](INF-COMPATIBILITY.md) · [IIS](IIS-ROADMAP.md)

## Product decision requested

Keep each Site Internals feature usable wherever its own dependencies work. For example, on a PostgreSQL-backed site, PHP monitoring, Web Server information and Plugin Inspector should remain accessible when their storage, permissions and other requirements are satisfied. If history cannot be written, offer a current reading where safe and explain why history is unavailable.

The [v0.0.264 review build](handovers/AUD-FIX-0.0.264.md) includes limited SQLite detection and lifecycle safeguards. It does not establish full SQLite compatibility or general module availability on alternate engines. Native acceptance remains open. This proposal assigns no release, changes no alpha gate and authorizes no implementation, migration, provisioning, deployment or CI.

## Candidate matrix

Priorities guide investigation. Each deployment needs evidence for the exact engine, adapter and version. A compatible wire protocol alone cannot establish SQL or maintenance support.

| Engine or service | WordPress route to investigate | Priority and boundary |
|---|---|---|
| MySQL | Native WordPress, standard connection | Essential control |
| MariaDB | Native WordPress, distinguish compatibility version prefixes | Essential control with separate lifecycle evidence |
| SQLite | Community SQLite Database Integration, Playground and recognized adapters | High, expand beyond limited mode subject to validation |
| PostgreSQL | PG4WP database drop-in | Medium, research first |
| Percona Server for MySQL | MySQL-compatible distribution | High, verify vendor differences |
| Amazon Aurora MySQL | Managed MySQL-compatible endpoint | High, verify restrictions and reader versus writer |
| TiDB | Distributed MySQL-compatible endpoint | Medium, check metadata, transactions and dialect gaps |
| CockroachDB | Experimental PostgreSQL-compatible route via an adapter | Low, feasibility unverified |
| Microsoft SQL Server | Historical community adapters | Low, reassess maintenance and compatibility before trials |
| Oracle Database | No mainstream WordPress primary adapter identified | Very low, research only |
| MongoDB | No mainstream WordPress primary adapter identified | Very low, research only. Separate auxiliary uses from primary storage |

Reference points from the discussion are [WordPress requirements](https://wordpress.org/about/requirements/) (MySQL 8.4+ and MariaDB 10.11+ recommendations), [SQLite Database Integration](https://wordpress.org/plugins/sqlite-database-integration/) and [PG4WP](https://github.com/PostgreSQL-For-Wordpress/postgresql-for-wordpress). Recheck requirements, maintenance and release dates before validation. Keep recommended versions separate from minimum requirements and support dates.

## Proposed batches and acceptance criteria

### DBE-01 — Database engine and adapter detection

Identify the WordPress database class, active drop-in or custom route, reported SQL dialect, underlying vendor, engine version and adapter version independently. Use allowlisted local signals and normalized version evidence. Show lifecycle phase with dated references and mark stale, ambiguous or conflicting evidence unverified. A drop-in may route several connections. Avoid guessing from PHP extensions, hostname, web server, hosting brand or a MySQL-style banner alone.

Accept when standard, translated, routed and unknown fixtures retain distinct identities. Detection must precede incompatible bootstrap and lifecycle queries.

### DBE-02 — Database capability discovery

Extend INF-CAP and the explicit initial scan and rescan. Record evidence source, scope, timestamp, confidence and reason per capability. Check read access, table and index metadata, available monitoring metrics, schema operations, transactions, locks, write permissions and each maintenance operation separately. Distinguish unsupported, denied, skipped, unknown, partial, stale and measured zero. Read-only discovery must never attempt a write to prove permission.

Accept when a denied metadata query leaves independent reads usable, failed counts cannot imply a healthy database and stale snapshots grant no authority. Invalidate observations after engine, route, adapter, site or relevant environment changes.

### DBE-03 — MySQL, MariaDB and Percona differentiation

Build comparable profiles for server identity, vendor lifecycle, versions, engines, collations, variables, status counters, table estimates, index sizes and reusable space. Check privileges, lock semantics and per-table eligibility for analyze, optimize, repair and cleanup. Keep server-wide counters distinct from site or account usage.

Accept when equivalent readings agree with native controls, version prefixes are normalized and missing privileges never trigger a fallback write or false exact total.

### DBE-04 — Full SQLite compatibility target

Extend INF-SQLITE on disposable Playground and persistent WordPress SQLite installations. Review translated SQL, schema creation and upgrades, options, history, reports, monitoring, automation, locks, transactions, single-writer contention, persistence and recovery. Trace activation, existing settings, deactivation, reactivation, uninstall and return to the original route. Preserve grants policy, security recovery and user choices. Document unsupported operations explicitly.

Accept capability by capability. Exercise restarts, read-only storage, busy writes and rollback. Keep limited mode until proven safe. Enabling a different WordPress database can expose a separate empty site. Never assume automatic migration or synchronize data between stores.

### DBE-05 — PostgreSQL compatibility research

Evaluate PG4WP maintenance, licensing, supported WordPress and PHP versions, installation and routing. Compare identifier quoting, generated IDs, booleans, date handling, upserts, metadata, transactions, locks and error behavior. Inventory direct SQL and classify each module as usable, adaptable or blocked. Assess CockroachDB separately only if a viable route exists.

Deliver a reproducible feasibility report, dependency list and go or defer decision. Verify independent PHP, Web Server and Inspector paths without promising PostgreSQL support.

### DBE-06 — Cloud and distributed database detection

Study Aurora MySQL, TiDB and custom proxy, replica and clustered routes. Separate observed endpoint, vendor and topology. Check reader restrictions, lag, failover, consistency, distributed locks and provider-only metrics. Use existing authorized evidence only. No credential collection, cloud API connections, endpoint probing or paid resources.

Accept when opaque proxies stay unverified, reader evidence cannot authorize writer operations and a route change invalidates prior eligibility.

### DBE-07 — Adaptive database interface and maintenance safeguards

Apply INF-UI and INF-ADAPT across Overview, Infrastructure, Database, Security, Site Health, PHP, Web Server, Inspector, scheduling, exports and reports. Retain the normal interface and AJAX navigation where safe. Hide confirmed unavailable measurements from primary charts and list reasons and recovery steps in the availability panel. Preserve useful partial data, live recovery, module preferences and monitoring sessions. Label estimates, provenance and last observation.

Recheck capability, module state, administrator permission, nonce, current route and operation prerequisites on the server for every requested action. Gate background tasks independently. Fail closed for uncertain writes. Stop on failed recounts and never record false completion. Never translate an unsupported maintenance command into another operation automatically.

Accept when desktop, mobile, direct requests and background paths agree, rescans recover readings and unrelated modules remain available without unsafe storage access.

### DBE-08 — Cross-engine validation and decision

Feed results into INF-VALID. Use MySQL and MariaDB controls, then Percona, SQLite, PostgreSQL and available managed or distributed candidates. Record untested combinations and blockers. Cross-check IIS, Linux hosting, FreeBSD, shared hosting, browser Playground and hosted WebAssembly independently of database identity.

For each run record plugin, WordPress, PHP, engine and adapter versions, route, scope, permissions, topology, sample date, expected and actual results, redacted evidence and recovery outcome. Cover clean installs, upgrades and retained policies, single site and multisite, denied access, zero and partial results, concurrent scans, stale caches, outages, reconnects, maintenance failure and lifecycle restoration. Restrict destructive scenarios to authorized disposable copies.

Publish a per-feature matrix of verified, limited, unsupported and unverified outcomes, defects, retest steps and rollback guidance. Review WPCS, Plugin Inspector, privacy and default-request overhead before recommending support. No automatic CI or live testing is scheduled.

## Dependencies and boundaries

Start with DBE-01 and DBE-02. Use DBE-03 as the control for DBE-04 through DBE-06. Integrate verified capabilities in DBE-07 and close individual claims through DBE-08. A failed or deferred adapter study can leave a documented limited route.

DEC-09 continues to govern plugin storage. No new SQLite database for Site Internals, SQLite Object Cache, database replacement, schema conversion or data migration is included. Keep discovery bounded and local, with no routine frontend probes. Exclude credentials, connection strings, raw SQL, private paths and raw records from stored evidence. Register any future persistent resource and its lifecycle, cleanup and fixture in the Module Registry before implementation merges.
