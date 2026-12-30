# Core Optimization v0.0.242

The owner confirmed successful testing on btcy.eu and uibms.com. [PR #501](https://github.com/UIBMS/SiteInternals/pull/501) includes the [v0.0.241 validation work](WSI-0.0.241.md). Continue from v0.0.242.

Selected and Excluded content use independent searchable tag pickers. Each lookup returns up to 50 eligible items with pagination. Each list retains its 20-item limit. Exclusions take precedence. Existing rule eligibility remains unchanged.

Local WordPress 6.4.3 tests verified emoji asset removal on a selected post and page, unchanged controls, exclusion and removal, reload persistence, logged-in bypass, and rule disablement. Anonymous URLs carrying query strings retain native behavior. Chromium checks covered 61 candidates, keyboard operation and a 390px viewport. All 276 PHP and four JS checks passed.

The WSI-14 host matrix and standards review remain open. The earlier Plugin Check results cover v0.0.241.

Tested ZIP SHA-256 `E8F4D8C05A65B7D93D13821F29DFA61BBE6C04391C4886E84CCCB6B78069E378`.
