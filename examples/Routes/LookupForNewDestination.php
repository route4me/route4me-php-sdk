<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Routes\DynamicInsert;

if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

// Set ROUTE4ME_API_KEY, then pass a JSON object file containing lat, lng,
// insert_mode, recommend_by and lookup_results_limit. Optional fields are
// scheduled_for, max_increase_percent_allowed and route_ids. The server is v5.
// Published insert modes: optimal_anywhere, optimal_after_last_visited,
// end_of_route and beginning_of_route. recommend_by is distance or duration.
// php LookupForNewDestination.php CRITERIA_JSON_FILE
$apiKey = getenv('ROUTE4ME_API_KEY');
if ($apiKey === false || trim($apiKey) === '' || count($argv) !== 2) {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY and supply CRITERIA_JSON_FILE.' . PHP_EOL);
    exit(1);
}
Route4Me::setApiKey($apiKey);

try {
    if (!is_file($argv[1]) || !is_readable($argv[1])) {
        throw new BadParam('A readable lookup criteria JSON file is required.');
    }
    $criteria = json_decode(file_get_contents($argv[1]), false, 512, JSON_THROW_ON_ERROR);
    if (!is_object($criteria)) {
        throw new BadParam('The lookup criteria must be a JSON object.');
    }
    $lookup = new DynamicInsert();
    $result = $lookup->lookForNewDestination($criteria);
    // Inspect $result without logging private route IDs or location data.
    echo 'Destination lookup response received.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Destination lookup failed (HTTP ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
} catch (BadParam | JsonException $error) {
    fwrite(STDERR, 'Supply a readable JSON object containing destination lookup criteria.' . PHP_EOL);
    exit(1);
}
