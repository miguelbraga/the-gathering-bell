import importlib.util
from pathlib import Path
import sys
import tempfile
import unittest
from unittest.mock import patch
import json

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "tools"))
import ci_contract


class ContractTests(unittest.TestCase):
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
