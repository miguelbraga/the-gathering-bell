# MC8.5 administrative review

The provisional acceptance of MC8.4, UAT-003 and UAT-004 is recorded in 0dafd9f88d68d424674e1c1851ba572837144238. The maintainer provisionally accepted MC8.5 after reviewing the diagnostics, settings, generator and integration captures. Final validation remains in MC8.7.

Minor opportunities include bulk selection and clearing, clearer guidance on empty versus explicit selection, and easier inspection of the full shortcode. An empty selection follows the current public scope. Explicit IDs remain fixed and must still be authorized when used.

## Decisions

- Diagnostics identify affected calendars by text and a separate border. The existing problem count gains emphasis above zero. A WordPress warning highlights partial coverage. The most recent success belongs to any one calendar. An active lock disables the global action on the rendered page until a reload shows the lock has cleared. Server-side checks remain authoritative.
- Settings offer a keyboard-accessible link to global settings and separate save labels. The addition form opens for an empty catalogue or a rejected addition. Native validation retains input before submission. A server rejection reopens the relevant panel without carrying submitted identifiers through the redirect.
- The generator uses labelled checkboxes for eligible sources in catalogue order. An empty selection omits the sources parameter. Invalid values clear the output and disable copying. A read-only text area wraps long codes. Clipboard failure selects the code for manual copying.
- Integration explains dynamic and server rendering, HTML alternatives, page caching, public selection, federation and CORS. It retains the existing links. Tabs, bulk expansion, filters, stored preferences and an API URL generator remain deferred.

## Evidence

PHP 8.2.29 with OpenSSL passed the isolated checks below.

| Test | Result |
| --- | --- |
| tests/mc8_admin.php | 160 checks |
| tests/mc8_settings.php | 159 checks |
| tests/mc3.php | 27 checks |
| tests/uat-administration.php | 205 targeted MC4–MC7 checks and 38 UAT checks |
| tests/regression.php | 305 checks |
| tests/translations.py | 4 checks including PO/MO equivalence |

The isolated POST handlers exercised addition, editing, duplicate rejection, stale revisions, policy updates, restricted selection and invalid origins. The checks covered permissions, nonces, publication and federation consent, and private data exclusion.

Chromium passed tests/mc8_admin_browser.py and tests/mc8_settings_browser.py with synthetic catalogues of one, three and ten sources. The probes covered keyboard navigation, focus, validation, all three shortcode outputs, clipboard success and fallback, and problem identification. English and pt_PT layouts were checked at 320 CSS pixels and with 200% CSS zoom. The optional TGB_MC8_WP path supplied WordPress 6.4 styles. TGB_MC8_VISUALS directed captures outside the repository.

The Local port responded. The installed generator script differed from the working copy. The site was left intact. The fixtures simulate WordPress and clipboard access. Live administration, the complete WordPress menu sequence, actual browser text enlargement and screen-reader announcements remain to be verified. No hosting or release validation was repeated.
