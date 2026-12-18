#!/usr/bin/env python3
"""Verify pinned v0.0.64 recovery archive against the previously verified digest."""
import hashlib
from pathlib import Path
import subprocess
import zipfile

previous = "e2d9b05d4f071c69f27d185612e2ca493ba82766"
digest = "8dc88f2f195b53fe8889eaa707a2d0bfe07886d430084d84770563054cbee2e1"
path = Path("ci/demo/recovery/wp-internals-0.0.64.zip")
subprocess.run(["git","archive","--format=zip","--output="+str(path),previous,"wp-internals"],check=True)
if hashlib.sha256(path.read_bytes()).hexdigest()!=digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names=[entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected=set(subprocess.check_output(["git","ls-tree","-r","--name-only",previous,"wp-internals"],text=True).splitlines())
    if len(names)!=len(set(names)) or set(names)!=expected or any(archive.read(name)!=subprocess.check_output(["git","show",previous+":"+name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.64 recovery digest and exact source.")
