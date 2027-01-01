# HAR-01 · Hosting account discovery research

1 January 2027 · Research in progress · [Next roadmap](../NEXT-ROADMAP.md) · [Stable baseline](INFRA-0.0.266.md)

## Evidence and limits

The owner-provided HAR-01 JSON was captured at 10:01:36 UTC on the Linux shared-host test site. Earlier probes supply context where noted. This is a standalone experiment outside the plugin. No production provider or cross-host acceptance is implied.

The effective account home check passed. The readable account-specific file `~/.cpanel/datastore/_Cpanel::Quota.pm__<account>` contained 81 bytes of JSON with VERSION 2.5 and a six-element data array. Its modification time was 10:01:13 UTC, 23 seconds before capture. The field interpretation below is provisional.

| Index | Raw value | Candidate meaning |
|---|---:|---|
| 0 | 1963782144 | Used bytes, about 1.83 GiB |
| 1 | 42949672960 | Limit in bytes, 40 GiB |
| 2 | 40985890816 | Remaining bytes, about 38.17 GiB |
| 3 | 72215 | Used inodes |
| 4 | 500000 | Inode limit |
| 5 | 427785 | Remaining inodes |

Both sums match exactly. Inferred utilization is 4.57% for storage and 14.44% for inodes. Arithmetic alone cannot verify units, field order, plan enforcement or refresh cadence. No panel comparison was supplied. The cache read itself needed no panel token, shell or directory traversal.

## Other measurements

- LiteSpeed SAPI, PHP 8.4.29, 512M per-script memory limit and 60 seconds maximum execution. Earlier probes reported no open_basedir restriction and available process functions.
- Filesystem total 3,786,550,108,160 bytes and free 385,423,024,128 bytes. Earlier mount evidence suggested ext4 and user quotas. These are filesystem measurements only.
- Process soft/hard limits were 1,400/1,500 processes, 524,288/524,288 descriptors, 8 MiB/unlimited stack, 8/8 MiB locked memory and zero core dumps. Data, total memory, RSS, CPU time and file size reported unlimited at this layer. Account allocations remain unknown.
- MariaDB 11.4.14 reported a server ceiling of 500 connections, global user default 20 and session user limit 20. Estimated schema size was 9,551,872 bytes (9.11 MiB). These are separate from active connection counts, account storage quotas and individual WordPress table ownership.
- Earlier evidence indicated CloudLinux/CageFS. Live cgroup v1 membership placed CPU, CPU accounting, memory and PIDs in the account-associated LVE group. Block I/O belonged to the web service and cpuset to root. No matching controller mounts or readings were visible. Cached mount names cannot establish current access. LVE list and usage were unreadable. Account RAM, CPU, throughput, IOPS, entry processes, process allocation and resource faults remain unresolved.
- Earlier UAPI attempts exited 2 with no JSON. The local client was visible but the backend was inaccessible and explicit user selection failed under ordinary privileges. The final probe skipped four panel calls. Native quota execution was unavailable. Earlier short disk and inode scans timed out. The supplied final JSON contains neither home scan result, so no independent totals can be claimed.
- Earlier environment hints included Redis, Memcached, Imunify360, Monarx, Backuply, Softaculous, WP Toolkit, PHP Selector, SitePad, Passenger, PostgreSQL and New Relic. Treat these as leads only. Record detected, available, configured, active, connected, restricted and unknown separately with independent evidence for each.

## Acceptance checklist

- [ ] Compare all six fields, units and timestamps with the same account’s panel. Account for rounding, changing usage and inclusion of mail, databases or other sites.
- [ ] Repeat across time with and without a panel login. Measure update lag and determine a defensible stale threshold.
- [ ] Reproduce on independent cPanel hosts and versions, including accounts with no cache, unlimited quotas, exhausted limits and suspended accounts where authorized.
- [ ] Validate non-root identity, home containment, file ownership, regular file type, symlink rejection, bounded reads, schema, integer ranges and arithmetic. Test malformed, changed, future-dated, stale and unknown-version inputs. Never deserialize executable data.
- [ ] Compare supported native quota sources, account-scoped LVE evidence and optional authorized API results. Record denials and conflicts. Keep unrelated users, paths and secrets out of fixtures and exports.
- [ ] Confirm missing evidence does not become zero, unlimited or a success state. Verify cost, adaptive display, WPCS and Inspector compliance before enabling a provider.

Next evidence needed is a time-matched panel comparison. Keep sample figures out of product defaults and retain only sanitized fixtures. Remove temporary probes from test sites after use.
