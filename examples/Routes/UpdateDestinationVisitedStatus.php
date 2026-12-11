<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Routes\RouteDestinations;

// Set R4M_API_KEY, then explicitly name the destination to update:
// php UpdateDestinationVisitedStatus.php ROUTE_ID DESTINATION_ID true|false LAT LNG
$apiKey = getenv('R4M_API_KEY');
if ($apiKey === false || trim($apiKey) === '' || count($argv) !== 6) {
    fwrite(STDERR, 'Set R4M_API_KEY and supply ROUTE_ID DESTINATION_ID true|false LAT LNG.' . PHP_EOL);
    exit(2);
}
if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}
Route4Me::setApiKey($apiKey);

try {
    $visited = strtolower($argv[3]);
    $destinationId = filter_var($argv[2], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($destinationId === false || !in_array($visited, ['true', 'false'], true)
        || !is_numeric($argv[4]) || !is_numeric($argv[5])) {
        throw new BadParam('Use a positive integer destination ID, true or false, and numeric coordinates.');
    }
    $destinations = new RouteDestinations();
    $result = $destinations->updateVisitedStatus([
        'route_id' => $argv[1],
        'route_destination_id' => $destinationId,
        'is_visited' => $visited === 'true',
        'lat' => (float)$argv[4],
        'lng' => (float)$argv[5],
    ]);
    // Inspect $result in your application; avoid logging destination data.
    echo 'Destination visited-state request completed.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Destination update failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
} catch (BadParam $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(2);
}
