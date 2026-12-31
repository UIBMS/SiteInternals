# Site Health V9 - v0.0.255

The owner confirmed the release on btcy.eu and uibms.com. The tag preserves all 818 plugin files from the tested ZIP, SHA-256 d817254ce4e229581cb1e5acf146c1107041d6a040eade508954685c559cc6c2.

Main combines this release with administrator documentation from #519. Start future work from main. The documentation integration was checked locally and was outside the owner's two-site test.

- v0.0.254 introduced separate panels and formatted developer evidence. v0.0.255 adds compact Core-style findings, inline notes, native test dialogs, and an independent collapsed evidence selector below the tests.
- The release passed local regression checks on PHP 7.4, 8.3, 8.4 and 8.5. Local WordPress browser checks covered the four actions, five findings, history, responsive layouts and evidence controls. The HTTP fixture returned restricted REST and loopback results and a WordPress.org transport error.
- Keep the existing menu and the documentation route. Preserve the single diagnostic submission and avoid showing stale results on failed requests.
- WSI-14 host acceptance remains partial. Review the separate HTTP 101 correction in #520 next. See [current status](../STATUS.md).
