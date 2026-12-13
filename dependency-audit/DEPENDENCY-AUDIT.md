# The Gathering Bell — dependency audit update

Target: validated 0.9.2 / FullCalendar 7.1.5. Date: 2026-12-12.

## Findings

- Four npm archives match the exact SHA-512 SRI values in the supplied FullCalendar source lockfile. Package names, versions and original license notices verified.
- FullCalendar Standard and identified runtime dependencies Preact 10.29.8, temporal-polyfill 1.0.7 and temporal-utils 1.0.4 declare MIT. The notices are copied verbatim into THIRD-PARTY-NOTICES.txt. FullCalendar's license matches the source archive and plugin. All 32 upstream files match the distribution archive.
- temporal-spec 1.0.1 is Apache-2.0; its LICENSE also attributes TypeScript-derived portions to Microsoft. Both JS entry points are empty. No .d.ts files are shipped in the plugin. The license is retained as audit evidence, not as a shipped runtime dependency.
- FullCalendar's date environment imports the Instant, PlainDateTime and ZonedDateTime functional entry points. Static imports/reexports of these three exact package entry points resolve to the basic native/shim implementation and temporal-utils. The traversal does not reach exoticCalendars.js, exoticCalendars-utils.js, classApi-full.js, or temporal-spec. See evidence/verification.json. Distinctive extended-calendar identifiers/constants were not found in any shipped vendor JS. Positive temporal-utils and Temporal runtime markers were found.
- This is stronger evidence against incorporation of the extended calendar code flagged by the automated, unreviewed Debian report on 1.0.6. It is not a definitive analysis of every derived algorithm. The npm package's MIT declaration does not itself settle potential upstream third-party rights.

## Assessment

No identified license incompatibility in the audited distributed runtime. Retain GPL-2.0-or-later for the plugin. The original notices for identified dependencies are ready to integrate into the release. Do not copy entire npm archives or type declarations into the installable plugin. Keep audit evidence and SBOM with development documentation; the SBOM deliberately retains an incomplete composition classification.

## Limits and release actions

No independent rebuild, complete source-to-bundle module attribution, cryptographic upstream signature validation, legal certification, or WordPress.org review was performed. Static analysis is limited to the specified entries, literal imports and markers. SBOM JSON and references checked, not validated against the full CycloneDX schema. If exact binary-level assurance is required, reproduce the upstream build with the locked dependencies and inspect emitted module metadata. No runtime code or original 0.9.2 ZIP changed. Integrate the notice file when preparing 1.0.0; keep original vendor LICENSE and publish source links/build instructions. Verify any newly added assets separately.

References: https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/ ; https://developer.wordpress.org/plugins/wordpress-org/common-issues/ ; https://apache.org/licenses/GPL-compatibility.html ; https://github.com/fullcalendar/fullcalendar/tree/v7.1.5 ; https://dfsg-new-queue.debian.org/reviews/node-temporal-polyfill (unreviewed lead on 1.0.6).
