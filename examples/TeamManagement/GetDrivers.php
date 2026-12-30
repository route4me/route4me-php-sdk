<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\TeamManagement\TeamManagement;

if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

$apiKey = getenv('ROUTE4ME_API_KEY');
if ($apiKey === false || trim($apiKey) === '' || count($argv) !== 1) {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY. Usage: php examples/TeamManagement/GetDrivers.php' . PHP_EOL);
    exit(2);
}
$previousKey = Route4Me::getApiKey();
$previousBaseUrl = Route4Me::getBaseUrl();
$exitCode = 0;

try {
    Route4Me::setApiKey($apiKey);
    $team = new TeamManagement();
    $drivers = $team->getFilteredUsers(null, true);
    // Use the typed driver records without printing account data or credentials.
    echo 'Driver-list response received.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Driver-list request failed (HTTP ' . $error->getCode() . ').' . PHP_EOL);
    $exitCode = 1;
} catch (BadParam $error) {
    fwrite(STDERR, 'Invalid account key.' . PHP_EOL);
    $exitCode = 1;
} finally {
    Route4Me::setApiKey($previousKey);
    Route4Me::setBaseUrl($previousBaseUrl);
}
if ($exitCode !== 0) {
    exit($exitCode);
}
