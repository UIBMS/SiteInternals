#!/usr/bin/env python3
"""Verify pinned v0.0.60 recovery archive against the previously verified digest."""
import hashlib
from pathlib import Path
import subprocess
import zipfile

previous = "469b61db9c474b9183bd09655fe4e39416899526"
digest = "d6dff6f4ccff1cd47ba39d94fd366dd0f49c74983f467bbdab4ec32f9cb5e623"
path = Path("ci/demo/recovery/wp-internals-0.0.60.zip")
subprocess.run(["git","archive","--format=zip","--output="+str(path),previous,"wp-internals"],check=True)
if hashlib.sha256(path.read_bytes()).hexdigest()!=digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names=[entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected=set(subprocess.check_output(["git","ls-tree","-r","--name-only",previous,"wp-internals"],text=True).splitlines())
    if len(names)!=len(set(names)) or set(names)!=expected or any(archive.read(name)!=subprocess.check_output(["git","show",previous+":"+name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.60 recovery digest and exact source.")
