# Testing and acceptance

Run from repository root in an isolated development environment. Read CONTRIBUTING.md for established requirements. Never test destructive operations or real credentials on production.

## Windows reference environment

These are the versions used for the [2026-12-15 validation](evidence/validation.md), not new product minimums. Use PowerShell from the repository root. Node.js 24.24.0 provides `node --check` without npm. Local PHP 8.2.29 x64 loaded OpenSSL 3.0.15 for each process without editing PATH or php.ini.

```powershell
$bin = Join-Path $env:APPDATA 'Local\lightning-services\php-8.2.29+0\bin\win64'
$php = Join-Path $bin 'php.exe'
$opts = @('-n','-d',"extension_dir=$bin\ext",'-d','extension=openssl')
& $php @opts --ri openssl
$venv = Join-Path $HOME '.venvs\the-gathering-bell'
$py = Join-Path $venv 'Scripts\python.exe'
```

Use a dedicated Python 3.12.10 environment. Only for an authorized first setup with an unused destination and network access, install the dependencies. The installation commands below reproduce the recorded package versions. The original setup resolved Playwright and greenlet during installation and explicitly pinned Babel. Skip installation for an existing validated environment. Babel 2.18.0 is required by the regression itself.

```powershell
python -X utf8 -B -m venv $venv
& $py -X utf8 -B -m pip install playwright==1.66.0 Babel==2.18.0 greenlet==3.5.6
& $py -X utf8 -B -m playwright install chromium
& $py -X utf8 -B -m pip check
```

The reference browser was Chromium Headless Shell 160.0.8195.19 (build 1259). If certificate verification requires the Windows trust store, the validated installation used `$env:NODE_OPTIONS='--use-system-ca'` only in the installer process. Keep TLS verification enabled.

## Existing checks

These interactive examples report individual exit codes. Automated execution must aggregate failures and return a non-zero overall exit status when any required check fails. Use UTF-8 for implicit text reads and suppress bytecode writes. Never use Python optimization for these suites. Stop if assertions are disabled.

```powershell
& $py -X utf8 -B -c "import sys; sys.exit(0 if __debug__ and sys.flags.utf8_mode and sys.dont_write_bytecode else 1)"
if ($LASTEXITCODE -ne 0) { throw "Invalid Python flags" }
& $php @opts tests/regression.php
"Regression exit=$LASTEXITCODE"
foreach ($scenario in @('normal','purge','locked','multisite')) {
  & $php @opts tests/uninstall.php $scenario
  "$scenario exit=$LASTEXITCODE"
}
& $py -X utf8 -B tests/translations.py
"Translations exit=$LASTEXITCODE"
```

### Temporary browser launch procedure

Codex on Windows redirected the browser cache and the browser process subsequently failed under Codex isolation. If needed, set the cache in a temporary PowerShell process. Only the three browser checks ran outside that isolation with permission. Keep the browser sandbox enabled. The following in-memory launch adapter reproduces the verification approach without editing the suites. It is not a repository runner. The unified runner remains a proposal.

```powershell
$env:PLAYWRIGHT_BROWSERS_PATH = Join-Path $HOME 'AppData\Local\ms-playwright'
$runner = @"
import sys, runpy
from playwright.sync_api import BrowserType
original = BrowserType.launch

def launch(self, **kw):
    assert not kw.get('executable_path')
    browser = original(self, **kw, chromium_sandbox=True,
        args=['--enable-automation', '--host-resolver-rules=MAP * ~NOTFOUND'])
    session = browser.new_browser_cdp_session()
    args = session.send('Browser.getBrowserCommandLine')['arguments']
    session.detach()
    blocked = ('--no-sandbox', '--disable-gpu-sandbox',
               '--disable-seccomp-filter-sandbox', '--disable-setuid-sandbox')
    bad = [arg for arg in args if arg.startswith(blocked)]
    print(browser.version, 'sandbox disabling flags', bad, flush=True)
    assert not bad
    return browser

BrowserType.launch = launch
sys.path.insert(0, 'tests')
runpy.run_path(sys.argv[1], run_name='__main__')
"@
foreach ($file in 'tests/browser.py','tests/mobile_list.py','tests/list_spacing.py') {
  & $py -X utf8 -B -c $runner $file
  "$file exit=$LASTEXITCODE"
}
```

The CDP diagnostic requires `--enable-automation`. This checks launch arguments only. The resolver rule blocks external name resolution. The reference run used local fixtures and no custom browser executable.

Check exit status of every command, not just the final one. Install test dependencies only in the permitted environment; use a virtual environment where practical. On Linux/macOS, CONTRIBUTING.md supplies the shell loop; Chromium may need system libraries. The scripts also accept CHROMIUM_PATH for alternate installations outside this reference procedure.

Lint all own PHP and own JS (PowerShell example; inspect file list):

```powershell
Get-ChildItem the-gathering-bell -Recurse -Filter *.php | ForEach-Object {
  & $php @opts -l $_.FullName
  if ($LASTEXITCODE -ne 0) { throw "PHP lint failed" }
}
Get-ChildItem the-gathering-bell/assets/js -Filter *.js | ForEach-Object {
  node --check $_.FullName
  if ($LASTEXITCODE -ne 0) { throw "JS syntax check failed" }
}
node --check the-gathering-bell/admin-shortcodes.js
```

Existing PHP harness uses simulated WordPress/database/provider calls and dummy temporary keys. Browser tests use actual bundled FullCalendar and mocked REST/i18n, not WordPress itself. Historical 1.0.0-list2 results: 66 PHP regression, 19 browser regression, 4 uninstall, 4 translation, 55 responsive and 25 spacing checks (173 total), plus lint. These counts describe the old run, not a new verification or immutable target.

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
