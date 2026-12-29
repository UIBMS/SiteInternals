# Site Internals v0.0.234 — Web Server

The owner approved a combined implementation and separate Infrastructure > Web Server page. This supersedes the earlier WSI inventory-only next step. It does not close all WSI roadmap milestones.

The Infrastructure module owns web_server. The screen requires manage_options and view_site_health_checks, plus super administrator access on multisite. It reuses authenticated AJAX navigation and loads page-specific assets. Categories switch locally. No background collection, default frontend hooks, server selector, theme selector, server configuration changes or database migration.

## Reading sources

The default page uses the existing ServerDetection, allowed request fields, exported TLS metadata and available Apache functions. Request protocol and TLS are for the observed hop. A banner does not certify the origin. Missing values are grouped in Unavailable readings. The percentage is field coverage, not a health score.

Optional PHP filter uibms_site_internals_web_server_snapshot receives an empty array and the detected server family. Trusted integrations may return any of the following items. No URLs, credentials or log paths are accepted. No automatic endpoint discovery or log traversal.

- status — fresh authorized server-wide Apache mod_status auto text, Nginx stub_status text or single-worker LiteSpeed report up to 64 KiB. Do not pass an individual worker as server-wide on multi-worker systems.
- minutes — up to 12 complete minute request counts, oldest first, as nonnegative integers. Peak and mean require all 12.
- site — current-site aggregates for the past 15 minutes only. Optional numeric keys requests, 2xx, 3xx, 4xx, 5xx, 404, 403, 429, 500, 502, 503, 504, bytes, mean_ms, median_ms, p95_ms, p99_ms, slow (over one second), hits, misses, bypass, critical, errors, warnings, permission and timeouts. Omit unknown fields. No raw log records.

## Validation

Local PHP 8.2 and JavaScript syntax checks, simulated host rendering, permission and module denial, desktop and mobile Chromium AJAX fragment navigation, category and accordion checks. No CI, deployment or live server verification. Native host acceptance, full WPCS and Plugin Check review remain outstanding.
