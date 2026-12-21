"""Site Internals private, Linux-only static inspection supervisor.

Invoked only by the authenticated PHP controller. Never execute target PHP or
target configuration. No in-process fallback. Trusted distro binaries are
required. Unsupported hosts fail closed. No site credentials passed to scanner.
"""
import ctypes
import errno
import hashlib
import json
import os
import pathlib
import platform
import re
import resource
import stat
import subprocess
import sys
import tarfile
import tempfile
import time

ARCHIVE_SHA256 = "01f957603bb212e329f11ecd8dbb06a94533bd5739fc5e56d5f74e4e76c165f5"
BASE = pathlib.Path(__file__).resolve().parent
LIMITS = dict(files=1000, bytes=20971520, file_bytes=1048576, depth=16,
              findings=2000, report_bytes=2097152, memory_bytes=67108864,
              unit_seconds=5, hard_seconds=10)
PACKAGES = ("wp-coding-standards/wpcs", "phpcsstandards/phpcsutils",
            "phpcsstandards/phpcsextra", "automattic/vipwpcs",
            "sirbrillig/phpcs-variable-analysis", "plugin-check/phpcs-sniffs")
PROFILES = ("wpcs", "plugin_check", "combined")
FILE = re.compile(r"[A-Za-z0-9_][A-Za-z0-9_.-]*(?:/[A-Za-z0-9_][A-Za-z0-9_.-]*)*\Z")
SEGMENT = re.compile(r"[A-Za-z0-9_.-]{1,192}\Z")
DIGEST = re.compile(r"[0-9a-f]{64}\Z")
READDIR_FLAGS = os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW | os.O_CLOEXEC
READ_FLAGS = os.O_RDONLY | os.O_NOFOLLOW | os.O_CLOEXEC | os.O_NONBLOCK
ENV = {"PATH": "/usr/bin:/bin", "LANG": "C", "LC_ALL": "C"}
DENIED = ("socket socketpair connect bind listen accept accept4 sendto sendmsg sendmmsg "
          "recvfrom recvmsg recvmmsg fork vfork clone clone3 unshare setns ptrace mount "
          "umount2 pivot_root open_by_handle_at name_to_handle_at bpf io_uring_setup "
          "io_uring_enter io_uring_register process_vm_readv process_vm_writev pidfd_getfd "
          "perf_event_open userfaultfd execveat").split()


class Failure(Exception):
    def __init__(self, reason):
        self.reason = reason


def require(condition, reason="failed"):
    if not condition:
        raise Failure(reason)


def remaining(deadline):
    seconds = deadline - time.monotonic()
    require(seconds > 0.1, "limited")
    return seconds


def identity(s):
    return (s.st_dev, s.st_ino, s.st_mode, s.st_nlink, s.st_size,
            s.st_mtime_ns, s.st_ctime_ns, s.st_uid, s.st_gid)


def open_absolute_dir(path):
    require(path.startswith("/") and os.path.normpath(path) == path and path != "/", "stale")
    fd = os.open("/", READDIR_FLAGS)
    try:
        for part in path.split("/")[1:]:
            require(part not in ("", ".", ".."), "stale")
            nxt = os.open(part, READDIR_FLAGS, dir_fd=fd)
            os.close(fd)
            fd = nxt
        return fd
    except BaseException:
        os.close(fd)
        raise


def header(data, field):
    match = re.search(rb"^(?:[ \t]*<\?php)?[ \t/*#@]*" + field + rb":(.*)$",
                      data[:8192].replace(b"\r", b"\n"), re.I | re.M)
    return re.sub(rb"\s*(?:\*/|\?>).*", b"", match.group(1)).strip() if match else b""


def snapshot(target, deadline, destination=None):
    """Descriptor-relative immutable PHP copy plus digest of every bounded file.
    Never follow symlinks, open special files, or accept hardlinked sources.
    """
    filename, version, root = target["file"], target["version"], target["root"]
    require(isinstance(filename, str) and FILE.fullmatch(filename) and len(filename) <= 192
            and filename.count("/") <= 1 and filename.endswith(".php"), "stale")
    require(isinstance(version, str) and 0 < len(version.encode("utf-8")) <= 200, "stale")
    parts = filename.split("/")
    main = parts[-1]
    single = len(parts) == 1
    rootfd = open_absolute_dir(root)
    scopefd = None
    entries = 0
    files = 0
    total = 0
    hashes = []
    php_files = []
    main_seen = False

    def read_file(fd, name, rel, observed):
        nonlocal files, total, main_seen
        require(stat.S_ISREG(observed.st_mode) and observed.st_nlink == 1, "unsupported")
        require(observed.st_size <= LIMITS["file_bytes"], "limited")
        files += 1
        total += observed.st_size
        require(files <= LIMITS["files"] and total <= LIMITS["bytes"], "limited")
        source = os.open(name, READ_FLAGS, dir_fd=fd)
        with os.fdopen(source, "rb") as stream:
            require(identity(os.fstat(stream.fileno())) == identity(observed), "stale")
            data = stream.read(LIMITS["file_bytes"] + 1)
            require(len(data) == observed.st_size and identity(os.fstat(stream.fileno())) == identity(observed), "stale")
        require(identity(os.stat(name, dir_fd=fd, follow_symlinks=False)) == identity(observed), "stale")
        hashes.append((rel, len(data), hashlib.sha256(data).hexdigest()))
        if rel.lower().endswith(".php"):
            require(FILE.fullmatch(rel) and len(rel.encode()) <= 192, "unsupported")
            if "/" not in rel and header(data, b"Plugin Name"):
                require(rel == main and header(data, b"Version") == version.encode(), "stale")
                main_seen = True
            php_files.append(rel)
            if destination is not None:
                out = destination / rel
                out.parent.mkdir(parents=True, exist_ok=True)
                with out.open("xb") as file:
                    file.write(data)
                out.chmod(0o400)

    def visit(fd, prefix, depth):
        nonlocal entries
        require(depth <= LIMITS["depth"], "limited")
        before = os.fstat(fd)
        with os.scandir(fd) as items:
            for entry in items:
                remaining(deadline)
                entries += 1
                require(entries <= LIMITS["files"], "limited")
                name = entry.name
                require(SEGMENT.fullmatch(name) and name not in (".", ".."), "unsupported")
                rel = prefix + name
                require(len(rel.encode()) <= 192, "unsupported")
                observed = os.stat(name, dir_fd=fd, follow_symlinks=False)
                if stat.S_ISDIR(observed.st_mode):
                    child = os.open(name, READDIR_FLAGS, dir_fd=fd)
                    try:
                        require(identity(os.fstat(child)) == identity(observed), "stale")
                        visit(child, rel + "/", depth + 1)
                        require(identity(os.stat(name, dir_fd=fd, follow_symlinks=False)) == identity(observed), "stale")
                    finally:
                        os.close(child)
                else:
                    read_file(fd, name, rel, observed)
        require(identity(os.fstat(fd)) == identity(before), "stale")

    try:
        if single:
            read_file(rootfd, main, main, os.stat(main, dir_fd=rootfd, follow_symlinks=False))
        else:
            before = os.stat(parts[0], dir_fd=rootfd, follow_symlinks=False)
            require(stat.S_ISDIR(before.st_mode), "stale")
            scopefd = os.open(parts[0], READDIR_FLAGS, dir_fd=rootfd)
            require(identity(os.fstat(scopefd)) == identity(before), "stale")
            visit(scopefd, "", 0)
            require(identity(os.stat(parts[0], dir_fd=rootfd, follow_symlinks=False)) == identity(before), "stale")
        checkfd = open_absolute_dir(root)
        try:
            require(identity(os.fstat(checkfd)) == identity(os.fstat(rootfd)), "stale")
        finally:
            os.close(checkfd)
    finally:
        if scopefd is not None:
            os.close(scopefd)
        os.close(rootfd)
    require(main_seen and php_files and total > 0, "stale")
    digest = hashlib.sha256(json.dumps(sorted(hashes), separators=(",", ":"), ensure_ascii=True).encode()).hexdigest()
    return dict(digest=digest, files=files, bytes=total), sorted(php_files)


def trusted_path(path, directory=False):
    """Only root-owned, non-user-writable distro paths are trusted."""
    original = pathlib.Path(path)
    resolved = original.resolve(strict=True)
    require(str(resolved).startswith(("/usr/", "/lib/","/lib64/")), "unavailable")
    for p in (resolved, *resolved.parents):
        s = p.stat()
        require(s.st_uid == 0 and not s.st_mode & 0o022, "unavailable")
    require(resolved.is_dir() if directory else resolved.is_file(), "unavailable")
    return str(resolved)


def child_limits():
    resource.setrlimit(resource.RLIMIT_CPU, (5, 6))
    resource.setrlimit(resource.RLIMIT_AS, (384*1024**2, 384*1024**2))
    resource.setrlimit(resource.RLIMIT_FSIZE, (LIMITS["report_bytes"], LIMITS["report_bytes"]))
    resource.setrlimit(resource.RLIMIT_CORE, (0, 0))


def command(args, deadline, fds=(), budget=None):
    """Hard wall-clock, capped files (not unbounded PIPE capture), clean env."""
    timeout = min(remaining(deadline), budget or LIMITS["hard_seconds"])
    with tempfile.TemporaryFile() as out, tempfile.TemporaryFile() as err:
        try:
            p = subprocess.run(args, stdin=subprocess.DEVNULL, stdout=out, stderr=err,
                               cwd="/", env=ENV, close_fds=True, pass_fds=fds,
                               preexec_fn=child_limits, timeout=timeout)
        except subprocess.TimeoutExpired as e:
            raise Failure("limited") from e
        out.seek(0)
        err.seek(0)
        stdout = out.read(LIMITS["report_bytes"]+1)
        stderr = err.read(65537)
        require(len(stdout) <= LIMITS["report_bytes"] and len(stderr) <= 65536, "limited")
        return p.returncode, stdout, stderr


def host(deadline):
    require(sys.platform == "linux" and os.geteuid() != 0, "unavailable")
    arch = platform.machine()
    require(arch in ("x86_64", "aarch64"), "unavailable")
    bwrap = trusted_path("/usr/bin/bwrap")
    php = trusted_path("/usr/bin/php")
    rc, out, err = command([php, "-n", "-r", 'echo PHP_SAPI," ",PHP_VERSION_ID," ",ini_get("extension_dir");'], deadline, budget=1)
    require(rc == 0 and not err, "unavailable")
    match = re.fullmatch(rb"cli (\d{5,6}) (/usr/lib/php/[0-9]+)", out)
    require(match and int(match.group(1)) >= 70400, "unavailable")
    extension_dir = match.group(2).decode()
    trusted_path(extension_dir, True)
    triplet = "x86_64-linux-gnu" if arch == "x86_64" else "aarch64-linux-gnu"
    lib = "/usr/lib/" + triplet
    trusted_path(lib, True)
    loader = "/lib64/ld-linux-x86-64.so.2" if arch == "x86_64" else "/lib/ld-linux-aarch64.so.1"
    loader_real = trusted_path(loader)
    zoneinfo = trusted_path("/usr/share/zoneinfo", True)
    mounts = ["--ro-bind", lib, lib, "--ro-bind", lib, "/lib/" + triplet,
              "--ro-bind", loader_real, loader, "--ro-bind", extension_dir, extension_dir,
              "--ro-bind", php, "/runtime/php", "--ro-bind", zoneinfo, "/usr/share/zoneinfo"]
    extensions = []
    # Only the needed PHP extensions; no site php.ini, auto_prepend, or user INI.
    for name in ("ctype", "tokenizer", "simplexml", "xml", "xmlreader", "xmlwriter", "dom",
                 "mbstring", "iconv", "posix", "sockets"):
        path = pathlib.Path(extension_dir) / (name + ".so")
        if path.is_file():
            trusted_path(str(path))
            extensions += ["-d", "extension=" + name]
    php_args = ["-n", "-d", "extension_dir="+extension_dir] + extensions
    php_args += ["-d", "memory_limit=64M", "-d", "allow_url_fopen=0", "-d", "allow_url_include=0",
                 "-d", "display_errors=stderr", "-d", "log_errors=0",
                 "-d", "disable_functions=exec,passthru,shell_exec,system,popen,proc_open,curl_exec,fsockopen,pfsockopen,stream_socket_client"]
    return bwrap, mounts, php_args


def filter_file():
    # Use distro libseccomp, not a file or policy supplied by WordPress/target.
    triplet = "x86_64-linux-gnu" if platform.machine() == "x86_64" else "aarch64-linux-gnu"
    lib = ctypes.CDLL(trusted_path("/usr/lib/"+triplet+"/libseccomp.so.2"), use_errno=True)
    lib.seccomp_init.argtypes = [ctypes.c_uint32]
    lib.seccomp_init.restype = ctypes.c_void_p
    lib.seccomp_syscall_resolve_name.argtypes = [ctypes.c_char_p]
    lib.seccomp_syscall_resolve_name.restype = ctypes.c_int
    lib.seccomp_rule_add.argtypes = [ctypes.c_void_p, ctypes.c_uint32, ctypes.c_int, ctypes.c_uint]
    lib.seccomp_export_bpf.argtypes = [ctypes.c_void_p, ctypes.c_int]
    lib.seccomp_release.argtypes = [ctypes.c_void_p]
    ctx = lib.seccomp_init(0x7fff0000)
    require(ctx, "unavailable")
    fd = tempfile.TemporaryFile()
    try:
        for name in DENIED:
            n = lib.seccomp_syscall_resolve_name(name.encode())
            require(n >= 0 and lib.seccomp_rule_add(ctx, 0x00050000 | errno.EPERM, n, 0) == 0, "unavailable")
        require(lib.seccomp_export_bpf(ctx, fd.fileno()) == 0, "unavailable")
        fd.seek(0)
        return fd
    except BaseException:
        fd.close()
        raise
    finally:
        lib.seccomp_release(ctx)


def sandbox(runtime, fixture, engine, args, deadline):
    bwrap, mounts, php_args = runtime
    with filter_file() as policy:
        cmd = [bwrap, "--unshare-user", "--unshare-pid", "--unshare-ipc", "--unshare-uts",
               "--die-with-parent", "--new-session", "--cap-drop", "ALL",
               "--clearenv", "--setenv", "PATH", "/runtime", "--setenv", "HOME", "/tmp",
               "--setenv", "LANG", "C", "--setenv", "LC_ALL", "C", "--setenv", "TZ", "UTC"]
        cmd += mounts
        cmd += ["--proc", "/proc", "--dev", "/dev", "--tmpfs", "/tmp",
                "--ro-bind", str(fixture), "/fixture", "--chdir", "/fixture",
                "--seccomp", str(policy.fileno())]
        if engine is not None:
            cmd += ["--ro-bind", str(engine), "/engine"]
        return command(cmd + ["/runtime/php"] + php_args + args, deadline, (policy.fileno(),))


def probe(runtime, temp, deadline):
    fixture = temp / "probe"
    fixture.mkdir(mode=0o700)
    (fixture / "sentinel").write_text("unchanged", encoding="ascii")
    code = ('echo json_encode([PHP_SAPI==="cli",PHP_VERSION_ID>=70400,extension_loaded("tokenizer"),'
            'extension_loaded("simplexml"),extension_loaded("xmlreader"),extension_loaded("xmlwriter"),'
            '!file_exists("/etc/passwd"),file_get_contents("/fixture/sentinel")==="unchanged",'
            '@file_put_contents("/fixture/sentinel","blocked")===false,'
            '@socket_create(AF_INET,SOCK_STREAM,SOL_TCP)===false && socket_last_error()===1,'
            'function_exists("pcntl_fork") && @pcntl_fork()===-1]);')
    rc, out, err = sandbox(runtime, fixture, None, ["-r", code], deadline)
    try:
        value = json.loads(out)
    except ValueError:
        raise Failure("unavailable")
    require(rc == 0 and not err and value == [True]*11 and (fixture/"sentinel").read_text()=="unchanged", "unavailable")


def unpack_engine(destination, deadline):
    archive = BASE / "official-sources.tar.gz"
    with archive.open("rb") as stream:
        data = stream.read(2097153)
    require(len(data) <= 2097152 and hashlib.sha256(data).hexdigest() == ARCHIVE_SHA256, "unavailable")
    # Read the verified bytes, not a reopened mutable archive pathname.
    import io
    size = 0
    count = 0
    with tarfile.open(fileobj=io.BytesIO(data), mode="r:gz") as src:
        for member in src:
            remaining(deadline)
            count += 1
            require(count <= 10000, "unavailable")
            rel = pathlib.PurePosixPath(member.name)
            require(not rel.is_absolute() and ".." not in rel.parts, "unavailable")
            out = destination.joinpath(*rel.parts)
            if member.isdir():
                out.mkdir(parents=True, exist_ok=True)
            elif member.isfile():
                size += member.size
                require(size <= 40*1024**2, "unavailable")
                out.parent.mkdir(parents=True, exist_ok=True)
                with src.extractfile(member) as source, out.open("xb") as sink:
                    sink.write(source.read(member.size+1))
                require(out.stat().st_size == member.size, "unavailable")
                out.chmod(0o400)
            else:
                raise Failure("unavailable")


def inspect(runtime, fixture, engine, files, profile, deadline):
    # No target configuration, no source execution, absolute pinned rulesets.
    installed = ",".join("/engine/vendor/"+p for p in PACKAGES)
    standards = {
        "wpcs": "/engine/vendor/wp-coding-standards/wpcs/WordPress/ruleset.xml",
        "plugin_check": "/engine/phpcs-rulesets/plugin-review.xml",
    }
    names = ("wpcs", "plugin_check") if profile == "combined" else (profile,)
    findings = []
    seen = {}
    omitted = []
    truncated = False
    for name in names:
        args = ["/engine/vendor/squizlabs/php_codesniffer/bin/phpcs", "--runtime-set", "installed_paths", installed,
                "--standard="+standards[name], "--report=json", "--extensions=php", "--no-cache",
                "--parallel=1", "--ignore-annotations"]
        if name == "wpcs":
            # Official Generic.PHP.Syntax spawns a shell, forbidden in this sandbox.
            args += ["--exclude=Generic.PHP.Syntax"]
            omitted += ["Generic.PHP.Syntax"]
        else:
            omitted += ["PluginCheck.StandaloneStaticChecks", "PluginCheck.RuntimeChecks", "PluginCheck.NativeFileExclusions"]
        rc, output, error = sandbox(runtime, fixture, engine, args + ["/fixture/"+f for f in files], deadline)
        require(rc in (0, 1, 2) and not error, "failed")
        report = json.loads(output)
        require(isinstance(report, dict) and isinstance(report.get("files"), dict), "failed")
        errors = warnings = 0
        for path, record in report["files"].items():
            require(path.startswith("/fixture/") and path[9:] in files, "failed")
            for msg in record["messages"]:
                typ = msg["type"].lower()
                require(typ in ("error", "warning"), "failed")
                errors += typ == "error"
                warnings += typ == "warning"
                finding = dict(file=path[9:], line=msg["line"], column=msg["column"],
                               code=msg["source"], type=typ, severity=msg["severity"], message=msg["message"])
                # Exact duplicates across the two profiles are not inflated.
                key = json.dumps(finding, ensure_ascii=False, sort_keys=True)
                if key in seen:
                    if name not in seen[key]["profiles"]:
                        seen[key]["profiles"].append(name)
                    continue
                if len(findings) >= LIMITS["findings"]:
                    truncated = True
                    continue
                finding["profiles"] = [name]
                seen[key] = finding
                findings.append(finding)
        require(report["totals"]["errors"] == errors and report["totals"]["warnings"] == warnings, "failed")
    findings.sort(key=lambda f: (f["type"] != "error", f["file"], f["line"], f["column"], f["code"], f["message"]))
    used = 2
    bounded = []
    for finding in findings:
        remaining(deadline)
        size = len(json.dumps(finding, ensure_ascii=True).encode())+1
        if used+size > LIMITS["report_bytes"]-16384:
            truncated = True
            break
        bounded.append(finding)
        used += size
    findings = bounded
    return dict(findings=findings, not_evaluated=omitted, complete=not omitted and not truncated, truncated=truncated)


def run(request, runtime=None):
    deadline = time.monotonic()+9.0
    require(request.get("operation") in ("snapshot", "inspect") and request.get("profile") in PROFILES, "failed")
    with tempfile.TemporaryDirectory(prefix="wpi-inspector-", dir="/tmp") as work:
        temp = pathlib.Path(work)
        runtime = runtime if runtime is not None else host(deadline)
        probe(runtime, temp, deadline)
        target = request["target"]
        if request["operation"] == "snapshot":
            return snapshot(target, deadline)[0]
        expected = request["manifest"]
        require(isinstance(expected, dict) and DIGEST.fullmatch(expected.get("digest","")), "failed")
        fixture, engine = temp/"fixture", temp/"engine"
        fixture.mkdir(mode=0o700)
        engine.mkdir(mode=0o700)
        manifest, files = snapshot(target, deadline, fixture)
        if manifest != expected:
            return dict(manifest, after_digest=manifest["digest"])
        unpack_engine(engine, deadline)
        result = inspect(runtime, fixture, engine, files, request["profile"], deadline)
        after, _ = snapshot(target, deadline)
        return dict(manifest, after_digest=after["digest"], php_files=len(files), **result)


def main():
    try:
        os.umask(0o077)
        # A non-root native distro worker only. No privileges or inherited environment.
        require(os.geteuid() != 0, "unavailable")
        raw = sys.stdin.buffer.read(8193)
        require(len(raw) <= 8192, "failed")
        request = json.loads(raw)
        output = json.dumps({"result":run(request)}, ensure_ascii=True, separators=(",", ":"))
        require(len(output.encode()) <= LIMITS["report_bytes"], "limited")
        sys.stdout.write(output)
    except Failure as e:
        sys.stdout.write(json.dumps({"error":e.reason}))
    except (OSError, ValueError, KeyError, TypeError, RuntimeError, subprocess.SubprocessError):
        sys.stdout.write('{"error":"unavailable"}')


if __name__ == "__main__":
    main()
