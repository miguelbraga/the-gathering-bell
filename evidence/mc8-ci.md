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

## Hosted validation boundary

The existing Windows PR workflow checks the merge revision and validates the historical 1.0.1 candidate. The pilot has its own branch trigger. Neither was changed. A future authorized integration must provide the pinned CSS inputs outside the checkout, run the existing infrastructure checks and the MC8 profile once, and verify hosted Windows process supervision, browser sandbox arguments, exit status, clean Git state and evidence collection. Review the event revision and protected checks before activation. No GitHub Actions run or main integration was performed.

The profile covers automated fixtures only. The [acceptance record](mc8-final-acceptance.md) governs manual results, deferred accessibility checks, the Divi limitation, rollback and distribution. These are not CI passes.
