#!/usr/bin/env python3
"""Verify the pinned v0.0.198 archive against its reviewed source and digest."""
import hashlib
from pathlib import Path
import subprocess
import zipfile

previous = "445f19f9c4fe3cf919678bfdc5f2cfba184eac2b"
digest = "49ae0fa703376d571a98a58c0c3ada2593658daec08f233c7808ec42f2d0ca4c"
path = Path("ci/demo/recovery/site-internals-0.0.198.zip")

if hashlib.sha256(path.read_bytes()).hexdigest() != digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names = [entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected = set(subprocess.check_output(["git", "ls-tree", "-r", "--name-only", previous, "site-internals"], text=True).splitlines())
    if len(names) != len(set(names)) or set(names) != expected or any(archive.read(name) != subprocess.check_output(["git", "show", previous + ":" + name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.198 recovery digest and exact source.")
