# MC7 — UAT-001 and UAT-002 retest record

The original 1.1.0 candidate is preserved in the MC7 acceptance record. The replacement is an unpublished retest build from commit 6ccb0b7efa90a983361afba454016f0778cb2a2c, installable tree f7827f80f9bc5e8d75380589d48a8369a394edc6. The archive is the-gathering-bell-1.1.0-uat-001-002-unpublished.zip with SHA-256 40c9e47dd38b93a6b00546338c6873ed0b83d2a0a59e808ccab87eff0869c286. The existing tools/package.py produced the ZIP. All 66 paths match the Git tree after normalizing checkout line endings. Only the main entry point, class-publication.php and class-catalog-publication.php differ from the original archive.

## Findings

The settings screen previously submitted the authority revision for editorial changes. Every conditional publication write generates a new revision. Catalog synchronization acquires and releases the lease even when no source needs refreshing. An idle cron invocation therefore invalidated a form without contacting Google. A completed refresh also invalidated it. These are reproducible mechanisms. The particular trigger on the maintainer's site was not observed directly.

The stale notice is also possible when the authority cannot be read, is missing or stopped, a lease is active, a conditional acquisition loses a race, or the acquired authority and settings no longer match. The diagnostics handlers also reject obsolete operational revisions and missing catalogs. A malformed form revision is invalid. The migration handler uses its own failure status.

The same authority now carries a separate editorial revision. A schema 3 row without the field adopts the current revision when acquiring a lease. An editorial change confirms a new binding with a new revision, even if the administrator restores an earlier configuration. The form check uses the editorial revision only for catalog changes. Operational actions still require the publication revision. The lease acquisition still compares the complete latest row byte for byte and confirms the write. A completed refresh cannot restore a revoked snapshot through a later form submission. An active lease remains a genuine conflict.

## Directed evidence

The original and corrected archives were loaded in a disposable WordPress 6.4 installation with PHP 8.2.29 and MySQL 8.4.0. Simulated Google responses supplied 1,364, 2 and 11 events in three valid snapshots. The original source was the only public selection. The original candidate rejected the first addition after an idle cron callback and the first color change after a full refresh. The corrected archive saved both on the first attempt. Separate PHP processes rendered a form, refreshed the cache and saved the edit. Two simultaneous submissions with the same editorial revision produced one saved change and one stale response.

The directed PHP fixture passed 38 UAT checks, including active workers, conflicting editors, revocation, expired leases, reactivation and an interrupted settings write. The included MC4–MC7 checks passed 205/205. MC3 passed 27/27 and the singular regression suite passed 305/305. The three changed PHP files passed lint. No full browser or release acceptance rerun was performed. The permanent workflow and historical CI contracts remain unchanged.

The maintainer must repeat UAT-001 and UAT-002 using the corrected ZIP. UAT-003 and UAT-004 remain registered outside this correction. See docs/pt_PT/aceitacao-mc7.md.
