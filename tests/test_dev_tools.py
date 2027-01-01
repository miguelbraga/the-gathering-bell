"""Offline unit tests for the development environment diagnostics."""
from pathlib import Path
import sys
import unittest
from unittest.mock import patch, Mock

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "tools"))
import check_environment as env


def args(*values):
    return env.parser().parse_args(values)


class EnvironmentTests(unittest.TestCase):
    def test_executable(self):
        self.assertEqual(env.executable(sys.executable), Path(sys.executable).absolute())

    @patch("check_environment.shutil.which", return_value=None)
    def test_missing_executable(self, which):
        self.assertIsNone(env.executable("missing"))

    def test_versions(self):
        self.assertEqual(env.version("PHP", "8.2.29", "8.2.29", True).level, "OK")
        self.assertEqual(env.version("PHP", "8.4.0", "8.2.29", False).level, "WARN")
        self.assertEqual(env.version("PHP", "8.4.0", "8.2.29", True).code, 3)
        self.assertEqual(env.version("PHP", "8.1.9", "8.2.29", False, (8, 2)).code, 3)
        self.assertEqual(env.version("PHP", None, "8.2.29", False).code, 3)

    def test_pins_match_requirements(self):
        lines = (env.ROOT / "requirements-dev.txt").read_text(encoding="utf-8").splitlines()
        self.assertEqual(dict(x.split("==") for x in lines if x and not x.startswith("#")), env.PINS)

    @patch("check_environment.probe", return_value="")
    @patch("check_environment.metadata.version", side_effect=env.metadata.PackageNotFoundError)
    def test_missing_packages(self, version, probe):
        results = list(env.packages(list(env.PINS), False))
        self.assertEqual([x.name for x in results if x.code == 3], list(env.PINS))

    @patch("check_environment.probe", return_value="")
    @patch("check_environment.metadata.version", side_effect=["1.66.0", "4.0.0"])
    def test_incompatible_greenlet(self, version, probe):
        self.assertEqual(env.exit_code(env.packages(["playwright", "greenlet"], False)), 3)

    @patch("check_environment.probe", side_effect=["", "", "", None])
    @patch("check_environment.metadata.version", side_effect=env.PINS.__getitem__)
    def test_broken_full_environment(self, version, probe):
        self.assertEqual(env.exit_code(env.packages(list(env.PINS), False)), 3)

    @patch("check_environment.sys", wraps=sys)
    def test_optimization_rejected(self, runtime):
        runtime.flags = Mock(optimize=1, utf8_mode=1)
        runtime.dont_write_bytecode = True
        for strict in (True, False):
            self.assertEqual(env.exit_code(env.python_checks(strict)), 6)

    @patch("check_environment.sys", wraps=sys)
    def test_encoding_and_bytecode(self, runtime):
        runtime.flags = Mock(optimize=0, utf8_mode=0)
        runtime.dont_write_bytecode = False
        self.assertEqual(env.exit_code(env.python_checks(False)), 2)

    def test_php_options(self):
        self.assertEqual(env.php_options(args("--php-arg=-n"), Path("php")), ["-n"])
        self.assertEqual(env.php_options(args(), Path("php")), [])

    @patch("check_environment.probe", return_value="cli|8.2.29|OpenSSL 3.0.15 3 Sep 2024")
    @patch("check_environment.executable", return_value=Path("php"))
    def test_php_reference(self, exe, probe):
        self.assertEqual(env.exit_code(env.php_checks(args(), True, True)), 0)

    @patch("check_environment.executable", return_value=None)
    def test_missing_php(self, exe):
        self.assertEqual(env.exit_code(env.php_checks(args(), False, True)), 3)

    @patch("check_environment.probe", return_value="")
    @patch("check_environment.metadata.version", side_effect=env.PINS.__getitem__)
    def test_reference_packages(self, version, probe):
        self.assertEqual(env.exit_code(env.packages(list(env.PINS), True)), 0)

    def test_php_rejects_unapproved_options(self):
        for value in ("-r", "-f", "-c", "-d", "extension=other", "--", "-a"):
            with self.subTest(value=value), self.assertRaises(ValueError):
                env.php_options(args("--php-arg=" + value), Path("php"))

    def test_php_rejects_custom_directory(self):
        config = args("--php-arg=-d", "--php-arg=extension=openssl",
                      "--php-extension-dir", str(env.ROOT))
        with self.assertRaises(ValueError):
            env.php_options(config, Path(sys.executable))

    @patch("check_environment.executable", return_value=Path("php"))
    @patch("check_environment.probe", return_value="cli|8.2.29|")
    def test_ssl_only_for_regression(self, probe, executable):
        self.assertEqual(env.exit_code(env.php_checks(args(), False, True)), 3)
        self.assertEqual(env.exit_code(env.php_checks(args(), False, False)), 0)

    @patch("check_environment.repository", return_value=[])
    @patch("check_environment.python_checks", return_value=[])
    @patch("check_environment.php_checks")
    @patch("check_environment.chromium")
    @patch("check_environment.packages", return_value=[])
    @patch("check_environment.executable", return_value=None)
    def test_js_selection(self, exe, packages, browser, php, python, repo):
        self.assertEqual(env.exit_code(env.diagnose(args("--suite", "js-lint"))), 3)
        packages.assert_called_once_with([], False)
        browser.assert_not_called()
        php.assert_not_called()

    @patch("check_environment.repository", return_value=[])
    @patch("check_environment.python_checks", return_value=[])
    @patch("check_environment.executable")
    @patch("check_environment.packages", return_value=[])
    def test_translation_selection(self, packages, exe, python, repo):
        self.assertEqual(env.exit_code(env.diagnose(args("--suite", "translations"))), 0)
        packages.assert_called_once_with(["Babel"], False)
        exe.assert_not_called()

    @patch("check_environment.os.environ", {"CHROMIUM_PATH": ""})
    @patch("check_environment.metadata.distribution")
    def test_missing_browser(self, distribution):
        manifest = Mock()
        manifest.read_text.return_value = ('{"browsers":[{"name":"chromium-headless-shell",'
                                           '"revision":"1259","browserVersion":"160.0.8195.19"}]}')
        distribution.return_value.locate_file.return_value = manifest
        self.assertEqual(env.chromium(str(env.ROOT / "tests"), True).code, 3)

    @patch("check_environment.os.environ", {"CHROMIUM_PATH": "other"})
    def test_browser_override(self):
        for strict in (False, True):
            self.assertEqual(env.chromium(None, strict).code, 2)

    @patch("check_environment.subprocess.run", side_effect=env.subprocess.TimeoutExpired("node", 15))
    def test_timeout(self, run):
        self.assertIsNone(env.probe("node", "--version"))
        self.assertFalse(run.call_args.kwargs.get("shell", False))


class BrowserSecurityTests(unittest.TestCase):
    def setUp(self):
        import browser_support as support
        self.support = support
        for item in (patch("browser_support.metadata.version", return_value="1.66.0"),
                     patch("browser_support.os.environ", {})):
            item.start()
            self.addCleanup(item.stop)
        self.pw = Mock()
        self.launch = self.pw.chromium.launch
        self.browser = self.launch.return_value
        self.browser.version = "160.0.8195.19"
        self.session = self.browser.new_browser_cdp_session.return_value
        self.flags = ["--headless", "--enable-automation", support.RESOLVER]
        self.session.send.return_value = {"arguments": self.flags}

    def test_verified_launch(self):
        with self.support.managed_browser(self.pw) as browser:
            self.assertIs(browser, self.browser)
            self.session.detach.assert_called_once()
        self.launch.assert_called_once_with(headless=True, chromium_sandbox=True,
                                            args=self.flags[1:])
        self.session.send.assert_called_once_with("Browser.getBrowserCommandLine")
        self.browser.close.assert_called_once()

    def test_reject_sandbox_switches(self):
        for flag in ("--no-sandbox", "--disable-gpu-sandbox=1", "--disable-setuid-sandbox",
                     "--disable-seccomp-filter-sandbox", "--single-process"):
            with self.subTest(flag=flag):
                self.session.send.return_value = {"arguments": self.flags + [flag]}
                with self.assertRaises(self.support.UnsafeLaunch):
                    with self.support.managed_browser(self.pw):
                        self.fail("Unsafe browser exposed")
        self.assertEqual(self.browser.close.call_count, 5)

    def test_missing_arguments(self):
        for response in ({}, {"arguments": []}, {"arguments": ["--headless"]}):
            self.session.send.return_value = response
            with self.assertRaises(RuntimeError):
                with self.support.managed_browser(self.pw):
                    self.fail("Unverified browser exposed")

    def test_cdp_failure_cleanup(self):
        self.session.send.side_effect = RuntimeError("CDP unavailable")
        with self.assertRaisesRegex(RuntimeError, "CDP unavailable"):
            with self.support.managed_browser(self.pw):
                self.fail("Unexpected launch")
        self.session.detach.assert_called_once()
        self.browser.close.assert_called_once()

    def test_wrong_version(self):
        self.browser.version = "159.0.0.1"
        with self.assertRaises(self.support.UnsafeLaunch):
            with self.support.managed_browser(self.pw):
                self.fail("Unexpected version")
        self.browser.close.assert_called_once()

    def test_alternate_executable(self):
        with patch("browser_support.os.environ", {"CHROMIUM_PATH": "other"}):
            with self.assertRaises(self.support.UnsafeLaunch):
                with self.support.managed_browser(self.pw):
                    self.fail("Unexpected override")
        self.launch.assert_not_called()

    def test_no_retry_after_startup_failure(self):
        self.launch.side_effect = RuntimeError("startup failure")
        with self.assertRaisesRegex(RuntimeError, "startup failure"):
            with self.support.managed_browser(self.pw):
                self.fail("Unexpected fallback")
        self.launch.assert_called_once()

    def test_scenario_failure_cleanup(self):
        with self.assertRaisesRegex(AssertionError, "scenario"):
            with self.support.managed_browser(self.pw):
                raise AssertionError("scenario")
        self.browser.close.assert_called_once()

    @patch("browser_support.launch_chromium", side_effect=RuntimeError("controlled failure"))
    def test_diagnostic_error(self, launch):
        self.assertEqual(self.support.probe_launch(), 4)

    @patch("process_control.run_process")
    def test_probe_exit_codes(self, run):
        for code, output, expected in ((4, "", 4), (6, "", 6), (0, "", 4),
                                       (0, "CDP launch arguments verified", 0)):
            run.return_value = (code, output, "")
            self.assertEqual(env.launch_probe(None).code, expected)
            self.assertEqual(run.call_args.args[1], 60)

    @patch("process_control.run_process")
    def test_probe_supervision_failures(self, run):
        from subprocess import TimeoutExpired
        for error, expected in ((TimeoutExpired("fixture", 60), 124),
                                (KeyboardInterrupt(), 130), (OSError("fixture"), 4)):
            error.cleanup_failed = True
            run.side_effect = error
            finding = env.launch_probe(None)
            self.assertEqual(finding.code, expected)
            self.assertIn("cleanup also failed", finding.detail)

    @patch("check_environment.static_checks", return_value=[])
    @patch("check_environment.launch_probe")
    def test_static_default(self, launch, static):
        self.assertEqual(list(env.diagnose(args()))[-1].level, "SKIP")
        launch.assert_not_called()

    @patch("check_environment.static_checks", return_value=[env.Finding("ERROR", "test", "", 3)])
    @patch("check_environment.launch_probe")
    def test_failed_preflight(self, launch, static):
        self.assertEqual(env.exit_code(env.diagnose(args("--probe-browser"))), 3)
        launch.assert_not_called()


def complete(n):
    return (0, "PASS check\n" * n + f"TOTAL {n}", "")


class CoordinatorTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        import importlib.util
        spec = importlib.util.spec_from_file_location("checks", env.ROOT / "tools/run-checks.py")
        cls.runner = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(cls.runner)

    def options(self, *names):
        return Mock(suite=list(names), fail_fast=False, dry_run=False, browser_cache=None)

    def test_selection(self):
        plan = self.runner.plan(self.options("translations", "js-lint", "translations"))
        self.assertEqual([x["id"] for x in plan if x["status"] == "pending"],
                         ["js-lint", "translations"])
        self.assertEqual(sum(self.runner.RELEASE_CONTEXT.counts.values()), 423)

    def test_total_contract(self):
        for out in ("", "PASS check", "TOTAL 304", "TOTAL 306", "TOTAL 305\nTOTAL 305",
                    "TOTAL 305\nmore", "FAIL\nTOTAL 305", "TOTAL invalid\nTOTAL 305"):
            with self.subTest(out=out):
                self.assertEqual(self.runner.contract("regression", "", 0, out, "")[0], 4)
        self.assertEqual(self.runner.contract("regression", "", 0, "TOTAL 305\n", "")[0], 4)
        self.assertEqual(self.runner.contract("regression", "", *complete(305))[0], 0)
        self.assertEqual(self.runner.contract("regression", "", 1, "PASS\nTOTAL 305", "")[0], 1)

    def test_scenario_contract(self):
        check = self.runner.contract
        self.assertEqual(check("uninstall", "locked", 0, "PASS uninstall purge", "")[0], 4)
        self.assertEqual(check("uninstall", "normal", 0, "PASS uninstall normal", "")[0], 0)
        self.assertEqual(check("php-lint", "", 0, "", "")[0], 4)
        self.assertEqual(check("js-lint", "", 1, "", "")[0], 1)

    def test_browser_contract(self):
        self.assertEqual(self.runner.contract("browser", "", 0, "TOTAL 19", "")[0], 4)
        self.assertEqual(self.runner.contract("browser", "", 1, "", "UnsafeLaunch: error")[0], 6)

    def test_priority(self):
        for choices in ([5, 6, 130], [6, 130, 1], [130, 124], [124, 4], [4, 3, 1], [3, 1]):
            self.assertEqual(self.runner.priority(reversed(choices)), choices[0])

    def simulate(self, results, errors=(), fast=False, dry=False, intact=True):
        r = self.runner
        opts = self.options("regression", "translations")
        opts.fail_fast, opts.dry_run = fast, dry
        report = {"dry_run": dry, "suites": r.plan(opts)}
        with patch.object(r, "check_integrity", return_value=intact), \
                patch.object(r, "commands", return_value=[("test", ["python", "test"])]), \
                patch.object(r, "execute", side_effect=results) as run:
            r.run_suites(opts, report["suites"], errors, {}, {})
            r.summarize(report, [])
        return report["summary"], run.call_count

    def test_continue_after_failure(self):
        summary, calls = self.simulate([(1, "PASS", ""), complete(4)])
        self.assertEqual((calls, summary["passed"], summary["unverified"], summary["exit_code"]),
                         (2, 4, 305, 1))

    def test_missing_dependency(self):
        summary, calls = self.simulate([complete(4)], [env.Finding("ERROR", "PHP", "", 3)])
        self.assertEqual((calls, summary["skipped"], summary["exit_code"]), (1, 305, 3))

    def test_fail_fast(self):
        summary, calls = self.simulate([(1, "", "")], fast=True)
        self.assertEqual((calls, summary["skipped"], summary["exit_code"]), (1, 4, 1))

    def test_dry_run(self):
        summary, calls = self.simulate([], dry=True)
        self.assertEqual((calls, summary["passed"], summary["overall_status"]), (0, 0, "dry_run"))

    def test_stop_on_integrity_change(self):
        summary, calls = self.simulate([complete(305)], intact=False)
        self.assertEqual((calls, summary["exit_code"]), (1, 5))

    def test_interrupt_and_timeout_status(self):
        import subprocess
        for exc, code in ((KeyboardInterrupt(), 130), (subprocess.TimeoutExpired("x", 1), 124)):
            summary, calls = self.simulate([exc, complete(4)])
            self.assertEqual(summary["exit_code"], code)
            self.assertEqual(summary["interrupted"], 305)
            self.assertEqual(calls, 1 if code == 130 else 2)

    def test_inventory(self):
        import tempfile
        with tempfile.TemporaryDirectory() as folder:
            root = Path(folder)
            (root / "keep").write_bytes(b"a\n")
            (root / "remove").write_bytes(b"b")
            before = self.runner.inventory(root)
            (root / "keep").write_bytes(b"a\r\n")
            (root / "remove").unlink()
            (root / "add").write_bytes(b"c")
            self.assertEqual(self.runner.delta(before, self.runner.inventory(root)),
                             {"added": ["add"], "removed": ["remove"], "modified": ["keep"]})

    def test_preexisting_difference(self):
        import tempfile
        with tempfile.TemporaryDirectory() as folder:
            root = Path(folder)
            (root / "file").write_bytes(b"changed")
            with patch.object(self.runner, "PLUGIN", root), patch.object(
                    self.runner, "git", side_effect=[b"100644 blob invalid\tfile\0", b"", b""]):
                before, pre = self.runner.baseline("tree")
                self.assertEqual(pre, ["file"])
                self.assertTrue(self.runner.check_integrity(before, {}))

    def test_redirected_path(self):
        import stat
        self.assertTrue(self.runner.redirected(Mock(st_mode=stat.S_IFLNK)))
        self.assertTrue(self.runner.redirected(Mock(st_mode=stat.S_IFDIR, st_file_attributes=1024)))

    def test_report_destinations(self):
        r = self.runner
        for path in (r.PLUGIN / "results.json", r.ROOT / "AGENTS.md", r.ROOT / ".git/report.json"):
            with self.assertRaises(ValueError):
                r.destination(path)
        with patch.object(r, "git", return_value=b"tracked"), self.assertRaises(ValueError):
            r.destination(r.ROOT / "missing-tracked.json")

    def test_json_round_trip(self):
        import tempfile
        import json
        with tempfile.TemporaryDirectory() as folder:
            target = self.runner.destination(Path(folder) / "report.json")
            data, _ = self.simulate([complete(305), complete(4)])
            self.runner.write_report(target, data)
            self.assertEqual(json.loads(target.read_text()), data)
            self.assertEqual(data["passed"], 309)
            with self.assertRaises(FileExistsError):
                self.runner.write_report(target, {})

    def test_child_flags(self):
        import os
        import tempfile
        r = self.runner
        with tempfile.TemporaryDirectory() as folder:
            script = Path(folder) / "fixture.py"
            script.write_text("import sys\nprint(__debug__, sys.flags.utf8_mode, sys.dont_write_bytecode)")
            for value, expected in (("", 0), ("0", 0), ("1", 6), ("2", 6)):
                child_env = dict(os.environ, PYTHONOPTIMIZE=value)
                with self.subTest(value=value), patch.object(os.environ, "copy", return_value=child_env):
                    result = r.execute([sys.executable, "-X", "utf8", "-B", str(script)],
                                       10, product_python=True)
                    self.assertEqual(result[0], expected)
                    self.assertEqual(result[1].strip(), "" if expected else "True 1 True")
                    if expected:
                        self.assertEqual(r.contract("translations", "", *result)[0], 6)

    def test_guard_inside_actual_child(self):
        r = self.runner
        for opt in ("-O", "-OO"):
            result = r.run_process([sys.executable, opt, "-X", "utf8", "-B",
                                    "-c", r.GUARD, "nonexistent-fixture.py"], 10)
            self.assertEqual(result[0], 6)
            self.assertEqual(r.contract("browser", "", *result)[0], 6)

    def test_optimized_parent_and_ignored_environment(self):
        import os
        import subprocess
        import json
        for flag, value in (("-O", "0"), ("-OO", "0"), ("-E", "1"), ("-E", "2")):
            with self.subTest(flag=flag, value=value):
                child_env = dict(os.environ, PYTHONOPTIMIZE=value)
                cmd = [sys.executable, flag, "-X", "utf8", "-B"]
                if flag == "-E":
                    code = ("import sys, subprocess; print(__debug__, flush=True); "
                            "subprocess.run([sys.executable,'-X','utf8','-B','-c','print(__debug__)'])")
                    self.assertEqual(subprocess.check_output(
                        [*cmd, "-c", code], env=child_env, text=True).split(), ["True", "False"])
                p = subprocess.run([*cmd, "tools/run-checks.py", "--dry-run", "--suite", "translations"],
                                   cwd=env.ROOT, env=child_env, capture_output=True, text=True)
                self.assertEqual(p.returncode, 6, p.stdout)
                summary = json.loads(p.stdout.split("Summary: ")[-1])
                self.assertEqual((summary["passed"], summary["skipped"], summary["exit_code"]), (0, 4, 6))

    def test_same_probe_and_suite_environment(self):
        r = self.runner
        with patch.object(r, "run_process", side_effect=[
                (0, "Python flags verified\n", ""), complete(4)]) as call:
            r.execute([sys.executable, "-X", "utf8", "-B", "fixture.py"], 60,
                      "fixture-cache", product_python=True)
            a, b = call.call_args_list
            self.assertEqual(a.args[0][:-1], b.args[0][:-1])
            self.assertIs(a.args[2], b.args[2])
            self.assertEqual(b.args[2]["PLAYWRIGHT_BROWSERS_PATH"], "fixture-cache")

    def test_initial_clean_gate(self):
        import tempfile
        import subprocess
        with tempfile.TemporaryDirectory() as folder:
            root = Path(folder).resolve()
            subprocess.run(["git", "init", "-q"], cwd=root, check=True)
            # An unborn repository has no HEAD. Exercise just its real status finding.
            with patch.object(env, "ROOT", root):
                def status(required):
                    return next(f for f in env.repository(required) if f.name == "working tree")
                self.assertEqual(status(True).level, "OK")
                (root / "fixture").write_bytes(b"fixture")
                self.assertEqual(status(True).code, 2)
                self.assertEqual(status(False).level, "WARN")

    def test_clean_gate_temporary_repositories(self):
        import tempfile
        import subprocess
        import io
        import json
        r = self.runner
        tree = "fba9e83e9b1239ad03fdfcdbf677d0d21a980782"
        for change, required, expected in (("none", True, 0), ("untracked", True, 2),
                                           ("staged", True, 2), ("untracked", False, 0),
                                           ("integrity", True, 5)):
            with self.subTest(change=change, required=required), tempfile.TemporaryDirectory() as folder:
                root = Path(folder) / "repo"
                root.mkdir()
                # The release fixture must not read version metadata from the development checkout.
                plugin = Path(folder) / "plugin"
                plugin.mkdir()
                (plugin / "the-gathering-bell.php").write_text(" * Version: 1.0.1\n", encoding="utf-8")
                (plugin / "readme.txt").write_text("Stable tag: 1.0.1\n", encoding="utf-8")
                subprocess.run(["git", "init", "-q"], cwd=root, check=True)
                with patch.object(r, "ROOT", root):
                    self.assertEqual(Path(r.git("rev-parse", "--show-toplevel").decode().strip()).resolve(),
                                     root.resolve())
                    self.assertEqual(Path(r.git("rev-parse", "--git-path", "index").decode().strip()),
                                     Path(".git/index"))
                initial = {name: ("file", 0, "") for name in (*r.RELEASE_CONTEXT.php, *r.RELEASE_CONTEXT.js)}
                findings = [env.Finding("OK", "commit", "fixture"),
                            env.Finding("OK", "installable tree", tree)]

                def finish(*args):
                    self.assertFalse(r.git("status", "--porcelain"))
                    if change != "none":
                        (root / "fixture").write_bytes(b"fixture")
                    if change == "staged":
                        r.git("add", "--", "fixture")
                    return change != "integrity"

                fixture_contract = {
                    "version": "1.0.1", "tree": tree, "files": len(initial),
                    "counts": dict(r.RELEASE_CONTEXT.counts),
                    "php": list(r.RELEASE_CONTEXT.php), "js": list(r.RELEASE_CONTEXT.js),
                }
                with patch.object(r.ci_contract, "load", return_value=(fixture_contract, "fixture")), \
                        patch.object(r, "ROOT", root), patch.object(r, "PLUGIN", plugin), \
                        patch.object(env, "static_checks", return_value=findings), \
                        patch.object(r, "baseline", return_value=(initial, [])), \
                        patch.object(r, "check_integrity", side_effect=finish), \
                        patch("sys.stdout", new_callable=io.StringIO) as console:
                    flags = ["--require-clean"] if required else []
                    rc = r.main(["--dry-run", "--suite", "translations", *flags])
                    self.assertEqual(rc, expected, console.getvalue())
                    summary = json.loads(console.getvalue().split("Summary: ")[-1])
                    self.assertEqual(summary["exit_code"], expected)

    def test_clean_run_rejects_internal_report(self):
        with patch("sys.stdout"), patch.object(self.runner, "write_report") as write:
            self.assertEqual(self.runner.main(["--require-clean", "--dry-run", "--json",
                                               str(env.ROOT / "fixture-report.json")]), 2)
            write.assert_not_called()

    def test_owned_descendants(self):
        import _thread
        import subprocess
        import tempfile
        import threading
        import time

        python = [sys.executable, "-X", "utf8", "-B"]
        child = (
            "import sys,time,pathlib; p=pathlib.Path(sys.argv[1]); "
            "p.write_text('started'); "
            "deadline=time.monotonic()+15; "
            "exec('while not p.with_suffix(\".trigger\").exists() and time.monotonic()<deadline:"
            "\\n time.sleep(.025)'); "
            "p.write_text('survived') if p.with_suffix('.trigger').exists() else None"
        )
        parent = "import subprocess,sys; subprocess.run(sys.argv[1:],check=True)"
        with tempfile.TemporaryDirectory() as folder:
            for interrupt in (False, True):
                with self.subTest(interrupt=interrupt):
                    marker = Path(folder) / str(interrupt)
                    cmd = [*python, "-c", parent, *python, "-c", child, str(marker)]
                    ready = threading.Event()
                    finished = threading.Event()

                    def watch():
                        until = time.monotonic() + 6
                        while not finished.is_set() and time.monotonic() < until:
                            if marker.exists() and marker.read_text() == "started":
                                ready.set()
                                if interrupt and not finished.is_set():
                                    _thread.interrupt_main()
                                return
                            finished.wait(.025)

                    independent = subprocess.Popen([*python, "-c", "import time; time.sleep(20)"])
                    watcher = threading.Thread(target=watch)
                    watcher.start()
                    try:
                        with self.assertRaises(KeyboardInterrupt if interrupt else subprocess.TimeoutExpired):
                            self.runner.execute(cmd, 8)
                        self.assertTrue(ready.is_set(), "descendant did not signal startup")
                        self.assertIsNone(independent.poll(), "unrelated process was terminated")
                    finally:
                        finished.set()
                        watcher.join(timeout=1)
                        if independent.poll() is None:
                            independent.terminate()
                        independent.wait(timeout=5)
                        marker.with_suffix(".trigger").touch()
                    time.sleep(.5)
                    self.assertEqual(marker.read_text(), "started", "descendant survived cleanup")


class ProcessControlTests(unittest.TestCase):
    def test_windows_handle_capability(self):
        from process_control import windows_handle
        self.assertEqual(windows_handle(Mock(_handle=123)), 123)
        for value in (None, "123", 0, -1, 2**128):
            with self.subTest(value=value), self.assertRaises(OSError):
                windows_handle(Mock(_handle=value))
        with self.assertRaises(OSError):
            windows_handle(object())

    def test_windows_rejects_alternative_python(self):
        import process_control as control
        with patch.object(control.sys, "implementation", Mock(name="other")) as implementation:
            implementation.name = "other"
            with self.assertRaisesRegex(OSError, "requires CPython"):
                control.windows_kernel()

    def test_windows_gate_and_cleanup(self):
        import process_control as control
        new_process_group = 0x00000200
        for failure in ("create", "handle", "assign", "interrupt", None):
            with self.subTest(failure=failure):
                process, kernel = Mock(_handle=123), Mock()
                kernel.CreateJobObjectW.return_value = 0 if failure == "create" else 321
                kernel.AssignProcessToJobObject.return_value = failure != "assign"
                if failure == "interrupt":
                    kernel.AssignProcessToJobObject.side_effect = KeyboardInterrupt
                if failure == "handle":
                    process._handle = None
                with patch.object(control.os, "name", "nt"), \
                     patch.object(control, "windows_kernel", return_value=kernel), \
                     patch.object(control.subprocess, "CREATE_NEW_PROCESS_GROUP",
                                  new_process_group, create=True), \
                     patch.object(control.subprocess, "Popen", return_value=process) as popen:
                    if failure:
                        with self.assertRaises(KeyboardInterrupt if failure == "interrupt" else OSError):
                            with control.process_group(["fixture"], {}):
                                self.fail("command authorized after supervision error")
                        process.stdin.write.assert_not_called()
                        if failure == "create":
                            popen.assert_not_called()
                        else:
                            process.kill.assert_called_once()
                            kernel.CloseHandle.assert_called_once_with(321)
                    else:
                        events = Mock()
                        events.attach_mock(kernel.AssignProcessToJobObject, "assign")
                        events.attach_mock(process.stdin.write, "authorize")
                        with control.process_group(["fixture"], {}):
                            pass
                        self.assertEqual([x[0] for x in events.mock_calls], ["assign", "authorize"])
                        kernel.TerminateJobObject.assert_called_once_with(321, 1)
                        kernel.CloseHandle.assert_called_once_with(321)
                    if failure != "create":
                        popen.assert_called_once()
                        self.assertEqual(popen.call_args.kwargs["creationflags"], new_process_group)

    def test_cleanup_error_preserves_primary_failure(self):
        import process_control as control
        from subprocess import TimeoutExpired
        for primary in (TimeoutExpired("fixture", 1), KeyboardInterrupt()):
            proc = Mock()
            with patch.object(control.os, "name", "posix"), \
                 patch.object(control, "preflight_posix_wait"), \
                 patch.object(control.subprocess, "Popen", return_value=proc), \
                 patch.object(control, "cleanup", side_effect=OSError("cleanup")):
                with self.assertRaises(type(primary)) as raised:
                    with control.process_group(["fixture"], {}):
                        raise primary
                self.assertIn("cleanup also failed", control.cleanup_note(raised.exception))

    def test_windows_cleanup_releases_job_after_errors(self):
        import process_control as control
        from subprocess import TimeoutExpired
        proc, kernel = Mock(), Mock()
        kernel.TerminateJobObject.return_value = False
        proc.wait.side_effect = TimeoutExpired("fixture", 5)
        with self.assertRaisesRegex(OSError, "cleanup failed"):
            control.cleanup(proc, kernel, 321, True)
        proc.wait.assert_called_once_with(timeout=control.CLEANUP_TIMEOUT)
        kernel.CloseHandle.assert_called_once_with(321)

    def test_posix_cleanup_targets_only_owned_group(self):
        import process_control as control
        import signal
        # A detached descendant and an independent process have other group IDs.
        # This test checks signal targeting. It does not exercise a POSIX kernel.
        proc = Mock(pid=321)
        with patch.object(signal, "SIGKILL", 9, create=True), \
             patch.object(control, "observe_posix_leader"), \
             patch.object(control.os, "killpg", create=True) as kill_group:
            control.cleanup(proc, None, None, False)
        kill_group.assert_called_once_with(321, 9)
        proc.wait.assert_called_once_with(timeout=control.CLEANUP_TIMEOUT)

    def test_posix_observe_signal_then_reap(self):
        import process_control as control
        from subprocess import TimeoutExpired
        for scenario in ("normal", "timeout", "interrupt"):
            with self.subTest(scenario=scenario):
                proc = Mock(pid=321, returncode=None, stdin=None)
                actions = []

                def observe(child):
                    self.assertIs(child, proc)
                    self.assertIsNone(proc.returncode)
                    actions.append("observe")
                    return object() if scenario == "normal" else None

                def signal_group(pid, signum):
                    self.assertEqual((pid, signum), (321, 9))
                    actions.append("signal")

                def reap(*, timeout):
                    self.assertEqual(timeout, control.CLEANUP_TIMEOUT)
                    actions.append("reap")
                    proc.returncode = 0

                sleep_error = KeyboardInterrupt if scenario == "interrupt" else None
                proc.wait.side_effect = reap
                with patch.object(control.os, "name", "posix"), \
                     patch.object(control.signal, "SIGKILL", 9, create=True), \
                     patch.object(control.os, "killpg", side_effect=signal_group, create=True), \
                     patch.object(control, "preflight_posix_wait"), \
                     patch.object(control, "observe_posix_leader", side_effect=observe), \
                     patch.object(control.subprocess, "Popen", return_value=proc), \
                     patch.object(control.time, "monotonic", side_effect=[0, 0, 1]), \
                     patch.object(control.time, "sleep", side_effect=sleep_error):
                    if scenario == "normal":
                        self.assertEqual(control.run_process(["child"], 1, cwd=env.ROOT)[0], 0)
                    else:
                        with self.assertRaises(TimeoutExpired if scenario == "timeout" else KeyboardInterrupt):
                            control.run_process(["child"], 1, cwd=env.ROOT)
                self.assertEqual(actions, ["observe", "observe", "signal", "reap"])
                proc.poll.assert_not_called()

    def test_posix_lost_leader_never_signals_reused_group(self):
        import process_control as control
        for returncode, error in ((0, None), (None, ChildProcessError())):
            with self.subTest(returncode=returncode):
                proc = Mock(pid=321, stdin=None, returncode=returncode)
                with patch.object(control, "require_posix_wait"), \
                     patch.object(control, "posix_wait_flags", return_value=7), \
                     patch.object(control.os, "P_PID", 1, create=True), \
                     patch.object(control.os, "waitid", side_effect=error, create=True) as waitid, \
                     patch.object(control.os, "killpg", create=True) as kill_group:
                    with self.assertRaises(OSError):
                        control.cleanup(proc, None, None, False)
                    kill_group.assert_not_called()
                    self.assertEqual(waitid.call_count, int(returncode is None))

    def test_posix_preflight_rejects_missing_capabilities_and_sigchld_handlers(self):
        import process_control as control
        with patch.object(control.os, "name", "posix"), \
             patch.object(control.subprocess, "Popen") as popen:
            with patch.object(control.os, "waitid", None, create=True):
                with self.assertRaisesRegex(OSError, "requires waitid"):
                    with control.process_group(["child"], {}):
                        self.fail("unsupported process supervision")
            for disposition in (control.signal.SIG_IGN, lambda *_: None, control.signal.SIG_DFL):
                import errno
                kernel_error = OSError(errno.EINVAL, "unsupported flags")
                with patch.object(control.os, "waitid", Mock(), create=True), \
                     patch.object(control.os, "P_PID", 1, create=True), \
                     patch.object(control.os, "WEXITED", 2, create=True), \
                     patch.object(control.os, "WNOHANG", 4, create=True), \
                     patch.object(control.os, "WNOWAIT", 8, create=True), \
                     patch.object(control.signal, "SIGCHLD", 17, create=True), \
                     patch.object(control.signal, "getsignal", return_value=disposition), \
                     patch.object(control.os.waitid, "side_effect", kernel_error):
                    message = "unsupported flags" if disposition == control.signal.SIG_DFL else "default SIGCHLD"
                    with self.assertRaisesRegex(OSError, message):
                        with control.process_group(["child"], {}):
                            self.fail("unsupported SIGCHLD handler")
            popen.assert_not_called()


if __name__ == "__main__":
    unittest.main()
