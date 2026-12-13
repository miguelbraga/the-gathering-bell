# Release gates — 1.0.0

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
| Identity | Maintainer confirms vectorization completed; vector files not supplied in this session. Export licensed directory assets and capture real fictional-event screenshots. |
| Public repository | Public source pushed and initial commit 4dfe136abcc91daae883ee7a6f7aa951be4b405f verified with 111 files on 2026-12-13. Maintainer screenshot confirms private vulnerability reporting enabled; SECURITY.md finalized. Reporter-side form not independently tested. |
| WordPress.org account | Confirmed miguelbraga; Contributors header added. |
| Domains/brand | Maintainer elected to defer both domain registrations. Slug not reserved. |
| Submission | After the remaining gates, submit final ZIP at https://wordpress.org/plugins/developers/add/; respond to review; use assigned slug. |

References: https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/ and https://developer.wordpress.org/plugins/wordpress-org/how-your-readme-txt-works/ . Artwork stays outside the installable distribution. Passing Plugin Check does not grant approval.
