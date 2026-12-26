<?php
use TheGatheringBell\Core;
use TheGatheringBell\Publication;

require __DIR__.'/mc7.php';

function renderedRevision(): string {
    ob_start();
    Core::settings_page();
    $html = ob_get_clean();
    preg_match_all('/name="revision" value="([a-f0-9]{32})"/', $html, $matches);
    if (!$matches[1] || count(array_unique($matches[1])) !== 1) {
        throw new RuntimeException('Expected one revision across all settings forms');
    }
    return $matches[1][0];
}

function sourceFields(string $key, string $name, string $color): array {
    return ['source'=>$key, 'name'=>$name, 'google_id'=>'source0@example.org',
        'color'=>$color, 'active'=>'1', 'publish'=>'1', 'federate'=>'1'];
}

$checks = 0;
[$a,$b,$c] = calendars(3);
$responses = [page([$event]),page([]),page([])];
Core::sync();
$revision = renderedRevision();
$prior = authority();
Core::sync('cron');
check(authority()['revision'] !== $prior['revision'] && count($calls) === 3, 'idle cron changes lease only');
$add = ['name'=>'Fourth','google_id'=>'fourth@example.org','color'=>'#112233','active'=>'1','publish'=>'1'];
$added = postCatalog('save',$add,$revision);
$revision = renderedRevision();
$prior = authority();
$responses = [page([array_replace($event,['summary'=>'Updated'])]),page([]),page([]),page([])];
Core::sync('manual');
$updated = authority()['sources'][$a]['snapshot'];
check($updated !== $prior['sources'][$a]['snapshot'], 'operational refresh changes events');
$colored = postCatalog('save',sourceFields($a,'Source 0','#445566'),$revision);
check($added === 'saved' && count(settings()['catalog']['sources']) === 4, 'UAT-001 one submission: '.$added);
check($colored === 'saved' && settings()['catalog']['sources'][$a]['color'] === '#445566', 'UAT-002 one submission: '.$colored);
check(authority()['sources'][$a]['snapshot'] === $updated, 'newest snapshot retained');
check(settings()['catalog']['default'] === $a && settings()['catalog']['sources'][$a]['federate'], 'identity and consent');

$revision = renderedRevision();
$prior = authority();
$responses = [page([$event]),page([$event]),page([]),page([])];
Core::sync('manual');
check(postCatalog('save',sourceFields($a,'Renamed','#445566'),$revision) === 'saved', 'rename after refresh');
check(settings()['catalog']['sources'][$a]['name'] === 'Renamed', 'name saved');
check(postCatalog('save',sourceFields($a,'Concurrent','#889900'),$revision) === 'stale', 'second editor rejected');
check(settings()['catalog']['sources'][$a]['name'] === 'Renamed', 'winner remains');
check(postCatalog('clear',['source'=>$a],$prior['revision']) === 'stale', 'diagnostics still use operational revision');
$nextRevision = renderedRevision();
check(postCatalog('save',sourceFields($a,'Source 0','#445566'),$nextRevision) === 'saved', 'restore earlier settings');
check(postCatalog('save',sourceFields($a,'Concurrent','#889900'),$revision) === 'stale', 'old revision cannot return');

// An incompatible change cannot acquire a lease during provider I/O.
$revision = renderedRevision();
$during_fetch = function() use ($revision,$a) {
    $changed = sourceFields($a,'Replacement','#445566');
    $changed['google_id'] = 'replacement@example.org';
    check(postCatalog('save',$changed,$revision) === 'stale', 'active worker blocks replacement');
    check(postCatalog('remove',['source'=>$a,'confirm'=>'1'],$revision) === 'stale', 'active worker blocks removal');
};
$responses = [response([],403)];
postCatalog('sync',['source'=>$a]);
check(!authority()['sources'][$a]['snapshot'] && authority()['sources'][$b]['snapshot'], 'individual revocation');
check(postCatalog('save',sourceFields($a,'Source 0','#AA0000'),$revision) === 'saved', 'edit after individual revocation');
check(!authority()['sources'][$a]['snapshot'] && !Core::peek_public_cache(), 'no resurrection');
$revision = renderedRevision();
$oauth = response([],400);
$responses = [response([],401)];
Core::sync('manual');
unset($oauth);
check(!authority()['token'] && !authority()['sources'][$b]['snapshot'], 'shared denial');
check(postCatalog('save',sourceFields($a,'Source 0','#00AA00'),$revision) === 'saved', 'edit after shared denial');
check(!authority()['token'] && !array_filter(array_column(authority()['sources'],'snapshot')), 'shared denial survives edit');

// A worker whose lease has expired cannot overwrite a later editorial change.
[$a,$b] = calendars(2);
Core::sync();
$revision = renderedRevision();
$worker = Publication::read();
$data = $worker['data'];
$data['until'] = time()-1;
$worker = Publication::replace($worker,$data);
check(postCatalog('remove',['source'=>$a,'confirm'=>'1'],$revision) === 'saved', 'remove after expired lease');
check(!Publication::replace($worker,$data) && !isset(authority()['sources'][$a]), 'obsolete worker fenced');
check(settings()['catalog']['default'] === null && !Core::peek_public_cache(), 'no fallback after removal');

// Upgrade an existing authority without the new field and preserve its first rendered revision.
[$a,$b] = calendars(2);
$row = Publication::read();
$data = $row['data'];
unset($data['editorial_revision']);
Publication::replace($row,$data);
$revision = renderedRevision();
Core::sync();
check(postCatalog('save',sourceFields($a,'Updated','#334455'),$revision) === 'saved', 'legacy authority');
$revision = renderedRevision();
check(Publication::stop() !== false && Publication::start(true), 'lifecycle');
Core::sync();
check(postCatalog('save',sourceFields($a,'Old form','#AA0000'),$revision) === 'stale', 'reactivation fences forms');
check(settings()['catalog']['sources'][$a]['name'] === 'Updated', 'configuration preserved');
// A settings write cannot commit an obsolete authority after a concurrent stop.
[$a,$b] = calendars(2);
Core::sync();
$revision = renderedRevision();
$wpdb->fail = static function($key) {
    if ($key === Core::SETTINGS) Publication::stop();
    return false;
};
check(postCatalog('save',sourceFields($a,'Stopped','#123456'),$revision) === 'save_error', 'stop during settings write');
check(!authority()['active'] && !Core::peek_public_cache(), 'stopped authority survives late confirmation');
echo "PASS UAT $checks checks\n";
