# MC8.7.2.5 — Local acceptance

The maintainer reported PASS on 31 December 2026 and closed MC8.7.2 within the tested scope. WordPress 6.4 and PHP 8.2.29 ran the active [R1 candidate](mc8-plugin-check.md). The functional observations below are maintainer reports. The independent read-only review verified the ZIP size of 397631 bytes, SHA-256 `3f57e47a8e32822787ef225dff1c3e74031e779f9cae08ff8f443b34c6a3fb46` and Git tree `e1c4164150cbf699ed2b09e7bebbd88c7c20ec9a`. All 67 installed files matched the ZIP byte for byte. Working files matched after LF normalization of text. No functional tests were repeated.

## Maintainer observations

- A — Environment and active candidate confirmed.
- B — Automatic synchronization at 07:20 and 07:26. Three configured sources, two eligible with valid caches, 1364 events. Five-minute interval and 30-minute validity.
- C — Global manual synchronization at 07:30. Eight criteria passed. Two valid sources, 1364 events and expiry at 08:00.
- D — 38/38 criteria passed. D.1 public requests used valid cache without observed on-demand synchronization. D.2.1 backed up wp-config.php and temporarily suspended WP-Cron. D.2.2 confirmed no valid source at 08:59. D.3.1 recovered on demand at 09:01 with two valid sources, 1365 events and expiries at 09:30 and 09:31. D.3.2 restored the original wp-config.php. Automatic synchronization was observed at 09:23 with two valid sources, 1363 events and expiry at 09:53.

The third source stayed excluded throughout. The lock was free and no errors were reported. The exact expiry instant, first automatic execution after restoration, synchronization duration and Google request counts were not measured. Event count changes were not individually investigated.

## Public behavior

- E.1 — Calendar navigation and interaction passed 11/11. E.2 — Public selection across all three shortcodes, HTML fallback and exclusion of unauthorized sources passed 9/9.
- E.3.1 — Four HTTP 200 requests. Events and its rest_route equivalent each returned 115 distinct events with identical IDs. Upcoming returned five distinct events with X-TGB-Truncated=1. Info reported API v1 and a 12-month horizon. Synchronization at 09:42:48 UTC was fresh.
- E.3.2 — Global, first, second and combined selections returned HTTP 200 with 115, 110, 5 and 115 events. An unauthorized source and a mixed selection containing it returned HTTP 404. The maintainer did not inspect the error bodies. Global and combined IDs matched the union of both individual sets exactly. Synchronizations at 10:03:58 and 10:03:59 UTC.
- E.3.3 — Four HTTP 200 responses. Global REST returned 115 events, the first source 110 and the second five. The first source authorized both publication and federation. The second remained public with federation disabled. The third authorized neither. Settings were unchanged. Federation returned 110 distinct events from one source, version 1, timezone +00:00, complete coverage and truncated false. Source ID, name and color were present. IDs matched the first REST selection exactly. No missing source IDs, unexpected sources, events from the second or third source or events outside global REST were observed. Synchronizations at 10:33:17 and 10:33:18 UTC were fresh.

No duplicate or missing event IDs were reported. E.3.1 and E.3.3 confirmed UTF-8 JSON and Cache-Control with no-store, max-age=0 and must-revalidate.

## Contract inspection

The global response omitted extendedProps.source.id for all 115 events. This is intentional. [Architecture](../ARCHITECTURE.md) specifies the legacy unfiltered shape. [RestApi](../the-gathering-bell/includes/class-rest-api.php#L64) requests identity for explicit selectors or include_source=1 and adds the source object only when identity is requested and available. [MC6](../tests/mc6.php#L65) checks the absence of the entire source object in the legacy response. No material incompatibility was found.

## Remaining qualifications

The [R1 record](mc8-plugin-check.md) preserves the initial eight errors and seven warnings and the final zero errors and zero warnings in Plugin Check 2.2.0. Runtime checks were unavailable. Restoring wp-config.php does not establish full backup restoration. Windows symlink and realpath-cache checks remain incomplete. MC7 evidence applies to its original profile. UAT-005 identification, the MC8 CI profile, PTISP validation, real Divi integration and manual accessibility remain pending. PTISP rollback is a separate distribution requirement. Publication remains blocked.
