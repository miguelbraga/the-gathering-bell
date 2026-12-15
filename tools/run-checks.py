"""Run selected product checks offline. No install, build or repair actions."""
from contextlib import contextmanager
from datetime import datetime, timezone
import hashlib
import json
import os
from pathlib import Path
import re
import signal
import stat
import subprocess
import sys
import tempfile
import time

if __name__ == "__main__" and not sys.dont_write_bytecode:
    sys.exit(2)
import check_environment as env

ROOT = env.ROOT
PLUGIN = ROOT / "the-gathering-bell"
EXPECTED = {"php-lint": 6, "js-lint": 4, "regression": 66, "uninstall": 4,
            "translations": 4, "browser": 19, "mobile-list": 55, "list-spacing": 25}
LIMITS = dict(zip(EXPECTED, (15, 15, 60, 30, 60, 180, 300, 180)))
PRIORITY = (5, 6, 130, 124, 4, 3, 2, 1)
PHP = {"regression", "php-lint", "uninstall"}
UNINSTALL = ("normal", "purge", "locked", "multisite")
JS = ("admin-shortcodes.js", "assets/js/calendar.js", "assets/js/freshness.js",
      "assets/js/frontend.js")
PHP_FILES = ("the-gathering-bell.php", "uninstall.php", "includes/class-display.php",
             "includes/class-freshness.php", "includes/class-integration.php",
             "includes/class-rest-api.php")


def priority(codes):
    codes = set(codes)
    return next((code for code in PRIORITY if code in codes), 0)


def elapsed(start):
    return round((time.monotonic() - start) * 1000)


def git(*args):
    return subprocess.check_output(["git", "--no-optional-locks", *args], cwd=ROOT,
                                   stderr=subprocess.DEVNULL, timeout=15)


def redirected(info):
    return stat.S_ISLNK(info.st_mode) or bool(getattr(info, "st_file_attributes", 0) & 0x400)


def inventory(root, blobs=None):
    """Fingerprint raw working bytes. Optionally compare Git blobs allowing checkout CRLF."""
    result = {}
    pending = [root]
    while pending:
        path = pending.pop()
        rel = path.relative_to(root).as_posix()
        info = path.lstat()
        if redirected(info):
            raise OSError("Redirected entry")
        if stat.S_ISDIR(info.st_mode):
            if path != root:
                result[rel] = ("directory", 0, "")
            pending.extend(path.iterdir())
        elif stat.S_ISREG(info.st_mode) and path != root:
            data = path.read_bytes()
            result[rel] = ("file", len(data), hashlib.sha256(data).hexdigest())
            if blobs is not None and rel in blobs:
                def oid(raw):
                    return hashlib.sha1(b"blob %d\0" % len(raw) + raw).hexdigest()
                if oid(data) == blobs[rel]:
                    del blobs[rel]
                elif b"\0" not in data and oid(data.replace(b"\r\n", b"\n")) == blobs[rel]:
                    del blobs[rel]
        else:
            raise OSError("Unsupported entry")
    return result


def baseline(tree):
    entries = git("ls-tree", "-r", "-z", tree).split(b"\0")
    blobs = {}
    dirs = set()
    for entry in filter(None, entries):
        meta, name = entry.decode().split("\t", 1)
        mode, kind, oid = meta.split()
        if kind != "blob" or mode not in ("100644", "100755"):
            raise OSError("Unexpected Git tree")
        blobs[name] = oid
        dirs.update(p.as_posix() for p in Path(name).parents if p != Path("."))
    expected = set(blobs) | dirs
    before = inventory(PLUGIN, blobs)
    differences = sorted(set(before).symmetric_difference(expected) | set(blobs))
    if git("diff", "--no-ext-diff", "--name-only", "HEAD", "--", PLUGIN.name):
        differences.append("Git working tree differs from HEAD")
    if git("diff", "--cached", "--name-only", "HEAD", "--", PLUGIN.name):
        differences.append("Git index differs from HEAD")
    return before, differences


def delta(before, after):
    return {"added": sorted(after.keys() - before.keys()),
            "removed": sorted(before.keys() - after.keys()),
            "modified": sorted(k for k in before.keys() & after.keys() if before[k] != after[k])}


def destination(path):
    if not path:
        return None
    target = Path(path).absolute()
    for part in (target, *target.parents):
        if os.path.lexists(part) and redirected(part.lstat()):
            raise ValueError("Report paths cannot contain links or junctions.")
    target = target.resolve()
    if (target.is_relative_to(PLUGIN) or target.is_relative_to(ROOT / ".git")
            or not target.parent.is_dir() or target.exists()):
        raise ValueError("Choose a new report file outside the plugin in an existing directory.")
    if target.is_relative_to(ROOT):
        rel = target.relative_to(ROOT).as_posix()
        if git("ls-files", "-z", "--", ":(literal)" + rel) or git(
                "ls-tree", "-r", "-z", "HEAD", "--", ":(literal)" + rel):
            raise ValueError("Report path is tracked.")
    return target


def write_report(target, report):
    # Publish atomically without overwriting an existing file.
    with tempfile.NamedTemporaryFile(dir=target.parent, delete=False) as tmp:
        name = tmp.name
    try:
        Path(name).write_text(json.dumps(report, indent=2) + "\n", encoding="utf-8")
        if os.name == "nt":
            os.rename(name, target)
        else:
            os.link(name, target)
    finally:
        Path(name).unlink(missing_ok=True)


@contextmanager
def process_group(command, child_env):
    """Gate Windows startup until a private job owns the launcher and its descendants."""
    options = dict(cwd=ROOT, stdout=subprocess.PIPE, stderr=subprocess.PIPE, env=child_env)
    if os.name != "nt":
        process = subprocess.Popen(command, start_new_session=True, **options)
        try:
            yield process
        finally:
            try:
                os.killpg(process.pid, signal.SIGKILL)
            except ProcessLookupError:
                pass
            process.wait()
        return

    import ctypes as c
    from ctypes import wintypes as w
    kernel = c.WinDLL("kernel32", use_last_error=True)
    kernel.CreateJobObjectW.restype = w.HANDLE
    kernel.AssignProcessToJobObject.argtypes = [w.HANDLE, w.HANDLE]
    kernel.TerminateJobObject.argtypes = [w.HANDLE, w.UINT]
    kernel.CloseHandle.argtypes = [w.HANDLE]
    job = kernel.CreateJobObjectW(None, None)
    if not job:
        raise c.WinError(c.get_last_error())
    process = None
    assigned = False
    try:
        gate = ("import sys,subprocess; "
                "sys.exit(subprocess.call(sys.argv[1:],stdin=subprocess.DEVNULL) "
                "if sys.stdin.buffer.read(1)==b'1' else 4)")
        process = subprocess.Popen([sys.executable, "-I", "-S", "-X", "utf8", "-B",
                                    "-c", gate, *command], stdin=subprocess.PIPE,
                                   creationflags=subprocess.CREATE_NEW_PROCESS_GROUP, **options)
        assigned = kernel.AssignProcessToJobObject(job, int(process._handle))
        if not assigned:
            raise c.WinError(c.get_last_error())
        process.stdin.write(b"1")
        process.stdin.close()
        process.stdin = None
        yield process
    finally:
        try:
            if assigned:
                if not kernel.TerminateJobObject(job, 1):
                    raise c.WinError(c.get_last_error())
            elif process:
                process.kill()
            if process:
                process.wait(timeout=5)
                for stream in (process.stdin, process.stdout, process.stderr):
                    if stream:
                        stream.close()
        finally:
            kernel.CloseHandle(job)


def run_process(cmd, timeout, child_env=None):
    with process_group(cmd, child_env) as p:
        try:
            deadline = time.monotonic() + timeout
            while True:
                try:
                    out, err = p.communicate(timeout=min(0.25, deadline - time.monotonic()))
                    break
                except subprocess.TimeoutExpired:
                    if time.monotonic() >= deadline:
                        raise
            return p.returncode, out.decode("utf-8", "replace"), err.decode("utf-8", "replace")
        finally:
            if os.name != "nt":
                p.stdout.close()
                p.stderr.close()


PYTHON_SUITES = env.BROWSER | {"translations"}
# Use the same entry point for the probe and the suite. Check before loading test code.
GUARD = """import os, sys
if not __debug__ or sys.flags.optimize or os.environ.get('PYTHONOPTIMIZE', '') not in ('', '0'):
    sys.exit(6)
if not sys.flags.utf8_mode or not sys.dont_write_bytecode:
    sys.exit(2)
if sys.argv[1] == '--probe':
    print('Python flags verified')
else:
    import runpy
    sys.argv = sys.argv[1:]
    sys.path.insert(0, os.path.dirname(os.path.abspath(sys.argv[0])))
    runpy.run_path(sys.argv[0], run_name='__main__')
"""


def execute(cmd, timeout, cache=None, *, product_python=False):
    if not product_python:
        return run_process(cmd, timeout)
    child_env = os.environ.copy()
    if cache:
        child_env["PLAYWRIGHT_BROWSERS_PATH"] = cache
    prefix = [*cmd[:-1], "-c", GUARD]
    rc, out, err = run_process([*prefix, "--probe"], 15, child_env)
    if rc or out.strip() != "Python flags verified":
        return 6, "", "Python preflight rejected"
    return run_process([*prefix, cmd[-1]], timeout, child_env)


def contract(suite, label, rc, out, err):
    if suite in PYTHON_SUITES and rc == 6:
        return 6, "Python safety check failed"
    lines = out.splitlines()
    if suite in env.BROWSER:
        if "UnsafeLaunch:" in err:
            return 6, "Browser policy rejected launch"
        if not any(line.startswith("Chromium ") and "CDP launch arguments verified" in line
                   for line in lines):
            return 4, "Browser launch not verified"
    if rc:
        return (1, "Check failed") if rc == 1 or suite.endswith("-lint") else (4, "Process error")
    if suite == "php-lint":
        if len(lines) != 1 or not lines[0].startswith("No syntax errors detected in "):
            return 4, "Missing PHP lint confirmation"
    elif suite == "js-lint":
        if lines or err.strip():
            return 4, "Unexpected syntax probe output"
    elif suite == "uninstall":
        if lines != ["PASS uninstall " + label]:
            return 4, "Missing scenario confirmation"
    else:
        totals = [line for line in lines if line.lstrip().startswith("TOTAL")]
        if totals != [f"TOTAL {EXPECTED[suite]}"] or lines[-1:] != totals:
            return 4, "Missing, duplicate, misplaced or unexpected total"
        if sum(line.startswith("PASS ") for line in lines) != EXPECTED[suite]:
            return 4, "Progress count disagrees with final total"
        if any(line.startswith("FAIL") for line in lines):
            return 4, "Conflicting completion signals"
    return 0, "Completed"


def commands(suite, args):
    if suite in PHP:
        php = env.executable(args.php)
        prefix = [str(php), *env.php_options(args, php)]
        if suite == "php-lint":
            for name in PHP_FILES:
                yield name, [*prefix, "-l", f"{PLUGIN.name}/{name}"]
        elif suite == "uninstall":
            for scenario in UNINSTALL:
                yield scenario, [*prefix, "tests/uninstall.php", scenario]
        else:
            yield suite, [*prefix, "tests/regression.php"]
    elif suite == "js-lint":
        for name in JS:
            yield name, [str(env.executable(args.node)), "--check", f"{PLUGIN.name}/{name}"]
    else:
        yield suite, [sys.executable, "-X", "utf8", "-B", "tests/" + suite.replace("-", "_") + ".py"]


def requirements(suite, findings):
    groups = {"PHP": PHP, "PHP CLI": PHP, "OpenSSL": {"regression"},
              "Node.js": {"js-lint"}, "node --check": {"js-lint"},
              "Babel": {"translations"}, "pip check": env.BROWSER | {"translations"},
              "greenlet": env.BROWSER, "playwright": env.BROWSER, "Chromium": env.BROWSER}
    return [f for f in findings if f.code and suite in groups.get(f.name, EXPECTED)]


def plan(args):
    chosen = set(args.suite or EXPECTED)
    return [dict(id=name, expected=n, status="pending" if name in chosen else "not_selected",
                 passed=0, failed=0, unverified=0, skipped=0, interrupted=0,
                 duration_ms=0, steps=[], code=0, reason="")
            for name, n in EXPECTED.items()]


def check_integrity(before, integrity):
    try:
        after = inventory(PLUGIN)
    except OSError:
        integrity["status"] = "unreadable"
        return False
    changes = delta(before, after)
    integrity["files_after"] = sum(v[0] == "file" for v in after.values())
    if any(changes.values()):
        integrity.update(changes, status="changed")
        return False
    return True


def run_suites(args, suites, findings, before, integrity):
    stop = None
    cache = args.browser_cache
    if cache and cache != "0":
        cache = str(Path(cache).resolve())
    for item in suites:
        if item["status"] != "pending":
            continue
        name = item["id"]
        errors = requirements(name, findings)
        if stop or errors:
            code = stop or priority(f.code for f in errors)
            item.update(status="skipped", skipped=item["expected"], code=code,
                        reason="Stopped earlier" if stop else ", ".join(f.name for f in errors))
            if args.fail_fast:
                stop = code
            continue
        if args.dry_run:
            item.update(status="planned", reason="Dry run")
            continue
        started = time.monotonic()
        item["status"] = "running"
        for label, cmd in commands(name, args):
            count = 1 if name in ("php-lint", "js-lint", "uninstall") else item["expected"]
            display = [Path(cmd[0]).name, *["extension_dir=<ext>" if a.startswith("extension_dir=")
                                           else a for a in cmd[1:]]]
            step = dict(label=label, command=display, exit_code=None)
            item["steps"].append(step)
            clock = time.monotonic()
            try:
                if name in PYTHON_SUITES:
                    rc, out, err = execute(cmd, LIMITS[name], cache if name in env.BROWSER else None,
                                           product_python=True)
                else:
                    rc, out, err = execute(cmd, LIMITS[name])
                step["exit_code"] = rc
                code, reason = contract(name, label, rc, out, err)
                if name in env.BROWSER:
                    step["launch_verified"] = "CDP launch arguments verified" in out
                    match = re.search(r"^Chromium ([0-9.]+): sandbox requested, CDP launch arguments verified",
                                      out, re.MULTILINE)
                    step["chromium_version"] = match[1] if match else None
            except subprocess.TimeoutExpired:
                code, reason = 124, "Timeout"
            except KeyboardInterrupt:
                code, reason = 130, "Interrupted"
            except OSError:
                code, reason = 4, "Unable to run or clean up process"
            step.update(code=code, reason=reason, duration_ms=elapsed(clock))
            if code == 0:
                item["passed"] += count
            elif code in (124, 130):
                item["interrupted"] += count
            elif code == 1 and count == 1:
                item["failed"] += 1
            else:
                item["unverified"] += count
            if not check_integrity(before, integrity):
                code, reason = 5, "Installable files changed or unreadable"
            if code and priority([code, item["code"]]) == code:
                item.update(code=code, reason=reason)
            if code in (5, 6, 130) or (code and args.fail_fast):
                stop = code
                break
        item["duration_ms"] = elapsed(started)
        item["skipped"] = item["expected"] - sum(item[k] for k in (
            "passed", "failed", "interrupted", "unverified"))
        if item["skipped"] and not item["code"]:
            item.update(code=4, reason="Incomplete execution")
        item["status"] = {0: "passed", 1: "failed", 124: "interrupted",
                          130: "interrupted"}.get(item["code"], "error")


def summarize(report, codes):
    suites = [i for i in report["suites"] if i["status"] != "not_selected"]
    for item in suites:
        if item["status"] in ("pending", "running"):
            state = "skipped" if item["status"] == "pending" else "interrupted"
            remaining = item["expected"] - sum(item[k] for k in (
                "passed", "failed", "interrupted", "skipped", "unverified"))
            item[state] += remaining
            item.update(status=state, code=priority(codes) or 4, reason="Execution stopped")
    code = priority([*codes, *(i["code"] for i in suites)])
    if not code and any(i["status"] != ("planned" if report["dry_run"] else "passed")
                        for i in suites):
        code = 4
    totals = {k: sum(i[k] for i in suites) for k in (
        "passed", "failed", "skipped", "interrupted", "unverified")}
    report["summary"] = dict(totals, selected_checks=sum(i["expected"] for i in suites),
                             exit_code=code, overall_status="failed" if code else
                             ("dry_run" if report["dry_run"] else "passed"))
    return code


def main(argv=None):
    cli = env.parser(standalone=False)
    cli.description = __doc__
    cli.add_argument("--dry-run", action="store_true")
    cli.add_argument("--fail-fast", action="store_true")
    cli.add_argument("--json", metavar="PATH")
    args = cli.parse_args(argv)
    start = time.monotonic()
    report = dict(schema_version=1, project=PLUGIN.name, plugin_version="1.0.0",
                  started_at=datetime.now(timezone.utc).isoformat(), profile=args.profile,
                  dry_run=args.dry_run, mode="selected" if args.suite else "full",
                  repository={}, environment={}, suites=plan(args), integrity={"status": "unchecked"})
    codes = []
    before = target = None
    try:
        target = destination(args.json)
        if args.require_clean and target and target.is_relative_to(ROOT):
            target = None
            raise ValueError("Choose an external report for a clean run.")
        findings = list(env.static_checks(args))
        for f in findings:
            if f.level != "SKIP":
                print(f"[{f.level}] {f.name}: {f.detail}")
            if f.name in ("branch", "commit", "installable tree", "working tree"):
                report["repository"][f.name.replace(" ", "_")] = f.detail
            else:
                report["environment"][f.name] = {"status": f.level, "detail": f.detail}
        codes.extend(f.code for f in findings if f.code)
        tree = report["repository"].get("installable_tree")
        if tree and re.fullmatch("[0-9a-f]{40}", tree):
            try:
                before, pre = baseline(tree)
            except OSError:
                report["integrity"]["status"] = "unreadable"
                codes.append(5)
                raise
            files = {f for f, v in before.items() if v[0] == "file"}
            report["integrity"].update(status="preexisting" if pre else "passed",
                                       files_before=len(files), preexisting=pre,
                                       added=[], removed=[], modified=[])
            if pre or tree != "25559f3659714e5fca30084717b311857b01d4e1":
                report["integrity"]["status"] = "preexisting"
                codes.append(5)
                print("Frozen Git tree or initial file inventory mismatch.")
            elif ({f for f in files if f.endswith(".php")} != set(PHP_FILES) or
                  {f for f in files if f.endswith(".js") and not f.startswith("assets/vendor/")} != set(JS)):
                codes.append(4)
                print("Unexpected lint inventory.")
            else:
                run_suites(args, report["suites"], findings, before, report["integrity"])
        elif not codes:
            codes.append(4)
    except KeyboardInterrupt:
        codes.append(130)
    except ValueError:
        print("Invalid configuration. Check PHP arguments and choose a new JSON destination.")
        codes.append(2)
    except (OSError, RuntimeError, subprocess.SubprocessError):
        print("Could not verify the checkout or run diagnostics.")
        codes.append(4)
    finally:
        if before is not None and not check_integrity(before, report["integrity"]):
            codes.append(5)
    if report["repository"].get("commit"):
        try:
            report["repository"]["clean_after_checks"] = not bool(
                git("status", "--porcelain", "--untracked-files=all"))
            if args.require_clean and not report["repository"]["clean_after_checks"]:
                print("Final Git status is dirty. Review staged, unstaged and untracked files.")
                codes.append(2)
        except (OSError, subprocess.SubprocessError):
            codes.append(4)
    report["duration_ms"] = elapsed(start)
    code = summarize(report, codes)
    if target:
        try:
            write_report(target, report)
        except OSError:
            print("Cannot write JSON report. Check permissions and destination.")
            code = summarize(report, [code, 4])
    for item in report["suites"]:
        if item["status"] != "not_selected":
            print(f"{item['id']:14} {item['status']:12} {item['passed']}/{item['expected']} "
                  f"{item['duration_ms']} ms {item['reason']}")
    print("Integrity:", report["integrity"]["status"])
    print("Summary:", json.dumps(report["summary"]))
    return code


if __name__ == "__main__":
    sys.exit(main())
