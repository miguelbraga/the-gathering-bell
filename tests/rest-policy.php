<?php
use TheGatheringBell\RestApi;

define('ABSPATH', __DIR__.'/');
require __DIR__.'/../the-gathering-bell/includes/class-rest-api.php';

$routes = [];
function register_rest_route($namespace, $path, $args) {
    $GLOBALS['routes'][] = '/'.$namespace.$path;
}
RestApi::routes();
RestApi::exportRoute();
$expected = [
    '/the-gathering-bell/v1/events', '/the-gathering-bell/v1/upcoming',
    '/the-gathering-bell/v1/info', '/the-gathering-bell/federation/v1/events',
];
if ($routes !== $expected) throw new RuntimeException('Unexpected registered routes');

$checks = 0;
function verifyPolicy(string $path, bool $owned): void {
    $request = new class($path) {
        public function __construct(private string $path) {}
        public function get_route() { return $this->path; }
    };
    $response = new class {
        public array $headers = [];
        public function header($name, $value) { $this->headers[$name] = $value; }
    };
    $headers = $owned ? ['Cache-Control'=>'no-store, max-age=0, must-revalidate'] : [];
    if (RestApi::ours($request) !== $owned || RestApi::headers($response, null, $request) !== $response
        || $response->headers !== $headers) {
        throw new RuntimeException('Incorrect response policy for '.$path);
    }
    ++$GLOBALS['checks'];
}
foreach ($routes as $path) {
    verifyPolicy($path, true);
    verifyPolicy(strtoupper($path), true);
    verifyPolicy(substr($path, 0, strrpos($path, '/') + 1).strtoupper(basename($path)), true);
}
foreach ([
    '/agenda-paroquial/v1/events', '/the-gathering-bell-extra/v1/events',
    '/the-gathering-bell/v2/info', '/the-gathering-bell/v1/other',
    '/the-gathering-bell/v1/events/extra', '/the-gathering-bell/v1/events-other',
    '/the-gathering-bell/federation/v1/info', '/the-gathering-bell/federation/v1/events/extra',
    '/the-gathering-bell/federation/v2/events', '/wp/v2/posts',
] as $path) {
    verifyPolicy($path, false);
}
echo "PASS REST-policy $checks checks\n";
