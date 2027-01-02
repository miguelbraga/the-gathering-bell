<?php
/**
 * Plugin Name: The Gathering Bell
 * Description: Publish Catholic pastoral calendars and community events from a privately shared Google Calendar.
 * Version: 1.1.0
 * Requires at least: 6.4
 * Requires PHP: 8.2
 * Author: Miguel Braga
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain: the-gathering-bell
 * Domain Path: /languages
 */
namespace TheGatheringBell;

use \DateTimeImmutable;
use \DateTimeZone;
use \Exception;
use \RuntimeException;
use \Throwable;
use \WP_Error;

if (!defined('ABSPATH')) exit;

class SyncError extends RuntimeException {}
final class IdentityError extends SyncError {}

final class Core {
    const HOOK = 'gathering_bell_poc_sync';
    const CACHE = 'gathering_bell_poc_cache';
    const STATE = 'gathering_bell_poc_state';
    const LOCK = 'gathering_bell_poc_lock';
    const RETRY = 60;
    const MAX_EVENTS = 5000;
    const MAX_PAGES = 20;
    const PAGE_SIZE = 250;
    const HTTP_TIMEOUT = 5;
    const FRONT_BUDGET = 8;
    const WORKER_BUDGET = 45;
    const LOCK_TTL = 120;
    const TOKEN = 'gathering_bell_poc_token';
    const VERSION = '1.1.0';
    const SETTINGS = 'gathering_bell_settings';
    const SCHEDULE = 'gathering_bell_interval';
    private static $shortcode_hook = '';
    private static $config = null;
    private static $front_attempted = false;
    private static $publication_denied = false;
    private static array $denied_sources = [];
    const TZ = 'Europe/Lisbon';
    const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    const SCOPE = 'https://www.googleapis.com/auth/calendar.events.readonly';

    public static function boot() {
        add_action('init', [self::class, 'translations'], 0);
        add_filter('cron_schedules', [self::class, 'schedules']);
        add_action(self::HOOK, [self::class, 'sync']);
        add_action('admin_init', [self::class, 'ensure_schedule']);
        add_action('admin_init', [self::class, 'privacy_policy']);
        add_action('admin_menu', [self::class, 'menu']);
        add_action('admin_post_gathering_bell_poc_sync', [self::class, 'manual']);
        add_action('admin_post_gathering_bell_save', [self::class, 'save']);
        add_action('admin_post_gathering_bell_catalog', [self::class, 'catalogPost']);
        add_action('admin_post_gathering_bell_clear', [self::class, 'clear']);
        add_action('admin_enqueue_scripts', [self::class, 'admin_assets']);
        add_shortcode('gathering_bell_agenda', [self::class, 'shortcode']);
        add_shortcode('gathering_bell_upcoming', [self::class, 'shortcode']);
    }
    public static function translations() {
        // Bundled translations must also load on independent ZIP installations.
        // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Supports bundled translations outside WordPress.org.
        load_plugin_textdomain('the-gathering-bell', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    public static function script($handle, $url, $deps = [], $version = null) {
        $deps[] = 'wp-i18n';
        wp_enqueue_script($handle, $url, array_values(array_unique($deps)), $version ?? self::VERSION, true);
        wp_set_script_translations($handle, 'the-gathering-bell', __DIR__ . '/languages');
    }
    public static function activation($network = false) {
        self::translations();
        if ($network) wp_die(esc_html__('Network activation is not supported. Activate separately on each site.', 'the-gathering-bell'));
        if (!Publication::start(true) || !self::activate()) wp_die(esc_html__('Could not initialize the calendar schedule. Check the configuration and try again.', 'the-gathering-bell'));
    }
    // Null means invalid; the empty string is the explicit disconnected state.
    public static function validate_calendar_id($value): ?string {
        if (!is_string($value) || preg_match('/\p{Cc}/u', $value) !== 0) return null;
        $id = trim($value, ' ');
        if ($id === '') return '';
        if (strlen($id) > 1024 || substr_count($id, '@') !== 1) return null;
        [$local, $domain] = explode('@', $id, 2);
        if (strlen($domain) > 253 || !preg_match('/\A[A-Za-z0-9_+-]+(?:\.[A-Za-z0-9_+-]+)*\z/', $local)) return null;
        $label = '[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?';
        return preg_match('/\A'.$label.'(?:\.'.$label.')+\z/', $domain) ? $id : null;
    }
    public static function credential_path(): ?string {
        $path = defined('GATHERING_BELL_GOOGLE_CREDENTIALS') ? GATHERING_BELL_GOOGLE_CREDENTIALS : '';
        return is_string($path) ? $path : null;
    }
    // Convert public English attributes to the established internal representation.
    public static function attributes($atts) {
        if (!is_array($atts)) return [];
        $keys = ['view'=>'vista','days'=>'dias','limit'=>'limite','height'=>'altura','navigation'=>'navegacao','view_selector'=>'seletor_vistas','details'=>'detalhes','loading'=>'carregamento','last_sync'=>'atualizacao','status'=>'estado','sync_format'=>'formato_atualizacao','sync_alignment'=>'alinhamento_atualizacao'];
        foreach ($keys as $en=>$old) if (array_key_exists($en,$atts)) $atts[$old]=$atts[$en];
        $maps = ['vista'=>['month'=>'mes','week'=>'semana','day'=>'dia','list'=>'lista'],'mobile'=>['month'=>'mes','list'=>'lista','same'=>'igual'], 'carregamento'=>['dynamic'=>'dinamico','server'=>'servidor'], 'formato_atualizacao'=>['absolute'=>'absoluto','relative'=>'relativo','both'=>'ambos'], 'alinhamento_atualizacao'=>['left'=>'esquerda','center'=>'centro','right'=>'direita']];
        foreach (['navegacao','seletor_vistas','detalhes','atualizacao','estado'] as $k) $maps[$k]=['yes'=>'sim','no'=>'nao'];
        foreach ($maps as $k=>$values) if (isset($atts[$k]) && is_string($atts[$k]) && isset($values[$atts[$k]])) $atts[$k]=$values[$atts[$k]];
        return $atts;
    }
    public static function date_format() { return (string)get_option('date_format', 'F j, Y'); }
    public static function time_format() { return (string)get_option('time_format', 'g:i a'); }
    public static function locale() { return str_replace('_','-',determine_locale()); }
    public static function diagnostic_message($message) {
        if (!is_string($message)) return '';
        // Stored messages are canonical English; translation is deferred until display.
        $messages = [
            'Configure the calendar ID in the plugin settings and the credentials path in wp-config.php.' => __('Configure the calendar ID in the plugin settings and the credentials path in wp-config.php.', 'the-gathering-bell'),
            'Invalid service account JSON file.' => __('Invalid service account JSON file.', 'the-gathering-bell'),
            'Calendar API: invalid event list.' => __('Calendar API: invalid event list.', 'the-gathering-bell'),
            'Calendar API: the reader role is required exactly.' => __('Calendar API: the reader role is required exactly.', 'the-gathering-bell'),
            'The PHP OpenSSL extension is unavailable.' => __('The PHP OpenSSL extension is unavailable.', 'the-gathering-bell'),
            'PHP cannot access the credentials file.' => __('PHP cannot access the credentials file.', 'the-gathering-bell'),
            'Cannot verify the public web roots. Check DOCUMENT_ROOT and GATHERING_BELL_PUBLIC_ROOT.' => __('Cannot verify the public web roots. Check DOCUMENT_ROOT and GATHERING_BELL_PUBLIC_ROOT.', 'the-gathering-bell'),
            'Use an absolute filesystem path for the Google credentials in wp-config.php.' => __('Use an absolute filesystem path for the Google credentials in wp-config.php.', 'the-gathering-bell'),
            'The credentials file must be outside the public web root and WordPress installation.' => __('The credentials file must be outside the public web root and WordPress installation.', 'the-gathering-bell'),
            'Synchronization time limit reached.' => __('Synchronization time limit reached.', 'the-gathering-bell'),
            ': HTTPS connection failed.' => __(': HTTPS connection failed.', 'the-gathering-bell'),
            'Invalid request; check credentials and the server clock.' => __('Invalid request; check credentials and the server clock.', 'the-gathering-bell'),
            'Authentication denied.' => __('Authentication denied.', 'the-gathering-bell'),
            'Check the API, permissions and quotas.' => __('Check the API, permissions and quotas.', 'the-gathering-bell'),
            'Check the calendar ID and sharing settings.' => __('Check the calendar ID and sharing settings.', 'the-gathering-bell'),
            'Request limit reached.' => __('Request limit reached.', 'the-gathering-bell'),
            'Try again later.' => __('Try again later.', 'the-gathering-bell'),
            ': Invalid JSON response.' => __(': Invalid JSON response.', 'the-gathering-bell'),
            'Could not sign the authentication request.' => __('Could not sign the authentication request.', 'the-gathering-bell'),
            'OAuth: missing token.' => __('OAuth: missing token.', 'the-gathering-bell'),
            'Page limit reached; no partial event list was published.' => __('Page limit reached; no partial event list was published.', 'the-gathering-bell'),
            'Synchronization completed.' => __('Synchronization completed.', 'the-gathering-bell'),
            'Unexpected synchronization error.' => __('Unexpected synchronization error.', 'the-gathering-bell'),
        ];
        if (isset($messages[$message])) return $messages[$message];
        if (preg_match('/^(OAuth|Calendar API): HTTP (\d+)\. (.*)$/D',$message,$m)) return sprintf(
            /* translators: 1: API stage, 2: HTTP status code, 3: Diagnostic explanation. */
            __('%1$s: HTTP %2$s. %3$s', 'the-gathering-bell'),$m[1],$m[2],$messages[$m[3]]??$m[3]
        );
        foreach (['OAuth','Calendar API'] as $stage) if (str_starts_with($message,$stage.': ')) return $stage.($messages[substr($message,strlen($stage))]??substr($message,strlen($stage)));
        return $message;
    }
    public static function defaults() {
        $id = self::validate_calendar_id(defined('GATHERING_BELL_GOOGLE_CALENDAR_ID') ? GATHERING_BELL_GOOGLE_CALENDAR_ID : '');
        return ['name'=>'The Gathering Bell', 'id'=>$id, 'interval'=>5, 'max_age'=>30, 'months'=>12, 'on_demand'=>1, 'limit'=>5, 'timezone'=>$id !== null && $id !== '' ? self::TZ : 'site'];
    }
    public static function settings() {
        return self::$config ??= self::settings_from(get_option(self::SETTINGS, new \stdClass()));
    }
    private static function settings_from($saved) {
        $defaults = self::defaults();
        if ($saved instanceof \stdClass) return $defaults;
        // A staged catalog must never fall back to the calendar constant.
        if (!is_array($saved)) return array_replace($defaults, ['id'=>null]);
        if (array_key_exists('catalog', $saved)) return array_replace($defaults, $saved, ['id'=>null]);
        $settings = array_replace($defaults, $saved);
        $settings['id'] = self::validate_calendar_id($settings['id']);
        return $settings;
    }
    private static function reload_settings() {
        wp_cache_delete(self::SETTINGS, 'options');
        wp_cache_delete('notoptions', 'options');
        self::$config = null;
    }
    private static function read_publication_settings() {
        $raw = Publication::raw(self::SETTINGS);
        $saved = $raw === null ? new \stdClass() : maybe_unserialize($raw);
        self::$config = self::settings_from($saved);
        return $saved;
    }
    private static function initialize_settings() {
        $missing = new \stdClass();
        if (get_option(self::SETTINGS, $missing) !== $missing) return true;
        $defaults = self::defaults();
        // An invalid constant remains effective until corrected or overridden explicitly.
        if ($defaults['id'] === null) unset($defaults['id']);
        add_option(self::SETTINGS, $defaults, '', false);
        self::reload_settings();
        return is_array(get_option(self::SETTINGS, null));
    }
    private static function timezone() {
        $name = self::settings()['timezone'];
        try { return $name === 'site' ? wp_timezone() : new DateTimeZone($name); }
        catch (Exception $e) { return new DateTimeZone(self::TZ); }
    }
    private static function fresh() { return (int) self::settings()['interval'] * 60; }
    private static function max_age() { return (int) self::settings()['max_age'] * 60; }
    public static function schedules($s) {
        // Keep the legacy schedule key available while upgrading existing jobs.
        $s['gathering_bell_five_minutes'] = ['interval' => 300, 'display' => __('The Gathering Bell: 5 minutes (legacy)', 'the-gathering-bell')];
        $s[self::SCHEDULE] = ['interval' => self::fresh(), 'display' => __('The Gathering Bell: ', 'the-gathering-bell') . self::settings()['interval'] . ' min'];
        return $s;
    }
    public static function privacy_policy() {
        if (!function_exists('wp_add_privacy_policy_content')) return;
        wp_add_privacy_policy_content('The Gathering Bell',
            '<p>' . esc_html__('This site can use The Gathering Bell to publish events from a dedicated Google Calendar shared with a read-only service account. When the site administrator configures the integration, the WordPress server sends a signed authentication assertion and calendar requests to Google. The service account key stays on the server. Google processes the requests under its terms and privacy policy.', 'the-gathering-bell') . '</p>'
            . '<p>' . esc_html__('The plugin requests event titles, start and end information, locations, identifiers, status, visibility and event type. It keeps a local snapshot of eligible events and may store a temporary access token and synchronization diagnostics in WordPress. Public views and unauthenticated endpoints may show titles, dates, all-day status, locations and opaque event identifiers. Public responses may also include the editorial name, color and opaque identifier of each published source. The source identifier is generated by the plugin and is not the Google Calendar ID. The plugin excludes events marked private or confidential. It does not publish guest lists, descriptions, organizer details, attachments, keys or tokens. Titles and locations can contain personal data. Only place information intended for publication in the publication calendar.', 'the-gathering-bell') . '</p>'
            . '<p>' . esc_html__('The site configuration determines how long the plugin may serve a snapshot. Older records and expired access tokens may remain in storage or backups until overwritten or cleared. Protect backups and restrict access. Removing an event or changing sharing does not recall copies already received or cached by visitors or intermediaries. Contact the site operator about the site\'s retention and privacy practices.', 'the-gathering-bell') . '</p>'
        );
    }
    public static function ensure_schedule() {
        if (!current_user_can('manage_options')) return;
        self::activate();
        global $pagenow;
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only menu redirect.
        $page = isset($_GET['page']) && is_string($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
        if ($pagenow === 'options-general.php' && $page === 'gathering-bell-poc') { wp_safe_redirect(admin_url('admin.php?page=gathering-bell-poc')); exit; }
    }
    public static function activate() {
        if (!Publication::start() || !self::initialize_settings()) return false;
        $event = wp_get_scheduled_event(self::HOOK);
        if ($event && $event->schedule === self::SCHEDULE && (int) $event->interval === self::fresh()) return true;
        if ($event) {
            $removed = wp_clear_scheduled_hook(self::HOOK, [], true);
            if (is_wp_error($removed) || $removed === false || wp_next_scheduled(self::HOOK)) return false;
        }
        return (bool) (wp_schedule_event(time() + min(60, self::fresh()), self::SCHEDULE, self::HOOK, [], true) === true);
    }
    public static function deactivate() {
        if (Publication::stop() === false) {
            wp_die(esc_html__('Unexpected synchronization error.', 'the-gathering-bell'), '', ['response'=>503]);
        }
        wp_clear_scheduled_hook(self::HOOK);
        delete_option(self::CACHE); delete_option(self::STATE); delete_transient(self::TOKEN);
        // Keep the stopped authority until explicit activation or uninstall.
    }
    private static function config_id(): ?string { return self::settings()['id']; }
    private static function calendar_connected(): bool {
        $id = self::config_id();
        return $id !== null && $id !== '';
    }
    public static function fingerprint(?string $id = null): ?string {
        $id ??= self::config_id();
        if ($id === null) return null;
        $tz = self::timezone()->getName(); $months = (int) self::settings()['months'];
        // Preserve the fingerprint of compatible The Gathering Bell snapshots.
        return hash('sha256', $tz === self::TZ && $months === 12 ? $id : wp_json_encode([$id, $tz, $months]));
    }
    // Normalize separators only on Windows; a backslash is an ordinary POSIX filename byte.
    private static function local_absolute_path($value): ?string {
        if (!is_string($value) || $value === '' || preg_match('/[\x00-\x1f\x7f]/', $value)) return null;
        if (DIRECTORY_SEPARATOR === '\\') {
            $value = str_replace('\\', '/', $value);
            if (!preg_match('~\A[A-Za-z]:/~', $value) || preg_match('/[<>:"|?*]/', substr($value, 2)) ||
                preg_match('//u', $value) !== 1) return null;
            foreach (explode('/', substr($value, 3)) as $part) {
                if ($part === '') continue;
                // Win32 aliases, alternate streams, and trailing dots/spaces are ambiguous.
                if (preg_match('/[. ]\z/', $part) || preg_match('/\A(?:CON|PRN|AUX|NUL|COM[0-9¹²³]|LPT[0-9¹²³]|CONIN\$|CONOUT\$|CLOCK\$) *(?:\.|\z)/iu', $part)) return null;
            }
        } elseif ($value[0] !== '/' || str_starts_with($value, '//')) {
            return null;
        }
        foreach (explode('/', $value) as $part) {
            if ($part === '.' || $part === '..') return null;
        }
        // Collapse redundant interior separators without changing the meaning of POSIX names.
        $path = preg_replace('~/+~', '/', $value);
        if (DIRECTORY_SEPARATOR === '/' && preg_match('~\A/(?:dev|proc|sys)(?:/|\z)~', $path)) return null;
        return $path;
    }
    private static function canonical_path(string $path): ?string {
        // Recheck resolved names, including Windows junctions, until the route stabilizes.
        for ($i = 0; $i < 8; ++$i) {
            $resolved = self::local_absolute_path(@realpath($path));
            if ($resolved === null) return null;
            if ($resolved === $path) return $resolved;
            $path = $resolved;
        }
        return null;
    }
    private static function within_root(string $path, string $root): bool {
        $root = rtrim($root, '/');
        $path = rtrim($path, '/');
        if (DIRECTORY_SEPARATOR === '\\') {
            // Compare whole components, including the drive. Refuse an uncertain comparison.
            return preg_match('~\A'.preg_quote($root, '~').'(?:/|\z)~iu', $path) !== 0;
        }
        return $path === $root || str_starts_with($path, $root.'/');
    }
    private static function public_roots(bool $cli): array {
        $roots = [ABSPATH];
        $document_root = null;
        if (array_key_exists('DOCUMENT_ROOT', $_SERVER)) {
            if (!is_string($_SERVER['DOCUMENT_ROOT'])) self::unverified_roots();
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Preserve path bytes. Each root must pass local_absolute_path, canonical_path and directory checks below.
            $document_root = wp_unslash($_SERVER['DOCUMENT_ROOT']);
            if (!$cli || $document_root !== '') $roots[] = $document_root;
        }
        if (defined('GATHERING_BELL_PUBLIC_ROOT')) {
            $roots[] = GATHERING_BELL_PUBLIC_ROOT;
        } elseif ($document_root === null || ($cli && $document_root === '')) {
            self::unverified_roots();
        }
        $known = [];
        foreach ($roots as $value) {
            $path = self::local_absolute_path($value);
            $resolved = $path === null ? null : self::canonical_path($path);
            if ($resolved === null || !@is_dir($resolved) ||
                (DIRECTORY_SEPARATOR !== '\\' && !@is_executable($resolved))) self::unverified_roots();
            $directory = @opendir($resolved);
            if ($directory === false) self::unverified_roots();
            closedir($directory);
            $known[] = $path;
            $known[] = $resolved;
        }
        return array_unique($known);
    }
    private static function unverified_roots(): never {
        throw new SyncError('Cannot verify the public web roots. Check DOCUMENT_ROOT and GATHERING_BELL_PUBLIC_ROOT.', 403);
    }
    private static function require_private_path(string $path, array $roots): void {
        foreach ($roots as $root) {
            if (self::within_root($path, $root)) {
                throw new SyncError('The credentials file must be outside the public web root and WordPress installation.', 403);
            }
        }
    }
    private static function resolve_credentials_file(): string {
        $configured = self::local_absolute_path(self::credential_path());
        if ($configured === null) throw new SyncError('Use an absolute filesystem path for the Google credentials in wp-config.php.', 403);
        clearstatcache(true);
        $roots = self::public_roots(in_array(PHP_SAPI, ['cli', 'phpdbg'], true));
        self::require_private_path($configured, $roots);
        $path = self::canonical_path($configured);
        if ($path === null) throw new SyncError('PHP cannot access the credentials file.', 403);
        self::require_private_path($path, $roots);
        if (!@is_file($path)) throw new SyncError('PHP cannot access the credentials file.', 403);
        // An alias can enter a public directory and then link back out to a private file.
        for ($parent = dirname($configured); ; $parent = dirname($parent)) {
            $normalized = self::local_absolute_path($parent);
            $resolved = $normalized === null ? null : self::canonical_path($normalized);
            if ($resolved === null) throw new SyncError('PHP cannot access the credentials file.', 403);
            self::require_private_path($resolved, $roots);
            // Once on the canonical route, its higher parents have already been resolved.
            if ((self::within_root($resolved, $normalized) && self::within_root($normalized, $resolved) &&
                self::within_root($path, $resolved)) || $parent === dirname($parent)) break;
        }
        return $path;
    }
    private static function read_credentials_file(): string {
        $path = self::resolve_credentials_file();
        // Clear the realpath cache and confirm the same private destination immediately
        // before reading. This check and the read are not atomic.
        if (self::resolve_credentials_file() !== $path) throw new SyncError('PHP cannot access the credentials file.', 403);
        $raw = @file_get_contents($path, false, null, 0, 65536);
        if ($raw === false) throw new SyncError('PHP cannot access the credentials file.', 403);
        return $raw;
    }
    private static function credentials() {
        if (self::credential_path() === '') throw new SyncError('Configure the calendar ID in the plugin settings and the credentials path in wp-config.php.', 403);
        if (!function_exists('openssl_sign')) throw new SyncError('The PHP OpenSSL extension is unavailable.', 403);
        $raw = self::read_credentials_file();
        $key = json_decode($raw, true);
        if (!is_array($key) || ($key['type'] ?? '') !== 'service_account' || !is_string($key['client_email'] ?? null) || !is_email($key['client_email']) || !is_string($key['private_key'] ?? null) || $key['private_key'] === '' || (isset($key['private_key_id']) && !is_string($key['private_key_id']))) throw new SyncError('Invalid service account JSON file.', 403);
        return $key;
    }
    private static function b64($str) { return rtrim(strtr(base64_encode($str), '+/', '-_'), '='); }
    private static function timeout($deadline) {
        $remaining = $deadline - microtime(true);
        if ($remaining < 0.5) throw new SyncError('Synchronization time limit reached.');
        return min(self::HTTP_TIMEOUT, $remaining);
    }
    private static function decode_response($response, $stage) {
        // Only these two internal, fixed stage names are accepted. Exceptions are stored as plain text, escaped on rendering.
        $stage = $stage === 'OAuth' ? 'OAuth' : 'Calendar API';
        // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Internal exception, escaped at the HTML boundary.
        if (is_wp_error($response)) throw new SyncError($stage . ': HTTPS connection failed.');
        $status = (int) wp_remote_retrieve_response_code($response);
        if ($status !== 200) {
            if ($status === 403) {
                $body = json_decode(wp_remote_retrieve_body($response), true);
                $errors = $body['error']['errors'] ?? [];
                if (is_array($errors) && $errors) {
                    $quota = true;
                    foreach ($errors as $error) {
                        if (!in_array($error['reason'] ?? null, ['rateLimitExceeded','userRateLimitExceeded',
                            'quotaExceeded','dailyLimitExceeded'], true)) {
                            $quota = false;
                            break;
                        }
                    }
                    if ($quota) $status = 429;
                }
            }
            $hints = [400 => 'Invalid request; check credentials and the server clock.', 401 => 'Authentication denied.', 403 => 'Check the API, permissions and quotas.', 404 => 'Check the calendar ID and sharing settings.', 429 => 'Request limit reached.'];
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed stage, integer status and fixed message; escaped when displayed.
            throw new SyncError($stage . ': HTTP ' . $status . '. ' . ($hints[$status] ?? 'Try again later.'), ($stage === 'OAuth' && $status === 400) ? 403 : $status);
        }
        $data = json_decode(wp_remote_retrieve_body($response), true);
        // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Fixed stage, escaped when displayed.
        if (!is_array($data)) throw new SyncError($stage . ': Invalid JSON response.');
        return $data;
    }
    private static function token($key, $deadline, &$cached) {
        $now = time();
        $identity = hash('sha256', $key['client_email'] . "\n" . $key['private_key'] . "\n" . self::SCOPE);
        if (is_array($cached) && ($cached['identity'] ?? '') === $identity && ($cached['expires'] ?? 0) > $now + 60 && is_string($cached['token'] ?? null) && $cached['token'] !== '') return $cached['token'];
        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        if (!empty($key['private_key_id'])) $header['kid'] = $key['private_key_id'];
        $claims = ['iss' => $key['client_email'], 'scope' => self::SCOPE, 'aud' => self::TOKEN_URL, 'iat' => $now, 'exp' => $now + 3600];
        $unsigned = self::b64(wp_json_encode($header)) . '.' . self::b64(wp_json_encode($claims));
        $private = @openssl_pkey_get_private($key['private_key']);
        if (!$private || !@openssl_sign($unsigned, $signature, $private, OPENSSL_ALGO_SHA256)) throw new SyncError('Could not sign the authentication request.', 403);
        $jwt = $unsigned . '.' . self::b64($signature);
        $data = self::decode_response(wp_remote_post(self::TOKEN_URL, ['timeout' => self::timeout($deadline), 'redirection' => 0, 'sslverify' => true, 'limit_response_size' => 65536, 'body' => ['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $jwt]]), 'OAuth');
        if (empty($data['access_token']) || !is_string($data['access_token'])) throw new SyncError('OAuth: missing token.', 403);
        $ttl = min(3600, (int) ($data['expires_in'] ?? 0));
        $cached = $ttl > 60 ? ['identity' => $identity, 'token' => $data['access_token'], 'expires' => $now + $ttl] : null;
        return $data['access_token'];
    }
    public static function normalize($e, ?string $calendar = null) {
        if (!is_array($e) || ($e['status'] ?? '') !== 'confirmed' || !in_array(array_key_exists('visibility',$e)?$e['visibility']:'default', ['default','public'], true) || (array_key_exists('eventType',$e)?$e['eventType']:'default') !== 'default') return null;
        if (!isset($e['summary']) || !is_string($e['summary']) || !is_array($e['start'] ?? null) || !is_array($e['end'] ?? null)) return null;
        $title = sanitize_text_field($e['summary']);
        if ($title === '') return null;
        $all = isset($e['start']['date']);
        $start = $all ? ($e['start']['date'] ?? '') : ($e['start']['dateTime'] ?? '');
        $end = $all ? ($e['end']['date'] ?? '') : ($e['end']['dateTime'] ?? '');
        if (!is_string($start) || !is_string($end) || $start === '' || $end === '') return null;
        $pattern = $all ? '/^\d{4}-\d{2}-\d{2}$/' : '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/';
        if (!preg_match($pattern, $start) || !preg_match($pattern, $end)) return null;
        try {
            $tz = self::timezone();
            $s = new DateTimeImmutable($start, $tz);
            $errors = DateTimeImmutable::getLastErrors();
            if ($errors && ($errors['warning_count'] || $errors['error_count'])) return null;
            $f = new DateTimeImmutable($end, $tz);
            $errors = DateTimeImmutable::getLastErrors();
            if ($errors && ($errors['warning_count'] || $errors['error_count'])) return null;
        } catch (Exception $ex) { return null; }
        if ($f <= $s || ($all && ($s->format('Y-m-d') !== $start || $f->format('Y-m-d') !== $end))) return null;
        if (!isset($e['id']) || !is_string($e['id']) || $e['id'] === '') return null;
        return ['public_id' => hash_hmac('sha256', ($calendar ?? self::config_id()) . "\n" . $e['id'], wp_salt('auth')), 'title' => $title, 'start' => $s->getTimestamp(), 'end' => $f->getTimestamp(), 'all_day' => $all, 'location' => sanitize_text_field(is_string($e['location'] ?? null) ? $e['location'] : '')];
    }
    private static function accessToken(array $key, float $deadline, &$cached): string {
        try {
            return self::token($key, $deadline, $cached);
        } catch (SyncError $e) {
            if (in_array($e->getCode(), [401,403,404], true)) {
                throw new IdentityError('Authentication denied.', 403);
            }
            throw $e;
        }
    }
    private static function fetch($deadline, &$cached_token, ?string $calendar = null, ?array $key = null,
        ?int &$remaining = null, ?bool &$renewed = null) {
        $calendar ??= self::config_id();
        $key ??= self::credentials();
        $token = self::accessToken($key, $deadline, $cached_token);
        $tz = self::timezone();
        $now = new DateTimeImmutable('now', $tz);
        $params = ['timeMin' => $now->format(DATE_RFC3339), 'timeMax' => $now->modify('+' . (int) self::settings()['months'] . ' months')->format(DATE_RFC3339), 'singleEvents' => 'true', 'orderBy' => 'startTime', 'showDeleted' => 'false', 'maxResults' => self::PAGE_SIZE, 'fields' => 'kind,accessRole,nextPageToken,items(id,summary,start,end,location,status,visibility,eventType)'];
        if (in_array($tz->getName(), DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) $params['timeZone'] = $tz->getName();
        $base = 'https://www.googleapis.com/calendar/v3/calendars/' . rawurlencode($calendar) . '/events';
        $events = [];
        for ($i = 0; $i < self::MAX_PAGES; $i++) {
            $url = $base . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
            if ($remaining !== null && $remaining <= 0) throw new SyncError('Page limit reached; no partial event list was published.');
            if ($remaining !== null) --$remaining;
            try {
                $data = self::decode_response(wp_remote_get($url, ['timeout' => self::timeout($deadline), 'redirection' => 0, 'sslverify' => true, 'limit_response_size' => 4194304, 'headers' => ['Authorization' => 'Bearer ' . $token]]), 'Calendar API');
            } catch (SyncError $e) {
                if ($e->getCode() !== 401) throw $e;
                $cached_token = null;
                if ($renewed || $remaining === 0) throw $e;
                $renewed = true;
                try {
                    $token = self::accessToken($key, $deadline, $cached_token);
                } catch (IdentityError $failure) {
                    throw $failure;
                } catch (SyncError $failure) {
                    throw $e;
                }
                --$i;
                continue;
            }
            if (($data['kind'] ?? '') !== 'calendar#events' || (isset($data['items']) && !is_array($data['items']))) throw new SyncError('Calendar API: invalid event list.');
            if (($data['accessRole'] ?? '') !== 'reader') throw new SyncError('Calendar API: the reader role is required exactly.', 403);
            $items = $data['items'] ?? [];
            // Fail without publishing a partial snapshot if the service exceeds the requested page bound.
            if (count($items) > self::PAGE_SIZE || count($events) + count($items) > self::MAX_EVENTS) throw new SyncError('Page limit reached; no partial event list was published.');
            foreach ($items as $item) { $row = self::normalize($item, $calendar); if ($row) $events[] = $row; }
            if (!isset($data['nextPageToken']) || $data['nextPageToken'] === '') return $events;
            if (!is_string($data['nextPageToken']) || strlen($data['nextPageToken']) > 8192) throw new SyncError('Calendar API: invalid event list.');
            $params['pageToken'] = $data['nextPageToken'];
        }
        throw new SyncError('Page limit reached; no partial event list was published.');
    }
    private static function acquire(?string $expected = null, bool $editorial = false) {
        $row = Publication::read();
        if (!$row || !$row['data']['active'] || $row['data']['until'] > time()) return false;
        $data = $row['data'];
        $revision = $editorial ? CatalogPublication::editorialRevision($data) : $data['revision'];
        if ($expected !== null && !hash_equals($revision, $expected)) return false;
        if (($data['schema'] ?? null) === CatalogPublication::SCHEMA) {
            $data['editorial_revision'] ??= $data['revision'];
        }
        $data['until'] = time() + self::LOCK_TTL;
        return Publication::replace($row, $data);
    }
    private static function release($lease) {
        $data = $lease['data'];
        $data['until'] = 0;
        return Publication::replace($lease, $data) !== false;
    }
    private static function eligible($source, $data) {
        if (!self::calendar_connected()) return false;
        if ($source === 'manual') return true;
        if ($source === 'front' && !self::settings()['on_demand']) return false;
        $cache = self::snapshot($data);
        if ($cache && time() - $cache['at'] < self::fresh()) return false;
        $state = $data['state'] ?? [];
        return ($state['calendar'] ?? '') !== self::fingerprint() || ($state['ok'] ?? true) || time() - (int) ($state['at'] ?? 0) >= self::RETRY;
    }
    /** Explicit integration entry point. No activation, admin or cron hook invokes migration. */
    public static function migrateCatalog(?string $expected = null): bool {
        $lease = self::acquire($expected);
        if (!$lease) return false;
        try {
            if ($expected !== null && array_key_exists('catalog', (array)self::read_publication_settings())) return false;
            if (isset($lease['data']['schema']) && $lease['data']['schema'] !== CatalogPublication::SCHEMA) return false;
            if (!isset($lease['data']['schema'])) {
                $pending = Publication::replace($lease, ['active'=>true, 'until'=>$lease['data']['until'],
                    'schema'=>CatalogPublication::SCHEMA, 'sources'=>[], 'token'=>null]);
                if (!$pending) return false;
                $lease = $pending;
            }
            if ($lease['data']['until'] <= time() || !SourceCatalog::migrateOption()) return false;
            self::read_publication_settings();
            $ready = CatalogPublication::prepare($lease);
            if (!$ready) return false;
            $lease = $ready;
            $released = self::release($lease);
            $lease = null;
            return $released;
        } catch (\InvalidArgumentException $e) {
            return false;
        } finally {
            self::read_publication_settings();
            if ($lease && $lease['data']['until'] > time()) {
                self::release($lease);
            }
        }
    }
    private static function syncCatalog(string $trigger, ?string $target = null, ?string $expected = null, ?array $keys = null): void {
        if ($trigger === 'front' && !self::settings()['on_demand']) return;
        // Leave time for the final conditional write, read-back and lease release.
        $deadline = microtime(true) + ($trigger === 'front' ? self::FRONT_BUDGET - 1 : self::WORKER_BUDGET - 2);
        $lease = self::acquire($expected);
        if (!$lease) return;
        try {
            $settings = self::read_publication_settings();
            if (!is_array($settings) || !isset($settings['catalog'])
                || (isset($lease['data']['schema']) && $lease['data']['schema'] !== CatalogPublication::SCHEMA)) return;
            if (!CatalogPublication::matches($lease['data'], $settings)) {
                $ready = CatalogPublication::prepare($lease);
                if (!$ready) return;
                $lease = $ready;
                $settings = self::read_publication_settings();
                if (!CatalogPublication::matches($lease['data'], $settings)) return;
            }
            if (!Selection::authorized($settings,$keys)) return;
            $due = CatalogPublication::due($lease['data'], $settings, $trigger, $keys);
            if ($target !== null) {
                if (!isset($lease['data']['sources'][$target])) return;
                $due = [$target];
            }
            $credentials = null;
            $remaining = self::MAX_PAGES;
            $renewed = false;
            foreach ($due as $key) {
                if ($remaining <= 0 || microtime(true) >= $deadline || $lease['data']['until'] <= time()) return;
                $data = $lease['data'];
                foreach ($data['sources'] as $other=>$record) {
                    if ($record['snapshot'] && !CatalogPublication::snapshot($data, $settings, $other)) {
                        $data['sources'][$other]['snapshot'] = [];
                    }
                }
                $entry = $data['sources'][$key];
                $started = microtime(true);
                $ok = false;
                $revoked = $shared = false;
                try {
                    $credentials ??= self::credentials();
                    $events = self::fetch($deadline, $data['token'],
                        $settings['catalog']['sources'][$key]['google_id'], $credentials, $remaining, $renewed);
                    if (microtime(true) > $deadline) throw new SyncError('Synchronization time limit reached.');
                    $entry['snapshot'] = ['schema'=>2, 'at'=>time(), 'calendar'=>$entry['fingerprint'], 'events'=>$events];
                    $entry['last_success'] = $entry['snapshot']['at'];
                    $message = 'Synchronization completed.';
                    $ok = true;
                } catch (Throwable $e) {
                    $message = $e instanceof SyncError ? $e->getMessage() : 'Unexpected synchronization error.';
                    $shared = !$credentials || $e instanceof IdentityError;
                    $revoked = $shared || ($e instanceof SyncError && in_array($e->getCode(), [401,403,404], true));
                    if ($shared) {
                        self::$publication_denied = true;
                        foreach ($data['sources'] as $other=>$record) {
                            $data['sources'][$other]['snapshot'] = [];
                            $data['sources'][$other]['state'] = ['at'=>time(), 'ok'=>false, 'source'=>$trigger,
                                'duration'=>microtime(true)-$started, 'message'=>$message];
                            $data['sources'][$other]['next'] = time() + self::RETRY;
                        }
                        $data['token'] = null;
                    }
                    if ($revoked) {
                        self::$denied_sources[$key] = true;
                        $entry['snapshot'] = [];
                    } else {
                        $entry['snapshot'] = CatalogPublication::snapshot($data, $settings, $key);
                    }
                }
                $entry['state'] = ['at'=>time(), 'ok'=>$ok, 'source'=>$trigger,
                    'duration'=>microtime(true)-$started, 'message'=>$message];
                if (!$ok) {
                    $entry['state']['failure'] = $shared ? 'identity' : ($revoked ? 'authorization' : 'temporary');
                    if ($e instanceof SyncError && $e->getCode() === 429) $entry['state']['failure'] = 'quota';
                    if (in_array($message, ['Page limit reached; no partial event list was published.',
                        'Synchronization time limit reached.'], true)) $entry['state']['failure'] = 'capacity';
                }
                $entry['next'] = time() + ($ok ? self::fresh() : self::RETRY);
                $data['sources'][$key] = $entry;
                $data['cursor'] = $key;
                if ($ok && !CatalogPublication::fits($data, strlen($lease['raw']))) {
                    $data['sources'][$key]['snapshot'] = CatalogPublication::snapshot($lease['data'], $settings, $key);
                    $data['sources'][$key]['state']['ok'] = false;
                    $data['sources'][$key]['state']['failure'] = 'capacity';
                    $data['sources'][$key]['last_success'] = $lease['data']['sources'][$key]['last_success'] ?? null;
                    $data['sources'][$key]['state']['message'] = 'Page limit reached; no partial event list was published.';
                    $data['sources'][$key]['next'] = time() + self::RETRY;
                }
                if ($lease['data']['until'] <= time() || !CatalogPublication::matches($data, $settings)) return;
                $next = Publication::replace($lease, $data);
                if (!$next && $revoked && $lease['data']['until'] > time()) {
                    $next = Publication::replace($lease, $data);
                }
                if (!$next) return;
                $lease = $next;
                if ($shared || ($renewed && !$data['token'])) return;
            }
        } finally {
            self::release($lease);
        }
    }
    public static function sync($source = 'cron') {
        $row = Publication::read();
        if (!$row || !$row['data']['active']) return;
        self::read_publication_settings();
        if (array_key_exists('catalog', self::settings())) {
            self::syncCatalog($source);
            return;
        }
        if (isset($row['data']['schema'])) return;
        if (self::calendar_connected() && !self::eligible($source, $row['data'])) return;
        $lease = self::acquire();
        if (!$lease) return;
        $data = $lease['data'];
        if (isset($data['schema'])) {
            self::release($lease);
            return;
        }
        $started = microtime(true);
        $deadline = $started + ($source === 'front' ? self::FRONT_BUDGET : self::WORKER_BUDGET);
        $settled = false;
        $revoked = false;
        try {
            self::read_publication_settings();
            if (!self::calendar_connected()) {
                $data['snapshot'] = $data['state'] = [];
                $data['token'] = null;
            } elseif (self::eligible($source, $data)) {
                $origin = self::fingerprint();
                try {
                    $events = self::fetch($deadline, $data['token']);
                    self::read_publication_settings();
                    if (!self::calendar_connected() || self::fingerprint() !== $origin) {
                        throw new SyncError('Unexpected synchronization error.', 403);
                    }
                    if (microtime(true) > $deadline) throw new SyncError('Synchronization time limit reached.');
                    $data['snapshot'] = ['schema'=>2, 'at'=>time(), 'calendar'=>$origin, 'events'=>$events];
                    $message = 'Synchronization completed.';
                    $ok = true;
                } catch (Throwable $e) {
                    $message = $e instanceof SyncError ? $e->getMessage() : 'Unexpected synchronization error.';
                    $ok = false;
                    if ($e instanceof SyncError && in_array($e->getCode(), [401, 403, 404], true)) {
                        $data['snapshot'] = [];
                        $data['token'] = null;
                        $revoked = self::$publication_denied = true;
                    }
                }
                $data['state'] = ['at'=>time(), 'calendar'=>$origin, 'ok'=>$ok, 'source'=>$source,
                    'duration'=>microtime(true)-$started, 'message'=>$message];
            }
            if ($lease['data']['until'] <= time()) return;
            $data['until'] = 0;
            $settled = Publication::replace($lease, $data) !== false;
            if (!$settled && $revoked && $lease['data']['until'] > time()) {
                // Retry only the invalidation, with the original revision. A newer owner
                // or a stopped installation can never be overwritten by this attempt.
                $settled = Publication::replace($lease, $data) !== false;
            }
        } finally {
            // This exact CAS cannot release or overwrite a successor.
            if (!$settled) self::release($lease);
        }
    }
    private static function snapshot($data) {
        if (!self::calendar_connected()) return [];
        $cache = $data['snapshot'] ?? [];
        if (!is_array($cache) || !is_int($cache['at'] ?? null) || $cache['at'] <= 0 || $cache['at'] > time() || ($cache['schema'] ?? 0) !== 2 || ($cache['calendar'] ?? '') !== self::fingerprint() || !is_array($cache['events'] ?? null) || count($cache['events']) > self::MAX_EVENTS) return [];
        return $cache;
    }
    private static function cache(?array $keys = null) {
        $row = Publication::read();
        $settings = self::read_publication_settings();
        if (self::$publication_denied || !$row || !$row['data']['active']) return [];
        if (isset($row['data']['schema'])) {
            if (!is_array($settings) || !CatalogPublication::matches($row['data'], $settings)) return [];
            return CatalogPublication::view($row['data'], $settings, self::$denied_sources, $keys);
        }
        return $keys === null ? self::snapshot($row['data']) : [];
    }
    public static function public_cache(?array $keys = null) {
        $cache = self::cache($keys);
        if (!Selection::authorized(self::settings(),$keys)) return [];
        $selected = self::calendar_connected() || isset(self::settings()['catalog']['default']) || !empty(self::settings()['catalog']['aggregate']);
        if ($selected && self::settings()['on_demand'] && !self::$front_attempted && (!$cache || !empty($cache['partial']) || time() - $cache['at'] >= self::fresh())) {
            self::$front_attempted = true;
            if (isset(self::settings()['catalog'])) {
                self::syncCatalog('front',null,null,$keys ?? array_keys(Selection::scope(self::settings())));
            } else self::sync('front');
            // Another request may have refreshed the cache while this request was running.
            $cache = self::cache($keys);
        }
        return (!$cache || time() - $cache['at'] >= self::max_age()) ? [] : $cache;
    }
    // Inspect existing public cache without triggering a Google request (e.g. /info).
    public static function peek_public_cache(?array $keys = null) {
        $cache=self::cache($keys);
        return (!$cache || time()-$cache['at']>=self::max_age()) ? [] : $cache;
    }
    public static function display_timezone() { return self::timezone(); }
    public static function prevent_page_cache() {
        // Shared cache-plugin convention; renaming would defeat interoperability.
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Defined by cache integrations, not owned by this plugin.
        if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
        if (!headers_sent()) nocache_headers();
    }
    public static function shortcode($atts = [], $content = null, $tag = '') {
        $atts=self::attributes($atts);
        try {
            $keys = Selection::resolve($atts);
        } catch (\InvalidArgumentException $e) {
            return '<p>'.esc_html__('Calendar temporarily unavailable.', 'the-gathering-bell').'</p>';
        }
        if (Integration::mode($atts) === 'dinamico') return Integration::list_shortcode($atts,$tag,$keys);
        self::prevent_page_cache();
        Freshness::asset();
        Integration::listStyle();
        $cache = self::public_cache($keys);
        $meta=Freshness::metadata($cache);
        if (!$meta) $cache=[];
        $footer=Freshness::markup(Freshness::options($atts),$meta,false,!empty($cache['partial']));
        $html = '<section class="gathering-bell-server-list" aria-label="'.esc_attr(Integration::listLabel($tag)).'">';
        if (!$cache) {
            $html .= '<p>'.esc_html__('Calendar temporarily unavailable.', 'the-gathering-bell').'</p>';
        } else {
            $args = Integration::list_args($atts,$tag);
            $events = RestApi::upcoming_rows($cache, $args, time(), self::timezone(), true);
            $html .= Integration::eventList($events);
        }
        return $html.$footer.'</section>';
    }
    public static function menu() {
        add_menu_page('The Gathering Bell', 'The Gathering Bell', 'manage_options', 'gathering-bell-poc', [self::class, 'admin'], 'dashicons-calendar-alt');
        add_submenu_page('gathering-bell-poc', __('Overview', 'the-gathering-bell'), __('Overview', 'the-gathering-bell'), 'manage_options', 'gathering-bell-poc', [self::class, 'admin']);
        self::$catalog_hooks[] = add_submenu_page('gathering-bell-poc', __('Settings', 'the-gathering-bell'), __('Settings', 'the-gathering-bell'), 'manage_options', 'gathering-bell-settings', [self::class, 'settings_page']);
        self::$shortcode_hook = add_submenu_page('gathering-bell-poc', __('Shortcodes', 'the-gathering-bell'), __('Shortcodes', 'the-gathering-bell'), 'manage_options', 'gathering-bell-shortcodes', [self::class, 'shortcodes_page']);
        Display::menu();
        self::$catalog_hooks[] = Integration::menu();
        self::$catalog_hooks[] = add_submenu_page('gathering-bell-poc', __('Diagnostics', 'the-gathering-bell'), __('Diagnostics', 'the-gathering-bell'), 'manage_options', 'gathering-bell-diagnostics', [self::class, 'diagnostics']);
    }
    private static array $catalog_hooks = [];
    public static function admin_assets($hook) {
        if (in_array($hook, self::$catalog_hooks, true) || $hook === self::$shortcode_hook) {
            wp_enqueue_style('gathering-bell-catalog', plugins_url('assets/css/catalog-admin.css', __FILE__), [], self::VERSION . '-admin3');
        }
        if ($hook === self::$shortcode_hook) self::script('gathering-bell-shortcodes', plugins_url('admin-shortcodes.js', __FILE__), [], self::VERSION . '-admin2');
    }
    public static function authorize_admin_post($nonce) {
        // Compare the server method to the exact allowed token without normalization.
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Strict comparison with the complete allowed token.
        if (($_SERVER['REQUEST_METHOD'] ?? null) !== 'POST') {
            header('Allow: POST');
            wp_die(esc_html__('Invalid request.', 'the-gathering-bell'), '', ['response' => 405]);
        }
        if (!current_user_can('manage_options')) wp_die(esc_html__('Permission denied.', 'the-gathering-bell'), '', ['response' => 403]);
        check_admin_referer($nonce);
    }
    private static function redirect($page, $status, $source = null) {
        $args = ['page'=>$page];
        if ($source === 'add' || (is_string($source) && preg_match('/^[a-f0-9]{32}$/D', $source))) {
            $args['gathering_bell_source'] = $source;
        }
        $args['gathering_bell_status'] = $status;
        wp_safe_redirect(add_query_arg($args, admin_url('admin.php'))); exit;
    }
    public static function catalogPost(): void {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Compare against the exact allowlist before selecting the nonce action.
        $operation = wp_unslash($_POST['operation'] ?? '');
        if (!is_string($operation) || !in_array($operation, ['migrate','save','remove','select','policy','sync','clear'], true)) {
            wp_die(esc_html__('Invalid request.', 'the-gathering-bell'), '', ['response'=>400]);
        }
        self::authorize_admin_post('gathering_bell_catalog_'.$operation);
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- authorize_admin_post verifies the operation-specific nonce above.
        $input = wp_unslash($_POST);
        $revision = $input['revision'] ?? null;
        $status = 'invalid';
        if (is_string($revision) && preg_match('/^[a-f0-9]{32}$/D', $revision)) {
            if ($operation === 'migrate') {
                if (($input['confirm'] ?? null) === '1') {
                    $status = self::migrateCatalog($revision) ? 'saved' : 'save_error';
                }
            } elseif (in_array($operation, ['sync','clear'], true)) {
                $status = self::catalogAction($operation, $revision, $input['source'] ?? null);
            } else {
                $status = self::changeCatalog($revision, $operation, $input);
            }
        }
        $source = in_array($operation, ['sync','clear','save'], true) ? ($input['source'] ?? null) : null;
        if ($operation === 'save' && $source === null && $status === 'invalid') $source = 'add';
        self::redirect(in_array($operation, ['sync','clear'], true) ? 'gathering-bell-diagnostics' : 'gathering-bell-settings', $status, $source);
    }

    private static function catalogAction(string $operation, string $revision, mixed $target): string {
        $row = Publication::read();
        $settings = self::read_publication_settings();
        if (!$row || !$row['data']['active'] || $row['data']['revision'] !== $revision
            || !is_array($settings) || !isset($settings['catalog'])) return 'stale';
        // A global refresh can reconcile a catalog saved before authority confirmation failed.
        if (($operation !== 'sync' || $target !== null) && !CatalogPublication::matches($row['data'], $settings)) return 'stale';
        if ($target !== null && (!is_string($target) || !isset($row['data']['sources'][$target]))) return 'invalid';
        if ($operation === 'clear') return self::clearCache($revision, $target);
        self::syncCatalog('manual', $target, $revision);
        return 'attempt';
    }
    private static function changeCatalog(string $revision, string $operation, array $input): string {
        $lease = self::acquire($revision, true);
        if (!$lease) return 'stale';
        try {
            $raw = Publication::raw(self::SETTINGS);
            if (!is_string($raw)) return 'save_error';
            $settings = maybe_unserialize($raw);
            if (!is_array($settings) || !CatalogPublication::matches($lease['data'], $settings)) return 'stale';
            self::$config = self::settings_from($settings);
            if ($operation === 'policy') {
                $fields = $input['gathering_bell'] ?? null;
                if (!is_array($fields) || array_key_exists('id', $fields)) return 'invalid';
                $fields['id'] = '';
                $policy = self::validate_settings($fields);
                if (!$policy) return 'invalid';
                unset($policy['id']);
                $new = array_replace($settings, $policy);
            } else {
                $new = CatalogAdmin::change($settings, $operation, $input);
            }
            $data = $lease['data'];
            $reset = $new['timezone'] !== $settings['timezone'] || $new['months'] !== $settings['months'];
            foreach ($data['sources'] as $key=>$entry) {
                $source = $new['catalog']['sources'][$key] ?? null;
                if ($reset || !$source || !$source['active'] || !$source['publish']) unset($data['sources'][$key]);
            }
            // Fence incompatible snapshots before the settings option can change.
            $data['configuration'] = null;
            $next = Publication::replace($lease, $data);
            if (!$next) return 'save_error';
            $lease = $next;
            if ($lease['data']['until'] <= time() || !SourceCatalog::writeOption($raw, $new)) return 'save_error';
            self::read_publication_settings();
            $next = CatalogPublication::prepare($lease);
            if (!$next) return 'save_error';
            $lease = $next;
            if ($operation === 'policy' && !self::activate()) return 'schedule_error';
            return 'saved';
        } catch (\InvalidArgumentException $e) {
            return 'invalid';
        } finally {
            self::read_publication_settings();
            self::release($lease);
        }
    }
    public static function manual() {
        self::authorize_admin_post('gathering_bell_poc_manual');
        self::sync('manual');
        self::redirect('gathering-bell-diagnostics', 'attempt');
    }
    public static function clear() {
        self::authorize_admin_post('gathering_bell_clear');
        self::redirect('gathering-bell-diagnostics', self::clearCache());
    }
    private static function clearCache(?string $expected = null, ?string $target = null): string {
        $lease = self::acquire($expected);
        if (!$lease) return 'busy';
        $data = $lease['data'];
        if (!isset($data['schema'])) $data['snapshot'] = $data['state'] = [];
        foreach ($data['sources'] ?? [] as $key=>$entry) {
            if ($target !== null && $target !== $key) continue;
            $data['sources'][$key]['snapshot'] = $data['sources'][$key]['state'] = [];
            unset($data['sources'][$key]['last_success']);
            $data['sources'][$key]['next'] = 0;
        }
        $data['until'] = 0;
        $cleared = Publication::replace($lease, $data);
        if (!$cleared) self::release($lease);
        return $cleared ? 'cleared' : 'busy';
    }
    public static function validate_settings($input) {
        if (!is_array($input)) return null;
        foreach (['name','interval','max_age','months','limit','timezone'] as $k) if (!isset($input[$k]) || !is_scalar($input[$k])) return null;
        $name = sanitize_text_field((string)$input['name']);
        $id = self::validate_calendar_id($input['id'] ?? null);
        if ($id === null) return null;
        foreach (['interval','max_age','months','limit'] as $k) if (!preg_match('/^[0-9]{1,3}$/D', (string)$input[$k])) return null;
        if (isset($input['on_demand']) && !is_scalar($input['on_demand'])) return null;
        $interval = (int)$input['interval']; $max = (int)$input['max_age']; $months = (int)$input['months']; $limit = (int)$input['limit'];
        $tz = (string)$input['timezone'];
        if (!in_array($interval, [1,5,10,15,30], true) || !in_array($max, [5,15,30,60], true) || $max < $interval || !in_array($months, [1,3,6,12], true) || $limit < 1 || $limit > 500) return null;
        if ($tz !== 'site' && !in_array($tz, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) return null;
        return ['name'=>$name !== '' ? $name : 'The Gathering Bell', 'id'=>$id, 'interval'=>$interval, 'max_age'=>$max, 'months'=>$months, 'on_demand'=>isset($input['on_demand']) && (string)$input['on_demand'] === '1' ? 1 : 0, 'limit'=>$limit, 'timezone'=>$tz];
    }
    public static function save() {
        self::authorize_admin_post('gathering_bell_save');
        // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- authorize_admin_post verifies the settings nonce. validate_settings checks types, sanitizes the name and validates the ID, limits and time zone before use.
        $input = wp_unslash($_POST['gathering_bell'] ?? []);
        $new = self::validate_settings($input);
        if ($new === null) self::redirect('gathering-bell-settings', 'invalid');
        $lease = self::acquire();
        if (!$lease) self::redirect('gathering-bell-settings', 'busy');
        $status = 'saved';
        try {
            self::read_publication_settings();
            if (isset($lease['data']['schema']) || array_key_exists('catalog', self::settings())) {
                $status = 'save_error';
            } elseif (self::config_id() === null && $new['id'] === '' && ($input['disconnect_invalid'] ?? null) !== '1') {
                $status = 'invalid';
            } else {
                $old = self::settings();
                $invalidate = !self::calendar_connected() || $new['id'] !== $old['id']
                    || $new['months'] !== $old['months'] || $new['timezone'] !== $old['timezone'];
                $next = $lease;
                if ($invalidate) {
                    $data = $lease['data'];
                    $data['snapshot'] = $data['state'] = [];
                    $data['token'] = null;
                    $next = Publication::replace($lease, $data);
                }
                if (!$next) {
                    $status = 'save_error';
                } else {
                    $lease = $next;
                    update_option(self::SETTINGS, $new, false);
                    self::read_publication_settings();
                    if (self::settings() !== $new) $status = 'save_error';
                    else {
                        if (!self::activate()) $status = 'schedule_error';
                    }
                }
            }
        } finally { self::release($lease); }
        self::redirect('gathering-bell-settings', $status);
    }
    private static function header($title) {
        echo '<div class="wrap"><h1>The Gathering Bell — ' . esc_html($title) . ('</h1><p>' . esc_html__('Version', 'the-gathering-bell') . ' ') . esc_html(self::VERSION) . ' · ' . esc_html__('Never connect the private pastoral calendar.', 'the-gathering-bell') . '</p>';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only allowlisted notice, no state changes.
        $status = isset($_GET['gathering_bell_status']) && is_string($_GET['gathering_bell_status']) ? sanitize_key(wp_unslash($_GET['gathering_bell_status'])) : '';
        $messages = ['saved'=>['success',__('Settings saved. If the source, horizon or time zone changed, synchronize again.', 'the-gathering-bell')], 'invalid'=>['error',__('Invalid settings. Check the ID, limits and maximum cache age (at least the synchronization interval).', 'the-gathering-bell')], 'busy'=>['warning',__('Synchronization is in progress. Try again when it finishes.', 'the-gathering-bell')], 'cleared'=>['success',__('Cache and diagnostics cleared. The next synchronization may refill the cache.', 'the-gathering-bell')], 'attempt'=>['info',__('Synchronization requested. See the result below; an active lock may prevent the attempt.', 'the-gathering-bell')], 'schedule_error'=>['warning',__('Settings saved, but scheduling could not be confirmed. See Diagnostics.', 'the-gathering-bell')], 'save_error'=>['error',__('Could not confirm that settings were saved.', 'the-gathering-bell')]];
        $messages['stale'] = ['warning',__('The calendar settings or synchronization state changed. Review the current values and try again.', 'the-gathering-bell')];
        if (isset($messages[$status])) {
            $role = in_array($messages[$status][0], ['error','warning'], true) ? 'alert' : 'status';
            echo '<div role="'.esc_attr($role).'" class="notice notice-' . esc_attr($messages[$status][0]) . '"><p>' . esc_html($messages[$status][1]) . '</p></div>';
        }
        if (self::config_id() === null && !isset(self::settings()['catalog'])) echo '<div class="notice notice-error"><p>' . esc_html__('The configured Google Calendar ID is invalid. Enter a valid ID in Settings or confirm that you want to disable publication.', 'the-gathering-bell') . '</p></div>';
    }
    private static function table($rows) {
        echo '<table class="widefat striped" style="max-width:900px"><tbody>';
        foreach ($rows as $name => $value) echo '<tr><th scope="row">' . esc_html($name) . '</th><td>' . esc_html((string)$value) . '</td></tr>';
        echo '</tbody></table>';
    }
    private static function action_form($action, $nonce, $label, $secondary = false) {
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="' . esc_attr($action) . '">';
        wp_nonce_field($nonce); submit_button($label, $secondary ? 'secondary' : 'primary'); echo '</form>';
    }
    public static function admin() {
        if (!current_user_can('manage_options')) return;
        self::header(__('Overview', 'the-gathering-bell')); $cache = self::cache(); $state = (Publication::read()['data']['state'] ?? []); $settings = self::settings();
        if (isset($settings['catalog'])) {
            echo '<p><a href="'.esc_url(admin_url('admin.php?page=gathering-bell-settings')).'">'.esc_html__('Multiple calendars', 'the-gathering-bell').'</a> · <a href="'.esc_url(admin_url('admin.php?page=gathering-bell-diagnostics')).'">'.esc_html__('Diagnostics', 'the-gathering-bell').'</a> · <a href="'.esc_url(admin_url('admin.php?page=gathering-bell-shortcodes')).'">'.esc_html__('Generate shortcodes', 'the-gathering-bell').'</a></p></div>';
            return;
        }
        $age = $cache ? max(0, time()-$cache['at']) : null;
        self::table([__('Calendar name', 'the-gathering-bell')=>$settings['name'], __('Calendar configured', 'the-gathering-bell')=>self::calendar_connected() ? __('Yes', 'the-gathering-bell') : __('No', 'the-gathering-bell'), __('Cached events', 'the-gathering-bell')=>$cache ? count($cache['events']) : 0, __('Cache status', 'the-gathering-bell')=>$age === null ? __('No data', 'the-gathering-bell') : ($age < self::fresh() ? __('Fresh', 'the-gathering-bell') : ($age < self::max_age() ? __('Awaiting update', 'the-gathering-bell') : __('Expired', 'the-gathering-bell'))), __('Last result', 'the-gathering-bell')=>($state['calendar'] ?? '') === self::fingerprint() ? self::diagnostic_message($state['message'] ?? __('No data', 'the-gathering-bell')) : __('No data', 'the-gathering-bell'), __('Synchronization interval', 'the-gathering-bell')=>$settings['interval'] . ' min', __('On-demand updates', 'the-gathering-bell')=>$settings['on_demand'] ? __('Enabled', 'the-gathering-bell') : __('Disabled', 'the-gathering-bell')]);
        self::action_form('gathering_bell_poc_sync','gathering_bell_poc_manual',__('Synchronize now', 'the-gathering-bell'));
        echo '<p><a href="' . esc_url(admin_url('admin.php?page=gathering-bell-settings')) . ('">' . esc_html__('Configure calendar', 'the-gathering-bell') . '</a> | <a href="') . esc_url(admin_url('admin.php?page=gathering-bell-shortcodes')) . ('">' . esc_html__('Generate shortcodes', 'the-gathering-bell') . '</a> | <a href="') . esc_url(admin_url('admin.php?page=gathering-bell-diagnostics')) . ('">' . esc_html__('Diagnostics', 'the-gathering-bell') . '</a></p></div>');
    }
    private static function select_field($key, $label, $options, $value, $help = '') {
        echo '<tr><th scope="row"><label for="gathering-bell-' . esc_attr($key) . '">' . esc_html($label) . '</label></th><td><select id="gathering-bell-' . esc_attr($key) . '" name="gathering_bell[' . esc_attr($key) . ']"';
        if ($help !== '') echo ' aria-describedby="gathering-bell-help-'.esc_attr($key).'"';
        echo '>';
        foreach ($options as $v=>$text) echo '<option value="' . esc_attr((string)$v) . '" ' . selected((string)$value,(string)$v,false) . '>' . esc_html($text) . '</option>';
        echo '</select>' . ($help !== '' ? '<p class="description" id="gathering-bell-help-'.esc_attr($key).'">' . esc_html($help) . '</p>' : '') . '</td></tr>';
    }
    public static function settings_page() {
        if (!current_user_can('manage_options')) return;
        $authority = Publication::read()['data'] ?? [];
        $revision = $authority['revision'] ?? '';
        $stored = self::read_publication_settings();
        self::header(__('Settings', 'the-gathering-bell')); $s = self::settings();
        if (isset($s['catalog'])) {
            $revision = CatalogPublication::editorialRevision($authority);
            try {
                SourceCatalog::read($stored);
            } catch (\InvalidArgumentException $e) {
                echo '<p>'.esc_html__('Invalid settings.', 'the-gathering-bell').'</p></div>';
                return;
            }
            echo '<p><a href="#gathering-bell-global-settings">'.esc_html__('Go to global settings', 'the-gathering-bell').'</a></p>';
            CatalogAdmin::settings($s['catalog'], $revision);
            echo '<h2 id="gathering-bell-global-settings" tabindex="-1">'.esc_html__('Global settings', 'the-gathering-bell').'</h2>';
            CatalogAdmin::form('policy', $revision);
        } else {
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="gathering_bell_save">'; wp_nonce_field('gathering_bell_save');
        }
        echo '<table class="form-table"><tbody>';
        foreach (['name'=>__('Calendar name', 'the-gathering-bell'),'id'=>__('Google Calendar ID', 'the-gathering-bell')] as $k=>$label) {
            if ($k === 'id' && isset($s['catalog'])) continue;
            echo '<tr><th scope="row"><label for="gathering-bell-' . esc_attr($k) . '">' . esc_html($label) . '</label></th><td><input class="regular-text" type="text" id="gathering-bell-' . esc_attr($k) . '" name="gathering_bell[' . esc_attr($k) . ']" value="' . esc_attr($s[$k] ?? '') . '">';
            if ($k === 'id') echo ('<p class="description">' . esc_html__('Use only a calendar intended for publication, shared with the service account as a reader. Leave empty to disable publication. The saved ID takes precedence over the calendar ID constant.', 'the-gathering-bell') . '</p>');
            if ($k === 'id' && $s['id'] === null) echo '<p><label><input type="checkbox" name="gathering_bell[disconnect_invalid]" value="1"> ' . esc_html__('Disable calendar publication if the ID is left empty.', 'the-gathering-bell') . '</label></p>';
            echo '</td></tr>';
        }
        self::select_field('interval',__('Synchronization interval', 'the-gathering-bell'), [1=>__('1 minute', 'the-gathering-bell'),5=>__('5 minutes', 'the-gathering-bell'),10=>__('10 minutes', 'the-gathering-bell'),15=>__('15 minutes', 'the-gathering-bell'),30=>__('30 minutes', 'the-gathering-bell')], $s['interval'], __('This is also the normal cache lifetime. WP-Cron depends on requests to WordPress.', 'the-gathering-bell'));
        self::select_field('max_age',__('Maximum cache age', 'the-gathering-bell'),[5=>__('5 minutes', 'the-gathering-bell'),15=>__('15 minutes', 'the-gathering-bell'),30=>__('30 minutes', 'the-gathering-bell'),60=>__('60 minutes', 'the-gathering-bell')],$s['max_age'],__('At least as long as the interval. A longer lifetime may extend publication of changed or withdrawn events.', 'the-gathering-bell'));
        self::select_field('months',__('Time horizon', 'the-gathering-bell'),[1=>__('1 month', 'the-gathering-bell'),3=>__('3 months', 'the-gathering-bell'),6=>__('6 months', 'the-gathering-bell'),12=>__('12 months', 'the-gathering-bell')],$s['months']);
        $zones = ['site'=>__('WordPress time zone (', 'the-gathering-bell') . wp_timezone()->getName() . ')'];
        foreach (DateTimeZone::listIdentifiers() as $zone) $zones[$zone] = $zone;
        if (!isset($zones[$s['timezone']])) $zones[$s['timezone']] = $s['timezone'];
        self::select_field('timezone',__('Time zone', 'the-gathering-bell'),$zones,$s['timezone'],__('Prefer a geographic time zone (e.g. Europe/Lisbon) to account for daylight saving time. Use the calendar time zone for all-day events.', 'the-gathering-bell'));
        echo ('<tr><th scope="row">' . esc_html__('On-demand updates', 'the-gathering-bell') . '</th><td><label><input type="checkbox" name="gathering_bell[on_demand]" value="1" ') . checked($s['on_demand'],1,false) . ('> ' . esc_html__('Refresh when the cache expires and a calendar is requested', 'the-gathering-bell') . '</label></td></tr>');
        echo ('<tr><th scope="row"><label for="gathering-bell-limit">' . esc_html__('Default upcoming events limit', 'the-gathering-bell') . '</label></th><td><input type="number" id="gathering-bell-limit" name="gathering_bell[limit]" min="1" max="500" required value="') . esc_attr((string)$s['limit']) . ('"> <p class="description">' . esc_html__('Applies to [gathering_bell_upcoming] without a limit parameter.', 'the-gathering-bell') . '</p></td></tr>');
        echo '</tbody></table><p>' . esc_html__('Calendar titles and locations may contain personal data. Use a dedicated publication calendar and review the suggested text in the WordPress privacy policy editor.', 'the-gathering-bell') . '</p>';
        echo ('<p><strong>' . esc_html__('Credentials:', 'the-gathering-bell') . '</strong> ' . esc_html__('the path remains defined by the constant', 'the-gathering-bell') . ' <code>GATHERING_BELL_GOOGLE_CREDENTIALS</code> ' . esc_html__('in wp-config.php. Keep the JSON file outside the public web root.', 'the-gathering-bell') . '</p>');
        if (isset($s['catalog'])) {
            echo '<p class="submit"><button type="submit" class="button button-primary" name="submit">'.
                esc_html__('Save global settings', 'the-gathering-bell').'</button></p>';
        } else {
            submit_button(__('Save settings', 'the-gathering-bell'));
        }
        echo '</form>';
        if (!isset($s['catalog'])) CatalogAdmin::migration($revision);
        echo '</div>';
    }
    public static function shortcodes_page() {
        if (!current_user_can('manage_options')) return;
        self::header(__('Shortcodes', 'the-gathering-bell'));
        echo ('<p>' . esc_html__('Copy the generated code into a Divi text module or Shortcode block.', 'the-gathering-bell') . '</p><div id="gathering-bell-generator"><p><label for="gathering-bell-type">' . esc_html__('Display type', 'the-gathering-bell') . '</label><br><select id="gathering-bell-type"><option value="gathering_bell_agenda">' . esc_html__('Pastoral agenda', 'the-gathering-bell') . '</option><option value="gathering_bell_upcoming">' . esc_html__('Upcoming events', 'the-gathering-bell') . '</option><option value="gathering_bell_calendar">' . esc_html__('Calendar view', 'the-gathering-bell') . '</option></select></p><fieldset id="gathering-bell-list-options"><legend>' . esc_html__('List options', 'the-gathering-bell') . '</legend><p><label for="gathering-bell-days">' . esc_html__('Period', 'the-gathering-bell') . '</label><br><select id="gathering-bell-days"><option value="">' . esc_html__('Entire configured horizon', 'the-gathering-bell') . '</option><option value="1">' . esc_html__('Today', 'the-gathering-bell') . '</option><option value="7">' . esc_html__('Today and the next 6 days', 'the-gathering-bell') . '</option><option value="30">' . esc_html__('Today and the next 29 days', 'the-gathering-bell') . '</option><option value="90">' . esc_html__('Today and the next 89 days', 'the-gathering-bell') . '</option></select></p><p><label for="gathering-bell-gen-limit">' . esc_html__('Event limit (optional)', 'the-gathering-bell') . '</label><br><input type="number" id="gathering-bell-gen-limit" min="1" max="500" placeholder="' . esc_attr__('Default', 'the-gathering-bell') . '"></p></fieldset>');
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each generator returns markup with escaped attributes and translated labels. Preserve its form controls.
        echo CatalogAdmin::generator() . Display::generator_fields() . Freshness::generator_fields();
        echo ('<p><label for="gathering-bell-gen-mode">' . esc_html__('Loading method', 'the-gathering-bell') . '</label><br><select id="gathering-bell-gen-mode"><option value="">' . esc_html__('Default', 'the-gathering-bell') . '</option><option value="dinamico">' . esc_html__('Dynamic', 'the-gathering-bell') . '</option><option value="servidor">' . esc_html__('Server', 'the-gathering-bell') . '</option></select></p><p><label for="gathering-bell-result">' . esc_html__('Shortcode', 'the-gathering-bell') . '</label><br><textarea readonly id="gathering-bell-result" class="large-text code" rows="3">[gathering_bell_agenda]</textarea></p><p><button type="button" class="button button-primary" id="gathering-bell-copy">' . esc_html__('Copy shortcode', 'the-gathering-bell') . '</button> <span id="gathering-bell-copy-status" role="status" aria-atomic="true" aria-live="polite"></span></p></div><p><code>[gathering_bell_agenda days="7" limit="20"]</code> ' . esc_html__('shows up to 20 ongoing or future events, from today through the next six days.', 'the-gathering-bell') . ' <code>[gathering_bell_upcoming]</code> ' . esc_html__('uses the configured limit. Without days, it uses the synchronized horizon. The limit is applied after the date filter. The shortcode', 'the-gathering-bell') . ' <code>[gathering_bell_calendar]</code> ' . esc_html__('uses the Appearance settings.', 'the-gathering-bell') . '</p></div>');
    }
    public static function diagnostics() {
        if (!current_user_can('manage_options')) return;
        self::header(__('Diagnostics', 'the-gathering-bell'));
        $settings = self::read_publication_settings();
        if (isset($settings['catalog'])) {
            try {
                SourceCatalog::read($settings);
            } catch (\InvalidArgumentException $e) {
                echo '<p role="alert">'.esc_html__('Invalid settings.', 'the-gathering-bell').'</p></div>';
                return;
            }
            $row = Publication::read();
            if (!$row || !$row['data']['active'] || !CatalogPublication::matches($row['data'], $settings)) {
                echo '<p role="alert">'.esc_html__('Calendar temporarily unavailable.', 'the-gathering-bell').'</p>';
                if ($row && $row['data']['active']) {
                    CatalogAdmin::form('sync', $row['data']['revision']);
                    submit_button(__('Synchronize now', 'the-gathering-bell'));
                    echo '</form>';
                }
                echo '</div>';
                return;
            }
            try {
                self::credentials();
                $credentials = __('Available', 'the-gathering-bell');
            } catch (Throwable $e) {
                $credentials = __('Unavailable', 'the-gathering-bell');
            }
            $event = wp_get_scheduled_event(self::HOOK);
            $token = $row['data']['token'] ?? null;
            $runtime = [
                __('Automatic WP-Cron', 'the-gathering-bell')=>defined('DISABLE_WP_CRON') && DISABLE_WP_CRON
                    ? __('Disabled in global configuration', 'the-gathering-bell') : __('Enabled (request-dependent)', 'the-gathering-bell'),
                __('Lock', 'the-gathering-bell')=>$row['data']['until'] > time() ? __('Running', 'the-gathering-bell') : __('Free', 'the-gathering-bell'),
                __('Next WP-Cron task', 'the-gathering-bell')=>$event
                    ? wp_date(self::date_format().' '.self::time_format(), $event->timestamp, self::timezone()) : __('Not scheduled', 'the-gathering-bell'),
                __('Actual scheduled interval', 'the-gathering-bell')=>$event && isset($event->interval)
                    ? $event->interval.' s' : __('No data', 'the-gathering-bell'),
                __('Synchronization interval', 'the-gathering-bell')=>$settings['interval'].' min',
                __('On-demand updates', 'the-gathering-bell')=>$settings['on_demand'] ? __('Enabled', 'the-gathering-bell') : __('Disabled', 'the-gathering-bell'),
                __('Shared credentials', 'the-gathering-bell')=>$credentials,
                __('Cached token', 'the-gathering-bell')=>is_array($token) && ($token['expires'] ?? 0) > time()+60
                    ? __('Present (time validity)', 'the-gathering-bell') : __('Missing or expired', 'the-gathering-bell'),
                'OpenSSL'=>function_exists('openssl_sign') ? __('Available', 'the-gathering-bell') : __('Unavailable', 'the-gathering-bell'),
                __('Time zone', 'the-gathering-bell')=>self::timezone()->getName(),
            ];
            CatalogAdmin::diagnostics($settings, $row['data'], $runtime);
            echo '</div>';
            return;
        }
        $cache = self::cache(); $state = (Publication::read()['data']['state'] ?? []); $tz = self::timezone();
        if (($state['calendar'] ?? '') !== self::fingerprint()) $state = [];
        $event = wp_get_scheduled_event(self::HOOK); $publication = Publication::read()['data'] ?? []; $lock = $publication['until'] ?? 0; $token = $publication['token'] ?? null;
        $sources = ['cron'=>'WP-Cron','front'=>__('On demand', 'the-gathering-bell'),'manual'=>__('Manual', 'the-gathering-bell')];
        $rows = [__('ID configured', 'the-gathering-bell')=>self::calendar_connected() ? __('Yes', 'the-gathering-bell'):__('No', 'the-gathering-bell'), __('Credentials configured', 'the-gathering-bell')=>self::local_absolute_path(self::credential_path()) !== null?__('Yes', 'the-gathering-bell'):__('No', 'the-gathering-bell'), 'OpenSSL'=>function_exists('openssl_sign')?__('Available', 'the-gathering-bell'):__('Unavailable', 'the-gathering-bell'), __('Last attempt', 'the-gathering-bell')=>!empty($state['at'])?wp_date(self::date_format().' '.self::time_format(),$state['at'],$tz):__('Not attempted yet', 'the-gathering-bell'), __('Result', 'the-gathering-bell')=>self::diagnostic_message($state['message']??__('No data', 'the-gathering-bell')), __('Last successful synchronization', 'the-gathering-bell')=>$cache?wp_date(self::date_format().' '.self::time_format(),$cache['at'],$tz):__('No data', 'the-gathering-bell'), __('Cached events', 'the-gathering-bell')=>$cache?count($cache['events']):0, __('Next WP-Cron task', 'the-gathering-bell')=>$event?wp_date(self::date_format().' '.self::time_format(),$event->timestamp,$tz):__('Not scheduled', 'the-gathering-bell'), __('Actual scheduled interval', 'the-gathering-bell')=>$event ? ($event->interval ?? 0) . ' s' : __('No task', 'the-gathering-bell'), __('Automatic WP-Cron', 'the-gathering-bell')=>defined('DISABLE_WP_CRON') && DISABLE_WP_CRON?__('Disabled in global configuration', 'the-gathering-bell'):__('Enabled (request-dependent)', 'the-gathering-bell'), __('On-demand updates', 'the-gathering-bell')=>self::settings()['on_demand']?__('Enabled', 'the-gathering-bell'):__('Disabled', 'the-gathering-bell'), __('Cache age', 'the-gathering-bell')=>$cache?max(0,time()-$cache['at']).' s':__('No data', 'the-gathering-bell'), __('Last attempt source', 'the-gathering-bell')=>$sources[$state['source']??'']??__('No data', 'the-gathering-bell'), __('Last attempt duration', 'the-gathering-bell')=>isset($state['duration'])?number_format_i18n((float)$state['duration'],2).' s':__('No data', 'the-gathering-bell'), __('Cached token', 'the-gathering-bell')=>is_array($token)&&($token['expires']??0)>time()+60?__('Present (time validity)', 'the-gathering-bell'):__('Missing or expired', 'the-gathering-bell'), __('Lock', 'the-gathering-bell')=>$lock>time()?__('Running', 'the-gathering-bell'):__('Free', 'the-gathering-bell'), __('Time zone', 'the-gathering-bell')=>$tz->getName()];
        self::table($rows); self::action_form('gathering_bell_poc_sync','gathering_bell_poc_manual',__('Synchronize now', 'the-gathering-bell')); self::action_form('gathering_bell_clear','gathering_bell_clear',__('Clear cache and diagnostics', 'the-gathering-bell'),true);
        echo ('<p>' . esc_html__('Clearing the cache does not remove the calendar or credentials. WP-Cron or an on-demand request may refill it.', 'the-gathering-bell') . '</p><p>' . esc_html__('In dynamic mode, exclude REST endpoints and the fallback list from caches and CDNs. In server mode, exclude pages containing shortcodes. External cron is not required.', 'the-gathering-bell') . '</p></div>');
    }
}
require_once __DIR__ . '/includes/class-publication.php';
require_once __DIR__ . '/includes/class-source-catalog.php';
require_once __DIR__ . '/includes/class-selection.php';
require_once __DIR__ . '/includes/class-catalog-publication.php';
require_once __DIR__ . '/includes/class-catalog-admin.php';
require_once __DIR__ . '/includes/class-freshness.php';
require_once __DIR__ . '/includes/class-display.php';
require_once __DIR__ . '/includes/class-integration.php';
require_once __DIR__ . '/includes/class-rest-api.php';
Core::boot();
Display::boot();
Integration::boot();
RestApi::boot();
register_activation_hook(__FILE__, [Core::class, 'activation']);
register_deactivation_hook(__FILE__, [Core::class, 'deactivate']);
