# Development and contribution

Until 1.0.0, freeze features: fixes, accessibility, security, documentation and reproducibility only. Preserve public identifiers and configuration. Use fictitious data; never commit production credentials, access tokens, events or private logs.

Requirements for local checks: PHP CLI 8.2+ with OpenSSL, Python 3, Node.js (syntax), optional Playwright and Chromium. Run from repository root:

```sh
php tests/regression.php
for scenario in normal purge locked multisite; do php tests/uninstall.php "$scenario"; done
python -m pip install playwright
python -m playwright install chromium
python tests/browser.py
python tests/mobile_list.py
python tests/list_spacing.py
python tests/translations.py
python tools/package.py
```

Set `CHROMIUM_PATH` to an existing Chromium executable if desired. Linux system libraries may be needed. The PHP harness uses dummy temporary credentials, simulated WordPress/database/HTTP APIs and fictitious events. The browser test uses real FullCalendar, mocked REST and mocked WordPress i18n. Neither is a real WordPress integration test. Lint PHP and own JavaScript before changes; repeat Plugin Check and acceptance checks on staging. Record actual versions, database, theme and cache. Use native WordPress translation functions and preserve translator comments and vendor notices.

## Portuguese translation build

Install Babel 2.18.0 (`python -m pip install Babel==2.18.0`), run `python tools/compile-translations.py` and `python tests/translations.py`. The compiler normalizes the empty hash-table offset for the WordPress 6.4 POMO reader; the regression checks the binary layout, PO/MO content, release metadata and eight JSON files. Do not edit compiled MO files by hand. Revalidate translations in both real WordPress environments when releasing.
