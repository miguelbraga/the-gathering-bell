# Testing and acceptance

Run from repository root in an isolated development environment. Read CONTRIBUTING.md for established requirements. Never test destructive operations or real credentials on production.

## Development environment

WordPress 6.4+, PHP 8.2+ and OpenSSL are runtime requirements. The following tools are for contributors only. Run from a trusted Git checkout with trusted executables and a private browser cache. No npm, WordPress installation or external account is needed for automated checks.

- Use Git on PATH and CPython 3.10+ with pip. The Windows reference uses Python 3.12.10 in a dedicated virtual environment. Always use `-X utf8 -B`. Avoid -O and -OO. Leave PYTHONOPTIMIZE unset, empty or exactly 0. Other values trigger exit 6 even if the parent ignores Python environment variables with -E. The tools do not silently clear the setting.
- Use PHP CLI 8.2+ (reference 8.2.29 with OpenSSL 3.0.15) and Node.js with working `--check` (reference 24.24.0). Use PATH or select trusted executables with `--php` and `--node` (defaults TGB_PHP and TGB_NODE).
- [requirements-dev.txt](requirements-dev.txt) pins Babel 2.18.0 for translation checks, Playwright 1.66.0 for browser checks and its transitive dependency greenlet 3.5.6. Pins reproduce recorded versions without authenticating artifact bytes or guaranteeing platform availability. The [historical setup](evidence/validation.md) pinned Babel and resolved Playwright and greenlet during installation.

### Windows PowerShell

Define these variables in the same session. Adapt the Local installation directory if needed. The PHP arguments ignore php.ini and load OpenSSL only for each child. Only optional `-n` followed optionally by `-d extension=openssl` is accepted. Loading the extension requires PHP's adjacent ext directory. Omit these options for a correctly configured PHP CLI.

```powershell
$venv = Join-Path $HOME '.venvs\the-gathering-bell'
$py = Join-Path $venv 'Scripts\python.exe'
$d = Join-Path $env:APPDATA 'Local\lightning-services\php-8.2.29+0\bin\win64'
$cache = Join-Path $HOME 'AppData\Local\ms-playwright'
$opts = @('--php', "$d\php.exe", '--php-arg=-n', '--php-extension-dir', "$d\ext",
          '--php-arg=-d', '--php-arg=extension=openssl', '--browser-cache', $cache)
& "$d\php.exe" -n -d "extension_dir=$d\ext" -d extension=openssl --ri openssl
node --version
```

Only for an authorized first installation with network access and an unused venv path, in a temporary shell with the variables above, run the following. Skip this block for an existing validated environment. Check $LASTEXITCODE after each native command and stop on failure.

```powershell
python -X utf8 -B -m venv $venv
& $py -X utf8 -B -m pip install -r requirements-dev.txt
$env:PLAYWRIGHT_BROWSERS_PATH = $cache
& $py -X utf8 -B -m playwright install chromium
```

For certificate errors, check the trust store. The historical installer used `NODE_OPTIONS=--use-system-ca` scoped to installation. Keep TLS verification enabled.

### Run checks

```powershell
& $py -X utf8 -B -m pip --disable-pip-version-check check
& $py -X utf8 -B -m unittest discover -s tests -p test_dev_tools.py
foreach ($profile in 'compatible','reference') {
    & $py -X utf8 -B tools/verify-environment.py @opts --profile $profile
    if ($LASTEXITCODE) { throw 'Static diagnostics failed' }
    & $py -X utf8 -B tools/verify-environment.py @opts --profile $profile --probe-browser
    if ($LASTEXITCODE) { throw 'Browser probe failed' }
}
& $py -X utf8 -B tools/run-checks.py @opts --dry-run --suite translations --suite js-lint --fail-fast
& $py -X utf8 -B tools/run-checks.py @opts --suite translations --fail-fast
$out = Join-Path $env:TEMP ("tgb-a35-" + [guid]::NewGuid().ToString() + ".json")
& $py -X utf8 -B tools/run-checks.py @opts --profile reference --json $out
if ($LASTEXITCODE) { throw 'Full check failed' }
Get-Content -Raw -LiteralPath $out | ConvertFrom-Json
```

The infrastructure tests run separately and include simulated failure messages. Read the unittest verdict. These interactive examples report independent results. Automation must propagate every required failure.

Before each Python product suite the runner probes a child with the same interpreter, flags, launcher and environment snapshot (15-second probe limit). The suite process repeats the assertion, UTF-8 and bytecode checks before loading the script through runpy. An optimized child or missing probe confirmation cannot earn passes. The report lists the logical script command and includes probe time in the step duration. Static diagnostics, dry runs and direct script launches do not perform this two-stage check.

Both CLIs accept repeated `--suite` selectors. Omit them for all eight suites. The default `compatible` profile warns about unvalidated platforms, missing venv and many version differences. `reference` requires Windows, a venv and recorded versions for selected tools (Git version is informational). Neither relaxes browser launch policy. Static diagnostics run tool probes and inspect the cache without starting Chromium. OK, WARN, ERROR and SKIP distinguish success, advisory differences, blockers and omitted checks. A failed pip check is advisory for a subset of Python packages and blocking when all three are selected.

The verifier's `--probe-browser` launches and closes Chromium after successful diagnostics. The runner launches it inside each selected browser suite. The shared tests/browser_support.py replaces the historical in-memory launch adapter. It requires managed Chromium Headless Shell 160.0.8195.19 (reference build 1259), requests sandboxing and inspects actual arguments via CDP. Unset CHROMIUM_PATH. Alternate browsers are unsupported. For a missing shell check PLAYWRIGHT_BROWSERS_PATH or pass the absolute cache directory with `--browser-cache`. If process isolation prevents launch, obtain permission before running outside it. Never disable Chromium sandboxing. Argument inspection cannot prove OS confinement. The resolver rule blocks hostname resolution without guaranteeing network isolation. Additional offline controls (A3-D12) remain conditional on demonstrated scenario equivalence and preserved security.

### MC7 administrative retest

Run php tests/uat-administration.php with OpenSSL. This entry point includes MC4 through MC7 and checks form revisions across completed refreshes, competing edits, active leases, revocations and late publication writes. Run tests/mc3.php and tests/regression.php separately. The local development profile pins the corrected tree and includes the UAT checks. See evidence/mc7-uat-administration.md for the directed integration and manual retest scope.

### MC8 directed checks

The [R1 record](evidence/mc8-plugin-check.md) identifies the directed PHP and Chromium checks and the maintainer's Local retest. The [Local record](evidence/mc8-local.md) documents the maintainer’s MC8.7.2.5 acceptance and remaining qualifications. The [PTISP record](evidence/mc8-ptisp.md) documents the maintainer’s R1 functional regression separately from MC7 capacity evidence. The [visual and Divi record](evidence/mc8-visual-divi.md) preserves the manual sample and the 14/15 Builder result. The [manual record](evidence/mc8-manual-accessibility.md) distinguishes the 74 evaluated criteria from deferred checks. The [final audit](evidence/mc8-final-acceptance.md) distinguishes accepted paths from outstanding release checks. The separate MC8 profile below is validated locally and in isolated GitHub Actions run 53186263900. Permanent workflow integration remains pending. The historical and MC7 profiles remain independent.

### MC8 R1 development profile

The original profile and instructions are preserved at df3970c. The [R1 merge evidence](evidence/mc8-ci.md) applies to that tree. Use the same environment for R2.

### R2 development profile

The [R2 record](evidence/pr14-r2.md) identifies the change from R1. The profile includes tests/rest-policy.php with 22 checks. For the separate HTTP test, use a disposable WordPress 6.4 installation on loopback with on-demand refresh disabled, one valid federated source and one event titled Fixture on 3 January 2030. Allow only https://allowed.example.org as an additional origin. Run `python -X utf8 -B tests/rest-policy-http.py PORT` against its local HTTP port. Require 72 successful cases. The offline CI runner does not provision WordPress or a database.

Run the following from a clean checkout with the Windows variables above. Supply a trusted WordPress 6.4 directory for the three admin stylesheets. No running site, credentials or provider access is needed. The runner checks each CSS hash and stops on a mismatch. Keep the fixture outside the checkout. The MC8 command runs all suites, with no selection or dry run.

```powershell
& $py -X utf8 -B -m unittest discover -s tests -p test_dev_tools.py
if ($LASTEXITCODE) { throw 'Infrastructure checks failed' }
& $py -X utf8 -B -m unittest discover -s tests -p test_ci_contract.py
if ($LASTEXITCODE) { throw 'Contract checks failed' }
& $py -X utf8 -B tools/run-mc8.py @opts --profile reference --wp-root $wpRoot
if ($LASTEXITCODE) { throw 'MC8 checks failed' }
```

The standalone profile pins the R2 tree and 67 files and checks the MC7 contract digest after text normalization. It reuses the supervised runner and the existing PHP, JavaScript and browser checks. The browser fixtures use the selected PHP CLI and WordPress CSS. Capture output remains disabled. The profile requires a clean checkout, matching version, exact lint inventory, expected completion signals, verified Chromium launch and unchanged installable bytes and Git state. Require exit zero and the final MC8 integrity marker. For the unit suites require 67 and 6 tests respectively, with no skips.

The [local validation record](evidence/mc8-ci.md) gives expected results and limits. The [proposed PR gate](docs/ci-windows-pr-validation.md) uses the same profile with an external JSON report and an independent merge and evidence check.

### MC7 local development profile

Use the Windows reference interpreter and PHP options above with python -X utf8 -B tools/run-development.py --profile reference. The runner pins the separate development inventory and checks a clean checkout before and after the full run. See evidence/mc7-acceptance.md for the integration matrix and docs/pt_PT/aceitacao-mc7.md for maintainer acceptance. The proposed PR workflow uses the extended MC8 profile for R2.

### MC6 development checks

Run php tests/mc6.php with OpenSSL. It includes the MC4 and MC5 fixtures and checks selector validation, scope, provider calls, metadata, export and expiry. Run tests/mc6_browser.py using managed Chromium to exercise source identification, keyboard interaction, coverage and distinct simultaneous requests. Verify the three v1 routes and the independent federation namespace through WordPress REST dispatch, including 400, 404, 503, valid empty lists and no-store headers. Include the new files and counts in a separate development profile. Preserve the frozen release profile.

### MC5 development checks

Run php tests/mc5.php with OpenSSL enabled. It includes the MC4 fixture and adds administration, revision, failure, diagnostics and publication checks. Run tests/mc5_browser.py with the managed Chromium environment to verify partial coverage, expiry and recovery with hidden indicators, keyboard access and narrow calendar containers across five themes. Run the existing browser and translation checks after frontend or catalog changes. Use disposable WordPress with simulated HTTP for real form, nonce, REST and fallback validation. A future development profile must include these checks and retain the independent 1.0.1 baseline.

### MC4 development checks

Run php tests/mc4.php with OpenSSL enabled. The isolated fixture generates a temporary key and simulates Google responses and option failures. Run the MC3 and singular regression suites separately. For integration use disposable WordPress and SQL instances with mocked HTTP. Verify migration, stale workers, revocation retries, removal, rollback and both uninstall policies. Measure actual PHP memory, SQL packet size and elapsed time on the target host.

A future development profile must pin its own tree, file inventory, lint targets and expected counts. Include MC3 and MC4, the singular suite, browser and translation checks, and disposable WordPress concurrency and capacity checks. Preserve the 1.0.1 contract, protected inputs and release evidence. No permanent workflow change is part of MC4.

### MC3 development checks

Run php tests/mc3.php separately with PHP 8.2 or newer. It exercises migration, interruption, identity, selection, rollback and the singular reader with isolated stubs. Run tests/regression.php for the singular path and tests/uninstall.php with retain and purge for settings ownership. These checks do not establish WordPress integration or SQL concurrency. The frozen CI contract below will reject a changed plugin tree. Keep that contract intact and approve a separate development profile before submitting runtime changes.

### Current 1.0.1 CI baseline

The historical experimental PR workflow checked tree
`fba9e83e9b1239ad03fdfcdbf677d0d21a980782` (62 files).
The coordinator expects 423 product checks, including seven PHP lint
checks and 305 regression checks. The 183-check, 61-file results elsewhere in this document refer
to the historical 1.0.0 baseline. See
[Windows PR validation](docs/ci-windows-pr-validation.md) for the trial
contract and acceptance limits.

### Linux and macOS (full product validation pending)

An independent run on Linux 6.18.64 with CPython 3.12.16 passed 67/67 infrastructure unit tests with the A4.0.3 fixture correction. Three separate real supervisor checks covered normal exit, timeout and `SIGINT`, including preservation of an independent process. The Windows reference passed all 250 checks after PR #5 merged. See [revisions, results and limits](evidence/validation.md#post-merge-validation-of-pr-5).

Use the compatible profile with Git, PHP CLI with OpenSSL, Node.js and Python on PATH. Check system browser libraries and sandbox permissions first. Skip the first three commands for an existing environment and use its Python path. Installation requires separate authorization.

```sh
python3 -X utf8 -B -m venv "$HOME/.venvs/the-gathering-bell" || exit 1
"$HOME/.venvs/the-gathering-bell/bin/python" -X utf8 -B -m pip install -r requirements-dev.txt || exit 1
"$HOME/.venvs/the-gathering-bell/bin/python" -X utf8 -B -m playwright install chromium || exit 1
py="$HOME/.venvs/the-gathering-bell/bin/python"
"$py" -X utf8 -B -m unittest discover -s tests -p test_dev_tools.py || exit 1
"$py" -X utf8 -B tools/verify-environment.py --profile compatible --probe-browser || exit 1
"$py" -X utf8 -B tools/run-checks.py --profile compatible || exit 1
```

### Result contracts

| Suite | Checks | Seconds per command | Requirement |
| --- | ---: | ---: | --- |
| php-lint | 6 | 15 | PHP CLI |
| js-lint | 4 | 15 | Node.js |
| regression | 66 | 60 | PHP CLI and OpenSSL |
| uninstall | 4 | 30 | PHP CLI, normal/purge/locked/multisite |
| translations | 4 | 60 | Babel |
| browser | 19 | 180 | Playwright and managed shell |
| mobile-list | 55 | 300 | Playwright and managed shell |
| list-spacing | 25 | 180 | Playwright and managed shell |

Require zero exit and matching output per command. PHP lint needs a syntax confirmation, JS lint silent success and uninstall the exact scenario marker. Other suites require one final expected TOTAL and matching PASS count. Browser suites also require launch confirmation. Counts represent completed groups, not individual assertions. The 173 regression checks use simulated WordPress/database/provider calls, temporary dummy keys, local FullCalendar and mocked REST/i18n. The ten syntax checks cover first-party files.

- Independent checks normally continue after failure. `--fail-fast` stops on the first blocking suite or step. Integrity changes, unsafe launch and user interruption stop further execution. Basic diagnostic probes have a 15-second timeout. The standalone browser probe and the runner share `tools/process_control.py`. The standalone browser probe has a 60-second external deadline measured with a monotonic clock. The deadline covers the child probe through browser shutdown. Process cleanup can add up to five seconds of waiting for the direct child. Operating system calls such as process creation can delay enforcement.
- Windows supervision requires CPython, a usable private `Popen._handle` and working Job Object APIs. The command starts only after successful assignment of its launcher to a private job. Incompatibility or failed assignment is an operational error. During cleanup the supervisor targets the private job. On POSIX it targets the original isolated process group. Playwright can create a separate Chromium group on POSIX, where full Chromium containment on cancellation remains unverified (A40-001).
- Normal completion lets Playwright close Chromium cooperatively. Timeout and handled interruption trigger forced cleanup of the job or original process group. Captured output uses temporary files to avoid waiting for pipe closure. A cleanup failure is reported separately when a timeout or interruption also occurs. Abrupt termination of the coordinator can bypass cleanup and report publication. The Windows job has no kill-on-close policy.
- POSIX supervision requires `waitid` with `WNOWAIT` and the default `SIGCHLD` disposition. The caller must give the supervisor exclusive responsibility for reaping the child and leave the signal configuration unchanged. The supervisor checks the wait interface and signal disposition before launch, observes the original group leader without reaping it and checks child ownership again before signaling the group (A40-005). It calls `Popen.wait()` only during cleanup after the signaling decision and never calls `Popen.poll()` in this path. If the leader has already been reaped or its ownership cannot be confirmed, no group signal is sent. Unsupported supervision returns operational error 4. A timeout or interruption retains its original code if cleanup also fails. The unit suite simulates POSIX ordering and ownership loss. The independent Linux checks cover the three supervisor scenarios listed above. Cleanup of descendants that leave the original group and behavior under abrupt termination (A40-004) remain open.
- `--dry-run` performs preflight and plans suites with zero passes. Unselected suites are excluded. Skipped and interrupted checks are separate from failures. For a failed multi-check command, the entire group remains unverified. Read status and exit code together.
- Runner exit codes in descending priority are 5 integrity, 6 security or disabled assertions, 130 interruption, 124 timeout, 4 process/output/report error, 3 dependency, 2 configuration or dirty checkout when required, 1 check failure. Zero indicates successful execution or a valid dry run. The verifier uses 0, 2, 3, 4, 6, 124 for the standalone browser probe timeout and 130 for handled interruption.
- Use `--json` with a fresh filename in a trusted existing directory outside the checkout. Existing reports cannot be replaced. Avoid links and junctions. Compare schema 1 repository, environment, suites and step exits, integrity and summary.exit_code against console output and process status. Keep temporary reports private. If writing fails, choose a new destination and repeat.

### Frozen distribution

The runner requires Git tree `25559f3659714e5fca30084717b311857b01d4e1`. It checks index and working differences, paths and Git blobs (allowing checkout CRLF for text), then compares physical sizes and SHA-256 after each command and at completion. Expect 61 files before and after with no changes. On mismatch stop, inspect Git status and compare with [provenance](evidence/release-provenance.md). Never regenerate or reset files to force a pass.

For an authorized baseline update, review the new distribution and provenance independently, reconcile the tree, lint inventory, expected counts, version constants, pins and launch policy with tests and documentation, then repeat full validation and obtain human approval. Keep the 1.0.0 baseline frozen meanwhile.

A3.6 requires a separately authorized commit followed by a clean reference run. The runner's `--require-clean` checks the index, working tree and non-ignored untracked files at startup and after checks. A dirty result at either point fails the run (2 unless a higher-priority error applies). Physical plugin integrity remains independent and takes precedence (5). Use an external JSON destination with this option. Final status is sampled before report publication and cannot detect transient changes between samples. The standalone verifier checks initial status only.

```powershell
& $py -X utf8 -B tools/run-checks.py @opts --profile reference --require-clean
if ($LASTEXITCODE) { throw 'Clean reference run failed' }
git status --short
```

Only for authorized translation changes, run `& $py -X utf8 -B tools/compile-translations.py` then `& $py -X utf8 -B tests/translations.py`. The compiler corrects the empty MO hash-table offset for WordPress 6.4 POMO. Do not manually edit MO or recompile during a read-only audit. Update PO/POT and script catalogs coherently when strings change.

## Real acceptance
Test on staging with fictitious events and separate credentials: WP 6.4/PHP 8.2 and a currently supported WordPress/PHP environment, Twenty Twenty-Four and Divi where available. Prior maintainer reports include WP 7.2/PHP 8.4/Divi and Local Windows WP 6.4/PHP 8.2.29/MySQL 8.4.0/Twenty Twenty-Four (separate Native CA MU helper). Record versions actually used; do not claim new environments validated from prior evidence. Do not disable TLS.
- Installation/activation, update preservation, clean setup, defaults, migration (including legacy reimport), controlled uninstall, cron removal.
- Manual/automatic sync, provider errors, private filtering, bounded fetch, lock, expired cache/recovery, hidden freshness indicator, page-cache behavior and public REST/fallback.
- Three official and conditional legacy shortcodes, multilingual admin/frontend/script labels, date/time settings, all five themes, long titles/locations, all-day/overnight events, multiple instances, narrow containers, keyboard/focus, zoom and no-JS fallback.
- Plugin Check on the exact candidate ZIP; review official directory readme validator output. Repeat relevant acceptance checks after runtime changes.

## Reporting
Record base commit, environment, commands, actual pass/fail counts, skipped checks and reasons, known limitations and remaining manual verification. Do not turn unavailable dependencies into passed tests. No real data or credentials in logs or Git. CI is a future task; it is not yet a substitute for these checks.

Packaging (when explicitly requested): `& $py -X utf8 -B tools/package.py`, inspect ZIP paths/content and checksum. The current script writes only plugin files and tests ZIP integrity; it does not normalize file timestamps, so do not claim bit-for-bit reproducible ZIPs. See RELEASING.md.
