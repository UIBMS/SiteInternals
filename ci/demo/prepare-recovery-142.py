#!/usr/bin/env python3
"""Verify the previously deployed v0.0.142 archive against its observed digest."""
import hashlib
from pathlib import Path
import subprocess
import zipfile

previous = "e8b008cab72149d5bb5834fd1a9b300f4bed9ea3"
digest = "82740c4e5cb48b8d07695dd18b96f2f98d6682c83f91f3058feafc65c1bdb657"
path = Path("ci/demo/recovery/site-internals-0.0.142.zip")
subprocess.run(["git", "archive", "--format=zip", "--output=" + str(path), previous, "site-internals"], check=True)
if hashlib.sha256(path.read_bytes()).hexdigest() != digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names = [entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected = set(subprocess.check_output(["git", "ls-tree", "-r", "--name-only", previous, "site-internals"], text=True).splitlines())
    if len(names) != len(set(names)) or set(names) != expected or any(archive.read(name) != subprocess.check_output(["git", "show", previous + ":" + name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.142 recovery digest and exact source.")
