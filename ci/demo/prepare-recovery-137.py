#!/usr/bin/env python3
"""Verify the previously deployed v0.0.137 archive against its observed digest."""
import hashlib
from pathlib import Path
import subprocess
import zipfile

previous = "5927471612b5c0b4e37f3ed833987a1167ea704f"
digest = "17ed37e55efbdfd233f1948fc55525b733d3e4a002e112a9d71be49ef172051d"
path = Path("ci/demo/recovery/site-internals-0.0.137.zip")
subprocess.run(["git", "archive", "--format=zip", "--output=" + str(path), previous, "site-internals"], check=True)
if hashlib.sha256(path.read_bytes()).hexdigest() != digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names = [entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected = set(subprocess.check_output(["git", "ls-tree", "-r", "--name-only", previous, "site-internals"], text=True).splitlines())
    if len(names) != len(set(names)) or set(names) != expected or any(archive.read(name) != subprocess.check_output(["git", "show", previous + ":" + name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.137 recovery digest and exact source.")
