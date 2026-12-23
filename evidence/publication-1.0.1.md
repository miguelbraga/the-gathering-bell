# 1.0.1 local publication audit

Date 2026-12-23. Public SVN revision 3888752 was checked out anonymously. Publication was verified at revision 3888775.

## P8 public release verified — 2026-12-23

The public listing and plugin information API returned HTTP 200. The API reported The Gathering Bell, slug the-gathering-bell, version 1.0.1, WordPress minimum 6.4, PHP minimum 8.2, tested up to 7.2, author Miguel Braga and the expected official download URL.

The listing displayed the description, installation instructions, changelog and eight screenshots with their approved captions. The two icons, two banners and eight screenshots returned HTTP 200 and matched the authorized PNG bytes.

The official ZIP SHA-256 is dc1b69ad77bce9f259a46d0a7da5cf890bc49968b65c6960861de6c1ee737242. It is preserved under release-artifacts/the-gathering-bell/1.0.1 as the-gathering-bell.1.0.1-wordpress-org.zip. ZIP inspection found 81 entries, 62 files, no unsafe paths, duplicates or links, and valid CRCs. All 62 files matched the authorized distribution byte for byte, including all 32 vendor hashes.

In a disposable WordPress 7.2, PHP 8.2.29 and MySQL 8.4.0 instance, admin search found version 1.0.1. Directory installation, activation, Settings access and deactivation succeeded. The first download attempt failed on local TLS trust. A test-only adapter used the existing Windows public root certificates alongside the WordPress bundle with TLS verification enabled. Installation then passed. No Google credentials or calendar were configured. The temporary instance was stopped and removed. No full functional or security suite was repeated.

SVN was not modified. Public announcement and P9 were not started.

## P7 publication verified

The initial non-interactive commit attempt failed with E215004. The maintainer subsequently completed the commit in a local interactive terminal. Public SVN log confirmed revision 3888775, author MiguelBraga, date 2026-12-23T23:16:50.548354Z and message Release The Gathering Bell 1.0.1.

An independent anonymous export pinned to revision 3888775 matched all 136 local authorized files byte for byte. The export contained 62 files in trunk, 62 in tags/1.0.1 and 12 in assets. All 14 MIME properties matched. The readme SHA-256 remained 0062a9e6364cecf5e3a8da7855c307ac90fc485ec53c9615f703cd7f994c5c19.

Local SVN status was clean after publication. The working-copy root retains its earlier base revision, while committed children are at the new revision. Public directory availability and installation remain for P8.

## Submitted distribution

The historical ZIP was recovered at the original Codex artifact location and copied unchanged to the sibling release-artifacts/the-gathering-bell/1.0.1 directory. Its SHA-256 is 48496a9c8eda517760fa4820e707ca6f69e4eba1f505bc08a3570a1dd703daeb. ZIP CRC checks passed and all 62 files match approved Git tree 4fbd37fe1d039f24e0fd653f3f780a336f38ea51. The submitted readme SHA-256 is b61b73ea276268167ed823baad1e57f3157fe9cbca89ca8c0144f52dcfa401f9.

## Prepared distribution

Only readme.txt differs from the submitted ZIP. The authorized change adds the eight approved captions in a Screenshots section. Both SVN copies contain 62 byte-identical files. The prepared Git tree identity fba9e83e9b1239ad03fdfcdbf677d0d21a980782 was computed from the original tree and the new readme blob without writing a Git object. The new readme Git blob is 1ad7f6f07e9d7c42495e26e5277cac3b9c48083b and its SHA-256 is 0062a9e6364cecf5e3a8da7855c307ac90fc485ec53c9615f703cd7f994c5c19.

The readme is 9566 UTF-8 bytes with Stable tag 1.0.1, WordPress minimum 6.4 and PHP minimum 8.2. The eight consecutively numbered captions match screenshot-1.png through screenshot-8.png under the WordPress directory conventions. Validation was local and structural. No official validator submission was made. Both copies retain all 32 vendor manifest hashes. The manifest SHA-256 is 00047f0e3175a333fbcf897e96ac80cbe8bae53f9c7f501f9758318d974b8114.

## Artwork inventory

PNG signatures, chunk CRCs and dimensions were checked. The four icons and banners match the local graphics archive. The eight screenshots match the local numbered PNGs and were visually reviewed against the caption proposal. Screenshots 5–8 show 1.0.0. The maintainer authorized GPL-2.0-or-later distribution as recorded in ARTWORK-LICENSE.md. The original AI matches the launch kit source.

| File | Dimensions | SHA-256 |
| --- | --- | --- |
| banner-1544x500.png | 1544 × 500 | 58a274089d7754b807311376a6920a45860b9a73126cb56755c36495ed43589f |
| banner-772x250.png | 772 × 250 | 8d572078c415689719aec140793e9bd1e3e9780c84d49d4d9c35ca198a666a13 |
| icon-128x128.png | 128 × 128 | 3f36655b9917208a838edfeb17f87d694ac858f7f8a7f94d3ffad9858d67b667 |
| icon-256x256.png | 256 × 256 | 09170e38a1ccb4d8cd3225b34a40c091dd5d298e0f33c88959c7b0256d5bc4e8 |
| screenshot-1.png | 1390 × 1373 | b72c2a0fe26e0767a056fafde7abb009aad17baa856f0db237a6752432f7f111 |
| screenshot-2.png | 1373 × 2444 | cbcb6d5bb0fe584246eeed161ff5cbe657036a3c0277ad195b4b866a2b29fd4d |
| screenshot-3.png | 764 × 995 | 3005af6514685ba1c1d9ae113fd5179b5ea758f66f69f6332c02ab8b51e5e6d4 |
| screenshot-4.png | 1368 × 678 | 4c76afc252eec86ee4ece33aa3691f2a34e0820ae4ef1bc82882b506946633d4 |
| screenshot-5.png | 1711 × 1229 | d3ea1fcdf7c7198787c7054096822a6dc2365677cb22fcc7008f4eedb9b18535 |
| screenshot-6.png | 1711 × 1736 | 9833807408ca21696cde3576777fbb13a284c929324f9beef3c27c530ec643dc |
| screenshot-7.png | 1693 × 1420 | ba680d4cd359ac859ba8535d9aa59983bef0af1535c01111c5940fd08221cc03 |
| screenshot-8.png | 922 × 1466 | 9a1e2cf67d87a31e7b1ea853fbc7ee1a324badb1bb0babce0237b2ea494b7adf |

## Screenshot representativeness

The administrative screenshots were compared with the 1.0.1 source and the 1.0.0 tree. No images were replaced. All four retain the historical 1.0.0 version label where visible.

- Screenshot 5 still shows the calendar name, ID, interval, cache age, horizon, time zone and on-demand settings. The ID help now refers to the calendar ID constant, and the settings page adds privacy guidance. An invalid saved ID can also show a conditional disable option.
- Screenshot 6 retains the appearance page and its controls in the source.
- Screenshot 7 retains the shortcode generator page and script in the source.
- Screenshot 8 retains the diagnostic labels and actions. Values come from the revised publication state and can differ with configuration and synchronization status.

This was a static source comparison with the existing images. No new visual or functional WordPress test was run.

## SVN and limits

The working copy contains local additions only. The PNG files have svn:mime-type image/png and the two MO files have application/octet-stream. No svn:eol-style or svn:keywords properties were set. The diff was checked for credential assignment and private-key markers without displaying matching content. This limited scan does not certify absence of secrets.

Public HEAD requests returned HTTP 200 for the project and FullCalendar GitHub links, Google terms and privacy, and GNU license. API endpoints were not invoked. No functional or security suites were repeated because the plugin bytes match the accepted tree. SVN write access remains unverified.

## P9 and P10 closure

P9 verified PR #8 merged at 21d857b646a6c858821de984ffa64a168756a220, tag v1.0.1 and the GitHub release. The attached official ZIP digest is dc1b69ad77bce9f259a46d0a7da5cf890bc49968b65c6960861de6c1ee737242. The installed tree is fba9e83e9b1239ad03fdfcdbf677d0d21a980782. P10 checked installation, documentation, support and private reporting links by HTTP HEAD (200). The private form may require authentication; no report was submitted. Announcements were drafted only.
