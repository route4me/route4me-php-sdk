<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route;
use Route4Me\Route4Me;

// Set R4M_API_KEY, then run:
// php examples/Routes/RemoveRouteDestinationV4.php ROUTE_ID ROUTE_DESTINATION_ID
// This removes the explicitly selected destination from the specified route.
$apiKey = getenv('R4M_API_KEY');
if ($apiKey === false || trim($apiKey) === '' || count($argv) !== 3) {
    fwrite(STDERR, 'Set R4M_API_KEY and supply ROUTE_ID ROUTE_DESTINATION_ID.' . PHP_EOL);
    exit(2);
}
if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}
Route4Me::setApiKey($apiKey);

try {
    $result = (new Route())->removeRouteDestination($argv[1], $argv[2]);
    // Inspect $result without logging private route or account data.
    echo 'Route destination removal response received.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Route destination removal failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
} catch (BadParam $error) {
    fwrite(STDERR, 'Supply an explicit route ID and route destination ID.' . PHP_EOL);
    exit(2);
}
