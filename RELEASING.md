# Release procedure (human-controlled)

For the verified 1.0.1 publication, see [PROJECT-STATUS.md](PROJECT-STATUS.md) and [PUBLICATION-NEXT-STEPS.md](PUBLICATION-NEXT-STEPS.md). The 1.0.0 procedures below are historical. Publication requires express authorization.

Use PROJECT-STATUS.md for live-as-recorded state, RELEASE-CHECKLIST.md and PUBLICATION-NEXT-STEPS.md for historical evidence and procedures. The review-pending statements below describe the historical 1.0.0 process. Plugin Check alone does not establish approval.

## During review
- Preserve the exact submitted package and its version; do not replace it silently with a newly generated archive. Capture the official review message, identify the requested change, agree scope, and use an isolated branch.
- If a reviewer requires corrections, update relevant code, docs and tests only, validate affected behavior on staging, confirm readme and Plugin Check, compare distribution to source, and obtain maintainer approval before resubmission.
- Keep graphic assets separate. The approved screenshot captions were subsequently added to the published 1.0.1 readme. Coordinate incorporation with review; validate the updated exact readme and ZIP. Verify the 12 approved assets and corresponding editable source/licensing before publication.

## Preserving the 1.0.0 submission

Keep the original `the-gathering-bell-1.0.0-submission-church.zip` unchanged and use the [local provenance record](evidence/release-provenance.md) for its SHA-256, equivalent commit and tree. Compare the archive digest to identify the original ZIP. Compare uncompressed paths and bytes to Git blobs to establish content equivalence. Equal contents alone cannot prove binary ZIP identity.

The audited Windows checkout converted LF to CRLF in all 32 third-party files despite a clean Git status. Git blobs and the submitted candidate matched the audited hashes. The current packager reads working files, including local additions, and retains variable metadata. Check paths and hashes independently before accepting any future package. Controlled input selection and reproducible packaging remain proposals.

## Preparing an approved candidate
1. Identify exact commit and authorized version. Review diffs, migration compatibility, security, accessibility, translations, license notices and dependency changes; apply version metadata consistently only when authorized.
2. Run TESTING.md applicable checks and actual staging acceptance. Record evidence with limitations. Confirm official readme validation and Plugin Check for the actual candidate.
3. Run python tools/package.py. Verify archive contains only the-gathering-bell/ plugin files, no credentials, private data, tests, CI files or directory artwork. Check filenames, content and checksum; compare with the accepted source commit. Preserve original reviewed ZIP and SHA-256. ZIP integrity alone is not release acceptance; script is not deterministic at byte level yet.
4. Confirm maintainer approval and WordPress.org response. Intended slug the-gathering-bell is not confirmed until assigned. Do not publish or tag before approval.

## WordPress.org distribution
Follow official SVN instructions received by the maintainer. Trunk and tags/1.0.0 contain the plugin contents, with the plugin entry file directly inside each; directory artwork belongs in assets/ alongside trunk and tags. Use icon-128x128.png, icon-256x256.png, banner-772x250.png, banner-1544x500.png and the eight consecutively numbered screenshots matching the readme. Keep corresponding artwork source available under ARTWORK-LICENSE.md, subject to verified rights. Do not include production screenshots or sensitive metadata.
Confirm readme Stable tag, exact approved files, SVN changes and any release confirmation requirements. Only the maintainer or explicitly authorized operator may perform actual submission, SVN commit or release confirmation. Never assume public availability merely from a commit. Verify the listing, download, version, images and installation.

## GitHub and announcement
After confirming the actual public distribution, tag v1.0.0 at the matching source commit (not an unrelated docs-only commit if runtime differs) and create release notes with verified link, artifact/checksum if approved, and known limitations. No tag or release without explicit authorization. Announce only when the listing is available and installable. Track feedback and private security reports responsibly.

Official references:
- https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/
- https://developer.wordpress.org/plugins/wordpress-org/how-to-use-subversion/
- https://developer.wordpress.org/plugins/wordpress-org/plugin-assets/
- https://wordpress.org/plugins/developers/readme-validator/
Verify current instructions and account state at publication time. Do not invent dates, assigned slugs, approval or published artifacts.
