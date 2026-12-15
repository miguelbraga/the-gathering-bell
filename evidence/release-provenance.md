# The Gathering Bell 1.0.0 — local release provenance

Verified on 2026-12-15. The maintainer identified this local archive as the candidate submitted to WordPress.org.

| Property | Verified value |
|---|---|
| Archive | `the-gathering-bell-1.0.0-submission-church.zip` |
| Size | 365750 bytes |
| Entries | 61 unique files under `the-gathering-bell/` |
| ZIP SHA-256 | `c19bcd4aca8fda0de51181431e142fef99f542911eb4316b4dad223bf7952970` |
| Equivalent Git commit | `e9820b3f2f6f9a6fc3a5db2d5b158989846597ae` |
| Installable Git tree | `25559f3659714e5fca30084717b311857b01d4e1` |

## Checks

- CRC verification passed for all entries. No duplicate or unsafe paths were detected.
- Compared uncompressed bytes in memory with Git blobs from the tree above. All 61/61 paths and contents matched exactly. There were zero extra, missing or different files, including zero line-ending differences.
- All 32/32 third-party files matched the [audited SHA-256 manifest](../dependency-audit/evidence/vendor-SHA256SUMS.txt). The bundled FullCalendar manifest itself matched the reference byte for byte and accounts for the 33rd vendor file.
- The plugin header, stable tag and Portuguese readme identify 1.0.0. The English readme includes the church tag. License and third-party notices matched Git.
- The archive size and SHA-256 were unchanged after inspection.

## Scope

The digest identifies this ZIP, distinct from the earlier responsive-list2 candidate in [validation history](validation.md). Equivalent file contents do not establish which commit produced the archive. Compression, order and metadata can change ZIP bytes. No binary rebuild was attempted and the bytes received by WordPress.org were not verified. This record does not establish directory approval.
