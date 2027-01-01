# Windows PR validation

## 1.1.0 integration

The proposed main-targeted job retains the event and parent checks, pinned x64 Windows toolchain, clean checkout, Chromium probe, strict JSON checks and seven-day artifact binding described below. The isolated MC8 workflow stays on its own branch. The historical release and candidate contracts are unchanged.

The [R2 gate](../evidence/pr14-r2.md) runs tools/run-mc8.py with an external JSON destination. Schema 3 binds the report to the merge SHA, 67 files and tree ce55a7bb71757d2cffcad01c7c2dac5ade22c012. The normalized MC7 inventory digest and three WordPress 6.4 CSS hashes are mandatory. The eight base suites retain the same status, step, exit code and Chromium checks. Four additional PHP files increase the base total from 423 to 427. The base summary must match the console. The separate extensions map must match all twelve ordered PHP and browser completion markers, including 22 REST policy checks. Counts use different units and must be reviewed separately.

The job requires 67 infrastructure tests, six contract tests, LF and CRLF verification and rejection of 25 malformed browser outputs. The profile includes the 190 calendar scenarios and 18 palettes across four views. A missing result, a dirty checkout or a report mismatch fails before upload. The [MC8 record](../evidence/mc8-ci.md) documents the isolated run and the [acceptance record](../evidence/mc8-final-acceptance.md) covers manual qualifications. A successful PR run does not authorize merge or distribution.

## Historical trial

The workflow targets the isolated `codex/a4342-base` branch, based on the
1.0.1 closure baseline `b88f8fc77d6791a2c5aed19d312ee96114cb3852`.
It is informational only. No required checks or protection changes are
authorized. The original proposal remains in commit `696b44d`; the
push-only pilot and its historical evidence remain unchanged.

## Contract

The `pull_request` events opened, synchronize, reopened and edited run one
Windows 2025 x64 job with a 30-minute limit. There are no path filters.
Concurrency is scoped to the PR and does not cancel an in-progress job.
Pending runs can be superseded. Review the latest merge SHA and treat
cancelled, missing or superseded runs as incomplete.

The workflow verifies the event, base and source parents of the checked-out
merge commit, run identity and clean Git state. It provisions the pinned
pilot toolchain without a shared cache and runs the environment and Chromium
probes, 67 infrastructure tests and 423 product checks. The report must
match the console and all suite contracts. The 1.0.1 installable tree is
`fba9e83e9b1239ad03fdfcdbf677d0d21a980782` with 62 files. The regression
suite now contains 305 checks. The new publication class adds one PHP
lint check.

The artifact contains `validation.json` and `pr-context.json` for seven
days. The latter records the PR and run identities and the SHA-256 of the
physical report. Both files are checked again before upload. This is
within-run traceability, not independent attestation. Artifacts and logs
are accessible to repository readers.

The job requests only contents read, disables persisted checkout
credentials and uses no production secrets or deployment. PR code can
change its own workflow and tests, so review their diffs independently.
External fork approval depends on repository policy. Never approve
unreviewed code or grant write tokens or secrets to make a run pass.

## Acceptance

Verify opened, synchronize, reopened and retargeted edited events on the
current merge revision. Check effective permissions, job identity,
toolchain, console, report, context and artifact digest. Exercise a
controlled missing-report failure on a disposable revision and confirm
that no validated artifact is published, then verify recovery. An external
fork trial requires a suitable independently controlled fork and review
of its code. Record unavailable coverage explicitly.

Activation on main and any required-check or protection changes require
separate authorization. Keep the stable job name. Before removing an
enforced workflow, arrange the separately authorized protection rollback.
See the [trial evidence](../evidence/ci-a4342.md) for run results and hashes.
The existing A40-001 and A40-004 process-containment limitations remain
open. Chromium launch arguments do not establish OS or network isolation.
