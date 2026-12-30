# WSI-14 · v0.0.239

Local validation and repairs on top of [v0.0.238](WSI-0.0.238.md). No CI, deployment, production requests or server edits. Live acceptance is still open.

## Changes

- Reproduced a fatal error when realpath was disabled. Automatic discovery now checks host capabilities before resolving paths or permissions. A trusted explicit site log can still work independently. Restricted sources and failed adapters leave unavailable readings. A throwing adapter does not automatically fall back to another source.
- Read a bounded snapshot of log bytes, check for short reads and inode changes during rotation where supported, and withhold unresolved partial windows. Cap access record length and W3C field count. Accept tabs and multiple spaces, reject duplicate columns and malformed date/time fields.
- Normalize CRLF, reject mixed HTML and trailing Nginx text, stop LiteSpeed parsing before named tenant/application sections, honor proxy and external HTTP blocking, and avoid returning the previous minute on an early sample. Reject invalid transient types. Disable public connection checks if required socket functions are unavailable.
- End session sampling and clear comparison rows and the public report on pagehide, access denial or a changed set of module readings. Guard against stale request completion. Existing categories and UIBMS presentation are retained.

## Evidence

Run `php tests/manual/wsi-14-offline.php` from the repository root. This standalone CLI fixture uses temporary files, local data and stubs. It is not included in the plugin ZIP or wired to a workflow.

- PHP 8.2.32 and 8.4.27 CLI parsed all 732 packaged PHP files. JavaScript syntax passed. Offline fixtures covered six server families, PHP-FPM aggregate filtering, zero counters, rollover and reset, .1 file rotation, malformed, truncated and oversized input, proxy restrictions and failed providers. Additional local fixtures tested disabled functions, database data isolation, nonces and module denial, TLS trust and name failures, redirects, header filtering and cache hints.
- The synthetic 4,193,993-byte log with 11,881 records used 6 MiB process peak and ran in about 91–152 ms in one local run per runtime. This excludes real disk and WordPress overhead.
- Chromium fixtures exercised the nine AJAX views at 320, 390, 768, 1440 and 1499 pixels. A real-time four-minute browser run with a simulated visibility flag verified a visible minute, a skipped hidden interval, resumed sampling and then no sampling after navigation. Browser back showed an empty history. Separate pagehide and HTTP 403 checks confirmed session cleanup.
- The six Web Server PHP files were reviewed using the bundled PHP_CodeSniffer library. The WPCS profile reported zero errors and 43 warnings. These include 35 warning-suppression sites for native probes and eight low-level I/O calls. The bundled Plugin Check static profile classified five of the socket calls as filesystem errors (fread, fwrite and three fclose calls). They operate on TCP/TLS streams. WP_Filesystem does not provide equivalent negotiated TLS socket operations. No sniffs or inspector scoring were changed. These findings remain visible. This is not a full official Plugin Check pass.

## Remaining acceptance

Verify authorized shared and VPS installations, direct and proxied responses, native PHP-FPM and LiteSpeed Enterprise, real database restrictions and rotation. Exercise module transitions, role changes and multisite in installed WordPress, including the compatibility shortcut and autosave. Repeat on PHP 7.4 and remaining supported modern runtimes. Those runtimes and live installations were not available in the local test environment. Complete the distribution review of native I/O warnings and run the full official Plugin Check before closing WSI-14.

Package site-internals-0.0.239.zip · 804 files · SHA-256 `36b7a36c39ed67e9f07285603ba433e54a3730bfaf4c5fc1abfb412220fb538c`.
