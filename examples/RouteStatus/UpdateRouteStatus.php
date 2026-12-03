<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use Route4Me\V5\Routes\RouteStatus;

$apiKey = getenv('ROUTE4ME_API_KEY');
if ($apiKey === false || $apiKey === '' || $argc !== 6
    || $argv[1] === '' || $argv[2] === ''
    || !is_numeric($argv[3]) || !is_numeric($argv[4])
    || filter_var($argv[5], FILTER_VALIDATE_INT) === false
) {
    fwrite(STDERR, "Set ROUTE4ME_API_KEY and run: php UpdateRouteStatus.php ROUTE_ID STATUS LAT LNG EVENT_TIMESTAMP\n");
    exit(1);
}
Route4Me::setApiKey($apiKey);
$statuses = new RouteStatus();

try {
    $result = $statuses->updateRouteStatus($argv[1], [
        'status' => $argv[2],
        'lat' => (float)$argv[3],
        'lng' => (float)$argv[4],
        'event_timestamp' => (int)$argv[5],
    ]);
    echo json_encode($result, JSON_PRETTY_PRINT) . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
