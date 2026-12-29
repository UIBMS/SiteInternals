# Web Server · v0.0.235

This corrects the missing native collection in [v0.0.234](WSI-0.0.234.md). Its trusted snapshot filter still takes precedence for supplied sources. The page uses the existing module, administration permissions and AJAX navigation. No server changes, shell commands, frontend collection or scheduled tasks.

## Site readings

Open Infrastructure → Web Server. Site traffic covers the last 15 minutes of available records. A short or newly created log may cover less. On single sites the reader checks matching domain logs in protected Virtualmin, Apache domlogs and Plesk locations. The document root, site directory and account ownership must match. Without POSIX, discovery requires a domain-named home with matching ownership. Never use a shared log for site data. A host can define UIBMS_WS_ACCESS_LOG and UIBMS_WS_ERROR_LOG as absolute paths to dedicated local regular files in trusted configuration. Automatic log reading is disabled on multisite. PHP restrictions still apply.

- JSON with ISO time, status, body_bytes_sent or bytes_sent and request_time in seconds supports all 19 traffic readings when requests are present. Cache outcomes require HIT, MISS or BYPASS. Standard combined logs lack timing. IIS W3C needs a Fields header with date, time and sc-status. Its time-taken is milliseconds and sc-bytes represents sent bytes.
- Timestamped error logs default to UTC. UIBMS_WS_LOG_TIMEZONE can specify the log timezone. Permission and timeout counts use matching text.
- Tail limits are 4 MiB for access and 512 KiB for errors, including uncompressed .1 rotation. The access reader rejects malformed records, over 30,000 lines or an unresolved truncated window. No raw lines appear in the UI or transient.

## Server-wide sampling

Use Monitor server only with host authorization. It reads once and then every minute while visible. Navigation and Stop monitoring end sampling. Per-admin transient counters expire after 15 minutes. Rates use near-minute deltas normalized to 60 seconds. Gaps and counter decreases reset history. Peak and mean require 12 intervals.

- Nginx defaults to 127.0.0.1 port 8085 /nginx_status. Angie uses port 80. Apache and lighttpd use port 80 /server-status?auto. UIBMS_WS_STATUS_PORT accepts an integer. The HTTP reader skips configured WP proxies and follows no redirects.
- LiteSpeed and OpenLiteSpeed use readable fresh worker reports under /dev/shm/lsws/status or /tmp/lshttpd. Multi-worker limits are withheld. Verify report coverage on the target host.
- UIBMS_WS_STATUS_FILE can instead identify a fresh local native status file for a supported parser. No generic IIS worker collector. TLS details require server-provided variables. Unsupported fields may stay unavailable.

## Verification

Local PHP 8.2 and JavaScript syntax, simulated Nginx counters and timed JSON, common and W3C logs, errors, incomplete input, access denial, desktop and mobile Chromium AJAX navigation, category switching, accordions and monitor controls. No CI, deployment or live PHP-FPM verification. Real hosting, WPCS and Plugin Check acceptance remain open.
