# MC8.2 — Calendar presentation and accessibility

The maintainer provisionally accepted MC8.2 after comparing the four Classic captures. The examples show the overlap and overflow resolved. Final visual acceptance remains in MC8.7, including overall grid height, the expandable period list, accessibility and integration on a real website. The [MC8.1 audit](mc8-ux-audit.md) and [acceptance plan](../docs/pt_PT/plano-mc8.md) are preserved in ff00dca. The reference tree is f7827f80f9bc5e8d75380589d48a8369a394edc6. No distribution approval is implied.

## Changes and rationale

FullCalendar 7.1.5 now uses slotEventOverlap false and a stack of one timed event per week column or two per day. With two in the week view, the first card had about 29 px after allowing for the additional-events control at 960 px. One leaves about 88 px in Classic. Two fit in the day view. The native overflow button and popover retain the other events. The week grid scrolls within its own container below 42 rem. The full period list remains outside the scrolling grid.

The 48 px minimum applies to the half-hour slot. This gives a 15-minute interval about 24 px before theme insets, without imposing a larger minimum on each event. Short cards use a compact line, preserving the title first where width is limited. Sub-line intervals use a marker. Taller cards can show the source separately. The source color is supplementary. The full period list and popover expose the textual identity. The month uses the same bounded content for identified events and retains native day limits.

A native disclosure lists the events intersecting the current view, including events hidden by stacking. It uses the existing event data, selection and translated List label. It builds rows when opened and clears them on expiry or refresh. No provider request or additional shortcode is needed. It remains usable when event dialogs and view switching are disabled. The native list view keeps its existing layout. FullCalendar handles event activation. Escape closes the upper dialog first, returning focus to its opener, then closes the popover and returns to the more control. The calendar asset suffixes changed to grid1 for cache invalidation.

The option pair alone left weekly labels outside their cards. Enlarging individual events would distort durations and could create false collisions. Hover-only hints and unconditional clipping leave keyboard and touch users without the complete content. The disclosure avoids those dependencies.

## Local verification

Run python -X utf8 -B tests/mc8_browser.py with the managed Chromium cache configured as in [TESTING.md](../TESTING.md). Set TGB_MC8_VISUALS to a new directory outside the checkout for the optional 20 before/after screenshots. The baseline uses Git 47dc4b11 and identical fixture data. The test reuses mobile_list.py, actual bundled assets and synthetic server payloads. Captures show the 09:00 slot, ten simultaneous 15-minute meetings and a 960 px container, with the first palette of each theme. The Classic week changes from overflow to one compact card and +9. The day changes from overlapping text to two columns and +8.

The checks compare visible rectangles with a one-pixel tolerance, excluding hidden sizing elements. Month popovers can include already visible events, so the test compares the union of source names. The period list is checked against the complete title and source multisets. The tests exercise keyboard disclosure, native more controls, nested dialog Escape, focus return and touch emulation. They do not measure screen reader speech or prove contrast compliance.

| Sample | Scenarios |
|---|---:|
| 18 palettes × week, day and month, ten simultaneous meetings, details enabled | 54 |
| Five themes × three views × 320 and 960 px × isolated 15 minutes, two simultaneous, partial overlap with 5/30/90 minutes, ten simultaneous, details disabled | 120 |
| Five themes × three views, 640 px, 18 px text, all-day and timed events | 15 |
| Two independent calendars with different dialog settings and touch activation | 1 |

The synthetic events have long titles and source names. Equal titles and colors are intentional. The automated checks passed across the 190 scenarios. Directed regressions passed in browser.py (19), mobile_list.py (55), list_spacing.py (25), mc5_browser.py, mc6_browser.py, translations.py (4) and regression.php (305). PHP 8.2.29 and JavaScript syntax checks passed. Browser checks used Chromium 160.0.8195.19 with the managed sandbox launcher. No MC7 capacity retest or external hosting access.

## Remaining acceptance

The P0 reproduction is corrected in the tested scenarios. Review the compact markers, keyboard focus, narrow scrolling, long names and additional-event controls in a real WordPress theme and builder. Check actual touch devices, screen readers, text enlargement and contrast. The local geometry checks do not cover every font, level of zoom or schedule. The full period list may be long at high density. The HTML fallback issue and UAT-006 remain for MC8.3. The 1.1.0 release hold and separate PTISP rollback requirement remain in force.
