<?php
// Isolated WordPress and Google fixtures. Emit only synthetic public data for Chromium.
use TheGatheringBell\Core;
use TheGatheringBell\Display;
use TheGatheringBell\Integration;
use TheGatheringBell\Publication;
use TheGatheringBell\RestApi;

if (PHP_SAPI !== 'cli') exit;
ob_start();
require __DIR__.'/mc6.php';
ob_end_clean();

function get_locale() { return determine_locale(); }
function switch_to_locale($locale) {}
function status_header($code) { $GLOBALS['status_code'] = $code; }
function wp_print_styles($handles) { $GLOBALS['styles'] = $handles; }

function fixtureLists(int $size): array {
    $ids = calendars($size);
    check(postCatalog('select', ['source'=>'aggregate']) === 'saved', 'aggregate');
    $day = new DateTimeImmutable('tomorrow', Core::display_timezone());
    foreach ($ids as $i=>$id) {
        $name = 'Source '.$i.' & '.str_repeat('LongName', 8);
        check(postCatalog('save', ['source'=>$id, 'name'=>$name, 'google_id'=>"source$i@example.org",
            'color'=>'#0044FF', 'active'=>'1', 'publish'=>'1']) === 'saved', 'source');
        $items = [];
        for ($j=59; $j>=0; --$j) {
            $start = $day->modify("+$j days");
            $end = $start->modify('+1 day');
            $item = ['id'=>"private-$i-$j", 'summary'=>'Meeting & '.str_repeat('LongTitle', 10),
                'status'=>'confirmed', 'location'=>"Room $i-$j & ".str_repeat('LongLocation', 9)];
            if ($j % 2) {
                $item['start'] = ['dateTime'=>$start->setTime(9, 0)->format(DATE_RFC3339)];
                $item['end'] = ['dateTime'=>$start->setTime(10, 0)->format(DATE_RFC3339)];
            } else {
                $item['start'] = ['date'=>$start->format('Y-m-d')];
                $item['end'] = ['date'=>$end->format('Y-m-d')];
            }
            $items[] = $item;
        }
        $GLOBALS['responses'][] = page($items);
    }
    Core::sync();
    $cache = Core::peek_public_cache();
    check(count($cache['events']) === $size * 60 && !$cache['partial'], 'complete cache');
    return $ids;
}

function sample(string $tag, array $args): array {
    $params = Integration::list_args(Core::attributes($args), $tag);
    $query = $params + array_intersect_key($args, ['sources'=>null]);
    $response = RestApi::upcoming(new Request($query + ['include_source'=>'1']));
    $rows = $response->data;
    check(count(array_unique(array_column($rows, 'id'))) === count($rows), 'distinct public IDs');
    check(count(array_unique(array_column(array_column($rows, 'extendedProps'), 'location'))) === count($rows), 'unique fixture keys');
    $server = Core::shortcode($args + ['loading'=>'server'], null, $tag);
    $dynamic = Core::shortcode($args + ['loading'=>'dynamic'], null, $tag);
    foreach ([$server, $dynamic] as $html) {
        check(!str_contains($html, 'example.org') && !str_contains($html, 'private-'), 'no private values');
    }
    check(!str_contains($dynamic, 'Loading calendar…') && str_contains($dynamic, 'admin-post.php'), 'neutral initial state');
    return compact('server','dynamic','rows') + ['headers'=>$response->headers];
}

$agenda = 'gathering_bell_agenda';
$upcoming = 'gathering_bell_upcoming';
$plain = $argv[1] ?? '';
if ($plain !== '') {
    $ids = fixtureLists(10);
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_GET = ['limit'=>'500'];
    if ($plain === 'selected') $_GET['sources'] = $ids[1];
    if ($plain === 'invalid') $_GET['sources'] = str_repeat('f', 32);
    if ($plain === 'expired') {
        $row = Publication::read();
        $data = $row['data'];
        $data['sources'][$ids[0]]['snapshot']['at'] = time()-1800;
        Publication::replace($row, $data);
        $_GET['sources'] = $ids[0];
        (new ReflectionClass(Core::class))->getProperty('front_attempted')->setValue(null, true);
    }
    ob_start();
    register_shutdown_function(static function () {
        echo json_encode(['html'=>ob_get_clean(), 'status'=>$GLOBALS['status_code'] ?? 200,
            'styles'=>$GLOBALS['styles'] ?? []], JSON_THROW_ON_ERROR);
    });
    Integration::plain_page();
}

$cases = [];
foreach ([1,3,10] as $size) {
    $ids = fixtureLists($size);
    $cases["agenda$size"] = sample($agenda, ['limit'=>'500']);
    $cases["upcoming$size"] = sample($upcoming, ['limit'=>'20']);
    $cases["calendar$size"] = Display::shortcode(['loading'=>'server']);
}
$cases['agenda20'] = sample($agenda, ['limit'=>'20']);
$cases['upcoming500'] = sample($upcoming, ['limit'=>'500']);
$cases['defaultAgenda'] = sample($agenda, []);
$cases['defaultUpcoming'] = sample($upcoming, []);
$cases['selected'] = sample($agenda, ['sources'=>$ids[1], 'days'=>'7', 'limit'=>'500']);
$cases['singleSource'] = sample($agenda, ['sources'=>$ids[1], 'limit'=>'500']);
$cases['selectedCalendar'] = Display::shortcode(['loading'=>'server','sources'=>$ids[1]]);
$cases['combined'] = sample($upcoming, ['sources'=>$ids[1].','.$ids[2], 'limit'=>'500']);
$cases['dynamicCalendar'] = Display::shortcode(['loading'=>'dynamic','sources'=>$ids[1]]);
check(postCatalog('select', ['source'=>$ids[0]]) === 'saved', 'restrict publication');
check(!str_contains(Core::shortcode(['sources'=>$ids[1]], null, $agenda), 'admin-post.php'), 'excluded source');
check(postCatalog('select', ['source'=>'aggregate']) === 'saved', 'restore scope');
$responses = [response(['error'=>['message'=>'denied']], 403)];
check(postCatalog('sync', ['source'=>$ids[0]]) === 'attempt', 'revocation');
check(!Core::peek_public_cache([$ids[0]]), 'revoked cache');
$cases['partial'] = sample($agenda, ['limit'=>'500']);
$cases['hiddenPartial'] = sample($agenda, ['limit'=>'20','last_sync'=>'no','status'=>'no']);
$cases['unavailable'] = Core::shortcode(['loading'=>'server','sources'=>$ids[0]], null, $agenda);
check(!str_contains($cases['unavailable'], 'Room '), 'no revoked rows');
echo json_encode($cases, JSON_THROW_ON_ERROR);
