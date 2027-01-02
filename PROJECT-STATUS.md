# Project status

Snapshot: 2026-12-15. Owner: Miguel Braga. Product: The Gathering Bell, an independent open-source Catholic Pastoral Calendar for WordPress. Repository: miguelbraga/the-gathering-bell. The repository is the durable reference for project context; this status is a dated snapshot, not an external approval check.

## MC7 shared-host capacity

MC7 is complete. In [C.8.5](evidence/mc7-host-c.md) the maintainer formally accepted capacity and resilience for the tested profile with a qualified PASS. [PTISP stage B](evidence/mc7-host-b.md) retains its qualifications. The operator confirmed the 1,500 and 5,000 event profiles and removal of the temporary observer. Private archives remain outside Git.

The MC8.7.4 visual retest addressed the dense weekly and daily readability blocker. Publication of 1.1.0 remains blocked. Rollback validation on PTISP is a separate distribution requirement.

## Post-1.1.0 follow-up

UAT-005 — Add federation endpoint guidance to Integration under the [approved criteria](evidence/mc8-final-acceptance.md#maintainer-decisions-after-the-audit). P2, non-blocking.

The [option B decision](evidence/mc8-manual-accessibility.md) defers two reviews. Record the tested build, browser, assistive technology, outcomes and retests.

- MC8.7.5.4 — With NVDA, verify spoken names, roles, states, status changes, dialogs and focus return. Read the embedded static alternative with scripts disabled. Record each announcement and resolve or explicitly disposition discrepancies.
- MC8.7.5.6 — Measure essential icons, boundaries and indicators against adjacent colors with a 3:1 reference. Check visible focus and occlusion by fixed headers and builder overlays. Record ratios, layouts and keyboard paths. Retest failures and document remaining limitations.

## MC8 usability and accessibility

The maintainer approved [technical closure](evidence/mc8-final-acceptance.md) within the tested scope. Its gate matrix guides subsequent authorized work.

The [MC8.1 audit](evidence/mc8-ux-audit.md) reproduced dense event geometry problems across five themes and identified an omission in the inline HTML fallback relevant to C.6.5. The maintainer provisionally accepted [MC8.2](evidence/mc8-calendar.md) after reviewing the Classic comparison. Final visual validation remains in MC8.7.

The maintainer provisionally accepted [MC8.3](evidence/mc8-lists.md) and the UAT-006 correction after reviewing the list, no-JavaScript and partial-coverage captures. Final validation remains in MC8.7. The [plan](docs/pt_PT/plano-mc8.md) retains the remaining work. Publication remains blocked.

The maintainer provisionally accepted [MC8.4](evidence/mc8-diagnostics.md), UAT-003 and UAT-004 after reviewing four administrative captures. Problem visibility and live WordPress validation remain qualifications.

The maintainer provisionally accepted [MC8.5](evidence/mc8-settings.md) after reviewing four administrative captures. Final validation remains in MC8.7. Publication of 1.1.0 remains blocked.

The maintainer provisionally accepted [MC8.6](evidence/mc8-accessibility.md) on the strength of the isolated checks. Real WordPress, browser zoom, screen readers, physical touch, non-text contrast and focus visibility in the host layout remain pending. No WCAG conformance claim is made.

[MC8.7.1](evidence/mc8-candidate.md) and [R1](evidence/mc8-plugin-check.md) are consolidated. On 30 December 2026 the maintainer accepted MC8.7.2.4 within the available static checks. Plugin Check 2.2.0 reported zero errors and zero warnings after the original eight errors and seven warnings. Runtime checks were unavailable. The maintainer accepted [MC8.7.2.5](evidence/mc8-local.md) on 31 December 2026 and closed MC8.7.2 within the tested Local scope. The maintainer accepted [MC8.7.3](evidence/mc8-ptisp.md) for the evaluated PTISP functional criteria on 31 December 2026. [MC8.7.4](evidence/mc8-visual-divi.md) passed with an accepted P2 limitation in Divi 4.27.9. Recommend Text and document the Code limitation before distribution. [MC8.7.5](evidence/mc8-manual-accessibility.md) passed 74/74 under approved option B. Screen reader and additional manual contrast and focus checks are deferred. The [MC8.7.6 audit](evidence/mc8-final-acceptance.md) proposes technical closure within the reviewed scope. A supplementary R1 integration run passed on WordPress 7.2 and PHP 8.4.29. The maintainer formally closed MC8 within the accepted evidence and qualifications. Integration and distribution require separate authorization. Backup restoration remains untested. Publication remains blocked pending final acceptance, independent PTISP rollback validation and explicit distribution authorization.

The [MC8 CI profile](evidence/mc8-ci.md) passed locally and in isolated GitHub Actions run 53186263900. The maintainer authorized a PR with [synthetic merge validation](docs/ci-windows-pr-validation.md). Merge and distribution require separate decisions.

## MC7 administrative retest

MC7-R1 established the [installed candidate identity](evidence/mc7-r1.md). The [MC7-R2 manual record](evidence/mc7-r2.md) documents functional acceptance of the directed retest on 26–27 December 2026. UAT-001 and UAT-002 are closed by retest. The missing pre-removal aggregate listing is a non-blocking evidence limitation. UAT-003 and UAT-004 were open at MC7 close and provisionally accepted in MC8.4. The maintainer accepted UAT-003, UAT-004 and UAT-006. UAT-005 is now assigned to missing federation endpoint guidance, P2 deferred until after 1.1.0. Historical correspondence is unconfirmed.

The [technical retest record](evidence/mc7-uat-administration.md) and original candidate record below are historical.

## MC7 technical acceptance

The local 1.1.0 candidate awaits maintainer acceptance. The [technical record](evidence/mc7-acceptance.md) identifies the archive, tree, checks, capacity limits and outstanding validation. The [Portuguese manual procedure](docs/pt_PT/aceitacao-mc7.md) covers the Local and shared-host scenarios. The candidate is unpublished. The release and CI records below retain their original scope.

## MC6 development

MC6 adds scoped public selectors and an opt-in federation export. The development build retains the MC5 publication authority and experimental budgets. The published release and permanent CI remain unchanged. See TESTING.md for directed checks and ARCHITECTURE.md for the contracts.

## MC5 development

MC5 adds confirmed migration, source administration, per-source and global diagnostics, explicit aggregation and a partial coverage warning. The development tree requires separate acceptance. The historical 1.0.1 publication and CI evidence below remain unchanged.

## MC4 development

The development branch adds schema 3 publication, explicit migration, independent source refresh, shared token handling and provisional resource budgets. Automatic conversion remains disabled. The public view uses only the default source. The historical release and its CI contract remain frozen. See TESTING.md for the separate development checks.

## MC3 development

The maintainer authorized catalog and migration work on base 0d66d35c89b7f096cea7ea56933aa1a7e4317531. The isolated catalog and rollback helper are development components. Activation depends on MC4. This tree is ineligible for public distribution. The publication and validation records below describe the historical releases.

## Official approval and local preparation — 2026-12-23

The maintainer confirmed WordPress.org approval at 12:18 UTC for slug the-gathering-bell. Public SVN revision 3888752 contained empty trunk, tags and assets directories. The local working copy was prepared before the P7 publication recorded below.

The submitted 1.0.1 ZIP was recovered and its SHA-256 verified as 48496a9c8eda517760fa4820e707ca6f69e4eba1f505bc08a3570a1dd703daeb. Its 62 files match approved Git tree 4fbd37fe1d039f24e0fd653f3f780a336f38ea51. The original is preserved under release-artifacts/the-gathering-bell/1.0.1 outside both working copies.

The maintainer authorized eight screenshot captions in readme.txt. Both SVN copies now contain 62 identical files and differ from the submitted distribution only in that readme. The prepared Git tree identity is fba9e83e9b1239ad03fdfcdbf677d0d21a980782, computed without creating a Git commit or tree object. All 32 vendor hashes match. The 12 images remain unchanged. See [the audit](evidence/publication-1.0.1.md) for hashes and screenshot differences. Publication was completed in SVN revision 3888775.

## P7 publication verified — 2026-12-23

The maintainer completed the SVN commit interactively after the initial non-interactive authentication failure. Revision 3888775 was committed by MiguelBraga at 23:16:50 UTC with message Release The Gathering Bell 1.0.1. An independent anonymous export of that revision matched all 136 authorized files and 14 MIME properties. The working copy is clean. Public directory availability remains a separate P8 check.

## P8 public release verified — 2026-12-23

The public WordPress.org listing and API returned HTTP 200 for version 1.0.1. The official download matched all 62 authorized files and 32 vendor hashes. All 12 public graphics matched the authorized assets. A disposable WordPress 7.2 installation on PHP 8.2.29 and MySQL 8.4.0 found the plugin in admin search, installed and activated it, opened Settings and deactivated it. The isolated instance was removed. See [the audit](evidence/publication-1.0.1.md). P9 integrated PR #8 at 21d857b646a6c858821de984ffa64a168756a220, tagged v1.0.1 and published the GitHub release.

## Release 1.0.0
- Runtime revision list2 accepted by the maintainer. On 2026-12-13 the maintainer reported successful real-installation validation, controlled uninstall, clean setup, synchronization, cache expiry/recovery, i18n and responsive checks in WordPress 6.4 / PHP 8.2.29 / Twenty Twenty-Four and WordPress 7.2 / PHP 8.4 / Divi.
- Final distribution candidate: the-gathering-bell-1.0.0-submission-church.zip. The maintainer reported the official readme validator and Plugin Check passed (no errors or warnings requiring justification), then reported submission on 2026-12-13. The directory review response is not available in this repository. Do not claim approval, assigned slug, publication date or public installability.
- Main baseline inspected for this handoff: a5c146ed33e79271b5d5357d1aaf77a447e085a7. The published repository includes the corrected church directory tag and the artwork licensing declaration. The original handoff did not compare the submitted archive. See the later local verification below.
- Keep the 1.0.0 distribution frozen; no new functionality, design alterations, dependency changes or release metadata updates until expressly authorized. Review requests and security/compatibility defects may be handled in separately approved tasks.
- Source code is public; SECURITY.md is finalized and the maintainer confirmed private vulnerability reporting enabled. Reporter-side form still not independently tested.
- Identity is approved: Deep Blue #0B3D6E, Warm Gold #D4A73A, Soft Ivory #F9F5E8, Charcoal #334155 and Stone #D9D6CC. Maintainer confirmed GPL-2.0-or-later distribution of official icons, banners and screenshots. Brand source and final 12-file SVN assets ZIP were prepared outside the repository. Eight screenshots and a separate readme proposal were accepted in the conversation; verify actual files before publishing, do not assume they are already committed.
- Intended slug the-gathering-bell; both domain registrations deferred. No official v1.0.0 tag should be created before the final reviewed package is identified and the maintainer authorizes release.

## Codex baseline (2026-12-15)
- On Windows, Codex used Local PHP with process-only OpenSSL, a dedicated Python environment, sandboxed Playwright Chromium and Node.js. The [automated validation](evidence/validation.md) at commit `e9820b3f2f6f9a6fc3a5db2d5b158989846597ae` passed 173/173 checks and 10/10 syntax checks. See [setup and limits](TESTING.md).
- [Local provenance](evidence/release-provenance.md) confirmed all 61 candidate files against Git and all 32 third-party hashes. WordPress.org receipt of those exact bytes and official approval remain unconfirmed.

## A3 completed — unified development validation (2026-12-15)

A3.1 defined the architecture. A3.2 added development dependency pins and environment diagnostics. A3.3 introduced a shared Chromium launcher. A3.4 unified product checks and reporting. A3.5 covered technical review, validation and documentation. A3.5.1 enforced Python child assertions and final Git cleanliness. A3.6 committed and validated the infrastructure on a clean checkout and opened [PR #3](https://github.com/miguelbraga/the-gathering-bell/pull/3).

PR #3 integrated development commit `4b5d0b84adb3ff43bc44feb7761a523088dceb49` into `main` through merge commit `b5eb18dd1b47d7cdefd2b525f832dc35a9fefee5`. Local `main` advanced by fast-forward to match `origin/main`. The working tree and index were clean, and `dev/unified-validation` was retained locally and on GitHub.

The [post-merge Windows run](evidence/validation.md#post-merge-validation-of-pr-3) passed 57 infrastructure tests and 183 product checks. All 61 files in the frozen 1.0.0 tree `25559f3659714e5fca30084717b311857b01d4e1` were preserved. WordPress.org approval and publication still await official confirmation. See the [roadmap](ROADMAP.md) for outstanding issues and the proposed A4 work.

## A4.0 completed — process supervision before CI (2026-12-16)

[PR #5](https://github.com/miguelbraga/the-gathering-bell/pull/5) integrated A4.0.1 and A4.0.2 in `b5fdaaa6f17e751eff9baafe6238a0bf5c933ff2` and the A4.0.3 test portability fix in `01c2022a6c75d0adcc24bd3fb8cef766b3a34e48`. The merge commit is `90d72fb83b8b217ee3683c93382a8cb3024c2da5`.

The [Windows post-merge run](evidence/validation.md#post-merge-validation-of-pr-5) passed 250/250 checks, including 67 infrastructure unit tests and 183 product checks. Independent Linux evidence covers 67/67 unit tests and three real supervisor scenarios. Full product validation on Linux and macOS remains pending.

All 61 installable paths and physical SHA-256 hashes were preserved. The frozen 1.0.0 tree remains `25559f3659714e5fca30084717b311857b01d4e1`. A4.1 is the next stage and requires separate authorization. See the [roadmap](ROADMAP.md#process-supervision-and-ci-preparation-after-a40) for pending issues.

## WPR-006 architecture investigation closed

The WPR.3.5.2.2-A series evaluated an owned SQL connection and a single authoritative aggregate. The final R3 proof passed 8/8 scenarios on Windows with WordPress 6.4, PHP 8.2.29, MySQL 8.4.0 and MariaDB 10.11.18 in disposable installations. It demonstrated a durable write without committing or rolling back an existing WordPress transaction, authoritative reads despite stale in-process option cache, refusal after a lease expired while waiting for an actual row lock, and enforcement of revocation, deactivation and installation identity transitions. R2 established that wpdb can replay a conditional write after a lost response, return zero after the first write was applied, and report a write that is later rolled back in an ambient transaction.

The final proof used a dedicated connection to a known IPv4 loopback primary. Persistent object caches, production routing and TLS, Linux and the actual plugin lifecycle hooks remain unverified. These experiments used fictitious data and did not integrate the adapter into the plugin. The architectural investigation ends at R3. The later implementation uses the existing WordPress connection within the reduced scope approved for 1.0.1. A4.3.4.2 remains suspended.

## 1.0.1 review candidate

WPR-009 is approved. The five administrative handlers that change state require an exact POST method before the existing capability and action-specific nonce checks. Other methods receive HTTP 405 with Allow: POST. Public REST, GET/HEAD fallback and admin_init maintenance retain their existing contracts. The focused PHP run passed 276 checks, including 25 new groups. The loopback HTTP fixture passed 27 checks using simulated WordPress services.

The maintainer approved preserving a valid snapshot during synchronization and transient provider failures. When the plugin observes a revocation, that request omits the snapshot and attempts to persist invalidation. If the first write cannot be confirmed, it can retry once with the same lease revision and without another provider request. A confirmed change fences old workers. Failure never renews the previous timestamp. If both attempts fail, other requests may serve the previous snapshot until its original expiry or a later confirmed invalidation. This residual risk is accepted for the supported hosting context. WPR-006 is implemented, validated and approved within this scope. The full 1.0.1 acceptance gates still apply. The directed PHP suite passed 291 checks, including original expiry, one-write recovery, concurrent stop and public projection. Both HTML fallback fixtures excluded private values. Disposable WordPress 6.4 installations on MySQL 8.4 and MariaDB 10.11 passed the upgrade from the historical code, deactivation, rollback, reactivation and uninstall scenarios, with third-party settings and cron intact. The lifecycle harness switched code between fresh CLI processes and exercised the activation and deactivation hooks. It did not install a release ZIP or contact Google.

WPR-007 and WPR-008 are implemented and approved. The WPR-007 and WPR-008 commit is c49c48e8cb1c633b634763f6330f6c72597007b0. Directed tests cover native cron callbacks, manual and on-demand synchronization with a simulated provider, expiry, retry timing and pagination limits. The bilingual privacy guidance is registered in the WordPress editor and documented in both languages. Validate HTTP methods, roles, nonces, fallback, CORS and credential path policy in disposable WordPress installations. Keep reproducible HTTP/CORS coverage and verify the filesystem cases unavailable on the reference Windows host. The validation run below records the checks completed and the acceptance work still pending. Preserve the historical 1.0.0 validation profile and distribution. Packaging and submission require separate authorization.

The WPR.2 candidate run passed 305 PHP regression checks, 99 Chromium checks, four translation checks, the four uninstall modes and seven PHP plus four JavaScript lint checks. A separate path suite passed 49 cases and 220 assertions. WordPress 6.4 and 7.2 disposable installations validated the HTTP and CORS contracts, roles and nonces, local provider simulation, cache behavior, WP-Cron hook and bilingual privacy editor. Lifecycle and concurrency passed on the disposable SQL matrix. Plugin Check 2.2.0 reported zero errors after tightening the publication include guard, with five explained static warnings and five passing runtime checks per WordPress version. The official readme validator reported three informational notes and no errors or warnings. The historical infrastructure suite passed 67/67 on the frozen tree.

The candidate may enter 1.0.1 preparation after review of the local guard correction. Final acceptance still requires the pending credential filesystem cases, the authorized version metadata and exact distribution validation, and separate authorization for a real Google service test if required. The historical coordinator remains tied to 1.0.0. The version and historical ZIP have not been changed.

## Remaining publication work
1. Obtain WordPress.org response and follow reviewer instructions. If approved, verify assigned slug and SVN access.
2. Recover and verify the approved artwork package, editable artwork sources and captions. Integrate the Screenshots section in coordination with review, validate exact readme/ZIP and keep source/distribution aligned.
3. Publish through SVN after authorization and required confirmation; check the public listing, actual download and installation. Tag and release the corresponding GitHub revision only when authorized.
4. Announce publicly only after actual availability. Follow support and security channels.

## Evidence and limits
See evidence/validation.md, RELEASE-CHECKLIST.md, CHANGELOG.md, dependency-audit/DEPENDENCY-AUDIT.md and sbom.cdx.json. Earlier pending statements in the evidence log are historical; later maintainer-reported acceptance supersedes them. The real-environment results were reported, not reproduced during this handoff. Full security/accessibility certification, independent upstream build reproduction, complete SBOM schema validation, exhaustive browser/theme and multisite testing are not claimed. The Local native CA MU helper is separate from the plugin.

This file supersedes older publication-status wording in README.md, RELEASE-CHECKLIST.md and PUBLICATION-NEXT-STEPS.md; use those documents for their procedures and evidence, not as live status. Update this status when the maintainer confirms a state change.

## 1.0.1 final technical acceptance

The maintainer accepted candidate commit 28e5293429f5593e971fe6915a6d52580ad1f70d and installable tree 4fbd37fe1d039f24e0fd653f3f780a336f38ea51. The candidate ZIP SHA-256 is 48496a9c8eda517760fa4820e707ca6f69e4eba1f505bc08a3570a1dd703daeb. Directed Linux credential-path checks and the live Google test passed within the limits recorded below. Native Windows symlinks remain unverified. The later official approval and local publication preparation are recorded above. Publication remains a maintainer-controlled action.

## P10 closure

P1–P10 are complete following integration of the closure documentation. Technical release closure is complete. Public announcements remain pending maintainer approval and publication. The published plugin tree remains frozen.

## A4.3.4.2 resumed — 2026-12-24

The maintainer authorized isolated Windows PR validation against the
1.0.1 closure baseline. The internal trigger, failure and recovery trials
passed. The external-fork policy trial remains pending. See
[CI evidence](evidence/ci-a4342.md). No change was integrated into main.

## A4.3.5 proposal

The maintainer conditionally accepted A4.3.4.2 with external-fork
validation pending. The [permanent CI proposal](docs/ci-permanent-proposal.md)
records the proposed contracts and acceptance criteria. Implementation
and activation remain unapproved.

## A4.3.5 implementation

The maintainer authorized implementation on the experimental PR branch.
Release and candidate contracts are separated in `tools/ci-contract.json`.
The workflow remains restricted to the experimental base. External fork
validation remains pending. See [the design](docs/ci-permanent-proposal.md).

## A4.3.5.1 contract correction

The coordinator now uses an immutable validation context per invocation.
Both release and candidate full local runs passed 423 checks each while
preserving the published tree. See [CI evidence](evidence/ci-a435.md).
