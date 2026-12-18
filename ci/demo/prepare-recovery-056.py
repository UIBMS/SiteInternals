#!/usr/bin/env python3
"""Verify pinned v0.0.56 recovery archive against the previously verified digest."""
import hashlib
from pathlib import Path
import subprocess
import zipfile
previous = "b79e1f2e3dd5c589671a8697c99e13061704c73b"
digest = "c62af89d224b9491e999509f3c37a4ecfc05073cd219d820f4b0ad195fc84e17"
path = Path("ci/demo/recovery/wp-internals-0.0.56.zip")
subprocess.run(["git","archive","--format=zip","--output="+str(path),previous,"wp-internals"],check=True)
if hashlib.sha256(path.read_bytes()).hexdigest()!=digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names=[entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected=set(subprocess.check_output(["git","ls-tree","-r","--name-only",previous,"wp-internals"],text=True).splitlines())
    if len(names)!=len(set(names)) or set(names)!=expected or any(archive.read(name)!=subprocess.check_output(["git","show",previous+":"+name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.56 recovery digest and exact source bytes.")
