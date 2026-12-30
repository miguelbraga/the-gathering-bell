# MC8.1 — Usability and accessibility audit

Base 47dc4b11d48e4292c663827e6c1e115fbd06b025, installable tree f7827f80f9bc5e8d75380589d48a8369a394edc6. The [implementation plan](../docs/pt_PT/plano-mc8.md) defines acceptance checks. MC7 capacity acceptance stands. Publication remains blocked by dense week/day readability and requires separate PTISP rollback validation.

## Evidence and boundaries

Reviewed the [decisions](../DECISIONS.md), [architecture](../ARCHITECTURE.md), [test guide](../TESTING.md), [R1](mc7-r1.md), [R2](mc7-r2.md), [B](mc7-host-b.md) and [C](mc7-host-c.md). UAT-001 and UAT-002 are closed by retest. UAT-003 and UAT-004 remain open. UAT-005 lacks a confirmed description or status. UAT-006 remains open. C.6.5 is an operator observation. No new UAT numbers are assigned.

Evidence below distinguishes code inspection, operator reports and an isolated browser probe. No live WordPress administration, production site, PTISP, Google account, real assistive technology or complete palette matrix was exercised. The [WCAG 2.2](https://www.w3.org/TR/WCAG22/) AA criteria guide the review. This is a partial audit, without a conformance claim.

### Browser probe

Used the existing [MC6 browser fixture](../tests/mc6_browser.py) setup and [managed launcher](../tests/browser_support.py) in memory with sandboxed Chromium 160.0.8195.19. Mock REST returned one or ten simultaneous 09:00–09:15 UTC events, a long title, Community source, details enabled, 14 px font, auto height, 960 px container in a 1100 × 800 viewport. Used the fixture's first palette for each theme. Compared the candidate to an in-memory option change with slotEventOverlap false and eventMaxStack 2. No source file changed.

Measured the first event rectangle and counted source rectangles extending below or right of their event by more than 1 px. Also counted event rectangles intersecting a later rectangle by over 1 px on both axes. These are geometric indicators, not a measure of visible glyphs or screen reader output.

| Theme | Week, one source outside | Week, ten, first width × height px | Week, ten outside | Day, ten outside / intersecting |
|---|---:|---:|---:|---:|
| Classic | 1 | 6 × 24 | 10 | 10 / 9 |
| Breezy | 1 | 6 × 17 | 10 | 1 / 9 |
| Forma | 1 | 7 × 24 | 10 | 10 / 9 |
| Monarch | 1 | 6 × 24 | 10 | 1 / 9 |
| Pulse | 1 | 5 × 13 | 10 | 1 / 9 |

The option pair left two mounted events per view. Day had zero intersections and zero escaping labels in all five themes. Week still had two escaping labels out of two in every theme, at widths of 62–65 px. One day event fitted in every theme. The probe did not exercise the overflow link, popover or focus. The operator's severe dense-view report and these measurements support P0. Even a single short event needs a compact treatment.

## Public findings

Each row gives priority, disposition, expected effort and regression risk (L low, M medium, H high). Acceptance checks are in the linked plan. Paths below are relative to the installable directory.

| Area and evidence | User impact and accessibility | Decision and verification |
|---|---|---|
| TimeGrid, assets/js/calendar.js 74–125, assets/css/calendar.css 5–10. eventContent inserts time, title, break and source on every identified non-list event. List wrapping rules do not cover TimeGrid. Bundled 7.1.5 defaults include overlap, 15 px minimum and 30 px short threshold. | P0. Dense collisions and short slots obscure information and can obscure focus or targets. WCAG 1.4.4, 2.4.7, 2.4.11, 2.5.8. | Implement H/H. Test [overlap](https://fullcalendar.io/docs/slotEventOverlap) and [stacking](https://fullcalendar.io/docs/eventMaxStack) with bounded compact content and a full list path. Reject options alone, blanket clipping and arbitrary slot inflation. Require legibility and access to every event. |
| Month, calendar.js 81–105. dayMaxEvents true limits visible rows. The same custom content also runs in compact contexts. | P1. Long titles and multiple sources may displace additional-event controls. Risk to reading order and keyboard access. | Investigate M/M. Keep native more links. Verify counts, accessible names, popover navigation and return focus. Adapt only failing layouts. |
| Source identity, frontend.js 43–49, calendar.js 49–64, class-display.php 87–91. Global event color and computed foreground are separate from the source border. | P1. Narrow labels and equal or pale colors make sources hard to distinguish. WCAG 1.4.1, 1.4.3, 1.4.11. | Implement M/M. Preserve named sources and optional colored markers. Verify identical colors and forced colors. Defer replacing entire backgrounds pending contrast results. |
| Calendar navigation, calendar.js 7–14, 70–81, calendar.css 18, 47. Width determines initial view, list uses a container query, toolbar uses viewport width. | P1. A narrow desktop column or revealed Divi tab may differ from a phone. Resize and zoom can obscure controls. | Investigate M/M. Test hidden tabs, two instances, resize and 639/640 px. Prefer scoped container styling. Preserve explicit view choice and date. |
| Event interaction, calendar.js 54–69, 115–125, class-display.php 148, freshness.js 16–51. Native named dialog, autofocus close, Enter/Space and connected-trigger return already exist. | P1. Refresh, expiry or popover removal can detach the opener. Repeated tab stops may burden dense navigation. WCAG 2.1.1, 2.4.3, 4.1.2. | Investigate M/H. Verify native roles, Escape, close, return and fallback focus. Preserve expiry cleanup. Avoid extra keyboard handlers where native activation suffices. |
| C.6.5, class-display.php 118–131 versus class-integration.php 118–159. Server inline fallback prints title/date/location and omits available source. Standalone endpoint already calls sourceLabel through wp_kses_post. | P1. Same-title events become indistinguishable. Operator did not identify which rendering branch failed. | Implement L/M for inline, investigate standalone. Reuse escaped source label for identified rows. Verify both paths and selected scope. Never infer identity from a private ID. |
| UAT-006, class-integration.php 107–116, class-display.php 148, frontend.js 22–29. Initial loading text is emitted before scripts alongside a noscript explanation and fallback. | P1, escalate to P0 if access is blocked. Without JS the loading state cannot clear. WCAG 4.1.3. | Implement L/M. Start with a usable link and neutral status. Set busy only on actual initiation. Verify blocked scripts, retry and no JS. |
| Agenda and upcoming, Core::shortcode 756–780, frontend.js 56–63, frontend.css. Shared line breaks and bold title, dynamic sections share the agenda label. | P1. Scanning 500 rows and distinguishing widgets is difficult. WCAG 1.3.1, 2.4.6. | Implement M/M. Consistent list structure, distinct names, wrapping, hierarchy and spacing. Verify 20/500 limits, ordering and multiple instances. Retain the accepted graphical list spacing. |
| Freshness and empty states, class-freshness.php 55–80, freshness.js, calendar.js 129–155. R2 reports fresh wording alongside partial coverage and a large empty grid. | P1. Users may mistake recent data for complete data or unavailability for an empty period. | Implement M/H. Distinguish freshness, coverage, truncation and error. Verify hidden indicators, valid empty, partial, expiry and recovery. Preserve no-store and event removal. |

## Administration findings

| Area and evidence | User impact and accessibility | Decision and verification |
|---|---|---|
| Diagnostics, CatalogAdmin::diagnostics 123–173. Global sync and clear follow all reports. | P1. Ten reports require repeated traversal. Repeated action names lack source context. | Implement M/M. Move global sync above reports, separate cache clearing and identify each action. Preserve POST, nonces and revision checks. |
| Individual reports, same method. Tables are always expanded. | P1. Ten tables obscure failures. A collapsed report can also hide them. | Implement M/M. Native details and summary with name, cache state, attempt result and count. Start collapsed only with visible problems and counts. Keep singular path simple. Verify keyboard and screen reader disclosure. |
| Global operations, Core::diagnostics 1051 and CatalogAdmin::diagnostics. Totals appear below sources. | P1. Validity does not establish recent success. | Implement M/M. Show valid/eligible, failures, count, lock and credential availability first. Distinguish disabled, unauthorized and empty. Keep technical information secondary. |
| Expand all, collapse all and problem filter. | P2 for bulk disclosure, P3 for filtering. Ten sources may justify fewer actions, but hidden rows complicate recovery and search. | Defer L/M bulk controls until a timed task demonstrates benefit. Reject complex filters, persistent preferences and floating controls. Use explicit problem summaries first. |
| UAT-003, Core::diagnostics singular versus catalog, R1. | P1. Loss of scheduling, token state and timing makes failures harder to diagnose. | Implement M/M. Restore next scheduled run, actual interval, automatic and on-demand settings, timezone, OpenSSL, configuration status, token validity only, age and duration where known. Show unavailable values honestly. No credentials. |
| UAT-004, CatalogAdmin 172. | P1. Experimental limits can be mistaken for a catalog size restriction. | Implement L/L. Use “Synchronization and publication limits” and distinguish per-run sources and requests from aggregate event and byte ceilings. Verify EN and pt_PT. |
| Core::header 968, catalogAction 832 and redirects. A request notice and detailed results are separate. | P1. A completed POST may be mistaken for success. Loss of context makes recovery difficult. WCAG 3.3.1, 3.3.3, 4.1.3. | Implement M/M. Use WordPress notices, specific next steps and a safe return to the relevant report. Preserve stale and busy distinctions. Verify error, quota, revocation and partial outcomes. |
| Overview and Settings, Core::admin 986, settings_page 1003, CatalogAdmin::source and settings. Existing native disclosures, labeled controls, separate removal confirmation and public view selector. | P1. With ten sources, opening each form to discover consent is costly. Color alone is insufficient. | Implement M/M. Retain disclosures, show active/public/export state and name in summary. Clarify replacement, removal and cache effects. Verify empty, duplicate, invalid color, cancellation and concurrent edits. |
| Shortcodes, CatalogAdmin::generator 9–17, Core::shortcodes_page 1045, admin-shortcodes.js 11–65. Multiple select, conditional panels, integer checks and copy fallback exist. | P1. Selecting nonadjacent sources and reviewing a long readonly code string can be difficult. | Implement M/M. Test native select with visible size and instructions against labeled checkboxes for ten sources. Group common and view-specific options. Preserve invalid-output clearing, copy fallback and empty selection semantics. |
| Settings, Appearance and Integration, Core::settings_page, Display::page 153, Integration::page 175. Existing tables, labels and endpoint links. | P2. Advanced controls and integration scope may obscure essential setup. | Investigate M/M. Group core choices before advanced styling, refresh and origins. Clarify public REST, CORS and editorial export. Verify keyboard, help association and invalid entries. |
| API URL generator, Integration::page. | P3. Existing links and documented selectors already support testing. A builder duplicates validation and may suggest authorization. | Defer M/M until repeated operator errors justify it. Prefer examples and existing links. No new endpoint or dependency. |

All proposed changes remain subject to the [MC8 implementation plan](../docs/pt_PT/plano-mc8.md).
