<?php
namespace TheGatheringBell;

use \DateTimeImmutable;
use \DateTimeZone;
use \Exception;
use \RuntimeException;
use \Throwable;
use \WP_Error;

if (!defined('ABSPATH')) exit;

final class RestApi {
    const NS='the-gathering-bell/v1';
    const COVERAGE = 'X-TGB-Coverage';
    public static function boot() {
        add_action('rest_api_init',[self::class,'routes']);
        add_filter('rest_post_dispatch',[self::class,'headers'],99,3);
        add_filter('rest_pre_serve_request',[self::class,'cors'],99,4);
    }
    public static function routes() {
        foreach(['events','upcoming','info'] as $route) register_rest_route(self::NS,'/'.$route,['methods'=>'GET','callback'=>[self::class,$route],'permission_callback'=>'__return_true']);
    }
    public static function ours($req) { return strpos($req->get_route(),'/'.self::NS.'/')===0; }
    public static function headers($response,$server,$req) {
        if(self::ours($req)) $response->header('Cache-Control','no-store, max-age=0, must-revalidate');
        return $response;
    }
    public static function cors($served,$result,$req,$server) {
        if(!self::ours($req)||headers_sent()) return $served;
        header('Cache-Control: no-store, max-age=0, must-revalidate',true);
        header_remove('Access-Control-Allow-Origin'); header_remove('Access-Control-Allow-Credentials'); header_remove('Access-Control-Allow-Methods');
        header_remove('Access-Control-Expose-Headers');
        $origin=$req->get_header('origin');
        if(Integration::allowed_origin($origin)) { header('Access-Control-Allow-Origin: '.$origin); header('Access-Control-Allow-Methods: GET, HEAD, OPTIONS'); header('Access-Control-Expose-Headers: '.Freshness::HEADER.', '.self::COVERAGE); }
        header('Vary: Origin',false);
        return $served;
    }
    private static function error($status) { return new WP_Error($status===400?'gathering_bell_invalid':'gathering_bell_unavailable',$status===400?__('Invalid parameters.', 'the-gathering-bell'):__('Calendar temporarily unavailable.', 'the-gathering-bell'),['status'=>$status]); }
    private static function integer($v,$min,$max) {
        if(!(is_string($v)||is_int($v))||!preg_match('/^\d{1,3}$/D',(string)$v)) return null;
        $n=(int)$v; return $n>=$min&&$n<=$max?$n:null;
    }
    public static function list_args($limit,$days) {
        $limit=self::integer($limit,1,500); $days=self::integer($days,0,366);
        return $limit===null||$days===null?null:['limit'=>$limit,'days'=>$days];
    }
    private static function date($v,$tz) {
        if(!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v)) return null;
        $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v,$tz);
        return $d&&$d->format('Y-m-d')===$v?$d:null;
    }
    public static function range($start,$end,$tz) {
        $s=self::date($start,$tz);$e=self::date($end,$tz);
        if(!$s||!$e||$e<=$s||$s->diff($e)->days>93) return null;
        return [$s->getTimestamp(),$e->getTimestamp()];
    }
    private static function validEvent($e): bool {
        return is_array($e) && isset($e['public_id'],$e['title'],$e['start'],$e['end'],$e['all_day'],$e['location'])
            && is_string($e['public_id']) && preg_match('/^[a-f0-9]{64}$/D',$e['public_id'])
            && is_string($e['title']) && is_string($e['location']) && is_int($e['start']) && is_int($e['end'])
            && is_bool($e['all_day']) && $e['end']>$e['start'];
    }
    public static function row($e,$tz) {
        if(!self::validEvent($e)) return null;
        $s=(new DateTimeImmutable('@'.$e['start']))->setTimezone($tz); $f=(new DateTimeImmutable('@'.$e['end']))->setTimezone($tz);$all=$e['all_day'];
        $date=wp_date(Core::date_format(),$s->getTimestamp(),$tz);
        if($all){$last=wp_date(Core::date_format(),$f->getTimestamp()-1,$tz);$date.=($last!==$date?__(' to ', 'the-gathering-bell').$last:'').__(' · All day', 'the-gathering-bell');}
        else $date.=' · '.wp_date(Core::time_format(),$s->getTimestamp(),$tz).' – '.($s->format('Y-m-d')!==$f->format('Y-m-d')?wp_date(Core::date_format(),$f->getTimestamp(),$tz).' ':'').wp_date(Core::time_format(),$f->getTimestamp(),$tz);
        return ['id'=>$e['public_id'],'title'=>$e['title'],'start'=>$s->format($all?'Y-m-d':DATE_RFC3339),'end'=>$f->format($all?'Y-m-d':DATE_RFC3339),'allDay'=>$all,'extendedProps'=>['location'=>$e['location'],'dateLabel'=>$date]];
    }
    public static function ordered(array $events, int $start=PHP_INT_MIN, int $end=PHP_INT_MAX): array {
        $items=[];
        foreach($events as $e) {
            if(!self::validEvent($e)||$e['end']<=$start||$e['start']>=$end) continue;
            $items[]=$e;
        }
        usort($items,static fn($a,$b)=>[$a['start'],$a['end'],$a['public_id']]<=>[$b['start'],$b['end'],$b['public_id']]);
        $unique=[];
        foreach ($items as $item) $unique[$item['public_id']] ??= $item;
        return array_values($unique);
    }
    public static function rows($cache,$start,$end,$now,$tz,$limit=5000) {
        $items=self::ordered($cache['events'],max($now,$start),$end);
        $rows=[];
        foreach ($items as $e) {
            $row=self::row($e,$tz);
            if (!$row) continue;
            $rows[]=$row;
            if (count($rows)>=$limit) break;
        }
        return $rows;
    }
    public static function upcoming_rows($cache,$args,$now,$tz) {
        $cutoff=$args['days']>0?(new DateTimeImmutable('@'.$now))->setTimezone($tz)->setTime(0,0)->modify('+'.$args['days'].' days')->getTimestamp():PHP_INT_MAX;
        return self::rows($cache,$now,$cutoff,$now,$tz,$args['limit']);
    }
    private static function snapshot_response($rows,$cache) {
        $response=rest_ensure_response($rows);
        $meta=Freshness::metadata($cache);
        if($meta===null) return self::error(503);
        $response->header(Freshness::HEADER,wp_json_encode($meta,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT));
        if (!empty($cache['partial'])) $response->header(self::COVERAGE,'partial');
        return $response;
    }
    public static function events($req) {
        $tz=Core::display_timezone(); $range=self::range($req->get_param('start'),$req->get_param('end'),$tz);
        if(!$range) return self::error(400);
        $cache=Core::public_cache(); if(!$cache) return self::error(503);
        // Re-evaluate the timezone after a possible settings change during sync.
        $tz=Core::display_timezone();$range=self::range($req->get_param('start'),$req->get_param('end'),$tz);if(!$range)return self::error(400);
        return self::snapshot_response(self::rows($cache,$range[0],$range[1],time(),$tz),$cache);
    }
    public static function upcoming($req) {
        $args=self::list_args($req->get_param('limit')??Core::settings()['limit'],$req->get_param('days')??0);
        if(!$args) return self::error(400);
        $cache=Core::public_cache(); if(!$cache) return self::error(503);
        return self::snapshot_response(self::upcoming_rows($cache,$args,time(),Core::display_timezone()),$cache);
    }
    public static function info($req) {
        $s=Core::settings();$tz=Core::display_timezone();$now=new DateTimeImmutable('now',$tz);$end=$now->modify('+'.(int)$s['months'].' months');
        $cache=Core::peek_public_cache();
        $response=rest_ensure_response(['name'=>$s['name'],'api_version'=>'1','sync'=>Freshness::metadata($cache),'timezone'=>$tz->getName(),'website'=>home_url('/'),'horizon_months'=>(int)$s['months'],'today'=>$now->format('Y-m-d'),'now'=>$now->format(DATE_RFC3339),'end'=>$end->setTime(0,0)->modify('+1 day')->format('Y-m-d')]);
        if (!empty($cache['partial'])) $response->header(self::COVERAGE,'partial');
        return $response;
    }
}
