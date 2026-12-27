# MC7-R2 — Directed manual acceptance, 26–27 December 2026

The operator reported a functional PASS for the [directed retest](../docs/pt_PT/aceitacao-mc7.md#repetição-dirigida-de-uat-001-e-uat-002). UAT-001 and UAT-002 are closed by retest. The aggregate removal evidence has one non-blocking documentation gap.

## Candidate and evidence

Unpublished 1.1.0 archive `the-gathering-bell-1.1.0-uat-001-002-unpublished.zip`, SHA-256 `40c9e47dd38b93a6b00546338c6873ed0b83d2a0a59e808ccab87eff0869c286`, installable tree `f7827f80f9bc5e8d75380589d48a8369a394edc6`.

[MC7-R1](mc7-r1.md) verified all 66 installed files on tgb-compatibility.local with WordPress 6.4, PHP 8.2.29, MySQL 8.4.0 and Twenty Twenty-Four. That comparison establishes installation identity at inspection time. Attribution of earlier runs remains an inference. See MC7-R1 for the HTTP limit and runtime caveats.

The results below come from the operator's report of screenshots and PowerShell responses reviewed in ChatGPT. The original files were unavailable for independent inspection here. Times follow the report. Cache totals cover the stored snapshots. REST counts refer to the requested windows.

## Administrative retest

**UAT-001 — PASS.** The definitive run on 27 December from 12:14 to 12:18 supersedes the provisional run. One click added TGB Test — Catequese UAT-001. The new source was active, with no publication or federation authorization and no cached data. Configured calendars increased from three to four. Authorized calendars remained at two. The main calendar retained 1,357 events and Formação retained 11. The total stayed at 1,368 with 2/2 valid caches. The manual synchronization at 12:14, expiry at 12:44 and free lock were preserved.

**UAT-002 — PASS.** Catequese changed from `#9333EA` to `#059669` and was renamed TGB Test — Catequese UAT-002. REST reflected both changes. Valid caches, events and identifiers were preserved. The name retest followed the 11:30 manual synchronization with the lock free. Two earlier attempts were inconclusive. The first targeted the wrong temporary source. Another submission was rejected without definitive evidence of the lock state.

**Editorial conflict — PASS.** Two copies of the edit form were open. The first saved TGB Test — Conflito A. The second stale submission produced a conflict warning. The first edit prevailed without silent overwrite. The operator confirmed preservation of the other sources and authorizations.

## Selective removal — PASS with a non-blocking evidence limitation

The first filtered Catequese response returned HTTP 200 with two events at 11:43:33. After removal it returned HTTP 404 with `gathering_bell_not_found` at 11:45:38 and `Cache-Control: no-store, max-age=0, must-revalidate`. At 11:48:00 the aggregate returned HTTP 200 with 21 events, excluding Catequese and retaining the identically titled Formação event. A synchronization at 11:47:56 prevents this run alone from establishing immediate aggregate invalidation.

The complementary run started at 12:20 with 1,370 events, three valid caches and expiry at 12:50. Removing Catequese left 1,368 events and two valid caches. The main calendar retained 1,357 events and Formação retained 11. Diagnostics preserved the synchronization and expiry times and manual origin. No new synchronization was observed. X-TGB-Sync changed from `2026-12-27T12:20:14+00:00` to `2026-12-27T12:20:15+00:00`. The one-second difference is consistent with the changed source set. Its precise cause remains unknown.

The operator inspected the stored post-removal aggregate response in PowerShell. HTTP 200 returned 21 events, excluding Catequese and retaining Formação's Encontro comunitário with public event ID `20eb1b0df22da3864309f37eab36cce269d2d9e480a7d6220f542af84eac0860`.

The initial PowerShell command mishandled the JSON collection and failed to preserve the listing immediately before removal. The variable was subsequently overwritten. The listing cannot be reconstructed from this record. The filtered responses, diagnostic counts and complementary aggregate result together support the PASS.

## Revocation and recovery

**Google access revocation — PASS.** The Formação public source ID was `5b013088c4c46b0516a00fa7bcc75b69`. The initial filtered request returned HTTP 200 with four events for 27 December 2026 through 2 January 2027. The operator withdrew the test calendar's share from the service account. Manual synchronization at 11:51 reported “Acesso ao calendário recusado”. The cache fell from 11 events to zero before its natural expiry at 12:17. The last valid synchronization was at 11:47. The source configuration remained intact. The main calendar retained 1,357 events and a valid cache, leaving 1/2 valid caches. At 11:52:21 the filtered request returned HTTP 503 with `gathering_bell_unavailable`, no events and no-store. This establishes invalidation after plugin detection. Google propagation time remains unknown.

**Editorial changes after revocation — PASS.** Renaming the source to TGB Test — Formação Revogada and changing its color to `#2563EB` preserved the empty cache and both attempt and last-success timestamps. The filtered request returned HTTP 503 at 11:55:51. The aggregate returned HTTP 200 at 11:56:09 with 17 main-calendar events and `X-TGB-Coverage: partial`. None of the four revoked events returned. The aggregate synchronization reference remained 11:51:36.

**Frontend revocation — PASS.** The aggregate graphical calendar, agenda and upcoming events retained available events and showed “Alguns calendários estão indisponíveis. Esta vista pode estar incompleta.” The Formação-only calendar showed no old events, an unavailable message and a retry option.

The first agenda screenshot lacked sufficient resolution. A legible capture at 12:30 using `[gathering_bell_agenda days="7" limit="30"]` resolved that limitation. The operator explicitly confirmed the absence of Formação de leitores, Encontro comunitário, Retiro de formação and Formação semanal.

**Recovery — PASS.** The operator restored the original Google permissions and synchronized only Formação at 12:08. Its cache recovered from zero to 11 events. Valid caches rose from 1/2 to 2/2 and the total from 1,357 to 1,368. The main calendar was preserved. At 12:09:00 the filtered API returned HTTP 200 with four events and no-store. The source and all four event IDs remained stable. The edited name and color survived recovery.

After the complementary agenda check, the operator confirmed restoration of the Google permissions, valid cache, original name TGB Test — Formação, color `#D97706` and free lock.

## Open questions and scope

**UAT-003 — Administrative diagnostic regression.** Review the missing next WP-Cron run, effective interval, automatic synchronization status, on-demand refresh, cache age, last attempt duration, cached token status without secrets, timezone, OpenSSL availability and previous configuration indicators. The catalog still reports shared credential availability and lock status.

**UAT-004 — Terminology.** Review “Limites experimentais” and consider “Limites de sincronização e publicação”. Clarify the source budget per run pending capacity results.

**Interface observations.** Source labels overflow events in week and day views. Review monthly label placement and legibility, the expiry time displayed for an invalidated cache, “Informação atualizada” alongside a partial coverage warning and the large empty calendar used to show unavailability.

**Improvement proposals.** Explore clearer source colors, better use of graphical space, stronger hierarchy and spacing in the agenda and upcoming events, and easier administrative forms and shortcode generation. These interface notes establish no additional functional failures or UAT identifiers.

The official procedure groups removal or replacement and individual revocation under directed step 4. The reported run used removal. The two editorial changes and the additional frontend and recovery checks are recorded separately for clarity. This acceptance covers MC7-R2 only. MC7 remains open, including real shared-host capacity validation under section 7. MC8 and distribution of 1.1.0 remain pending.
