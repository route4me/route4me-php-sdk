<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Routes\RouteDestinations;

// Set R4M_API_KEY and name the destination to delete:
// php DeleteRouteDestinationV5.php DESTINATION_ID
$apiKey = getenv('R4M_API_KEY');
if ($apiKey === false || trim($apiKey) === '' || count($argv) !== 2) {
    fwrite(STDERR, 'Set R4M_API_KEY and supply the destination ID to delete.' . PHP_EOL);
    exit(2);
}
if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}
Route4Me::setApiKey($apiKey);

try {
    $destinations = new RouteDestinations();
    $result = $destinations->delete($argv[1]);
    // Inspect $result in your application; avoid logging destination data.
    echo 'Destination deletion request completed.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Destination deletion failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
} catch (BadParam $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(2);
}
