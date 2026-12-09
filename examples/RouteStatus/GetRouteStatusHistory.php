<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use Route4Me\V5\Routes\RouteStatus;

$apiKey = getenv('ROUTE4ME_API_KEY');
if ($apiKey === false || $apiKey === '' || $argc !== 2 || $argv[1] === '') {
    fwrite(STDERR, "Set ROUTE4ME_API_KEY and run: php GetRouteStatusHistory.php ROUTE_ID\n");
    exit(1);
}
Route4Me::setApiKey($apiKey);
$statuses = new RouteStatus();

try {
    $result = $statuses->getRouteStatusHistory($argv[1], ['order_by' => 'desc']);
    echo json_encode($result, JSON_PRETTY_PRINT) . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
