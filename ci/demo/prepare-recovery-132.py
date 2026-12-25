#!/usr/bin/env python3
"""Verify the previously deployed v0.0.132 archive against its observed digest."""
import hashlib
from pathlib import Path
import subprocess
import zipfile

previous = "c8a8c5bd41025588803bb921aebb2d2e87104a3c"
digest = "045a567f7e840f850b7c413cb8387e73266cd9de7884c4322d7b408a1a22e483"
path = Path("ci/demo/recovery/site-internals-0.0.132.zip")
subprocess.run(["git", "archive", "--format=zip", "--output=" + str(path), previous, "site-internals"], check=True)
if hashlib.sha256(path.read_bytes()).hexdigest() != digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names = [entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected = set(subprocess.check_output(["git", "ls-tree", "-r", "--name-only", previous, "site-internals"], text=True).splitlines())
    if len(names) != len(set(names)) or set(names) != expected or any(archive.read(name) != subprocess.check_output(["git", "show", previous + ":" + name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.132 recovery digest and exact source.")
