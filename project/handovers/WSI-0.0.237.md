# WSI-07, WSI-08 and WSI-09 · v0.0.237

Based on [v0.0.236](WSI-0.0.236.md). Open Infrastructure → Web Server → Public connection. Check connection is a separate, manual action. Neither page load nor Monitor server initiates a public check. The report stays in the current page and survives local category switching and monitor refreshes. Leaving the workspace discards it.

## Readings and scope

- WSI-07 shows the browser's admin document protocol when available and the protocol visible to PHP. The public homepage GET uses HTTP/1.1. A separate verified TLS handshake offers h2 and http/1.1. An Alt-Svc h3 advertisement does not establish a successful QUIC connection. Browser h3 applies only to the admin document. No active QUIC probe.
- WSI-08 reports verified TLS protocol, cipher, certificate subject and issuer, UTC validity dates, remaining days, signature algorithm and presented certificate count when available. Trust uses the PHP host's TLS trust store and hostname validation. No insecure retries, revocation test or certificate retention. Failed verification stops before HTTP.
- WSI-09 shows DNS, TCP, TLS and request-to-first-byte phases, total TTFB, elapsed time through headers, HTTP status, redirect indication, compression and selected headers. One anonymous GET to the configured homepage with no cookies, credentials, query, redirect following or body analysis. A proxy or CDN may answer. Timings describe the server-to-public path. No inference of origin latency or visitor performance.

## Controls and limitations

Existing AJAX navigation nonce, exact module action, operation nonce, admin and Site Health permissions, multisite super-admin guard and a 30-second per-user transient flag. No scheduled tasks, frontend assets or server changes. The fixed target requires a public IPv4 hostname on its standard HTTP or HTTPS port. The check rejects nonpublic answers and pins the socket to a validated address. PHP streams are required. Configured WP proxies and WP_HTTP_BLOCK_EXTERNAL disable the check. Direct PHP sockets do not run WP HTTP API filters. The eight-second budget includes elapsed resolver time but synchronous DNS can outlast it. The browser stops waiting at 15 seconds. Response processing is bounded to 32 KiB. Only selected metadata is rendered. No raw Location, Set-Cookie, IP list or body is returned.

## Local verification and remaining acceptance

PHP 8.2 syntax and JavaScript syntax passed. A local TLS fixture with substituted DNS and socket destination verified HTTP/1.1, HTTP/2 ALPN, interim headers, Alt-Svc, redirect handling, redaction, trust and hostname failures. Simulated WordPress requests checked both nonces, capability and module denials, cooldown and invalid destinations. Chromium fixtures exercised eight categories, AJAX, accordions and responsive layouts at 320, 390, 768, 1440 and 1499 pixels, including report preservation on a monitor refresh. ZIP integrity and the v0.0.236 source baseline were checked.

No CI, deployment or live host probes. Real WordPress, native HTTP/3, WPCS and Plugin Check acceptance remain open. On authorized sites verify direct and CDN endpoints, PHP restrictions, protocol labels and first-response timings. Recheck Server Compatibility, existing native monitoring and disabled-module behavior. Next planned feature area is WSI-10, subject to owner approval.

Installable package site-internals-0.0.237.zip contains 803 files. SHA-256 `b40e7660c1a737eefeedb821a198821e49a4676b4c3aaa2b46288be48bc8ee06`.
