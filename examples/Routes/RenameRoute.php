<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route;
use Route4Me\Route4Me;

// Set R4M_API_KEY, then run:
// php examples/Routes/RenameRoute.php ROUTE_ID "NEW ROUTE NAME"
// This changes the explicitly selected route; no route is chosen automatically.
$apiKey = getenv('R4M_API_KEY');
if ($apiKey === false || trim($apiKey) === '' || count($argv) !== 3) {
    fwrite(STDERR, 'Set R4M_API_KEY and supply ROUTE_ID NEW_ROUTE_NAME.' . PHP_EOL);
    exit(2);
}
if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}
Route4Me::setApiKey($apiKey);

try {
    $result = (new Route())->renameRoute($argv[1], $argv[2]);
    // Inspect $result without logging private route or account data.
    echo 'Route rename response received.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Route rename failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
} catch (BadParam $error) {
    fwrite(STDERR, 'Supply an explicit route ID and route name.' . PHP_EOL);
    exit(2);
}
