<?php
namespace TheGatheringBell;

use \DateTimeImmutable;
use \DateTimeZone;
use \Exception;
use \RuntimeException;
use \Throwable;
use \WP_Error;

if (!defined('ABSPATH')) exit;

/** Public freshness describes only the snapshot actually served, never an attempt. */
final class Freshness {
    const HEADER = 'X-TGB-Sync';
    public static function defaults() { return ['atualizacao'=>'sim','estado'=>'sim','formato_atualizacao'=>'absoluto','alinhamento_atualizacao'=>'direita']; }
    public static function fields() {
        return [
            'atualizacao'=>[__('Show last synchronization', 'the-gathering-bell'),['sim'=>__('Yes', 'the-gathering-bell'),'nao'=>__('No', 'the-gathering-bell')]],
            'estado'=>[__('Show information status', 'the-gathering-bell'),['sim'=>__('Yes', 'the-gathering-bell'),'nao'=>__('No', 'the-gathering-bell')]],
            'formato_atualizacao'=>[__('Time format', 'the-gathering-bell'),['absoluto'=>__('Date and time', 'the-gathering-bell'),'relativo'=>__('Elapsed time', 'the-gathering-bell'),'ambos'=>__('Date, time and elapsed time', 'the-gathering-bell')]],
            'alinhamento_atualizacao'=>[__('Alignment', 'the-gathering-bell'),['esquerda'=>__('Left', 'the-gathering-bell'),'centro'=>__('Center', 'the-gathering-bell'),'direita'=>__('Right', 'the-gathering-bell')]]
        ];
    }
    public static function options($atts=[], $base=null) {
        $base=$base??Display::settings(); $out=[];
        foreach(self::fields() as $key=>$field) {
            $v=is_array($atts)?($atts[$key]??null):null;
            $d=$base[$key]??self::defaults()[$key];
            $out[$key]=is_string($v)&&isset($field[1][$v])?$v:(is_string($d)&&isset($field[1][$d])?$d:self::defaults()[$key]);
        }
        return $out;
    }
    public static function metadata($cache,$now=null) {
        if (!$cache || !is_int($cache['at']??null) || $cache['at']<=0) return null;
        $now=$now??time(); $s=Core::settings(); $age=max(0,$now-$cache['at']);
        $fresh=(int)$s['interval']*60; $valid=(int)$s['max_age']*60;
        if($cache['at']>$now || $age >= $valid) return null;
        $dt=(new DateTimeImmutable('@'.$cache['at']))->setTimezone(Core::display_timezone());
        $label = sprintf(
            /* translators: 1: Localized date, 2: Localized time. */
            __('%1$s at %2$s', 'the-gathering-bell'),
            wp_date(Core::date_format(),$cache['at'],Core::display_timezone()), wp_date(Core::time_format(),$cache['at'],Core::display_timezone())
        );
        return ['at'=>$dt->format(DATE_RFC3339),'label'=>$label,'age'=>$age,'fresh_for'=>$fresh,'valid_for'=>$valid,'state'=>$age<$fresh?'fresh':'stale'];
    }
    public static function relative($age) {
        $minutes=intdiv(max(0,(int)$age),60);
        if($minutes===0) return __('less than 1 minute ago', 'the-gathering-bell');
        return sprintf(
            /* translators: %d: Number of minutes elapsed. */
            _n('%d minute ago','%d minutes ago',$minutes,'the-gathering-bell'),$minutes
        );
    }
    public static function markup($opts,$meta=null,$dynamic=false,$partial=false) {
        $notice = $partial && $meta ? '<p class="gathering-bell-coverage" role="status">'.
            esc_html__('Some calendars are unavailable. This view may be incomplete.', 'the-gathering-bell').'</p>' : '';
        // Keep snapshot metadata even when the optional visual footer is disabled.
        $hidden = $dynamic || ($opts['atualizacao']==='nao' && $opts['estado']==='nao');
        $date=''; $state=''; $class='unavailable';
        if($meta) {
            $relative=self::relative($meta['age']); $class=$meta['state'];
            if($opts['atualizacao']==='sim') {
                $relative_label = sprintf(
                    /* translators: %s: Localized elapsed time, for example 5 minutes ago. */
                    __('Updated %s', 'the-gathering-bell'),$relative
                );
                $absolute_label = sprintf(
                    /* translators: %s: Localized date and time of the last successful synchronization. */
                    __('Last synchronization: %s', 'the-gathering-bell'),$meta['label']
                );
                $date=$opts['formato_atualizacao']==='relativo'?$relative_label:$absolute_label.($opts['formato_atualizacao']==='ambos'?' ('.$relative.')':'');
            }
            if($opts['estado']==='sim') $state=$class==='fresh'?__('Information up to date.', 'the-gathering-bell'):__('Awaiting calendar update.', 'the-gathering-bell');
        } elseif(!$dynamic) {
            if($opts['atualizacao']==='sim') $date=__('Last synchronization date unavailable.', 'the-gathering-bell');
            if($opts['estado']==='sim') $state=__('Update status unavailable.', 'the-gathering-bell');
        }
        return $notice.'<div class="gathering-bell-freshness gathering-bell-freshness-'.esc_attr($opts['alinhamento_atualizacao']).'" data-state="'.esc_attr($class).'" data-options="'.esc_attr(wp_json_encode($opts)).'" data-snapshot="'.esc_attr(wp_json_encode($meta)).'"'.($hidden?' hidden':'').'><span class="gathering-bell-freshness-date">'.esc_html($date).'</span><span class="gathering-bell-freshness-state">'.esc_html($state).'</span></div>';
    }
    public static function asset($script=true) {
        $main=dirname(__DIR__).'/the-gathering-bell.php';
        wp_enqueue_style('gathering-bell-freshness',plugins_url('assets/css/freshness.css',$main),[],Core::VERSION);
        if($script) Core::script('gathering-bell-freshness',plugins_url('assets/js/freshness.js',$main),[],Core::VERSION . '-focus1');
    }
    public static function admin_fields($s) {
        foreach(self::fields() as $key=>$field) {
            echo '<tr><th><label for="gathering-bell-d-'.esc_attr($key).'">'.esc_html($field[0]).'</label></th><td><select id="gathering-bell-d-'.esc_attr($key).'" name="gathering_bell_display['.esc_attr($key).']">';
            foreach($field[1] as $v=>$label) echo '<option value="'.esc_attr($v).'" '.selected($s[$key],$v,false).'>'.esc_html($label).'</option>';
            echo '</select></td></tr>';
        }
    }
    public static function generator_fields() {
        $html=('<fieldset><legend>' . esc_html__('Update information', 'the-gathering-bell') . '</legend>');
        foreach(self::fields() as $key=>$field) {
            $html.='<p><label for="gathering-bell-gen-'.esc_attr($key).'">'.esc_html($field[0]).'</label><br><select id="gathering-bell-gen-'.esc_attr($key).('"><option value="">' . esc_html__('Default', 'the-gathering-bell') . '</option>');
            foreach($field[1] as $v=>$label) $html.='<option value="'.esc_attr($v).'">'.esc_html($label).'</option>';
            $html.='</select></p>';
        }
        return $html.'</fieldset>';
    }
}
