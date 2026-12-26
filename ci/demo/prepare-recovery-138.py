#!/usr/bin/env python3
"""Verify the previously deployed v0.0.138 archive against its observed digest."""
import hashlib
from pathlib import Path
import subprocess
import zipfile

previous = "c4eb304c08b5fdad4687fec2cd952cc4103cba32"
digest = "a7d17b7e0f84214a39bd7ba7c476c1c0530b3284ac988e382310d03c15918648"
path = Path("ci/demo/recovery/site-internals-0.0.138.zip")
subprocess.run(["git", "archive", "--format=zip", "--output=" + str(path), previous, "site-internals"], check=True)
if hashlib.sha256(path.read_bytes()).hexdigest() != digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names = [entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected = set(subprocess.check_output(["git", "ls-tree", "-r", "--name-only", previous, "site-internals"], text=True).splitlines())
    if len(names) != len(set(names)) or set(names) != expected or any(archive.read(name) != subprocess.check_output(["git", "show", previous + ":" + name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.138 recovery digest and exact source.")
