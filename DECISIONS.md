# Decision record

Accepted decisions summarized from the project history and checked against the repository. These constrain agent proposals until the maintainer changes them explicitly.

| ID | Decision | Rationale / consequence |
|---|---|---|
| D01 | Catholic-focused independent plugin, not a software-house brand or official Church product. | Serve parishes and ecclesial communities internationally; English identifiers and bilingual documentation. |
| D02 | The Gathering Bell, namespace TheGatheringBell, intended slug the-gathering-bell. | Durable identity; preserve identifiers. Directory slug must still be confirmed. Domain purchases deferred. |
| D03 | Multiple dedicated, privately shared Google publication calendars with one reader service account per installation. | The initial source remains the default until explicit aggregation. Removing or disabling it requires a new selection. Keep credentials server-side, preserve read-only access and exclude internal calendars. MC4 binds the catalog to one publication authority with per-source validity and a shared account. MC5 requires explicit migration and aggregation. A partial view carries a separate coverage warning and uses the oldest included success for expiry. MC6 permits public selectors only within the administrative view. Federation requires explicit editorial consent and remains a subset of that view. The published 1.0.1 supports one calendar. |
| D04 | Native WP-Cron and local snapshot cache; manual/on-demand sync. | No server cron requirement, bounded requests and lock ownership; avoid provider requests per visitor. |
| D05 | Graphical calendar, agenda and upcoming; dynamic REST or server rendering. | Support Divi/page caches and graceful no-JS fallback, with explicit cache exclusions and expiry limitations. |
| D06 | FullCalendar locally bundled, five themes, responsive container-based list. | No CDN dependency for UI; retain styles and accessibility. 1.0.0-list2 grouping is accepted; no further aesthetic refinement during review. |
| D07 | English and pt_PT; minimum WP 6.4/PHP 8.2. | Keep old supported environments working, including corrected MO header. Use supported security versions in production. |
| D08 | There are no known production installations of Agenda Paroquial. Support specific to that plugin ends before the first official release of The Gathering Bell. | The Gathering Bell preserves its canonical interfaces and existing settings. Data belonging to Agenda Paroquial is left intact. |
| D09 | Default retain settings on uninstall; explicit boolean purge and lock safety. | Safe reinstall/rollback. The native WordPress deletion warning remains in place. |
| D10 | GPL-2.0-or-later; keep vendor notices, audit and SBOM. | Distribution with source/rights traceability; audit has stated limits. Official icons, banners and screenshots authorized under same license; separate trademark rights not implied. |
| D11 | 1.0.0 feature and aesthetic freeze during directory review. | Prioritize publication stability. Only explicitly authorized corrections; no automatic release or tag. |
| D12 | GitHub is source of project context; WordPress.org SVN distributes stable versions. | Separate planning from implementation. Agents work on task branches, maintainer approves integration and release. |
| D13 | Approved visual palette and actual supplied Illustrator design. | Charcoal for bell/name, Deep Blue complementary, Warm Gold, Soft Ivory and Stone. Do not redesign without approval. |

Proposed changes should explain which decisions they affect, compatibility consequences and migration/rollback strategy. ROADMAP.md is not an approval to implement.
