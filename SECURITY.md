# Security policy

## Reporting a vulnerability

Please report suspected security vulnerabilities privately through [GitHub private vulnerability reporting](https://github.com/miguelbraga/the-gathering-bell/security/advisories/new). In the repository's Security and quality section, open Advisories and select Report a vulnerability. Do not disclose security-sensitive details in public issues or pull requests.

Include the plugin version, WordPress and PHP versions, a description of the impact and minimal steps to reproduce the issue using fictitious data. Never include Google service account keys, access tokens, private calendar events or other confidential data.

The maintainer will review reports and coordinate remediation and disclosure as appropriate. No fixed response or remediation timeframe is promised. If a Google service account key has been exposed, revoke it and rotate the credentials separately.

## Secure deployment

Only share a separate publication calendar with a dedicated reader service account. Store its JSON key outside every public root, restrict permissions and protect backups. Public REST is read-only and intentionally unauthenticated; CORS is not authentication. Exclude REST and the fallback from caches, and exclude server-rendered agenda pages. Apply appropriate server/WAF rate limits after testing normal polling. Data already received cannot be recalled.

Google credentials must be a regular, readable JSON file at an absolute filesystem path outside the WordPress installation and every known public root. Relative paths, PHP wrappers, explicit network paths such as UNC, and device paths are rejected. Set `GATHERING_BELL_PUBLIC_ROOT` to the verified public document root when HTTP omits `DOCUMENT_ROOT` or when WP-CLI or CLI-driven cron omits it or supplies an empty value. An invalid HTTP document root blocks credential reads even when the constant is set. See the [English installation guide](docs/en/guide.md) and [Portuguese installation guide](docs/pt_PT/guide.md).

The operator is responsible for making the credential file and its parent directories private and protecting them from modification by untrusted accounts. PHP path checks cannot reliably identify all virtual hosts, web-server aliases, external links, hard links, mapped drives, remote mounts or storage aliases. Filesystem resolution and opening are separate operations. Do not rely on these checks to establish HTTP isolation or the physical location of storage.

Use maintained, security-supported WordPress and PHP versions. Plugin Check and simulated tests do not certify security.
