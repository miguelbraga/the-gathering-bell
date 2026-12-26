# MC7 technical acceptance — unpublished 1.1.0 candidate

## Candidate

The local candidate was built from db4e3527b39da08b658e07ceb8b6a52e334d5e81 with python -X utf8 -B tools/package.py and renamed the-gathering-bell-1.1.0-candidate-unpublished.zip. The installable tree is 510a9544ae08504901982be7afac728c041a9de0. SHA-256 is e19ce118f23f6fdbad73af4b6169ec1604696e40bcc70e4c44adee23eba07e65. All 66 archive paths match the Git tree. The 52 text files with Windows line endings match after CRLF normalization. Binary files match exactly. The 33 paths under assets/vendor include the licence. The vendor tree is unchanged from v1.0.1. The release tree remains fba9e83e9b1239ad03fdfcdbf677d0d21a980782.

## Local development profile

The separate tools/ci-development.json contract has SHA-256 ecf61751f2c1fb332fe1563da50b6cb5262bb16a741bf75b0ab57f9bbf35b276. Run tools/run-development.py using the same interpreter, PHP options and managed browser cache as the Windows reference profile. It checks the pinned tree, file inventory, lint targets, exact suite output and clean Git state. The MC7 fixture includes MC4, MC5 and MC6. The six historical CI contract tests passed separately. The existing contract, runner and permanent workflows are unchanged from MC6.

The development run passed 11 PHP and 4 JavaScript syntax checks, 305 singular regressions, 4 uninstall modes, 4 translation checks, 19 browser checks, 55 mobile-list checks, 25 spacing checks, 27 MC3 checks and 205 combined MC4–MC7 checks. The MC5 and MC6 browser profiles passed 5 and 6 scenarios respectively. No permanent workflow was changed. Before activation, review the new tree and exact counts, update the protected workflow and runner allowlists in a separate authorized change, exercise the new profile on an isolated PR base and preserve independent 1.0.1 validation.

## Disposable integration

Windows PHP 8.2.29 with OpenSSL, WordPress 6.4 and MariaDB 10.11.18, and WordPress 7.2 and MySQL 8.4.0. The SQL servers used a 4 MiB packet limit and isolated local databases. Google responses were simulated with WordPress HTTP filters. The published plugin tree and the extracted candidate archive were loaded in separate PHP processes. The tests used plugin lifecycle entry points, not an interactive upload.

Both combinations passed the 1.0.1 upgrade, explicit migration, event ID continuity, deactivation, reactivation and prepared rollback to 1.0.1. Two simultaneous submissions with the same revision produced one saved change and one stale response. The MariaDB row lock delayed synchronization by approximately 3.7 seconds and the lease was released. The MySQL fixture rejected an administrative change during provider I/O and verified individual and shared revocation. Retained settings survived uninstall. The four isolated uninstall modes passed separately.

Real loopback HTTP verified no-store, X-TGB-Sync, partial coverage, result truncation, error responses and an allowed CORS origin. Tests used rest_route and the PHP built-in server. The first HTTP fixture expected 200 after deliberate shared revocation and received 503. The corrected expectation passed. The partial-cache fixture then required 200 and passed. Proxies, CDNs, real Google access and shared hosting were not tested.

## Capacity

Measured in WordPress 7.2 and MySQL 8.4.0 with 128 MiB PHP memory. The 10 by 500 compact profile completed 20 Calendar requests and one OAuth request in 0.78 seconds. The authority occupied 1,138,456 bytes and the largest query 2,507,870 bytes. Peak PHP allocation was 68 MiB. A separate run with 400 ms injected per request completed in 9.15 seconds. The long-text profile admitted five sources, reached 1,796,155 bytes and a 3,968,208-byte query, and peaked at 76 MiB. Five sources remained unavailable after a second run. The profile did not evict valid snapshots.

At 64 MiB the original code exhausted PHP memory. The added preflight reserves space for the conditional write and its intermediate copies. The same profile then completed with eight sources, 911,537 bytes and a 2,008,008-byte query, reaching 64 MiB. This estimate is not a hard memory guarantee. The single-source path retains its existing page and event bounds.

Retain one authority. For the 10-source deployment profile, use 128 MiB PHP and 8 MiB packet capacity as initial host targets, not new plugin minimums. Keep 10 attempts and 20 calendar requests per run, 5,000 aggregate events and 2 MiB of authority JSON as provisional application budgets. Verify the actual host with its theme and plugins. A persistent oversized source needs a shorter horizon or smaller publication calendar. Do not approve a deployment that systematically excludes required sources.

## Plugin Check

Plugin Check 2.2.0 CLI runner, update mode, plugin_repo category, against the extracted candidate on both WordPress versions. Zero errors and five warnings on each. The initial five escaping errors were corrected. The remaining warnings concern nonce detection in the display, integration and singular settings handlers, and input handling for the singular settings and server document root. The handlers call authorize_admin_post before processing and validate each field. The root is deliberately checked as a filesystem path. The broader runtime suite and network-dependent checks were not established by this run.

The candidate awaits the maintainer's manual acceptance, a real free Google account test, target hosting validation and explicit distribution approval. See docs/pt_PT/aceitacao-mc7.md.
