# Roadmap — proposals, not commitments

Snapshot 2026-12-15. No future version numbers, deadlines or implementation scope have been approved. The 1.0.0 runtime remains frozen during directory review.

## Current priority: first public release
Follow PROJECT-STATUS.md and RELEASING.md. Do not implement new functionality while waiting. Review requests or concrete security/compatibility defects take precedence, under maintainer authorization.

## Proposed engineering work after handoff
1. Read-only onboarding: map code, contracts, test harness and documentation gaps; report risks without changes.
2. Separate CI proposal: automate PHP lint/regression and uninstall, JS lint, translation checks and Chromium suites; pin dependencies, use least privilege and fictitious data. Add actual WordPress compatibility/Plugin Check where feasible. No release automation or credentials in CI.
3. Improve release reproducibility: deterministic archive metadata, exact source/distribution manifest, verified checksums. Investigate upstream FullCalendar build reproducibility and SBOM schema validation without changing shipped assets by default.
4. Expand compatibility/accessibility evidence: browser engines and palettes, real environments, caching, screen reader and WCAG audit; identify gaps, do not claim comprehensive certification.
5. Collect support feedback after publication and prioritize validated defects, installation friction and documentation.

## Product ideas to evaluate separately
- Explicit settings UI for controlled cleanup and legacy import, if real-user need justifies risk.
- Additional pastoral presentation/communication needs, based on feedback rather than feature volume.
- Explore an Android app for the Unidade Pastoral Portas de Coimbra as a separate project. Assess existing website integration, public read-only REST contracts, data freshness/privacy, deployment and maintenance before deciding whether the plugin needs changes. Do not assume push notifications or user accounts are approved.

Any new dependency, API version, data model, minimum-version change or feature needs a concrete requirement, alternatives, compatibility/security/license assessment, acceptance criteria and maintainer approval. Keep separate branches and PRs. No scope or scheduling commitment is made by this roadmap.
