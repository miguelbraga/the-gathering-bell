# Validation evidence — 1.0.0 preparation (2026-12-12)

Author-reported real environment: WordPress 7.2 / PHP 8.4 / Divi. Acceptance: 41/41 (0.5.0), 36/36 (0.9.1), 9/9 (0.9.2), no Plugin Check errors or unjustified warnings for 0.9.2.

Author-reported minimum compatibility: 29/29 tests on 0.9.2 with the corrected Portuguese MO, WordPress 6.4, PHP 8.2.29, MySQL 8.4.0, Twenty Twenty-Four, Local Windows with separate Native CA MU plugin. Counts: installation 4/4; synchronization 5/5; display 8/8; integration/i18n 5/5; reliability/lifecycle 7/7. No plugin-attributable PHP or JavaScript errors or deprecated-function warnings reported. The auxiliary MU plugin is not part of this package.

This session: compared all 61 original plugin files against validated 0.9.2; only seven files changed (main file version, PO/POT/MO, both readmes, third-party notices). The corrected release MO preserves every message translation in the author-tested corrected MO, with release metadata updated. Re-ran PHP 8.4.24 isolated checks (66/66), Chromium with actual FullCalendar and mocked REST/i18n (19/19), isolated uninstall (4/4), four translation checks, six PHP lint checks and four JS lint checks. Logs in this directory. The local harness is not a real WordPress integration test; final 1.0.0 acceptance and Plugin Check remain outstanding.

## Responsive-list revision (still unpublished 1.0.0)

Author reported text clipping in the graphical list on a mobile device. The plugin now adapts to a calendar mount below 640 CSS px, stacks the day heading above its events and times above titles, wraps long text and allows toolbar groups to wrap. A localized compact date is shown for listMonth on narrow containers. The desktop header content and original vendor assets are preserved. Own CSS/JS are enqueued with the `1.0.0-list1` cache version; no new public setting or API is introduced.

Re-ran PHP 8.4.24 isolated checks (66/66), Chromium 144 actual FullCalendar with mock REST/i18n (19/19), isolated uninstall (4/4) and translation checks (4/4), six PHP and four own JS syntax checks. Added 55 Chromium layout scenarios: five themes at 280, 320, 360, 390, 430, 640 and 1024 CSS px; per-theme container resizing, English with time/location hidden, a 24 px configured font and switching among existing views. Tests use fictional events, long titles/locations and a long unbroken token, all-day and midnight-spanning events, and verify text rectangles against clipping boundaries. Event details are opened/closed on each theme at 390 px. Real WordPress, Divi and mobile-device verification of this revision is pending. Other browser engines and all palettes have not been independently retested in this revision. Modern CSS container queries and :has() are used for the narrow layout.

## Narrow-list spacing refinement (`1.0.0-list2`, unpublished)

Author approved left-aligned date headings, stronger separation between days, and no divider between a heading and its first event. In containers below 640 CSS px the existing theme-dependent list padding, margins and internal border are normalized: 24 px top heading padding, 8 px gap between heading box and event list, 12 px between event cards, 16 px lateral padding, 16 px bottom list padding. The actual text-to-card gap varies slightly with theme font metrics. The theme's outer day divider remains. Only own calendar CSS, the stylesheet cache key, and both readmes changed in the installable package; JavaScript and vendor files unchanged. JS cache key remains `1.0.0-list1` because the script is unchanged.

Re-ran 66 isolated PHP regression checks, 19 Chromium regression checks, 4 isolated uninstall checks, 4 translation checks and 55 existing responsive scenarios. Added 25 Chromium spacing scenarios (all five themes at 280, 320, 360, 390, 430 CSS px). Actual DOM geometry verifies the 8 px layout gap, 12 px card separation, left alignment, no internal heading/list border, separator between day groups, and a preceding-day-to-heading distance at least 16 px greater than the heading-to-first-event distance. Fixtures use simulated data; real WordPress/Divi/mobile and Plugin Check confirmation remain pending. Only Chromium and one palette per theme were exercised. PHP and JS syntax checks passed.

## Final maintainer acceptance — 2026-12-13

These results were reported by the maintainer from real installations; they were not independently reproduced in this documentation session. The exact accepted installable ZIP SHA-256 is `0112c7716949905c1d2554ad13788601cc5996bfb216d3b9a7ae80e4646923b3` (1.0.0-responsive-list2). Initial final functional checks: 13/13 on WP 6.4 / PHP 8.2.29; 12/13 on WP 7.2 / PHP 8.4, with cache expiry/recovery subsequently validated. Plugin Check: no errors or unjustified warnings on either. Controlled explicit uninstall verified option and cron removal in both environments. Clean installation: 11/11 controlled checks passed in Local. On the Divi environment, the retained three apgc_* options and migration marker explained reimport after reinstall; after backup and legacy option removal, all four remaining checks passed (no inherited settings, correct defaults, calendar ID entered from scratch, first successful sync). Responsive presentation, both languages, five themes, shortcode and REST checks were reported as passed. Earlier pending statements above are historical, superseded by these reports. WordPress native deletion warning and legacy reimport are clarified in documentation. No runtime files changed in the documentation preparation. Publication and account details remain outstanding.

## Codex on Windows — 2026-12-15

Tested commit `e9820b3f2f6f9a6fc3a5db2d5b158989846597ae`, installable tree `25559f3659714e5fca30084717b311857b01d4e1`. The working tree was clean before and after the run.

Environment: PowerShell 7.7.0, Git 2.56.1.windows.2, Local PHP 8.2.29 x64 with OpenSSL 3.0.15 loaded per invocation, Python 3.12.10 (`-X utf8 -B`, optimization 0), virtual environment pip 25.0.1, Playwright 1.66.0, greenlet 3.5.6, Babel 2.18.0, Chromium Headless Shell 160.0.8195.19 (build 1259) and Node.js 24.24.0.

| Suite | Passed |
|---|---:|
| PHP regression | 66/66 |
| Uninstall (normal, purge, locked, multisite) | 4/4 |
| Browser regression | 19/19 |
| Responsive list | 55/55 |
| List spacing | 25/25 |
| Translations | 4/4 |
| Automated subtotal | 173/173 |
| Syntax (6 PHP, 4 own JS) | 10/10 |
| Total | 183/183 |

The initial three browser launches exited 1 before functional checks because the diagnostic CDP command required `--enable-automation`. Adding that flag allowed inspection of the actual launch arguments. Each final browser run requested the Chromium sandbox and reported no checked sandbox-disabling flags. All final commands exited 0. No checks were skipped. See the [temporary Windows procedure](../TESTING.md).

PHP used simulated WordPress, database and provider calls. Chromium used bundled FullCalendar and simulated REST/i18n. Coverage included five themes with one palette each. No live WordPress, Google, physical device, other browser engine or independent OS sandbox audit was part of this run. [Archive verification](release-provenance.md) was a separate operation.

## Post-merge validation of PR 3

This entry records the Windows run on 2026-12-15 after [PR #3](https://github.com/miguelbraga/the-gathering-bell/pull/3) merged into `main` at `b5eb18dd1b47d7cdefd2b525f832dc35a9fefee5`. A3.7 documented these results without rerunning the suites. The shared launcher replaced the temporary adapter described in the earlier Windows entry. See [current instructions](../TESTING.md).

The Windows environment used Git 2.56.1.windows.2, CPython 3.12.10 in a virtual environment with `-X utf8 -B` and assertions enabled, Babel 2.18.0, Playwright 1.66.0, greenlet 3.5.6, Chromium Headless Shell 160.0.8195.19 (build 1259), Local PHP CLI 8.2.29 with OpenSSL 3.0.15 loaded per invocation, and Node.js 24.24.0.

| Category | Passed |
|---|---:|
| Infrastructure unit tests (separate unittest run) | 57/57 |
| Product regressions (66 PHP, 4 uninstall, 4 translations, 19 browser, 55 responsive list, 25 spacing) | 173/173 |
| Product syntax checks (6 PHP, 4 JavaScript) | 10/10 |
| Product subtotal (regressions plus syntax) | 183/183 |
| Combined total (infrastructure plus product subtotal) | 240/240 |

The unit tests exited 0. The product runner used `--profile reference --require-clean` and wrote a temporary JSON report outside the checkout. Its overall exit code was 0. No checks failed, were skipped, were interrupted or remained unverified. The eight suite results, timings, summary and exit code agreed between the console and JSON. The index and working tree were clean before and after validation.

The installable Git tree remained `25559f3659714e5fca30084717b311857b01d4e1`. Independent comparisons before integration, after synchronization and after validation found identical paths and physical SHA-256 hashes for all 61 files. The runner also reported no additions, removals or modifications.

The three browser suites requested Chromium sandboxing and verified launch arguments via CDP. OS confinement was not independently audited. DNS restrictions do not demonstrate complete network isolation. These local simulations did not exercise a live WordPress installation. Full Linux and macOS validation remains outstanding.

## Post-merge validation of PR 5

On 2026-12-16, [PR #5](https://github.com/miguelbraga/the-gathering-bell/pull/5) integrated the supervisor hardening and POSIX ordering fix (`b5fdaaa6f17e751eff9baafe6238a0bf5c933ff2`) and the test portability fix (`01c2022a6c75d0adcc24bd3fb8cef766b3a34e48`). The Windows run tested merge commit `90d72fb83b8b217ee3683c93382a8cb3024c2da5` on `main`, using the Windows reference toolchain listed above.

| Windows post-merge category | Passed |
|---|---:|
| Infrastructure unit tests (26.769 seconds) | 67/67 |
| Product regressions | 173/173 |
| Product syntax checks | 10/10 |
| Product subtotal (46.234 seconds) | 183/183 |
| Combined total | 250/250 |

Both runs exited 0. The product runner used `--profile reference --require-clean`. All 19 suite commands exited 0, the console and external temporary JSON report agreed, and Git was clean before and after. The 61 installable paths and physical SHA-256 hashes matched the pre-merge inventory. The installable tree remained `25559f3659714e5fca30084717b311857b01d4e1`.

### Independent Linux evidence

The maintainer reported three real supervisor scenarios on Linux 6.18.64 with CPython 3.12.16: normal exit, timeout and `SIGINT`. The checks confirmed that an independent process was preserved. The reviewer ran the standalone scenarios from a partial copy of files taken from commit `b5fdaaa6f17e751eff9baafe6238a0bf5c933ff2` and verified their Git object IDs. The blob for `tools/process_control.py` was `811f227f154ae759bc833eed0a037cb540092273`.

The independent unit run used the A4.0.3 correction reviewed at `01c2022a6c75d0adcc24bd3fb8cef766b3a34e48` on Linux 6.18.64 with CPython 3.12.16. It passed 67/67 tests in 16.194 seconds with zero failures or errors. The three real supervisor scenarios are separate from that unit count. The 183-check product suite remains unvalidated as a whole on Linux and macOS. Cleanup of separate descendant groups and abrupt supervisor termination remain open. A4.0.4 records this evidence without rerunning the suites.

## 1.0.1 credential paths on Linux

The [directed GitHub Actions run](https://github.com/miguelbraga/the-gathering-bell/actions/runs/50281744982) tested candidate commit `28e5293429f5593e971fe6915a6d52580ad1f70d` (installable tree `4fbd37fe1d039f24e0fd653f3f780a336f38ea51`) on `ubuntu-24.04` with PHP CLI 8.3.6 and OpenSSL. The temporary workflow commit was `b278e4493fe1d4a66e40d6ce9ce8ba2dafa86095`. All 52 cases and 235 assertions passed without skips, using fictitious data. The cases covered private and public symlink targets, aliases of public directories, and a previously accepted symlink retargeted to a public location.

Native Windows symlink cases remain unverified because the reference Windows environment lacked the privilege to create them. The Linux result covers the tested runner filesystem and PHP version. The suite did not authenticate to Google or exercise a live calendar.

## 1.0.1 live Google Calendar smoke test

The exact candidate ZIP (SHA-256 `48496a9c8eda517760fa4820e707ca6f69e4eba1f505bc08a3570a1dd703daeb`) was exercised in disposable WordPress 7.2 with PHP 8.2.29 and MySQL 8.4. The Windows native CA test helper was used with TLS verification enabled. Outbound WordPress requests were restricted to Google OAuth and the events endpoint of the authorized test calendar.

One OAuth exchange and twelve Calendar API page requests returned HTTP 200. Two manual synchronizations succeeded. The first populated an empty cache and the second advanced its snapshot timestamp. All 1,354 eligible events were represented in the cache and observed through the public REST events route. A preceding attempt encountered a provider request timeout during refresh. Google returned no item explicitly marked private in the successful run, so the harness exited 1 and live private-event exclusion remains unverified. No credentials, calendar identifiers or event content are included in this record.

The follow-up run after adding the private test fixture exited 0 in the same disposable environment. Google returned one distinct event marked private. That event was absent from the publication snapshot, and the public REST responses checked contained none of its projected identifiers. All 1,354 eligible events were observed through the public REST route. Both manual synchronizations succeeded, the second advanced the snapshot timestamp, and the ZIP digest matched before and after the run. The record contains counts only.

The maintainer approved final technical acceptance of the 1.0.1 candidate after the directed Linux and live Google checks recorded above.
