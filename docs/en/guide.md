# Installation and usage — 1.0.0

See [the full technical reference](reference.txt) for precise shortcode parameters, API fields, migration, cache and uninstall. Use disposable staging and fictitious events first. Minimum compatibility was confirmed by the maintainer in WordPress 6.4 / PHP 8.2.29.

## Google setup
1. In an institution-controlled account, create a publication calendar separate from the internal pastoral calendar. Give staff editing access through individual accounts; only enter public events.
2. In [Google Cloud Console](https://console.cloud.google.com/), create/select a dedicated project, enable Google Calendar API and create a dedicated Service Account (IAM & Admin). No domain-wide delegation or unrelated project access. Create a JSON key if organizational policy permits. If key creation or external sharing is restricted, ask the Workspace administrator for an approved configuration; never make the calendar public or weaken policies as a workaround.
3. Share only the publication calendar with the service account email as **See all event details** (reader), not editor or owner. Copy the Calendar ID from Integrate calendar. Keep the calendar private.
4. Store the JSON outside WordPress and every public root. Restrict permissions (0600 where feasible and readable by PHP). Never upload it to Media or commit it. Protect backups. [Sharing](https://developers.google.com/workspace/calendar/api/concepts/sharing) · [Service accounts](https://developers.google.com/identity/protocols/oauth2/service-account).

## WordPress setup
Back up staging. Add to wp-config.php before WordPress loads, using the real private path:

```php
define('GATHERING_BELL_GOOGLE_CREDENTIALS', '/home/USER/private/google-calendar.json');
```

Upload the **installable plugin ZIP**, not the development bundle. Activate, open The Gathering Bell → Settings, enter Calendar ID and save. In Diagnostics, select Synchronize now. Confirm success and event count. Keep native WP-Cron enabled. No Composer, external cron or browser API key is required. Choose theme/palette and freshness settings in Appearance; loading mode in Integration; use Shortcodes to generate syntax.

```text
[gathering_bell_calendar view="month"]
[gathering_bell_agenda days="30"]
[gathering_bell_upcoming limit="5" days="7"]
```

Use a Shortcode block or compatible builder module. Dynamic mode is recommended with page cache. Exclude `/wp-json/the-gathering-bell/v1/*`, public `admin-post.php` fallback, equivalent `rest_route` URLs and legacy REST namespace on migrated sites. Exclude all server-mode pages. Purge old page and asset caches after configuration/updates. Test create, edit, delete and private marking in Google, and verify after sync without page purge.

## Troubleshooting
| Symptom | Check |
|---|---|
| No events | Calendar ID, reader access, sync success, horizon and date filters; an empty calendar may be valid. |
| Authorization error | Key path/permissions, API enabled, correct service account, reader role, Workspace policy; never send real JSON to support. |
| Stale events | Diagnostic timestamp, WP-Cron, on-demand mode, API no-store and cache exclusions. A page left open can expire and remove events. |
| Wrong language/time | WordPress site/user language, time zone and date/time settings. Titles are not translated. |
| Migration | Deactivate old plugin first; follow reference migration/rollback. Do not delete the old plugin before ensuring rollback. |

Review publication content before saving. Keep the internal calendar private and unshared. For accidental sensitive publication: remove it, force sync, verify REST and purge improper caches. Previously received information cannot be recalled. No GDPR/WCAG certification is claimed. Use the reference for uninstall; delete settings only when intentionally removing the plugin.

## Uninstallation and fresh setup
Settings are retained by default. To remove them explicitly, follow the technical reference, including the wp-config.php constant and the precautions for an active synchronization. The WordPress deletion dialog may warn that plugin data will be deleted even when settings retention is enabled. The actual cleanup follows the policy above. On a migrated installation, a subsequent activation can import retained Agenda Paroquial settings again, even after explicit removal of The Gathering Bell settings. For a genuinely clean setup, use a fresh staging installation without legacy options or calendar-ID overrides. On an existing site, back up the database and confirm that Agenda Paroquial is no longer needed before deliberately removing its three settings options (apgc_settings, apgc_display_settings, apgc_integration_settings). Never delete legacy settings merely to perform an ordinary upgrade.
