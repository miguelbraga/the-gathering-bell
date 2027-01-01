# MC8 R1 validation profile

The standalone [profile](../tools/run-mc8.py) targets 1.1.0 tree `e1c4164150cbf699ed2b09e7bebbd88c7c20ec9a` with 67 files. It pins the existing MC7 inventory by normalized SHA-256 and checks the 1.0.1 reference. It reuses the supervised runner, environment checks and browser launch policy. No changes were made to the historical contracts, workflow triggers, dependencies or installable files.

## Local validation

The draft ran from standard input against clean checkout bed1fb9 using the Windows reference profile. The final file adds CRLF normalization for the MC7 contract digest. Both LF and CRLF inputs were verified separately. The [instructions](../TESTING.md#mc8-r1-development-profile) specify the required environment. The reference checks passed with Python 3.12.10, PHP 8.2.29 with OpenSSL, Node.js 24.24.0, managed Chromium 160.0.8195.19 and three hash-verified WordPress 6.4 stylesheets. No live WordPress requests were made.

| Scope | Local result |
| --- | --- |
| Supervised base suites | PASS 11 PHP and 4 JavaScript syntax checks, 305 regressions, 4 uninstall modes, 4 translation checks, 19 browser, 55 mobile list and 25 spacing checks |
| Milestone PHP fixtures | PASS MC3 27, MC4–MC7 and UAT 243, MC8.4 270 and MC8.5 180 |
| MC5 and MC6 browser | PASS 5 and 6 scenarios |
| MC8 calendar | PASS 190 scenarios with 19 completion lines |
| MC8 lists | PASS 14 data cases and 4 additional groups, including the PHP fixture through its browser consumer |
| MC8 administration and settings | PASS 5 and 4 completion lines, including one, three and ten sources |
| MC8 accessibility | PASS 3 groups, including 18 palettes across four views and sampled minimum text contrast of 4.62:1 |
| Integrity | PASS exact tree, inventory, clean checkout and unchanged HEAD |

Five malformed output variants for each MC8 browser suite were rejected in a separate check. The profile uses exact counts and final markers for MC8, checks launch confirmation and rejects process errors. Browser completion lines are not individual assertions.

The infrastructure suite initially failed three subcases of one test. Its temporary 1.0.1 contract was paired with the active 1.1.0 checkout metadata. The test now supplies isolated 1.0.1 headers outside the temporary Git repository. The real version check and all clean-state assertions remain active. The rerun passed all 67 infrastructure tests and the six contract tests passed separately.

## Hosted validation — PASS

[Run 53186263900](https://github.com/miguelbraga/the-gathering-bell/actions/runs/53186263900), [job 164701130632](https://github.com/miguelbraga/the-gathering-bell/actions/runs/53186263900/job/164701130632), completed on 1 January 2027 UTC. The isolated push on codex/mc8-ci-validation used workflow commit `13e59cf4d8615a69aec0715312a76600a2ea7b2c`. Its sole change adds .github/workflows/mc8-isolated.yml. The worker checked out the exact reviewed commit `988122c2db8544687445208a4b373f4253b79a79` in detached HEAD. The environment probe and profile both reported the R1 tree above. The initial checkout was clean and the final integrity gate passed.

The Windows 2025 runner reported image windows-2025-vs2026 version 20261213.340.1, Git 2.56.1.windows.2, Python 3.12.10, Node.js 24.24.0, PHP 8.3.37 and OpenSSL 3.0.22. The compatible profile reported the expected PHP version warning relative to the local reference PHP 8.2.29 and OpenSSL 3.0.15. The pinned Babel 2.18.0, greenlet 3.5.6 and Playwright 1.66.0 installed successfully. Pip reported consistent dependencies. Chromium Headless Shell 160.0.8195.19 build 1259 passed the CDP launch probe. This confirms launch arguments, without an independent OS confinement assessment.

The workflow extracted only the three required stylesheets from the WordPress 6.4 archive. All three logged SHA-256 values matched the profile. The profile requires those hashes and the admin browser fixtures read the styles. The infrastructure and contract suites reported 67 and 6 tests with OK and no skips. Process supervision and cleanup tests passed. The log confirmed LF and CRLF cases and 25 malformed output rejections.

All 20 ordered profile completion markers matched the expected output. The eight base suites, four PHP milestones and seven additional browser suites reproduced the local counts above. The exact final markers enforced by the tested profile include 190 calendar scenarios and 18 palettes across four views with a sampled minimum contrast of 4.62:1. The workflow checked the profile output and final Git status before uploading evidence. The run had no failed or omitted steps. Log requests during execution returned BlobNotFound. The completed log was available and reviewed.

[Artifact 18419284034](https://github.com/miguelbraga/the-gathering-bell/actions/runs/53186263900/artifacts/18419284034) contains mc8.txt. GitHub confirmed availability and download. The uploaded archive measured 1020 bytes. The artifact digest reported by the API matched the upload log. Scheduled expiration is 8 January 2027 at 19:19:19 UTC.

- Report SHA-256 from the job log `3f736114cdbccd23374be4291355147a2f1a8b66ba514eb0a8bf1deeb0f4c9f1`
- Artifact SHA-256 from GitHub `ad605c4a29f555cde3336e0ffebcce69880ad266456e2373fb716d1e3dd3598a`

Remote main remained at `0d66d35c89b7f096cea7ea56933aa1a7e4317531`. Only the isolated branch was pushed. The permanent PR workflow still targets the 1.0.1 candidate. The isolated run does not exercise PR merge identity, required checks or the permanent workflow's evidence contract. Review those gates under separate authorization before integration. The [acceptance record](mc8-final-acceptance.md) governs manual results, deferred accessibility checks, the Divi limitation, rollback and distribution. These are not CI passes.
