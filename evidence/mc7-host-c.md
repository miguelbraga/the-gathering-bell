# MC7 — PTISP capacity and resilience, C.8.3–C.8.5

**C.8.5 — The maintainer formally accepted MC7 with PASS with qualifications for capacity and resilience in the tested profile.** The ten-source catalog renewed within the validity window during observed active cycles, recovered from expiry and access loss, and returned complete results at the event ceiling. All qualifications below remain in force. The [official plan](../docs/pt_PT/aceitacao-mc7.md) §7 and final criteria remain unchanged.

## Evidence inventory

The operator reported a preliminary single calendar with one event, stage A with three calendars and 30 events, and the [accepted stage B](mc7-host-b.md) with three calendars and initially 1,500 events. The local archives cover B and C. The isolated PTISP environment reported WordPress 6.4.15, PHP 8.4.29 CGI-FCGI, MariaDB 10.11.20, nginx, a 256 MiB packet ceiling, 300 s scheduling and 1,800 s validity. The local candidate tree is `f7827f80f9bc5e8d75380589d48a8369a394edc6`. No remote file comparison was made.

| Private archive | Bytes | Records | SHA-256 |
|---|---:|---:|---|
| MC7-B-2026-12-29.jsonl | 54,079 | 122 | de9f158ccda2c50a2e2da6abca1256160b87fcc75ba72bcbe167f2b22d75ef68 |
| MC7-B-final-2026-12-29.jsonl | 65,730 | 152 | b3cfb105763a4f02d02a69dd6f727630e5c31571c74cf9c29fd517bb08211ba0 |
| MC7-C-final-2026-12-30.jsonl | 39,112 | 77 | 11bf4059d45801a3c7f4d6a3caa5bee05b3b5592d6d5850f3585b6be2293f016 |

C.8.1 hashes and dimensions match. All lines parsed as JSON with the expected request fields and nonempty observation arrays. UTC timestamps are nondecreasing. B spans 29 December 11:32:50–21:14:59. C spans 29 December 21:40:40 to 30 December 16:47:48. The B original and Downloads copy are byte prefixes of final B. The two Downloads final copies match exactly. Ten intermediate C copies are byte prefixes of final C with 12, 15, 21, 30, 32, 36, 44, 47, 48 and 73 records. No repeated lines within or across the two final archives. Only the 229 final records enter the totals.

All ten private ICS files match the SHA256.csv manifest (manifest SHA-256 `d4bb7ce1f52ce2854a1f819e0ebab9b146bd5fd21df75c4d5f65922cdd3f3268`). Local fixture validation confirmed 500 events per file, 5,000 unique UIDs and titles, and the 17 January–8 March 2027 window with exclusive end. The operator confirmed ten imports and reader access for the shared service account. Import UIDs differ from public IDs. Raw archives and fixtures remain outside Git.

The 25 min 41 s gap between stages separates the files. B gaps exceeding 15 minutes were 40:07, 54:13, 29:48, 48:57 and 1:57:22. C gaps were 7:29:15 overnight, 6:51:57 and 31:40 before the expiry check. No malformed tail, automatic rotation or approach to the 1 MiB guard was observed. The observer only records relevant requests. There is no sequence counter. Checksums establish file identity but cannot prove continuous collection, distinguish inactivity from missing observations or establish the cause of each gap.

## Measurements from final files

B contains 159 observations (76 synchronization attempts and 83 REST responses). C contains 82 (64 attempts and 18 REST responses). A request can contain both. Combined totals are 140 attempts, 101 REST responses, 740 Calendar and 13 OAuth responses and 29 HTTP failures. Origin is inferred by the observer. Counts refer to hook responses, including failures, without transport-level retries. Cursor sums count distinct cursors within each attempt, then sum across attempts. They do not prove successful writes.

| Stage and origin | Attempts / with Calendar | Calendar / OAuth / failures | Cursor sum / maximum | Peak PHP / effective limit MiB |
|---|---:|---:|---:|---:|
| B manual | 4 / 3 | 18 / 1 / 0 | 9 / 3 | 44 / 128 |
| B cron | 62 / 35 | 208 / 6 / 2 | 105 / 3 | 40 / 256 |
| B on demand | 10 / 5 | 20 / 0 / 2 | 11 / 3 | 42 / 128 |
| C manual | 3 / 3 | 29 / 0 / 3 | 16 / 10 | 65.754 / 128 |
| C cron | 53 / 39 | 435 / 4 / 19 | 227 / 10 | 63.754 / 256 |
| C on demand | 8 / 4 | 30 / 2 / 3 | 21 / 10 | 61.754 / 128 |

The following release readback windows are in milliseconds. Each cell gives minimum, median and maximum. The second sample excludes attempts without Calendar responses. The [measurement guide](../docs/pt_PT/medicao-mc7.md) explains why these approximate elapsed time. Three on-demand attempts in each stage lacked a release readback and had no Calendar responses or source writes (B 59, 60, 67 and C 33, 34, 58). These are inconclusive for lease release.

| Stage and origin | All measured windows | With Calendar responses |
|---|---|---|
| B manual | 16.94 / 2021.96 / 4496.40 | 1970.39 / 2073.53 / 4496.40 |
| B cron | 21.38 / 1962.445 / 4502.76 | 1465.01 / 2382.78 / 4502.76 |
| B on demand | 15.01 / 160.12 / 2200.98 | 143.34 / 2170.93 / 2200.98 |
| C manual | 348.18 / 1666.66 / 13212.53 | 348.18 / 1666.66 / 13212.53 |
| C cron | 1.24 / 2020.41 / 14593.60 | 341.49 / 6392.03 / 14593.60 |
| C on demand | 70.47 / 6951.65 / 7125.97 | 431.25 / 7024.185 / 7125.97 |

Ten C cron runs with 20 Calendar responses and ten cursors took 12.439–14.594 s, median 14.104 s. One manual run at that load took 13.213 s. In C, 11 runs reached 20 responses and 15 reached ten cursors. B reached neither ceiling. The [catalog limits](../the-gathering-bell/includes/class-catalog-publication.php) are ten sources and 20 Calendar requests per run, 5,000 events and 2 MiB of persisted JSON. The worker and public budgets are 45 s and 8 s, reserving two and one seconds respectively for persistence. The observations fit those overall windows. The provider deadline cannot be timed exactly from release readbacks.

| Maximum | B | C |
|---|---:|---:|
| Authority readback, bytes | 319,237 | 1,175,625 |
| Authority SQL string, bytes | 692,795 | 2,532,226 |
| Request from MU load to shutdown, ms | 4,723.51 | 14,670.46 |
| PHP allocation in a request with REST, MiB | 42 | 57.754 |

C used 56.06% of the authority ceiling. The largest SQL string was about 0.94% of the reported packet limit, excluding protocol overhead. All requests reported 120 s. Peak PHP allocation covers the whole request. Public JSON size is independent of stored authority size. A feed over 2 MiB would not establish a storage violation. No fatal flag appeared. Abrupt termination can prevent logging.

Cron completion intervals in B ranged from 104 to 7,042 s with median 309 s. C ranged from 16 to 26,955 s with median 308 s. These include idle attempts and gaps. During active ten-source operation, full cron rotations at 13:43:06, 13:49:24, 13:58:41, 14:12:05 and 14:19:30 were separated by at most 804 s. After recovery, four full runs between 16:19:17 and 16:44:04 were separated by at most 606 s. These support renewal within 1,800 s during active cycles. No per-source timestamps or continuous unattended renewal guarantee can be derived. Long gaps can leave caches expired. Site Health warnings from B remain unexplained.

## Events, failure and recovery

- **B reconciliation.** Final B adds 30 requests to the original. Lines 124–134 and 136–146 form two groups of eleven 180-event responses, consistent with the reported warm-ups and active samples. The log lacks URL parameters, response bytes and cURL timings. Attribution remains inferential. The original [B qualifications](mc7-host-b.md) stand, including the 1,497 to 1,494 reduction without a second ID comparison, incomplete recovery bodies and exploratory overhead. Conventional persistent object cache was classified as inapplicable. All external object cache flags were null.
- **C.3–C.4.** The first C lines precede the new profile. Lines 7–13 show 17 HTTP failures during preparation, including one manual run. Their cause is unconfirmed. Lines 14–15 show three cursors and six successful Calendar responses per run. Lines 17–20 show two REST and two federation responses with 1,500 events each, no partial coverage or truncation. The operator confirmed three sources, distinct IDs and REST, rest_route and federation parity. This resolves the simultaneous 1,500-event measurement qualification without changing the historical B counts.
- **C.5–C.6.** Lines 29–31 show full ten-source attempts. Lines 33, 34 and 36 show 5,000 events each, complete and untruncated. The operator confirmed identical sets of 5,000 distinct IDs and 500 events per source. The observer cannot distinguish REST URL variants or inspect IDs. The operator counted 500 fallback list elements. Individual correspondence and the specific agenda limit remain unverified. Line 41 shows five upcoming events with truncation. Federation uses a fixed 5,000 ceiling. [The fixture](../tests/mc7.php) covers excess and partial export. No live over-ceiling feed was demonstrated.
- **C.7 expiry.** The operator confirmed expiry at 14:59:27. Line 46 records info without its body. At 14:59:35 line 47 shows ten cursors, eleven Calendar responses, no HTTP failures, a 6.952 s readback, 590,190 bytes and HTTP 200 with 2,500 events and partial coverage. The operator reported no duplicates, 7.580924 s TTFB and 8.238205 s total HTTP. The external time includes work beyond synchronization. The 7.101 s MU request and observed release window do not establish an 8 s budget breach. At 15:02:35 line 48 shows five cursors, ten responses and 1,175,593 bytes, consistent with internal recovery after 3 min 8 s from expiry. The operator confirmed full publication at 15:12:22, 12 min 55 s after expiry. Line 51 records complete federation at 15:12:23.
- **C.7 revocation.** The operator withdrew C02 access around 15:15. Line 52 shows one failure and a smaller authority at 15:17:54, approximately three minutes later. Lines 53–55 show partial federation and REST with 4,500 events and an isolated 503. The operator confirmed zero C02 events, 500 per remaining source, identical distinct sets and withdrawal in all five public checks. No stale response was reported in these checks.
- **C.7 restoration.** Access returned around 15:31 according to the operator. Cron still reported failures at 15:33:03 and 15:38:25. The first subsequent successful single-cursor run at 15:43:00 restored the authority to 1,175,589 bytes, consistent with recovery after about 12 minutes. This is an inference from size and timing. The operator confirmed automatic recovery across five public checks. Lines 75–76 show complete untruncated federation and REST at 16:44:29–32. The operator confirmed 5,000 distinct IDs, 500 per source, identical sets and no-store by 16:44:34, about 73 minutes after restoration. The later verification time does not measure provider propagation.
- **C.8.2.** The operator confirmed all seven removal checks and continued operation of the plugin, credentials, calendars and WP-Cron. No server inspection was performed.

## Acceptance matrix

| Criterion | Evidence | Assessment |
|---|---|---|
| Shared hosting and synthetic load | PTISP operator report, verified fixtures and B/C counts | Pass |
| Rotation before expiry | Repeated active rotations, ten cursors and full publication | Pass with qualifications. Long gaps prevent continuous assurance. |
| Resource limits and fatal errors | Observed peaks, SQL, response counts and elapsed windows | Pass with qualifications. No fatal flags, approximate timing and no isolated memory overhead. |
| Coverage, truncation and integrity | Operator set comparisons, partial recovery, 503 and full feed | Pass with qualifications. Excess federation tested only in fixtures. |
| Revocation and recovery | Failure sequence, restored authority and five public checks | Pass with qualifications. Delayed recovery and no propagation guarantee. |
| Privacy, selection and configuration | Synthetic data, reported scope and preserved settings | Pass with qualifications. No independent review of response bodies. |
| Proxy, HTML and cache | Tested responses, B.7.2 and 500 list elements | Pass with qualifications. No general proxy guarantee or independent agenda count. |
| Reversal | [Technical record](mc7-acceptance.md) documents prepared rollback in isolation | Separate distribution requirement. Rollback validation on PTISP remains pending. |
| Dense graphical presentation | Operator reported severe overlap in week and day views | Release blocker pending correction and visual retest. |

## MC8 priorities and release decision

MC8 is next and has not started. Publication of 1.1.0 remains blocked until correction and visual retest establish readability in dense weekly and daily views. The operator also reported in C.6.5 that the HTML fallback lacked explicit source identification. Review this in MC8 without assigning a UAT identifier.

The operator's dense-view findings reinforce the [existing interface observations](mc7-r2.md). Overlapping and overflowing text that obscures event information should block 1.1.0 publication until week and day views remain legible under the same load. Verify source labels, color-independent identification, keyboard access and narrow containers. Review monthly layout, color differentiation, agenda and upcoming hierarchy, administrative forms and shortcode generation next. These findings do not establish a storage or synchronization failure.

UAT-001 and UAT-002 remain closed. UAT-003 remains open for missing diagnostics, including scheduling, freshness, duration and token status. UAT-004 remains open for “Limites experimentais”. UAT-005 remains unidentified. UAT-006 remains open for persistent loading without JavaScript. Treat it as a release blocker if it hides the fallback or prevents access. Otherwise prioritize it as a usability issue. No new identifiers are assigned. Review misleading expiry and freshness labels alongside partial coverage. The maintainer retains formal acceptance and distribution authority.
