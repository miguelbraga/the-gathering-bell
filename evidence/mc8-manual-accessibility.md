# MC8.7.5.8 — Manual accessibility

**PASS within the simplified scope approved by the maintainer (option B).** The maintainer confirmed 74/74 evaluated criteria. This total excludes deferred checks and does not establish WCAG 2.2 AA conformance, certification or screen reader compatibility.

The maintainer used the isolated PTISP site with WordPress 6.4.15, PHP 8.4.29, Twenty Twenty-Four, Chrome, Classic with its default palette, ten authorized synthetic calendars and 5000 events in valid caches. Codex verified the [R1 identity](mc8-plugin-check.md) locally without repeating tests. The evidence folder contained only MC8.7.4 screenshots. No MC8.7.5 image was found or examined.

| Step | Maintainer result |
| --- | --- |
| MC8.7.5.1 Preparation | PASS 11/11 |
| MC8.7.5.2 Public keyboard | PASS 20/20 |
| MC8.7.5.3 Admin keyboard | PASS 23/23 |
| MC8.7.5.4 NVDA | Incomplete, deferred |
| MC8.7.5.5 Simplified browser zoom | PASS 10/10 |
| MC8.7.5.6 Additional manual contrast and focus review | Unperformed, deferred |
| MC8.7.5.7 Physical touch | PASS 10/10 |

## Maintainer observations

Public keyboard checks covered Tab and Shift+Tab, focus order and visibility, calendar controls and all four views, additional-event controls and the expandable period list. Dialogs opened and closed with focus containment and return. Agenda, upcoming events and HTML alternatives were accessible without keyboard traps.

With JavaScript disabled, static events in the embedded alternative did not receive individual Tab stops. The maintainer described a screenshot showing date, time, title, source and location. The clarified criterion and retest were accepted. Informational items need no individual focus and an independent link is unnecessary when the page already provides the content. Semantic reading with assistive technology remains unverified.

Administration covered diagnostics, expandable reports, settings, forms, source selection, generator, actual clipboard copying and integration. This was a keyboard review without repeating synchronization or settings writes.

Chrome browser zoom covered public and administrative interfaces at 200% and 400% and return to 100%. This differs from CSS enlargement and gives partial evidence for 1.4.4 and 1.4.10. On a Google Pixel 9a with Chrome for Android, navigation, view selection, additional events, period disclosure, opening and closing details, list readability, scrolling, portrait and landscape changes and recovery passed. Other devices, iOS and Safari remain outside this result.

## Evidence boundaries

Difficulty operating NVDA 2026.3.3 build 2026.3.3.58941 prompted option B. This establishes no plugin defect. The [post-1.1.0 roadmap](../ROADMAP.md) covers deferred speech, contrast and focus checks. The [MC8.6 matrix](mc8-accessibility.md) retains automated evidence for text contrast, target dimensions, responsive behavior, CSS enlargement, accessible names, ARIA states, HTML alternatives and focus management.

MC8.7.6 remains pending. Publication is blocked. Full backup restoration, PTISP rollback, Windows symlink and realpath cases, UAT-005 identification, the MC8 CI profile and public documentation of the [Divi Code limitation](mc8-visual-divi.md) remain outstanding. Plugin Check runtime checks were unavailable. [MC7 capacity and resilience](mc7-host-c.md) retains its original scope.
