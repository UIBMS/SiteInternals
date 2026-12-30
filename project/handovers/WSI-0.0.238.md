# Web Server · v0.0.238

Combined WSI-10 through WSI-13 on [v0.0.237](WSI-0.0.237.md). WSI-14 has local evidence only. No deployment, server changes or CI.

## Where to look

- **Cache & errors** shows WordPress object-cache state separately from site cache outcomes over the last 15 minutes. A loaded Apache cache module indicates availability only. HIT ratio uses HIT and MISS. Expired, stale, updating and revalidated outcomes need recognized log evidence.
- **Public connection → Check connection → Cache evidence** uses the existing manual homepage request. Cloudflare, LiteSpeed, FastCGI, proxy and generic X-Cache outcomes are header reports. Varnish, Apache mod_cache-compatible hints, Cache-Status and Age cannot independently prove which server served a page. Raw cache keys, host IDs and header values are excluded. No new public requests.
- **Cache & errors** also shows aggregate upstream attempts, final upstream 5xx, single numeric upstream durations, upstream timeouts, refused or reset connections and invalid headers. Error message groups are heuristic and may overlap. Only aggregates leave the log parser. Existing site boundaries and tail limits remain. A timed JSON record may supply upstream_status and upstream_time or upstream_response_time. Multiple timing values are excluded from the mean. No extra fields are assumed on common logs.
- **Performance history → Start comparison** samples visible layers immediately and then once per minute while the document is visible. The server monitor and comparison replace each other. The header can stop the comparison from any category. Stop then Clear removes rows. Leaving Web Server destroys the in-memory comparison. No scheduled history, new tables, persistent reports or new background work. Longer retention would need separate opt-in, expiry controls and owner approval. The existing per-user request-rate transient still expires after 15 minutes.
- Select two readings for independently scaled graphs, UTC observations and counts of changes in the same or opposite directions. Only adjacent observations 50–70 seconds apart with both readings count. These are associations. Server and pool counters may include other tenants and site windows overlap. No inferred causality. WordPress time and query count cover this admin request before probes. Database sampling uses the existing read-only collector (up to three fixed queries). Native PHP-FPM availability depends on fpm_get_status. No pool identities or process records are returned. Disabled PHP, database and core modules omit their respective readings. Shared counters require host authorization.

## Local checks and next acceptance

PHP 8.2 syntax for all 169 src files and the entrypoint, JS syntax, WordPress fixture checks for module and capability denial, invalid nonces and disabled layers. The TLS fixture verified cache hints and redaction. JSON, common, W3C and error fixtures covered timing, retries, status grouping and missing data. One synthetic 4,193,993-byte access buffer with 11,881 records took 75 ms locally with 6 MiB process peak. This excludes WordPress and disk I/O. Truncated and over-limit inputs were withheld.

Chromium fixtures exercised AJAX navigation, all nine views and accordion controls at 320, 390, 768, 1440 and 1499 pixels. Simulated polling covered a 12-row limit after 14 samples, opposite changes, switching metrics, clearing, stopping and preserving history on monitor refresh. Mobile checks were repeated after stacking selectors.

Next WSI-14 work requires authorized direct/proxied shared hosting and VPS checks, real PHP-FPM, database restrictions, live rotation, a full timed visibility and navigation cycle, module lifecycle, PHP 7.4 and supported modern runtimes, WPCS and Plugin Check. Only PHP 8.2 CLI was available here, without tokenizer, SimpleXML or XMLWriter. Keep earlier live acceptance items open.

Package site-internals-0.0.238.zip · 804 files · SHA-256 `f2d06457821b1c12f6d705f63a7d4321e343d7b3d5743d6de4a0f85227e0692c`.
