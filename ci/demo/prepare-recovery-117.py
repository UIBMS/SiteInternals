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

# Retain the previous verified archive as well as the new recovery candidate.
previous = "ce0921e314bb42d0bd8865cb772b96191223184c"
digest = "ebb46507108d84a8fb5f3c2a9435b22a851644388e72160cf423da9fe243ed3c"
path = Path("ci/demo/recovery/site-internals-0.0.118.zip")
subprocess.run(["git","archive","--format=zip","--output="+str(path),previous,"site-internals"],check=True)
if hashlib.sha256(path.read_bytes()).hexdigest()!=digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names=[entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected=set(subprocess.check_output(["git","ls-tree","-r","--name-only",previous,"site-internals"],text=True).splitlines())
    if len(names)!=len(set(names)) or set(names)!=expected or any(archive.read(name)!=subprocess.check_output(["git","show",previous+":"+name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.118 recovery digest and exact source.")

# Also materialize verified v0.0.119; keep all prior recovery files.
previous = "ce9b270162085616d9a15ca4550bc3743242f452"
digest = "0fb01cf226e254184c6766df4d204b7b995868621378652b8d70f9aefcd7792f"
path = Path("ci/demo/recovery/site-internals-0.0.119.zip")
subprocess.run(["git","archive","--format=zip","--output="+str(path),previous,"site-internals"],check=True)
if hashlib.sha256(path.read_bytes()).hexdigest()!=digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names=[entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected=set(subprocess.check_output(["git","ls-tree","-r","--name-only",previous,"site-internals"],text=True).splitlines())
    if len(names)!=len(set(names)) or set(names)!=expected or any(archive.read(name)!=subprocess.check_output(["git","show",previous+":"+name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.119 recovery digest and exact source.")

# Materialize the last verified v0.0.120 recovery archive as well.
previous = "9f9256ddffe7b1f9f5e65974f14920d0cd5015a6"
digest = "58657c2c982d51b5572f7202f6c45ab96d7df0e931190b1a883afad60ef5f51f"
path = Path("ci/demo/recovery/site-internals-0.0.120.zip")
subprocess.run(["git","archive","--format=zip","--output="+str(path),previous,"site-internals"],check=True)
if hashlib.sha256(path.read_bytes()).hexdigest()!=digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names=[entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected=set(subprocess.check_output(["git","ls-tree","-r","--name-only",previous,"site-internals"],text=True).splitlines())
    if len(names)!=len(set(names)) or set(names)!=expected or any(archive.read(name)!=subprocess.check_output(["git","show",previous+":"+name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.120 recovery digest and exact source.")

# Materialize the last verified v0.0.121 recovery archive as well.
previous = "4f758fe5f769cf2c54a1fe3e57f7d5f44e1dbf16"
digest = "e8d0fe5651296b4e19b5074120d1101beda270db95754a6b8c1eb0638e5a7149"
path = Path("ci/demo/recovery/site-internals-0.0.121.zip")
subprocess.run(["git","archive","--format=zip","--output="+str(path),previous,"site-internals"],check=True)
if hashlib.sha256(path.read_bytes()).hexdigest()!=digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names=[entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected=set(subprocess.check_output(["git","ls-tree","-r","--name-only",previous,"site-internals"],text=True).splitlines())
    if len(names)!=len(set(names)) or set(names)!=expected or any(archive.read(name)!=subprocess.check_output(["git","show",previous+":"+name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.121 recovery digest and exact source.")

# Materialize the last verified v0.0.122 recovery archive as well.
previous = "814b49174cc678bb6f378e5301de8b6e12acbcce"
digest = "3a4a5856cbab2c844db01d3bd4b0db6519097ee4fed7ce231b0722ffa204a3fb"
path = Path("ci/demo/recovery/site-internals-0.0.122.zip")
subprocess.run(["git","archive","--format=zip","--output="+str(path),previous,"site-internals"],check=True)
if hashlib.sha256(path.read_bytes()).hexdigest()!=digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names=[entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected=set(subprocess.check_output(["git","ls-tree","-r","--name-only",previous,"site-internals"],text=True).splitlines())
    if len(names)!=len(set(names)) or set(names)!=expected or any(archive.read(name)!=subprocess.check_output(["git","show",previous+":"+name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.122 recovery digest and exact source.")

# Materialize the last verified v0.0.123 recovery archive as well.
previous = "f0214077025e51883611c92163262534709ff9c9"
digest = "a7ce624230215c908687afee7cdaeef8c82b1875f4ee9786d64f72fae67e72c0"
path = Path("ci/demo/recovery/site-internals-0.0.123.zip")
subprocess.run(["git","archive","--format=zip","--output="+str(path),previous,"site-internals"],check=True)
if hashlib.sha256(path.read_bytes()).hexdigest()!=digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names=[entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected=set(subprocess.check_output(["git","ls-tree","-r","--name-only",previous,"site-internals"],text=True).splitlines())
    if len(names)!=len(set(names)) or set(names)!=expected or any(archive.read(name)!=subprocess.check_output(["git","show",previous+":"+name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.123 recovery digest and exact source.")

# Materialize the last verified v0.0.124 recovery archive as well.
previous = "ae1e0e637315b444b6ceeda54681a75a82c9ed1d"
digest = "e82d07c26ac678752f31777b27f9aecf71dc2bc919a0adfb25cde76211fe10eb"
path = Path("ci/demo/recovery/site-internals-0.0.124.zip")
subprocess.run(["git","archive","--format=zip","--output="+str(path),previous,"site-internals"],check=True)
if hashlib.sha256(path.read_bytes()).hexdigest()!=digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names=[entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected=set(subprocess.check_output(["git","ls-tree","-r","--name-only",previous,"site-internals"],text=True).splitlines())
    if len(names)!=len(set(names)) or set(names)!=expected or any(archive.read(name)!=subprocess.check_output(["git","show",previous+":"+name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.124 recovery digest and exact source.")

# Materialize the last verified v0.0.125 recovery archive as well.
previous = "6754feaf7ae090e0bbddcca65fdb91eac21d1be7"
digest = "ad89ea3ffb7ffbd1e8d5716c96d66952501b691f15ae648457e755412c6376b9"
path = Path("ci/demo/recovery/site-internals-0.0.125.zip")
subprocess.run(["git","archive","--format=zip","--output="+str(path),previous,"site-internals"],check=True)
if hashlib.sha256(path.read_bytes()).hexdigest()!=digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names=[entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected=set(subprocess.check_output(["git","ls-tree","-r","--name-only",previous,"site-internals"],text=True).splitlines())
    if len(names)!=len(set(names)) or set(names)!=expected or any(archive.read(name)!=subprocess.check_output(["git","show",previous+":"+name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.125 recovery digest and exact source.")

# Materialize the last verified v0.0.126 recovery archive as well.
previous = "3491ffa983f326806cb853a863918d1ffdfe2783"
digest = "66c0893b4e760ab2ac4d62873ff3223eb9f02dc9cad5611218390b5876f8bba7"
path = Path("ci/demo/recovery/site-internals-0.0.126.zip")
subprocess.run(["git","archive","--format=zip","--output="+str(path),previous,"site-internals"],check=True)
if hashlib.sha256(path.read_bytes()).hexdigest()!=digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names=[entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected=set(subprocess.check_output(["git","ls-tree","-r","--name-only",previous,"site-internals"],text=True).splitlines())
    if len(names)!=len(set(names)) or set(names)!=expected or any(archive.read(name)!=subprocess.check_output(["git","show",previous+":"+name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.126 recovery digest and exact source.")

# Materialize the last verified v0.0.127 recovery archive as well.
previous = "c1f5687659adfbbb66ca1dbe195bbb175bf7bea6"
digest = "cfb850ddb99db3b2d444f3fd819b5b19b0c0e0e0e09596e641ec45d8c1b8da47"
path = Path("ci/demo/recovery/site-internals-0.0.127.zip")
subprocess.run(["git","archive","--format=zip","--output="+str(path),previous,"site-internals"],check=True)
if hashlib.sha256(path.read_bytes()).hexdigest()!=digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names=[entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected=set(subprocess.check_output(["git","ls-tree","-r","--name-only",previous,"site-internals"],text=True).splitlines())
    if len(names)!=len(set(names)) or set(names)!=expected or any(archive.read(name)!=subprocess.check_output(["git","show",previous+":"+name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.127 recovery digest and exact source.")

# Materialize the last verified v0.0.128 recovery archive as well.
previous = "f982aefc331bf08692a6f517772e50c445934db4"
digest = "90234c9386b30dd8bb39a4c756514ea1337892ecacecd61b3d5b9d5b1597a538"
path = Path("ci/demo/recovery/site-internals-0.0.128.zip")
subprocess.run(["git","archive","--format=zip","--output="+str(path),previous,"site-internals"],check=True)
if hashlib.sha256(path.read_bytes()).hexdigest()!=digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names=[entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected=set(subprocess.check_output(["git","ls-tree","-r","--name-only",previous,"site-internals"],text=True).splitlines())
    if len(names)!=len(set(names)) or set(names)!=expected or any(archive.read(name)!=subprocess.check_output(["git","show",previous+":"+name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.128 recovery digest and exact source.")

# Materialize the last verified v0.0.129 recovery archive as well.
previous = "f35ee36638254c72f343900dfcaea14ec3db36d0"
digest = "a8027f0bdf7e86561e3a97f25cf5d3e28f7ffd2cf48089171c549c5e12072169"
path = Path("ci/demo/recovery/site-internals-0.0.129.zip")
subprocess.run(["git","archive","--format=zip","--output="+str(path),previous,"site-internals"],check=True)
if hashlib.sha256(path.read_bytes()).hexdigest()!=digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names=[entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected=set(subprocess.check_output(["git","ls-tree","-r","--name-only",previous,"site-internals"],text=True).splitlines())
    if len(names)!=len(set(names)) or set(names)!=expected or any(archive.read(name)!=subprocess.check_output(["git","show",previous+":"+name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.129 recovery digest and exact source.")

# Materialize the last verified v0.0.130 recovery archive as well.
previous = "d7e440e5b5f5d141902b3aa9b45a9ecebd4547a2"
digest = "39b3b82a67f361d5254bc501bea8a4dd83606e1d701126e5239994c459f6ded5"
path = Path("ci/demo/recovery/site-internals-0.0.130.zip")
subprocess.run(["git","archive","--format=zip","--output="+str(path),previous,"site-internals"],check=True)
if hashlib.sha256(path.read_bytes()).hexdigest()!=digest:
    raise SystemExit("Previous verified recovery archive digest mismatch.")
with zipfile.ZipFile(path) as archive:
    names=[entry.filename for entry in archive.infolist() if not entry.is_dir()]
    expected=set(subprocess.check_output(["git","ls-tree","-r","--name-only",previous,"site-internals"],text=True).splitlines())
    if len(names)!=len(set(names)) or set(names)!=expected or any(archive.read(name)!=subprocess.check_output(["git","show",previous+":"+name]) for name in names):
        raise SystemExit("Recovery archive differs from exact Git source.")
print("PASS: verified previous v0.0.130 recovery digest and exact source.")
