#!/usr/bin/env python3
"""Verify pinned v0.0.92 recovery archive against the previously packaged digest."""
import hashlib
from pathlib import Path
import subprocess
import zipfile

previous = "eac2a56525c9721673ed7a00b66bf293936e10a2"
digest = "f6fdf681391d0cbc4869c9ecfd43c58336cee21c620e78ffa05edb30e3d37893"
path = Path("ci/demo/recovery/site-internals-0.0.92.zip")
subprocess.run(["git","archive","--format=zip","--output="+str(path),previous,"site-internals"],check=True)
if hashlib.sha256(path.read_bytes()).hexdigest()!=digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names=[entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected=set(subprocess.check_output(["git","ls-tree","-r","--name-only",previous,"site-internals"],text=True).splitlines())
    if len(names)!=len(set(names)) or set(names)!=expected or any(archive.read(name)!=subprocess.check_output(["git","show",previous+":"+name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.92 recovery digest and exact source.")
