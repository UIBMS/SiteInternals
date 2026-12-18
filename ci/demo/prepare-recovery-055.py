#!/usr/bin/env python3
"""Verify pinned v0.0.55 recovery archive against the previously verified digest."""
import hashlib
from pathlib import Path
import subprocess
import zipfile
previous = "44874dcff9556812bb2ff9c71939bfd0109964df"
digest = "1e805c029cfb46dd73f24c28f22a3d448c62e555180cb18794f197cb7296f102"
path = Path("ci/demo/recovery/wp-internals-0.0.55.zip")
subprocess.run(["git","archive","--format=zip","--output="+str(path),previous,"wp-internals"],check=True)
if hashlib.sha256(path.read_bytes()).hexdigest()!=digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names=[entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected=set(subprocess.check_output(["git","ls-tree","-r","--name-only",previous,"wp-internals"],text=True).splitlines())
    if len(names)!=len(set(names)) or set(names)!=expected or any(archive.read(name)!=subprocess.check_output(["git","show",previous+":"+name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.55 recovery digest and exact source bytes.")
