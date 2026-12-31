# MC8.7.4.9 — Visual and Divi acceptance

**MC8.7.4 closed with PASS and an accepted integration limitation.** The maintainer supplied and accepted the results below for the isolated PTISP installation. Codex reviewed the local images and verified the R1 identity without repeating tests or accessing the host. Production was untouched.

The [R1 candidate](mc8-plugin-check.md) ran on WordPress 6.4.15 and PHP 8.4.29 with Twenty Twenty-Four and Divi 4.27.9. Of 14 configured calendars, ten synthetic calendars were active and authorized, with 5000 events in valid caches. The [PTISP functional record](mc8-ptisp.md) covers the preceding stage.

## Maintainer results

| MC8.7.4 step | Result | Scope |
| --- | --- | --- |
| 1-A | PASS 9/9 | Preparation |
| 1-B | Approved | PTISP selected for Divi |
| 2 | PASS 20/20 | Month, week, day and list |
| 3 | PASS 20/20 | Short and simultaneous events, dense views, additional-event controls, expandable period list and details enabled and disabled |
| 4 | PASS 20/20 | Responsive layout at 1280, 768, 390 and 320 px as applicable, orientation change and recovery |
| 5 | PASS 20/20 | Agenda, upcoming events and HTML alternatives |
| 6 | PASS 20/20 | Five themes and sampled palettes, particularly Monarch and Pulse |
| 7 | PASS 24/24 | Administration with 14 calendars, ten-source shortcode selection and actual clipboard use |
| 8.1-A | PASS 8/8 | Divi preparation |
| 8.1-B | PASS 15/15 | Activation |
| 8.2 | PASS with accepted limitation, 14/15 | Builder integration. The original Code module FAIL stands. |
| 8.3 | PASS 20/20 | Visual and functional checks |
| 8.4 | PASS 20/20 | Responsiveness and coexistence |
| 8.5 | PASS 15/15 | Environment reinstatement |

The manual palette sample is distinct from the [18 automated combinations](mc8-accessibility.md). The shared label “Lista” for the period disclosure and list view is a non-blocking UX improvement opportunity. No change was made.

The recommended Text module supported four independent instances on one page, two calendars, an agenda and an upcoming list. Navigation, details, HTML alternatives, column rearrangement and recovery after resizing passed without additional CSS or JavaScript.

## Code module limitation

The maintainer's 8.2-R1 trials established the following.

- A — Replacing Code with Text restored the second calendar and both worked.
- B — A single calendar in Code disappeared without literal shortcode text.
- C — The native caption shortcode worked in both modules.
- D — Calendar failed in Code. Agenda and Upcoming passed.

R2 inspected the plugin statically without changes. Divi 4.27.9 source was unavailable. R3.1 compared the original HTML responses.

| Element | Text | Code |
| --- | --- | --- |
| gathering-bell-calendar | Present | Absent |
| gathering-bell-calendar-mount | Present | Absent |
| gathering-bell-calendar-data | Present | Absent |
| gathering-bell-calendar-fallback | Present | Absent |
| application/json block | Present | Absent |

The failure precedes JavaScript initialization. Callback execution and subsequent HTML processing remain unresolved possibilities. Responsibility cannot be assigned exclusively to either product. R3.2 detailed DOM and asset comparison was waived by technical decision. In R4 the maintainer accepted this non-blocking P2 limitation and retained R1 unchanged. Recommend Text as the generator already does. Document the limitation in public integration guidance before distribution. The result applies to Divi 4.27.9 only.

## Images reviewed locally

Codex viewed reduced previews of all eight available screenshots. The four view files were `- MC8.7.4.2-week.png`, `MC8.7.4.2-day.png`, `MC8.7.4.2-list.png` and `MC8.7.4.2-month.png`. The week image shows an empty grid. The other four were `MC8.7.4.3-day-dense.png`, `MC8.7.4.3-details-disabled.png`, `MC8.7.4.3-period-list.png` and `MC8.7.4.3-week-dense.png`. These show populated grids, an additional-event panel and a list. The previews establish layout only. Interaction, option states and Divi results rely on the maintainer's report.

## Reinstatement and outstanding work

The maintainer confirmed Twenty Twenty-Four active again, Divi installed and inactive, temporary integration and diagnostic pages in draft, R1 active and unchanged, 14 calendars with ten active and authorized, 5000 cached events, working automatic synchronization and all three reference shortcodes functioning. No visible PHP errors or plugin-attributable JavaScript errors were reported.

Theme reinstatement leaves backup restoration and PTISP plugin rollback untested. The [MC7 capacity and resilience evidence](mc7-host-c.md) retains its original scope. Windows symlink and realpath cases, UAT-005 identification, the MC8 CI profile and public integration guidance remain pending. [Plugin Check](mc8-plugin-check.md) runtime checks were unavailable. MC8.7.5 still requires a screen reader, keyboard, real zoom, contrast, focus and physical touch review. MC8.7.6 final acceptance remains pending. No comprehensive WCAG or universal Divi compatibility claim is made. Publication remains blocked.
