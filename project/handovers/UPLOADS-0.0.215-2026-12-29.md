# Site Internals v0.0.215 — uploads protection

29 December 2026 · [PR #469](https://github.com/UIBMS/SiteInternals/pull/469) · [Source](https://github.com/UIBMS/SiteInternals/commit/456114bf946b021f0c544e7f56f0acdf706f5180) · [Merge](https://github.com/UIBMS/SiteInternals/commit/6f822d6628a4e5d047c5a85c96299b64585961a4)

The owner confirmed that **Prevent PHP execution in uploads** now works on btcy.eu. The previous failure was reproduced locally with delayed activation. The exact live cause remains unknown. The merge did not deploy software or change site settings.

The uploads check uses fresh inert files and up to four attempts. It requires a denial, an intact test file and two working CSS controls before saving. Failed verification rolls back the change and displays a specific error. The other server rules and Inspector are unchanged.

- The [regression fixture](../../tests/security-uploads.php) passed all 12 cases on PHP 7.4, 8.3, 8.4 and 8.5. The maintained checks and coding standards for changed plugin files passed.
- Local WordPress 6.4.3 with Apache 2.4.58 over HTTPS returned 403 for the test file and 200 for both controls. A fresh request showed 3/3 server rules. Disabling restored the previous two rules, settings and exact configuration bytes. No temporary probe files remained.
- All 784 package files matched Git. The rebuilt archive matched the owner-tested ZIP. SHA-256 `7b093915f9a79b6bd8f638a949698a0c090de3a42996954ff3ebbaa36d4c9725`.
- Routine GitHub CI and full release validation were not run. The [v0.0.214 audit](AUDIT-0.0.214-2026-12-28.md) remains the open backlog.
