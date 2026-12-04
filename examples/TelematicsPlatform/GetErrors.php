<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\V5\TelematicsPlatform\Errors;

require_once __DIR__ . '/../../vendor/autoload.php';

$apiToken = getenv('ROUTE4ME_TELEMATICS_API_TOKEN');
if ($apiToken === false || $apiToken === '') {
    fwrite(STDERR, "Set ROUTE4ME_TELEMATICS_API_TOKEN before running this example.\n");
    exit(1);
}

try {
    $result = (new Errors())->getTelematicsErrors($apiToken, ['page' => 1, 'limit' => 20]);
    // Error records can contain connection details; do not print the full response.
    if (is_array($result)) {
        echo 'Telematics error response received.' . PHP_EOL;
    }
} catch (ApiError $error) {
    echo 'Telematics error request failed with HTTP status ' . $error->getCode() . PHP_EOL;
}
