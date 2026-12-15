# Development and contribution

Until 1.0.0, freeze features: fixes, accessibility, security, documentation and reproducibility only. Preserve public identifiers and configuration. Use fictitious data; never commit production credentials, access tokens, events or private logs.

## Reference checks

Follow [TESTING.md](TESTING.md) for the Windows commands, temporary sandbox procedure and acceptance gates. The [December validation](evidence/validation.md) used Local PHP 8.2.29 with OpenSSL loaded per process, Node.js 24.24.0 for syntax only (no npm), and a dedicated Python 3.12.10 virtual environment with Playwright 1.66.0, greenlet 3.5.6 and Babel 2.18.0. Babel is required even for read-only translation regression.

Use `-X utf8 -B` with assertions enabled. Use the matching Chromium 160.0.8195.19 (build 1259). If Codex redirects the cache on Windows, set the browser path for the process only. Launch outside Codex process isolation only when authorized, keeping Chromium sandboxing enabled and verified. A unified runner is still proposed.

For POSIX shells with PHP CLI and OpenSSL available, run the PHP checks from the repository root:

```sh
php tests/regression.php || exit 1
for scenario in normal purge locked multisite; do
  php tests/uninstall.php "$scenario" || exit 1
done
```

Set `CHROMIUM_PATH` to an existing Chromium executable if desired. Linux system libraries may be needed. The PHP harness uses dummy temporary credentials, simulated WordPress/database/HTTP APIs and fictitious events. The browser test uses real FullCalendar, mocked REST and mocked WordPress i18n. Neither is a real WordPress integration test. Lint PHP and own JavaScript before changes; repeat Plugin Check and acceptance checks on staging. Record actual versions, database, theme and cache. Use native WordPress translation functions and preserve translator comments and vendor notices.

## Portuguese translation build

Only for authorized translation changes, use the dedicated environment with Babel 2.18.0 to run `python -X utf8 -B tools/compile-translations.py` and `python -X utf8 -B tests/translations.py`. The compiler normalizes the empty hash-table offset for the WordPress 6.4 POMO reader; the regression checks the binary layout, PO/MO content, release metadata and eight JSON files. Do not edit compiled MO files by hand. Revalidate translations in both real WordPress environments when releasing.
