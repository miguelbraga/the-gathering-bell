# MC8.7.2.4-R1 — Plugin Check findings

## MC8.7.2.4-R1.5 — Maintainer decision

On 30 December 2026 the maintainer technically accepted MC8.7.2.4 within the available checks. The following PASS results are operator confirmations, separate from the automated tests below.

| Step | Confirmed result |
| --- | --- |
| MC8.7.1 | Original ZIP integrity at 21:58:03 UTC |
| MC8.7.2.1 | Five backup preparation criteria |
| MC8.7.2.2 | Eight installation criteria |
| MC8.7.2.3 | Sixteen configuration preservation criteria |
| R1.1 | R1 ZIP integrity at 22:34:37 UTC |
| R1.2 | Six update criteria |
| R1.3 | All 67 installed files matched R1 and fifteen directed functional criteria passed |
| R1.4 | Plugin Check 2.2.0 reported zero errors and zero warnings with all categories and unchanged options, without interruptions or fatal errors |

The original run reported eight errors and seven warnings. Runtime checks were unavailable. No comprehensive security or accessibility conclusion follows. The local read-only comparison independently matched all 67 installed files byte for byte and the working tree after LF normalization. The consolidated Git tree in bf7d022 matches R1. The original and corrected ZIPs were preserved.

Backup restoration remains untested. Windows symbolic link and realpath-cache cases remain incomplete. MC7 evidence covers its original profile. MC8 validation contract integration, UAT-005 identification, manual accessibility, real Divi integration and PTISP rollback remain pending. The [next step](../docs/pt_PT/aceitacao-mc8.md) is MC8.7.2.5.

## Provenance

Branch codex/mc8-ux-accessibility, HEAD 6fccce3407e08c03d151c56546e7cb5956710534. The index was empty. The [MC8.7.1 documentation](mc8-candidate.md) remains uncommitted. Before editing, all 67 installed files in WordPress Local matched the original ZIP byte for byte. All 67 working files matched after LF normalization. No paths were missing or extra. The original SHA-256 and tree c05a211b7eceb3886c6648748a7d5bbeaca178ae were independently verified. These checks establish the source of the line numbers below.

The original 15 findings were reproduced on a temporary extraction using the bundled PHPCS and both Plugin Check configurations. The table uses original source coordinates. Each row passed the targeted static retest on the extracted R1 archive.

## Findings

E = WordPress.Security.EscapeOutput.OutputNotEscaped. U = WordPress.Security.ValidatedSanitizedInput.MissingUnslash. S = WordPress.Security.ValidatedSanitizedInput.InputNotSanitized. N = WordPress.Security.NonceVerification.Missing. D = compliance deficiency without demonstrated vulnerability. F = demonstrated false positive. Paths are relative to the plugin root.

| File and original line:column | Rule | Class | Cause and treatment | Evidence | Result |
| --- | --- | --- | --- | --- | --- |
| includes/class-catalog-admin.php 107:74 | E | D | The field key selects only text or color. Escape the type at emission with esc_attr. | MC8 settings inputs | PASS |
| includes/class-catalog-admin.php 107:84 | E | D | The validation fragment was a fixed string or empty. Emit the literal pattern and spellcheck attributes only for the Google ID. | MC8 settings validity and attribute checks | PASS |
| includes/class-display.php 175:53 | E | D | The label target is derived from the fixed times and places keys. Escape the for attribute. | Appearance label association | PASS |
| includes/class-display.php 175:110 | E | D | The matching input ID has the same source. Escape at emission. | Appearance checkbox identity | PASS |
| the-gathering-bell.php 1013:225 | E | D | The helper pre-escaped a key inside an optional attribute fragment. Emit the attribute conditionally and escape its dynamic suffix. | Settings aria-describedby targets | PASS |
| the-gathering-bell.php 1072:15 | E | F | CatalogAdmin::generator returns empty text or fixed markup. Selection::scope limits sources. IDs use esc_attr, names use esc_html and translations use esc_html__. | Generator scope, escaped labels and selection | PASS |
| the-gathering-bell.php 1072:43 | E | F | Display::generator_fields returns fixed controls with escaped translations. No submitted value is interpolated. | Calendar generator controls and copy | PASS |
| the-gathering-bell.php 1072:73 | E | F | Freshness::generator_fields uses fixed field definitions, esc_attr for keys and values, esc_html for labels and esc_html__ for translated text. | Generator markup and escaped translations | PASS |
| includes/class-catalog-admin.php 83:32 | U | D | The query value was compared directly. Check exact equality with the known string first, then unslash. | Valid report, add panel and malformed inputs | PASS |
| includes/class-catalog-admin.php 83:32 | S | D | A strict comparison already restricted the value. Confirm the sanitized key still matches. Arrays, case changes, padding and punctuation cannot select a panel. | MC8 admin invalid disclosure keys | PASS |
| the-gathering-bell.php 292:41 | S | F | DOCUMENT_ROOT is a filesystem path. Preserve bytes after the string check and unslashing. Validate absolute paths, canonical roots and readable directories. Reject credentials under public roots. | Credential path matrix | PASS with OS limitation |
| the-gathering-bell.php 940:29 | S | F | The unslashed form is validated before acquisition or persistence. validate_settings checks types, sanitizes the name and validates ID, bounds and time zone. The disconnect flag requires exact string 1. | Invalid settings and nested ID array | PASS |
| includes/class-display.php 82:38 | N | F | Core::authorize_admin_post verifies gathering_bell_display_save before the display payload is read. | WPR-009 method, permission and nonce matrix | PASS |
| includes/class-integration.php 182:38 | N | F | The common guard verifies gathering_bell_integration_save before reading mode, refresh and newline-separated origins. | WPR-009 and invalid origins | PASS |
| the-gathering-bell.php 940:29 | N | F | The common guard verifies gathering_bell_save before reading the singular settings. | WPR-009 and invalid settings | PASS |

Seven compliance deficiencies and eight false positives were identified. No exploitable defect was established. The three save handlers use authenticated admin_post callbacks. There is no Settings API nonce delegation. The guard checks exact POST, manage_options and check_admin_referer with the action-specific nonce. The public HTML list intentionally uses both authenticated and anonymous read routes. The disclosure query only affects presentation.

The generator was split into separate output statements so the existing EscapeOutput exception applies only to the three audited markup helpers. Escaping the entire fragment would destroy its controls. The local nonce exceptions document the common guard. The two input exceptions for the root and settings document domain-specific validation. The existing read-only disclosure exception covers the two query accesses. No rule, category, global exclusion or .pcpignore setting changed.

## Directed checks

- PHP 8.2.29 with OpenSSL. Syntax passed for 11 plugin PHP files and two changed PHP tests. translations.py passed four checks.
- regression.php passed 305 checks. uat-administration.php passed 243 checks including concurrency, permissions, revocation and publication.
- mc8_admin.php passed 270 checks. mc8_settings.php passed 180. The new cases cover malformed keys, array input, escaped labels, field types and preservation of state.
- Managed Chromium passed mc8_admin_browser.py and mc8_settings_browser.py with one, three and ten sources, English and pt_PT, form associations, keyboard navigation and copy. mc8_lists_browser.py passed the public list and fallback cases, disabled scripts, recovery and multiple instances.
- credential_paths.py passed 49 cases and 220 assertions. Windows error 1314 prevented symbolic link and realpath-cache fixtures. Those cases remain unverified in this run.

Plugin Check 2.2.0 was copied into a temporary directory. The two actual check classes were invoked in update mode with a minimal simulated WordPress context and the candidate header minimum of 6.4. The default directory exclusions were .git, vendor, node_modules, vendor_prefixed and vendor-prefixed. The file exclusion list was empty. The plugin-review.xml standard also uses its bundled third-party patterns. No additional exclusions were supplied.

| Static check | Categories | R1 errors | R1 warnings |
| --- | --- | ---: | ---: |
| late_escaping, WordPress.Security.EscapeOutput | security, plugin_repo | 0 | 0 |
| plugin_review_phpcs, plugin-review.xml | plugin_repo | 0 | 0 |

The isolated run covered these two static checks only. The maintainer subsequently repeated all available categories in Local as recorded above. The isolated run left Local intact. No MC7 capacity campaign or MC8 geometry rerun was needed. No synchronization, storage, authorization, public API, client script or style changed. Prior evidence retains its original scope.

## R1 archive

- dist/the-gathering-bell-1.1.0-mc8.7.2.4-r1-unpublished.zip
- SHA-256 `3f57e47a8e32822787ef225dff1c3e74031e779f9cae08ff8f443b34c6a3fb46`
- Installable tree `e1c4164150cbf699ed2b09e7bebbd88c7c20ec9a`
- 397631 bytes, 67 files under the-gathering-bell/.

The existing tools/package.py ran in temporary staging with LF-normalized text and the original MO binary. The complete archive matched the normalized working tree byte for byte. Git hash-object independently confirmed the tree. PowerShell confirmed both archive hashes. Only the four PHP files named in the table differ from MC8.7.1. All 32 vendor hashes, notices, GPL-2.0-or-later, version 1.1.0 and WordPress 6.4 / PHP 8.2 requirements are preserved. The prior ZIP remains available. The archive is unpublished.
