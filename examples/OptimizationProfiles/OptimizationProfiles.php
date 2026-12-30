<?php

use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use Route4Me\V5\OptimizationProfiles\OptimizationProfiles;

if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

// Set ROUTE4ME_API_KEY in the environment. Mutations require explicit input;
// this example never selects an account's existing profile automatically.
// php OptimizationProfiles.php list
// php OptimizationProfiles.php get PROFILE_ID
// php OptimizationProfiles.php create PROFILE_JSON_FILE
// php OptimizationProfiles.php update PROFILE_ID PROFILE_JSON_FILE
// php OptimizationProfiles.php delete PROFILE_ID
// php OptimizationProfiles.php save-entities ENTITIES_JSON_FILE
// php OptimizationProfiles.php delete-entities ENTITIES_JSON_FILE
// A profile file is a JSON object such as {"profile_name":"Weekday","is_default":false}.
// Creation requires profile_name. For breaks, supply break_profile_id.
// Both create and update accept depots, routing_profile_id, equipment_types,
// facility_equipment_types, extra_service_time_start, extra_service_time_end,
// max_pickup_to_dropoff_time, max_time_between_stops and mixed_fleet_capacity_profiles.
// An entity file is {"items":[...]}.
// Deletion items contain an id. Save items can contain guid, id and parts
// with guid, data and config objects.
$apiKey = getenv('ROUTE4ME_API_KEY');
$operation = $argv[1] ?? '';
$arguments = array_slice($argv, 2);
$argumentCounts = ['list' => 0, 'get' => 1, 'create' => 1, 'update' => 2, 'delete' => 1, 'save-entities' => 1, 'delete-entities' => 1];
if ($apiKey === false || trim($apiKey) === '' || !isset($argumentCounts[$operation])
    || count($arguments) !== $argumentCounts[$operation]
) {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY and supply a command and its arguments as documented above.' . PHP_EOL);
    exit(1);
}
Route4Me::setApiKey($apiKey);
$profiles = new OptimizationProfiles();

try {
    $params = [];
    if (in_array($operation, ['create', 'update', 'save-entities', 'delete-entities'], true)) {
        $filename = $arguments[$operation === 'update' ? 1 : 0];
        if (!is_file($filename) || !is_readable($filename)) {
            throw new InvalidArgumentException('The JSON input file must be readable.');
        }
        // Keep nested data/config as objects, including empty objects.
        $input = json_decode(file_get_contents($filename), false, 512, JSON_THROW_ON_ERROR);
        if (!is_object($input)) {
            throw new InvalidArgumentException('The JSON input must contain an object.');
        }
        $params = (array)$input;
    }
    switch ($operation) {
        case 'list':
            $result = $profiles->getOptimizationProfiles();
            break;
        case 'get':
            $result = $profiles->getOptimizationProfileById($arguments[0]);
            break;
        case 'create':
            $result = $profiles->createOptimizationProfile($params);
            break;
        case 'update':
            $result = $profiles->updateOptimizationProfile($arguments[0], $params);
            break;
        case 'delete':
            $result = $profiles->deleteOptimizationProfile($arguments[0]);
            break;
        case 'save-entities':
            $result = $profiles->saveEntities($params);
            break;
        case 'delete-entities':
            $result = $profiles->deleteEntities($params);
            break;
    }
    // Inspect $result in your application. Do not print profile data or links
    // that may contain account credentials to a shared log.
    echo 'Optimization profile operation completed.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Optimization profile request failed (HTTP ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
} catch (InvalidArgumentException | JsonException $error) {
    fwrite(STDERR, 'Invalid optimization profile input.' . PHP_EOL);
    exit(1);
}
