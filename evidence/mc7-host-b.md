# MC7 — PTISP stage B, 29 December 2026

**B.7.3 — PASS with qualifications.** The maintainer accepted the three-source profile under the unchanged [official plan](../docs/pt_PT/aceitacao-mc7.md) §7 and final criteria. The MU-plugin was active at that point. The [final record](mc7-host-c.md) documents removal in C.8.2 and formal acceptance in C.8.5.

**B.7.1 — PASS.** The maintainer preserved `MC7-B-2026-12-29.jsonl` outside Git. PowerShell confirmed 54,079 bytes and the SHA-256 below. The local archive hash was independently rechecked.

**B.7.2 — Not applicable.** The maintainer found no specific Site Health information and no `wp-content/object-cache.php`. There is no evidence of conventional WordPress persistent object caching in this environment. This finding does not establish the status of Redis, Memcached, server or proxy caches.

## Evidence boundary

The operator reported isolated shared hosting, WordPress 6.4.15, PHP 8.4.29 CGI-FCGI, MariaDB 10.11.20, nginx proxy, 256 MiB max_allowed_packet, Europe/Lisbon, 300 s schedule, 1,800 s validity and on-demand refresh. WP-Cron ran without an external scheduler. Site Health warned about loopback, REST and scheduled tasks. Successful calls and scheduled refreshes were observed. The causes remain unknown. Local candidate tree f7827f80f9bc5e8d75380589d48a8369a394edc6. No independent remote file comparison.

The latest operator download mc7.jsonl contains 54,079 bytes, SHA-256 `de9f158ccda2c50a2e2da6abca1256160b87fcc75ba72bcbe167f2b22d75ef68`. All 122 lines parsed as JSON. UTC timestamps are nondecreasing from 11:32:50 to 17:27:00. There are 128 observations, including 67 syncs and 61 REST responses (25 events, 17 federation, 11 upcoming, 8 info). Fields contain aggregate numbers, flags, timestamps and fixed labels. No credentials, calendar IDs, event text or SQL appeared. Keep the original privately outside Git.

Two gaps exceed ten minutes. The 12:33:06–13:13:13 gap is consistent with the reported suspension. The 16:17:26–17:11:39 gap is unexplained. No malformed tail or evidence of automatic rotation was found. The observer stops appending at approximately 1 MiB and has no rotation. Earlier copies are unavailable. Without sequence numbers the file cannot prove uninterrupted capture or exclude replacement. No identifiable A1/A2 batches of ten matching events requests appear. The log omits URL parameters, response size and cURL timings.

## Observed resources

| Origin | Observations | Six Calendar responses | Peak PHP allocation | Effective PHP memory | Longest release readback |
|---|---:|---:|---:|---:|---:|
| Manual | 4 | 3 | 44 MiB | 128 MiB | 4.49640 s |
| WP-Cron | 54 | 28 | 40 MiB | 256 MiB | 4.50276 s |
| On demand | 9 | 2 | 42 MiB | 128 MiB | 2.20098 s |

All requests reported 120 s. The log recorded 210 Calendar and five OAuth responses, with four HTTP failures during revocation. Full runs observed three distinct cursors. There were 30 observations with no Calendar response, including three on-demand attempts without release readback or source writes (lines 59, 60 and 67). These do not independently establish a stuck lease. No fatal flag was set. Abrupt termination could prevent logging.

The operator's 2.87 s automatic reference matches line 4. The full file maximum is line 98 at 15:29:04, with one OAuth response and a 4.48882 s release start. The 40 MiB on-demand recovery peak is confirmed at line 71. Line 61 reached 42 MiB. The largest observed authority was 319,237 bytes (311.75 KiB) and the largest SQL string 692,795 bytes (676.56 KiB). These fit below 2 MiB and the reported 256 MiB packet ceiling respectively. SQL bytes exclude protocol overhead. Peak memory includes the entire PHP request. The observed windows fit within the 45 s worker and 8 s public budgets, with six of 20 Calendar responses and three of ten cursors in full runs. The windows approximate function time. Readbacks and cursors alone cannot certify committed writes.

## Functional evidence

- **B.1 and B.2** — Operator reported successful manual and automatic refreshes. Lines 8 and 9 show complete three-cursor runs. Scheduled attempts vary in cadence and some have no due work. Repeated full rotations occurred within 1,800 s. The log cannot establish per-source expiry across gaps.
- **B.3** — The operator initially counted 1,500 distinct events without duplicates. Later, 1,497 remained eligible. The operator verified the first reduction by ID comparison. The subsequent 1,494 is consistent with three further endings but lacks the equivalent ID comparison. The initial result and later instrumented measurements belong to different observations. Lines 10–22 and 30–42 independently sum to 1,497 each with matching counts per response, no truncation and complete federation. The operator reported 13 consecutive intervals, matching distinct IDs, no additions or omissions, three sources per interval and no missing source identity. The JSONL cannot verify bodies or ranges.
- The operator reported equivalent rest_route, dynamic and server rendering with and without JavaScript, and 500 fallback list elements for limit=500. No one-to-one HTML event comparison is available. The agenda limit needs a separate quantitative check. Line 25 shows one upcoming event with truncation. The [contract](../ARCHITECTURE.md) and [REST implementation](../the-gathering-bell/includes/class-rest-api.php) use limit for upcoming. Federation accepts a date range and optional narrowing selector. Its fixed ceiling is 5,000. Ignoring limit=1 is expected. Actual truncated federation is covered by the [existing fixture](../tests/mc7.php) and historical combined results, without a live demonstration. A valid multi-source authority cannot exceed 5,000 events.
- **B.4** — Operator reported expiry of all three caches, temporary DISABLE_WP_CRON on the test site, then restoration. The info response at 13:13:13 has no expiry body in the log. At 13:14:16 line 71 records on-demand refresh, three cursors, six Calendar responses, zero HTTP failures, 2.18702 s readback, 40 MiB and HTTP 200 with three events. The operator reported recovery at 13:14:15, 1,497 cached events, three valid caches, a free lock and 2.676475 s cURL time. The observer timestamps completion and measured 2.24901 s from MU loading. Cron resumed at 13:22.
- **B.5** — Operator withdrew TGB Capacity 02 at 17:17. Automatic detection at 17:18 reduced the cache from 1,494 to 996, with 498 removed and the other sources preserved. Lines 111–114 show a failed Calendar response, authority shrinking to 213,162 bytes, partial HTTP 200 with four events, HTTP 503 and partial federation with four events and no truncation. The operator reported zero revoked titles on the public page and HTML fallback. The page returned `no-cache, must-revalidate, max-age=0` and fallback `no-store, max-age=0, must-revalidate`. These observations apply to those proxy responses only.
- Sharing was restored at 17:23 according to the operator. The 17:23:21 cron still recorded an HTTP failure. Manual recovery at 17:25:44 recorded six Calendar responses, zero failures, three cursors and 318,464 bytes. The operator confirmed 1,494 events, 3/3 valid caches and visual recovery on three shortcodes and fallback. Lines 120–122 show HTTP 200 with six, two and six events, without partial coverage. Bodies and recovered IDs are unavailable. The observed detection and recovery times imply no latency guarantee.

## B.6 — Exploratory timing

Python statistics on the operator's six raw series, in seconds. A1 and A2 were active, B inactive, ten measured requests each after one excluded warm-up. A pools all 20 active requests. All returned HTTP 200 and 56,401 bytes for /wp-json/the-gathering-bell/v1/events?start=2026-12-30&end=2027-01-29. Differences use unrounded values, in the order minimum, maximum, mean, median and sample standard deviation. Percentages use the corresponding B statistic.

| Series | Min | Max | Mean | Median | Sample SD | Differences from B, seconds and percent |
|---|---:|---:|---:|---:|---:|---|
| TTFB A1 | 0.479863 | 0.710815 | 0.564239 | 0.551276 | 0.078684 | +0.006171 (+1.30%) +0.156879 (+28.32%) +0.057432 (+11.33%) +0.047689 (+9.47%) +0.051952 (+194.35%) |
| TTFB B | 0.473692 | 0.553936 | 0.506808 | 0.503588 | 0.026732 | +0.000000 (+0.00%) +0.000000 (+0.00%) +0.000000 (+0.00%) +0.000000 (+0.00%) +0.000000 (+0.00%) |
| TTFB A2 | 0.495223 | 0.800571 | 0.555167 | 0.522833 | 0.094339 | +0.021531 (+4.55%) +0.246635 (+44.52%) +0.048359 (+9.54%) +0.019245 (+3.82%) +0.067607 (+252.91%) |
| TTFB A | 0.479863 | 0.800571 | 0.559703 | 0.527546 | 0.084676 | +0.006171 (+1.30%) +0.246635 (+44.52%) +0.052895 (+10.44%) +0.023958 (+4.76%) +0.057944 (+216.76%) |
| Total A1 | 0.527932 | 0.761784 | 0.618656 | 0.604890 | 0.081229 | +0.002336 (+0.44%) +0.153283 (+25.19%) +0.060704 (+10.88%) +0.056012 (+10.20%) +0.053536 (+193.32%) |
| Total B | 0.525596 | 0.608501 | 0.557952 | 0.548878 | 0.027693 | +0.000000 (+0.00%) +0.000000 (+0.00%) +0.000000 (+0.00%) +0.000000 (+0.00%) +0.000000 (+0.00%) |
| Total A2 | 0.546849 | 0.854478 | 0.608167 | 0.576226 | 0.094708 | +0.021253 (+4.04%) +0.245977 (+40.42%) +0.050215 (+9.00%) +0.027348 (+4.98%) +0.067015 (+241.99%) |
| Total A | 0.527932 | 0.854478 | 0.613412 | 0.581573 | 0.086042 | +0.002336 (+0.44%) +0.245977 (+40.42%) +0.055460 (+9.94%) +0.032696 (+5.96%) +0.058349 (+210.70%) |

The active mean total was 55.460 ms higher. The active median difference was 32.696 ms. The network and shared host varied between sequential samples. This comparison cannot isolate observer cost, estimate Google synchronization overhead or quantify incremental memory. The operator confirmed reactivation.

## Acceptance matrix

| Requirement | Assessment | Basis |
|---|---|---|
| Shared hosting and synthetic three-source load | Met | Operator confirmed PTISP and initial 1,500 unique events. |
| Rotation before expiry and no persistent exclusion | Met with qualifications | Repeated full runs, operator 3/3 and recovery. No continuous per-source trace across gaps. |
| Memory, execution, SQL, authority and provider budgets | Met with qualifications | Observed margins and no fatal flags. Packet ceiling reported, timing approximate. |
| Real scheduling and on-demand refresh | Met with qualifications | Both demonstrated despite Site Health warnings. |
| Persistent object cache | Not applicable | B.7.2. All 122 external_object_cache values were null. |
| REST parity, selection and event integrity | Met with qualifications | Operator comparisons and matching counts. Later reduction and recovery lack ID comparisons. |
| Truncation and coverage | Met with qualifications | Upcoming and partial federation observed. Fixed-ceiling federation truncation is demonstrated only in the fixture. |
| Proxy, HTML and frontend | Met with qualifications | Tested responses excluded revoked events. Agenda limit and HTML correspondence remain unverified. |
| Revocation, recovery and configuration preservation | Met | Operator diagnostics and observed failure, partial coverage and recovery. |
| Privacy and publication scope | Met with qualifications | No reported leakage or widening in tested responses. No independent audit of response bodies. |
| Ten-source capacity | Not demonstrated | Stage C only. |

The [consolidated report](mc7-host-c.md) reconciles the final B archive with this original 122-record sample. The C.4 checkpoint paired instrumented three-source rotations with exactly 1,500 simultaneously eligible events before the ten-source profile. This resolves the quantitative qualification without repeating B. The agenda count remains unverified.

## MC8 follow-up

UAT-003 remains open as a proposed medium-priority diagnostic regression and UAT-004 as a low-priority wording issue. See [R1](mc7-r1.md) and [R2](mc7-r2.md) for the diagnostic indicators, terminology and existing interface proposals. UAT-005 has no confirmed description, severity or status in available records. UAT-006 is an open operator report of a persistent loading indicator in dynamic mode without JavaScript. Proposed low severity if the fallback is usable. Confirm affected shortcodes and whether the indicator obstructs access before assigning final severity. No fixes are included.
