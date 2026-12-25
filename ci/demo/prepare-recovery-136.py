#!/usr/bin/env python3
"""Verify the previously deployed v0.0.136 archive against its observed digest."""
import hashlib
from pathlib import Path
import subprocess
import zipfile

previous = "70ded41a3f9cb263ce5176cbd9b082892d240eb9"
digest = "b8c4858e84cae99af643a469f83f2d237eda5b273f3be93ab5e3b224663f80c4"
path = Path("ci/demo/recovery/site-internals-0.0.136.zip")
subprocess.run(["git", "archive", "--format=zip", "--output=" + str(path), previous, "site-internals"], check=True)
if hashlib.sha256(path.read_bytes()).hexdigest() != digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names = [entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected = set(subprocess.check_output(["git", "ls-tree", "-r", "--name-only", previous, "site-internals"], text=True).splitlines())
    if len(names) != len(set(names)) or set(names) != expected or any(archive.read(name) != subprocess.check_output(["git", "show", previous + ":" + name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.136 recovery digest and exact source.")
