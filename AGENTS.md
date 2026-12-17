# Agent instructions — The Gathering Bell

## Scope and authority
These instructions apply throughout the repository. Read [PROJECT-STATUS.md](PROJECT-STATUS.md) before acting, then the relevant architecture, testing, decision and release documents linked below. Inspect the actual code and current Git history; do not treat historical logs as proof that a new change passes.

Miguel Braga is the maintainer and product owner. Work from explicit task scope. If requirements or evidence conflict, report the discrepancy rather than silently changing product behavior. Technical documentation and commit messages are in English; user-facing interfaces and documentation must support English and European Portuguese (pt_PT). Communicate with the maintainer in European Portuguese unless requested otherwise.

## Release freeze
1.0.0 is technically accepted and, as reported by the maintainer, submitted to WordPress.org; official approval is not yet confirmed. Keep the submitted plugin tree unchanged. During review, propose documentation, isolated tooling and read-only audits; runtime changes require an explicit authorized defect/security/reviewer task. Do not start roadmap features during the freeze. Never assume that review is complete.

## Git and task workflow
- Inspect git status, the active branch and current commit; preserve existing user changes.
- Use a separate task branch or worktree based on an explicitly identified base. Do not commit directly to main, merge, force-push, rewrite history, delete branches, create release tags, publish releases or deploy to WordPress.org without explicit maintainer authorization for that operation.
- Keep changes narrow; no opportunistic refactoring, dependency upgrades, version bumps, or unrelated formatting. Do not modify real websites or Google Calendar data.
- Before completing, review git diff, run applicable checks in TESTING.md, and report files changed, tests actually run and outcomes, tests skipped and reasons, compatibility/privacy risks, and any decisions still needed. Do not represent mocked tests as WordPress integration tests.
- Submit changes for human review through a PR when authorized. Never expose a suspected vulnerability in public issues or PRs; follow SECURITY.md.

## Technical invariants
- Minimum supported WordPress 6.4 and PHP 8.2; OpenSSL is required. Do not introduce unsupported PHP syntax/APIs or raise minimums silently. Network activation is unsupported. Do not imply support for all host/browser combinations.
- Retain the namespace TheGatheringBell, text domain the-gathering-bell, public shortcodes gathering_bell_calendar, gathering_bell_agenda and gathering_bell_upcoming, REST v1 routes and persisted settings. Maintain English/Portuguese shortcode parameters and compatibility with earlier versions of The Gathering Bell. Leave data owned by Agenda Paroquial intact, as specified by D08. Do not rename internal option/hook names just to remove historical suffixes.
- One dedicated publication Google Calendar, read-only service account. Native WP-Cron, bounded provider requests, cache and locking semantics, and server/dynamic rendering remain the architecture unless approved otherwise.
- Preserve event filtering, limited public projection, explicit cache expiration and recovery, no-store REST/fallback behavior, and accessibility including keyboard/focus. Freshness expiry must work even when its visual indicator is hidden. Responsive list layout must depend on calendar container width; retain desktop behavior and all five themes.
- Keep deactivation/uninstall semantics: only remove owned data, respect locks, preserve settings by default, purge settings only with explicit boolean opt-in, never remove legacy settings, Google events or credential files.
- Use native WordPress validation, capabilities/nonces, escaping, prepared queries when needed and translation APIs. Preserve the editorial meaning and wording of event titles and locations. Keep existing normalization, sanitize_text_field() and output escaping. Literal character preservation is not guaranteed (for example, markup is stripped). Do not rewrite or translate event text. Avoid hard-coded user-facing UI strings. Preserve translation catalogs and the WordPress 6.4 MO compatibility fix.

## Security and dependencies
Never access, print, commit, transfer or request real credentials, OAuth tokens, actual private events, production database exports or sensitive logs for development. Use fictitious data, isolated test credentials and mocked provider responses. Public REST is intentionally unauthenticated; CORS is not authentication. Do not expand the public data projection casually or disable TLS verification. The local Native CA MU helper is environment-specific and must not be bundled.
Keep vendor files unmodified unless an approved dependency task requires it. Evaluate new dependency need, exact version, source, license, transitive notices and security implications; update audit/SBOM as applicable. Preserve original notices. Do not claim certification or comprehensive license assurance.

## Where to look
- PROJECT-STATUS.md: current release state and evidence.
- ARCHITECTURE.md: code map and contracts.
- DECISIONS.md: accepted product/technical decisions.
- TESTING.md and CONTRIBUTING.md: checks and acceptance gates.
- ROADMAP.md: proposals, not authorization.
- RELEASING.md, RELEASE-CHECKLIST.md and PUBLICATION-NEXT-STEPS.md: human-controlled publication.
- README.md, docs/en/ and docs/pt_PT/: existing guides and reference.
- SECURITY.md, ARTWORK-LICENSE.md, dependency-audit/, evidence/ and sbom.cdx.json: security, rights and provenance.

The installable plugin is only the the-gathering-bell/ directory. Development instructions, test fixtures, CI configuration and directory artwork belong outside it. Run the existing packaging script rather than creating an ad hoc ZIP. Do not package or publish automatically as part of routine development.
