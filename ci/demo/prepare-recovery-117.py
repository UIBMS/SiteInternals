#!/usr/bin/env python3
"""Verify pinned v0.0.117 recovery archive against the previously verified digest."""
import hashlib
from pathlib import Path
import subprocess
import zipfile

previous = "e2f6c12deb56ebc69eabb58da290de4ae89f54a8"
digest = "29ac27ae4c0cf9772acb19de01ad8551d08fbfc31f637954452af41d89af6782"
path = Path("ci/demo/recovery/site-internals-0.0.117.zip")
subprocess.run(["git","archive","--format=zip","--output="+str(path),previous,"site-internals"],check=True)
if hashlib.sha256(path.read_bytes()).hexdigest()!=digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names=[entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected=set(subprocess.check_output(["git","ls-tree","-r","--name-only",previous,"site-internals"],text=True).splitlines())
    if len(names)!=len(set(names)) or set(names)!=expected or any(archive.read(name)!=subprocess.check_output(["git","show",previous+":"+name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.117 recovery digest and exact source.")
