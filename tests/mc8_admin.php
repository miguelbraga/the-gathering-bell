<?php
// Isolated catalog and WordPress fixtures. No real provider or site access.
use TheGatheringBell\Core;
use TheGatheringBell\Publication;

if (PHP_SAPI !== 'cli') exit;
ob_start();
require __DIR__.'/mc5.php';
ob_end_clean();

function wp_get_scheduled_event($hook) {
    return $GLOBALS['scheduled'] ?? false;
}
function sanitize_key($value) { return preg_replace('/[^a-z0-9_-]/', '', strtolower($value)); }

function screen(string $method = 'diagnostics'): string {
    $before = $GLOBALS['store'];
    $calls = $GLOBALS['calls'];
    ob_start();
    Core::$method();
    $html = ob_get_clean();
    check($GLOBALS['store'] === $before && $GLOBALS['calls'] === $calls, 'read-only screen');
    foreach (['fixture@example.org', 'PRIVATE KEY', 'private_key', 'access_token', 'secret-marker', GATHERING_BELL_GOOGLE_CREDENTIALS] as $private) {
        check(!str_contains($html, $private), 'private data');
    }
    if ($method === 'diagnostics') check(!str_contains($html, 'example.org'), 'no calendar IDs in diagnostics');
    return $html;
}

function sourceSettings(string $id, int $i, bool $active=true, bool $publish=true): array {
    $fields = ['source'=>$id, 'name'=>'Calendar '.($i+1).' & Community', 'google_id'=>"source$i@example.org",
        'color'=>'#0044FF'];
    if ($active) $fields['active'] = '1';
    if ($publish) $fields['publish'] = '1';
    if ($active && $publish && $i === 0) $fields['federate'] = '1';
    return $fields;
}

function normal(int $n): array {
    $ids = calendars($n);
    check(postCatalog('select', ['source'=>'aggregate'])==='saved', 'aggregate');
    foreach ($ids as $i=>$id) {
        check(postCatalog('save', sourceSettings($id, $i))==='saved', 'source');
        $GLOBALS['responses'][] = page($i ? [$GLOBALS['event']] : []);
    }
    check(postCatalog('sync')==='attempt', 'global synchronization');
    check(count(Core::peek_public_cache()['events'])===$n-1, 'event total');
    return $ids;
}

$checks = 0;
$store['date_format'] = serialize('Y-m-d');
$store['time_format'] = serialize('H:i:s');
$scheduled = (object)['timestamp'=>time()+300, 'interval'=>300];
$_GET = [];
$pages = [];
foreach ([1,3,10] as $size) {
    $ids = normal($size);
    $store['date_format'] = serialize('Y-m-d');
    $store['time_format'] = serialize('H:i:s');
    $pages["normal$size"] = screen();
    check(substr_count($pages["normal$size"], '<details')===$size+1, 'reports and runtime');
    check(str_contains($pages["normal$size"], 'Cached events: 0'), 'valid empty calendar');
    check(str_contains($pages["normal$size"], "$size/$size"), 'valid caches');
    check(strpos($pages["normal$size"], 'gathering-bell-sync-global') < strpos($pages["normal$size"], '<details'), 'global first');
}
check(postCatalog('save', sourceSettings($ids[7], 7, false))==='saved', 'inactive');
check(postCatalog('save', sourceSettings($ids[8], 8, true, false))==='saved', 'not authorized');
foreach ([1=>500, 2=>403, 5=>429] as $index=>$code) {
    $responses = [response(['error'=>['message'=>'secret-marker']], $code)];
    check(postCatalog('sync', ['source'=>$ids[$index]])==='attempt', 'failed attempt');
}
check(postCatalog('clear', ['source'=>$ids[4]])==='cleared', 'no attempt');
$row = Publication::read();
$data = $row['data'];
$data['sources'][$ids[3]]['snapshot']['at'] = time()-1800;
$data['sources'][$ids[3]]['last_success'] = time()-1800;
$data['sources'][$ids[1]]['state']['message'] = 'secret-marker';
$data['token']['token'] = 'secret-marker';
$data['until'] = time()+120;
check((bool)Publication::replace($row, $data), 'busy');
check(postCatalog('clear', ['source'=>$ids[0]])==='busy', 'clear protected');
$pages['degraded'] = screen();
$pages['settings'] = screen('settings_page');
check(str_contains($pages['degraded'], 'Some calendars are unavailable.'), 'partial coverage');
check(str_contains($pages['degraded'], 'Present (time validity)') && !str_contains($pages['degraded'], 'secret-marker'), 'token status only');
check(str_contains($pages['degraded'], 'Check that the service account has reader access'), 'actionable access failure');
foreach (['Valid cache, last attempt failed', 'Calendar access denied.', 'Expired', 'Not synchronized yet',
          'Inactive', 'Publication not authorized', 'Google request limit reached.', '5/8', 'Running'] as $label) {
    check(str_contains($pages['degraded'], $label), $label);
}
check(!str_contains($pages['degraded'], 'Experimental limits'), 'UAT-004');
check(!str_contains($pages['degraded'], ' open><summary>'), 'initially collapsed');
$_POST = ['operation'=>'sync', 'source'=>$ids[2], 'revision'=>authority()['revision'], '_wpnonce'=>'gathering_bell_catalog_sync'];
try {
    Core::catalogPost();
} catch (RuntimeException $redirect) {
    parse_str(parse_url($redirect->getMessage(), PHP_URL_QUERY), $_GET);
}
check(($_GET['gathering_bell_source'] ?? '') === $ids[2] && ($_GET['gathering_bell_status'] ?? '') === 'attempt', 'source redirect');
$pages['focused'] = screen();
check(substr_count($pages['focused'], ' open><summary>')===1, 'context');
check(str_contains($pages['focused'], 'role="status"'), 'notice');
foreach ([[$ids[2]], strtoupper($ids[2]), $ids[2].'!', ' '.$ids[2], 'add!', null] as $input) {
    $_GET = ['gathering_bell_source'=>$input];
    check(!str_contains(screen(), ' open><summary>'), 'malformed key cannot open a report');
    check(!str_contains(screen('settings_page'), ' open><summary>'), 'malformed key cannot open an edit form');
}
$_GET = ['gathering_bell_source'=>'add'];
check(substr_count(screen('settings_page'), ' open><summary>')===1, 'add disclosure');
$_GET = [];
$allowed = false;
check(screen()==='', 'permission');
$allowed = true;
$scheduled = false;
$ids = calendars(3);
$oauth = response(['error'=>'secret-marker'], 401);
check(postCatalog('sync')==='attempt', 'identity failure');
$pages['identity'] = screen();
check(str_contains($pages['identity'], 'Shared credentials rejected.'), 'shared failure');
check(str_contains($pages['identity'], 'Not scheduled'), 'no schedule');
check(str_contains($pages['identity'], 'Missing or expired'), 'no cached token');
check(str_contains($pages['identity'], 'Check the shared credentials'), 'identity guidance');
$bad = settings();
$bad['catalog']['sources'][$ids[0]]['color'] = 'invalid';
$store[Core::SETTINGS] = serialize($bad);
$pages['invalid'] = screen();
check(str_contains($pages['invalid'], 'Invalid settings.'), 'invalid configuration');
check(!str_contains($pages['invalid'], '<form'), 'invalid configuration has no actions');
if (realpath($argv[0]) === __FILE__ && isset($argv[2]) && $argv[2]==='pt_PT') {
    $fixture_translations = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
    unset($oauth);
    $scheduled = (object)['timestamp'=>time()+300, 'interval'=>300];
    normal(10);
    $store['date_format'] = serialize('d/m/Y');
    $store['time_format'] = serialize('H:i:s');
    $pages['translated'] = screen();
    $pages['translatedSettings'] = screen('settings_page');
}
define('DISABLE_WP_CRON', true);
unset($oauth);
unset($fixture_translations);
[$only] = calendars(1);
check(postCatalog('remove', ['source'=>$only, 'confirm'=>'1']) === 'saved', 'remove last source');
$empty = screen();
check(str_contains($empty, 'Disabled in global configuration') && str_contains($empty, 'No calendars configured.'), 'disabled and empty');
check(!str_contains($empty, 'gathering-bell-sync-global'), 'no empty sync');
if (isset($argv[1]) && $argv[1]==='html') {
    echo json_encode($pages, JSON_THROW_ON_ERROR);
} else {
    echo "PASS MC8.4 $checks checks\n";
}
