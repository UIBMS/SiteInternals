#!/usr/bin/env python3
"""Verify pinned v0.0.78 recovery archive against the previously verified digest."""
import hashlib
from pathlib import Path
import subprocess
import zipfile

previous = "485d90ac65730221be1a146eacc26e58ed27fa82"
digest = "81aba8f5964083a9b4d95d07d2f510973fe3471228d27f79f226a04689adba68"
path = Path("ci/demo/recovery/site-internals-0.0.78.zip")
subprocess.run(["git","archive","--format=zip","--output="+str(path),previous,"site-internals"],check=True)
if hashlib.sha256(path.read_bytes()).hexdigest()!=digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names=[entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected=set(subprocess.check_output(["git","ls-tree","-r","--name-only",previous,"site-internals"],text=True).splitlines())
    if len(names)!=len(set(names)) or set(names)!=expected or any(archive.read(name)!=subprocess.check_output(["git","show",previous+":"+name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.78 recovery digest and exact source.")
