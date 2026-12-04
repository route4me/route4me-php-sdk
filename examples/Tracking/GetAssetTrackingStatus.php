<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;

$apiKey = getenv('R4M_API_KEY');
if ($argc !== 2 || $apiKey === false || $apiKey === '' || $argv[1] === '') {
    fwrite(STDERR, 'Usage: php examples/Tracking/GetAssetTrackingStatus.php TRACKING_NUMBER' . PHP_EOL);
    fwrite(STDERR, 'Set R4M_API_KEY in the environment.' . PHP_EOL);
    exit(2);
}

require_once __DIR__ . '/../../vendor/autoload.php';
Route4Me::setApiKey($apiKey);
$route = new Route();

try {
    // This existing operation retrieves status by tracking number.
    $response = $route->GetAssetTracking(['tracking' => $argv[1]]);
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Asset-status request failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
}
