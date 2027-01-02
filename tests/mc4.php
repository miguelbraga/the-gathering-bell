<?php
// Isolated WordPress and provider fixtures. Only the test adapter writes options.
use TheGatheringBell\Core;
use TheGatheringBell\Publication;
use TheGatheringBell\SourceCatalog;
use TheGatheringBell\CatalogPublication;

$fixture = tempnam(sys_get_temp_dir(), 'mc4-');
define('ABSPATH', __DIR__.'/');
define('GATHERING_BELL_PUBLIC_ROOT', ABSPATH);
define('GATHERING_BELL_GOOGLE_CREDENTIALS', $fixture);
unset($_SERVER['DOCUMENT_ROOT']);
register_shutdown_function(static fn()=>unlink($fixture));
file_put_contents($fixture, "[req]\ndistinguished_name=dn\n[dn]\n");
$options = ['config'=>$fixture, 'private_key_bits'=>2048];
if (!openssl_pkey_export(openssl_pkey_new($options), $private, null, $options)) {
    throw new RuntimeException('Cannot initialize isolated signing fixture');
}
file_put_contents($fixture, json_encode(['type'=>'service_account', 'client_email'=>'fixture@example.org',
    'private_key'=>$private]));
unset($private);
function is_email($text) { return filter_var($text, FILTER_VALIDATE_EMAIL); }
function wp_normalize_path($path) { return str_replace('\\','/',$path); }
function is_wp_error($value) { return false; }
function wp_remote_retrieve_response_code($response) { return $response['code']; }
function wp_remote_retrieve_body($response) { return $response['body']; }
function wp_remote_post($url, $args) {
    ++$GLOBALS['posts'];
    return $GLOBALS['oauth'] ?? response(['access_token'=>'fixture', 'expires_in'=>3600]);
}
function wp_remote_get($url, $args) {
    $GLOBALS['calls'][] = $url;
    if (isset($GLOBALS['during_fetch'])) {
        $action = $GLOBALS['during_fetch'];
        unset($GLOBALS['during_fetch']);
        $action();
    }
    return array_shift($GLOBALS['responses']) ?? response(['kind'=>'calendar#events', 'accessRole'=>'reader', 'items'=>[]]);
}
function response(array $body, int $code=200): array { return ['code'=>$code, 'body'=>json_encode($body)]; }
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
    $core = new ReflectionClass(Core::class);
    $core->getProperty('publication_denied')->setValue(null, false);
    $core->getProperty('denied_sources')->setValue(null, []);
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
$mc3 = $saved;
unset($mc3['catalog']['installation']);
$upgraded = SourceCatalog::migrate($mc3);
check($upgraded['catalog']['default']===$id && SourceCatalog::migrate($upgraded)===$upgraded, 'MC3 identity');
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

function calendars(int $n): array {
    setup();
    $initial = SourceCatalog::migrate(settings());
    $catalog = SourceCatalog::read($initial);
    $ids = [];
    for ($i=0; $i<$n; ++$i) $ids[] = $catalog->add("source$i@example.org", "Source $i", true, true);
    $catalog->remove($initial['catalog']['default']);
    $catalog->select($ids[0]);
    $GLOBALS['store'][Core::SETTINGS] = serialize($catalog->settings(settings()));
    $GLOBALS['calls'] = $GLOBALS['responses'] = [];
    $GLOBALS['posts'] = 0;
    check(Core::migrateCatalog(), 'catalog ready');
    return $ids;
}

function page(array $items, string $next=''): array {
    return response(['kind'=>'calendar#events', 'accessRole'=>'reader', 'items'=>$items, 'nextPageToken'=>$next]);
}
$checks = 0;
[$a,$b,$c] = calendars(3);
$event = ['id'=>'same','summary'=>'Meeting','status'=>'confirmed','start'=>['date'=>'2030-01-01'],
    'end'=>['date'=>'2030-01-02'],'description'=>'private'];
$responses = [page([$event]),page([$event]),page([])];
Core::sync();
$data = authority();
check($posts===1 && count($calls)===3, 'shared token');
check($data['cursor']===$c && $data['until']===0, 'rotation and release');
check($data['sources'][$a]['snapshot']===Core::peek_public_cache(), 'default only');
check($data['sources'][$a]['snapshot']['events'][0]['public_id']===hash_hmac('sha256',"source0@example.org\nsame",'fixture'), 'existing identity');
check($data['sources'][$a]['snapshot']['events']!==$data['sources'][$b]['snapshot']['events'], 'distinct calendars');
check($data['sources'][$c]['snapshot']['events']===[], 'empty success');
Core::sync();
check(count($calls)===3, 'fresh skip');
$responses = [page([$event],'next'),response([],503),page([]),page([])];
Core::sync('manual');
check(Core::peek_public_cache()===$data['sources'][$a]['snapshot'] && !authority()['sources'][$a]['state']['ok'], 'incomplete page');
check(authority()['sources'][$b]['snapshot']['events']===[], 'other source continues');
$row = Publication::read();
$data = $row['data'];
$data['sources'][$a]['snapshot']['at'] = time()-1800;
Publication::replace($row,$data);
check(!Core::peek_public_cache(), 'expiry');
Core::sync('manual');
check(Core::peek_public_cache()['events']===[], 'recovery');
echo "PASS MC4.2 $checks checks\n";

$checks = 0;
[$a,$b] = calendars(2);
$responses = [page([$event]),page([$event])];
Core::sync();
$prior = authority();
$responses = [response(['error'=>['errors'=>[['reason'=>'quotaExceeded']]]],403),response([],429)];
Core::sync('manual');
check(authority()['sources'][$a]['snapshot']===$prior['sources'][$a]['snapshot'], 'quota');
check(authority()['sources'][$b]['snapshot']===$prior['sources'][$b]['snapshot'], '429');
$responses = [response([],401),page([$event]),page([$event])];
Core::sync('manual');
check($posts===2 && count($calls)===7 && Core::peek_public_cache(), 'one renewal');
$responses = [response([],401),response([],401),page([$event])];
Core::sync('manual');
check(!Core::peek_public_cache() && authority()['sources'][$b]['snapshot']['events'] && $posts===3, 'repeated denial');
[$a,$b] = calendars(2);
Core::sync();
$attempts = 0;
$wpdb->fail = function($key,$next) use (&$attempts,$a) {
    if ($key!==Publication::OPTION || !empty(json_decode($next,true)['sources'][$a]['snapshot'])
        || json_decode($next,true)['cursor']!==$a) return false;
    return ++$attempts===1;
};
$responses = [response([],403),page([$event])];
Core::sync('manual');
check($attempts===2 && !authority()['sources'][$a]['snapshot'] && authority()['sources'][$b]['snapshot']['events'], 'revocation retry');
check(count($calls)===4, 'no repeated fetch');
[$a,$b] = calendars(2);
Core::sync();
$attempts = 0;
$wpdb->fail = function($key,$next) use (&$attempts,$a) {
    if ($key!==Publication::OPTION || !empty(json_decode($next,true)['sources'][$a]['snapshot'])) return false;
    ++$attempts;
    return true;
};
$responses = [response([],404)];
Core::sync('manual');
check($attempts===2 && !Core::peek_public_cache() && authority()['sources'][$a]['snapshot'], 'denial despite write failures');
[$a,$b] = calendars(2);
Core::sync();
$oauth = response([],400);
$responses = [response([],401)];
Core::sync('manual');
check(!authority()['sources'][$a]['snapshot'] && !authority()['sources'][$b]['snapshot'] && !authority()['token'], 'identity revoked');
unset($oauth);
$ids = calendars(11);
Core::sync();
check(count($calls)===10 && !authority()['sources'][$ids[10]]['snapshot'], 'source budget');
Core::sync();
check(count($calls)===11 && authority()['sources'][$ids[10]]['snapshot'], 'rotation continues');
[$a,$b] = calendars(2);
$responses = array_fill(0,20,page([], 'next'));
Core::sync();
check(count($calls)===20 && !authority()['sources'][$a]['snapshot'] && !authority()['sources'][$b]['snapshot'], 'page budget');
Core::sync();
check(count($calls)===21 && authority()['sources'][$b]['snapshot'], 'fairness');
[$a,$b] = calendars(2);
$responses = [page([$event]),page([$event])];
Core::sync();
$prior = authority();
$large = array_replace($event,['summary'=>str_repeat('x', 2200000)]);
$responses = [page([$large]),page([$event])];
Core::sync('manual');
check(authority()['sources'][$a]['snapshot']===$prior['sources'][$a]['snapshot'] && !authority()['sources'][$a]['state']['ok'], 'byte budget');
check(authority()['sources'][$b]['snapshot']['events']===$prior['sources'][$b]['snapshot']['events'], 'no eviction');
[$a] = calendars(1);
$responses = [page([$large])];
Core::sync();
check(strlen(Core::peek_public_cache()['events'][0]['title'])===2200000, 'singular limit unchanged');
echo "PASS MC4.3 $checks checks\n";

$checks = 0;
[$a,$b,$c] = calendars(3);
$responses = [page([$event, array_replace($event,['visibility'=>'private'])]), page([$event]),page([$event])];
Core::sync();
check(count(Core::peek_public_cache()['events'])===1 && !str_contains(json_encode(Core::peek_public_cache()), 'private'), 'projection');
$data = authority();
$data['sources'][$b]['snapshot']['at'] = time()-1700;
$data['sources'][$a]['snapshot']['at'] = time()-900;
check(CatalogPublication::due($data,settings(),'manual')[0]===$b, 'earliest expiry');
$catalog = SourceCatalog::read(settings());
$catalog->remove($a);
$catalog->change($b,'source1@example.org','Disabled',false,true,false);
$new = $catalog->change($c,'replacement@example.org','Replacement',true,true,false);
$store[Core::SETTINGS] = serialize($catalog->settings(settings()));
check(!Core::peek_public_cache(), 'removed default hidden before reconciliation');
Core::sync();
check(!authority()['sources'] && !Core::peek_public_cache(), 'no fallback to other sources');
$catalog->change($new,'replacement@example.org','Replacement',true,true,false);
$catalog->select($new);
$store[Core::SETTINGS] = serialize($catalog->settings(settings()));
Core::sync();
check(Core::peek_public_cache()['events']===[] && !isset(authority()['sources'][$c]), 'new source only');
[$a,$b] = calendars(2);
$responses = [page([$event]),page([$event])];
Core::sync();
$prior = authority();
$responses = [response(['error'=>['errors'=>[['reason'=>'quotaExceeded'],['reason'=>'forbidden']]]],403),
    response(['kind'=>'calendar#events','accessRole'=>'writer','items'=>[]])];
Core::sync('manual');
check(!authority()['sources'][$a]['snapshot'] && !authority()['sources'][$b]['snapshot'], 'ambiguous and wrong role');
[$a,$b] = calendars(2);
$responses = [page([$event]),page([$event])];
Core::sync();
$prior = authority();
$responses = array_fill(0,20,page(array_fill(0,250,$event),'next'));
$responses[19] = page(array_fill(0,250,$event));
Core::sync('manual');
check(count(authority()['sources'][$a]['snapshot']['events'])===1 && !authority()['sources'][$a]['state']['ok'], 'aggregate count never evicts');
check(authority()['sources'][$b]['snapshot']===$prior['sources'][$b]['snapshot'], 'untouched source');
echo "PASS MC4.4 $checks checks\n";
