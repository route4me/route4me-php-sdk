<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use Route4Me\V5\Routes\RouteStatus;

$apiKey = getenv('ROUTE4ME_API_KEY');
if ($apiKey === false || $apiKey === '' || !in_array($argc, [6, 8], true)
    || $argv[1] === '' || $argv[2] === ''
    || !is_numeric($argv[3]) || !is_numeric($argv[4])
    || filter_var($argv[5], FILTER_VALIDATE_INT) === false
    || ($argv[2] === 'canceled' && ($argc !== 8 || !in_array($argv[6], ['reason', 'reason_code'], true) || $argv[7] === ''))
    || ($argv[2] !== 'canceled' && $argc !== 6)
) {
    fwrite(STDERR, "Set ROUTE4ME_API_KEY and run: php UpdateRouteStatus.php ROUTE_ID STATUS LAT LNG EVENT_TIMESTAMP [reason|reason_code VALUE]\n");
    exit(1);
}
Route4Me::setApiKey($apiKey);
$statuses = new RouteStatus();

$params = [
    'status' => $argv[2],
    'lat' => (float)$argv[3],
    'lng' => (float)$argv[4],
    'event_timestamp' => (int)$argv[5],
];
// Cancellation requires exactly one reason field; other statuses omit both.
if ($argc === 8) {
    $params[$argv[6]] = $argv[7];
}

try {
    $result = $statuses->updateRouteStatus($argv[1], $params);
    echo json_encode($result, JSON_PRETTY_PRINT) . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
