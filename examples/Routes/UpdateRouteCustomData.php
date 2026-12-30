<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Routes\AddonRoutesApi\Route;

// Set R4M_API_KEY, then run:
// php examples/Routes/UpdateRouteCustomData.php ROUTE_ID DICTIONARY_JSON_FILE
// This replaces the route's entire custom-data dictionary. Include all keys to keep.
// The file is a JSON object of string or null values, without a custom_data wrapper.
$apiKey = getenv('R4M_API_KEY');
if ($apiKey === false || trim($apiKey) === '' || count($argv) !== 3) {
    fwrite(STDERR, 'Set R4M_API_KEY and supply ROUTE_ID DICTIONARY_JSON_FILE.' . PHP_EOL);
    exit(2);
}
if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}
Route4Me::setApiKey($apiKey);

try {
    if (!is_file($argv[2]) || !is_readable($argv[2])) {
        throw new BadParam('A readable custom-data JSON file is required.');
    }
    $customData = json_decode(file_get_contents($argv[2]), false, 512, JSON_THROW_ON_ERROR);
    if (!$customData instanceof stdClass) {
        throw new BadParam('Custom data must be a JSON object.');
    }
    $result = Route::updateRouteCustomData($argv[1], $customData);
    // Consume $result without logging private route or account data.
    echo 'Route custom-data replacement completed.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Route custom-data replacement failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
} catch (BadParam | JsonException $error) {
    fwrite(STDERR, 'Supply a route ID and a readable custom-data dictionary.' . PHP_EOL);
    exit(2);
}
