<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Route4Me\V5\TelematicsPlatform\Connections;

$apiToken = getenv('ROUTE4ME_TELEMATICS_API_TOKEN');
if ($apiToken === false || $apiToken === '') {
    fwrite(STDERR, "Set ROUTE4ME_TELEMATICS_API_TOKEN before running this example.\n");
    exit(1);
}

$connections = new Connections();
$result = $connections->getTelematicsConnections($apiToken);
echo json_encode($result, JSON_PRETTY_PRINT) . PHP_EOL;
