<?php

namespace Route4Me;

$root = realpath(dirname(__FILE__) . '/../../');
require $root . '/vendor/autoload.php';

// Set the api key in the Route4Me class
Route4Me::setApiKey(getenv('ROUTE4ME_API_KEY') ?: Constants::API_KEY);

$route = new Route();

// Run php examples/Routes/GetRoutePathPointsCompressed.php ROUTE_ID.
// Without an ID, keep the example's original random route selection.
$route_id = PHP_SAPI === 'cli' && isset($argv[1]) ? $argv[1] : $route->getRandomRouteId(0, 10);
assert(!is_null($route_id), 'Cannot retrieve a random route ID');

// Request the compressed path from each destination to the next.
$params = [
    'route_path_output' => 'Points',
    'compress_path_points' => true,
    'route_id' => $route_id,
];

$routeResults = (array)$route->getRoutePoints($params);

if (isset($routeResults['addresses'])) {
    foreach ($routeResults['addresses'] as $key => $address) {
        $arAddress = (array)$address;

        if (isset($arAddress['route_destination_id'])) {
            echo 'route_destination_id=' . htmlspecialchars((string)$arAddress['route_destination_id'], ENT_QUOTES, 'UTF-8') . '<br>';
        }

        if (isset($arAddress['path_to_next'])) {
            echo 'path_to_next:<br>';
            Route4Me::simplePrint((array)$arAddress['path_to_next']);
        }

        echo '<br>';
    }
}
