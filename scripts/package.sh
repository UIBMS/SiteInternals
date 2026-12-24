#!/usr/bin/env bash
set -euo pipefail
root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
mkdir -p "$root/dist"
archive="$root/dist/site-internals-$(bash "$root/scripts/version.sh").zip"
rm -f "$archive"
(cd "$root" && zip -q -r "$archive" site-internals -x '*/.DS_Store' '*/.git/*')
unzip -tq "$archive"
entries="$(unzip -Z1 "$archive")"
for path in site-internals.php src/Admin/class-menu.php src/Admin/class-dashboard.php src/Diagnostics/engine.php src/Diagnostics/class-storage.php src/Diagnostics/class-service.php src/Diagnostics/class-corecheck.php src/Admin/class-coretext.php src/Admin/class-databasetext.php src/Diagnostics/class-databasecheck.php src/Diagnostics/class-runtimediagnostics.php src/Diagnostics/class-sitehealthcheck.php src/Admin/class-runtimetext.php src/Admin/class-evidencetext.php src/Admin/class-healthtext.php src/Admin/class-siteinformation.php src/Admin/class-informationreference.php src/Admin/class-infrastructure.php src/Admin/class-infrastructuresettings.php src/Diagnostics/class-infrastructure.php src/Diagnostics/class-cacheservices.php assets/js/infrastructure.js assets/css/admin.css assets/css/uibms-custom.css assets/css/uibms.scoped.min.css assets/css/UIBMS-LICENSE.txt assets/css/uibms-source.json; do
    grep -Fxq "site-internals/$path" <<< "$entries"
done
if grep -Eqv '^site-internals(/|$)' <<< "$entries"; then
    echo 'Unexpected archive root.' >&2; exit 1
fi
printf 'Packaged %s\n' "$archive"
