# Testing and acceptance

Run from repository root in an isolated development environment. Read CONTRIBUTING.md for established requirements. Never test destructive operations or real credentials on production.

## Existing checks

PHP CLI 8.2+ with OpenSSL; Python 3; Node.js; Playwright and Chromium for browser tests. In PowerShell:

```powershell
php tests/regression.php
foreach ($scenario in @('normal','purge','locked','multisite')) {
  php tests/uninstall.php $scenario
  if ($LASTEXITCODE -ne 0) { throw "Uninstall test failed: $scenario" }
}
python -m pip install playwright
python -m playwright install chromium
python tests/browser.py
python tests/mobile_list.py
python tests/list_spacing.py
python tests/translations.py
```

Check exit status of every command, not just the final one. Install test dependencies only in the permitted environment; use a virtual environment where practical. On Linux/macOS, CONTRIBUTING.md supplies the shell loop; Chromium may need system libraries. CHROMIUM_PATH can specify an installed Chromium binary.

Lint all own PHP and own JS (PowerShell example; inspect file list):

```powershell
Get-ChildItem the-gathering-bell -Recurse -Filter *.php | ForEach-Object {
  php -l $_.FullName
  if ($LASTEXITCODE -ne 0) { throw "PHP lint failed" }
}
Get-ChildItem the-gathering-bell/assets/js -Filter *.js | ForEach-Object {
  node --check $_.FullName
  if ($LASTEXITCODE -ne 0) { throw "JS syntax check failed" }
}
node --check the-gathering-bell/admin-shortcodes.js
```

Existing PHP harness uses simulated WordPress/database/provider calls and dummy temporary keys. Browser tests use actual bundled FullCalendar and mocked REST/i18n, not WordPress itself. Historical 1.0.0-list2 results: 66 PHP regression, 19 browser regression, 4 uninstall, 4 translation, 55 responsive and 25 spacing checks (173 total), plus lint. These counts describe the old run, not a new verification or immutable target.

For translation changes only, install Babel==2.18.0, use python tools/compile-translations.py then python tests/translations.py. The compiler corrects the empty MO hash-table offset for WordPress 6.4 POMO. Do not manually edit MO or recompile during a read-only audit. Update PO/POT and script catalogs coherently when strings change.

## Real acceptance
Test on staging with fictitious events and separate credentials: WP 6.4/PHP 8.2 and a currently supported WordPress/PHP environment, Twenty Twenty-Four and Divi where available. Prior maintainer reports include WP 7.2/PHP 8.4/Divi and Local Windows WP 6.4/PHP 8.2.29/MySQL 8.4.0/Twenty Twenty-Four (separate Native CA MU helper). Record versions actually used; do not claim new environments validated from prior evidence. Do not disable TLS.
- Installation/activation, update preservation, clean setup, defaults, migration (including legacy reimport), controlled uninstall, cron removal.
- Manual/automatic sync, provider errors, private filtering, bounded fetch, lock, expired cache/recovery, hidden freshness indicator, page-cache behavior and public REST/fallback.
- Three official and conditional legacy shortcodes, multilingual admin/frontend/script labels, date/time settings, all five themes, long titles/locations, all-day/overnight events, multiple instances, narrow containers, keyboard/focus, zoom and no-JS fallback.
- Plugin Check on the exact candidate ZIP; review official directory readme validator output. Repeat relevant acceptance checks after runtime changes.

## Reporting
Record base commit, environment, commands, actual pass/fail counts, skipped checks and reasons, known limitations and remaining manual verification. Do not turn unavailable dependencies into passed tests. No real data or credentials in logs or Git. CI is a future task; it is not yet a substitute for these checks.

Packaging (when explicitly requested): python tools/package.py, inspect ZIP paths/content and checksum. The current script writes only plugin files and tests ZIP integrity; it does not normalize file timestamps, so do not claim bit-for-bit reproducible ZIPs. See RELEASING.md.
