# Release gates — 1.0.0

This checklist records the historical 1.0.0 gates. The maintainer confirmed official approval for 1.0.1 on 2026-12-23. See [PROJECT-STATUS.md](PROJECT-STATUS.md) and [PUBLICATION-NEXT-STEPS.md](PUBLICATION-NEXT-STEPS.md) for the current preparation and outstanding decisions.

Status 2026-12-13. Technically accepted by the maintainer; not a public release.

| Gate | State / evidence |
|---|---|
| Acceptance | Author reported 41/41 (0.5.0), 36/36 (0.9.1), 9/9 (0.9.2); no errors or unjustified warnings in Plugin Check 0.9.2. |
| Real test environment | WordPress 7.2 / PHP 8.4 / Divi, author report. |
| Minimum compatibility | Author reported 29/29 on 0.9.2 with corrected Portuguese MO: WordPress 6.4 / PHP 8.2.29 / MySQL 8.4.0 / Twenty Twenty-Four, Local Windows, separate Native CA MU plugin with TLS validation. The helper is not distributed. |
| Final ZIP | 1.0.0 prepared with version metadata, corrected MO, legal notices and narrow list layout fix; author confirmed final acceptance and Plugin Check in both environments, including controlled uninstall and clean installation. |
| Responsive list | 55 Chromium scenarios on five bundled themes, 280–1024 CSS px; author approved mobile presentation; 25 additional spacing checks recorded; other browsers not exhaustively tested. |
| Additional compatibility | Other WP/PHP combinations, MariaDB, persistent object caches, other browsers and themes not exhaustively tested. Network activation unsupported. |
| Security | Previously tested scenarios passed; no certification. Use current security-supported WordPress/PHP. PHP 8.2 security support ends 2026-12-31. |
| Accessibility | User acceptance passed keyboard/zoom/screen reader cases; broader WCAG 2.2 AA audit incomplete. |
| Vendor provenance | Author reports official download; 32 distributed files match supplied archive; four npm archives match source lockfile hashes; original identified runtime notices integrated. No independent reproduction of compiled bundle. See dependency-audit/. SBOM not fully schema-validated. |
| Documentation | Bilingual guide, reference, FAQ and release notes updated to clarify uninstall and legacy reimport. Review exact Google Cloud screens and support policy. |
| Identity | Revised vector identity supplied and uniform palette validated; directory icons and banners prepared. Maintainer confirmed rights and GPL-2.0-or-later distribution of official icons, banners and screenshots on 2026-12-13; see ARTWORK-LICENSE.md. Final screenshot files and source artwork distribution still to be verified. |
| Public repository | Public source pushed and initial commit 4dfe136abcc91daae883ee7a6f7aa951be4b405f verified with 111 files on 2026-12-13. Maintainer screenshot confirms private vulnerability reporting enabled; SECURITY.md finalized. Reporter-side form not independently tested. |
| WordPress.org account | Confirmed miguelbraga; Contributors header added. |
| Domains/brand | Maintainer elected to defer both domain registrations. Slug not reserved. |
| Submission | Maintainer reported submission of the 1.0.0-submission-church ZIP to WordPress.org on 2026-12-13 after a successful readme validation and Plugin Check. Official review pending; respond to review and confirm assigned slug. |

References: https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/ and https://developer.wordpress.org/plugins/wordpress-org/how-your-readme-txt-works/ . Artwork stays outside the installable distribution. Passing Plugin Check does not grant approval.
