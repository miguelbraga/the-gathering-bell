# Roadmap — proposals, not commitments

Snapshot 2026-12-15. No future version numbers, deadlines or implementation scope have been approved. The 1.0.0 runtime remains frozen during directory review.

## Current priority: first public release
Follow PROJECT-STATUS.md and RELEASING.md. Do not implement new functionality while waiting. Review requests or concrete security/compatibility defects take precedence, under maintainer authorization.

## Proposed development infrastructure priorities

1. Pin development dependencies and record the matching browser revision across supported test platforms.
2. Unify test execution, environment checks, sandbox verification, per-command exit codes and reporting.
3. Automate provenance checks against Git blobs and vendor hashes. Check package composition for missing, extra or unsafe entries.
4. Make packaging reproducible with controlled input bytes, stable metadata and independent rebuild comparisons.
5. Propose GitHub Actions for lint, regression, translations and Chromium with least privilege, fictitious data and no publication credentials or release automation.

## Separate investigations

- Evaluate migration recovery, concurrent lifecycle operations and parity between server and dynamic rendering with isolated fixtures.
- Expand WordPress compatibility, Plugin Check, accessibility, browser and palette coverage. Assess upstream rebuilds and SBOM schema validation separately.
- Use support feedback after publication to prioritize confirmed defects and installation friction.

## Product ideas to evaluate separately
- Explicit settings UI for controlled cleanup and legacy import, if real-user need justifies risk.
- Additional pastoral presentation/communication needs, based on feedback rather than feature volume.
- Explore an Android app for the Unidade Pastoral Portas de Coimbra as a separate project. Assess existing website integration, public read-only REST contracts, data freshness/privacy, deployment and maintenance before deciding whether the plugin needs changes. Do not assume push notifications or user accounts are approved.

Any new dependency, API version, data model, minimum-version change or feature needs a concrete requirement, alternatives, compatibility/security/license assessment, acceptance criteria and maintainer approval. Keep separate branches and PRs. No scope or scheduling commitment is made by this roadmap.
