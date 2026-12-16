"""Development diagnostics. Browser launch requires explicit opt-in."""
import argparse
from dataclasses import dataclass
from importlib import metadata
import json
import os
from pathlib import Path
import platform
import re
import shutil
import subprocess
import sys

ROOT = Path(__file__).resolve().parents[1]
BROWSER = {"browser", "mobile-list", "list-spacing"}
SUITES = BROWSER | {"php-lint", "js-lint", "regression", "uninstall", "translations"}
PINS = {"Babel": "2.18.0", "playwright": "1.66.0", "greenlet": "3.5.6"}


@dataclass(frozen=True)
class Finding:
    level: str
    name: str
    detail: str
    code: int = 0


def exit_code(findings):
    return max((item.code for item in findings), default=0)


def executable(value):
    path = shutil.which(value)
    if not path or (os.name == "nt" and Path(path).suffix.lower() != ".exe"):
        return None
    return Path(path).absolute()


def probe(*cmd, stdin=None):
    """Keep raw stderr and host-specific failure details out of reports."""
    try:
        proc = subprocess.run(cmd, cwd=ROOT, input=stdin, capture_output=True,
                              text=True, encoding="utf-8", errors="replace", timeout=15)
    except (OSError, subprocess.TimeoutExpired):
        return None
    return proc.stdout.strip() if proc.returncode == 0 else None


def version(name, actual, expected, strict, minimum=None):
    if not actual or not re.fullmatch(r"\d+\.\d+\.\d+", actual):
        return Finding("ERROR", name, "Cannot verify version. Check the selected runtime.", 3)
    if minimum and tuple(map(int, actual.split("."))) < minimum:
        return Finding("ERROR", name, f"{actual} below minimum {'.'.join(map(str, minimum))}", 3)
    if actual == expected:
        return Finding("OK", name, actual)
    return Finding("ERROR" if strict else "WARN", name,
                   f"{actual}, reference {expected}. Select the recorded version for parity.",
                   3 if strict else 0)


def php_options(args, php):
    # No arbitrary ini assignments, code, scripts, or user-selected extension files.
    raw = args.php_arg
    no_ini = raw[:1] == ["-n"]
    rest = raw[1:] if no_ini else raw
    if rest not in ([], ["-d", "extension=openssl"]) or (rest and not args.php_extension_dir):
        raise ValueError("Use only -n or -d extension=openssl with --php-extension-dir.")
    opts = ["-n"] if no_ini else []
    if args.php_extension_dir:
        directory = Path(args.php_extension_dir).resolve()
        expected = php.resolve().parent / "ext"
        if not directory.is_dir() or directory != expected or not rest:
            raise ValueError("Use the selected PHP's adjacent ext directory with -d extension=openssl.")
        opts.extend(["-d", f"extension_dir={directory}"])
    return [*opts, *rest]


def repository(require_clean):
    git = executable("git")
    if not git:
        yield Finding("ERROR", "Git", "Make Git available on PATH.", 3)
        return
    def read(*args):
        return probe(git, "--no-optional-locks", *args)

    root = read("rev-parse", "--show-toplevel")
    if not root or Path(root).resolve() != ROOT:
        yield Finding("ERROR", "Git", "Use the project checkout as the repository root.", 2)
        return
    yield Finding("OK", "Git root", ROOT.name)
    for label, command in [
        ("Git", ["--version"]), ("branch", ["rev-parse", "--abbrev-ref", "HEAD"]),
        ("commit", ["rev-parse", "HEAD"]),
        ("installable tree", ["rev-parse", "--verify", "HEAD:the-gathering-bell"]),
    ]:
        value = read(*command)
        if value:
            yield Finding("OK", label, "detached HEAD" if value == "HEAD" else value)
        else:
            yield Finding("ERROR", label, "Check Git checkout and HEAD.", 4)
    state = read("status", "--porcelain", "--untracked-files=all")
    if state is None:
        yield Finding("ERROR", "working tree", "Cannot read Git status.", 4)
    elif state:
        yield Finding("ERROR" if require_clean else "WARN", "working tree",
                      "Local changes present. Review git status.", 2 if require_clean else 0)
    else:
        yield Finding("OK", "working tree", "clean")


def python_checks(strict):
    system = {"win32": "Windows", "darwin": "macOS", "linux": "Linux"}.get(sys.platform, sys.platform)
    if system == "Windows":
        yield Finding("OK", "platform", "Windows (historical baseline)")
    else:
        yield Finding("ERROR" if strict else "WARN", "platform",
                      f"{system} unvalidated. Windows required for reference.", 3 if strict else 0)
    yield version("Python", platform.python_version(), "3.12.10", strict, (3, 10))
    if sys.prefix == sys.base_prefix and not hasattr(sys, "real_prefix"):
        yield Finding("ERROR" if strict else "WARN", "venv",
                      "Select a dedicated virtual environment.", 3 if strict else 0)
    else:
        yield Finding("OK", "venv", "active")
    if (not __debug__ or sys.flags.optimize or
            os.environ.get("PYTHONOPTIMIZE", "") not in ("", "0")):
        yield Finding("ERROR", "assertions", "Remove -O, -OO and PYTHONOPTIMIZE.", 6)
    else:
        yield Finding("OK", "assertions", "enabled")
    if sys.flags.utf8_mode != 1 or not sys.dont_write_bytecode:
        yield Finding("ERROR", "Python flags", "Invoke python -X utf8 -B.", 2)
    else:
        yield Finding("OK", "Python flags", "UTF-8 enabled, bytecode writes disabled")


def chromium(cache, strict):
    """Inspect Playwright's local manifest and matching headless shell installation."""
    if os.environ.get("CHROMIUM_PATH"):
        return Finding("ERROR", "Chromium", "Unset CHROMIUM_PATH to use managed Chromium.", 2)
    try:
        manifest = metadata.distribution("playwright").locate_file(
            "playwright/driver/package/browsers.json")
        entry = next(b for b in json.loads(manifest.read_text(encoding="utf-8"))["browsers"]
                     if b["name"] == "chromium-headless-shell")
        rev, expected = entry["revision"], entry["browserVersion"]
        if not isinstance(rev, str) or not rev.isdecimal() or not isinstance(expected, str):
            raise ValueError()
    except (OSError, ValueError, KeyError, TypeError, StopIteration, metadata.PackageNotFoundError):
        return Finding("ERROR", "Chromium", "Check the Playwright browser manifest.", 3)
    if strict and (rev, expected) != ("1259", "160.0.8195.19"):
        return Finding("ERROR", "Chromium", "Reference requires build 1259 (160.0.8195.19).", 3)
    if cache == "0":
        base = manifest.parent / ".local-browsers"
    elif cache:
        base = Path(cache)
    elif sys.platform == "win32":
        base = Path(os.environ.get("LOCALAPPDATA", Path.home() / "AppData/Local")) / "ms-playwright"
    elif sys.platform == "darwin":
        base = Path.home() / "Library/Caches/ms-playwright"
    else:
        base = Path(os.environ.get("XDG_CACHE_HOME", Path.home() / ".cache")) / "ms-playwright"
    folder = base / f"chromium_headless_shell-{rev}"
    binary = "chrome-headless-shell.exe" if os.name == "nt" else "chrome-headless-shell"
    if (folder / "INSTALLATION_COMPLETE").is_file() and any(
            p.is_file() and os.access(p, os.X_OK) for p in folder.glob("*/" + binary)):
        return Finding("OK", "Chromium", f"Headless Shell build {rev}, manifest version {expected}")
    return Finding("ERROR", "Chromium",
                   f"Check --browser-cache or provision Playwright Chromium build {rev} separately.", 3)


def packages(names, strict):
    installed = {}
    for name in names:
        try:
            actual = metadata.version(name)
        except metadata.PackageNotFoundError:
            yield Finding("ERROR", name, "Missing. Review requirements-dev.txt in the selected venv.", 3)
            continue
        installed[name] = actual
        if name == "greenlet" and installed.get("playwright") == PINS["playwright"] and (
                re.fullmatch(r"\d+\.\d+\.\d+", actual)
                and not (3, 1, 1) <= tuple(map(int, actual.split("."))) < (4, 0, 0)):
            yield Finding("ERROR", name, "Playwright 1.66.0 requires greenlet >=3.1.1,<4.", 3)
        else:
            yield version(name, actual, PINS[name], strict)
        module = {"Babel": "from babel.messages import pofile, mofile",
                  "playwright": "from playwright.sync_api import sync_playwright",
                  "greenlet": "import greenlet"}[name]
        if probe(sys.executable, "-X", "utf8", "-B", "-c", module) is None:
            yield Finding("ERROR", name, "Import failed. Check dependencies and platform support.", 3)
    if names:
        result = probe(sys.executable, "-X", "utf8", "-B", "-m", "pip",
                       "--isolated", "--disable-pip-version-check", "check")
        if result is None:
            yield Finding("ERROR" if len(names) == len(PINS) else "WARN", "pip check",
                          "Run python -X utf8 -B -m pip check to inspect the full environment.",
                          3 if len(names) == len(PINS) else 0)
        else:
            yield Finding("OK", "pip check", "consistent")
    else:
        yield Finding("SKIP", "Python packages", "No external Python packages needed.")


def php_checks(args, strict, need_ssl):
    php = executable(args.php)
    if not php:
        yield Finding("ERROR", "PHP", "Select PHP CLI with --php.", 3)
        return
    opts = php_options(args, php)
    result = probe(php, *opts, "-r", 'echo PHP_SAPI,"|",PHP_VERSION,"|",'
                   'function_exists("openssl_sign") ? OPENSSL_VERSION_TEXT : "";')
    if not result or not result.startswith("cli|") or result.count("|") != 2:
        yield Finding("ERROR", "PHP", "Check PHP CLI and extension startup settings.", 3)
        return
    _, number, ssl = result.split("|")
    yield version("PHP CLI", number, "8.2.29", strict, (8, 2))
    if not need_ssl:
        yield Finding("SKIP", "OpenSSL", "Not required for the selected PHP checks.")
    elif not ssl:
        yield Finding("ERROR", "OpenSSL", "Enable the OpenSSL extension for this PHP CLI process.", 3)
    elif strict and ssl.split()[:2] != ["OpenSSL", "3.0.15"]:
        yield Finding("ERROR", "OpenSSL", "Select the reference Local PHP with OpenSSL 3.0.15.", 3)
    else:
        yield Finding("OK", "OpenSSL", ssl)


def launch_probe(cache):
    import process_control

    command = [sys.executable, "-X", "utf8", "-B", str(ROOT / "tests/browser_support.py")]
    if cache:
        command.append(str(Path(cache).resolve()) if cache != "0" else cache)
    try:
        code, stdout, _ = process_control.run_process(command, 60, cwd=ROOT)
    except subprocess.TimeoutExpired as exc:
        return Finding("ERROR", "Chromium launch",
                       "Probe exceeded its 60-second deadline." + process_control.cleanup_note(exc), 124)
    except KeyboardInterrupt as exc:
        return Finding("ERROR", "Chromium launch",
                       "Probe interrupted." + process_control.cleanup_note(exc), 130)
    except OSError as exc:
        return Finding("ERROR", "Chromium launch",
                       "Process supervision or cleanup failed." + process_control.cleanup_note(exc), 4)
    if code == 0 and "CDP launch arguments verified" in stdout:
        return Finding("OK", "Chromium launch", stdout.strip())
    if code == 6:
        return Finding("ERROR", "Chromium launch", "Check approved versions and sandbox flags.", 6)
    return Finding("ERROR", "Chromium launch", "Check cache, CDP and process permissions.", 4)


def diagnose(args):
    if args.probe_browser and args.suite and not set(args.suite) & BROWSER:
        raise ValueError("--probe-browser requires a browser suite or the full environment.")
    findings = list(static_checks(args))
    yield from findings
    if args.probe_browser and not exit_code(findings):
        yield launch_probe(args.browser_cache)
    elif not args.suite or set(args.suite) & BROWSER:
        reason = "Resolve static errors first." if args.probe_browser else "Use --probe-browser."
        yield Finding("SKIP", "Chromium launch and sandbox", "Not executed. " + reason)


def static_checks(args):
    strict = args.profile == "reference"
    selected = set(args.suite or SUITES)
    yield from repository(args.require_clean)
    yield from python_checks(strict)
    if selected & {"php-lint", "uninstall", "regression"}:
        yield from php_checks(args, strict, "regression" in selected)
    else:
        yield Finding("SKIP", "PHP", "Not selected.")
    if "js-lint" in selected:
        node = executable(args.node)
        if not node:
            yield Finding("ERROR", "Node.js", "Select Node.js with --node.", 3)
        else:
            yield version("Node.js", (probe(node, "--version") or "").removeprefix("v"),
                          "24.24.0", strict)
            if probe(node, "--check", "-", stdin="const probe = 1;\n") is None:
                yield Finding("ERROR", "node --check", "Use a runtime supporting syntax checks.", 3)
            else:
                yield Finding("OK", "node --check", "stdin syntax probe passed")
    else:
        yield Finding("SKIP", "Node.js", "Not selected.")
    names = ["Babel"] if "translations" in selected else []
    if selected & BROWSER:
        names.extend(["playwright", "greenlet"])
    yield from packages(names, strict)
    if selected & BROWSER:
        yield chromium(args.browser_cache, strict)
    else:
        yield Finding("SKIP", "Chromium", "Not selected.")


def parser(*, standalone=True):
    cli = argparse.ArgumentParser(description=__doc__, allow_abbrev=False)
    cli.add_argument("--suite", action="append", choices=sorted(SUITES), help="Repeat to select suites.")
    cli.add_argument("--profile", choices=["compatible", "reference"], default="compatible")
    cli.add_argument("--require-clean", action="store_true")
    if standalone:
        cli.add_argument("--probe-browser", action="store_true",
                         help="Launch managed Chromium and check CDP arguments after static checks.")
    cli.add_argument("--php", default=os.environ.get("TGB_PHP", "php"))
    cli.add_argument("--php-arg", action="append", default=[],
                     help="Only --php-arg=-n and/or --php-arg=-d --php-arg=extension=openssl")
    cli.add_argument("--php-extension-dir", default=os.environ.get("TGB_PHP_EXTENSION_DIR"))
    cli.add_argument("--node", default=os.environ.get("TGB_NODE", "node"))
    cli.add_argument("--browser-cache", default=os.environ.get("PLAYWRIGHT_BROWSERS_PATH"))
    return cli
