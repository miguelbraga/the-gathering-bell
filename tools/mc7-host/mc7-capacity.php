<?php
/**
 * Plugin Name: MC7 temporary capacity observer
 * Description: Private, aggregate measurements for the isolated MC7 test site.
 */
namespace TGB\MC7;

if (!defined('ABSPATH') || PHP_SAPI === 'cli' || ($_SERVER['HTTP_HOST'] ?? '') !== 'tgb-test.portasdecoimbra.pt') return;

final class Probe {
    private array $run = [];
    private array $records = [];
    private ?int $start = null;
    private bool $read = false;
    private bool $sourceWrite = false;
    private array $seen = [];
    private bool $release = false;
    private int $started;

    public function __construct(private string $directory) {
        $this->started = hrtime(true);
        add_filter('query', [$this, 'query'], PHP_INT_MAX);
        add_action('http_api_debug', [$this, 'http'], 10, 5);
        add_filter('rest_post_dispatch', [$this, 'rest'], PHP_INT_MAX, 3);
        register_shutdown_function([$this, 'finish']);
    }

    private function limits(): array {
        return ['memory' => ini_get('memory_limit'), 'seconds' => (int)ini_get('max_execution_time')];
    }

    // wpdb exposes the previous result until it flushes it after the query filter.
    private function readback(): void {
        if (!$this->read) return;
        global $wpdb;
        $this->read = false;
        $raw = $wpdb->last_result[0]->option_value ?? null;
        if (!is_string($raw) || $wpdb->last_error !== '' ||
            !str_ends_with($wpdb->last_query ?? '', "WHERE option_name = 'gathering_bell_publication'")) return;
        $this->run['row_bytes'] = strlen($raw);
        // The schema 3 cursor precedes the token and snapshots. Keep only a count.
        if ($this->sourceWrite && preg_match('/"cursor":"([a-f0-9]{32})"/', substr($raw, 0, 512), $match)) {
            $this->seen[$match[1]] = true;
            $this->run['distinct_cursors'] = count($this->seen);
        }
        if ($this->release) {
            $this->run['release_readback_ms'] = round((hrtime(true) - $this->start) / 1e6, 2);
            $this->close();
        }
    }

    private function close(): void {
        $this->run['peak_so_far_bytes'] = memory_get_peak_usage(true);
        $this->run['page_budget_used'] = $this->run['calendar'] >= 20;
        $this->run['source_budget_observed'] = $this->run['distinct_cursors'] >= 10;
        $this->records[] = $this->run;
        $this->run = [];
        $this->start = null;
        $this->release = false;
        $this->sourceWrite = false;
        $this->seen = [];
    }

    public function query($sql) {
        $this->readback();
        if (!is_string($sql) || !str_contains($sql, "'gathering_bell_publication'")) return $sql;
        $frames = array_column(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 24), 'function');
        if (!in_array('syncCatalog', $frames, true)) return $sql;
        if (in_array('acquire', $frames, true) && !in_array('replace', $frames, true)) {
            if ($this->start !== null) $this->close();
            $this->start = hrtime(true);
            $this->run = ['kind'=>'sync', 'offset_ms'=>round(($this->start-$this->started)/1e6, 2),
                'origin'=>wp_doing_cron() ? 'cron' : (in_array('sync', $frames, true) ? 'worker' :
                    (is_admin() ? 'manual' : 'on_demand')),
                'limits'=>$this->limits(), 'calendar'=>0, 'oauth'=>0, 'http_failures'=>0,
                'source_writes'=>0, 'distinct_cursors'=>0, 'max_sql_bytes'=>0, 'row_bytes'=>null, 'release_readback_ms'=>null];
        }
        if ($this->start === null) return $sql;
        $this->run['max_sql_bytes'] = max($this->run['max_sql_bytes'], strlen($sql));
        if (str_starts_with($sql, 'SELECT option_value ')) {
            $this->read = true;
        } elseif (str_starts_with($sql, 'UPDATE ')) {
            $this->release = in_array('release', $frames, true);
            if ($this->release) {
                $this->run['release_start_ms'] = round((hrtime(true)-$this->start)/1e6, 2);
            }
            $this->sourceWrite = !$this->release && !in_array('acquire', $frames, true) && !in_array('prepare', $frames, true);
            if ($this->sourceWrite) {
                ++$this->run['source_writes'];
            }
        }
        return $sql;
    }

    public function http($response, $context, $transport, $args, $url): void {
        if ($this->start === null || $context !== 'response') return;
        if ($url === 'https://oauth2.googleapis.com/token') {
            ++$this->run['oauth'];
        } elseif (str_starts_with($url, 'https://www.googleapis.com/calendar/v3/calendars/')) {
            ++$this->run['calendar'];
        } else return;
        if (is_wp_error($response) || (int)wp_remote_retrieve_response_code($response) !== 200) {
            ++$this->run['http_failures'];
        }
    }

    public function rest($response, $server, $request) {
        $this->readback();
        $route = match ($request->get_route()) {
            '/the-gathering-bell/v1/events'=>'events',
            '/the-gathering-bell/v1/upcoming'=>'upcoming',
            '/the-gathering-bell/v1/info'=>'info',
            '/the-gathering-bell/federation/v1/events'=>'federation',
            default=>null,
        };
        if ($route === null) return $response;
        $headers = $response->get_headers();
        $data = $response->get_data();
        $status = $response->get_status();
        $events = $route === 'federation' ? ($data['events'] ?? null) : $data;
        $this->records[] = ['kind'=>$route, 'status'=>$status, 'limits'=>$this->limits(),
            'events'=>$status === 200 && $route !== 'info' && is_array($events) ? count($events) : null,
            'partial'=>($headers['X-TGB-Coverage'] ?? '') === 'partial',
            'truncated'=>($headers['X-TGB-Truncated'] ?? '') === '1',
            'export_complete'=>$route === 'federation' && $status === 200 ? ($data['coverage'] ?? '') === 'complete' : null];
        return $response;
    }

    public function finish(): void {
        $this->readback();
        if ($this->start !== null) $this->close();
        if (!$this->records) return;
        $last = error_get_last();
        $record = ['utc'=>gmdate('c'), 'peak_bytes'=>memory_get_peak_usage(true),
            'request_ms'=>round((hrtime(true)-$this->started)/1e6, 2), 'limits'=>$this->limits(),
            'fatal'=>in_array($last['type'] ?? 0, [E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR], true),
            'external_object_cache'=>wp_using_ext_object_cache(), 'observations'=>$this->records];
        $file = $this->directory.'/mc7.jsonl';
        if (is_link($file) || !is_file($file) || filesize($file) >= 1048576) return;
        @file_put_contents($file, json_encode($record)."\n", FILE_APPEND | LOCK_EX);
    }
}

// Set this to the cPanel home directory before installation.
$home = realpath('/REPLACE_WITH_CPANEL_HOME');
$directory = $home ? realpath($home.'/mc7-private') : false;
$root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
if ($home && $directory && $root && dirname($directory) === $home && !is_link($directory.'/mc7.jsonl') &&
    !str_starts_with($root.'/', $directory.'/') && !str_contains($directory.'/', '/public_html/') &&
    !str_starts_with($directory.'/', $root.'/') && !str_starts_with($directory.'/', realpath(ABSPATH).'/') &&
    (fileperms($directory) & 0077) === 0 && is_file($directory.'/mc7.jsonl') &&
    (fileperms($directory.'/mc7.jsonl') & 0077) === 0) {
    new Probe($directory);
}
