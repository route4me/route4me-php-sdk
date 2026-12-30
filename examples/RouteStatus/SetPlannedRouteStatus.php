<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use Route4Me\V5\Routes\RouteStatus;

$apiKey = getenv('ROUTE4ME_API_KEY');
$routeIds = array_slice($argv, 1);
if ($apiKey === false || $apiKey === '' || $routeIds === [] || in_array('', $routeIds, true)) {
    fwrite(STDERR, "Set ROUTE4ME_API_KEY and run: php SetPlannedRouteStatus.php ROUTE_ID [ROUTE_ID ...]\n");
    exit(1);
}
Route4Me::setApiKey($apiKey);
$statuses = new RouteStatus();

try {
    $result = $statuses->setPlannedRouteStatus($routeIds);
    echo json_encode($result, JSON_PRETTY_PRINT) . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
