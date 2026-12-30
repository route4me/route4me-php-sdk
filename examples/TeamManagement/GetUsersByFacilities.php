<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\TeamManagement\TeamManagement;

if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

// Set ROUTE4ME_API_KEY in the environment. Each ID is one 32-character hex argument.
// php examples/TeamManagement/GetUsersByFacilities.php FACILITY_ID [FACILITY_ID ...]
// IDs are sent as repeated facility_ids[] query parameters.
$apiKey = getenv('ROUTE4ME_API_KEY');
if ($apiKey === false || trim($apiKey) === '' || count($argv) < 2) {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY. Usage: php GetUsersByFacilities.php FACILITY_ID [FACILITY_ID ...]' . PHP_EOL);
    exit(1);
}
$previousKey = Route4Me::getApiKey();
$previousBaseUrl = Route4Me::getBaseUrl();
$exitCode = 0;

try {
    Route4Me::setApiKey($apiKey);
    $team = new TeamManagement();
    $members = $team->getUsersByFacilities(array_slice($argv, 1));
    // Optional query, drivers-only and optimization-problem filters follow the ID array.
    // Use $members in your application without printing account data.
    echo 'Facility-filtered team response received.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Team request failed (HTTP ' . $error->getCode() . ').' . PHP_EOL);
    $exitCode = 1;
} catch (BadParam $error) {
    fwrite(STDERR, 'Invalid facility IDs or account key.' . PHP_EOL);
    $exitCode = 1;
} finally {
    Route4Me::setApiKey($previousKey);
    Route4Me::setBaseUrl($previousBaseUrl);
}
if ($exitCode !== 0) {
    exit($exitCode);
}
