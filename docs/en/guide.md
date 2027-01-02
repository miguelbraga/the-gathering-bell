# Installation and usage — 1.1.0

See [the full technical reference](reference.txt) for precise shortcode parameters, API fields, cache and uninstall. Use disposable staging and fictitious events first. Minimum compatibility was confirmed by the maintainer in WordPress 6.4 / PHP 8.2.29.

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

Use an absolute filesystem path to a regular file readable by PHP. A Windows drive path such as `C:/site-private/google-calendar.json` is supported. Relative paths, PHP wrappers, explicit UNC paths and device paths are refused. Keep the configured name and its resolved destination outside the WordPress directory and every public root.

On shared hosting, confirm the public document root with the hosting provider. If HTTP omits `DOCUMENT_ROOT`, or WP-CLI or CLI-driven cron receives an absent or empty value, declare the actual public directory in `wp-config.php`:

```php
define('GATHERING_BELL_PUBLIC_ROOT', '/home/USER/public_html');
```

This directory must be verifiable by PHP and is checked alongside WordPress and any known server document root. HTTP and WP-Cron triggered through HTTP reject a supplied empty, invalid or inaccessible `DOCUMENT_ROOT` even with the constant. CLI only treats absence or an empty string as missing. Use restrictive permissions for the credential and its parent directories. The administrator must account for other virtual hosts, aliases, links from public locations (including hard links), mapped drives, remote mounts and storage aliases. PHP cannot reliably detect all of these or prove that a file is protected from HTTP or physically local.

Upload the **installable plugin ZIP**, not the development bundle. Activate, open The Gathering Bell → Settings, enter Calendar ID and save. In Diagnostics, select Synchronize now. Confirm success and event count. Keep native WP-Cron enabled. No Composer, external cron or browser API key is required. Choose theme/palette and freshness settings in Appearance; loading mode in Integration; use Shortcodes to generate syntax.

```text
[gathering_bell_calendar view="month"]
[gathering_bell_agenda days="30"]
[gathering_bell_upcoming limit="5" days="7"]
```

Use a Shortcode block or compatible builder module. Dynamic mode is recommended with page cache. Exclude `/wp-json/the-gathering-bell/v1/*`, `/wp-json/the-gathering-bell/federation/v1/*`, public `admin-post.php` fallback, and equivalent `rest_route` URLs. Exclude all server-mode pages. Purge old page and asset caches after configuration/updates. Test create, edit, delete and private marking in Google, and verify after sync without page purge.

### Multiple calendars

The default setup uses one calendar. To add more, back up the files and database together and confirm the optional migration in Settings. It clears the cache. The original source remains the default. Share each publication calendar with the same reader account, authorize publication and choose the public view. Synchronize in Diagnostics. See the [technical reference](reference.txt) for selection, federation and rollback.

### Divi 4.27.9

Insert the shortcode in a **Text** module, save and check the published page. In the tested Divi 4.27.9 setup, Text rendered the calendar, agenda and upcoming events. The **Code** module failed to render the graphical calendar, although the two lists worked. If the calendar is missing, move the shortcode to Text and clear the page cache. This observation is specific to the tested version.

## Troubleshooting
| Symptom | Check |
|---|---|
| No events | Calendar ID, reader access, sync success, horizon and date filters; an empty calendar may be valid. |
| Authorization error | Key path/permissions, API enabled, correct service account, reader role, Workspace policy; never send real JSON to support. |
| Stale events | Diagnostic timestamp, WP-Cron, on-demand mode, API no-store and cache exclusions. A page left open can expire and remove events. |
| Wrong language/time | WordPress site/user language, time zone and date/time settings. Titles are not translated. |
| Update | Back up the site and verify settings and canonical shortcodes after updating. |

Review publication content before saving. Keep the internal calendar private and unshared. For accidental sensitive publication: remove it, force sync, verify REST and purge improper caches. Previously received information cannot be recalled. No GDPR/WCAG certification is claimed. Use the reference for uninstall; delete settings only when intentionally removing the plugin.

## Uninstallation and fresh setup
Settings are retained by default. To remove them explicitly, follow the technical reference, including the wp-config.php constant and the precautions for an active synchronization. The WordPress deletion dialog may warn that plugin data will be deleted even when settings retention is enabled. The actual cleanup follows the policy above. For a clean setup, use a fresh staging installation without existing The Gathering Bell settings or a calendar ID constant.
