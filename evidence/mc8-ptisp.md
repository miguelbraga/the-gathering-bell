# MC8.7.3.6 — PTISP functional regression

**MC8.7.3 closed with PASS for the evaluated criteria.** The maintainer supplied and accepted the observations below on 31 December 2026. Codex checked the local Git and ZIP identities only. No remote access or functional retest was performed.

The isolated test site used WordPress 6.4.15, PHP 8.4.29, Europe/Lisbon and The Gathering Bell 1.1.0 [R1](mc8-plugin-check.md). Of 14 configured calendars, ten synthetic sources were active and authorized for publication and federation. Each had 500 events from 17 January 2027 through 8 March 2027 exclusive. Synchronization ran at five-minute intervals with 30-minute cache validity and a 12-month horizon. C01, C05 and C10 are test labels.

The local reference was e1af890 on codex/mc8-ux-accessibility. The installable tree was `e1c4164150cbf699ed2b09e7bebbd88c7c20ec9a`. The R1 ZIP contained 67 files and measured 397631 bytes. SHA-256 `3f57e47a8e32822787ef225dff1c3e74031e779f9cae08ff8f443b34c6a3fb46`.

## Update and synchronization

All numbered references below use the MC8.7.3 prefix. Times retain the operator's reporting convention.

| Step | Result | Maintainer evidence |
| --- | --- | --- |
| 1 | PASS | Preconditions 11/11 |
| 2.1 | PASS | Backup 6/6. Restoration untested. |
| 2.2 | Recorded | Baseline at 10:41 |
| 3.1 | PASS | ZIP integrity at 11:00:58 UTC |
| 3.2 | PASS | Standard WordPress update 8/8 |
| 4 | PASS | Configuration preservation 18/18 |
| 5.1 | PASS | At 11:11:40 UTC all 67 installed files matched R1 byte for byte. No extras, omissions or differences. |
| 5.2 | PASS | Global manual sync at 11:13, 10/10. Ten valid sources and 5000 events. |
| 5.3 | PASS | Individual C05 sync at 11:19, 13/13. 500 events in C05, 5000 overall. The individual report reopened correctly. |
| 5.4 | PASS | Subsequent automatic renewal 9/9. Ten valid sources and 5000 events. Latest sync observed at 11:27. |

These observations do not establish byte preservation of previous caches, absence of writes to other caches, Google request counts, file permissions or exact renewal times for every source.

## REST and federation

All 5.5 cases passed. Times in this section are UTC.

- **5.5.1, 11:33:00** — Global REST, rest_route and include_source=1 returned HTTP 200 and identical sets of 5000 distinct event IDs, without omissions or duplicates. Global responses omitted extendedProps.source as required by the [legacy contract](../ARCHITECTURE.md). The enriched response identified ten sources with 500 events each.
- **5.5.2, 11:34:20** — C01 and C10 returned 500 each, their combination 1000 and the explicit ten-source selection 5000. Unknown IDs and mixed selections containing an unknown ID returned HTTP 404. No ID differences, duplicates or unexpected sources.
- **5.5.3-A, 11:35:36** — REST and federation matched all 5000 distinct IDs and their sources. Ten sources contributed 500 each and ten metadata entries. Federation v1 reported Europe/Lisbon, coverage=complete and truncated=false.
- **5.5.3-B** — B.1 passed 7/7 when only C05 federation consent was withdrawn. At 11:38:25 B.2 returned 5000 global REST events, 500 for C05 and 4500 distinct federated events from nine sources. C05 remained locally public and disappeared from federation events and metadata. Expected and observed sets matched exactly.
- **5.5.3-C** — C.1 passed 7/7 when C05 publication was also withdrawn while the source remained active. At 11:42:18 C.2 returned 4500 distinct events in both global REST and federation, nine sources with 500 each. C01 returned HTTP 200 and 500 events. C05 and C01+C05 returned HTTP 404 in UTF-8 JSON with no-store. Error bodies were not inspected. C05 was absent from public events and federated metadata.
- **5.5.3-D** — D.1 restored initial authorizations, 8/8. At 11:45:12 D.2 returned 5000 distinct events from ten sources in global REST and federation. C05 returned 500 events and retained its identity relative to C.2. It reappeared in federated events and metadata. No duplicates, ID differences, incorrect sources or metadata discrepancies. No manual sync or cache clearing was forced during authorization changes. The origin of the last C05 sync and exact propagation latency remain unknown.
- **5.5.4, 11:46:33** — Upcoming with days=30 and limit=5 returned HTTP 200, five distinct events without missing or duplicate IDs and X-TGB-Truncated=1. Info returned HTTP 200, api_version=1, horizon_months=12, timezone=Europe/Lisbon, today=2026-12-31 and end=2028-01-01. Sync information agreed across both endpoints. Fresh and stale states were observed within validity. Public responses used UTF-8 JSON and Cache-Control with no-store, max-age=0 and must-revalidate.

## Shortcodes and HTML alternatives

- **5.6.1 PASS 10/10** — All three shortcodes rendered together with synthetic events, limits and textual source names. Four unauthorized calendars were excluded. No visible errors.
- **5.6.2 PASS 15/15** — The generator offered ten authorized sources. C01+C05 worked in all three shortcodes. Exclusive and mixed unauthorized selections were rejected. Original shortcodes were restored.
- **5.6.3 PASS 15/15** — All three HTML alternatives preserved periods, limits, source names and exclusions. Information remained available without JavaScript, with no persistent loading indicator. Operation recovered when JavaScript was re-enabled.

## Remaining scope

This is R1 functional regression evidence. The [MC7 capacity and resilience record](mc7-host-c.md) retains its original profile and qualifications. Backup restoration and PTISP rollback remain untested. Rollback is a separate distribution requirement. Windows symlink and realpath-cache checks, UAT-005 identification and the MC8 CI profile remain pending. [Plugin Check](mc8-plugin-check.md) runtime checks were unavailable. Visual review and Divi integration in MC8.7.4, manual accessibility in MC8.7.5 and final acceptance in MC8.7.6 remain pending. No comprehensive WCAG claim or publication authorization follows.
