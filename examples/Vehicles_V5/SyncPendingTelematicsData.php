<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Vehicles\DataTypes\Vehicle;

if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

// Set ROUTE4ME_API_KEY, then supply both explicit gateway IDs and a JSON file
// containing the desired vehicle fields (such as vehicle_alias and fuel_type):
// php SyncPendingTelematicsData.php CONNECTION_ID GATEWAY_VEHICLE_ID VEHICLE_JSON_FILE
// This request changes vehicle state. Do not put credentials in the JSON file.
$apiKey = getenv('ROUTE4ME_API_KEY');
if ($apiKey === false || trim($apiKey) === '' || count($argv) !== 4) {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY and supply CONNECTION_ID GATEWAY_VEHICLE_ID VEHICLE_JSON_FILE.' . PHP_EOL);
    exit(1);
}
Route4Me::setApiKey($apiKey);

try {
    $connectionId = filter_var($argv[1], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $vehicleId = filter_var($argv[2], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($connectionId === false || $vehicleId === false || !is_file($argv[3]) || !is_readable($argv[3])) {
        throw new BadParam('Explicit gateway IDs and a readable vehicle JSON file are required.');
    }
    $input = json_decode(file_get_contents($argv[3]), false, 512, JSON_THROW_ON_ERROR);
    if (!is_object($input)) {
        throw new BadParam('The vehicle input must be a JSON object.');
    }
    $params = (array)$input;
    $params['r4m_telematics_gateway_connection_id'] = $connectionId;
    $params['r4m_telematics_gateway_vehicle_id'] = $vehicleId;
    $vehicle = new Vehicle();
    $result = $vehicle->syncPendingTelematicsData($params);
    // Inspect $result in your application without logging private vehicle data.
    echo 'Vehicle telematics synchronization response received.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Vehicle telematics synchronization failed (HTTP ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
} catch (BadParam | JsonException $error) {
    fwrite(STDERR, 'Invalid vehicle telematics synchronization input.' . PHP_EOL);
    exit(1);
}
