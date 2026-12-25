<?php
// Isolated WordPress and provider fixtures. Only the test adapter writes options.
use TheGatheringBell\Core;
use TheGatheringBell\Publication;
use TheGatheringBell\SourceCatalog;
use TheGatheringBell\CatalogPublication;

define('ABSPATH', __DIR__.'/fixture/');
define('GATHERING_BELL_GOOGLE_CALENDAR_ID', 'constant@example.org');
function add_action(...$args) {}
function add_filter(...$args) {}
function add_shortcode(...$args) {}
function register_activation_hook(...$args) {}
function register_deactivation_hook(...$args) {}
function sanitize_text_field($text) { return trim(strip_tags($text)); }
function wp_salt($scheme) { return 'fixture'; }
function wp_cache_delete(...$args) {}
function wp_json_encode($value) { return json_encode($value); }
function maybe_serialize($value) { return serialize($value); }
function maybe_unserialize($value) { return unserialize($value); }
function get_option($key, $default) {
    return isset($GLOBALS['store'][$key]) ? unserialize($GLOBALS['store'][$key]) : $default;
}
function add_option($key, $value, ...$args) {
    if (isset($GLOBALS['store'][$key])) return false;
    $GLOBALS['store'][$key] = serialize($value);
    return true;
}
class FixtureDB {
    public $options = 'wp_options', $last_error = '', $fail = null, $writes = 0;
    function prepare($sql, ...$args) { return [$sql, $args]; }
    function get_var($query) { return $GLOBALS['store'][$query[1][0]] ?? null; }
    function query($query) {
        [$sql, $args] = $query;
        if (str_starts_with($sql, 'INSERT')) {
            if (isset($GLOBALS['store'][$args[0]])) return 0;
            $GLOBALS['store'][$args[0]] = $args[1];
            return 1;
        }
        [$next, $key, $old] = $args;
        if ($GLOBALS['store'][$key] !== $old || ($this->fail && ($this->fail)($key, $next, $old))) return 0;
        $GLOBALS['store'][$key] = $next;
        ++$this->writes;
        return 1;
    }
}
require __DIR__.'/../the-gathering-bell/the-gathering-bell.php';
$checks = 0;
function check(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
    ++$GLOBALS['checks'];
}
function setup(): void {
    $GLOBALS['wpdb'] = new FixtureDB;
    $GLOBALS['store'] = [Core::SETTINGS=>serialize(array_replace(Core::defaults(), ['id'=>'saved@example.org']))];
    check(Publication::start(), 'start');
}
function settings(): array { return unserialize(Publication::raw(Core::SETTINGS)); }
function authority(): array { return Publication::read()['data']; }

setup();
$old = Publication::read();
$legacy = $old['data'];
$legacy['snapshot'] = ['at'=>time(), 'schema'=>2, 'calendar'=>hash('sha256','saved@example.org'), 'events'=>[]];
$old = Publication::replace($old, $legacy);
$wpdb->fail = fn($key)=>$key===Core::SETTINGS;
check(!Core::migrateCatalog() && !isset(settings()['catalog']), 'settings write lost');
check(!Core::peek_public_cache() && !isset(authority()['snapshot']), 'legacy snapshot fenced');
check(!Publication::replace($old, $legacy), 'old worker rejected');
$wpdb->fail = fn($key,$next)=>$key===Publication::OPTION && isset(json_decode($next,true)['configuration']);
check(!Core::migrateCatalog() && isset(settings()['catalog']), 'interrupted after migration');
check(Core::settings()['id']===null && !Core::peek_public_cache(), 'request settings refreshed');
$wpdb->fail = null;
check(Core::migrateCatalog(), 'reconcile');
$saved = settings();
$id = $saved['catalog']['default'];
check(authority()['installation']===$saved['catalog']['installation'] && isset(authority()['sources'][$id]), 'installation');
check(Core::migrateCatalog() && settings()===$saved, 'idempotent');
$row = Publication::read();
$data = $row['data'];
$data['sources'][$id]['snapshot'] = $legacy['snapshot'];
check(Publication::replace($row,$data)!==false && Core::peek_public_cache()===$legacy['snapshot'], 'default only');
$store[Core::SETTINGS] = serialize(array_replace($saved, ['interval'=>10]));
check(!Core::peek_public_cache(), 'configuration mismatch');
check(Core::migrateCatalog() && Core::peek_public_cache()===$legacy['snapshot'], 'compatible snapshot');
$changed = settings();
$changed['catalog']['installation'] = bin2hex(random_bytes(16));
$store[Core::SETTINGS] = serialize($changed);
check(!Core::peek_public_cache() && Core::migrateCatalog() && !Core::peek_public_cache(), 'installation isolation');
$lease = Publication::read();
check(Publication::stop()!==false && !Publication::replace($lease,$lease['data']), 'stop fences worker');
echo "PASS MC4.1 $checks checks\n";
