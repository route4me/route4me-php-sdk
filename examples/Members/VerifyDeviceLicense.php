<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\Members\Member;

$apiKey = getenv('R4M_API_KEY');
if ($argc !== 3 || $apiKey === false || $apiKey === '' || $argv[1] === '' || $argv[2] === '') {
    fwrite(STDERR, 'Usage: php examples/Members/VerifyDeviceLicense.php DEVICE_ID DEVICE_TYPE' . PHP_EOL);
    fwrite(STDERR, 'Set R4M_API_KEY in the environment. This creates or verifies a device-license record.' . PHP_EOL);
    exit(2);
}

require_once __DIR__ . '/../../vendor/autoload.php';
Route4Me::setApiKey($apiKey);

try {
    $response = Member::addDeviceRecord(['device_id' => $argv[1], 'device_type' => $argv[2], 'format' => 'json']);
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Device-license request failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
}
