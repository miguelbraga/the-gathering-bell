# Roadmap — proposals, not commitments

Snapshot 2026-12-23. Version 1.0.1 is published. No future version numbers, deadlines or implementation scope have been approved.

## Multiple calendars

MC3 prepares the isolated catalog and migration. MC4 must validate one publication authority, one account, sequential rotation, per-source expiry and individual and shared revocation. Test 10 sources, 5,000 aggregate events, 2 MiB of authority data and 20 calendar requests per execution as experimental targets. MC5 covers administration and aggregation. MC6 covers selection and editorial export. Partial coverage will use an additional HTTP header while preserving REST v1 bodies and X-TGB-Sync. MC7 covers acceptance and rollback. Further implementation requires separate authorization.

## Post-1.1.0 follow-up

UAT-005 — Add federation endpoint guidance to Integration under the [approved criteria](evidence/mc8-final-acceptance.md#maintainer-decisions-after-the-audit). P2, non-blocking.

The [option B decision](evidence/mc8-manual-accessibility.md) defers two reviews. Record the tested build, browser, assistive technology, outcomes and retests.

- MC8.7.5.4 — With NVDA, verify spoken names, roles, states, status changes, dialogs and focus return. Read the embedded static alternative with scripts disabled. Record each announcement and resolve or explicitly disposition discrepancies.
- MC8.7.5.6 — Measure essential icons, boundaries and indicators against adjacent colors with a 3:1 reference. Check visible focus and occlusion by fixed headers and builder overlays. Record ratios, layouts and keyboard paths. Retest failures and document remaining limitations.

## MC8 usability and accessibility

The maintainer approved [technical closure](evidence/mc8-final-acceptance.md) within the tested scope. Its gate matrix guides subsequent authorized work.

MC8.1 records the [audit](evidence/mc8-ux-audit.md) and [proposed implementation sequence](docs/pt_PT/plano-mc8.md). MC8.2 prioritizes the weekly and daily readability blocker. MC8.3 covers lists and HTML alternatives, MC8.4 diagnostics and operations, and MC8.5 configuration and integration. Each stage includes accessibility checks before cross-interface validation in MC8.6 and regression and acceptance in MC8.7. Implementation requires separate authorization.

## Post-release maintenance
The official 1.0.1 release is complete. Triage defects under separate maintainer authorization. A4.3.4.2 resumed on an isolated base; see [trial evidence](evidence/ci-a4342.md). Functional proposals remain unapproved and unscheduled.

## Development infrastructure after A3

[PR #3](https://github.com/miguelbraga/the-gathering-bell/pull/3) completed the unified runner and established the Windows reference for items 1 and 2 below. Linux and macOS remain intended targets pending full validation. See the [post-merge evidence](evidence/validation.md#post-merge-validation-of-pr-3).

Before A4.0, A35-002 and A35-003 were identified for reassessment ahead of workflow implementation. The table reflects their current status after that assessment and integration.

| A3 review item | Status |
|---|---|
| A35-001 | Fixed and integrated. The runner verifies assertions in Python product processes. |
| A35-002 | Resolved in PR #5. The standalone Chromium probe uses the shared supervisor and a 60-second external deadline. |
| A35-003 | Mitigated in PR #5. Windows retains the private CPython `Popen._handle` dependency, verifies the handle and gates launch on successful Job Object assignment. |
| A35-004 | Fixed and integrated. The runner enforces initial and final Git cleanliness with `--require-clean`. |
| A35-005 | Future hardening of JSON report destinations against concurrent path changes. |
| A35-006 | Improve consistency checks across recorded tool and browser versions. |
| A3-D12 | Additional offline controls remain conditional on demonstrating equivalent test scenarios and preserving security protections. |

## Process supervision and CI preparation after A4.0

[PR #5](https://github.com/miguelbraga/the-gathering-bell/pull/5) integrated A4.0.1–A4.0.3. See the [validation evidence](evidence/validation.md#post-merge-validation-of-pr-5) for the Windows post-merge run and the restricted scope of the independent Linux validation.

| A4 review item | Status |
|---|---|
| A40-001 | Open. POSIX descendants that enter a separate process group may escape cleanup of the original group. |
| A40-002 | Mitigated. The descendant test waits for an explicit startup marker with a bounded wait. |
| A40-003 | Open for A4.1. Confirm that the CI environment can provision the reference toolchain and browser. |
| A40-004 | Open. Abrupt termination of the supervisor can bypass cleanup. Windows kill-on-job-close remains an option for evaluation. |
| A40-005 | Resolved within the documented POSIX caller contract. The supervisor observes the group leader with `waitid` and `WNOWAIT`, confirms ownership before signaling and reaps after the signaling decision. |
| A4.0.3 | Integrated. The Windows test fixture supplies `CREATE_NEW_PROCESS_GROUP` on all hosts and checks the launch flag. |

A35-005 and A35-006 remain open, and A3-D12 remains conditional. A4.1 is the next stage for GitHub Actions and requires separate authorization. Automated release publication remains excluded.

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
