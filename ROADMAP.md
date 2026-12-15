# Roadmap — proposals, not commitments

Snapshot 2026-12-15. No future version numbers, deadlines or implementation scope have been approved. The 1.0.0 runtime remains frozen during directory review.

## Current priority: first public release
Follow PROJECT-STATUS.md and RELEASING.md. Do not implement new functionality while waiting. Review requests or concrete security/compatibility defects take precedence, under maintainer authorization.

## Development infrastructure after A3

[PR #3](https://github.com/miguelbraga/the-gathering-bell/pull/3) completed the unified runner and established the Windows reference for items 1 and 2 below. Linux and macOS remain intended targets pending full validation. See the [post-merge evidence](evidence/validation.md#post-merge-validation-of-pr-3).

The next development stage is A4, continuous integration with GitHub Actions (item 5). Reassess A35-002 and A35-003 before implementing any workflow. Workflow design and implementation require separate authorization. Automated release publication remains excluded.

| A3 review item | Status |
|---|---|
| A35-001 | Fixed and integrated. The runner verifies assertions in Python product processes. |
| A35-002 | Before CI, reassess the lack of an outer timeout for the standalone Chromium probe. |
| A35-003 | Before CI, reassess the Windows process manager's reliance on the private CPython `Popen._handle` attribute. |
| A35-004 | Fixed and integrated. The runner enforces initial and final Git cleanliness with `--require-clean`. |
| A35-005 | Future hardening of JSON report destinations against concurrent path changes. |
| A35-006 | Improve consistency checks across recorded tool and browser versions. |
| A3-D12 | Additional offline controls remain conditional on demonstrating equivalent test scenarios and preserving security protections. |

## Original development infrastructure proposals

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
