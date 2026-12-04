<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\V5\Tracking\Track;

$apiKey = getenv('R4M_API_KEY');
if ($argc !== 2 || $apiKey === false || $apiKey === '' || $argv[1] === '') {
    fwrite(STDERR, 'Usage: php examples/Tracking/GetVehicleTrackingHistory.php VEHICLE_ID' . PHP_EOL);
    fwrite(STDERR, 'Set R4M_API_KEY in the environment.' . PHP_EOL);
    exit(2);
}

require_once __DIR__ . '/../../vendor/autoload.php';
Route4Me::setApiKey($apiKey);
$track = new Track();

try {
    $response = $track->getVehicleTrackingHistory($argv[1]);
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Vehicle history request failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
} catch (BadParam $error) {
    fwrite(STDERR, 'A vehicle identifier is required.' . PHP_EOL);
    exit(2);
}
