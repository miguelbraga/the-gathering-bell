<?php
use TheGatheringBell\Core;
use TheGatheringBell\Publication;
use TheGatheringBell\RestApi;
require __DIR__.'/mc6.php';
$checks=0;
[$a,$b]=calendars(2);
postCatalog('select',['source'=>'aggregate']);
foreach ([$a=>'source0',$b=>'source1'] as $key=>$name) {
    postCatalog('save',['source'=>$key,'name'=>'Group','google_id'=>$name.'@example.org',
        'color'=>'#0044FF','active'=>'1','publish'=>'1','federate'=>'1']);
}
$responses=[page([$event]),page([$event])];
Core::sync();
$result=RestApi::upcoming(new Request(['limit'=>1]));
check(isset($result->headers['X-TGB-Truncated']) && !isset($result->headers['X-TGB-Coverage']), 'limit only');
$result=RestApi::upcoming(new Request(['limit'=>2]));
check(!isset($result->headers['X-TGB-Truncated']), 'exact limit');
$range=['start'=>'2030-01-01','end'=>'2030-01-10'];
$export=RestApi::export(new Request($range));
check(!$export->data['truncated'] && $export->data['coverage']==='complete','complete export');
// Exercise the presentation boundary with a historical oversized aggregate.
$row=Publication::read();
$data=$row['data'];
$sample=$data['sources'][$a]['snapshot']['events'][0];
$events=[];
for($i=0;$i<5000;$i++) {
    $sample['public_id']=hash('sha256','event'.$i);
    $events[]=$sample;
}
$data['sources'][$a]['snapshot']['events']=$events;
Publication::replace($row,$data);
$export=RestApi::export(new Request($range));
check(count($export->data['events'])===5000 && $export->data['truncated'] &&
    $export->data['coverage']==='partial' && $export->headers['X-TGB-Truncated']==='1','truncated export');
check(!isset($export->headers['X-TGB-Coverage']),'separate cache and result limits');
[$a,$b]=calendars(2);
$big=page([array_replace($event,['summary'=>str_repeat('x',2200000)])]);
for($i=0;$i<3;$i++) {
    $responses=[$big,page([$event])];
    Core::sync('manual');
    check(!authority()['sources'][$a]['snapshot'] && authority()['sources'][$b]['state']['ok'],'repeat pressure');
}
check(count($calls)===6,'bounded requests');
echo "PASS MC7 $checks checks\n";
