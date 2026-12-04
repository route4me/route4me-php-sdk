<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Route4Me\Exception\ApiError;
use Route4Me\V5\TelematicsPlatform\Info;

$apiToken = getenv('ROUTE4ME_TELEMATICS_API_TOKEN');
$operation = $argv[1] ?? '';
if ($apiToken === false || trim($apiToken) === ''
    || !in_array($operation, ['vehicles', 'vehicle', 'track'], true)
    || ($operation === 'vehicles' && $argc !== 2)
    || ($operation !== 'vehicles' && ($argc !== 3 || trim($argv[2]) === ''))
) {
    fwrite(STDERR, "Set ROUTE4ME_TELEMATICS_API_TOKEN and run: php GetInfo.php vehicles|vehicle|track [VEHICLE_ID]\n");
    exit(1);
}
$info = new Info();

try {
    if ($operation === 'vehicles') {
        $result = $info->getTelematicsVehicles($apiToken);
    } elseif ($operation === 'vehicle') {
        $result = $info->getTelematicsVehicle($apiToken, $argv[2]);
    } else {
        $result = $info->getTelematicsVehicleTracking($apiToken, $argv[2]);
    }
    // The full response is available in $result without logging tracking data.
    echo 'Telematics information retrieved.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Telematics request failed (HTTP ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
}
