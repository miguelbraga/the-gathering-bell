# MC8.4 — Catalog diagnostics and operational management

The maintainer provisionally accepted MC8.4, UAT-003 and UAT-004 after reviewing four administrative captures. The layout, action placement, disclosures and recovered indicators were accepted. Visual identification of problems and live WordPress validation remain qualifications. [MC8.3](mc8-lists.md) and UAT-006 were provisionally accepted in ccf1e97. The 1.1.0 release hold and MC8.7 final review remain in force. The [audit](mc8-ux-audit.md) and [plan](../docs/pt_PT/plano-mc8.md) define the scope.

## Operational changes

The catalog shows global synchronization before the reports. Cache clearing remains a separate secondary action with an explanation of its effects. The individual controls have source-specific accessible names. POST, capability checks, nonce actions, revisions, locks and invalidation still use the existing handlers. The source returned after an individual action is a validated opaque catalog key used only to reopen the matching disclosure. A request notice remains distinct from the actual outcome. No persistent preference is stored.

The summary counts all configured calendars, active calendars and the subset active and authorized for publication. The last group is the denominator for valid caches. Events count only valid snapshots across that group, including valid empty caches. These are operational counts across the catalog, independent of the selected public view. A problem is an eligible source without a valid cache or with a failed last attempt. The latest attempt and latest success are maxima across recorded sources, potentially different calendars. The lock reports the lease state. Automatic WP-Cron describes configuration and remains request-dependent.

Each report starts collapsed on an ordinary visit. The name, cache state, attempt result and count remain visible. Inactive and unauthorized sources are distinguished. A failed attempt can coexist with a valid snapshot. A missing snapshot has no event count. Expiry is derived from a retained snapshot timestamp. A revoked snapshot does not inherit a future expiry from historical success. After diagnostics are cleared, there is no recorded attempt and the interface cannot establish the previous history. Known access denials and shared identity failures give specific checks. Unclassified errors never expose provider messages.

Catalog management retains the existing edit and removal forms. Summaries now expose activity, local and federation permissions and the hexadecimal color with its swatch. A permission flag describes consent, while actual publication also depends on activity and administrative selection. Removal retains explicit confirmation. No changes to the generator or integration settings were made.

## UAT-003 and UAT-004

Compared the published tree fba9e83e9b1239ad03fdfcdbf677d0d21a980782 with the MC8.3 base and the current implementation.

| Indicator | Published singular view | MC8.3 catalog | MC8.4 catalog |
|---|---|---|---|
| Next scheduled task, actual interval, automatic WP-Cron, on-demand refresh | Present | Absent | Restored globally, with configured interval separate from scheduler data |
| Cache age and last attempt duration | Present | Absent | Per source when available |
| Token time validity, timezone and OpenSSL | Present | Absent | Restored globally, without token contents |
| Credential configuration | Path configured | Shared availability | Shared availability retained, without private paths |
| Calendar ID configured | Single yes/no value | Catalog identity | Validated catalog and configured count replace the singular flag |
| Lock, result, attempt, success, origin and count | Singular | Global lock and source results | Preserved with aggregate summary and visible source states |
| Cache validity and expiry | Singular cache status | Per source | Preserved with explicit distinction between expiry, failure and empty success |

The singular diagnostics keep their original path. UAT-003 is addressed in the catalog. UAT-004 replaces the experimental wording with “Synchronization and publication limits” and “Limites de sincronização e publicação”. Ten sources and 20 Calendar API requests apply per run. The aggregate publication ceiling is 5,000 events. The 2 MiB limit concerns stored multi-source authority data. Both issues remain provisionally accepted.

## Verification

Run the [PHP fixture](../tests/mc8_admin.php) with PHP 8.2+ and OpenSSL. Run the [browser fixture](../tests/mc8_admin_browser.py) with the managed Chromium configuration in [TESTING.md](../TESTING.md). TGB_MC8_PHP optionally supplies a JSON array of PHP executable and arguments. TGB_MC8_WP points to a local WordPress root for the three core admin stylesheets. TGB_MC8_VISUALS points to a new directory outside the checkout for four full-page captures.

PHP 8.2.29 passed 160 directed checks, including permission, read-only rendering, redaction, scheduled and disabled cron, missing task, empty catalog, configuration errors, stale or busy operations, source context and access failures. The administrative regression entry point passed 38 UAT and 205 combined MC4–MC7 checks. MC3 passed 27 and singular regression passed 305. PHP lint and the four translation checks passed. The pt_PT MO file was compiled using the repository compiler with the WordPress 6.4 POMO correction.

The managed Chromium 160.0.8195.19 tests used synthetic PHP output, WordPress 6.4 CSS and the compiled translations. The local Apache endpoint was unavailable. No live WordPress page or provider was exercised. The normal ten-source fixture had ten valid caches and nine events, including an empty valid source. The degraded fixture had ten configured, nine active, eight eligible, five valid, five with problems and four cached events. It included access denial, temporary failure, quota, expiration, an unsynchronized source, inactivity and withheld publication.

Keyboard tests covered one, three and ten sources. They verified focus indication, disclosure, action order, return context, and access to the tenth edit form. The third report with denied access took four Tab presses and Enter from the start, opening one report. This scripted task does not measure human completion time. The visible summaries already identify the problem, so bulk expansion remains deferred. No filters, floating controls or new UI library were introduced. English and pt_PT layouts passed the 320 px and 200% zoom checks. Final review should cover actual WordPress notices, screen readers and human task efficiency. No accessibility conformance claim is made.
