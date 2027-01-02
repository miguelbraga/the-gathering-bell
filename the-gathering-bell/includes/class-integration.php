<?php
namespace TheGatheringBell;

use \DateTimeImmutable;
use \DateTimeZone;
use \Exception;
use \RuntimeException;
use \Throwable;
use \WP_Error;

if (!defined('ABSPATH')) exit;

final class Integration {
    const OPTION = 'gathering_bell_integration_settings';
    const PAGE = 'gathering-bell-integration';
    public static function boot() {
        add_action('admin_post_gathering_bell_integration_save',[self::class,'save']);
        add_action('admin_post_gathering_bell_public_list',[self::class,'plain_page']);
        add_action('admin_post_nopriv_gathering_bell_public_list',[self::class,'plain_page']);
    }
    public static function defaults() { return ['mode'=>'dinamico','refresh'=>5,'origins'=>'']; }
    public static function validate($a) {
        if (!is_array($a) || !in_array($a['mode']??null,['dinamico','servidor'],true)) return null;
        $refresh=$a['refresh']??null;
        $list=$a['origins']??null;
        if ((!is_int($refresh) && !is_string($refresh)) || !in_array((string)$refresh,['0','1','5','10','15'],true)
            || !is_string($list) || strlen($list)>4000 || preg_match('//u',$list)!==1) return null;

        $lines=preg_split('/\r\n|\n/',$list);
        if ($lines===false) return null;
        $origins=[];
        foreach($lines as $line) {
            $line=trim($line,' ');
            if ($line==='') continue;
            if (!preg_match('~\Ahttps?://(?:[a-z0-9.-]+|\[[a-f0-9:.]+\])(?::[0-9]{1,5})?\z~i',$line)) return null;
            $origin=self::origin($line);
            if ($origin==='') return null;
            $origins[$origin]=true;
        }
        if (count($origins)>20) return null;
        return ['mode'=>$a['mode'],'refresh'=>(int)$refresh,'origins'=>implode("\n",array_keys($origins))];
    }
    public static function settings() {
        $s=get_option(self::OPTION,[]);
        return self::validate(array_replace(self::defaults(),is_array($s)?$s:[]))??self::defaults();
    }
    public static function origin($url) {
        $p=wp_parse_url($url); if(!$p||empty($p['scheme'])||empty($p['host'])) return '';
        $scheme=strtolower($p['scheme']); if(!in_array($scheme,['http','https'],true)) return '';
        $host=strtolower($p['host']);
        $port=$p['port']??null;
        if ($port!==null && ($port<1 || $port>65535)) return '';
        if (str_starts_with($host,'[') && str_ends_with($host,']')) {
            $address=substr($host,1,-1);
            if (!filter_var($address,FILTER_VALIDATE_IP,FILTER_FLAG_IPV6)) return '';
            $packed=inet_pton($address);
            $address=inet_ntop($packed);
            if (str_contains($address,'.')) {
                // Browsers serialize the last two groups of mapped addresses in hexadecimal.
                $groups=unpack('n2',substr($packed,-4));
                $address=substr($address,0,strrpos($address,':')+1).dechex($groups[1]).':'.dechex($groups[2]);
            }
            $host='['.$address.']';
        } elseif (preg_match('/\A[0-9.]+\z/',$host)) {
            if (!filter_var($host,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4)) return '';
        } elseif (strlen($host)>253 || !preg_match('/\A[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*\z/',$host)) {
            return '';
        }
        return $scheme.'://'.$host.($port!==null && !(($scheme==='https'&&$port===443)||($scheme==='http'&&$port===80))?':'.$port:'');
    }
    public static function allowed_origin($origin) {
        return is_string($origin)&&$origin!==''&&in_array($origin,array_filter(array_merge([self::origin(home_url()),self::origin(site_url()),self::origin(rest_url())],explode("\n",self::settings()['origins']))),true);
    }
    public static function mode($atts) {
        $v=is_array($atts)?($atts['carregamento']??''):'';
        return in_array($v,['dinamico','servidor'],true)?$v:self::settings()['mode'];
    }
    public static function list_args($atts,$tag) {
        $a=shortcode_atts(['limite'=>$tag==='gathering_bell_upcoming'?Core::settings()['limit']:100,'dias'=>''],is_array($atts)?$atts:[],$tag);
        return ['limit'=>max(1,min(500,is_scalar($a['limite'])?(int)$a['limite']:100)), 'days'=>max(0,min(366,is_scalar($a['dias'])?(int)$a['dias']:0))];
    }
    public static function listStyle(): void {
        $main=dirname(__DIR__).'/the-gathering-bell.php';
        wp_enqueue_style('gathering-bell-frontend',plugins_url('assets/css/frontend.css',$main),[],Core::VERSION . '-lists1');
    }
    public static function assets() {
        Freshness::asset();
        self::listStyle();
        $main=dirname(__DIR__).'/the-gathering-bell.php';
        Core::script('gathering-bell-frontend',plugins_url('assets/js/frontend.js',$main),['gathering-bell-freshness'],Core::VERSION . '-lists1');
    }
    public static function source(?array $keys=null) {
        $params=Selection::params($keys);
        if (!empty(Core::settings()['catalog']['aggregate'])) $params['include_source']='1';
        $urls=['refresh'=>self::settings()['refresh']];
        foreach (['events','upcoming','info'] as $route) {
            $url=rest_url(RestApi::NS.'/'.$route);
            $urls[$route]=$params ? add_query_arg($params,$url) : $url;
        }
        return $urls;
    }
    public static function sourceLabel(array $props): string {
        if (!isset($props['source'])) return '';
        $source=$props['source'];
        return '<span class="gathering-bell-source" style="border-inline-start:4px solid '.esc_attr($source['color']).';padding-inline-start:.4em">'.esc_html($source['name']).'</span>';
    }
    public static function listLabel(string $tag): string {
        return $tag === 'gathering_bell_upcoming'
            ? __('Upcoming events', 'the-gathering-bell')
            : __('Pastoral agenda', 'the-gathering-bell');
    }
    /** Render only the already filtered public rows, including identity when available. */
    public static function eventList(array $events): string {
        if (!$events) return '<p>'.esc_html__('No upcoming events.', 'the-gathering-bell').'</p>';
        $html = '<ul class="gathering-bell-agenda">';
        foreach ($events as $event) {
            $props = $event['extendedProps'];
            $html .= '<li><span class="gathering-bell-list-date">'.esc_html($props['dateLabel']).'</span>';
            $html .= '<strong>'.esc_html($event['title']).'</strong>'.self::sourceLabel($props);
            if ($props['location'] !== '') {
                $html .= '<span class="gathering-bell-list-place">'.esc_html($props['location']).'</span>';
            }
            $html .= '</li>';
        }
        return $html.'</ul>';
    }
    public static function fallback_url($args) {
        return add_query_arg(['action'=>'gathering_bell_public_list','limit'=>$args['limit'],'days'=>$args['days']]
            +array_intersect_key($args,Freshness::defaults()+['sources'=>null]),admin_url('admin-post.php'));
    }
    public static function fallback($args,$class='') {
        return '<div class="gathering-bell-live-fallback '.esc_attr($class).'"><a href="'.esc_url(self::fallback_url($args)).('">' . esc_html__('View the calendar as a list', 'the-gathering-bell') . '</a></div><noscript><p>' . esc_html__('Dynamic loading requires JavaScript.', 'the-gathering-bell') . '</p></noscript>');
    }
    public static function state_markup() {
        return '<p class="gathering-bell-live-status" role="status" aria-live="polite"></p><button class="gathering-bell-live-retry" type="button" hidden>' . esc_html__('Try again', 'the-gathering-bell') . '</button>';
    }
    public static function list_shortcode($atts,$tag,?array $keys=null) {
        self::assets(); $args=self::list_args($atts,$tag); $fresh=Freshness::options($atts);
        $json=wp_json_encode(['source'=>self::source($keys),'args'=>$args],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE);
        return '<section class="gathering-bell-live-list" tabindex="-1" aria-label="'.esc_attr(self::listLabel($tag)).'">'.self::state_markup().'<div class="gathering-bell-live-results"></div>'.self::fallback($args+$fresh+Selection::params($keys)).Freshness::markup($fresh,null,true).'<script type="application/json" class="gathering-bell-live-data">'.$json.'</script></section>';
    }
    public static function plain_page() {
        switch_to_locale(get_locale());
        nocache_headers(); header('Cache-Control: no-store, max-age=0, must-revalidate',true); header('Content-Type: text/html; charset=UTF-8'); header('X-Robots-Tag: noindex',true); header('X-Content-Type-Options: nosniff');
        $method=isset($_SERVER['REQUEST_METHOD']) && is_string($_SERVER['REQUEST_METHOD']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])) : 'GET';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Public read-only endpoint; list_args strictly validates scalar integer ranges.
        $args=RestApi::list_args(wp_unslash($_GET['limit']??'100'),wp_unslash($_GET['days']??'0'));
        if(!in_array($method,['GET','HEAD'],true)||$args===null){status_header(400);exit(esc_html__('Invalid request.', 'the-gathering-bell'));}
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Public read-only display parameters validated against an explicit allowlist.
        $fresh=Freshness::options(wp_unslash(array_intersect_key($_GET,Freshness::defaults())));
        try {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only selector validated against the current publication scope.
            $keys=Selection::resolve(wp_unslash(array_intersect_key($_GET,['sources'=>null,'fontes'=>null])));
        } catch (\InvalidArgumentException $e) {
            status_header($e->getCode());
            exit(esc_html__('Calendar temporarily unavailable.', 'the-gathering-bell'));
        }
        $cache=Core::public_cache($keys);
        if (!Selection::authorized(Core::settings(),$keys)) {
            status_header(404);
            exit(esc_html__('Calendar temporarily unavailable.', 'the-gathering-bell'));
        }
        $meta=Freshness::metadata($cache);
        if(!$meta) { $cache=[]; status_header(503); }
        $events=$cache?RestApi::upcoming_rows($cache,$args,time(),Core::display_timezone(),true):[];
        Freshness::asset(false);
        self::listStyle();
        echo '<!doctype html><html lang="'.esc_attr(Core::locale()).'"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . esc_html__('Pastoral agenda', 'the-gathering-bell') . '</title>';
        wp_print_styles(['gathering-bell-freshness','gathering-bell-frontend']);
        echo '</head><body><main><h1>'.esc_html(Core::settings()['name']).'</h1>';
        if(!$cache) echo ('<p>' . esc_html__('Calendar temporarily unavailable.', 'the-gathering-bell') . '</p>');
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- eventList escapes every dynamic field.
        else echo self::eventList($events);
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Freshness::markup escapes every dynamic attribute and string.
        echo Freshness::markup($fresh,$meta,false,!empty($cache['partial']));
        echo '<p><a href="'.esc_url(home_url('/')).('">' . esc_html__('Back to website', 'the-gathering-bell') . '</a></p></main></body></html>'); exit;
    }
    public static function menu() { return add_submenu_page('gathering-bell-poc',__('Integration', 'the-gathering-bell'),__('Integration', 'the-gathering-bell'),'manage_options',self::PAGE,[self::class,'page']); }
    public static function save() {
        Core::authorize_admin_post('gathering_bell_integration_save');
        // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- authorize_admin_post verifies the integration nonce. validate checks each field and preserves origin line breaks.
        $s=self::validate(wp_unslash($_POST['gathering_bell_integration']??null));
        $status='invalid';
        if ($s!==null) {
            update_option(self::OPTION,$s,false);
            $status=get_option(self::OPTION,null)===$s?'saved':'save_error';
        }
        wp_safe_redirect(add_query_arg(['page'=>self::PAGE,'gathering_bell_status'=>$status],admin_url('admin.php'))); exit;
    }
    public static function page() {
        if(!current_user_can('manage_options')) return;
        $s=self::settings();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only allowlisted notice.
        $status=is_string($_GET['gathering_bell_status']??null)?sanitize_key(wp_unslash($_GET['gathering_bell_status'])):'';
        echo ('<div class="wrap"><h1>' . esc_html__('The Gathering Bell — Integration', 'the-gathering-bell') . '</h1><p>' . esc_html__('Public read-only REST API. Never connect the private pastoral calendar.', 'the-gathering-bell') . '</p>');
        $messages = [
            'saved'=>__('Settings saved. Clear the page cache to apply changes.', 'the-gathering-bell'),
            'invalid'=>__('Invalid settings. Check the origin addresses.', 'the-gathering-bell'),
            'save_error'=>__('Could not save settings.', 'the-gathering-bell'),
        ];
        if (isset($messages[$status])) {
            $type = $status === 'saved' ? 'success' : 'error';
            $role = $status === 'saved' ? 'status' : 'alert';
            echo '<div class="notice notice-'.esc_attr($type).'" role="'.esc_attr($role).'"><p>'.esc_html($messages[$status]).'</p></div>';
        }
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="gathering_bell_integration_save">'; wp_nonce_field('gathering_bell_integration_save');
        echo ('<table class="form-table"><tbody><tr><th><label for="gathering-bell-mode">' . esc_html__('Loading method', 'the-gathering-bell') . '</label></th><td><select id="gathering-bell-mode" aria-describedby="gathering-bell-mode-help" name="gathering_bell_integration[mode]"><option value="dinamico" ').selected($s['mode'],'dinamico',false).('>' . esc_html__('Dynamic (REST API)', 'the-gathering-bell') . '</option><option value="servidor" ').selected($s['mode'],'servidor',false).('>' . esc_html__('Server (PHP)', 'the-gathering-bell') . '</option></select><p class="description" id="gathering-bell-mode-help">' . esc_html__('Dynamic loading uses the REST API and offers an HTML list without JavaScript. Server rendering includes events in the page. Exclude these pages from full-page caching.', 'the-gathering-bell') . '</p></td></tr><tr><th><label for="gathering-bell-refresh">' . esc_html__('Refresh open page', 'the-gathering-bell') . '</label></th><td><select id="gathering-bell-refresh" aria-describedby="gathering-bell-refresh-help" name="gathering_bell_integration[refresh]">');
        foreach([0,1,5,10,15] as $n) echo '<option value="'.esc_attr((string)$n).'" '.selected($s['refresh'],$n,false).'>'.($n===0?esc_html__('Disabled', 'the-gathering-bell'):esc_html($n.' min')).'</option>';
        echo ('</select><p class="description" id="gathering-bell-refresh-help">' . esc_html__('Only dynamic views refresh while the page is open.', 'the-gathering-bell') . '</p></td></tr><tr><th><label for="gathering-bell-origins">' . esc_html__('Allowed external JavaScript origins', 'the-gathering-bell') . '</label></th><td><textarea class="large-text code" rows="4" id="gathering-bell-origins" aria-describedby="gathering-bell-origin-help" maxlength="4000" name="gathering_bell_integration[origins]">').esc_textarea($s['origins']).('</textarea><p class="description" id="gathering-bell-origin-help">' . esc_html__('CORS lets browsers read public responses from the listed origins. It does not authenticate users or restrict access to the public API. The website itself is allowed. Add up to 20 origins, one per line, without paths, credentials or trailing slashes (e.g. https://example.org).', 'the-gathering-bell') . '</p></td></tr></tbody></table>');
        submit_button(__('Save integration', 'the-gathering-bell')); echo ('</form><h2>' . esc_html__('Public endpoints', 'the-gathering-bell') . '</h2><p>' . esc_html__('Open the addresses below to test real responses. The info endpoint shows the last valid cache without starting a synchronization.', 'the-gathering-bell') . '</p><p>' . esc_html__('The sources parameter can only narrow the public view. Federation exports only public calendars explicitly authorized for export. Other public events remain available through REST.', 'the-gathering-bell') . '</p><ul class="gathering-bell-endpoints">');
        foreach(['info','upcoming','events'] as $route){$url=rest_url(RestApi::NS.'/'.$route);if($route==='events'){$tz=Core::display_timezone();$today=new DateTimeImmutable('today',$tz);$url=add_query_arg(['start'=>$today->format('Y-m-d'),'end'=>$today->modify('+7 days')->format('Y-m-d')],$url);}echo '<li><a href="'.esc_url($url).'" target="_blank" rel="noopener noreferrer">'.esc_html($url).'</a></li>';}
        echo ('</ul><p>' . esc_html__('Exclude REST routes, their rest_route equivalents, the federation feed and the HTML list at admin-post.php from caches and CDNs. Check Cache-Control: no-store. Clear page caches after plugin updates and appearance or integration changes.', 'the-gathering-bell') . '</p></div>');
    }
}
