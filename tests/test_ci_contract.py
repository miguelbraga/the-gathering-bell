import importlib.util
from pathlib import Path
import sys
import tempfile
import unittest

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
