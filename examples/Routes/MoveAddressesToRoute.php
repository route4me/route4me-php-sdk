<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route;
use Route4Me\Route4Me;

// php examples/Routes/MoveAddressesToRoute.php DESTINATION_ROUTE_ID ROUTE_UPDATE_JSON_FILE
// Supply existing destinations at their new positions, for example
// {"addresses":[{"route_destination_id":123,"sequence_no":1}]}.
$apiKey = getenv('R4M_API_KEY');
if ($apiKey === false || trim($apiKey) === '' || count($argv) !== 3 || !is_file($argv[2]) || !is_readable($argv[2])) {
    fwrite(STDERR, 'Set R4M_API_KEY and supply DESTINATION_ROUTE_ID ROUTE_UPDATE_JSON_FILE.' . PHP_EOL);
    exit(2);
}
if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}
Route4Me::setApiKey($apiKey);

try {
    $routeJson = file_get_contents($argv[2]);
    if ($routeJson === false) {
        throw new BadParam('Could not read the route update file.');
    }
    $result = (new Route())->moveAddressesToRoute($argv[1], $routeJson);
    echo 'Route address move response received.' . PHP_EOL;
} catch (BadParam $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(2);
} catch (ApiError $error) {
    fwrite(STDERR, 'Route address move failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
}
