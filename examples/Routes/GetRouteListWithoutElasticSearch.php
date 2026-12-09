<?php

require_once __DIR__ . '/RouteExample.php';

use Route4Me\Examples\RouteExample;
use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use Route4Me\V5\Routes\AddonRoutesApi\Route;

$arguments = RouteExample::arguments('GetRouteListWithoutElasticSearch.php [OFFSET LIMIT]', 0, 2);
$offset = RouteExample::integer($arguments[0] ?? '0', 0);
$limit = RouteExample::integer($arguments[1] ?? '25', 1);
$route = new Route();
Route4Me::setBaseUrl('');

try {
    $result = $route->getRouteListWithoutElasticSearch(['offset' => $offset, 'limit' => $limit]);
    RouteExample::complete();
} catch (ApiError $error) {
    RouteExample::failed($error);
}
