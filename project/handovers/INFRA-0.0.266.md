# Site Internals v0.0.266 stable baseline

The owner confirmed successful testing on btcy.eu and uibms.com.

Discovery and rescanning now live in Settings > Infrastructure alongside monitoring. The existing monitoring route remains available. Overview and Infrastructure no longer render the discovery panel. Web Server links to the new location. This release includes the responsive gauge layout from v0.0.265.

PHP 7.4 lint, rendering, navigation, Site Health and targeted settings checks passed. Desktop and mobile browser fixtures confirmed that rescanning requires a click. The standalone Windows infrastructure test still fails at 'No duplicate counting or symlink traversal' on both v0.0.265 and v0.0.266.

All 828 plugin files match the tested ZIP. SHA-256 `b6576588a30afd7a2eb865ee822b474bed1d5528c4ddd8c1c1c06bde0bd43f8d`.
