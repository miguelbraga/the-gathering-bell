<?php
// This is an isolated regression harness, not a WordPress integration test.
error_reporting(E_ALL);
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) return false;
    throw new ErrorException($message, 0, $severity, $file, $line);
});
$credentialCase = in_array('--wpr004-case', $argv, true) ? json_decode($argv[2], true, 512, JSON_THROW_ON_ERROR) : null;
$invalidConstant = in_array('--wpr001-invalid-constant', $argv, true);
$fallback = in_array('--wpr001-fallback', $argv, true) || in_array('--wpr001-fallback-control', $argv, true);
define('GATHERING_BELL_GOOGLE_CALENDAR_ID', $invalidConstant ? false : 'Default@example.org');
if ($credentialCase === null) {
    $testKey = tempnam(sys_get_temp_dir(), 'tgb-test-');
    if ($testKey === false || !mkdir($testKey.'-web') || !mkdir($testKey.'-web/wp')) {
        throw new RuntimeException('Cannot create temporary fixtures');
    }
    define('ABSPATH', $testKey.'-web/wp/');
    define('GATHERING_BELL_PUBLIC_ROOT', $testKey.'-web');
    unset($_SERVER['DOCUMENT_ROOT']);
    if (!$invalidConstant) define('GATHERING_BELL_GOOGLE_CREDENTIALS', $testKey);
    define('PAROQUIA_GOOGLE_CREDENTIALS', $testKey);
    register_shutdown_function(static function () use ($testKey) {
        if (is_file($testKey)) unlink($testKey);
        rmdir($testKey.'-web/wp');
        rmdir($testKey.'-web');
    });
} else {
    if (isset($credentialCase['open_basedir']) && ini_set('open_basedir', $credentialCase['open_basedir']) === false) {
        throw new RuntimeException('Cannot enable isolated open_basedir fixture');
    }
    define('ABSPATH', $credentialCase['abspath']);
    foreach (['key'=>'GATHERING_BELL_GOOGLE_CREDENTIALS','root'=>'GATHERING_BELL_PUBLIC_ROOT'] as $name=>$constant) {
        if (array_key_exists($name, $credentialCase)) define($constant, $credentialCase[$name]);
    }
    unset($_SERVER['DOCUMENT_ROOT']);
    if (array_key_exists('document', $credentialCase)) {
        $doc = $credentialCase['document'];
        $_SERVER['DOCUMENT_ROOT'] = is_string($doc) ? addslashes($doc) : $doc;
    }
}
$store=['active_plugins'=>['agenda-paroquial/agenda-paroquial.php'],'gathering_bell_legacy_migration'=>true];
$transients=[]; $scheduled=[]; $count=0; $nonce_ok=true; $cap=true; $remote=[];
function add_action($name,$callback,...$a){$GLOBALS['actions'][$name][]=$callback;} function add_filter(...$a){} function add_shortcode($name,$callback){$GLOBALS['shortcodes'][$name]=$callback;} function register_activation_hook(...$a){} function register_deactivation_hook(...$a){} function is_multisite(){return false;}
function register_rest_route($namespace,$route,$args){$GLOBALS['routes'][$namespace.$route]=$args;}
function get_option($k,$d=false){global $store; return array_key_exists($k,$store)?$store[$k]:$d;} function update_option($k,$v,$a=null){global $store;$GLOBALS['writes'][]=['update',$k];if(!empty($GLOBALS['fail_option_write'][$k]))return false;if(!empty($GLOBALS['fail_publication_write'])&&$k==='gathering_bell_poc_cache')return false;if(array_key_exists($k,$store)&&$store[$k]===$v)return false;$store[$k]=$v;return true;} function add_option($k,$v,...$a){global $store;$GLOBALS['writes'][]=['add',$k];if(array_key_exists($k,$store))return false;$store[$k]=$v;return true;} function delete_option($k){global $store;$GLOBALS['writes'][]=['delete',$k];if(!empty($GLOBALS['fail_option_delete'][$k]))return false;unset($store[$k]);return true;}
function get_transient($k){global $transients;return $transients[$k]??false;} function set_transient($k,$v,$t){global $transients;$GLOBALS['writes'][]=['set_transient',$k];$transients[$k]=$v;return true;} function delete_transient($k){global $transients;$GLOBALS['writes'][]=['delete_transient',$k];if(!empty($GLOBALS['fail_transient_delete'][$k]))return false;unset($transients[$k]);return true;}
function wp_cache_delete(...$a){} function wp_timezone(){return new DateTimeZone('Europe/Lisbon');} function wp_date($f,$t,$z){return (new DateTimeImmutable('@'.$t))->setTimezone($z)->format($f);} function wp_json_encode($v,$flags=0){return json_encode($v,$flags);} function wp_salt($a){return 'test-salt';}
function __($s,$d=''){return $s;} function _n($s,$p,$n,$d=''){return $n===1?$s:$p;} function esc_html($s){return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');} function esc_html__($s,$d=''){return esc_html($s);} function esc_attr($s){return esc_html($s);} function esc_attr__($s,$d=''){return esc_attr($s);} function sanitize_text_field($s){return trim(strip_tags((string)$s));} function sanitize_key($s){return preg_replace('/[^a-z0-9_\-]/','',strtolower($s));} function wp_unslash($s){return is_array($s)?array_map('wp_unslash',$s):(is_string($s)?stripslashes($s):$s);} function wp_normalize_path($p){return str_replace('\\','/',$p);} function is_email($s){return filter_var($s,FILTER_VALIDATE_EMAIL);}
function wp_parse_url($u){return parse_url($u);} function home_url($p=''){return 'https://test.invalid'.$p;} function site_url($p=''){return home_url($p);} function rest_url($p=''){return home_url('/wp-json/'.$p);} function current_user_can($x){global $cap;return $cap && $x==='manage_options';} function wp_die($s,...$a){throw new RuntimeException('DENIED: '.$s,$a[1]['response']??500);} function check_admin_referer($a){global $nonce_ok;if(!$nonce_ok || (!empty($GLOBALS['check_action_nonce']) && ($_REQUEST['_wpnonce']??null)!=='fixture-'.$a))throw new RuntimeException('BAD NONCE',403);return true;}
function wp_clear_scheduled_hook($h,...$a){global $scheduled;unset($scheduled[$h]);return 1;} function wp_next_scheduled($h){global $scheduled;return $scheduled[$h]??false;}
function wp_get_scheduled_event($h){return $GLOBALS['scheduled'][$h]??false;} function wp_schedule_event($time,$s,$h,...$a){$GLOBALS['scheduled'][$h]=(object)['timestamp'=>$time,'schedule'=>$s,'interval'=>\TheGatheringBell\Core::settings()['interval']*60];return true;}
function admin_url($p){return home_url('/wp-admin/'.$p);} function add_query_arg($args,$url){return $url.'?'.http_build_query($args);} function wp_safe_redirect($url){throw new RuntimeException($url);}
function wp_nonce_field($nonce){} function submit_button($label,$type=null){}
if (!in_array('--privacy-api-missing',$argv,true)) {
    function wp_add_privacy_policy_content($plugin,$text){$GLOBALS['privacy'][]=[$plugin,$text];}
}
function load_plugin_textdomain(...$a){} function plugin_basename($file){return basename($file);}
function shortcode_atts($defaults,$atts,$tag=''){return array_replace($defaults,array_intersect_key($atts,$defaults));}
function determine_locale(){return 'en_US';} function get_locale(){return determine_locale();} function switch_to_locale($x){} function status_header($code){$GLOBALS['status_code']=$code;} function esc_url($url){return esc_attr($url);} function plugins_url($p,$f){return home_url('/plugins/'.$p);} function wp_enqueue_style(...$a){} function wp_print_styles(...$a){} function wp_enqueue_script(...$a){} function wp_set_script_translations(...$a){}
function is_wp_error($v){return $v instanceof WP_Error;} function wp_remote_retrieve_response_code($v){return $v['code'];} function wp_remote_retrieve_body($v){return $v['body'];} function wp_remote_get($u,$a){$GLOBALS['http_calls'][]=['GET',$u,$a];if (isset($GLOBALS['during_fetch'])) { $step=$GLOBALS['during_fetch']; unset($GLOBALS['during_fetch']); $step(); }return array_shift($GLOBALS['remote']);} function wp_remote_post($u,$a){$GLOBALS['http_calls'][]=['POST',$u,$a];return array_shift($GLOBALS['remote']);}
class WP_Error{function __construct(public $code='',public $message='',public $data=[]){} }
class Resp {public $headers=[];function __construct(public $data){}function header($k,$v){$this->headers[$k]=$v;}}
function rest_ensure_response($d){return new Resp($d);}
class Req{function __construct(public $p,public $route=''){} function get_param($k){return $this->p[$k]??null;} function get_route(){return $this->route;}}
function maybe_unserialize($value){return is_string($value)&&str_starts_with($value,'a:')?unserialize($value):$value;}
class DB {
    public $options='wp_options';
    public $last_error='';
    function prepare($sql,...$params){return [$sql,$params];}
    function get_var($query){
        [,[$key]]=$query;
        if (!array_key_exists($key,$GLOBALS['store'])) return null;
        $value=$GLOBALS['store'][$key];
        return is_string($value)?$value:serialize($value);
    }
    function query($query){
        [$sql,$params]=$query;
        if (str_starts_with($sql,'INSERT')) return add_option($params[0],$params[1])?1:0;
        if (str_starts_with($sql,'UPDATE')) {
            [$next,$key,$old]=$params;
            if (($GLOBALS['store'][$key]??null)!==$old) return 0;
            $prior=json_decode($old,true);
            $after=json_decode($next,true);
            if ($prior['until']>0 && $after['snapshot']!==$prior['snapshot']) {
                $GLOBALS['publication_attempts']=($GLOBALS['publication_attempts']??0)+1;
                if (!empty($GLOBALS['fail_publication_write'])) return false;
                if (!empty($GLOBALS['fail_publication_once'])) {
                    --$GLOBALS['fail_publication_once'];
                    if (isset($GLOBALS['after_revocation_failure'])) {
                        $step=$GLOBALS['after_revocation_failure'];
                        unset($GLOBALS['after_revocation_failure']);
                        $step();
                    }
                    return false;
                }
            }
            $GLOBALS['writes'][]=['compare',$key,$after['snapshot']];
            return update_option($key,$next)?1:0;
        }
        if (str_starts_with($sql,'DELETE') && ($GLOBALS['store'][$params[0]]??null)===$params[1]) return delete_option($params[0])?1:0;
        return 0;
    }
}
$wpdb=new DB;
require dirname(__DIR__).'/the-gathering-bell/the-gathering-bell.php';
use TheGatheringBell\Publication;use TheGatheringBell\Core;use TheGatheringBell\RestApi;use TheGatheringBell\Freshness;use TheGatheringBell\Integration;use TheGatheringBell\Display;
function check($b,$s){global $count;if(!$b){fwrite(STDERR,"FAIL $s\n");exit(1);}++$count;echo "PASS $s\n";}
$ref=new ReflectionClass(Core::class);
if (in_array('--privacy-api-missing',$argv,true)) {
    $before=$store;
    Core::privacy_policy();
    check($store===$before && empty($privacy) && empty($http_calls),'privacy hook tolerates unavailable WordPress API');
    echo "TOTAL $count\n";
    exit;
}

function reload_fixture_settings(){ (new ReflectionClass(Core::class))->getMethod('reload_settings')->invoke(null); }
function publication_data(){return Publication::read()['data']??[];}
function seed_publication(array $patch=[]){
    $data=publication_data()+['active'=>true,'until'=>0,'snapshot'=>[],'state'=>[],'token'=>null];
    $GLOBALS['store'][Publication::OPTION]=json_encode(array_replace($data,$patch,['revision'=>bin2hex(random_bytes(16))]));
    (new ReflectionClass(Core::class))->getProperty('publication_denied')->setValue(null,false);
}
function stored_snapshot(){return publication_data()['snapshot']??[];}
function seed_snapshot($snapshot){seed_publication(['snapshot'=>$snapshot]);}
if ($credentialCase !== null) {
    $store[Core::SETTINGS]=['id'=>'fixtures@example.org','on_demand'=>0];
    $digest=$ref->getMethod('fingerprint')->invoke(null);
    seed_snapshot(['schema'=>2,'calendar'=>$digest,'at'=>time(),'events'=>[]]);
    seed_publication(['token'=>['identity'=>hash('sha256',"fake@example.com\nfake-test-key\n".Core::SCOPE),'token'=>'dummy-token','expires'=>time()+3600]]);
    $remote=[['code'=>200,'body'=>'{"kind":"calendar#events","accessRole":"reader","items":[]}']];
    if (isset($credentialCase['replace_link'])) {
        [$link,$file]=$credentialCase['replace_link'];
        check(realpath($link)!==false,'warm realpath cache for fixture link');
        check(unlink($link) && symlink($file,$link),'replace fixture link');
    }
    if (isset($credentialCase['replace_junction'])) {
        [$link,$alternate,$old]=$credentialCase['replace_junction'];
        check(realpath($link)!==false,'warm realpath cache for fixture junction');
        check(rename($link,$old) && rename($alternate,$link),'replace fixture junction');
    }
    if (array_key_exists('http_roots', $credentialCase)) {
        $verified = true;
        try {
            $ref->getMethod('public_roots')->invoke(null,false);
        } catch (TheGatheringBell\SyncError $e) {
            $verified = false;
            check($e->getCode()===403,'root verification has configuration error status');
        }
        check($verified===$credentialCase['http_roots'],'HTTP root policy');
        echo "TOTAL $count\n";
        exit;
    }
    $before=[$store,$transients,$http_calls??[],$writes??[]];
    $response=RestApi::info(new Req([]));
    check($before===[$store,$transients,$http_calls??[],$writes??[]],'info remains read-only');
    $public=json_encode($response);
    check(is_string($public) && !str_contains($public,'fake@example.com') && !str_contains($public,'fake-test-key') &&
        !str_contains($public,'dummy-token') && !str_contains($public,'WPR004-PRIVATE'),'info omits credential data and private paths');
    Core::sync('manual');
    $result=(publication_data()['state']??[]);
    check(($result['ok']??null)===$credentialCase['accept'],'sync result matches credential policy: '.($result['message']??'no result'));
    if (!$credentialCase['accept']) {
        check(empty($http_calls) && (publication_data()['token']??false)===false && stored_snapshot()===[],'rejection blocks provider calls and invalidates snapshot and token');
        check(($result['message']??null)===$credentialCase['message'],'fixed diagnostic confirms rejection before JSON decoding');
    } else {
        check(count($http_calls??[])===1 && $http_calls[0][0]==='GET','private readable fixture reaches only the mocked Calendar API');
    }
    echo "TOTAL $count\n";
    exit;
}
if ($invalidConstant) {
    check(Core::settings()['id']===null && Core::public_cache()===[],'non-string constant stays invalid');
    check(Core::activate() && !array_key_exists('id',get_option(Core::SETTINGS)) && Core::settings()['id']===null,'installation does not persist the invalid constant');
    check(Core::credential_path()==='','old credential constant is ignored even when the own constant is absent');
    echo "TOTAL $count\n";
    exit;
}
if ($fallback) {
    $valid = in_array('--wpr001-fallback-control', $argv, true);
    $store[Core::SETTINGS]=['id'=>$valid ? 'Default@example.org' : 'fixture@invalid','on_demand'=>0];
    seed_snapshot(['schema'=>2,'calendar'=>hash('sha256','Default@example.org'),'at'=>time(),'events'=>[
        ['public_id'=>str_repeat('a',64),'title'=>'stale fixture event','start'=>time()+60,'end'=>time()+120,'all_day'=>false,'location'=>'Fixture'],
    ]]);
    seed_publication(['state'=>['message'=>'WPR006-PRIVATE-DIAGNOSTIC'],
                      'token'=>['token'=>'WPR006-PRIVATE-TOKEN'],'extra'=>'WPR006-PRIVATE-EXTRA']);
    $before = $store;
    ob_start();
    register_shutdown_function(static function () use ($valid, $before) {
        $html = ob_get_clean();
        $expectedStatus = $valid ? 200 : 503;
        if (($GLOBALS['status_code']??200)!==$expectedStatus || $GLOBALS['store']!==$before ||
            !empty($GLOBALS['http_calls']) || !empty($GLOBALS['writes']) ||
            str_contains($html,'stale fixture event')!==$valid ||
            str_contains($html,'WPR006-PRIVATE-') ||
            str_contains($html,'Calendar temporarily unavailable.')===$valid) {
            fwrite(STDERR,"FAIL HTML fallback status, content or side effects\n");
            exit(1);
        }
        echo $html;
    });
    Integration::plain_page();
}
// Keep response header checks possible after earlier assertions have printed.
ob_start();
$settings=['name'=>'TGB','id'=>'test@example.com','interval'=>5,'max_age'=>30,'months'=>12,'on_demand'=>0,'limit'=>5,'timezone'=>'Europe/Lisbon'];update_option(Core::SETTINGS,$settings);
$fingerprint=$ref->getMethod('fingerprint')->invoke(null);$now=time();$tz=Core::display_timezone();
$eventDay=(new DateTimeImmutable('today', $tz))->modify('+14 days');
$day1=$eventDay->format('Y-m-d'); $day2=$eventDay->modify('+1 day')->format('Y-m-d'); $day3=$eventDay->modify('+2 days')->format('Y-m-d');
$event=['id'=>'google-id','summary'=>'<b>Mass</b>','status'=>'confirmed','start'=>['dateTime'=>$day1.'T11:00:00+00:00'],'end'=>['dateTime'=>$day1.'T12:00:00+00:00'],'location'=>'Church'];
$row=Core::normalize($event);check($row['title']==='Mass','sanitize title');check(strlen($row['public_id'])===64&&!str_contains($row['public_id'],'google-id'),'opaque public identifier');check(Core::normalize(array_replace($event,['summary'=>'Changed']))['public_id']===$row['public_id'],'stable ID');
foreach(['private','confidential','unexpected',null] as $v)check(Core::normalize(array_replace($event,['visibility'=>$v]))===null,'reject visibility '.var_export($v,true));
foreach(['cancelled','tentative',null] as $v)check(Core::normalize(array_replace($event,['status'=>$v]))===null,'reject status '.var_export($v,true));
check(Core::normalize(array_replace($event,['eventType'=>null]))===null,'reject malformed event type');check(Core::normalize(array_replace($event,['start'=>'invalid']))===null,'reject malformed start object');check(Core::normalize(array_replace($event,['start'=>['date'=>'2027-02-30'],'end'=>['date'=>'2027-03-03']]))===null,'reject invalid all-day date');check(Core::normalize(array_replace($event,['start'=>['dateTime'=>'2027-02-30T12:00:00+00:00'],'end'=>['dateTime'=>'2027-03-03T12:00:00+00:00']]))===null,'reject invalid timed date');
check(RestApi::range('2027-02-30','2027-03-04',$tz)===null,'REST invalid date');check(RestApi::range('2027-01-01','2027-04-05',$tz)===null,'REST excessive range');check(RestApi::range('2027-01-01','2027-04-04',$tz)!==null,'REST 93 days');check(RestApi::list_args('500','366')===['limit'=>500,'days'=>366],'REST valid bounds');foreach([['501','7'],['5','367'],[['5'],'7'],['-1','1'],['1','1.0']] as $a)check(RestApi::list_args(...$a)===null,'REST invalid args '.json_encode($a));
$snap=['schema'=>2,'calendar'=>$fingerprint,'at'=>$now-10,'events'=>[$row]];seed_snapshot($snap);check(Core::public_cache()===$snap,'valid cache');foreach([$now-1800,$now+60,'not a date'] as $at){seed_snapshot(array_replace($snap,['at'=>$at]));check(Core::public_cache()===[],'reject invalid/expired cache '.var_export($at,true));}seed_snapshot($snap);
foreach ($shortcodes as $tag=>$callback) {
    $english=$callback(['loading'=>'server','limit'=>'5'],null,$tag);
    $portuguese=$callback(['carregamento'=>'servidor','limite'=>'5'],null,$tag);
    check(str_contains($english,'Mass') && $english===$portuguese,'canonical server shortcode and bilingual attributes '.$tag);
    check(str_contains($callback(['loading'=>'dynamic'],null,$tag),'gathering-bell-live-status'),'canonical dynamic shortcode '.$tag);
}
$meta=Freshness::metadata($snap,$now);check($meta['age']===10&&$meta['state']==='fresh','fresh metadata');check(Freshness::metadata($snap,$now+1800)===null,'metadata expiry');$opts=Freshness::options(['atualizacao'=>'nao','estado'=>'nao'],Freshness::defaults());$html=Freshness::markup($opts,$meta);check(str_contains($html,'data-snapshot=')&&str_contains($html,' hidden>'),'hidden footer retains expiry metadata');
$rows=RestApi::rows($snap,0,PHP_INT_MAX,0,$tz,1);check(count($rows)===1&&$rows[0]['title']==='Mass'&&!isset($rows[0]['visibility']),'REST minimization');$duplicate=$row;$duplicate['title']='duplicate';$later=$row;$later['public_id']=str_repeat('f',64);$later['start']+=100;$later['end']+=100;$bad=$row;$bad['public_id']='bad';$bad['start']-=100;$mixed=['events'=>[$later,$bad,$row,$duplicate]];check(count(RestApi::rows($mixed,0,PHP_INT_MAX,0,$tz,2))===2,'sort, deduplicate and skip invalid rows');check(RestApi::rows($mixed,0,PHP_INT_MAX,0,$tz,1)[0]['id']===$row['public_id'],'limit after filtering and sorting');
$r=RestApi::upcoming(new Req(['days'=>0,'limit'=>5]));check($r instanceof Resp&&isset($r->headers['X-TGB-Sync']),'REST response freshness header');check(array_keys($r->headers)===['X-TGB-Sync'],'snapshot emits no Agenda Paroquial header');$r=RestApi::events(new Req(['start'=>$day1,'end'=>$day2]));check($r instanceof Resp&&count($r->data)===1,'REST events response');$r=RestApi::events(new Req(['start'=>$day2,'end'=>$day3]));check($r instanceof Resp&&$r->data===[]&&isset($r->headers['X-TGB-Sync']),'empty result still has freshness');
check(Integration::validate(['mode'=>'dinamico','refresh'=>'5','origins'=>"https://example.com\nhttps://second.example.com"])['origins']==="https://example.com\nhttps://second.example.com",'valid CORS newline preserved');check(Integration::validate(['mode'=>'dinamico','refresh'=>'5','origins'=>'https://example.com/path'])===null,'reject CORS path');check(Core::validate_settings(array_replace($settings,['id'=>'primary']))===null,'reject primary calendar alias');check(Core::validate_settings(array_replace($settings,['max_age'=>'1']))===null,'reject cache shorter than interval');
$_SERVER['REQUEST_METHOD'] = 'POST';
foreach([Core::class,Display::class,Integration::class] as $class){$cap=false;try{$class::save();check(false,'capability check');}catch(RuntimeException $e){check(str_starts_with($e->getMessage(),'DENIED'),'deny unauthorized '.$class);}$cap=true;$nonce_ok=false;try{$class::save();check(false,'nonce check');}catch(RuntimeException $e){check($e->getMessage()==='BAD NONCE','deny invalid nonce '.$class);}$nonce_ok=true;}
// Exercise actual sync logic with mocked database and HTTP; reuse dummy token to avoid signing a real key.
$key=['type'=>'service_account','client_email'=>'fake@example.com','private_key'=>'fake-test-key'];file_put_contents(GATHERING_BELL_GOOGLE_CREDENTIALS,json_encode($key));
function token_seed($key){seed_publication(['token'=>['identity'=>hash('sha256',$key['client_email']."\n".$key['private_key']."\n".Core::SCOPE),'token'=>'dummy-token','expires'=>time()+3600]]);}
foreach([401,403,404] as $code){seed_snapshot($snap);token_seed($key);$remote=[['code'=>$code,'body'=>'{}']];Core::sync('manual');check(Core::public_cache()===[]&&(publication_data()['token']??false)===false,'HTTP '.$code.' clears cache and token');check(publication_data()['until']===0,'release lock after '.$code);}
seed_snapshot($snap);token_seed($key);$remote=[['code'=>200,'body'=>json_encode(['kind'=>'calendar#events','accessRole'=>'writer','items'=>[$event]])]];Core::sync('manual');check(Core::public_cache()===[]&&(publication_data()['token']??false)===false,'non-reader clears cache and token');
seed_snapshot($snap);token_seed($key);$remote=[['code'=>500,'body'=>'{}']];Core::sync('manual');check(Core::public_cache()===$snap,'transient 500 retains valid snapshot');
seed_snapshot($snap);token_seed($key);$remote=[['code'=>200,'body'=>json_encode(['kind'=>'calendar#events','accessRole'=>'reader','items'=>[$event,array_replace($event,['visibility'=>'private'])]])]];Core::sync('manual');check(count(Core::public_cache()['events'])===1,'valid sync replaces cache, excludes private');
// Bound the provider response and reject oversized cached snapshots.
seed_snapshot($snap);token_seed($key);$remote=[['code'=>200,'body'=>json_encode(['kind'=>'calendar#events','accessRole'=>'reader','items'=>array_fill(0,251,$event)])]];Core::sync('manual');check(Core::public_cache()===$snap,'oversized Google page does not replace valid snapshot');check(publication_data()['until']===0,'lock released after oversized page');
seed_snapshot(array_replace($snap,['events'=>array_fill(0,5001,$row)]));check(Core::public_cache()===[],'reject oversized cached snapshot');
seed_snapshot($snap);
function nocache_headers(){ $GLOBALS['no_cache_called']=true; }
Core::prevent_page_cache();check(defined('DONOTCACHEPAGE')&&DONOTCACHEPAGE===true,'cache plugin convention preserved');
// Contrast calculation against WCAG 4.5:1 for all 4096 colors on an RGB grid.
function luminance($hex){$v=[];foreach([1,3,5] as $i){$x=hexdec(substr($hex,$i,2))/255;$v[]=$x<=.04045?$x/12.92:pow(($x+.055)/1.055,2.4);}return .2126*$v[0]+.7152*$v[1]+.0722*$v[2];}
$worst=21;for($r=0;$r<=255;$r+=17)for($g=0;$g<=255;$g+=17)for($b=0;$b<=255;$b+=17){$hex=sprintf('#%02x%02x%02x',$r,$g,$b);$a=luminance($hex);$f=luminance(Display::text_color($hex));$worst=min($worst,(max($a,$f)+.05)/(min($a,$f)+.05));}check($worst>=4.5,'event foreground contrast calculation on 4096 colors, minimum '.round($worst,3));
seed_snapshot($snap); token_seed($key); $remote=[['code'=>200,'body'=>json_encode(['kind'=>'calendar#events','accessRole'=>'reader','items'=>[]])]]; $GLOBALS['fail_publication_write']=true; Core::sync('manual'); $GLOBALS['fail_publication_write']=false;
check(Core::public_cache()===$snap,'failed cache write preserves previous valid snapshot');check(stored_snapshot()===$snap,'failed cache write did not publish new data');check(publication_data()['until']===0,'lock released after failed cache write');
// A real successful write after failure must update both the snapshot and diagnostics.
$remote=[['code'=>200,'body'=>json_encode(['kind'=>'calendar#events','accessRole'=>'reader','items'=>[]])]];Core::sync('manual');check(Core::public_cache()['events']===[]&&(publication_data()['state']??[])['ok']===true,'successful recovery publishes empty snapshot');
// Deterministically make an identical snapshot; the mock emulates update_option returning false.
$identical=['schema'=>2,'at'=>time(),'calendar'=>$fingerprint,'events'=>[]];seed_snapshot($identical);$remote=[['code'=>200,'body'=>json_encode(['kind'=>'calendar#events','accessRole'=>'reader','items'=>[]])]];Core::sync('manual');check((publication_data()['state']??[])['ok']===true&&Core::public_cache()['events']===[],'unchanged or renewed snapshot accepted');
// WPR-001: run the same ID policy through the form, persisted data and public readers.
$label = str_repeat('a',63);
$domain = "$label.$label.$label.".str_repeat('b',61);
$longId = str_repeat('x',770).'@'.$domain;
foreach ([
    ['', ''], ['   ', ''], ['  c_Demo-1@group.calendar.google.com  ', 'c_Demo-1@group.calendar.google.com'],
    ['Agenda+Publicacao@EXAMPLE.org','Agenda+Publicacao@EXAMPLE.org'], ['a.b@xn--exmple-cua.org','a.b@xn--exmple-cua.org'],
    [$longId,$longId], [$longId.'c',null], [str_repeat('x',771).'@'.$domain,null],
    [str_repeat('a',64).'@'.$label.'.org',str_repeat('a',64).'@'.$label.'.org'],
    ['a@'.str_repeat('a',64).'.org',null], ['a@local',null], ['a@-example.org',null],
    ['a@example-.org',null], ['a@a..org',null], ['a..b@example.org',null], ['primary',null],
    ['a@@example.org',null], ['a b@example.org',null], ['<b>a</b>@example.org',null],
    ['a/b@example.org',null], ['a%2Fb@example.org',null], ['"a"@example.org',null], ['a\\b@example.org',null],
    ["\ta@example.org",null], ["a@example.org\n",null], ["a\0@example.org",null],
    ["a\x7f@example.org",null], ["a\u{0085}@example.org",null], ["a\xFF@example.org",null],
    [null,null], [true,null], [17,null], [['a@example.org'],null],
] as $i=>[$raw,$expectedId]) {
    check(Core::validate_calendar_id($raw)===$expectedId,'calendar ID matrix '.($i+1));
}
$missingId=$settings; unset($missingId['id']);
check(Core::validate_settings($missingId)===null && Core::validate_settings(array_replace($settings,['id'=>'']))['id']==='', 'missing POST ID differs from explicit disconnect');
unset($store[Core::SETTINGS]); reload_fixture_settings();
check(Core::settings()['id']==='Default@example.org','absent option uses default constant');
$store[Core::SETTINGS]=$missingId; reload_fixture_settings();
check(Core::settings()['id']==='Default@example.org','absent persisted field uses default constant');
foreach ([null,false,'broken',array_replace($settings,['id'=>null]),array_replace($settings,['id'=>'<bad>@example.org'])] as $i=>$stored) {
    $store[Core::SETTINGS]=$stored; reload_fixture_settings();
    check(Core::settings()['id']===null && $store[Core::SETTINGS]===$stored,'invalid persisted option is preserved and blocks fallback '.($i+1));
}
$store[Core::SETTINGS]=array_replace($settings,['id'=>'']); reload_fixture_settings();
check(Core::settings()['id']==='','saved empty ID takes precedence over constant');
unset($store[Core::SETTINGS]); reload_fixture_settings();
$foreign = ['apgc_settings'=>array_replace($settings,['id'=>'primary']), 'apgc_display_settings'=>['view'=>'dia'],
    'apgc_integration_settings'=>['mode'=>'servidor'], 'apgc_poc_cache'=>['event'=>'fixture']];
$store += $foreign;
$scheduled['apgc_poc_sync']=(object)['timestamp'=>time(),'schedule'=>'foreign','interval'=>300];
$foreignCron=$scheduled['apgc_poc_sync'];
check(array_keys($shortcodes)===['gathering_bell_agenda','gathering_bell_upcoming','gathering_bell_calendar'],'only canonical shortcodes register even with migrated marker and old plugin active');
check(isset($actions['admin_post_gathering_bell_public_list'],$actions['admin_post_nopriv_gathering_bell_public_list']) && !isset($actions['admin_post_apgc_public_list']) && !isset($actions['admin_post_nopriv_apgc_public_list']) && !isset($actions['admin_notices']),'only canonical fallback actions and no coactivation notice');
RestApi::routes();
check(array_keys($routes)===['the-gathering-bell/v1/events','the-gathering-bell/v1/upcoming','the-gathering-bell/v1/info'],'only canonical REST routes register');
$sentinel=static fn()=>'third party';
foreach (['proximos_eventos','agenda_paroquial','calendario_paroquial'] as $name) add_shortcode($name,$sentinel);
register_rest_route('agenda-paroquial/v1','/events',['callback'=>$sentinel]);
Core::boot(); Display::boot(); RestApi::routes();
check($shortcodes['proximos_eventos']===$sentinel && $shortcodes['agenda_paroquial']===$sentinel && $shortcodes['calendario_paroquial']===$sentinel,'keeps third-party shortcode callbacks');
check($routes['agenda-paroquial/v1/events']['callback']===$sentinel && !RestApi::ours(new Req([],'/agenda-paroquial/v1/events')),'does not register or apply response policy to third-party REST route');
check(Core::settings()['id']==='Default@example.org','absent own settings use own constant even with old settings present');
Core::activation();
check($store[Core::SETTINGS]['id']==='Default@example.org','first activation initializes own defaults without importing old settings or blocking coactivation');
check(array_intersect_key($store,$foreign)===$foreign && !isset($store[Display::OPTION]) && !isset($store[Integration::OPTION]) && $scheduled['apgc_poc_sync']===$foreignCron,'does not modify old options, copy appearance/integration settings or clear old cron');
$store[Core::SETTINGS]=$settings;
$store[Display::OPTION]=['design'=>'pulse/red'];
$store[Integration::OPTION]=['refresh'=>15];
reload_fixture_settings();
$before=$store;
check(Core::activate() && $store===$before && isset($scheduled[Core::HOOK]),'activation preserves existing Gathering Bell settings and own cron');
check(isset(Core::schedules([])['gathering_bell_five_minutes']),'retains own historical recurrence key for upgrades');
$scheduled[Core::HOOK]=(object)['schedule'=>'gathering_bell_five_minutes','interval'=>300];
check(Core::activate() && $scheduled[Core::HOOK]->schedule===Core::SCHEDULE && $scheduled['apgc_poc_sync']===$foreignCron,'reconciles an older own recurrence without touching foreign cron');
unset($store[Display::OPTION],$store[Integration::OPTION]);

function save_fixture($input) {
    $_POST=['gathering_bell'=>$input];
    try { Core::save(); } catch (RuntimeException $e) { return $e->getMessage(); }
}
$store[Core::SETTINGS]=$settings; seed_snapshot($snap); reload_fixture_settings();
$http_calls=[]; $writes=[];
check(str_contains(save_fixture(array_replace($settings,['id'=>'invalid'])),'status=invalid') && $store[Core::SETTINGS]===$settings && stored_snapshot()===$snap,'invalid POST preserves option and cache');
check($http_calls===[] && $writes===[],'invalid POST does not call Google or write');
$store[Core::SETTINGS]=array_replace($settings,['id'=>false]); reload_fixture_settings();
$busyLock=time()+120;
seed_publication(['until'=>$busyLock]);
foreach (['manual','cron','front'] as $source) Core::sync($source);
check($http_calls===[] && publication_data()['until']===$busyLock && stored_snapshot()===$snap,'invalid ID blocks all sync sources without stealing a busy lock');
check(Core::public_cache()===[] && Core::peek_public_cache()===[],'invalid ID blocks public and status readers with intact snapshot');
check(RestApi::events(new Req(['start'=>$day1,'end'=>$day2]))->data['status']===503 && RestApi::upcoming(new Req([]))->data['status']===503 && RestApi::info(new Req([]))->data['sync']===null,'invalid ID blocks REST events, upcoming and metadata');
foreach (['servidor','dinamico'] as $mode) {
    foreach (['gathering_bell_agenda','gathering_bell_upcoming','gathering_bell_calendar'] as $tag) {
        $html = $tag==='gathering_bell_calendar' ? Display::shortcode(['carregamento'=>$mode]) : Core::shortcode(['carregamento'=>$mode],null,$tag);
        check(!str_contains($html,'Mass'),'invalid ID excludes stale event from '.$mode.' '.$tag);
    }
}
seed_publication(['until'=>0]);
check(str_contains(save_fixture(array_replace($settings,['id'=>''])),'status=invalid') && $store[Core::SETTINGS]['id']===false && stored_snapshot()===$snap,'invalid existing ID cannot be disconnected without explicit confirmation');
check(str_contains(save_fixture($settings),'status=saved') && Core::public_cache()===[] && $http_calls===[],'recovering same ID through Settings requires a new sync without calling Google on save');
seed_snapshot($snap); $store[Core::SETTINGS]=['id'=>null]; reload_fixture_settings();
$before=$store;
$writes=[]; $http_calls=[];
check(Core::peek_public_cache()===[] && RestApi::info(new Req([]))->data['sync']===null,'info hides invalid configuration snapshot');
check($store===$before && $writes===[],'info is read-only with invalid configuration and an intact snapshot');
check($http_calls===[],'info never contacts Google for an invalid configuration');
Core::sync('cron');
check(stored_snapshot()===[] && $http_calls===[],'explicit sync discards invalid configuration snapshot under existing lock without Google');
$store[Core::SETTINGS]=$settings; reload_fixture_settings();
check(Core::public_cache()===[],'restoring external ID after discard does not republish a snapshot');
$store[Core::SETTINGS]=['id'=>null]; reload_fixture_settings();
check(str_contains(save_fixture(array_replace($settings,['id'=>'','disconnect_invalid'=>'1'])),'status=saved') && Core::settings()['id']==='' && Core::public_cache()===[],'administrator can disconnect invalid settings explicitly');
$idWithPlus='Agenda+Fixture@EXAMPLE.org';
check(str_contains(save_fixture(array_replace($settings,['id'=>$idWithPlus])),'status=saved'),'administrator can reconnect');
token_seed($key);
$remote=[['code'=>200,'body'=>'{"kind":"calendar#events","accessRole":"reader","items":[]}']];
Core::sync('manual');
[$method,$url,$args]=$http_calls[0];
parse_str(parse_url($url,PHP_URL_QUERY),$query);
check(count($http_calls)===1 && $method==='GET' && parse_url($url,PHP_URL_SCHEME)==='https' && parse_url($url,PHP_URL_HOST)==='www.googleapis.com' && parse_url($url,PHP_URL_PATH)==='/calendar/v3/calendars/'.rawurlencode($idWithPlus).'/events','Google request keeps fixed HTTPS host and encoded calendar ID');
check(isset($query['timeMin'],$query['timeMax']) && $query['singleEvents']==='true' && $query['orderBy']==='startTime' && $query['showDeleted']==='false' && $query['maxResults']==='250' && $query['fields']==='kind,accessRole,nextPageToken,items(id,summary,start,end,location,status,visibility,eventType)' && $args['sslverify']===true && $args['redirection']===0 && $args['limit_response_size']===4194304 && $args['timeout']<=5,'Google request parameters, TLS and limits preserved');
check(Core::public_cache()['events']===[],'fresh snapshot served only after successful recovery sync');
// Error-sensitive fingerprint and admin rendering checks.
foreach ([['Europe/Lisbon',12],['Europe/Lisbon',6],['UTC',12],['UTC',6]] as [$zone,$months]) {
    foreach ([$settings['id'],'',null] as $i=>$id) {
        $store[Core::SETTINGS]=array_replace($settings,['id'=>$id,'timezone'=>$zone,'months'=>$months]);
        reload_fixture_settings();
        $expected = $id===null ? null : hash('sha256',$zone==='Europe/Lisbon' && $months===12 ? $id : wp_json_encode([$id,$zone,$months]));
        check($ref->getMethod('fingerprint')->invoke(null)===$expected,"fingerprint $zone/$months state $i");
    }
}
$store[Core::SETTINGS]=array_replace($settings,['id'=>null]);
seed_snapshot($snap);
seed_publication(['state'=>['calendar'=>null,'message'=>'stale diagnostic fixture']]);
reload_fixture_settings();
foreach (['admin','diagnostics'] as $page) {
    ob_start();
    Core::$page();
    $html=ob_get_clean();
    check(str_contains($html,'The configured Google Calendar ID is invalid.') && !str_contains($html,'stale diagnostic fixture'),"$page is safe for invalid legacy fingerprint");
}
$writes=[]; $http_calls=[];
$store[Core::SETTINGS]=$settings; seed_snapshot($snap); reload_fixture_settings();
$info=RestApi::info(new Req([]));
check($info->data['sync']!==null && $http_calls===[] && $writes===[] && stored_snapshot()===$snap,'info reads a valid snapshot without Google, lock or writes');

// Inject lost writes and deletes through the option stubs, with no sleeping or real concurrency.
$other=array_replace($settings,['id'=>'other@example.org']);
seed_snapshot($snap);
$fail_publication_write=true;
check(str_contains(save_fixture($other),'status=save_error') && $store[Core::SETTINGS]===$settings && stored_snapshot()===$snap,'failed snapshot deletion prevents changing origin');
$store[Core::SETTINGS]=array_replace($settings,['id'=>null]); reload_fixture_settings();
check(str_contains(save_fixture($settings),'status=save_error') && $store[Core::SETTINGS]['id']===null && Core::peek_public_cache()===[],'failed snapshot deletion prevents recovery of the same ID');
$fail_publication_write=false;
check(str_contains(save_fixture($settings),'status=saved') && stored_snapshot()===[],'same ID recovery succeeds after deletion failure is resolved');

seed_snapshot($snap); token_seed($key);
$fail_option_write=[Core::SETTINGS=>true];
check(str_contains(save_fixture($other),'status=save_error') && $store[Core::SETTINGS]===$settings && stored_snapshot()===[] && (publication_data()['token']??false)===false,'settings write failure retains old settings and never restores deleted data');
$fail_option_write=[];
seed_snapshot($snap); seed_publication(['until'=>$busyLock]);
$writes=[];
check(str_contains(save_fixture($other),'status=busy') && $store[Core::SETTINGS]===$settings && stored_snapshot()===$snap && publication_data()['until']===$busyLock && $writes===[],'busy lock prevents save and invalidation');
seed_publication(['until'=>0]);
$writes=[];
check(str_contains(save_fixture($other),'status=saved') && stored_snapshot()===[],'retry permits A to B after the failure and lock clear');
$deleted=array_search(['compare',Publication::OPTION,[]],$writes,true);
$updated=array_search(['update',Core::SETTINGS],$writes,true);
check($deleted!==false && $updated!==false && $deleted<$updated,'snapshot deletion precedes making the new settings visible');
seed_snapshot(array_replace($snap,['calendar'=>$ref->getMethod('fingerprint')->invoke(null)]));
check(str_contains(save_fixture($settings),'status=saved') && Core::public_cache()===[],'B to A cannot serve the old B or A snapshot');
seed_snapshot($snap);
check(str_contains(save_fixture(array_replace($settings,['id'=>''])),'status=saved') && stored_snapshot()===[],'valid to explicit disconnect invalidates snapshot');
check(str_contains(save_fixture($settings),'status=saved') && Core::public_cache()===[],'reconnect cannot serve pre-disconnect snapshot');
foreach ([['months'=>6],['timezone'=>'UTC']] as $change) {
    seed_snapshot($snap);
    $fail_publication_write=true;
    check(str_contains(save_fixture(array_replace($settings,$change)),'status=save_error') && $store[Core::SETTINGS]===$settings,'failed invalidation blocks change of '.key($change));
    $fail_publication_write=false;
    check(str_contains(save_fixture(array_replace($settings,$change)),'status=saved') && stored_snapshot()===[],'verified invalidation allows change of '.key($change));
    check(str_contains(save_fixture($settings),'status=saved'),'restore original '.key($change));
}
check($http_calls===[],'no Google communication during any of the save success and failure scenarios');
unlink(GATHERING_BELL_GOOGLE_CREDENTIALS);Core::sync('manual');check(Core::public_cache()===[]&&(publication_data()['token']??false)===false,'missing local credentials fail closed');
// WPR-003 covers the complete CORS setting and the administrative save boundary.
$integration=['mode'=>'dinamico','refresh'=>5,'origins'=>''];
$padded=str_pad('https://one.example.org',4000);
$twenty=implode("\n",array_map(static fn($n)=>"https://host$n.example.org",range(1,20)));
foreach ([
    ['', ''],
    ["\r\n \nhttps://one.example.org\r\n\nhttps://two.example.org\n", "https://one.example.org\nhttps://two.example.org"],
    ["HTTPS://Example.ORG:443\nhttp://EXAMPLE.org:80\nhttp://EXAMPLE.org:65535","https://example.org\nhttp://example.org\nhttp://example.org:65535"],
    ["http://127.0.0.1:8080\nhttps://[2001:0DB8:0:0:0:0:0:1]:443\nhttps://[::1]:9443","http://127.0.0.1:8080\nhttps://[2001:db8::1]\nhttps://[::1]:9443"],
    ["https://[::ffff:192.0.2.1]\nhttps://[::ffff:c000:201]",'https://[::ffff:c000:201]'],
    ["https://one.example.org\nhttps://one.example.org\n HTTPS://ONE.EXAMPLE.ORG:443 ",'https://one.example.org'],
    [$twenty,$twenty], [$twenty."\nhttps://HOST1.EXAMPLE.ORG:443",$twenty], [$padded,'https://one.example.org'],
] as $i=>[$raw,$expected]) {
    check(Integration::validate(array_replace($integration,['origins'=>$raw]))===array_replace($integration,['origins'=>$expected]),'valid CORS matrix '.($i+1));
}
foreach ([
    null,false,12,1.5,[],
    "\xFFhttps://one.example.org","https://one.example.org\n\xFF\nhttps://two.example.org","https://one.example.org\n\xFF",
    "https://one.example.org\nhttps://bad.example.org/path\nhttps://two.example.org",
    $twenty."\nhttps://host21.example.org",$padded.' ',
    'https://example.org:0','https://example.org:65536','https://example.org:-1','https://example.org:',
    'https://[2001:::1]','https://[2001:db8::1','https://[1234]','https://[::1%25zone]',
    'http://127.0.0.999','https://-bad.example.org','https://bad..example.org',
    'https://localhost/path','https://example.org/','https://example.org?q=1','https://example.org#fragment',
    'https://user:pass@example.org','https://*.example.org','*','null','ftp://example.org',
    "\0https://example.org","https://example.org\0","https://example.org\t","https://one.example.org\rhttps://two.example.org",
    "https://example.org\r\nX-Fake-Header: value","https://example.org\u{0085}https://second.example.org",
] as $i=>$raw) {
    check(Integration::validate(array_replace($integration,['origins'=>$raw]))===null,'invalid CORS matrix '.($i+1));
}
$missingOrigins=$integration; unset($missingOrigins['origins']);
check(Integration::validate($missingOrigins)===null,'missing origins differs from intentional empty string');
check(Integration::validate(array_replace($integration,['refresh'=>true]))===null,'boolean refresh is not coerced');
check(Integration::validate('invalid')===null,'reject non-array settings payload');

$oldIntegration=['mode'=>'servidor','refresh'=>15,'origins'=>'https://allowed.example.org'];
$store[Integration::OPTION]=$oldIntegration;
$writes=[]; $http_calls=[];
check(Integration::allowed_origin('https://test.invalid') && Integration::allowed_origin('https://allowed.example.org'),'website and configured CORS origin allowed');
check(!Integration::allowed_origin('https://other.example.org') && !Integration::allowed_origin('https://allowed.example.org/') && !Integration::allowed_origin("https://allowed.example.org\r\nX-Fake: test") && !Integration::allowed_origin(null),'nonmatching or malformed request origins denied');
check($writes===[] && $http_calls===[] && $store[Integration::OPTION]===$oldIntegration,'valid settings and origin decisions are read-only');
$invalidIntegration=array_replace($oldIntegration,['origins'=>"https://allowed.example.org\n\xFF"]);
$store[Integration::OPTION]=$invalidIntegration;
check(Integration::settings()===Integration::defaults() && Integration::allowed_origin('https://test.invalid') && !Integration::allowed_origin('https://allowed.example.org'),'invalid stored list leaves only own site origins allowed');
check($writes===[] && $http_calls===[] && $store[Integration::OPTION]===$invalidIntegration,'invalid stored settings remain untouched on read');
$store[Integration::OPTION]=$oldIntegration;
foreach ([
    $missingOrigins,array_replace($integration,['origins'=>null]),array_replace($integration,['origins'=>"\xFF"]),
    array_replace($integration,['origins'=>"https://valid.example.org\nhttps://invalid.example.org/"]),
    array_replace($integration,['mode'=>'wrong']),array_replace($integration,['refresh'=>false]),'not an array',
] as $i=>$form) {
    $_POST=['gathering_bell_integration'=>$form];
    try { Integration::save(); } catch (RuntimeException $e) { $redirect=$e->getMessage(); }
    check(str_contains($redirect,'status=invalid') && $store[Integration::OPTION]===$oldIntegration && $writes===[],'invalid integration save retains all previous fields '.($i+1));
}
$_POST=['gathering_bell_integration'=>$integration];
foreach ([['cap','DENIED'],['nonce_ok','BAD NONCE']] as [$guard,$message]) {
    $GLOBALS[$guard]=false;
    try { Integration::save(); } catch (RuntimeException $e) { $redirect=$e->getMessage(); }
    $GLOBALS[$guard]=true;
    check(str_starts_with($redirect,$message) && $store[Integration::OPTION]===$oldIntegration && $writes===[],'CORS save preserves settings when denied by '.$guard);
}
$fail_option_write=[Integration::OPTION=>true];
try { Integration::save(); } catch (RuntimeException $e) { $redirect=$e->getMessage(); }
check(str_contains($redirect,'status=save_error') && $store[Integration::OPTION]===$oldIntegration,'CORS write failure preserves previous configuration');
unset($store[Integration::OPTION]);
try { Integration::save(); } catch (RuntimeException $e) { $redirect=$e->getMessage(); }
check(str_contains($redirect,'status=save_error') && !isset($store[Integration::OPTION]),'defaults do not mask failure to write a missing option');
$fail_option_write=[];
$store[Integration::OPTION]=$oldIntegration;
$_POST=['gathering_bell_integration'=>array_replace($integration,['origins'=>addslashes('https://one\\.example.org')])];
try { Integration::save(); } catch (RuntimeException $e) { $redirect=$e->getMessage(); }
check(str_contains($redirect,'status=invalid') && $store[Integration::OPTION]===$oldIntegration,'unslash once leaves literal escape invalid');
$_POST=['gathering_bell_integration'=>array_replace($integration,['origins'=>"https://UPPER.example.org:443\r\nhttps://upper.example.org"])];
try { Integration::save(); } catch (RuntimeException $e) { $redirect=$e->getMessage(); }
check(str_contains($redirect,'status=saved') && $store[Integration::OPTION]['origins']==='https://upper.example.org','admin save persists normalized CORS configuration');
$_POST=['gathering_bell_integration'=>$integration];
try { Integration::save(); } catch (RuntimeException $e) { $redirect=$e->getMessage(); }
check(str_contains($redirect,'status=saved') && $store[Integration::OPTION]===$integration,'administrator can intentionally clear the list');
try { Integration::save(); } catch (RuntimeException $e) { $redirect=$e->getMessage(); }
check(str_contains($redirect,'status=saved') && $store[Integration::OPTION]===$integration && $http_calls===[],'unchanged persisted settings are a successful save without Google');
// Exercise the actual registered callbacks with fictitious nonces and state.
$check_action_nonce=true;
$handlers=[
    ['gathering_bell_poc_sync','gathering_bell_poc_manual','attempt'],
    ['gathering_bell_clear','gathering_bell_clear','cleared'],
    ['gathering_bell_save','gathering_bell_save','saved'],
    ['gathering_bell_display_save','gathering_bell_display_save','saved'],
    ['gathering_bell_integration_save','gathering_bell_integration_save','saved'],
];
$coreForm=['name'=>'Method fixture','id'=>'','interval'=>'5','max_age'=>'15','months'=>'12',
           'limit'=>'100','timezone'=>'Europe/Lisbon','on_demand'=>'0'];
foreach ($handlers as [$action,$nonce,$success]) {
    $callback=$actions['admin_post_'.$action][0];
    $post=[
        'gathering_bell'=>$coreForm,
        'gathering_bell_display'=>array_replace(Display::defaults(),['view'=>'semana']),
        'gathering_bell_integration'=>['mode'=>'servidor','refresh'=>5,'origins'=>''],
    ];
    $snapshot=static fn()=>[$GLOBALS['store'],$GLOBALS['transients'],$GLOBALS['scheduled'],
        $GLOBALS['writes']??[],$GLOBALS['http_calls']??[]];
    $denied=static function ($status) use ($callback,$snapshot) {
        $before=$snapshot();
        try { $callback(); }
        catch (RuntimeException $e) { return $e->getCode()===$status && $snapshot()===$before; }
        return false;
    };
    $_REQUEST=['_wpnonce'=>'fixture-'.$nonce];
    $_POST=$post;
    $ok=true;
    foreach (['GET','HEAD','OPTIONS','PUT','post','POST ',"POST\r\n",'',[],42,null] as $method) {
        $_SERVER['REQUEST_METHOD']=$method;
        $ok=$denied(405)&&$ok;
    }
    unset($_SERVER['REQUEST_METHOD']);
    check($denied(405)&&$ok,'WPR-009 requires exact POST without side effects for '.$action);
    $_SERVER['REQUEST_METHOD']='POST';
    $_REQUEST=[];
    check($denied(403),'WPR-009 denies missing nonce for '.$action);
    $_REQUEST=['_wpnonce'=>'fixture-'.($nonce==='gathering_bell_clear'?'gathering_bell_save':'gathering_bell_clear')];
    check($denied(403),'WPR-009 denies another action nonce for '.$action);
    $_REQUEST=['_wpnonce'=>'fixture-'.$nonce];
    $cap=false;
    check($denied(403),'WPR-009 denies missing capability for '.$action);
    $cap=true;
    // Keep sync disconnected so a valid manual request cannot call the provider.
    $store[Core::SETTINGS]=array_replace($coreForm,['name'=>'Previous fixture']);
    reload_fixture_settings();
    seed_snapshot(['fixture'=>true]);
    try { $callback(); $redirect=''; }
    catch (RuntimeException $e) { $redirect=$e->getMessage(); }
    $effect=match ($action) {
        'gathering_bell_clear'=>stored_snapshot()===[],
        'gathering_bell_save'=>$store[Core::SETTINGS]['name']==='Method fixture',
        'gathering_bell_display_save'=>$store[Display::OPTION]['view']==='semana',
        'gathering_bell_integration_save'=>$store[Integration::OPTION]['mode']==='servidor',
        default=>true,
    };
    check(str_contains($redirect,'status='.$success) && $effect && $http_calls===[],
          'WPR-009 accepts authorized POST for '.$action);
}

// Exercise indicated interleavings at the provider boundary, before the worker can write.
file_put_contents(GATHERING_BELL_GOOGLE_CREDENTIALS,json_encode($key));
$store[Core::SETTINGS]=$settings;
reload_fixture_settings();
$healthy=['code'=>200,'body'=>'{"kind":"calendar#events","accessRole":"reader","items":[]}'];
foreach (['deactivate','reinstall','successor'] as $interleaving) {
    seed_publication(['active'=>true,'until'=>0,'state'=>[]]);
    seed_snapshot($snap);
    token_seed($key);
    $remote=[$healthy];
    $during_fetch=static function()use($interleaving) {
        if ($interleaving==='successor') {
            $row=Publication::read();
            $next=$row['data'];
            $next['snapshot']=[];
            $next['state']=['message'=>'new worker result'];
            $next['until']=time()+120;
            Publication::replace($row,$next);
        } else {
            Core::deactivate();
            if ($interleaving==='reinstall') {
                Publication::remove_stopped(Publication::read());
                Core::activation();
            }
        }
        $GLOBALS['confirmed_authority']=Publication::raw(Publication::OPTION);
    };
    Core::sync('manual');
    check(Publication::raw(Publication::OPTION)===$confirmed_authority && Core::peek_public_cache()===[],
          'WPR-006 late worker cannot publish, write state/token or release successor after '.$interleaving);
    if ($interleaving==='deactivate') {
        $before=$http_calls;
        Core::sync('cron');
        check(!Core::activate() && $before===$http_calls && !isset($scheduled[Core::HOOK]),
              'WPR-006 residual cron and admin reconciliation cannot restart stopped publication');
    }
    if ($interleaving==='reinstall') {
        check(isset($scheduled[Core::HOOK],$scheduled['apgc_poc_sync']),'WPR-006 reinstall restores only the own cron');
    }
}
seed_publication(['active'=>true,'until'=>0]);
seed_snapshot($snap);
$store[Core::SETTINGS]=array_replace($settings,['id'=>'invalid']);
check(Core::peek_public_cache()===[],'WPR-006 ignores stale process settings when the stored origin is invalid');

$store[Core::SETTINGS]=$settings;
seed_snapshot($snap);
token_seed($key);
$remote=[$healthy];
$during_fetch=static function()use($settings) {
    $GLOBALS['store'][Core::SETTINGS]=array_replace($settings,['id'=>'invalid']);
};
Core::sync('manual');
$store[Core::SETTINGS]=$settings;
reload_fixture_settings();
check(stored_snapshot()===[] && Core::peek_public_cache()===[],
      'WPR-006 a worker observing invalid external settings invalidates rather than publishing');
seed_snapshot($snap);
token_seed($key);
$remote=[['code'=>403,'body'=>'{}']];
$publication_attempts=0;
$fail_publication_write=true;
Core::sync('manual');
$fail_publication_write=false;
check(Core::peek_public_cache()===[] && Core::public_cache()===[] && stored_snapshot()===$snap && $publication_attempts===2,
      'WPR-006 two rejected writes hide the snapshot in this request, without extending it');
(new ReflectionClass(Core::class))->getProperty('publication_denied')->setValue(null,false);
check(Core::peek_public_cache()===$snap,
      'WPR-006 negative control: a new request can see the previous snapshot after storage refused revocation');

$past=array_replace($snap,['at'=>time()-1800]);
seed_snapshot($past);
check(Core::public_cache()===[] && Core::peek_public_cache()===[] && RestApi::info(new Req([]))->data['sync']===null,
      'WPR-006 snapshot expires at its original age limit after a refused revocation');
seed_snapshot($snap);
token_seed($key);
$publication_attempts=0;
$fail_publication_once=1;
$remote=[['code'=>403,'body'=>'{}']];
$before_calls=count($http_calls);
Core::sync('manual');
check($publication_attempts===2 && count($http_calls)===$before_calls+1 && stored_snapshot()===[] && (publication_data()['token']??null)===null
      && Core::peek_public_cache()===[],'WPR-006 one retry persists a failed revocation without another provider call');
seed_snapshot($snap);
token_seed($key);
$fail_publication_once=1;
$remote=[['code'=>403,'body'=>'{}']];
$after_revocation_failure=static function() {
    $GLOBALS['stopped_during_retry']=Publication::stop();
};
Core::sync('manual');
check($stopped_during_retry && Publication::read()===$stopped_during_retry,
      'WPR-006 revocation retry and lease release cannot overwrite a concurrent stop');
seed_publication(['active'=>true,'until'=>0]);
seed_snapshot($snap);
token_seed($key);
$remote=[['code'=>500,'body'=>'{}']];
$during_fetch=static function()use($snap) {
    check(Core::peek_public_cache()===$snap,'WPR-006 snapshot stays available while a worker is fetching');
};
Core::sync('manual');
check(Core::peek_public_cache()===$snap,'WPR-006 transient failure preserves the original snapshot and timestamp');

// Seed unique sentinels in private fields and verify public projections and response headers.
seed_publication(['snapshot'=>$snap,'state'=>['message'=>'WPR006-PRIVATE-DIAGNOSTIC'],
                  'token'=>['token'=>'WPR006-PRIVATE-TOKEN'],'extra'=>'WPR006-PRIVATE-EXTRA']);
$private=publication_data();
$public=[
    RestApi::info(new Req([])),RestApi::upcoming(new Req(['days'=>0])),
    RestApi::events(new Req(['start'=>$day1,'end'=>$day2])),
    Core::shortcode(['carregamento'=>'servidor'],null,'gathering_bell_agenda'),
    Core::shortcode(['carregamento'=>'servidor'],null,'gathering_bell_upcoming'),
    Display::shortcode(['carregamento'=>'servidor']),
    Integration::list_shortcode([], 'gathering_bell_agenda'),
];
$json=json_encode($public,JSON_THROW_ON_ERROR);
check(str_contains($json,'Mass') && !str_contains($json,'WPR006-PRIVATE-') &&
      !str_contains($json,$private['revision']) && !str_contains($json,'gathering_bell_publication'),
      'WPR-006 public REST, metadata headers and shortcode projections omit private authority fields');
$store[Core::SETTINGS]=$settings;
$store[Core::CACHE]=$snap;
unset($store[Publication::OPTION]);
check(Core::peek_public_cache()===[],'WPR-006 does not import an unguarded legacy snapshot');

// WPR-007 uses the actual scheduling callback and a mocked provider.
$store[Core::SETTINGS]=array_replace($settings,['on_demand'=>1]);
seed_publication(['active'=>true,'until'=>0,'snapshot'=>[],'state'=>[]]);
token_seed($key);
$http_calls=[]; $writes=[];
$cronCallback=$actions[Core::HOOK][0];
check(RestApi::info(new Req([]))->data['sync']===null && $http_calls===[] && $writes===[],
      'WPR-007 cold info does not synchronize or write');
$ref->getProperty('front_attempted')->setValue(null,false);
$remote=[$healthy];
$during_fetch=static function()use($cronCallback){$cronCallback();};
$result=RestApi::upcoming(new Req(['days'=>0]));
check($result instanceof Resp && $result->data===[] && count($http_calls)===1
      && is_string($result->headers['X-TGB-Sync']??null) && publication_data()['state']['source']==='front',
      'WPR-007 cold on-demand list and concurrent cron share one fetch');
seed_snapshot(array_replace($snap,['at'=>time()-1800]));
check(RestApi::upcoming(new Req([]))->data['status']===503 && count($http_calls)===1,
      'WPR-007 same frontend request never makes a second attempt');
$before_calls=count($http_calls);
seed_publication(['snapshot'=>[],'state'=>['calendar'=>$fingerprint,'at'=>time(),'ok'=>false]]);
$cronCallback();
check(count($http_calls)===$before_calls && stored_snapshot()===[],'WPR-007 cron observes retry cooldown');
seed_publication(['state'=>['calendar'=>$fingerprint,'at'=>time()-Core::RETRY-1,'ok'=>false]]);
$remote=[$healthy];
$cronCallback();
check(count($http_calls)===$before_calls+1 && publication_data()['state']['source']==='cron'
      && publication_data()['state']['ok']===true,'WPR-007 cron recovers after retry cooldown');
$remote=[$healthy];
$cronCallback();
check(count($http_calls)===$before_calls+1,'WPR-007 cron keeps a fresh snapshot without a provider request');
Core::sync('manual');
check(count($http_calls)===$before_calls+2 && publication_data()['state']['source']==='manual',
      'WPR-007 explicit manual sync can refresh a fresh snapshot');
$resp=RestApi::headers(new Resp([]),null,new Req([],'/'.RestApi::NS.'/upcoming'));
check($resp->headers['Cache-Control']==='no-store, max-age=0, must-revalidate','WPR-007 REST cache-control is no-store');

$page=['kind'=>'calendar#events','accessRole'=>'reader','items'=>array_fill(0,250,$event),'nextPageToken'=>'another-page'];
$pages=array_fill(0,19,['code'=>200,'body'=>json_encode($page,JSON_THROW_ON_ERROR)]);
unset($page['nextPageToken']);
$remote=array_merge($pages,[['code'=>200,'body'=>json_encode($page,JSON_THROW_ON_ERROR)]]);
$http_calls=[];
Core::sync('manual');
check(count($http_calls)===20 && count(stored_snapshot()['events'])===5000
      && max(array_column(array_column($http_calls,2),'timeout'))<=5,'WPR-007 accepts 5000 events across 20 bounded requests');
$keep=stored_snapshot();
$remote=array_merge($pages,[$pages[0],$healthy]);
$http_calls=[];
Core::sync('manual');
check(count($http_calls)===20 && count($remote)===1 && stored_snapshot()===$keep
      && publication_data()['state']['ok']===false,'WPR-007 stops before page 21 and preserves the prior snapshot');
$clock=$ref->getMethod('timeout');
check(Core::FRONT_BUDGET===8 && Core::WORKER_BUDGET===45 && Core::LOCK_TTL===120 && Core::RETRY===60
      && $clock->invoke(null,microtime(true)+2)<3 && $clock->invoke(null,microtime(true)+10)===5,
      'WPR-007 request cap and remaining deadline remain bounded');
try { $clock->invoke(null,microtime(true)-1); $expired=false; }
catch (TheGatheringBell\SyncError $e) { $expired=true; }
check($expired,'WPR-007 an expired deadline refuses another provider request');

// WPR-008 registers editor guidance without mutating site settings or fetching data.
check(in_array([Core::class,'privacy_policy'],$actions['admin_init'],true),'WPR-008 privacy guidance is attached to admin_init');
$before=[$store,$scheduled,$http_calls,$writes];
Core::privacy_policy();
check(count($privacy)===1 && $privacy[0][0]==='The Gathering Bell' &&
      substr_count($privacy[0][1],'<p>')===3 && str_contains($privacy[0][1],'personal data') &&
      $before===[$store,$scheduled,$http_calls,$writes],'WPR-008 editor text only, with no writes, cron changes or provider calls');
echo "TOTAL $count\n";
