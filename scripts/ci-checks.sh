#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."

for script in scripts/*.sh; do
    bash -n "$script"
done
find site-internals -name '*.php' -type f -print0 | xargs -0 -n1 php -l >/dev/null
find site-internals/assets/js -name '*.js' -type f -print0 | xargs -0 -n1 node --check

# Only fixtures maintained for the current package are in this baseline.
# Legacy suites remain available for repair and separate release validation.
for fixture in \
    server-htaccess server-nginx server-capabilities security-uploads upload-ini sensitive-permissions \
    diagnostics infrastructure cache-services history-display-preference \
    inspection-display-preference report-format-preference \
    inspector-accuracy-proof inspector-compatibility-proof inspector-scoring-proof \
    inspector-resource-settings-proof inspector-jsonl-reliability-proof \
    inspector-context-worker-proof login-counter-proof; do
    php "tests/$fixture.php"
done
php tests/module-ownership.php site
node tests/plugin-inspector-ui.js
node tests/plugin-inspector-progressive-ui.js
