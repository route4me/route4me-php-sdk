<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\TelematicsPlatform\ConnectedVehicles;

if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

// Set both values in the environment, then run php examples/TelematicsGateway/GetConnectedVehicles.php.
$apiKey = getenv('ROUTE4ME_API_KEY');
$connectionToken = getenv('ROUTE4ME_CONNECTION_TOKEN');
if ($apiKey === false || trim($apiKey) === '' || $connectionToken === false || trim($connectionToken) === '') {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY and ROUTE4ME_CONNECTION_TOKEN.' . PHP_EOL);
    exit(1);
}

$previousKey = Route4Me::getApiKey();
$exitCode = 0;

try {
    Route4Me::setApiKey($apiKey);
    $vehicles = (new ConnectedVehicles())->getVehicles($connectionToken);
    // Use $vehicles in your application. Avoid printing vehicle locations to logs.
    echo 'Connected vehicles received.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Vehicle request failed (HTTP ' . $error->getCode() . ').' . PHP_EOL);
    $exitCode = 1;
} catch (BadParam $error) {
    fwrite(STDERR, 'Invalid connection token or API key.' . PHP_EOL);
    $exitCode = 1;
} finally {
    Route4Me::setApiKey($previousKey);
}
if ($exitCode !== 0) {
    exit($exitCode);
}
