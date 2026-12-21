#!/usr/bin/env python3
"""Verify pinned v0.0.89 recovery archive against the previously verified digest."""
import hashlib
from pathlib import Path
import subprocess
import zipfile

previous = "18c61ebd6ebb565930a6341767ff5e519e3df347"
digest = "d03bd5e2f2acda612bff2432954a18d8b09b77d81efaf5298bcb96a73ca75cae"
path = Path("ci/demo/recovery/site-internals-0.0.89.zip")
subprocess.run(["git","archive","--format=zip","--output="+str(path),previous,"site-internals"],check=True)
if hashlib.sha256(path.read_bytes()).hexdigest()!=digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names=[entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected=set(subprocess.check_output(["git","ls-tree","-r","--name-only",previous,"site-internals"],text=True).splitlines())
    if len(names)!=len(set(names)) or set(names)!=expected or any(archive.read(name)!=subprocess.check_output(["git","show",previous+":"+name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.89 recovery digest and exact source.")
