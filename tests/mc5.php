<?php
use TheGatheringBell\Core;
use TheGatheringBell\Publication;
use TheGatheringBell\SourceCatalog;

ob_start();
require __DIR__.'/mc4.php';
function __($s, $domain='') { return $GLOBALS['fixture_translations'][$s] ?? $s; }
function _n($single,$plural,$n,$domain='') { return $n===1 ? $single : $plural; }
function wp_date($format, $time, $tz) { return (new DateTimeImmutable('@'.$time))->setTimezone($tz)->format($format); }
function number_format_i18n($number, $decimals=0) { return number_format($number, $decimals); }
function wp_timezone() { return new DateTimeZone('Europe/Lisbon'); }
function rest_ensure_response($data) {
    return new class($data) {
        public array $headers=[];
        function __construct(public array $data) {}
        function header($name,$value) { $this->headers[$name]=$value; }
    };
}
function home_url($path) { return 'https://test.invalid'.$path; }
function wp_enqueue_style(...$args) {}
function wp_enqueue_script(...$args) {}
function wp_set_script_translations(...$args) {}
function plugins_url($path,$file) { return 'https://test.invalid/'.$path; }
function nocache_headers() {}
function shortcode_atts($defaults,$values,$tag='') { return array_replace($defaults,array_intersect_key($values,$defaults)); }
function esc_html__($s,$domain='') { return esc_html(__($s, $domain)); }
function esc_html($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function esc_attr($s) { return esc_html($s); }
function esc_url($s) { return esc_html($s); }
function admin_url($s) { return 'https://test.invalid/'.$s; }
function wp_nonce_field($nonce, $name='_wpnonce', $referer=true, $display=true) {
    $html = '<input type="hidden" id="'.esc_attr($name).'" name="'.esc_attr($name).'" value="'.esc_attr($nonce).'">';
    if ($display) echo $html;
    return $html;
}
function submit_button($label, $type='primary', $name='submit', $wrap=true, $attrs=[]) {
    $id = $attrs['id'] ?? $name;
    $aria = isset($attrs['aria-label']) ? ' aria-label="'.esc_attr($attrs['aria-label']).'"' : '';
    $html = '<input type="submit" class="button button-'.esc_attr($type).'" id="'.esc_attr($id).'" name="'.esc_attr($name).'" value="'.esc_attr($label).'"'.$aria.(isset($attrs['disabled']) ? ' disabled' : '').'>';
    echo $wrap ? '<p class="submit">'.$html.'</p>' : $html;
}
function checked($a, $b, $echo) { return $a == $b ? 'checked' : ''; }
function selected($a, $b, $echo) { return $a === $b ? 'selected' : ''; }
function wp_unslash($value) { return $value; }
function current_user_can($cap) { return $GLOBALS['allowed'] && $cap === 'manage_options'; }
function check_admin_referer($action) {
    if ($_POST['_wpnonce'] !== $action) throw new RuntimeException('nonce');
}
function wp_die($message, $title, $args) { throw new RuntimeException('denied', $args['response']); }
function wp_safe_redirect($url) { throw new RuntimeException($url); }
function add_query_arg($args, $url) { return $url.'?'.http_build_query($args); }

function postCatalog(string $op, array $fields=[], ?string $revision=null): string {
    if ($revision === null) {
        $revision = in_array($op, ['save','remove','select','policy'], true)
            ? TheGatheringBell\CatalogPublication::editorialRevision(authority()) : authority()['revision'];
    }
    $_POST = $fields + ['operation'=>$op, 'revision'=>$revision,
        '_wpnonce'=>'gathering_bell_catalog_'.$op];
    try {
        Core::catalogPost();
    } catch (RuntimeException $e) {
        return $e->getMessage() === 'denied' ? (string)$e->getCode() : explode('gathering_bell_status=', $e->getMessage())[1] ?? $e->getMessage();
    }
    throw new RuntimeException('Missing redirect');
}
$checks = 0;
setup();
$allowed = true;
$_SERVER['REQUEST_METHOD'] = 'GET';
check(postCatalog('migrate')==='405', 'method');
$_SERVER['REQUEST_METHOD'] = 'POST';
$allowed = false;
check(postCatalog('migrate')==='403', 'capability');
$allowed = true;
check(postCatalog('migrate', ['_wpnonce'=>'other'])==='nonce', 'nonce');
check(postCatalog('migrate')==='invalid' && !isset(settings()['catalog']), 'confirmation');
$old = authority()['revision'];
check(postCatalog('migrate', ['confirm'=>'1'])==='saved', 'migrate');
$first = settings()['catalog']['default'];
$fields = ['name'=>'<b>Parish</b> "test"', 'google_id'=>'other@example.org', 'color'=>'#aabbcc',
    'active'=>'1', 'publish'=>'1'];
check(postCatalog('save', $fields, $old)==='stale', 'stale form');
check(postCatalog('save', ['color'=>'#fff;script']+$fields)==='invalid', 'unsafe color');
check(postCatalog('save', ['publish'=>['1']]+$fields)==='invalid', 'invalid flag');
check(postCatalog('save', $fields)==='saved', 'add');
$second = array_key_last(settings()['catalog']['sources']);
check(settings()['catalog']['sources'][$second]['color']==='#AABBCC', 'color normalized');
check(postCatalog('save', $fields)==='invalid', 'duplicate');
check(settings()['catalog']['default']===$first && !settings()['catalog']['aggregate'], 'singular default');
ob_start();
TheGatheringBell\CatalogAdmin::settings(settings()['catalog'], TheGatheringBell\CatalogPublication::editorialRevision(authority()));
$view = ob_get_clean();
check(str_contains($view,'&quot;test&quot;') && !str_contains($view,'<b>') && !str_contains($view,'fixture.json'), 'escaped admin');
check(postCatalog('select', ['source'=>'aggregate'])==='saved' && settings()['catalog']['aggregate'], 'aggregate opt in');
check(postCatalog('select', ['source'=>$second])==='saved' && !settings()['catalog']['aggregate'], 'single selection');
check(postCatalog('remove', ['source'=>$second])==='invalid', 'confirm removal');
check(postCatalog('remove', ['source'=>$second,'confirm'=>'1'])==='saved' && settings()['catalog']['default']===null, 'no fallback');
check(postCatalog('select', ['source'=>$second])==='invalid', 'removed');
check(postCatalog('select', ['source'=>$first])==='saved', 'reselect');
Core::sync();
$wpdb->fail = fn($key)=>$key===Core::SETTINGS;
check(postCatalog('remove', ['source'=>$first,'confirm'=>'1'])==='save_error' && !Core::peek_public_cache(), 'failed write fences cache');
$wpdb->fail = null;
check(postCatalog('sync')==='attempt', 'manual reconciliation');
check(Core::peek_public_cache()['events']===[], 'reconciled');
echo "PASS MC5.1 $checks checks\n";

$checks = 0;
[$a,$b] = calendars(2);
$responses = [page([$event]),page([$event])];
check(postCatalog('sync')==='attempt' && count($calls)===2, 'sync all');
$prior = authority();
check(postCatalog('clear',['source'=>$a])==='cleared' && !Core::peek_public_cache(), 'clear one');
check(authority()['sources'][$b]===$prior['sources'][$b], 'other cache intact');
check(postCatalog('sync',['source'=>$a])==='attempt' && count($calls)===3 && Core::peek_public_cache(), 'single sync');
check(postCatalog('clear',['source'=>'unknown'])==='invalid', 'unknown');
check(postCatalog('clear',['source'=>$a],$prior['revision'])==='stale', 'stale clear');
check(postCatalog('clear')==='cleared' && !authority()['sources'][$b]['snapshot'], 'clear all');
$responses = [page([array_replace($event,['summary'=>str_repeat('x',2200000)])])];
postCatalog('sync',['source'=>$a]);
check(authority()['sources'][$a]['state']['failure']==='capacity' && !authority()['sources'][$a]['last_success'], 'capacity');
ob_start();
TheGatheringBell\CatalogAdmin::diagnostics(settings(), authority());
$diagnostics = ob_get_clean();
check(str_contains($diagnostics,'No valid cache.') && !str_contains($diagnostics,'example.org'), 'diagnostics');
echo "PASS MC5.2 $checks checks\n";

$checks = 0;
[$a,$b,$c] = calendars(3);
$later = array_replace($event,['id'=>'later','start'=>['date'=>'2030-01-03'],'end'=>['date'=>'2030-01-04']]);
$responses = [page([$later,$event,$event]),page([$event]),page([])];
Core::sync();
check(count(Core::peek_public_cache()['events'])===3, 'singular unchanged');
postCatalog('select',['source'=>'aggregate']);
$cache = Core::peek_public_cache();
check(count($cache['events'])===3 && !$cache['partial'], 'dedup and distinct sources');
check($cache['events'][0]['title']==='Meeting' && $cache['events'][0]['public_id']!==$cache['events'][1]['public_id'], 'order and identity');
$row = Publication::read();
$data = $row['data'];
$data['sources'][$c]['snapshot']['at'] = time()-900;
Publication::replace($row,$data);
check(Core::peek_public_cache()['at']===time()-900, 'empty snapshot sets earliest expiry');
postCatalog('clear',['source'=>$b]);
$cache = Core::peek_public_cache();
check($cache['partial'] && count($cache['events'])===2, 'partial');
$request = new class {
    function get_param($key) { return $key==='limit' ? 1 : null; }
};
$responses = [response([],503)];
$rest = TheGatheringBell\RestApi::upcoming($request);
check(count($rest->data)===1 && $rest->headers['X-TGB-Coverage']==='partial' && isset($rest->headers['X-TGB-Sync']), 'REST headers');
check(!str_contains(json_encode($rest->data),'example.org') && !str_contains(json_encode($rest->data),'private'), 'restricted fields');
$html = Core::shortcode(['loading'=>'server','limit'=>'1','last_sync'=>'no','status'=>'no'],null,'gathering_bell_agenda');
check(str_contains($html,'gathering-bell-coverage') && str_contains($html,' hidden') && substr_count($html,'<li>')===1, 'server warning');
postCatalog('clear',['source'=>$a]);
check(Core::peek_public_cache()['partial'] && Core::peek_public_cache()['events']===[], 'partial empty');
postCatalog('clear',['source'=>$c]);
check(!Core::peek_public_cache(), 'no valid sources');
postCatalog('sync');
check(!Core::peek_public_cache()['partial'] && Core::peek_public_cache()['events']===[], 'valid empty');
echo "PASS MC5.3 $checks checks\n";

$checks = 0;
[$a,$b] = calendars(2);
postCatalog('select', ['source'=>'aggregate']);
$responses = [page([$event]),page([$event])];
Core::sync();
$revision = TheGatheringBell\CatalogPublication::editorialRevision(authority());
$row = Publication::read();
$busy = $row['data'];
$busy['until'] = time()+120;
$worker = Publication::replace($row,$busy);
check(postCatalog('remove',['source'=>$a,'confirm'=>'1'],$revision)==='stale', 'worker blocks old form');
check(postCatalog('clear',['source'=>$a])==='busy', 'worker blocks clear');
$busy['until'] = 0;
Publication::replace($worker,$busy);
$changed = ['source'=>$a,'name'=>'New','google_id'=>'new@example.org','color'=>'#0044FF','active'=>'1','publish'=>'1'];
check(postCatalog('save',$changed)==='saved', 'replace');
$new = array_key_last(settings()['catalog']['sources']);
check(!isset(authority()['sources'][$a]) && !isset(authority()['sources'][$new]) && !settings()['catalog']['default'], 'replacement requires consent');
check(!Publication::replace($worker,$busy) && count(Core::peek_public_cache()['events'])===1, 'stale worker');
$changed['source'] = $new;
check(postCatalog('save',$changed)==='saved' && postCatalog('select',['source'=>$new])==='saved', 'explicit authorization');
check(!Core::peek_public_cache(), 'no fallback');
postCatalog('sync',['source'=>$new]);
unset($changed['active']);
check(postCatalog('save',$changed)==='saved' && !Core::peek_public_cache() && !settings()['catalog']['default'], 'disable');
check(postCatalog('select',['source'=>$b])==='saved', 'other explicit selection');
ob_start();
Core::settings_page();
$screen = ob_get_clean();
check(str_contains($screen,'Save public view') && str_contains($screen,'#0044FF') && !str_contains($screen,'Invalid settings.'), 'persisted settings screen');
echo "PASS MC5.4 $checks checks\n";
