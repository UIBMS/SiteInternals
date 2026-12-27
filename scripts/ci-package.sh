#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."

version="$(bash scripts/version.sh)"
readme_version="$(sed -nE 's/^Stable tag: ([0-9]+\.[0-9]+\.[0-9]+)$/\1/p' site-internals/readme.txt)"
[[ "$readme_version" == "$version" ]]
mkdir -p dist
archive="dist/site-internals-$version.zip"
git -c core.autocrlf=false archive --format=zip --output="$archive" HEAD site-internals

# Match the ZIP to the immutable tree and check its installable root.
python3 - "$archive" <<'PY'
import hashlib
import subprocess
import sys
import zipfile

expected = {}
for entry in subprocess.check_output(
    ["git", "ls-tree", "-rz", "HEAD", "site-internals"]
).split(b"\0"):
    if not entry:
        continue
    metadata, path = entry.split(b"\t", 1)
    mode, kind, object_id = metadata.decode().split()
    if kind != "blob" or mode not in ("100644", "100755"):
        raise SystemExit(f"Unsupported package entry: {path!r}")
    expected[path.decode()] = object_id

with zipfile.ZipFile(sys.argv[1]) as archive:
    entries = [item.filename for item in archive.infolist() if not item.is_dir()]
    if (
        len(entries) != len(expected)
        or set(entries) != set(expected)
        or "site-internals/site-internals.php" not in entries
        or archive.testzip() is not None
    ):
        raise SystemExit("Installable ZIP does not match the tracked plugin tree")
    for path in entries:
        blob = archive.read(path)
        # Git blob identity verification.
        object_id = hashlib.sha1(f"blob {len(blob)}\0".encode() + blob).hexdigest()
        if object_id != expected[path]:
            raise SystemExit(f"Mismatched package entry: {path}")
print(f"Verified {len(expected)} packaged files against HEAD.")
PY
(cd dist && sha256sum "${archive##*/}" > SHA256SUMS)
