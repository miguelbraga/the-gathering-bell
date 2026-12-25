<?php
// Isolated option and hook stubs. No WordPress installation or provider access.
use TheGatheringBell\Core;
use TheGatheringBell\SourceCatalog;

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
function maybe_serialize($value) { return serialize($value); }
function maybe_unserialize($value) { return unserialize($value); }
function get_option($key, $default) {
    return isset($GLOBALS['raw']) ? unserialize($GLOBALS['raw']) : $default;
}
function add_option($key, $value, ...$args) {
    if (isset($GLOBALS['raw'])) return false;
    $GLOBALS['raw'] = serialize($value);
    return true;
}
$wpdb = new class {
    public $options = 'wp_options', $last_error = '', $interrupt = false, $writes = 0;
    function prepare($sql, ...$args) { return $args; }
    function get_var($args) { return $GLOBALS['raw'] ?? null; }
    function query($args) {
        [$next, $key, $old] = $args;
        if ($this->interrupt || $old !== $GLOBALS['raw']) return false;
        $GLOBALS['raw'] = $next;
        ++$this->writes;
        return 1;
    }
};
require __DIR__.'/../the-gathering-bell/the-gathering-bell.php';
require __DIR__.'/../the-gathering-bell/includes/class-source-catalog.php';

function check(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
    ++$GLOBALS['checks'];
}
function reject(callable $action): void {
    try { $action(); } catch (InvalidArgumentException $e) {
        check(true, 'rejected');
        return;
    }
    throw new RuntimeException('Invalid input accepted');
}
$checks = 0;
check(SourceCatalog::migrateOption(), 'new installation');
$new = unserialize($raw);
check(SourceCatalog::rollback($new, $new['catalog']['default'])['id'] === 'constant@example.org', 'constant');
foreach (['' => false, 'invalid' => true] as $id => $invalid) {
    $settings = SourceCatalog::migrate(['id'=>$id]);
    check($settings['catalog']['invalid'] === $invalid && !$settings['catalog']['sources'], 'empty or invalid');
}
check(SourceCatalog::migrate(false)['catalog']['invalid'], 'malformed option');
$legacy = array_replace(Core::defaults(), ['id'=>'saved@example.org', 'interval'=>15, 'name'=>'Parish']);
$raw = serialize($legacy);
$event = ['id'=>'event1', 'status'=>'confirmed', 'summary'=>'Meeting',
    'start'=>['date'=>'2030-01-01'], 'end'=>['date'=>'2030-01-02']];
$before = Core::normalize($event);
check($before['public_id'] === hash_hmac('sha256', "saved@example.org\nevent1", 'fixture'), 'legacy HMAC');
$wpdb->interrupt = true;
check(!SourceCatalog::migrateOption() && $raw === serialize($legacy), 'interruption before write');
$wpdb->interrupt = false;
check(SourceCatalog::migrateOption(), 'retry');
$saved = unserialize($raw);
$key = $saved['catalog']['default'];
check(strlen($key) === 32 && !isset($saved['id']), 'opaque identity and single model');
check(SourceCatalog::migrateOption() && $wpdb->writes === 1 && unserialize($raw) === $saved, 'restart after write');
$reload = (new ReflectionClass(Core::class))->getMethod('reload_settings');
$reload->invoke(null);
check(Core::settings()['id'] === null, 'singular runtime fails closed');
$restored = SourceCatalog::rollback($saved, $key);
ksort($legacy);
ksort($restored);
check($restored === $legacy, 'rollback settings');
$raw = serialize($restored);
$reload->invoke(null);
check(Core::normalize($event) === $before, 'event identity');
check(SourceCatalog::rollback($saved, null)['id'] === '', 'explicit disconnect');
$catalog = SourceCatalog::read($saved);
reject(fn()=> $catalog->add(' saved@example.org ', 'Duplicate'));
reject(fn()=> $catalog->select('unknown'));
$other = $catalog->add('other@example.org', 'Other', true, true, true);
reject(fn()=> $catalog->change($key, 'other@example.org', 'Duplicate', true, true, false));
check($catalog->change($key, 'saved@example.org', 'Renamed', true, true, false) === $key, 'rename');
$catalog->change($key, 'saved@example.org', 'Renamed', false, true, false);
check($catalog->settings($saved)['catalog']['default'] === null, 'no automatic selection');
reject(fn()=> $catalog->select($key));
$catalog->select($other);
$replacement = $catalog->change($other, 'third@example.org', 'Third', true, true, true);
check($replacement !== $other && $catalog->settings($saved)['catalog']['default'] === null, 'replacement');
reject(fn()=> $catalog->select($replacement));
$catalog->remove($replacement);
$added = $catalog->add('third@example.org', 'Third');
check($added !== $replacement, 're-add');
$catalog->remove($added);
$catalog->remove($key);
$empty = $catalog->settings($saved);
check(SourceCatalog::migrate($empty) === $empty, 'no resurrection');
reject(fn()=> SourceCatalog::rollback($empty, $key));
reject(fn()=> SourceCatalog::migrate($saved + ['id'=>'legacy@example.org']));
$saved['catalog']['version'] = 2;
reject(fn()=> SourceCatalog::migrate($saved));
echo "PASS MC3 $checks checks\n";
