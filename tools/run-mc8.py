"""Offline R2 profile. Reuse the MC8 suites, frozen MC7 inventory and supervised runner."""
import hashlib
import json
import os
from pathlib import Path
import runpy
import sys

import check_environment as env
import ci_contract

TREE = "ce55a7bb71757d2cffcad01c7c2dac5ade22c012"
MC7_DIGEST = "0be05a1814303916820ed00b0b72bb1db211e10406d9448ffdc7af9511908002"
WP_CSS = {
    "wp-includes/css/buttons.min.css": "be47f84097fc1dcfe4a183ec10218db49578053af37a7d4bcf83d946fdeabc82",
    "wp-admin/css/common.min.css": "a9bf1ad7edc8d3834962382315499e6815849f4d4a96199ee4548a9551b875cb",
    "wp-admin/css/forms.min.css": "540227b6f2bbcb5104d00901a354cab618644e6fd3dcd1a42a193426bf9ae486",
}
MC8_PHP = {"mc8_admin": {"MC8.4": 270}, "mc8_settings": {"MC8.5": 180}}
MC8_BROWSER = {
    "mc8_browser": (19, "PASS MC8 scenarios 190"),
    "mc8_lists_browser": (18, "PASS multiple instances"),
    "mc8_admin_browser": (5, "PASS 320 px and 200% zoom, English and pt_PT"),
    "mc8_settings_browser": (4, "PASS English and pt_PT, 320 px and 200% zoom, integration and invalid state"),
    "mc8_accessibility": (3, "PASS 18 palettes x 4 views, lowest sampled text contrast 4.62"),
}


def verify_browser(name, output, count, last=None):
    lines = output.splitlines()
    if (len(lines) != count + 1 or not lines[0].startswith("Chromium ")
            or "CDP launch arguments verified" not in lines[0]
            or not all(line.startswith("PASS ") for line in lines[1:])
            or (last and lines[-1] != last)):
        sys.exit("Unexpected browser results: " + name)


def main():
    if not __debug__ or not sys.dont_write_bytecode or not sys.flags.utf8_mode:
        sys.exit("Use python -X utf8 -B with assertions enabled.")
    parser = env.parser(standalone=False)
    parser.add_argument("--json", type=Path, help="New external PR evidence file")
    parser.add_argument("--wp-root", type=Path, required=True, help="Verified WordPress 6.4 CSS root")
    args = parser.parse_args()
    if args.suite:
        sys.exit("The MC8 profile requires all suites.")
    args.require_clean = args.fail_fast = True
    args.dry_run = False
    tools = env.ROOT / "tools"
    runner = runpy.run_path(str(tools / "run-checks.py"))
    target = runner["destination"](args.json)
    if target and target.is_relative_to(env.ROOT):
        sys.exit("Choose an external report for a clean run.")
    raw = (tools / "ci-development.json").read_bytes().replace(b"\r\n", b"\n")
    if hashlib.sha256(raw).hexdigest() != MC7_DIGEST:
        sys.exit("Unexpected MC7 contract.")
    data = json.loads(raw)
    release, _ = ci_contract.load("release")
    if release["tree"] != "fba9e83e9b1239ad03fdfcdbf677d0d21a980782" or release["files"] != 62:
        sys.exit("Unexpected 1.0.1 reference.")
    context = runner["ValidationContext"]("mc8", data["version"], TREE, 67, data["counts"],
                                          tuple(data["php"]), tuple(data["js"]), MC7_DIGEST)
    findings = list(env.static_checks(args))
    for finding in findings:
        if finding.code:
            sys.exit(f"{finding.name}: {finding.detail}")
        if finding.level == "WARN":
            print(f"WARN {finding.name}: {finding.detail}")
    plugin = runner["PLUGIN"]
    ci_contract.check_version(plugin, context.version)
    git = runner["git"]
    head = git("rev-parse", "HEAD")
    if git("rev-parse", "HEAD:the-gathering-bell").decode().strip() != TREE:
        sys.exit("Unexpected MC8 tree.")
    before, differences = runner["baseline"](TREE)
    files = {path for path, entry in before.items() if entry[0] == "file"}
    if differences or len(files) != context.files:
        sys.exit("MC8 inventory mismatch.")
    for ext in ("php", "js"):
        paths = {path for path in files if path.endswith("." + ext) and not path.startswith("assets/vendor/")}
        if paths != set(data[ext]) or len(paths) != context.counts[ext + "-lint"]:
            sys.exit("Lint inventory mismatch.")
    wp = args.wp_root.resolve()
    for path, expected in WP_CSS.items():
        if hashlib.sha256((wp / path).read_bytes()).hexdigest() != expected:
            sys.exit("Unexpected WordPress CSS: " + path)
    php = env.executable(args.php)
    prefix = [str(php), *env.php_options(args, php)]
    os.environ["TGB_MC8_PHP"] = json.dumps(prefix)
    os.environ["TGB_MC8_WP"] = str(wp)
    os.environ.pop("TGB_MC8_VISUALS", None)
    print("MC8 R2", TREE, "HEAD", head.decode().strip(), flush=True)
    suites = runner["plan"](args, context)
    integrity = {"status": "passed", "files_before": len(files), "preexisting": differences,
                 **runner["delta"](before, before)}
    runner["run_suites"](args, suites, findings, before, integrity, context)
    for suite in suites:
        if suite["status"] != "passed" or suite["passed"] != suite["expected"]:
            sys.exit(f"{suite['id']}: {suite['reason']}")
        print("PASS", suite["id"], suite["passed"], flush=True)

    def execute(command, timeout, browser=False):
        code, out, err = runner["execute"](command, timeout, args.browser_cache, product_python=browser)
        if code or err.strip() or runner["inventory"](plugin) != before:
            sys.exit(f"Failed {command[-1]}: {code} {err[-400:]} {out[-250:]}")
        return out

    extensions = {}
    milestones = {"mc3": {"MC3": data["mc3"]},
                  "uat-administration": {**data["mc7"], "UAT": data["uat"]},
                  **MC8_PHP, "rest-policy": {"REST-policy": 22}}
    for name, expected in milestones.items():
        output = execute([*prefix, f"tests/{name}.php"], 90)
        if output.splitlines() != [f"PASS {key} {count} checks" for key, count in expected.items()]:
            sys.exit("Unexpected milestone results: " + name)
        extensions[name] = sum(expected.values())
        print("PASS", name, extensions[name], flush=True)
    browsers = {name: (count, None) for name, count in data["browser"].items()}
    for name, (count, last) in {**browsers, **MC8_BROWSER}.items():
        output = execute([sys.executable, "-X", "utf8", "-B", f"tests/{name}.py"], 180, True)
        verify_browser(name, output, count, last)
        extensions[name] = count
        print("PASS", name, count, flush=True)
    if (not runner["check_integrity"](before, integrity) or git("rev-parse", "HEAD") != head
            or git("status", "--porcelain", "--untracked-files=all")):
        sys.exit("Post-run Git integrity check failed.")
    if target:
        report = dict(schema_version=3, plugin_version=context.version, contract_mode=context.mode,
                      contract_sha256=MC7_DIGEST, profile=args.profile, dry_run=False, mode="full",
                      repository=dict(commit=head.decode().strip(), installable_tree=TREE,
                                      working_tree="clean", clean_after_checks=True),
                      integrity=integrity, suites=suites, extensions=extensions)
        if runner["summarize"](report, []):
            sys.exit("Invalid base suite summary.")
        runner["write_report"](target, report)
        print("Summary:", json.dumps(report["summary"]))
    print("PASS MC8 profile and Git integrity")


if __name__ == "__main__":
    main()
