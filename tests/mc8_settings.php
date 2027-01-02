<?php
// Exercise the real administrative renderers and POST handlers with isolated WordPress fixtures.
use TheGatheringBell\Core;
use TheGatheringBell\Display;
use TheGatheringBell\Integration;
use TheGatheringBell\Selection;

if (PHP_SAPI !== 'cli') exit;
ob_start();
require __DIR__.'/mc8_admin.php';
ob_end_clean();

function wp_parse_url($url) { return parse_url($url); }
function esc_textarea($text) { return esc_html($text); }
function esc_attr__($text, $domain='') { return esc_attr(__($text, $domain)); }
function rest_url($path) { return home_url('/wp-json/'.$path); }
function update_option($name, $value, ...$args) {
    $GLOBALS['store'][$name] = serialize($value);
    return true;
}

function integrationPost(array $values): string {
    $_POST = ['_wpnonce'=>'gathering_bell_integration_save', 'gathering_bell_integration'=>$values];
    try {
        Integration::save();
    } catch (RuntimeException $redirect) {
        parse_str(parse_url($redirect->getMessage(), PHP_URL_QUERY), $params);
        return $params['gathering_bell_status'];
    }
    throw new RuntimeException('Missing redirect');
}

function integrationScreen(): string {
    ob_start();
    Integration::page();
    return ob_get_clean();
}

$checks = 0;
$pages = [];
$_GET = [];
foreach ([1,3,10] as $n) {
    $ids = normal($n);
    $scheduled = (object)['timestamp'=>time()+300, 'interval'=>300, 'schedule'=>Core::SCHEDULE];
    $pages["settings$n"] = screen('settings_page');
    $pages["generator$n"] = screen('shortcodes_page');
    check(substr_count($pages["generator$n"], 'type="checkbox" value=')===$n, 'eligible sources');
    check(!str_contains($pages["generator$n"], 'example.org'), 'no Google IDs');
    check(substr_count($pages["settings$n"], 'pattern=" *[^@ ]+@[^@ ]+ *" spellcheck="false"')===$n+1, 'ID validation only');
    check(substr_count($pages["settings$n"], 'type="color"')===$n+1, 'color inputs');
    $initial = settings();
    $new = sourceSettings('', $n);
    unset($new['source']);
    check(postCatalog('save', $new)==='saved', 'add');
    $added = array_key_last(settings()['catalog']['sources']);
    check(count(settings()['catalog']['sources'])===$n+1, 'one addition');
    check(postCatalog('save', $new)==='invalid', 'duplicate');
    $revision = TheGatheringBell\CatalogPublication::editorialRevision(authority());
    $edit = sourceSettings($added, $n);
    $edit['name'] = 'Edited calendar';
    check(postCatalog('save', $edit, $revision)==='saved', 'edit');
    check(postCatalog('save', $edit, $revision)==='stale', 'stale edit');
    check(settings()['catalog']['sources'][$added]['name']==='Edited calendar', 'name saved');
    check(postCatalog('save', $edit + ['federate'=>'1'])==='saved', 'separate export consent');
    $before = settings();
    $policy = array_intersect_key($before, Core::defaults());
    $policy['limit'] = 501;
    check(postCatalog('policy', ['gathering_bell'=>$policy])==='invalid', 'invalid limit');
    check(settings()===$before, 'invalid policy preserves settings');
    $policy['limit'] = 20;
    $policy['max_age'] = 15;
    check(postCatalog('policy', ['gathering_bell'=>$policy])==='saved', 'valid policy');
    check(settings()['limit']===20 && settings()['max_age']===15, 'policy values');
    check(settings()['catalog']===$before['catalog'], 'all authorizations and selection preserved');
    check(settings()['catalog']['default']===$initial['catalog']['default'], 'default preserved');
    check(postCatalog('select', ['source'=>$ids[0]])==='saved', 'singular view');
    check(count(Selection::scope(Core::settings()))===1, 'one eligible selector');
    check(substr_count(screen('shortcodes_page'), 'type="checkbox" value=')===1, 'generator restricted');
}
$pages['integration'] = integrationScreen();
$before = $store;
foreach ([
    [Core::class, 'gathering_bell_save', 'gathering_bell', ['id'=>['invalid']]+Core::defaults()],
    [Display::class, 'gathering_bell_display_save', 'gathering_bell_display', ['color'=>['invalid']]+Display::defaults()],
    [Integration::class, 'gathering_bell_integration_save', 'gathering_bell_integration', ['origins'=>['invalid']]+Integration::defaults()],
] as [$handler, $action, $field, $invalid]) {
    foreach (['invalid', $invalid] as $payload) {
        $_POST = ['_wpnonce'=>$action, $field=>$payload];
        try {
            $handler::save();
            check(false, 'invalid form must redirect');
        } catch (RuntimeException $redirect) {
            check(str_contains($redirect->getMessage(), 'status=invalid') && $store===$before, 'invalid form rejected before write');
        }
    }
}
$fixture_translations = [
    'Calendar options'=>'<b>Calendar</b>',
    'Alignment'=>'<b>Alignment</b>',
    'Calendars in the public view'=>'<b>Sources</b>',
];
$markup = screen('shortcodes_page');
check(!str_contains($markup, '<b>') && substr_count($markup, '&lt;b&gt;')===3, 'escaped generator labels');
check(str_contains($markup, '<fieldset id="gathering-bell-gen-sources"') &&
    str_contains($markup, '<fieldset id="gathering-bell-calendar-options" hidden>'), 'generator controls remain HTML');
unset($fixture_translations);
$settings = ['mode'=>'servidor','refresh'=>'5','origins'=>"https://example.org\nhttps://other.invalid"];
check(integrationPost($settings)==='saved', 'integration save');
check(Integration::settings()['origins']===$settings['origins'], 'origins saved');
$before = Integration::settings();
$settings['origins'] = 'https://example.org/path';
check(integrationPost($settings)==='invalid' && Integration::settings()===$before, 'invalid origins preserved');
$_GET['gathering_bell_status'] = 'invalid';
$pages['invalidIntegration'] = integrationScreen();
check(str_contains($pages['invalidIntegration'], 'role="alert"'), 'error announced');
check(!str_contains($pages['invalidIntegration'], 'example.org/path'), 'no invalid input echoed');
$allowed = false;
check(screen('shortcodes_page')==='' && integrationScreen()==='', 'permissions');
$allowed = true;
if (($argv[1] ?? '')==='html') {
    $_GET = [];
    $fixture_translations = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
    normal(10);
    $pages['translatedSettings'] = screen('settings_page');
    $pages['translatedGenerator'] = screen('shortcodes_page');
    $pages['translatedIntegration'] = integrationScreen();
    $pages['translatedOverview'] = screen('admin');
    ob_start();
    Display::page();
    $pages['translatedAppearance'] = ob_get_clean();
    $_GET['gathering_bell_display_status'] = 'invalid';
    ob_start();
    Display::page();
    $pages['invalidAppearance'] = ob_get_clean();
    echo json_encode($pages, JSON_THROW_ON_ERROR);
} else {
    echo "PASS MC8.5 $checks checks\n";
}
