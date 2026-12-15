# Architecture and code map

Scope: 1.0.0 baseline. See the executable source for exact behavior and docs/en/reference.txt and docs/pt_PT/reference.txt for full usage and migration contracts.

## Boundaries
A dedicated publication calendar is shared privately with a Google service account as reader. WordPress authenticates server-side, fetches bounded calendar data and normalizes it into a local snapshot. Public display reads a valid snapshot; no key or token is sent to browsers. Internal pastoral events must not be entered into that publication calendar.

Google Calendar API -> Core synchronization/normalization -> local snapshot and diagnostics -> server rendering or read-only REST -> graphical calendar/list UI. WP-Cron, manual and permitted on-demand requests coordinate synchronization through an owned expiring lock.

## Source map
| Path under the-gathering-bell/ | Responsibility |
|---|---|
| the-gathering-bell.php | Namespace TheGatheringBell; Core boot, settings, migration, credentials, JWT/OAuth, provider requests, normalization, locking, cache, WP-Cron, agenda/upcoming, admin and lifecycle. |
| includes/class-display.php | Display configuration, themes/palettes, graphical calendar shortcode, payload and asset registration. |
| includes/class-integration.php | Integration configuration, dynamic/server list rendering, allowed origins and public fallback. |
| includes/class-rest-api.php | RestApi route registration, validated parameters, bounded public event projection, snapshot responses and cache/CORS headers. |
| includes/class-freshness.php | Freshness metadata, presentation options, synchronization labels and status markup. |
| uninstall.php | Single-site owned data cleanup with lock and explicit purge safeguards. |
| assets/js/ and assets/css/ | Project frontend calendar, dynamic lists, freshness and responsive behavior. |
| assets/vendor/ | Locally bundled FullCalendar Standard 7.1.5 and themes. Do not edit bundled upstream files. |
| languages/ | English source strings, pt_PT PO/MO/POT and script translations. |

The plugin requires WordPress 6.4+, PHP 8.2+ and OpenSSL. No Composer build is required to run the existing distribution. Five themes (Classic, Breezy, Forma, Monarch, Pulse), 18 theme/palette combinations. The main entry point wires the four includes.

## Contracts to preserve
- Three English shortcodes: gathering_bell_calendar, gathering_bell_agenda, gathering_bell_upcoming. Existing parameters and conditional legacy aliases are public compatibility contracts.
- GET REST namespace the-gathering-bell/v1: /events, /upcoming, /info; conditional legacy agenda-paroquial/v1 aliases. These endpoints are public by design. Limit returned fields and exclude descriptions, guests, organizer data, attachments, non-confirmed/non-default events and private/confidential events. Do not equate public visibility with a safe publication policy.
- Options gathering_bell_settings, gathering_bell_display_settings, gathering_bell_integration_settings and gathering_bell_legacy_migration; synchronization state/cache/lock and transient retain their historical gathering_bell_poc_* names. Hook gathering_bell_poc_sync and schedule gathering_bell_interval. Do not normalize these names without a migration plan.
- GATHERING_BELL_GOOGLE_CREDENTIALS supplies a private filesystem path. GATHERING_BELL_GOOGLE_CALENDAR_ID supplies the default calendar ID. Core::settings() overlays saved settings on the defaults, so a saved ID takes precedence, including an explicitly empty ID. Scope calendar.events.readonly. TLS verification stays enabled. No public Calendar ACL or write scope required.
- Current code bounds provider requests (MAX_EVENTS 5000, MAX_PAGES 20, PAGE_SIZE 250, HTTP_TIMEOUT 5 seconds, front/worker budgets 8/45 seconds, LOCK_TTL 120 seconds); confirm code before changing or relying on these values.
- Temporary provider failures may retain a still-valid snapshot; confirmed auth/configuration failures invalidate it. Expiry and recovery must be correct in dynamic and server modes, including when the last-sync indicator is hidden. No-store REST and fallback; page-cache exclusions for server-rendered event pages. Static no-JS HTML cannot remove previously delivered data.
- Narrow graphical list uses calendar container width below 640 CSS px. Preserve accepted day grouping (24 px heading top, 8 px heading/list gap, 12 px between event cards, 16 px lateral and bottom spacing), text wrapping, accessibility and desktop rendering.

## Lifecycle
Legacy Agenda Paroquial options are copied when migration conditions are met, not legacy cache/token/lock. Do not activate both plugins together. Deactivation cancels own schedule. Uninstall preserves settings by default, removes temporary data subject to lock safety, and only purges owned administrative settings/migration marker with GATHERING_BELL_DELETE_DATA_ON_UNINSTALL === true. It never removes apgc_* settings, credentials or calendar events. A fresh activation can reimport remaining legacy settings; this is documented behavior. Network-wide cleanup is unsupported.

See SECURITY.md for secure deployment, and THIRD-PARTY-NOTICES.txt in the plugin plus the repository audit for provenance and license limits.
