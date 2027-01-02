# MC8.7.1 — Unpublished 1.1.0 candidate

The maintainer provisionally accepted MC8.6. The baseline was 1d75d9bfbe338b9a104f786f074163f249af8798 on codex/mc8-ux-accessibility with an empty index. Git reported 15 modified files and two new ones, one more modification than the handoff count. The reviewed 17 files form commit 6fccce3407e08c03d151c56546e7cb5956710534. The [accessibility record](mc8-accessibility.md) retains the limitations. The [Portuguese procedure](../docs/pt_PT/aceitacao-mc8.md) covers the outstanding operator work.

## Subsequent acceptance

On 30 December 2026 the maintainer confirmed the original ZIP at 21:58:03 UTC and accepted the available checks on the [corrected R1 candidate](mc8-plugin-check.md). The identity below belongs to MC8.7.1. The original archive is preserved. The Local installation now matches R1.

## Identity and provenance

| Item | Value |
| --- | --- |
| MC7 baseline | 47dc4b1, tree f7827f80f9bc5e8d75380589d48a8369a394edc6 |
| MC8.6 commit plugin tree | a143be91f0202e940ac91aa4f1df440bd2e3ee6f |
| Candidate plugin tree | c05a211b7eceb3886c6648748a7d5bbeaca178ae |
| Archive | dist/the-gathering-bell-1.1.0-mc8.7.1-unpublished.zip |
| Size | 397391 bytes, 67 files |
| SHA-256 | 41192a7c2aaf05fe953e99d6c4e33dde128c6d3beab3680aac0fbc4e8f134442 |

Three documentation changes explain the difference between the two MC8 trees. The Portuguese readme still identified 1.0.1 and described multiple calendars as out of scope. The English changelog lacked the presentation changes. The third-party notice header still identified 1.0.0. The corrections retain the original license notices and audit baseline. The MC8.7.1 tree was subsequently committed in fa7876f.

A temporary staging directory contained the exact tracked inventory, with text normalized to LF and the MO binary preserved. The unchanged tools/package.py produced the archive. The verification reconstructed the committed tree from Git blob identities and compared all candidate bytes, paths and tree identity against the extracted ZIP entries. ZIP integrity and the independent PowerShell hash passed. Preserve this exact archive because timestamps can vary on rebuild.

All 32 vendor hashes matched the shipped manifest. The vendor files and original licenses are unchanged. The main header and readmes identify 1.1.0, GPL-2.0-or-later, WordPress 6.4 and PHP 8.2. The inventory excludes development files, test data and instrumentation. Targeted searches found no credential material, private paths or test records. Translation template addresses and example paths are placeholders. This is a local review, not a comprehensive privacy or licensing audit.

## Scope of the review

The [audit](mc8-ux-audit.md), [calendar](mc8-calendar.md), [lists](mc8-lists.md), [diagnostics](mc8-diagnostics.md), [settings](mc8-settings.md) and [accessibility](mc8-accessibility.md) records describe the changes. Since MC7, 15 plugin paths changed in the committed tree, including the new administrative stylesheet. The REST, source selection, catalog, publication authority and uninstall implementations are byte-identical to MC7. The main entry point changes are in rendering, admin presentation, assets and redirect context. The catalog forms retain capability, nonce and revision checks. The integration changes cover list markup, loading states and instructions. The expiry change restores focus after cleanup.

The public shortcode identifiers, aliases, defaults, source scope, REST and federation contracts remain in place. The scheduling, provider budgets, lock, revocation and invalidation mechanisms are unchanged. Limits remain 10 sources and 20 provider requests per run, 5000 aggregate events and 2 MiB of multi-source authority data. No dependency was added.

The [MC7 hosting record](mc7-host-c.md) remains evidence for its original profile and qualifications. Changed markup, styles, keyboard behavior and client-side rendering require fresh visual and integration checks. The old HTML counts do not establish row identity on this build. The new period list can affect browser rendering costs. No new hosting capacity or WordPress integration claim is made. The rollback requirement remains separate.

UAT-001 and UAT-002 closed by [manual retest](mc7-r2.md). UAT-003 and UAT-004 received provisional acceptance in MC8.4. UAT-006 received provisional acceptance in MC8.3. UAT-005 remains unidentified. The earlier MC7 records retain their historical status.

## Consolidated local results

The directed run used PHP 8.2.29 with OpenSSL, managed Chromium, isolated WordPress and Google fixtures, and WordPress 6.4 styles. The matrix below reports actual executions. No capacity campaign, live site update or permanent CI change was performed.

| Entry points | Result |
| --- | --- |
| Plugin syntax | PASS 11 PHP and 4 JavaScript files |
| regression.php, mc3.php, uat-administration.php | PASS 305, 27 and 243 checks respectively. The last includes 205 MC4–MC7 and 38 UAT checks. |
| uninstall.php | PASS normal, purge, locked and multisite |
| translations.py | PASS 4 checks including PO/MO equivalence, POMO offsets and eight JSON files |
| browser.py, mobile_list.py, list_spacing.py | PASS 19, 55 and 25 checks |
| mc5_browser.py, mc6_browser.py | PASS 5 and 6 scenarios |
| mc8_browser.py | PASS 190 scenarios including dense geometry and hidden events |
| mc8_lists_browser.py with mc8_lists.php | PASS 14 data cases, HTML alternatives, scripts disabled, failures and independent instances |
| mc8_admin.php, mc8_settings.php | PASS 160 and 159 checks |
| mc8_admin_browser.py, mc8_settings_browser.py | PASS one, three and ten sources, keyboard, copy, validation, pt_PT and English |
| mc8_accessibility.py | PASS 72 view and palette combinations, sampled minimum contrast 4.62:1, keyboard, spacing and recovery |

No functional regression was observed in the tested paths. Local tgb-compatibility-test still has WordPress 6.4 and the 66 MC7 files, matching the corrected tree after line-ending normalization. Plugin Check 2.2.0 is present there. No separate runnable WordPress instance for this candidate was identified. Plugin Check is pending in MC8.7.2. Its previous findings are historical.

## Validation contract gap

The permanent contract targets 1.0.1. tools/ci-development.json and tools/run-development.py pin the 66-file MC7 tree and do not enumerate MC8. The direct run above is not a pass of either frozen profile. A separate authorized development profile should pin the accepted tree and 67 paths, retain the existing checks and add the MC8 PHP and browser entry points. Run mc8_lists.php through its browser consumer. Pass TGB_MC8_PHP and a verified WordPress CSS root in TGB_MC8_WP. Require the exact case totals, successful completion and clean Git state before and after. Keep historical contracts and workflows independent.
