<?php

require_once __DIR__ . '/RouteExample.php';

use Route4Me\Examples\RouteExample;
use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use Route4Me\V5\Routes\AddonRoutesApi\Route;

$arguments = RouteExample::arguments('GetRouteDataTableWithoutElasticSearch.php [PAGE PER_PAGE QUERY]', 0, 3);
$page = RouteExample::integer($arguments[0] ?? '1', 1);
$perPage = RouteExample::integer($arguments[1] ?? '25', 1);
$route = new Route();
Route4Me::setBaseUrl('');

try {
    $result = $route->getRouteDataTableWithoutElasticSearch([
        'query' => $arguments[2] ?? '',
        'directions' => false,
        'notes' => false,
        'page' => $page,
        'per_page' => $perPage,
    ]);
    RouteExample::complete();
} catch (ApiError $error) {
    RouteExample::failed($error);
}
