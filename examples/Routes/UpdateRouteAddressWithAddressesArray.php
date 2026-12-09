<?php

require_once __DIR__ . '/RouteExample.php';

use Route4Me\Enum\Endpoint;
use Route4Me\Examples\RouteExample;
use Route4Me\Exception\ApiError;
use Route4Me\Route;
use Route4Me\Route4Me;

$arguments = RouteExample::arguments('UpdateRouteAddressWithAddressesArray.php ROUTE_ID DESTINATION_ID ALIAS', 3, 3);
// The inherited method reads this identifier; declare it in the example so
// assigning it does not create a dynamic property on PHP 8.2 and later.
$route = new class extends Route {
    public $route_destination_id;
};
$route->route_id = $arguments[0];
$route->route_destination_id = RouteExample::integer($arguments[1], 1);
$route->parameters = new stdClass();
$route->addresses = [[
    'route_destination_id' => $route->route_destination_id,
    'alias' => $arguments[2],
]];
$route->httpheaders = 'Content-Type: application/json';
Route4Me::setBaseUrl(Endpoint::BASE_URL);

try {
    $result = $route->updateRouteAddress();
    RouteExample::complete();
} catch (ApiError $error) {
    RouteExample::failed($error);
}
