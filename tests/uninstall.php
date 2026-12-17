<?php
// Exercise the actual uninstall entry point with isolated WP option and lock stubs.
$scenario=$argv[1];define('WP_UNINSTALL_PLUGIN',true);
if($scenario==='purge')define('GATHERING_BELL_DELETE_DATA_ON_UNINSTALL',true);
$settings=['gathering_bell_settings','gathering_bell_display_settings','gathering_bell_integration_settings'];
$temp=['gathering_bell_poc_cache','gathering_bell_poc_state','gathering_bell_poc_lock','gathering_bell_poc_token'];
$untouched=['apgc_settings','apgc_display_settings','apgc_integration_settings','apgc_poc_cache','gathering_bell_legacy_migration','other_option'];
$store=array_fill_keys(array_merge($settings,$temp,$untouched),true);
$store['gathering_bell_poc_lock']=(time()+($scenario==='locked'?120:-120)).':fake';$cron=['gathering_bell_poc_sync'=>true,'apgc_poc_sync'=>true,'other_cron'=>true];
function is_multisite(){return $GLOBALS['scenario']==='multisite';}
function wp_clear_scheduled_hook($h){unset($GLOBALS['cron'][$h]);}
function delete_option($k){unset($GLOBALS['store'][$k]);}
function delete_transient($k){delete_option($k);}
class FakeDB{public $options='wp_options';function prepare($q,$k){return $k;}function get_var($k){return $GLOBALS['store'][$k]??null;}}
$wpdb=new FakeDB;
require dirname(__DIR__).'/the-gathering-bell/uninstall.php';
function verify($condition,$s){if(!$condition){fwrite(STDERR,"FAIL $s\n");exit(1);}}
foreach($settings as $k)verify(isset($store[$k])===($scenario!=='purge'),"settings $k");
foreach($temp as $k)verify(isset($store[$k])===in_array($scenario,['multisite','locked'],true),"temporary $k");
verify(isset($cron['gathering_bell_poc_sync'])===($scenario==='multisite'),'own cron');
foreach($untouched as $k)verify(($store[$k]??null)===true,"preserved option $k");
verify(isset($cron['other_cron'],$cron['apgc_poc_sync']),'unrelated cron untouched');
echo "PASS uninstall $scenario\n";
