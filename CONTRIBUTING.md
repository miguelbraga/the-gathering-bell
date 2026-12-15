# Development and contribution

Until 1.0.0, freeze features: fixes, accessibility, security, documentation and reproducibility only. Preserve public identifiers and configuration. Use fictitious data; never commit production credentials, access tokens, events or private logs.

## Reference checks

Follow [TESTING.md](TESTING.md) for setup, PowerShell and unvalidated POSIX examples, result contracts and acceptance gates. Use a dedicated Python environment, requirements-dev.txt and the matching managed Chromium. Run Python with `-X utf8 -B` and assertions enabled. Keep the browser sandbox enabled. Obtain permission for any execution outside host isolation.

1. Inspect Git status and the frozen plugin tree. Run `tools/verify-environment.py` with the appropriate runtime options. Add `--probe-browser` to verify actual launch arguments.
2. Run the separate infrastructure unit tests and use `tools/run-checks.py` for focused checks during development. Before approval run all eight suites and review the summary, exit code and integrity. Record the revision, local changes, versions, skipped checks and limitations. A dry run or partial selection cannot establish the full baseline.
3. For the Windows reference gate, use `--profile reference --require-clean` after an authorized commit. The runner requires a clean index and working tree at both ends and verifies assertions in Python product processes. Resolve optimization errors before retrying. Keep JSON reports outside the repository. Never change expected counts or the frozen tree to bypass failures.
4. Automated simulations cannot establish WordPress integration. Repeat Plugin Check and staging acceptance as applicable. Record the database, theme and cache. Use native WordPress translation functions and preserve translator comments and vendor notices.

## Portuguese translation build

Only for authorized translation changes, use the dedicated environment with Babel 2.18.0 to run `python -X utf8 -B tools/compile-translations.py` and `python -X utf8 -B tests/translations.py`. The compiler normalizes the empty hash-table offset for the WordPress 6.4 POMO reader; the regression checks the binary layout, PO/MO content, release metadata and eight JSON files. Do not edit compiled MO files by hand. Revalidate translations in both real WordPress environments when releasing.
