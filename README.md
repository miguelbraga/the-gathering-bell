# The Gathering Bell
**Catholic Pastoral Calendar** · Bringing the Church together.

An independent open-source WordPress plugin by Miguel Braga, designed primarily for Catholic parishes and ecclesial communities. It publishes events from one dedicated, privately shared Google Calendar. Not an official product of the Catholic Church, Google or WordPress.

**Version 1.0.1 is available on [WordPress.org](https://wordpress.org/plugins/the-gathering-bell/).** The official distribution was published on 23 December 2026. See [project status](PROJECT-STATUS.md) and [validation evidence](evidence/publication-1.0.1.md). Use currently supported WordPress and PHP versions in production.

## Features
- Read-only Google service account access; no public Google Calendar required.
- Chronological agenda, upcoming events and graphical month/week/day/list views.
- Local FullCalendar resources, five themes and 18 theme/palette combinations.
- Native WP-Cron, local cache, manual and on-demand synchronization.
- Dynamic REST loading compatible with correctly configured page caches; optional server rendering.
- Last successful synchronization indicator and browser-side expiry handling.
- English and Portuguese (Portugal).

## Start here
- Maintainer: [miguelbraga](https://profiles.wordpress.org/miguelbraga/) on WordPress.org; repository: [miguelbraga/the-gathering-bell](https://github.com/miguelbraga/the-gathering-bell).
- [Installation and usage](docs/en/guide.md) · [Instalação e utilização](docs/pt_PT/guide.md)
- [Technical reference](docs/en/reference.txt) · [Referência técnica](docs/pt_PT/reference.txt)
- [Release checklist](RELEASE-CHECKLIST.md)
- [Development and tests](CONTRIBUTING.md) · [Security policy](SECURITY.md) · [Changelog](CHANGELOG.md)

Example: `[gathering_bell_calendar]` or `[gathering_bell_upcoming limit="5" days="7"]`.

**Privacy:** use a dedicated publication calendar, never an internal pastoral calendar. Titles, locations and times are public when published. Access revocation is not instantaneous; previously received information cannot be recalled. No GDPR compliance claim is made.

`the-gathering-bell/` contains the unpublished 1.1.0 candidate on this branch. `docs/`, `tests/`, `tools/` and `evidence/` are development/release files, not part of the installable distribution. Use `python tools/package.py` to package the plugin. No build step is required for the existing plugin code. No real credentials or events are included.

License: GPL-2.0-or-later. See [LICENSE.txt](LICENSE.txt) and [third-party notices](the-gathering-bell/THIRD-PARTY-NOTICES.txt). See [dependency audit](dependency-audit/DEPENDENCY-AUDIT.md) and [SBOM](sbom.cdx.json). Independent upstream build reproduction and full SBOM schema validation were not performed.
