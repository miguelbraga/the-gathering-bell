import importlib.util
from pathlib import Path
import sys
import tempfile
import unittest
from unittest.mock import patch
import json
import importlib.util
from unittest.mock import Mock

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "tools"))
import ci_contract


class ContractTests(unittest.TestCase):
    def test_interleaved_real_contract_selection(self):
        source = Path(__file__).resolve().parents[1] / "tools/run-checks.py"
        spec = importlib.util.spec_from_file_location("ci_runner_fixture", source)
        runner = importlib.util.module_from_spec(spec)
        sys.modules[spec.name] = runner
        spec.loader.exec_module(runner)
        data = json.loads(ci_contract.PATH.read_bytes())
        data["candidate"]["counts"]["regression"] = 306
        data["candidate"]["counts"]["php-lint"] = 8
        data["candidate"]["php"].append("includes/fixture.php")
        data["candidate"]["files"] = 63
        with tempfile.TemporaryDirectory() as folder:
            path = Path(folder) / "contract.json"
            path.write_text(json.dumps(data), encoding="utf-8")
            with patch.object(ci_contract, "PATH", path):
                for modes in (("release", "candidate", "release"),
                              ("candidate", "release", "candidate")):
                    for mode in modes:
                        context = runner.select_contract(mode)
                        expected = 305 if mode == "release" else 306
                        php_count = 7 if mode == "release" else 8
                        self.assertEqual(context.counts["regression"], expected)
                        self.assertEqual(len(context.php), php_count)
                        self.assertEqual(runner.LIMITS["regression"], 60)
                        items = runner.plan(Mock(suite=None), context)
                        self.assertEqual(next(x for x in items if x["id"] == "regression")["expected"], expected)
                        output = "PASS check\n" * expected + f"TOTAL {expected}\n"
                        self.assertEqual(runner.contract("regression", "", 0, output, "", context)[0], 0)
                        self.assertEqual(runner.contract("regression", "", 0, output, "",
                                                         runner.select_contract("candidate" if mode == "release" else "release"))[0], 4)
                        self.assertEqual(len(list(runner.commands("php-lint",
                                                                  Mock(php="php", php_arg=[],
                                                                       php_extension_dir=None),
                                                                  context))), php_count)
                broken = json.loads(path.read_text(encoding="utf-8"))
                broken["candidate"]["counts"]["php-lint"] = 1
                path.write_text(json.dumps(broken), encoding="utf-8")
                with self.assertRaises(ValueError):
                    runner.select_contract("candidate")
                path.write_text(json.dumps(data), encoding="utf-8")
                self.assertEqual(runner.select_contract("candidate").counts["regression"], 306)
                self.assertEqual(runner.select_contract("release").counts["regression"], 305)
                self.assertEqual(runner.RELEASE_CONTEXT.counts["regression"], 305)
    def test_release_and_candidate(self):
        release, digest = ci_contract.load("release")
        candidate, other = ci_contract.load("candidate")
        self.assertEqual(digest, other)
        self.assertEqual(release["counts"], candidate["counts"])
        self.assertNotIn("tree", candidate)
        self.assertEqual(release["tree"], "fba9e83e9b1239ad03fdfcdbf677d0d21a980782")

    def test_version_mismatch(self):
        with tempfile.TemporaryDirectory() as folder:
            root = Path(folder)
            (root / "the-gathering-bell.php").write_text(" * Version: 2.0.0\n", encoding="utf-8")
            (root / "readme.txt").write_text("Stable tag: 2.0.0\n", encoding="utf-8")
            ci_contract.check_version(root, "2.0.0")
            with self.assertRaises(ValueError):
                ci_contract.check_version(root, "1.0.1")

    def test_candidate_inventory_changes_are_explicit(self):
        candidate, _ = ci_contract.load("candidate")
        self.assertEqual(candidate["counts"]["php-lint"], len(candidate["php"]))
        self.assertEqual(candidate["counts"]["js-lint"], len(candidate["js"]))
        self.assertEqual(sum(candidate["counts"].values()), 423)

    def test_invalid_candidate_inventory(self):
        data = json.loads(ci_contract.PATH.read_bytes())
        data["candidate"]["counts"]["php-lint"] += 1
        with tempfile.TemporaryDirectory() as folder:
            path = Path(folder) / "contract.json"
            path.write_text(json.dumps(data), encoding="utf-8")
            with patch.object(ci_contract, "PATH", path), self.assertRaises(ValueError):
                ci_contract.load("candidate")

    def test_candidate_requires_all_suites(self):
        data = json.loads(ci_contract.PATH.read_bytes())
        del data["candidate"]["counts"]["browser"]
        with tempfile.TemporaryDirectory() as folder:
            path = Path(folder) / "contract.json"
            path.write_text(json.dumps(data), encoding="utf-8")
            with patch.object(ci_contract, "PATH", path), self.assertRaises(ValueError):
                ci_contract.load("candidate")
