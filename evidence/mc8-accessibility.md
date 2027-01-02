# MC8.6 — Accessibility review

The maintainer provisionally accepted MC8.6 after reviewing the technical results. All qualifications and unverified criteria below remain open for MC8.7. Publication remains blocked.

The maintainer provisionally accepted MC8.5 in 1d75d9bfbe338b9a104f786f074163f249af8798. This review uses [WCAG 2.2](https://www.w3.org/TR/WCAG22/) AA as a reference. PASS and FAIL describe specific observations. N/A denotes an inapplicable condition. NV means unverified. These results do not establish conformance.

## Scope and method

PHP 8.2.29 fixtures use synthetic events, in-memory options, simulated WordPress functions and simulated provider or REST responses. Chromium 160.0.8195.19 used the managed launcher, shipped FullCalendar, the WordPress 6.4 admin styles from Local and the pt_PT language catalogues. The installed calendar script differed from the working copy. The installation was left intact. No active screen reader was found.

Run tests/mc8_accessibility.py with TGB_MC8_PHP set to the JSON array of PHP executable and arguments, and TGB_MC8_WP set to the WordPress root for CSS. The probe resolves computed colors into sRGB via canvas, composites solid ancestor backgrounds over white, accounts for foreground alpha and opacity, and computes relative luminance ratios. It samples visible text nodes, excluding disabled controls. It does not measure image backgrounds, gradients, icons, overlap between layers or all interaction states.

Each of the 18 combinations was loaded in four views with equal titles, repeated light and dark source colors, a five-minute event, overlapping intervals, a day-long event and long strings. The fixture uses the black text selected by Display::text_color for the default event background. The browser probes inspect layout, role and accessible name, not speech. CSS zoom, CSS font enlargement and viewport reduction are separate experiments. Browser zoom and physical touch remain NV.

## Findings and changes

| Priority | Before | Change and after |
| --- | --- | --- |
| P1 | Pulse green list date 2.22:1, Breezy emerald 3.77:1, Monarch adjacent-month number 1.86:1. | Scoped palette variables improve date contrast and preserve the event colors. Across 72 cases the minimum sampled text ratio was 4.62:1. |
| P1 | Three consecutive five-minute targets measured 7.33 px high. The middle target had two neighbours intersecting its 24 px spacing circle. | The period list now uses native title buttons when details are enabled. The same dialog opens and returns focus to the title. Titles carry time and source in their accessible names. The compact markers retain their duration. With details disabled the list remains plain text. |
| P1 | At 320 px with text spacing the public view selector pushed the document to 351 px. With a 26 px font, the global submit input pushed it to 348 px. | Bound the selector and used a wrapping native button with WordPress classes. Both tests now fit 320 px. |
| P1 | Both Appearance checkboxes had the same accessible name. Invalid settings gave no correction hints. | Distinct associated labels, an alert and the allowed ranges. The pt_PT tree exposes both names and the warning. |
| P2 | The basic Portuguese fixture showed Hoje with an English hint because its translation stub omitted Go to today. The shipped catalogue already translates that hint. The monthly overflow control measured 15.19 px high and the weekly Classic control 19.69 px wide. | Match the visible translated Today label, increase monthly hit areas and override the skeleton minimum width. The sampled overflow controls reached 24 × 24 CSS px. |
| P2 | An empty generator selection and explicit selection of every source could be mistaken for equivalent settings. | Help now explains that omission follows the public scope. Explicit IDs remain fixed and must still be authorized. |
| P2 | The existing expiry focus selector excluded the period list. | The existing focus recovery includes the period list. The server calendar receives focus after removal. The dynamic retry path is preserved. |
| P3 | Bulk selection, clearing and easier inspection of long generated codes. | Deferred. No additional settings or bulk controls. |

Keyboard focus uses a light and dark outline on event, view and overflow controls, with a system highlight in forced colors. Reduced motion suppresses transitions and animations inside the mount. Asset suffixes invalidate changed scripts and styles. No vendor changes or new dependencies.

## Criteria matrix

| Criterion | Result | Evidence and limits |
| --- | --- | --- |
| 1.3.1, 1.4.1 relationships and color | PASS | Native lists, labelled groups, headings, report disclosures and textual source and failure labels. Equal source colors remained distinguishable by name. |
| 1.4.3 text contrast | FAIL → PASS | Solid text samples across 72 calendar layouts. Admin theme and other color combinations NV. |
| 1.4.4 text resize | PASS / NV | CSS enlargement of the period list, graphical list and settings. The earlier administrative CSS zoom tests and the separate text probes do not establish native zoom. |
| 1.4.10 reflow | FAIL → PASS | 320 px document and linear paths. The two-dimensional weekly grid scrolls locally at 672 px. The grid exception does not cover the surrounding controls. |
| 1.4.11 non-text contrast | NV | Focus outlines and forced colors inspected. Icon, component boundary and state contrast across themes not measured comprehensively. |
| 1.4.12 text spacing | PASS | Line height 1.5, letter spacing .12 em, word spacing .16 em and paragraph margins 2 em. Admin, linear views and selected list fixtures. |
| 1.4.13 hover or focus | N/A / NV | The tested popover is activated explicitly. Native title hints are browser-controlled. Other theme hover behavior NV. |
| 2.1.1 keyboard | PASS | Disclosure, navigation, view selection, overflow, details, retry, administrative actions and copy. No full WordPress shell. |
| 2.1.2 no keyboard trap | PASS | Nested Escape, focus return and Tab traversal in the tested flows. |
| 2.4.3 focus order | PASS | Period summary, navigation, selection and return to the opener. Expiry tested by invoking the actual cleanup routine. |
| 2.4.7 visible focus | PASS | Keyboard focus and computed outline checked, including forced colors. |
| 2.4.11 focus not obscured | NV | Selected controls were hit-testable. Sticky headers, builder overlays and actual viewport occlusion remain unverified. |
| 2.5.3 label in name | FAIL → PASS | Today and calendar controls in English and pt_PT. The event name starts with its visible title. |
| 2.5.8 target size | FAIL → PASS for sampled paths | Measured overflow targets and period title buttons. The equivalent list action is available on the same page. Short markers alone still fail the spacing test. Other controls and exceptions NV. |
| 3.3.1 error identification | PASS | Invalid origins, appearance values, shortcode limits and rejected settings. |
| 3.3.2 labels and instructions | PASS | Associated form labels, selection explanation and action descriptions. |
| 3.3.3 correction suggestions | PASS / NV | Numeric ranges and origin syntax verified. Server feedback for all individual failures NV. |
| 4.1.2 name, role, value | PASS | Browser accessibility tree, selected view, named buttons, disclosure and dialog state. |
| 4.1.3 status messages | PASS / NV | Live regions, busy state, partial coverage, errors, copy result and expiry in the DOM. Actual announcements NV. |

## Directed regression results

- tests/mc8_browser.py passed 190 scenarios including dense daily and weekly geometry, overflow, keyboard, touch emulation, disabled details and multiple roots.
- browser.py passed 19 checks. mobile_list.py passed 55 and list_spacing.py passed 25. The MC5 and MC6 browser probes passed across all five themes for partial coverage, expiry and recovery.
- tests/mc8_lists_browser.py covered Agenda and Upcoming events, server and dynamic rendering, standalone and embedded HTML, missing scripts, partial coverage, errors, empty results and recovery.
- tests/mc8_admin_browser.py and tests/mc8_settings_browser.py passed for one, three and ten sources. The simulated handlers checked permissions, nonces, revisions, saving, removal, synchronization, cache clearing and consent. The browser checked collapsed and expanded reports, lock state, copying and invalid controls.
- PHP fixtures passed MC8.4 (160), MC8.5 (159), singular regression (305) and the administrative UAT suite. Translation checks passed (4). The historical hosting campaign was not repeated.

## MC8.7 manual procedure

The original procedure below is historical. The [approved option B record](mc8-manual-accessibility.md) supersedes its manual scope. The automated matrix retains its original results.

1. On a disposable WordPress site, verify the reviewed tree and both languages. Use a real theme, a narrow builder column and fictitious sources with identical colors and titles.
2. With NVDA and Firefox or VoiceOver and Safari, navigate headings, lists and landmarks. Check the names and states of the four views, date navigation, period disclosure and source labels. Record spoken output and browser versions.
3. Exercise adjacent short events, the additional-event popover and the alternative title buttons. Confirm the same details, Escape order, focus return, access with options disabled and no obscuration by sticky elements.
4. Use actual browser zoom at 200% and 400%, text-only enlargement, forced colors, reduced motion and a physical touch device. Confirm that the linear path remains readable and that target activation does not select a neighbour.
5. Exercise loading, empty, partial, expired and failed requests and recovery. Confirm useful announcements without repeated interruptions. Disable scripts and check both HTML alternatives.
6. In the actual WordPress admin, check the full menu sequence, labels, invalid values, consent, scoped actions, lock feedback and clipboard results. Keep evidence of failures and retests. Retain the publication hold and the separate hosting rollback requirement.
