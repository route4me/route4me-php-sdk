<?php

require_once __DIR__ . '/RouteExample.php';

use Route4Me\Enum\Endpoint;
use Route4Me\Examples\RouteExample;
use Route4Me\Exception\ApiError;
use Route4Me\Route;
use Route4Me\Route4Me;

$arguments = RouteExample::arguments('ReoptimizeRoute.php ROUTE_ID remaining|all', 2, 2);
if (!in_array($arguments[1], ['remaining', 'all'], true)) {
    fwrite(STDERR, 'Choose remaining or all.' . PHP_EOL);
    exit(1);
}
$route = new Route();
Route4Me::setBaseUrl(Endpoint::BASE_URL);

try {
    $result = $route->reoptimizeRoute([
        'route_id' => $arguments[0],
        'reoptimize' => 1,
        'remaining' => $arguments[1] === 'remaining' ? 1 : 0,
        'device_type' => 'web',
    ]);
    RouteExample::complete();
} catch (ApiError $error) {
    RouteExample::failed($error);
}
