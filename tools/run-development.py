"""Local MC7 profile. The historical release and candidate contracts are read-only."""
import hashlib
import json
from pathlib import Path
import runpy
import sys
import check_environment as env
import ci_contract

if not __debug__ or not sys.dont_write_bytecode or not sys.flags.utf8_mode:
    sys.exit("Use python -X utf8 -B with assertions enabled.")

runner = runpy.run_path(str(Path(__file__).with_name("run-checks.py")))
profile = Path(__file__).with_name("ci-development.json")
raw = profile.read_bytes()
data = json.loads(raw)
release, _ = ci_contract.load("release")
if release["tree"] != "fba9e83e9b1239ad03fdfcdbf677d0d21a980782" or release["files"] != 62:
    sys.exit("Unexpected 1.0.1 reference.")
if data["schema_version"] != 1 or set(data["counts"]) != ci_contract.SUITES:
    sys.exit("Invalid development profile.")
context = runner["ValidationContext"]("development", data["version"], data["tree"], data["files"],
                                      data["counts"], tuple(data["php"]), tuple(data["js"]),
                                      hashlib.sha256(raw).hexdigest())
args = env.parser(standalone=False).parse_args()
if args.suite:
    sys.exit("The development profile runs all checks.")
args.require_clean = True
for finding in env.static_checks(args):
    if finding.code:
        sys.exit(f"{finding.name}: {finding.detail}")
plugin = runner["PLUGIN"]
ci_contract.check_version(plugin, context.version)
tree = runner["git"]("rev-parse", "HEAD:the-gathering-bell").decode().strip()
before, differences = runner["baseline"](tree)
files = {name for name, value in before.items() if value[0] == "file"}
if differences or tree != context.tree or len(files) != context.files:
    sys.exit("Development tree or inventory mismatch.")
for ext in ("php", "js"):
    paths = {name for name in files if name.endswith("." + ext) and not name.startswith("assets/vendor/")}
    if paths != set(data[ext]) or len(paths) != context.counts[ext + "-lint"]:
        sys.exit("Lint inventory mismatch.")
print("Development profile", context.digest, "tree", tree, flush=True)

def execute(command, timeout, python=False):
    code, out, err = runner["execute"](command, timeout, args.browser_cache, product_python=python)
    if code or err.strip():
        sys.exit(f"Failed {command[-1]}: {code} {err[-600:]} {out[-300:]}")
    return out

for suite in context.counts:
    for label, command in runner["commands"](suite, args, context):
        out = execute(command, runner["LIMITS"][suite], suite in runner["PYTHON_SUITES"])
        code, reason = runner["contract"](suite, label, 0, out, "", context)
        if code:
            sys.exit(f"{suite}: {reason}")
    print("PASS", suite, context.counts[suite], flush=True)

php = env.executable(args.php)
prefix = [str(php), *env.php_options(args, php)]
for name, expected in (("mc3", {"MC3": data["mc3"]}),
                       ("uat-administration", {**data["mc7"], "UAT": data["uat"]})):
    out = execute([*prefix, "tests/" + name + ".php"], 90)
    if out.splitlines() != [f"PASS {label} {count} checks" for label, count in expected.items()]:
        sys.exit("Unexpected milestone results: " + name)
    print("PASS", name, sum(expected.values()), flush=True)
for name, count in data["browser"].items():
    out = execute([sys.executable, "-X", "utf8", "-B", "tests/" + name + ".py"], 180, True)
    lines = out.splitlines()
    if not lines or "CDP launch arguments verified" not in lines[0] or len(lines) != count + 1 or not all(
            line.startswith("PASS ") for line in lines[1:]):
        sys.exit("Unexpected browser results: " + name)
    print("PASS", name, count, flush=True)
if runner["inventory"](plugin) != before or runner["git"]("status", "--porcelain"):
    sys.exit("Post-run integrity check failed.")
print("PASS development profile and Git integrity")
