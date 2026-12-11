<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\TelematicsGateway\TelematicsVendor;

if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

// Set ROUTE4ME_API_KEY and ROUTE4ME_TELEMATICS_API_TOKEN in the environment.
// php GetVendorsInfo.php
$apiKey = getenv('ROUTE4ME_API_KEY');
$apiToken = getenv('ROUTE4ME_TELEMATICS_API_TOKEN');
if ($apiKey === false || trim($apiKey) === '' || $apiToken === false || trim($apiToken) === '' || count($argv) !== 1) {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY and ROUTE4ME_TELEMATICS_API_TOKEN; no arguments are required.' . PHP_EOL);
    exit(1);
}
Route4Me::setApiKey($apiKey);

try {
    $result = TelematicsVendor::getTelematicsVendorsInfo($apiToken);
    // Use $result in your application; it can contain private vendor details.
    echo 'Telematics vendor information received.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Vendor information request failed (HTTP ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
} catch (BadParam $error) {
    fwrite(STDERR, 'A telematics API token is required.' . PHP_EOL);
    exit(1);
}
