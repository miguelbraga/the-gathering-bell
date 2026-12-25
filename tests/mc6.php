<?php
use TheGatheringBell\Core;
use TheGatheringBell\Selection;
use TheGatheringBell\Publication;
use TheGatheringBell\RestApi;

require __DIR__.'/mc5.php';
$checks=0;
[$a,$b,$c]=calendars(3);
(new ReflectionClass(Core::class))->getProperty('front_attempted')->setValue(null,false);
check(Selection::parse([])===null,'absent');
check(Selection::parse(['fontes'=>" $a,".strtoupper($a)])===[$a],'canonical');
foreach (['',null,[],false,'abc',"$a,",str_repeat("$a,",50).$a] as $input) {
    try { Selection::parse(['sources'=>$input]); throw new RuntimeException('invalid selector'); }
    catch (InvalidArgumentException $e) { check($e->getCode()===400,'malformed'); }
}
check(!Core::public_cache([$b]) && !$calls,'no widening');
postCatalog('select',['source'=>'aggregate']);
check(!Core::public_cache([$a,str_repeat('f',32)]) && !$calls,'mixed rejected');
$responses=[page([$event])];
check(count(Core::public_cache([$b])['events'])===1 && count($calls)===1 && str_contains($calls[0],'source1%40'),'filtered fetch');
check(!Core::peek_public_cache([$a]) && Core::peek_public_cache([$a,$b])['partial'],'selection coverage');
check(!Core::peek_public_cache([$b])['partial'],'selected only');
postCatalog('select',['source'=>$a]);
check(!Core::peek_public_cache([$b]) && count($calls)===1,'scope reduced');
echo "PASS MC6.1 $checks checks\n";

class WP_Error {
    function __construct(public $code,public $message,public $data) {}
}
class Request {
    function __construct(public $params) {}
    function get_params() { return $this->params; }
    function get_param($key) { return $this->params[$key] ?? null; }
}
function rest_url($path) { return home_url('/wp-json/'.$path); }
function esc_attr__($s,$domain='') { return esc_attr($s); }
function determine_locale() { return 'en_US'; }
function register_rest_route($namespace,$path,$args) { $GLOBALS['routes'][$namespace.$path]=$args; }
$checks=0;
[$a,$b,$c]=calendars(3);
postCatalog('select',['source'=>'aggregate']);
$responses=[page([$event]),page([$event]),page([])];
Core::sync();
$html=Core::shortcode(['fontes'=>$b,'loading'=>'server'],null,'gathering_bell_agenda');
check(str_contains($html,'Source 1') && !str_contains($html,'Source 0'),'server label');
$dynamic=Core::shortcode(['sources'=>$a],null,'gathering_bell_upcoming');
check(substr_count($dynamic,'sources='.$a)===4 && !str_contains($dynamic,$b),'three URLs and fallback');
check(!str_contains(Core::shortcode(['sources'=>''],null,'gathering_bell_agenda'),'gathering-bell-live-data'),'empty shortcode');
check(!str_contains(TheGatheringBell\Display::shortcode(['sources'=>'malformed']),'calendar-data'),'invalid calendar');
check(!str_contains(TheGatheringBell\CatalogAdmin::generator(),'example.org'),'generator opacity');
echo "PASS MC6.2 $checks checks\n";
$checks=0;
$count=count($calls);
foreach (['upcoming','events','info'] as $route) {
    foreach ([['sources'=>''],['sources'=>[]],['sources'=>$a,'fontes'=>$a]] as $params) {
        check(RestApi::$route(new Request($params))->data['status']===400,'400');
    }
    check(RestApi::$route(new Request(['sources'=>str_repeat('f',32)]))->data['status']===404,'404');
}
check(count($calls)===$count,'no calls');
$info=RestApi::info(new Request(['sources'=>$b]));
check(count($info->data['sources'])===1 && $info->data['sources'][0]['id']===$b && count($calls)===$count,'info read only');
$legacy=RestApi::upcoming(new Request([]));
check(!isset($legacy->data[0]['extendedProps']['source']),'v1 format');
$filtered=RestApi::upcoming(new Request(['sources'=>$b]));
check(count($filtered->data)===1 && $filtered->data[0]['extendedProps']['source']['id']===$b,'filtered source');
check(!str_contains(json_encode($filtered->data),'example.org'),'no private identifiers');
echo "PASS MC6.3 $checks checks\n";
$checks=0;
RestApi::exportRoute();
check(isset($routes['the-gathering-bell/federation/v1/events']),'export registered');
$range=['start'=>'2030-01-01','end'=>'2030-01-10'];
check(RestApi::export(new Request($range))->data['status']===404,'opt in');
foreach ([$a=>'source0',$b=>'source1'] as $key=>$name) {
    check(postCatalog('save',['source'=>$key,'name'=>'Group','google_id'=>$name.'@example.org',
        'color'=>'#0044FF','active'=>'1','publish'=>'1','federate'=>'1'])==='saved','authorize');
}
$export=RestApi::export(new Request($range));
check(count($export->data['sources'])===2 && count($export->data['events'])===2 && $export->data['coverage']==='complete','export');
check(!str_contains(json_encode($export->data),'example.org') && !str_contains(json_encode($export->data),'private'),'projection');
check(RestApi::export(new Request($range+['sources'=>$c]))->data['status']===404,'outside export');
postCatalog('clear',['source'=>$a]);
$export=RestApi::export(new Request($range));
check($export->data['coverage']==='partial' && $export->headers['X-TGB-Coverage']==='partial','partial export');
check(RestApi::export(new Request($range+['sources'=>$a]))->data['status']===503,'unavailable');
postCatalog('select',['source'=>$b]);
check(RestApi::export(new Request($range+['sources'=>$a]))->data['status']===404,'outside public scope');
check(count($calls)===$count,'read only export');
echo "PASS MC6.4 $checks checks\n";

$checks=0;
postCatalog('select',['source'=>'aggregate']);
$row=Publication::read();
$data=$row['data'];
$data['sources'][$b]['snapshot']['at']=time()-1800;
Publication::replace($row,$data);
check(!Core::peek_public_cache([$b]) && RestApi::export(new Request($range))->data['status']===503,'expired');
$responses=[page([])];
check(postCatalog('sync',['source'=>$b])==='attempt','refresh');
$empty=RestApi::export(new Request($range+['sources'=>$b]));
check($empty->data['events']===[] && $empty->data['coverage']==='complete','empty success');
postCatalog('remove',['source'=>$a,'confirm'=>'1']);
check(RestApi::info(new Request(['sources'=>$a]))->data['status']===404,'removed');
postCatalog('save',['source'=>$b,'google_id'=>'source1@example.org','name'=>'Hidden','color'=>'#334455','active'=>'1']);
check(RestApi::info(new Request(['sources'=>$b]))->data['status']===404,'unpublished');
check(RestApi::export(new Request($range))->data['status']===404,'no export');
check(!str_contains(TheGatheringBell\CatalogAdmin::generator(),'Hidden'),'hidden from generator');
check(!Core::peek_public_cache([$b]),'denied');
echo "PASS MC6.5 $checks checks\n";
