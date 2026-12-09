<?php

require_once __DIR__ . '/RouteExample.php';

use Route4Me\Examples\RouteExample;
use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use Route4Me\V5\Routes\AddonRoutesApi\Route;

RouteExample::arguments('GetRouteDataTableFallbackConfig.php', 0, 0);
$route = new Route();
Route4Me::setBaseUrl('');

try {
    $result = $route->getRouteDataTableFallbackConfig();
    RouteExample::complete();
} catch (ApiError $error) {
    RouteExample::failed($error);
}
