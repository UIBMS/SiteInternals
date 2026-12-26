#!/usr/bin/env python3
"""Verify the previously deployed v0.0.143 archive against its observed digest."""
import hashlib
from pathlib import Path
import subprocess
import zipfile

previous = "610ae5eb5f4a0602ce125fc8f24df11c612f96db"
digest = "89edf9a5f4bbb4ff60f9a6b62b846fe819cbf6ffb384d9a85601932225e168d3"
path = Path("ci/demo/recovery/site-internals-0.0.143.zip")
subprocess.run(["git", "archive", "--format=zip", "--output=" + str(path), previous, "site-internals"], check=True)
if hashlib.sha256(path.read_bytes()).hexdigest() != digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names = [entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected = set(subprocess.check_output(["git", "ls-tree", "-r", "--name-only", previous, "site-internals"], text=True).splitlines())
    if len(names) != len(set(names)) or set(names) != expected or any(archive.read(name) != subprocess.check_output(["git", "show", previous + ":" + name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.143 recovery digest and exact source.")
