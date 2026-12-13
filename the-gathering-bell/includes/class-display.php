<?php
namespace TheGatheringBell;

use \DateTimeImmutable;
use \DateTimeZone;
use \Exception;
use \RuntimeException;
use \Throwable;
use \WP_Error;

if (!defined('ABSPATH')) exit;

final class Display {
    const OPTION = 'gathering_bell_display_settings';
    const FC = '7.1.5';
    const PAGE = 'gathering-bell-display';
    public static function boot() {
        add_shortcode('gathering_bell_calendar', [self::class,'shortcode']);
        if (Core::migrated() && !shortcode_exists('calendario_paroquial')) add_shortcode('calendario_paroquial',[self::class,'shortcode']);
        add_action('admin_post_gathering_bell_display_save', [self::class,'save']);
    }
    public static function menu() {
        add_submenu_page('gathering-bell-poc',__('Appearance', 'the-gathering-bell'),__('Appearance', 'the-gathering-bell'),'manage_options',self::PAGE,[self::class,'page']);
    }
    public static function defaults() {
        return ['view'=>'mes','mobile'=>'lista','color'=>'#487ca9','radius'=>4,'font'=>14,'times'=>1,'places'=>1,'design'=>'classic/default']+Freshness::defaults();
    }
    public static function validate($a) {
        if (!is_array($a)) return null;
        foreach (['view','mobile','color','radius','font'] as $k) if (!isset($a[$k]) || !is_scalar($a[$k])) return null;
        if (!in_array($a['view'],['mes','semana','dia','lista'],true) || !in_array($a['mobile'],['lista','mes','igual'],true)) return null;
        if (!preg_match('/^#[0-9a-fA-F]{6}$/D',(string)$a['color'])) return null;
        foreach (['radius','font'] as $k) if (!preg_match('/^\d{1,2}$/D',(string)$a[$k])) return null;
        $r=(int)$a['radius']; $f=(int)$a['font'];
        if ($r<0 || $r>12 || $f<12 || $f>18) return null;
        $design=$a['design']??'classic/default';
        if (!is_string($design)||!isset(self::designs()[$design])) return null;
        return ['design'=>$design,'view'=>$a['view'],'mobile'=>$a['mobile'],'color'=>strtolower($a['color']),'radius'=>$r,'font'=>$f,'times'=>($a['times']??'')==='1' || ($a['times']??0)===1 ? 1:0,'places'=>($a['places']??'')==='1' || ($a['places']??0)===1 ? 1:0]+Freshness::options($a,Freshness::defaults());
    }
    public static function settings() {
        $a=get_option(self::OPTION,[]);
        return self::validate(array_replace(self::defaults(),is_array($a)?$a:[])) ?? self::defaults();
    }
    public static function options($atts) {
        $s=self::settings();
        $a=shortcode_atts(['vista'=>$s['view'],'mobile'=>$s['mobile'],'altura'=>'auto','navegacao'=>'sim','seletor_vistas'=>'sim','detalhes'=>'sim'], $atts,'gathering_bell_calendar');
        $views=['mes'=>'dayGridMonth','semana'=>'timeGridWeek','dia'=>'timeGridDay','lista'=>'listMonth'];
        $height=is_scalar($a['altura']) && preg_match('/^\d{3,4}$/D',(string)$a['altura']) ? max(300,min(1200,(int)$a['altura'])):'auto';
        $view=is_string($a['vista'])?($views[$a['vista']]??$views[$s['view']]):$views[$s['view']];
        $mobile=is_string($a['mobile']) && in_array($a['mobile'],['mes','lista','igual'],true)?$a['mobile']:$s['mobile'];
        return ['design'=>$s['design'],'view'=>$view,'mobile'=>$mobile==='igual'?$view:$views[$mobile],'height'=>$height,'navigation'=>$a['navegacao']!=='nao','switcher'=>$a['seletor_vistas']!=='nao','details'=>$a['detalhes']!=='nao','color'=>$s['color'],'radius'=>$s['radius'],'font'=>$s['font'],'times'=>(bool)$s['times'],'places'=>(bool)$s['places']];
    }
    private static function url($file) { return plugins_url('assets/'.$file,dirname(__DIR__).'/the-gathering-bell.php'); }
    private static function dir() { return dirname(__DIR__).'/assets/vendor/'; }
    public static function designs() {
        return [
          'classic/default'=>__('Classic — original', 'the-gathering-bell'),
          'breezy/amber'=>__('Breezy — Amber', 'the-gathering-bell'),'breezy/emerald'=>__('Breezy — Emerald', 'the-gathering-bell'),'breezy/indigo'=>__('Breezy — Indigo', 'the-gathering-bell'),'breezy/rose'=>__('Breezy — Rose', 'the-gathering-bell'),
          'forma/blue'=>__('Forma — Blue', 'the-gathering-bell'),'forma/green'=>__('Forma — Green', 'the-gathering-bell'),'forma/purple'=>__('Forma — Purple', 'the-gathering-bell'),'forma/red'=>__('Forma — Red', 'the-gathering-bell'),
          'monarch/blue'=>__('Monarch — Blue', 'the-gathering-bell'),'monarch/green'=>__('Monarch — Green', 'the-gathering-bell'),'monarch/purple'=>__('Monarch — Purple', 'the-gathering-bell'),'monarch/red'=>__('Monarch — Red', 'the-gathering-bell'),'monarch/yellow'=>__('Monarch — Yellow', 'the-gathering-bell'),
          'pulse/blue'=>__('Pulse — Blue', 'the-gathering-bell'),'pulse/green'=>__('Pulse — Green', 'the-gathering-bell'),'pulse/purple'=>__('Pulse — Purple', 'the-gathering-bell'),'pulse/red'=>__('Pulse — Red', 'the-gathering-bell'),
        ];
    }
    public static function asset_paths($design) {
        if (!isset(self::designs()[$design])) $design='classic/default';
        [$theme,$palette]=explode('/',$design);
        $base='fullcalendar/'; $t=$base.'themes/'.$theme.'/';
        return ['core'=>$base.'fullcalendar.global.js','locale'=>$base.'locales-all/global.js','skeleton'=>$base.'skeleton.css','theme_js'=>$t.'global.js','theme_css'=>$t.'theme.css','palette'=>$t.($theme==='classic'?'palette.css':'palettes/'.$palette.'.css')];
    }
    public static function ready($design=null) {
        foreach(self::asset_paths($design??self::settings()['design']) as $path) {
            $p=self::dir().$path;
            if (!is_file($p)||!is_readable($p)||filesize($p)<100) return false;
        }
        return true;
    }
    private static function redirect($status) {
        wp_safe_redirect(add_query_arg(['page'=>self::PAGE,'gathering_bell_display_status'=>$status],admin_url('admin.php'))); exit;
    }
    public static function save() {
        if (!current_user_can('manage_options')) wp_die(esc_html__('Permission denied.', 'the-gathering-bell'), '', ['response'=>403]);
        check_admin_referer('gathering_bell_display_save');
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Strict per-field validation including enum and numeric bounds.
        $s=self::validate(wp_unslash($_POST['gathering_bell_display']??[]));
        if ($s===null) self::redirect('invalid');
        update_option(self::OPTION,$s,false);
        self::redirect(self::settings()===$s?'saved':'save_error');
    }
    public static function text_color($hex) {
        $vals=[]; foreach ([1,3,5] as $i) { $v=hexdec(substr($hex,$i,2))/255; $vals[]=$v<=.04045?$v/12.92:pow(($v+.055)/1.055,2.4); }
        $l=.2126*$vals[0]+.7152*$vals[1]+.0722*$vals[2];
        return 1.05/($l+.05) >= ($l+.05)/.05 ? '#ffffff':'#000000';
    }
    public static function payload($cache,$tz,$now,$opts) {
        $today=(new DateTimeImmutable('@'.$now))->setTimezone($tz)->setTime(0,0);
        // Derive upper limit from last successful snapshot, not from a later page visit.
        $months=(int)Core::settings()['months'];
        $until=(new DateTimeImmutable('@'.$cache['at']))->setTimezone($tz)->modify('+'.$months.' months');
        $events=[];
        foreach($cache['events'] as $e) {
            if (!is_array($e)||!isset($e['title'],$e['start'],$e['end'],$e['all_day'],$e['location'])||!is_string($e['title'])||!is_string($e['location'])||!is_int($e['start'])||!is_int($e['end'])||$e['end']<=$now||$e['end']<=$e['start']||$e['start']>=$until->getTimestamp()) continue;
            $s=(new DateTimeImmutable('@'.$e['start']))->setTimezone($tz);
            $f=(new DateTimeImmutable('@'.$e['end']))->setTimezone($tz);
            $all=(bool)$e['all_day'];
            $date=wp_date(Core::date_format(),$s->getTimestamp(),$tz);
            if($all) { $last=wp_date(Core::date_format(),$f->getTimestamp()-1,$tz); $date.=($last!==$date?__(' to ', 'the-gathering-bell').$last:'').__(' · All day', 'the-gathering-bell'); }
            else { $date.=' · '.wp_date(Core::time_format(),$s->getTimestamp(),$tz).' – '.($s->format('Y-m-d')!==$f->format('Y-m-d')?wp_date(Core::date_format(),$f->getTimestamp(),$tz).' ':'').wp_date(Core::time_format(),$f->getTimestamp(),$tz); }
            $events[]=['id'=>$e['public_id']??('ap-'.count($events)),'title'=>$e['title'],'start'=>$s->format($all?'Y-m-d':DATE_RFC3339),'end'=>$f->format($all?'Y-m-d':DATE_RFC3339),'allDay'=>$all,'extendedProps'=>['location'=>$e['location'],'dateLabel'=>$date]];
        }
        // FullCalendar 7 uses named zones; fixed WP offset uses a UTC wall-clock projection.
        $zone=$tz->getName(); $fixed=preg_match('/^[+-]\d{2}:\d{2}$/D',$zone)===1;
        if($fixed) foreach($events as &$e) { if(!$e['allDay']) { $e['start']=substr($e['start'],0,19).'Z'; $e['end']=substr($e['end'],0,19).'Z'; } } unset($e);
        $opts['textColor']=self::text_color($opts['color']);
        return ['options'=>$opts,'events'=>$events,'timezone'=>$fixed?'UTC':$zone,'zoneLabel'=>$zone,'today'=>$today->format('Y-m-d'),'now'=>$fixed?(new DateTimeImmutable('@'.$now))->setTimezone($tz)->format('Y-m-d\TH:i:s\Z'):(new DateTimeImmutable('@'.$now))->format(DATE_RFC3339),'end'=>$until->setTime(0,0)->modify('+1 day')->format('Y-m-d'),'through'=>wp_date(Core::date_format().' '.Core::time_format(),$until->getTimestamp(),$tz)];
    }
    public static function shortcode($atts=[],$content=null,$tag='') {
        $atts=Core::attributes($atts);
        $dynamic=Integration::mode($atts)==='dinamico';
        $fresh=Freshness::options($atts); Freshness::asset();
        $footer=Freshness::markup($fresh,null,true);
        if($dynamic) {
            Integration::assets();
            $opts=self::options($atts); $opts['textColor']=self::text_color($opts['color']);
            $p=['options'=>$opts,'source'=>Integration::source()];
            $fallback=Integration::fallback(['limit'=>500,'days'=>0]+$fresh,'gathering-bell-calendar-fallback');
        } else {
            Core::prevent_page_cache();
            $cache=Core::public_cache();
            $meta=Freshness::metadata($cache);
            if (!$meta) $cache=[];
            $footer=Freshness::markup($fresh,$meta);
            if (!$cache) return ('<div class="gathering-bell-server-list"><p class="gathering-bell-agenda">' . esc_html__('Calendar temporarily unavailable.', 'the-gathering-bell') . '</p>').$footer.'</div>';
            $p=self::payload($cache,Core::display_timezone(),time(),self::options($atts));
            $fallback='<div class="gathering-bell-calendar-fallback">';
            if (!$p['events']) $fallback.=('<p>' . esc_html__('No upcoming events.', 'the-gathering-bell') . '</p>');
            else { $fallback.='<ul class="gathering-bell-agenda">'; foreach(array_slice($p['events'],0,500) as $e) { $x=$e['extendedProps']; $fallback.='<li><strong>'.esc_html($e['title']).'</strong><br><span>'.esc_html($x['dateLabel']).'</span>'.($x['location']!==''?'<br><span>'.esc_html($x['location']).'</span>':'').'</li>'; } $fallback.='</ul>'; if(count($p['events'])>500) $fallback.=('<p>' . esc_html__('Showing the first 500 events.', 'the-gathering-bell') . '</p>'); }
            $fallback.='</div>';
        }
        $assets=self::asset_paths($p['options']['design']);
        if (!self::ready($p['options']['design'])) return $dynamic?Integration::list_shortcode(['limite'=>500]+$fresh,'gathering_bell_agenda'):'<div class="gathering-bell-server-list">'.$fallback.$footer.'</div>';
        wp_enqueue_style('gathering-bell-fc-skeleton',self::url('vendor/'.$assets['skeleton']),[],self::FC);
        wp_enqueue_style('gathering-bell-fc-theme',self::url('vendor/'.$assets['theme_css']),['gathering-bell-fc-skeleton'],self::FC);
        wp_enqueue_style('gathering-bell-fc-palette',self::url('vendor/'.$assets['palette']),['gathering-bell-fc-theme'],self::FC);
        wp_enqueue_style('gathering-bell-calendar-style',self::url('css/calendar.css'),['gathering-bell-fc-palette'],Core::VERSION . '-list2');
        wp_enqueue_script('gathering-bell-fc-standard',self::url('vendor/'.$assets['core']),[],self::FC,true);
        wp_enqueue_script('gathering-bell-fc-locales',self::url('vendor/'.$assets['locale']),['gathering-bell-fc-standard'],self::FC,true);
        wp_enqueue_script('gathering-bell-fc-theme',self::url('vendor/'.$assets['theme_js']),['gathering-bell-fc-standard'],self::FC,true);
        Core::script('gathering-bell-calendar-view',self::url('js/calendar.js'),array_merge(['gathering-bell-fc-locales','gathering-bell-fc-theme','gathering-bell-freshness'],$dynamic?['gathering-bell-frontend']:[]),Core::VERSION . '-list1');
        $p['locale']=Core::locale();
        $p['hour12']=!preg_match('/[HG]/',Core::time_format());
        $json=wp_json_encode($p,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE);
        if (!is_string($json)) return '<div class="gathering-bell-server-list">'.$fallback.$footer.'</div>';
        return ('<section class="gathering-bell-calendar" tabindex="-1" aria-label="' . esc_attr__('Pastoral calendar', 'the-gathering-bell') . '"><p class="gathering-bell-calendar-zone">').($dynamic?'':esc_html__('Time zone: ', 'the-gathering-bell').esc_html($p['zoneLabel']).esc_html__(' · Upcoming events through ', 'the-gathering-bell').esc_html($p['through'])).'</p>'.($dynamic?Integration::state_markup():'').'<div class="gathering-bell-calendar-mount" hidden></div>'.$fallback.$footer.'<script type="application/json" class="gathering-bell-calendar-data">'.$json.('</script><dialog class="gathering-bell-event-dialog" aria-label="' . esc_attr__('Event details', 'the-gathering-bell') . '"><form method="dialog"><button type="submit" class="gathering-bell-close" autofocus>' . esc_html__('Close', 'the-gathering-bell') . '</button></form><h3 class="gathering-bell-event-title"></h3><p class="gathering-bell-event-date"></p><p class="gathering-bell-event-location"></p></dialog></section>');
    }
    public static function generator_fields() {
        return ('<div id="gathering-bell-calendar-options" hidden><p><label for="gathering-bell-gen-view">' . esc_html__('Initial view', 'the-gathering-bell') . '</label><br><select id="gathering-bell-gen-view"><option value="">' . esc_html__('Default', 'the-gathering-bell') . '</option><option value="mes">' . esc_html__('Monthly', 'the-gathering-bell') . '</option><option value="semana">' . esc_html__('Weekly', 'the-gathering-bell') . '</option><option value="dia">' . esc_html__('Daily', 'the-gathering-bell') . '</option><option value="lista">' . esc_html__('List', 'the-gathering-bell') . '</option></select></p><p><label for="gathering-bell-gen-mobile">' . esc_html__('Mobile view', 'the-gathering-bell') . '</label><br><select id="gathering-bell-gen-mobile"><option value="">' . esc_html__('Default', 'the-gathering-bell') . '</option><option value="lista">' . esc_html__('List', 'the-gathering-bell') . '</option><option value="mes">' . esc_html__('Monthly', 'the-gathering-bell') . '</option><option value="igual">' . esc_html__('Same as desktop', 'the-gathering-bell') . '</option></select></p><p><label for="gathering-bell-gen-height">' . esc_html__('Height (px, optional)', 'the-gathering-bell') . '</label><br><input id="gathering-bell-gen-height" type="number" min="300" max="1200" placeholder="' . esc_attr__('Automatic', 'the-gathering-bell') . '"></p><p><label><input id="gathering-bell-gen-nav" type="checkbox" checked> ' . esc_html__('Navigation', 'the-gathering-bell') . '</label><br><label><input id="gathering-bell-gen-switch" type="checkbox" checked> ' . esc_html__('View selector', 'the-gathering-bell') . '</label><br><label><input id="gathering-bell-gen-details" type="checkbox" checked> ' . esc_html__('Event details', 'the-gathering-bell') . '</label></p></div>');
    }
    public static function page() {
        if (!current_user_can('manage_options')) return;
        $s=self::settings(); $ready=self::ready();
        echo ('<div class="wrap"><h1>' . esc_html__('The Gathering Bell — Appearance', 'the-gathering-bell') . '</h1><p>' . esc_html__('Version', 'the-gathering-bell') . ' ').esc_html(Core::VERSION).(esc_html__(' · One calendar for publication', 'the-gathering-bell') . '</p>');
        $msg=['saved'=>__('Settings saved. Clear the page cache to apply changes.', 'the-gathering-bell'),'invalid'=>__('Invalid settings.', 'the-gathering-bell'),'save_error'=>__('Could not save settings.', 'the-gathering-bell')];
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only allowlisted notice.
        $status=is_string($_GET['gathering_bell_display_status']??null)?sanitize_key(wp_unslash($_GET['gathering_bell_display_status'])):'';
        if(isset($msg[$status])) echo '<div class="notice notice-info"><p>'.esc_html($msg[$status]).'</p></div>';
        echo ('<h2>' . esc_html__('Local libraries', 'the-gathering-bell') . '</h2><p>FullCalendar Standard ').esc_html(self::FC).(' ' . esc_html__('included in the ZIP with five themes, palettes and translations. Status:', 'the-gathering-bell') . ' <strong>').($ready?esc_html__('Files present', 'the-gathering-bell'):esc_html__('Files missing — reinstall the ZIP', 'the-gathering-bell')).('</strong>.</p><p>' . esc_html__('No library downloads are required. If files are missing, an HTML list is shown. The custom event color overrides the palette event color.', 'the-gathering-bell') . '</p><h2>' . esc_html__('Appearance preferences', 'the-gathering-bell') . '</h2><form method="post" action="').esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="gathering_bell_display_save">'; wp_nonce_field('gathering_bell_display_save');
        echo '<table class="form-table"><tbody>';
        foreach(['view'=>[__('Initial view', 'the-gathering-bell'),['mes'=>__('Monthly', 'the-gathering-bell'),'semana'=>__('Weekly', 'the-gathering-bell'),'dia'=>__('Daily', 'the-gathering-bell'),'lista'=>__('List', 'the-gathering-bell')]],'mobile'=>[__('Mobile view', 'the-gathering-bell'),['lista'=>__('List', 'the-gathering-bell'),'mes'=>__('Monthly', 'the-gathering-bell'),'igual'=>__('Same as desktop', 'the-gathering-bell')]]] as $k=>$field) { echo '<tr><th><label for="gathering-bell-d-'.esc_attr($k).'">'.esc_html($field[0]).'</label></th><td><select id="gathering-bell-d-'.esc_attr($k).'" name="gathering_bell_display['.esc_attr($k).']">'; foreach($field[1] as $v=>$label) echo '<option value="'.esc_attr($v).'" '.selected($s[$k],$v,false).'>'.esc_html($label).'</option>'; echo '</select></td></tr>'; }
        echo ('<tr><th><label for="gathering-bell-d-design">' . esc_html__('Theme and palette', 'the-gathering-bell') . '</label></th><td><select id="gathering-bell-d-design" name="gathering_bell_display[design]">');
        foreach(self::designs() as $v=>$label) echo '<option value="'.esc_attr($v).'" '.selected($s['design'],$v,false).'>'.esc_html($label).'</option>';
        echo ('</select><p class="description">' . esc_html__('The palette defines calendar elements; the main color below customizes events.', 'the-gathering-bell') . '</p></td></tr>');
        echo ('<tr><th><label for="gathering-bell-d-color">' . esc_html__('Main color', 'the-gathering-bell') . '</label></th><td><input id="gathering-bell-d-color" type="color" name="gathering_bell_display[color]" value="').esc_attr($s['color']).'"></td></tr>';
        foreach(['radius'=>[__('Corner radius (px)', 'the-gathering-bell'),0,12],'font'=>[__('Text size (px)', 'the-gathering-bell'),12,18]] as $k=>$field) echo '<tr><th><label for="gathering-bell-d-'.esc_attr($k).'">'.esc_html($field[0]).'</label></th><td><input id="gathering-bell-d-'.esc_attr($k).'" type="number" required min="'.(int)$field[1].'" max="'.(int)$field[2].'" name="gathering_bell_display['.esc_attr($k).']" value="'.(int)$s[$k].'"></td></tr>';
        foreach(['times'=>__('Show times on calendar events', 'the-gathering-bell'),'places'=>__('Show location in list view', 'the-gathering-bell')] as $k=>$label) echo '<tr><th>'.esc_html($label).'</th><td><label><input type="checkbox" name="gathering_bell_display['.esc_attr($k).']" value="1" '.checked($s[$k],1,false).('> ' . esc_html__('Enabled', 'the-gathering-bell') . '</label></td></tr>');
        echo ('<tr><th colspan="2"><h2>' . esc_html__('Update information', 'the-gathering-bell') . '</h2></th></tr>'); Freshness::admin_fields($s);
        echo '</tbody></table>'; submit_button(__('Save appearance', 'the-gathering-bell')); echo ('</form><p>' . esc_html__('Shortcode:', 'the-gathering-bell') . ' <code>[gathering_bell_calendar]</code>' . esc_html__('. The time zone and horizon are configured in Settings. In server mode, exclude pages from full-page caching. In dynamic mode, exclude endpoints and clear page caches after appearance changes.', 'the-gathering-bell') . '</p></div>');
    }
}
