<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Route4Me\V5\TelematicsPlatform\Connections;

$apiToken = getenv('ROUTE4ME_TELEMATICS_API_TOKEN');
$connectionToken = getenv('ROUTE4ME_TELEMATICS_CONNECTION_TOKEN');
if ($apiToken === false || $apiToken === '' || $connectionToken === false || $connectionToken === '') {
    fwrite(STDERR, "Set ROUTE4ME_TELEMATICS_API_TOKEN and ROUTE4ME_TELEMATICS_CONNECTION_TOKEN before running this example.\n");
    exit(1);
}

$connections = new Connections();
$result = $connections->getTelematicsConnectionVehicles($apiToken, $connectionToken);
echo json_encode($result, JSON_PRETTY_PRINT) . PHP_EOL;
