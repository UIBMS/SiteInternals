#!/usr/bin/env python3
"""Verify the previously deployed v0.0.134 archive against its observed digest."""
import hashlib
from pathlib import Path
import subprocess
import zipfile

previous = "6f1204f26056ac8ef25053a89068fb3eeb62e6dc"
digest = "59af0428266aef1b2ffef823047a9c94ac671d00f43b3d3cd7410c8f0f9d3325"
path = Path("ci/demo/recovery/site-internals-0.0.134.zip")
subprocess.run(["git", "archive", "--format=zip", "--output=" + str(path), previous, "site-internals"], check=True)
if hashlib.sha256(path.read_bytes()).hexdigest() != digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names = [entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected = set(subprocess.check_output(["git", "ls-tree", "-r", "--name-only", previous, "site-internals"], text=True).splitlines())
    if len(names) != len(set(names)) or set(names) != expected or any(archive.read(name) != subprocess.check_output(["git", "show", previous + ":" + name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.134 recovery digest and exact source.")
