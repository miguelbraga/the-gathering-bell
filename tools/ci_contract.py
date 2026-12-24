"""Reviewed contracts for release and candidate validation."""
import hashlib
import json
from pathlib import Path
import re

PATH = Path(__file__).with_name("ci-contract.json")
SUITES = {"php-lint", "js-lint", "regression", "uninstall", "translations",
          "browser", "mobile-list", "list-spacing"}


def load(mode):
    raw = PATH.read_bytes()
    data = json.loads(raw)
    if data["schema_version"] != 1 or mode not in ("release", "candidate"):
        raise ValueError("Invalid contract")
    contract = data[mode]
    counts = contract["counts"]
    if (set(counts) != SUITES or any(type(n) is not int or n <= 0 for n in counts.values())
            or counts["php-lint"] != len(set(contract["php"]))
            or counts["js-lint"] != len(set(contract["js"]))
            or type(contract["files"]) is not int or contract["files"] <= 0
            or not re.fullmatch(r"\d+\.\d+\.\d+", contract["version"])):
        raise ValueError("Invalid contract inventory")
    return contract, hashlib.sha256(raw).hexdigest()


def check_version(plugin, version):
    for path, pattern in ((plugin / "the-gathering-bell.php", r"^ \* Version: (.+)$"),
                          (plugin / "readme.txt", r"^Stable tag: (.+)$")):
        match = re.search(pattern, path.read_text(encoding="utf-8"), re.MULTILINE)
        if not match or match[1].strip() != version:
            raise ValueError("Inconsistent plugin version")
