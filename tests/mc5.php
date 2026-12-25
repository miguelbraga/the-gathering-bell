<?php
use TheGatheringBell\Core;
use TheGatheringBell\Publication;
use TheGatheringBell\SourceCatalog;

ob_start();
require __DIR__.'/mc4.php';
function __($s, $domain='') { return $s; }
function wp_date($format, $time, $tz) { return (new DateTimeImmutable('@'.$time))->setTimezone($tz)->format($format); }
function wp_timezone() { return new DateTimeZone('Europe/Lisbon'); }
function esc_html__($s,$domain='') { return esc_html($s); }
function esc_html($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function esc_attr($s) { return esc_html($s); }
function esc_url($s) { return esc_html($s); }
function admin_url($s) { return 'https://test.invalid/'.$s; }
function wp_nonce_field($nonce) {}
function submit_button($label, ...$args) {}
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
    $_POST = $fields + ['operation'=>$op, 'revision'=>$revision ?? authority()['revision'],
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
TheGatheringBell\CatalogAdmin::settings(settings()['catalog'], authority()['revision']);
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
Core::sync();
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
