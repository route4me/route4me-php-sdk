<?php

require_once __DIR__ . '/RouteExample.php';

use Route4Me\Examples\RouteExample;
use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use Route4Me\V5\Routes\AddonRoutesApi\Route;

$arguments = RouteExample::arguments('GetPaginatedRouteListWithoutElasticSearch.php [PAGE PER_PAGE]', 0, 2);
$page = RouteExample::integer($arguments[0] ?? '1', 1);
$perPage = RouteExample::integer($arguments[1] ?? '25', 1);
$route = new Route();
Route4Me::setBaseUrl('');

try {
    $result = $route->getPaginatedRouteListWithoutElasticSearch(['page' => $page, 'per_page' => $perPage]);
    RouteExample::complete();
} catch (ApiError $error) {
    RouteExample::failed($error);
}
