=== The Gathering Bell ===
Contributors: miguelbraga
Tags: calendar, catholic, church, google calendar, events
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 1.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Publish Catholic pastoral calendars and community events from a privately shared Google Calendar.

== Description ==

The Gathering Bell is an independent open-source plugin by Miguel Braga for Catholic parishes and ecclesial communities. Staff manage events in Google Calendar; the plugin publishes one or more dedicated calendars on WordPress. It is not an official product of the Catholic Church, Google or WordPress.

* Monthly, weekly, daily and list views, plus chronological agenda and upcoming events shortcodes.
* Five locally bundled FullCalendar themes and 18 theme/palette combinations; responsive layout for narrow containers.
* Read-only Google service account access, native WP-Cron, local cache and manual/on-demand synchronization.
* Dynamic REST loading or server rendering; optional last successful synchronization and freshness status.
* English and Portuguese (Portugal), selected by WordPress.

Use a separate publication calendar, privately shared with a dedicated reader service account. Never connect an internal pastoral calendar containing private information. Only enter events intended for publication. Test with fictitious data on a staging site first.

Multiple calendars are optional. Settings offers an explicit migration that clears the cache. Events may be unavailable until synchronization completes. The initial calendar remains the default. Add calendars shared with the same reader account, authorize publication for each, then select a single calendar or all authorized calendars.

The shortcode generator supports source selection. A filter can only narrow the public view. Diagnostics shows per-calendar synchronization, cache validity and resource failures. Partial coverage is identified in the public view and by X-TGB-Coverage. X-TGB-Truncated indicates a result limit. Optional federation export includes only explicitly selected public sources. Other public events remain available through REST v1.

== Installation ==

Requires WordPress 6.4+, PHP 8.2+ and OpenSSL. No Composer, SSH or external cron required. Network activation is not supported; multisite compatibility is not validated. Use current security-supported WordPress and PHP in production.

1. Back up files and database. Create a separate publication calendar in Google Calendar.
2. In Google Cloud, enable the Google Calendar API and create a dedicated service account and its JSON key. No domain-wide delegation is needed. Share only the publication calendar with the account as a reader.
3. Store the JSON outside WordPress and every public document root with restrictive permissions (0600 where feasible). Never upload it to the media library.
4. Add the following to wp-config.php before WordPress loads, using your real private file path: `define('GATHERING_BELL_GOOGLE_CREDENTIALS', '/home/USER/private/google-calendar.json');`
   Use a regular, readable file at an absolute filesystem path. Relative paths, PHP wrappers, explicit UNC paths and devices are refused. When HTTP omits DOCUMENT_ROOT, or WP-CLI or CLI cron omits it or supplies an empty value, set GATHERING_BELL_PUBLIC_ROOT to the verified public directory. An invalid HTTP root still blocks reading. Keep the credentials and parent directories protected, including against exposure by aliases or links.
5. Install and activate the plugin. Open The Gathering Bell > Settings, enter the calendar ID and save. In Diagnostics, run the first synchronization. Keep WP-Cron enabled.
6. Configure appearance and integration. Insert shortcodes and apply the cache exclusions below.

== Frequently Asked Questions ==

= How do I display the calendar? =

* `[gathering_bell_calendar]` — graphical calendar.
* `[gathering_bell_calendar view="week" mobile="list"]` — weekly calendar, list on mobile.
* `[gathering_bell_agenda days="7" limit="20"]` — chronological agenda.
* `[gathering_bell_upcoming limit="5" days="30"]` — upcoming events.

Use the built-in shortcode generator for additional settings. Shortcode identifiers are English in both languages. The interface follows WordPress language settings; event titles and locations are not translated.

= Which external services does the plugin use? =

Google Calendar API is required for synchronization. When configured by an administrator, the server sends a signed OAuth assertion to https://oauth2.googleapis.com/token and fetches calendar data from https://www.googleapis.com/calendar/v3/ using the administrator-provided service account. The scope is calendar.events.readonly and the calendar role must be reader. The Google service processes the authentication assertion and calendar requests; see [Google API terms](https://developers.google.com/terms) and [Google privacy policy](https://policies.google.com/privacy). No telemetry or third-party intermediary is used. FullCalendar assets are served locally.

= What data is published? =

The API requests event titles, dates, locations, identifiers, status, visibility and event type. Private, confidential, non-confirmed and non-default events are excluded. Public responses include title, start/end, all-day status, location, an opaque event identifier and formatted labels. Public responses may also include the editorial name, color and opaque identifier of each published source. The source identifier is generated by the plugin and is not the Google Calendar ID. Descriptions, guests, organizer data, attachments, keys and tokens are not published. The key stays on the server. WordPress may retain a local snapshot, a temporary access token and synchronization diagnostics. Expired tokens and older records can remain in storage or backups until overwritten or cleared. Protect backups. Event titles and locations may contain personal data. The WordPress privacy policy editor offers suggested text for the site operator to review and adapt. Public REST endpoints are intentionally unauthenticated; CORS is not authentication. Already received data cannot be recalled. No GDPR compliance claim is made.

= How should I configure caching? =

Dynamic mode loads events via same-origin REST. Exclude /wp-json/the-gathering-bell/v1/*, /wp-json/the-gathering-bell/federation/v1/*, equivalent rest_route requests and admin-post.php (public fallback) from caches/CDNs. Verify no-store. Exclude pages containing server-rendered event data from page caches. Purge page and asset caches after changing settings or upgrading. The plugin uses its own local event cache; native WP-Cron, manual and on-demand synchronization are supported. A valid public list request can trigger a bounded refresh when on-demand synchronization is enabled. The /info route reads status without triggering a refresh. Temporary Google failures can retain the last valid snapshot until its original expiry. An observed revocation suppresses the snapshot for that request. If invalidation cannot be saved, other requests may still see the previous snapshot until its original expiry or a later confirmed invalidation. JavaScript removes expired displayed data, but static HTML without JavaScript cannot do so. Apply appropriate host-level rate limits to public REST/fallback requests if needed, without caching those responses.

= What happens when I update The Gathering Bell? =

The plugin preserves its existing settings and canonical shortcodes. Back up the site before upgrading. Other plugins’ settings, cron tasks and content are left untouched.

= Why are my settings still present after deleting and reinstalling the plugin? =

The native WordPress deletion dialog may warn that plugin data will be deleted even though The Gathering Bell retains its settings by default. Deactivation and uninstall clear the plugin's temporary data and schedule, subject to synchronization safety checks. To explicitly remove local settings on a single-site installation, back up first, deactivate, wait for synchronization to finish (at least 120 seconds if uncertain), add `define('GATHERING_BELL_DELETE_DATA_ON_UNINSTALL', true);` to wp-config.php before deleting the plugin, then remove the constant. An active synchronization lock prevents uninstall cleanup; reinstall, deactivate, wait and retry if necessary. Network-wide cleanup is not supported.

The plugin never deletes the Google credential file, Google Calendar events, wp-config.php or other plugins’ settings. For a clean setup, use a fresh staging installation without existing The Gathering Bell settings or a calendar ID constant.

= Where can I find source code and documentation? =

Project source, full English and Portuguese guides, development tests, dependency audit and security reporting information: [GitHub](https://github.com/miguelbraga/the-gathering-bell).

FullCalendar Standard 7.1.5 is bundled locally under MIT. [Upstream source](https://github.com/fullcalendar/fullcalendar/tree/v7.1.5) and [release](https://github.com/fullcalendar/fullcalendar/releases/tag/v7.1.5). Exact source/package references and original notices for identified runtime dependencies are in THIRD-PARTY-NOTICES.txt. Translation sources are included in languages/. The plugin is licensed GPL-2.0-or-later. Independent reproduction of the compiled upstream bundle and comprehensive security/accessibility certification are not claimed.

== Screenshots ==

1. Monthly pastoral calendar with fictional community events.
2. Weekly calendar with timed events and an all-day event.
3. Responsive mobile list view, grouping events by date.
4. Event details with date, time and location.
5. General settings and Google Calendar configuration.
6. Calendar themes and appearance customization.
7. Built-in shortcode generator.
8. Synchronization diagnostics.

== Changelog ==

= 1.1.0 =

* Add optional multiple calendar management, per-source synchronization and scoped public selection.
* Add opt-in federation export and distinguish partial coverage from result truncation.
* Preserve the single-calendar default and existing shortcode and REST v1 contracts.
* Improve dense calendar views, list and HTML alternatives, diagnostics and keyboard navigation.

= 1.0.1 =

* Harden calendar configuration, credentials, administrative methods and CORS.
* Coordinate publication and revocation across concurrent workers.
* Add bilingual privacy guidance. Replace legacy shortcodes with the documented canonical tags.

= 1.0.0 =
* First stable version, with calendar, agenda, upcoming events and read-only Google Calendar integration.
* Correct Portuguese MO compatibility with WordPress 6.4.
* Include audited third-party notices and bilingual documentation.
* Improve responsive list layout and spacing across all five themes.
* Provide canonical shortcode and REST interfaces.
