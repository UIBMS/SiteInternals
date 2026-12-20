#!/usr/bin/env python3
"""Verify pinned v0.0.74 recovery archive against the previously verified digest."""
import hashlib
from pathlib import Path
import subprocess
import zipfile

previous = "a22198063176ce0df31f9267c6958da8dad161d7"
digest = "1a3a775b0a8218c8fe1dbc94dfd1d79fa18db4bff40cb885701b252b268313d2"
path = Path("ci/demo/recovery/site-internals-0.0.74.zip")
subprocess.run(["git","archive","--format=zip","--output="+str(path),previous,"site-internals"],check=True)
if hashlib.sha256(path.read_bytes()).hexdigest()!=digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names=[entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected=set(subprocess.check_output(["git","ls-tree","-r","--name-only",previous,"site-internals"],text=True).splitlines())
    if len(names)!=len(set(names)) or set(names)!=expected or any(archive.read(name)!=subprocess.check_output(["git","show",previous+":"+name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.74 recovery digest and exact source.")
