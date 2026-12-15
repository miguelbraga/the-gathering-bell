# Project status

Snapshot: 2026-12-15. Owner: Miguel Braga. Product: The Gathering Bell, an independent open-source Catholic Pastoral Calendar for WordPress. Repository: miguelbraga/the-gathering-bell. The repository is the durable reference for project context; this status is a dated snapshot, not an external approval check.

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

## Remaining publication work
1. Obtain WordPress.org response and follow reviewer instructions. If approved, verify assigned slug and SVN access.
2. Recover and verify the approved artwork package, editable artwork sources and captions. Integrate the Screenshots section in coordination with review, validate exact readme/ZIP and keep source/distribution aligned.
3. Publish through SVN after authorization and required confirmation; check the public listing, actual download and installation. Tag and release the corresponding GitHub revision only when authorized.
4. Announce publicly only after actual availability. Follow support and security channels.

## Evidence and limits
See evidence/validation.md, RELEASE-CHECKLIST.md, CHANGELOG.md, dependency-audit/DEPENDENCY-AUDIT.md and sbom.cdx.json. Earlier pending statements in the evidence log are historical; later maintainer-reported acceptance supersedes them. The real-environment results were reported, not reproduced during this handoff. Full security/accessibility certification, independent upstream build reproduction, complete SBOM schema validation, exhaustive browser/theme and multisite testing are not claimed. The Local native CA MU helper is separate from the plugin.

This file supersedes older publication-status wording in README.md, RELEASE-CHECKLIST.md and PUBLICATION-NEXT-STEPS.md; use those documents for their procedures and evidence, not as live status. Update this status when the maintainer confirms a state change.
