<?php
// CLI only. Reuse the isolated catalog and provider fixtures, never a live site.
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/../../tests/mc4.php';
require __DIR__.'/mc7-capacity.php';

function wp_doing_cron() { return true; }
function is_admin() { return false; }
function wp_using_ext_object_cache() { return false; }

class ObservedDB extends FixtureDB {
    public $last_query, $last_result = [], $maximum = 0;
    public function __construct(private $probe) {}
    private function observe($query) {
        [$sql, $args] = $query;
        foreach ($args as $value) {
            $sql = preg_replace_callback('/%s/', fn()=>"'".addslashes($value)."'", $sql, 1);
        }
        check($this->probe->query($sql) === $sql, 'query unchanged');
        $this->last_query = $sql;
        $this->last_result = [];
        $this->maximum = max($this->maximum, strlen($sql));
    }
    function get_var($query) {
        $this->observe($query);
        $value = parent::get_var($query);
        $this->last_result = [(object)['option_value'=>$value]];
        return $value;
    }
    function query($query) {
        $this->observe($query);
        return parent::query($query);
    }
}

$directory = sys_get_temp_dir().'/mc7-'.bin2hex(random_bytes(12));
mkdir($directory, 0700);
$file = $directory.'/mc7.jsonl';
touch($file);
try {
    calendars(3);
    $probe = new TGB\MC7\Probe($directory);
    $wpdb = new ObservedDB($probe);
    $during_fetch = function() use ($probe) {
        $probe->http(['code'=>200], 'response', null, ['secret'], 'https://oauth2.googleapis.com/token');
        $probe->http(['code'=>200], 'response', null, [], 'https://www.googleapis.com/calendar/v3/calendars/secret/events');
        $probe->http(['code'=>403], 'response', null, [], 'https://www.googleapis.com/calendar/v3/calendars/secret/events');
        $probe->http(['code'=>200], 'response', null, [], 'https://example.org/');
    };
    TheGatheringBell\Core::sync();
    $size = strlen($store[TheGatheringBell\Publication::OPTION]);
    $response = new class {
        function get_headers() { return ['X-TGB-Truncated'=>'1']; }
        function get_data() { return ['events'=>['secret'], 'coverage'=>'partial']; }
        function get_status() { return 200; }
    };
    $request = new class {
        function get_route() { return '/the-gathering-bell/federation/v1/events'; }
    };
    check($probe->rest($response, null, $request) === $response, 'response unchanged');
    $probe->finish();
    $log = file_get_contents($file);
    [$sync,$rest] = json_decode($log, true, 512, JSON_THROW_ON_ERROR)['observations'];
    check($sync['origin']==='cron' && $sync['distinct_cursors']===3 && $sync['source_writes']===3, 'rotation');
    check($sync['row_bytes']===$size && $sync['max_sql_bytes']===$wpdb->maximum, 'sizes');
    check($sync['release_readback_ms']!==null && $sync['calendar']===2 && $sync['oauth']===1 && $sync['http_failures']===1, 'hooks');
    check($rest['events']===1 && $rest['truncated'] && !$rest['partial'] && !$rest['export_complete'], 'coverage');
    check(!str_contains($log,'secret') && !str_contains($log,'example.org') && !str_contains($log,'UPDATE'), 'privacy');
    echo "PASS MC7 observer\n";
} finally {
    unlink($file);
    rmdir($directory);
}
