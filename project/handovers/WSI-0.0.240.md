# Web Server standards and security input validation · v0.0.240

Follow-up to [WSI-14](WSI-0.0.239.md) on 2026-12-30.

## Changes

- Replaced 35 individual warning suppressions with a shared native diagnostics boundary extracted from CacheServices. It handles E_WARNING during synchronous operations and restores the previous handler in finally. Restricted hosts can return unavailable readings. The existing set_error_handler review warning remains in NativeProbe.
- Read bounded local file regions through read-only SPL descriptors. Check regular files, device, inode and group before and after the read. Keep the existing size, rotation and host restrictions.
- Send the HTTP request with a fixed format and verify the length. Read the first byte separately, then bounded header lines under the existing deadline and 32 KiB cap. Release local stream references on exit. Preserve IP validation, TLS verification and header redaction.
- Centralize bounded request strings and exact path validation for login and routed security controls. Preserve encoded paths and discard the query. Search still sanitizes free text and numeric SAPI metadata still rejects strings and non-finite numbers. Removed four input exceptions.

## Local verification

- Reproduced 43 WPCS warnings and five Plugin Check errors on the six v0.0.239 Web Server files. The same six files now report zero findings under both bundled static profiles. No inspector, scoring or rule changes.
- In the two security classes and RequestInput, seven ValidatedSanitizedInput errors under WPCS and seven corresponding Plugin Check warnings cleared. Across those files, CacheServices and NativeProbe, 33 other profile findings remain including nonce review, global login context, error display, documentation and cache transport. The counts include overlapping rules across profiles.
- PHP 8.2 and 8.4 parsed 733 PHP files. Local fixtures passed for paths and input types, warning restoration, cache failure, restricted hosts, logs, sampling, authorization, TLS rejection, interim responses and redaction. Web Server JavaScript syntax passed.
- No CI, deployment, live host tests or server changes. Full official Plugin Check, full plugin standards review and the installed-host/runtime checks in WSI-14 remain open.

Package site-internals-0.0.240.zip · 805 files · SHA-256 `98b40116b4b493f3eaf46d1d463da9a855fe9cd9e0c813f31cd549df9f7fddd4`.
