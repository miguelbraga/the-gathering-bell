<?php
namespace TheGatheringBell;

use \DateTimeImmutable;
use \DateTimeZone;
use \Exception;
use \RuntimeException;
use \Throwable;
use \WP_Error;
use \InvalidArgumentException;

if (!defined('ABSPATH')) exit;

final class RestApi {
    const NS='the-gathering-bell/v1';
    const FEDERATION='the-gathering-bell/federation/v1';
    private const ROUTES = ['events','upcoming','info'];
    const COVERAGE = 'X-TGB-Coverage';
    const TRUNCATED = 'X-TGB-Truncated';
    public static function boot() {
        add_action('rest_api_init',[self::class,'routes']);
        add_action('rest_api_init',[self::class,'exportRoute']);
        add_filter('rest_post_dispatch',[self::class,'headers'],99,3);
        add_filter('rest_pre_serve_request',[self::class,'cors'],99,4);
    }
    public static function routes() {
        foreach(self::ROUTES as $route) register_rest_route(self::NS,'/'.$route,['methods'=>'GET','callback'=>[self::class,$route],'permission_callback'=>'__return_true']);
    }
    public static function exportRoute() {
        register_rest_route(self::FEDERATION,'/events',['methods'=>'GET','callback'=>[self::class,'export'],'permission_callback'=>'__return_true']);
    }
    public static function ours($req) {
        // WordPress matches registered routes case-insensitively but retains the requested path.
        $path = strtolower($req->get_route());
        $prefix = '/'.self::NS.'/';
        return $path === '/'.self::FEDERATION.'/events'
            || (str_starts_with($path, $prefix) && in_array(substr($path, strlen($prefix)), self::ROUTES, true));
    }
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
        if(Integration::allowed_origin($origin)) { header('Access-Control-Allow-Origin: '.$origin); header('Access-Control-Allow-Methods: GET, HEAD, OPTIONS'); header('Access-Control-Expose-Headers: '.Freshness::HEADER.', '.self::COVERAGE.', '.self::TRUNCATED); }
        header('Vary: Origin',false);
        return $served;
    }
    private static function error($status) {
        if ($status===400) return new WP_Error('gathering_bell_invalid',__('Invalid parameters.', 'the-gathering-bell'),['status'=>400]);
        if ($status===404) return new WP_Error('gathering_bell_not_found',__('Calendar not found.', 'the-gathering-bell'),['status'=>404]);
        return new WP_Error('gathering_bell_unavailable',__('Calendar temporarily unavailable.', 'the-gathering-bell'),['status'=>503]);
    }
    private static function selection($req): array|WP_Error {
        $params = method_exists($req,'get_params') ? $req->get_params() : [];
        if (!$params) {
            foreach (['sources','fontes','include_source'] as $name) {
                $value = $req->get_param($name);
                if ($value !== null) $params[$name] = $value;
            }
        }
        try {
            $keys = Selection::resolve($params);
        } catch (InvalidArgumentException $e) {
            return self::error($e->getCode());
        }
        if (array_key_exists('include_source',$params) && $params['include_source'] !== '1') return self::error(400);
        return [$keys, $keys !== null || isset($params['include_source'])];
    }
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
    public static function rows($cache,$start,$end,$now,$tz,$limit=5000,$identity=false) {
        $items=self::ordered($cache['events'],max($now,$start),$end);
        $rows=[];
        foreach ($items as $e) {
            $row=self::row($e,$tz);
            if (!$row) continue;
            if ($identity && isset($e['source'])) $row['extendedProps']['source']=$e['source'];
            $rows[]=$row;
            if (count($rows)>=$limit) break;
        }
        return $rows;
    }
    public static function upcoming_rows($cache,$args,$now,$tz,$identity=false,?bool &$truncated=null) {
        $cutoff=$args['days']>0?(new DateTimeImmutable('@'.$now))->setTimezone($tz)->setTime(0,0)->modify('+'.$args['days'].' days')->getTimestamp():PHP_INT_MAX;
        $rows=self::rows($cache,$now,$cutoff,$now,$tz,$args['limit']+1,$identity);
        $truncated=count($rows)>$args['limit'];
        if ($truncated) array_pop($rows);
        return $rows;
    }
    private static function snapshot_response($rows,$cache,$truncated=false) {
        $response=rest_ensure_response($rows);
        $meta=Freshness::metadata($cache);
        if($meta===null) return self::error(503);
        $response->header(Freshness::HEADER,wp_json_encode($meta,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT));
        if (!empty($cache['partial'])) $response->header(self::COVERAGE,'partial');
        if ($truncated) $response->header(self::TRUNCATED,'1');
        return $response;
    }
    private static function rangeRows(array $cache, array $range, DateTimeZone $tz, bool $identity, bool &$truncated): array {
        $rows=self::rows($cache,$range[0],$range[1],time(),$tz,Core::MAX_EVENTS+1,$identity);
        $truncated=count($rows)>Core::MAX_EVENTS;
        if ($truncated) array_pop($rows);
        return $rows;
    }
    public static function events($req) {
        $selection=self::selection($req);
        if ($selection instanceof WP_Error) return $selection;
        [$keys,$identity]=$selection;
        $tz=Core::display_timezone(); $range=self::range($req->get_param('start'),$req->get_param('end'),$tz);
        if(!$range) return self::error(400);
        $cache=Core::public_cache($keys);
        if (!Selection::authorized(Core::settings(),$keys)) return self::error(404);
        if(!$cache) return self::error(503);
        // Re-evaluate the timezone after a possible settings change during sync.
        $tz=Core::display_timezone();$range=self::range($req->get_param('start'),$req->get_param('end'),$tz);if(!$range)return self::error(400);
        $truncated=false;
        $rows=self::rangeRows($cache,$range,$tz,$identity,$truncated);
        return self::snapshot_response($rows,$cache,$truncated);
    }
    public static function upcoming($req) {
        $selection=self::selection($req);
        if ($selection instanceof WP_Error) return $selection;
        [$keys,$identity]=$selection;
        $args=self::list_args($req->get_param('limit')??Core::settings()['limit'],$req->get_param('days')??0);
        if(!$args) return self::error(400);
        $cache=Core::public_cache($keys);
        if (!Selection::authorized(Core::settings(),$keys)) return self::error(404);
        if(!$cache) return self::error(503);
        $rows=self::upcoming_rows($cache,$args,time(),Core::display_timezone(),$identity,$truncated);
        return self::snapshot_response($rows,$cache,$truncated);
    }
    public static function export($req) {
        $selection=self::selection($req);
        if ($selection instanceof WP_Error) return $selection;
        [$keys]=$selection;
        $tz=Core::display_timezone();
        $range=self::range($req->get_param('start'),$req->get_param('end'),$tz);
        if (!$range) return self::error(400);
        $scope=Selection::scope(Core::settings(), true);
        if ($keys !== null) {
            if (array_diff($keys,array_keys($scope))) return self::error(404);
            $scope=array_intersect_key($scope,array_flip($keys));
        }
        if (!$scope) return self::error(404);
        // Export reads a single confirmed authority and never triggers provider I/O.
        $cache=Core::peek_public_cache(array_keys($scope));
        $current=Selection::scope(Core::settings(), true);
        if (array_diff_key($scope,$current)) return self::error(404);
        if (!$cache) return self::error(503);
        $scope=array_intersect_key($current,$scope);
        $truncated=false;
        $events=self::rangeRows($cache,$range,$tz,true,$truncated);
        return self::snapshot_response(['version'=>1,'timezone'=>$tz->getName(),
            'coverage'=>empty($cache['partial']) && !$truncated ? 'complete' : 'partial',
            'truncated'=>$truncated,'sources'=>array_values($scope),'events'=>$events],$cache,$truncated);
    }
    public static function info($req) {
        $selection=self::selection($req);
        if ($selection instanceof WP_Error) return $selection;
        [$keys,$identity]=$selection;
        $s=Core::settings();$tz=Core::display_timezone();$now=new DateTimeImmutable('now',$tz);$end=$now->modify('+'.(int)$s['months'].' months');
        $cache=Core::peek_public_cache($keys);
        if (!Selection::authorized(Core::settings(),$keys)) return self::error(404);
        $info=['name'=>$s['name'],'api_version'=>'1','sync'=>Freshness::metadata($cache),'timezone'=>$tz->getName(),'website'=>home_url('/'),'horizon_months'=>(int)$s['months'],'today'=>$now->format('Y-m-d'),'now'=>$now->format(DATE_RFC3339),'end'=>$end->setTime(0,0)->modify('+1 day')->format('Y-m-d')];
        if ($identity) {
            $scope=Selection::scope(Core::settings());
            $info['sources']=array_values($keys===null ? $scope : array_intersect_key($scope,array_flip($keys)));
        }
        $response=rest_ensure_response($info);
        if (!empty($cache['partial'])) $response->header(self::COVERAGE,'partial');
        return $response;
    }
}
