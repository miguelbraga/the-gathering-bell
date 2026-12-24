# A4.3.5 — Permanent CI proposal

The maintainer conditionally accepted A4.3.4.2. Internal validation passed
67 infrastructure tests and 423 product checks. External-fork approval,
permissions and artifact verification remain pending. See
[trial evidence](../evidence/ci-a4342.md). PR #10 remains unmerged.

## Proposed contracts

Keep a frozen release mode with an explicit tree, version and inventory
manifest. Preserve the 1.0.1 identity and historical evidence. Introduce
a separate candidate mode that resolves the installable tree from the
tested merge commit. Compare physical files and Git blobs against that
tree before testing and physical hashes after each suite and at completion.
Reject missing, extra, redirected or modified files.

Maintain a reviewed candidate manifest for expected PHP and first-party
JavaScript paths, suite counts and version metadata. Compare it with the
actual tree and independently checked test totals. Require explicit
manifest updates alongside legitimate additions or removals. Never derive
expected counts solely from test output or silently accept new files.
Validate plugin header and readme version consistency against the manifest.
Keep frozen release manifests immutable. Version the report schema and
include mode, tree, commit and manifest identity in reports.

## Activation changes

After separate implementation approval, change both the workflow branch
filter and explicit event base check to main. Retain pull_request only,
read-only contents, non-persisted checkout credentials, pinned actions,
per-PR concurrency and the stable job name. Verify event base and head
parents against the tested merge, clean Git and strict report types,
counts, suite results and artifact hashes. Keep seven-day retention.
Use trusted base review for changes to gates and manifests. PR code can
change its own workflow and tests, so a green result alone is insufficient.

## Acceptance

Exercise unchanged and legitimately changed candidates, missing and extra
files, changed counts, version mismatch, dirty trees, altered reports
and failed suites. Confirm opened, synchronize, reopened and edited events
against main on isolated test branches before activation. Verify artifact
contents and digest and effective read permissions. Preserve the external
fork trial as pending until an independent contributor is available.
Required checks and protection changes remain separate decisions.

## Risks

Manifest updates require human review. Dynamic tree identity establishes
consistency with the candidate, not release approval. Hosted images may
drift. Artifact hashes provide traceability without independent attestation.
Browser launch flags do not prove OS isolation. No implementation or
activation is authorized by this proposal.

## Implementation

The experimental workflow selects `--contract candidate`. The coordinator
defaults to `--contract release`. Both contracts are in
`tools/ci-contract.json`; candidate inventory, version and counts must
be reviewed when the product changes. The release tree remains pinned.
Reports include the contract mode and SHA-256 of the manifest.

For permanent activation, change the workflow branch filter and
`$expectedBase` from `codex/a4342-base` to `main` in the same reviewed
change. Keep the stable job name. The current workflow remains limited
to the experimental base. No required checks are configured.

Post-activation smoke PR verification.
