# MC8.7.6 — Final audit and technical closure

**MC8 is technically closed by maintainer decision** within the assessed scope, with the agreed Divi and accessibility qualifications. No unresolved P0 or P1 was identified in the evaluated paths. Publication remains blocked.

The read-only audit started at 46d7411 on codex/mc8-ux-accessibility with a clean checkout. The unpublished 1.1.0 R1 ZIP, `the-gathering-bell-1.1.0-mc8.7.2.4-r1-unpublished.zip`, matched all 67 installable paths after LF normalization of text. Size 397631 bytes. SHA-256 `3f57e47a8e32822787ef225dff1c3e74031e779f9cae08ff8f443b34c6a3fb46`. Git tree `e1c4164150cbf699ed2b09e7bebbd88c7c20ec9a`. No tests were repeated.

## Objective traceability

| Objective | Evidence and extent |
| --- | --- |
| MC8.1–2 short, simultaneous and dense events | The [audit](mc8-ux-audit.md) reproduced the P0 collisions. The [calendar review](mc8-calendar.md) checked geometry, overflow and the period list in 190 scenarios. The maintainer accepted the dense weekly and daily visual retest. |
| MC8.3 lists and alternatives | [Lists](mc8-lists.md) checked individual rows, ordering, limits, source text and no-JS access. PTISP confirmed all three alternatives and recovery. |
| MC8.4–5 administration | [Diagnostics](mc8-diagnostics.md) and [settings](mc8-settings.md) cover status, scoped actions, forms, generator and integration guidance. The maintainer exercised 14 calendars, ten eligible sources and clipboard copying. |
| Integration and assets | The recommended Divi Text path worked with four instances and no extra CSS or JavaScript. The Code failure preceded JavaScript. Callback execution versus HTML processing remains unresolved. |
| MC8.6 accessibility | The [automated matrix](mc8-accessibility.md) covers 18 palettes across four views, sampled text contrast, focus, names, targets and CSS enlargement. Manual checks had narrower coverage. |
| Public contracts | [D03 and D05](../DECISIONS.md), Local and PTISP evidence support selection, legacy REST projection, independent federation consent, cache expiry and recovery. The global response omits source identity unless requested. |

## MC8.7 results

| Stage | Result | Provenance |
| --- | --- | --- |
| [7.1](mc8-candidate.md) | PASS | Automated regression on the original candidate. [R1](mc8-plugin-check.md) subsequently passed targeted checks after four PHP files changed. |
| [7.2](mc8-local.md) | PASS with qualifications | Maintainer confirmed Local WordPress 6.4 and PHP 8.2.29. Plugin Check 2.2.0 went from eight errors and seven warnings to zero of each in available checks. Runtime unavailable. |
| [7.3](mc8-ptisp.md) | PASS within functional scope | Maintainer confirmed WordPress 6.4.15, PHP 8.4.29, ten authorized sources, 5000 events, synchronization, REST and federation. |
| [7.4](mc8-visual-divi.md) | PASS with accepted P2 | Maintainer confirmed visual sample and Divi 4.27.9. Builder remains 14/15 with Code calendar FAIL. Text is recommended. Eight local previews were examined previously. |
| [7.5](mc8-manual-accessibility.md) | PASS under option B | Maintainer confirmed 74/74 evaluated criteria including public and admin keyboard, Chrome zoom at 200% and 400% and Pixel 9a touch. No local captures were available. NVDA and additional contrast and focus checks were deferred. |

The manual sample does not cover every palette or Divi version. No WCAG 2.2 AA conformance or screen reader compatibility claim follows. Earlier records describe their own checkpoints. The MC7 density hold was addressed by the MC8.7.4 retest. The earlier Local inventory and pending Plugin Check statements were superseded by R1. Option B supersedes the original reader requirement for this review. The [plan](../docs/pt_PT/plano-mc8.md) and [TESTING](../TESTING.md) also call for a current supported WordPress/PHP combination. Both earlier R1 sites used WordPress 6.4. The supplementary run below addresses that gap.

## Maintainer decisions after the audit

The maintainer accepted resolution of UAT-003, UAT-004 and UAT-006 within the evidence presented. The Divi 4.27.9 Code limitation remains accepted subject to public documentation before distribution. Option B and the deferred accessibility work stand. The maintainer subsequently approved definitive technical closure of MC8 with all documented qualifications. This includes the supplementary CLI evidence without additional HTTP transport, automatic cron or browser validation on that combination. Integration, distribution and publication remain unauthorized.

The maintainer formally assigned UAT-005 to the omitted federation endpoint in Integration. No link to the original historical occurrence could be established. This is a non-blocking P2 deferred until after 1.1.0. [Integration::page](../the-gathering-bell/includes/class-integration.php#L210) lists only info, upcoming and events in the public v1 namespace. [RestApi::export](../the-gathering-bell/includes/class-rest-api.php#L171) already implements the read-only export.

Acceptance requires an escaped, usable link generated with rest_url() for GET /wp-json/the-gathering-bell/federation/v1/events and English and pt_PT instructions. Explain required start and end dates in YYYY-MM-DD, exclusive end and a maximum of 93 days. Optional sources or fontes accepts comma-separated opaque IDs, up to 50, with only one alias per request. include_source=1 is accepted but identity is already included. The public feed is restricted to active, published calendars in the public view with explicit federation consent. Verify the link and parameters in both languages, an authorized selection and HTTP 404 for an excluded selection. Preserve the existing public scope and export contract.

## Supplementary compatibility check

**PASS — directed integration on R1.** The [WordPress release archive](https://wordpress.org/download/releases/) identifies 7.2 as the maintained series. The [Windows PHP archive](https://www.php.net/downloads.php?os=windows&version=8.4) supplied PHP 8.4.29 NTS x64. The existing Local site still used WordPress 6.4 with PHP 8.2.29 CLI available. A disposable installation used official WordPress checksums, the published PHP SHA-256 and the unchanged R1 ZIP above. WordPress reported 7.2, PHP 8.4.29 and MySQL 8.4.0 at installation.

Five separate CLI processes used real WordPress and a temporary loopback database. WordPress HTTP filters supplied synthetic responses with a temporary test key. External HTTP was blocked. The checks passed for installation, activation, scheduling, reloading, catalog migration, saving two sources with action nonces, aggregate selection, manual synchronization and exclusion of private events. Settings, Diagnostics, Shortcodes, Appearance and Integration rendered headings. Anonymous REST dispatch passed global and filtered events, upcoming, info and authorized federation, with HTTP 404 for the excluded source. All three shortcodes produced the expected markup in dynamic and server modes. Footer output included FullCalendar, calendar.js and frontend.js. Deactivation removed the schedule and reactivation retained the catalog.

The sandbox initially prevented PHP is_readable checks, causing a core manifest notice and a plugin header rejection. Outside the sandbox the files were readable. A separate harness omission of the WordPress admin bootstrap caused submit_button to be undefined. Loading wp-admin/includes/admin.php resolved it. The final run completed without errors. The isolated files and database were removed. No existing site or plugin code was modified.

This covers PHP integration, REST dispatch and generated markup. It does not establish HTTP transport, live provider behavior, cron execution, visual browser behavior or Plugin Check runtime coverage on 7.2. Earlier Local and PTISP evidence retains its own scope.

## Outstanding decisions and gates

| Issue and state | Evidence and residual risk | Completion and timing | Gate |
| --- | --- | --- | --- |
| Backup restoration untested | Backup preparation passed. Recoverability remains unknown. | Restore files and database together on an isolated copy and verify settings, access and IDs before rollback. | Distribution prerequisite |
| PTISP rollback pending | Theme reinstatement leaves plugin recovery unproven. | Follow [MC7 §6](../docs/pt_PT/aceitacao-mc7.md) with a coherent singular backup or validated conversion. Verify cache, IDs and configuration before distribution. | Separate distribution blocker |
| Windows symlink and realpath incomplete | Error 1314 prevented link and cache cases. Path alias handling remains uncertain. | Run omitted fixtures on an authorized Windows host and record results before release review. | Maintainer disposition required if unavailable. Any security failure blocks distribution. |
| UAT-005 assigned | Missing endpoint guidance. Historical correspondence unknown. | Apply the criteria above after 1.1.0. | P2, non-blocking |
| MC8 CI profile pending | Frozen contracts target earlier trees. New tests lack a pinned gate. | Before main integration, authorize and verify an independent profile with exact paths, counts and MC8 checks. Preserve historical checks. | Main integration gate, separate from MC8 |
| Plugin Check runtime unavailable | Static checks passed. Runtime coverage remains unknown. | Check availability on the final package, record results or obtain explicit disposition before distribution. | Review required. Unavailable checks have no PASS. |
| Divi public guidance pending | P2 accepted. Code users can lose the calendar. | Document Text and the 4.27.9 limitation in public guidance before distribution. Verify any changed package separately. | Distribution blocker |
| Accessibility deferred | Option B leaves speech, semantic reading, non-text contrast and focus occlusion uncertain. | Apply [roadmap criteria](../ROADMAP.md) after 1.1.0. | Non-blocking under approved scope |
| MC7 historical profile | Capacity and resilience passed with qualifications. R1 functional counts establish no new resource measurements. | Retain [MC7 bounds](mc7-host-c.md). Reassess upon material workload or architecture change. | No new capacity gate for unchanged profile |
| Current supported combination verified | WordPress 7.2 and PHP 8.4.29 passed directed R1 integration. | Retain the scope above and repeat affected checks on changes. | Compatibility gap addressed |
| UAT-003, 004 and 006 accepted | Diagnostics, terminology and no-JS retests passed. UAT-001 and 002 remain closed. | Maintainer accepted the resolutions. | No outstanding UAT decision |
| Final distribution checks pending | R1 is unpublished. Public documentation changes may alter the tree. | Follow [release procedure](../RELEASING.md) for readme validation, package comparison, Plugin Check, affected retests and approval. | Distribution blocked |

## Proposed sequence

1. Technical acceptance recorded for the R1 identity above.
2. Prepare the authorized CI profile. Obtain separate authorization to prove restoration and PTISP rollback and resolve remaining checks.
3. Prepare public integration guidance, verify the exact distribution and repeat affected checks. Seek explicit distribution authorization separately.
