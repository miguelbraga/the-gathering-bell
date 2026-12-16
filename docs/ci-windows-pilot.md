# Windows CI pilot

The pilot uses one GitHub-hosted Windows Server 2025 x64 VM and the compatible profile. It runs only on pushes to `dev/ci-windows-pilot`. A push to that ref can start the workflow, so the first push requires authorization for the remote run. A separate approval governs any future trigger expansion or branch protection change.

## First-run checks

1. Confirm the reviewed workflow SHA, the exact action revisions, the PHP archive hash and the effective runner image. Treat any mismatch in Git, CPython, Node.js or PHP as a provisioning failure. A runner image update can change its Git build.
2. Confirm successful dependency installation, Git cleanliness, the Chromium launch probe and the browser policy summaries. Review the 67 unit tests and the 183 product checks, the final JSON and the retained artifact. Repeat on a new VM to verify a second cold run. Record provisioning time and the OS, runtime, browser and image versions used.
3. Review the job's token scope and logs. The job uses read-only repository access, an exclusive temporary directory and one validated JSON artifact with seven-day retention. Treat the artifact as accessible to repository readers. Keep production credentials and private data out of the workflow and runner.
4. Appraise the pilot before proposing a required check. A40-001 remains open for descendants that enter separate POSIX groups. The independent Linux evidence covers unit tests and selected supervisor scenarios. Full product validation on Linux and macOS remains pending. A35-005, A35-006 and conditional A3-D12 remain tracked in the roadmap.

## Proposed negative and cancellation trials

Run these trials only after explicit approval and a successful baseline. Use a reviewed temporary probe step on the pilot ref, a fresh hosted VM and synthetic processes. Remove the trial step after collecting evidence.

- Controlled failure. Use a separate deliberately incomplete test fixture or remove the expected report in the trial before validation. Check that the job fails, that no successful report is uploaded and that a following ordinary run passes. Record the observed exit code and workflow outcome.
- Real cancellation (A40-004). Launch supervised synthetic Python parent and child processes that emit readiness markers and have their own bounded lifetimes. Start a separate bounded control process outside the job under test. Once the markers appear, cancel the job through GitHub and record the delivery and timing of cancellation as observed in the logs. Inspect the supervised processes and the control process if an independent observer can collect evidence before the VM disappears. Report only what the observer confirms. Cancellation must yield a cancelled run and no successful report artifact. VM teardown and absent output alone provide no evidence of Job Object cleanup.
- If the hosted trial cannot observe process state after cancellation, retain A40-004 as open and design a separate controlled test. The pilot has no Windows kill-on-job-close policy.

The standard workflow reports success only after the final JSON is validated and uploaded. Its external time limit is 30 minutes. The OS label is fixed, while GitHub services the image in place. The first run must establish actual download availability, runtime compatibility, sandboxed browser startup and Job Object behavior in that environment.
