# Architecture and code map

Scope: current review branch. See the executable source for exact behavior and docs/en/reference.txt and docs/pt_PT/reference.txt for full usage and update contracts.

## MC6 selection and federation

Selection::scope projects only the administrative publication scope. A singular view admits only its active and authorized default. An aggregate admits all active and authorized sources. The sources parameter and its fontes alias narrow this scope. The resolver accepts up to 50 comma-separated 32-digit hexadecimal source IDs, trims ASCII spaces, lowercases, removes duplicates and sorts. An omitted selector uses the administrative view. Empty, malformed or conflicting selectors fail with 400. A mixed selection with any unknown or excluded ID fails with 404. The public refresh rechecks authorization under the lease and limits provider requests to the selected sources. The public reader checks the binding again after refresh.

The three shortcodes, REST routes and HTML fallback share the selector. The frontend encodes it in each route URL so pending requests remain separate. The generator offers only public sources. Filtered event rows include extendedProps.source with id, name and color. The unfiltered v1 response retains its previous shape unless include_source=1 is requested. The info endpoint returns the matching sources list only when identity is requested. Labels use text and a colored border.

The federation/v1/events endpoint reads only the confirmed cache. It intersects the public scope with explicit federation consent and accepts the same narrowing selector. Its date range is start inclusive and end exclusive, up to 93 days. The envelope contains version, timezone, coverage, sources and events. Coverage and X-TGB-Sync apply to the selected subset. No eligible source returns 404. No valid snapshot returns 503. A successful empty range returns 200. Federation is an editorial export choice. Other public events remain available through REST v1.

## MC5 administration and publication

The settings page offers explicit migration with a cache interruption warning. A catalog action uses POST, manage_options and an operation-specific nonce. Migration, synchronization and cache clearing require the current publication revision. The catalog settings forms require the editorial revision of the confirmed configuration. It survives refreshes and lease changes, and rotates on a new binding. Existing schema 3 rows adopt their current revision on the first lease acquisition. A settings change acquires the latest authority by exact conditional update, fences affected snapshots before the conditional settings write, then confirms the new binding. A failed binding blocks publication until a global refresh reconciles the stored catalog. The singular form cannot replace a catalog. Source colors identify calendars in administration. A replacement needs new consent.

The default view selects one source. Explicit aggregation combines active, authorized sources with valid snapshots, orders by start, end and public ID, and removes duplicate identities before display limits. A valid empty snapshot participates in freshness. The oldest included success sets the view expiry. A partial response carries X-TGB-Coverage with value partial. The warning remains visible independently of the optional freshness indicator. Without a valid snapshot the view is unavailable. The REST v1 body and X-TGB-Sync are unchanged.

## MC4 development boundary

Core::migrateCatalog is an explicit integration entry point. Activation, admin requests and cron do not invoke it. Under the existing lease it first replaces the singular authority with an empty schema 3 revision, then migrates settings and binds publication to the installation ID and exact option digest. Reconciliation retains compatible snapshots only for the same installation, source and fingerprint. A missing or mismatched binding blocks public reads. The singular form refuses catalog and pending authority writes. The existing hook synchronizes a persisted catalog. MC5 adds explicit aggregate selection to the existing public paths.

The single authority holds a shared token, a rotation cursor and independent snapshots, diagnostics and eligibility timestamps. Each complete source result advances the confirmed revision. Earliest expiry takes priority, with rotation for ties. A valid empty list is a success. An incomplete list cannot renew freshness. A definitive account failure invalidates all dependent snapshots. A calendar denial invalidates that source. A structured quota response preserves still-valid data. A 401 permits one renewal per execution. Failed revocation writes receive one retry under the original revision.

Experimental catalog budgets are 10 attempts and 20 calendar requests per run, 5,000 aggregate events and 2 MiB of JSON for multiple eligible sources. A single source retains the existing event and page limits without the new byte ceiling. The 8 and 45 second budgets reserve one and two seconds respectively for persistence. These are application deadlines. SQL stalls can exceed them. External settings writes that restore an earlier configuration outside the lease protocol remain outside the guarantee.

### Catalog and rollback

The singular reader never falls back to a calendar constant when catalog settings exist.

The version 1 catalog replaces the singular id in gathering_bell_settings. It stores a nullable default, an invalid-configuration flag and sources keyed by 128-bit random identifiers. Each source has a private Google ID, editorial name and separate active, publish and federate flags. New and replacement sources require explicit consent. Renaming retains identity. Removing, disabling or withdrawing publication clears the affected default. Federation is an editorial export choice. Public data remains accessible through existing public channels.

Migration uses Core defaults and saved values, including an explicit empty ID. An invalid ID yields an empty catalog marked invalid. An existing catalog is validated before reuse. A mixed or unknown schema is rejected. The option migration uses an exact conditional update or insert, invalidates option caches and checks the stored result. A failed write leaves the old model available for retry. A restart after a successful write retains the stored identities. Drain earlier workers before upgrading or rolling back. Migration refreshes request-local settings.

For rollback, stop publication, drain workers and back up the catalog privately. Prepare the singular option with SourceCatalog::rollback using an explicitly selected eligible source or null for an empty ID. Confirm the write, clear incompatible publication data and caches, then activate 1.0.1 and rebuild the snapshot. Never install 1.0.1 over a live catalog because it can fall back to the calendar constant. Preserve the existing event HMAC and WordPress salts. The rollback helper prepares settings only.

## Boundaries
A dedicated publication calendar is shared privately with a Google service account as reader. WordPress authenticates server-side, fetches bounded calendar data and normalizes it into a local snapshot. Public display reads a valid snapshot; no key or token is sent to browsers. Internal pastoral events must not be entered into that publication calendar.

Google Calendar API -> Core synchronization/normalization -> local snapshot and diagnostics -> server rendering or read-only REST -> graphical calendar/list UI. WP-Cron, manual and permitted on-demand requests coordinate synchronization through an owned expiring lock.

## Source map
| Path under the-gathering-bell/ | Responsibility |
|---|---|
| the-gathering-bell.php | Namespace TheGatheringBell; Core boot, settings, credentials, JWT/OAuth, provider requests, normalization, locking, cache, WP-Cron, agenda/upcoming, admin and lifecycle. |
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
- Three English shortcodes: gathering_bell_calendar, gathering_bell_agenda, gathering_bell_upcoming. English and Portuguese attributes remain supported.
- GET REST namespace the-gathering-bell/v1: /events, /upcoming, /info. These endpoints are public by design. Limit returned fields and exclude descriptions, guests, organizer data, attachments, non-confirmed/non-default events and private/confidential events. Do not equate public visibility with a safe publication policy.
- Options gathering_bell_settings, gathering_bell_display_settings and gathering_bell_integration_settings; synchronization state/cache/lock and transient retain their historical gathering_bell_poc_* names. Hook gathering_bell_poc_sync and schedule gathering_bell_interval. Do not normalize these names without a migration plan.
- GATHERING_BELL_GOOGLE_CREDENTIALS supplies a private filesystem path. GATHERING_BELL_GOOGLE_CALENDAR_ID supplies the default calendar ID. Core::settings() overlays saved settings on the defaults, so a saved ID takes precedence, including an explicitly empty ID. Scope calendar.events.readonly. TLS verification stays enabled. No public Calendar ACL or write scope required.
- Current code bounds provider requests (MAX_EVENTS 5000, MAX_PAGES 20, PAGE_SIZE 250, HTTP_TIMEOUT 5 seconds, front/worker budgets 8/45 seconds, LOCK_TTL 120 seconds); confirm code before changing or relying on these values.
- Temporary provider failures may retain a still-valid snapshot; confirmed auth/configuration failures invalidate it. Expiry and recovery must be correct in dynamic and server modes, including when the last-sync indicator is hidden. No-store REST and fallback; page-cache exclusions for server-rendered event pages. Static no-JS HTML cannot remove previously delivered data.
- Narrow graphical list uses calendar container width below 640 CSS px. Preserve accepted day grouping (24 px heading top, 8 px heading/list gap, 12 px between event cards, 16 px lateral and bottom spacing), text wrapping, accessibility and desktop rendering.

## Refresh and caching in the 1.0.1 candidate

Native WP-Cron, manual requests and configured on-demand list requests can refresh the snapshot. One frontend request attempts refresh at most once. A competing worker with an active lease prevents another provider fetch. Keep /info read-only. Exclude canonical REST URLs, equivalent rest_route requests and the HTML fallback through admin-post.php from CDNs and caches. Also exclude pages with server-rendered event data. Hosts can apply appropriate rate limits without caching those responses. Previously sent data and static HTML cannot be recalled.

## Publication authority in the 1.0.1 candidate

One non-autoloaded site option, `gathering_bell_publication`, holds the lease deadline, a unique revision, the snapshot, diagnostics and the cached OAuth token. Read access uses the database row and bypasses the WordPress object cache. Worker acquisition, release and publication use exact conditional updates through the existing wpdb connection. The snapshot, token and diagnostic change together. Provider I/O runs outside SQL. Settings changes use the same lease and invalidate the snapshot before making a changed source visible. Public readers reject unset or malformed calendar identifiers, source mismatches, expired snapshots and inactive or unreadable authority. The REST info route performs no writes or synchronization.

Deactivation first confirms a stopped revision that no worker can overwrite. Uninstall uses that boundary before cleanup, and a fresh activation creates a new revision. A stale native WP-Cron callback may still run after cancellation or rescheduling, but cannot publish against a stopped or missing row. Third-party options and schedules retain their existing handling. Existing installs initialize the new row through the administrative schedule reconciliation or explicit activation. Legacy snapshots are ignored and the next successful synchronization builds a new one. Drain workers of the previous release before upgrading or rolling back, since the previous implementation does not participate in this protocol.

The database evidence covers stock WordPress 6.4 in Windows on MySQL 8.4 and MariaDB 10.11 with the ordinary autocommit connection to a single authoritative database. This design does not establish durability inside an ambient transaction started by another component, coherent reads through replicas or custom routing, or the identity of a remote primary. A process may already be sending a response when revocation is confirmed. The lease is checked in application code. A conditional update blocked until after the lease deadline can succeed if no successor has changed the revision. The deadline is therefore a recovery limit, not a database commit deadline.

Changes made outside the plugin can escape the protocol, including an invalid configuration that is restored before a worker can persist its observation. A provider denial suppresses publication for the observing request. The worker attempts atomic invalidation and can retry once under the original lease before its deadline. The retry never fetches again or adopts a newer revision. A valid snapshot remains available during the fetch and on transient provider failures. If invalidation fails to persist, another request may still serve the last valid snapshot until its original expiry or a later confirmed invalidation. Neither failure path extends its timestamp. The maintainer accepted this residual risk to preserve availability. Durable revocation under that fault, and ambient transactions or special SQL topologies, are outside the demonstrated guarantees.

## Lifecycle
Activation initializes only missing Gathering Bell settings and manages its own schedule. Deactivation cancels that schedule. Uninstall preserves settings by default, removes temporary data subject to lock safety, and only purges current administrative settings with GATHERING_BELL_DELETE_DATA_ON_UNINSTALL === true. Other plugins’ data and schedules, credentials and Google Calendar events are left intact. Network-wide cleanup is unsupported.

See SECURITY.md for secure deployment, and THIRD-PARTY-NOTICES.txt in the plugin plus the repository audit for provenance and license limits.
