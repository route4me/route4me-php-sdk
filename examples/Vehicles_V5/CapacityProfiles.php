<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Vehicles\CapacityProfiles;

if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

// Set ROUTE4ME_API_KEY. Commands: list, get ID, create JSON_FILE,
// update ID JSON_FILE, delete ID. Create, update and delete change account data.
// JSON fields include name, max_volume, max_weight, max_items_number,
// max_revenue, max_volume_unit and max_weight_unit. Never include credentials.
$apiKey = getenv('ROUTE4ME_API_KEY');
if ($apiKey === false || trim($apiKey) === '') {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY.' . PHP_EOL);
    exit(1);
}
Route4Me::setApiKey($apiKey);

try {
    $command = $argv[1] ?? '';
    $counts = ['list' => 2, 'get' => 3, 'create' => 3, 'update' => 4, 'delete' => 3];
    if (!isset($counts[$command]) || count($argv) !== $counts[$command]) {
        throw new BadParam('Invalid command or arguments.');
    }
    $profiles = new CapacityProfiles();
    if ($command === 'create' || $command === 'update') {
        $file = $argv[$command === 'create' ? 2 : 3];
        if (!is_file($file) || !is_readable($file)) {
            throw new BadParam('A readable JSON file is required.');
        }
        $input = json_decode(file_get_contents($file), false, 512, JSON_THROW_ON_ERROR);
        if (!is_object($input)) {
            throw new BadParam('The JSON file must contain an object.');
        }
        $result = $command === 'create'
            ? $profiles->createCapacityProfile($input)
            : $profiles->updateCapacityProfile($argv[2], $input);
    } elseif ($command === 'list') {
        $result = $profiles->getCapacityProfiles();
    } elseif ($command === 'get') {
        $result = $profiles->getCapacityProfile($argv[2]);
    } else {
        $result = $profiles->deleteCapacityProfile($argv[2]);
    }
    // Inspect $result without logging private profile or account data.
    echo 'Vehicle capacity profile response received.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Capacity profile request failed (HTTP ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
} catch (BadParam | JsonException $error) {
    fwrite(STDERR, 'Use list, get ID, create JSON_FILE, update ID JSON_FILE, or delete ID.' . PHP_EOL);
    exit(1);
}
