# Infrastructure discovery · v0.0.258

An absent snapshot means pending, including on upgrade. Authorized administrators can start two local observations from Overview, Infrastructure or Web Server. The existing site admin POST route checks module access, Site Health permissions and nonce. The second request requires the initiating user and token. Retry abandoned scans after one minute. No scheduled tasks, active service probes, host adapters, public connection tests or security changes are part of discovery.

Infrastructure owns two non-autoloaded site options, uibms_infra_capabilities and uibms_infra_scan_pending. Only the complete result replaces the profile. A schema, site and environment digest and 24-hour freshness window govern display. Zero counts as measured. Lost or inconsistent readings stay visible for retry. Rescan after permission or hosting changes. No account limits are inferred from filesystem totals.

## Manual acceptance pending

- Check initial scan and rescan on IIS and Linux, including interrupted requests, parallel clicks, expired results, disabled modules, roles and switched sites.
- Confirm CPU and memory gaps independently, keep disk and measured zeroes, review grouped explanations, then restore a reading and rescan.
- Check keyboard, mobile and AJAX transitions, Web Server category switching, public checks, warnings and monitoring. Verify that settings and history remain unchanged.
- Database and FPM checks indicate interface presence only. Active checks, consent-dependent sources, cross-module adaptation (INF-ADAPT) and the full host matrix remain separate.

No CI, deployment or native WordPress acceptance in this batch.
