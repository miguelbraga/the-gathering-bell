# Publication handoff — 1.0.1

## Local preparation — 2026-12-23

The maintainer confirmed official approval at 12:18 UTC. Public SVN revision 3888752 contained only empty trunk, tags and assets directories. The initial public SVN revision was 3888752.

The historical ZIP was recovered and its SHA-256 verified. An identical copy is preserved in the sibling release-artifacts/the-gathering-bell/1.0.1 directory. Its 62 files match the submitted Git tree 4fbd37fe1d039f24e0fd653f3f780a336f38ea51.

The prepared trunk and tags/1.0.1 are byte identical. Only readme.txt differs from the submitted distribution, by the authorized addition of eight screenshot captions. The computed prepared tree identity is fba9e83e9b1239ad03fdfcdbf677d0d21a980782. The 32 vendor hashes and 12 graphic assets were verified. See [the audit](evidence/publication-1.0.1.md) for details.

## Approved captions

1. Monthly pastoral calendar with fictional community events.
2. Weekly calendar with timed events and an all-day event.
3. Responsive mobile list view, grouping events by date.
4. Event details with date, time and location.
5. General settings and Google Calendar configuration.
6. Calendar themes and appearance customization.
7. Built-in shortcode generator.
8. Synchronization diagnostics.

## P7 publication verified

After an initial non-interactive authentication failure, the maintainer completed the commit locally. SVN revision 3888775 was authored by MiguelBraga at 2026-12-23 23:16:50 UTC with message Release The Gathering Bell 1.0.1.

An independent anonymous export of revision 3888775 matched the authorized content byte for byte. It contained 62 files in trunk, 62 in tags/1.0.1 and 12 in assets. All 14 MIME properties matched. The working copy is clean. No further SVN commit is required.

Historical P7 note. P8 subsequently verified listing and installation.

## P8 public release verified

The public listing and API returned version 1.0.1. The official ZIP matched all authorized files. Search, installation, activation, Settings and deactivation passed in a disposable WordPress instance. The audit records hashes and the local TLS setup. No SVN write or public announcement was made. GitHub consolidation is recorded separately from WordPress.org publication.

## Historical 1.0.0 handoff

The approved list2 runtime is unchanged. WordPress.org contributor: `miguelbraga`. GitHub owner: `miguelbraga`. Public repository: https://github.com/miguelbraga/the-gathering-bell (initial source push verified on 2026-12-13, commit 4dfe136abcc91daae883ee7a6f7aa951be4b405f, 111 files). The two domain registrations are deferred. The maintainer confirms vectorization, but no final vector file has been supplied for export.

## Before submission
1. Completed: public repository created and initial source commit verified. Do not upload credential files or the production database.
2. Private vulnerability reporting enabled according to maintainer screenshot; SECURITY.md finalized. Independently confirm the reporter-side form and check account contact information. Do not submit a fake vulnerability report.
3. Verify that the GitHub link in readme.txt and the upstream source links work publicly. Validate the exact readme at https://wordpress.org/plugins/developers/readme-validator/ and run Plugin Check on the final ZIP. The short readme is under 10,000 bytes; the previous extended text is preserved in docs/en/reference.txt. Local static checks do not replace the official validator.
4. Submit the exact ZIP at https://wordpress.org/plugins/developers/add/ using the confirmed WordPress.org account. Respond to review requests. The intended slug is not reserved; check the assigned slug before publishing. Do not tag an official release until the reviewed package is final.
5. After approval, follow the SVN instructions and upload separately the licensed directory assets (128/256 px icons, 772x250 and 1544x500 banners, real screenshots with fictional data). Keep source and distribution synchronized and tag v1.0.0. Domains and an external website are optional.

Historical 1.0.0 handoff. Official 1.0.1 publication supersedes this pending state.

## Current state — P10

P1–P9 complete. WordPress.org revision 3888775 and [GitHub release v1.0.1](https://github.com/miguelbraga/the-gathering-bell/releases/tag/v1.0.1) are verified. PR #8 merged at 21d857b646a6c858821de984ffa64a168756a220. P10 closes documentation and prepares announcements for maintainer review.
