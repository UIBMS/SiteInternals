#!/usr/bin/env python3
"""Verify the previously deployed v0.0.173 archive against its observed digest."""
import hashlib
from pathlib import Path
import subprocess
import zipfile

previous = "940b96bbb1450e4faf69e75444785798f67bda42"
digest = "bac37f35cf8f88d7d81268b15c839a02fd7b0805de91de167d92c6071d323e4d"
path = Path("ci/demo/recovery/site-internals-0.0.173.zip")
subprocess.run(["git", "archive", "--format=zip", "--output=" + str(path), previous, "site-internals"], check=True)
if hashlib.sha256(path.read_bytes()).hexdigest() != digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names = [entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected = set(subprocess.check_output(["git", "ls-tree", "-r", "--name-only", previous, "site-internals"], text=True).splitlines())
    if len(names) != len(set(names)) or set(names) != expected or any(archive.read(name) != subprocess.check_output(["git", "show", previous + ":" + name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.173 recovery digest and exact source.")
