<?php

use Route4Me\Address;
use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;

if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}
$command = $argv[1] ?? '';
$routeId = $argv[2] ?? '';
$addressId = filter_var($argv[3] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$flag = $argv[4] ?? '';
$memberId = isset($argv[5]) ? filter_var($argv[5], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : null;
$apiKey = getenv('R4M_API_KEY');
if (!in_array(count($argv), [5, 6], true) || !in_array($command, ['visited', 'departed'], true)
    || trim($routeId) === '' || $addressId === false || $memberId === false
    || !in_array($flag, ['true', 'false'], true) || !$apiKey
) {
    fwrite(STDERR, 'Usage: R4M_API_KEY=... php examples/Addresses/SetStatusViaGet.php visited|departed ROUTE_ID ADDRESS_ID true|false [MEMBER_ID]' . PHP_EOL);
    fwrite(STDERR, 'These commands change destination status through the legacy GET actions.' . PHP_EOL);
    exit(2);
}
$previousKey = Route4Me::getApiKey();
Route4Me::setApiKey($apiKey);
$status = 0;

try {
    $result = $command === 'visited'
        ? Address::setVisitedViaGet($routeId, $addressId, $flag === 'true', $memberId)
        : Address::setDepartedViaGet($routeId, $addressId, $flag === 'true', $memberId);
    // Inspect $result in your application; a false status or zero count is retained.
    echo 'Destination status response received.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Destination status request failed with HTTP status ' . $error->getCode() . PHP_EOL);
    $status = 1;
} finally {
    Route4Me::setApiKey($previousKey);
}
if ($status !== 0) {
    exit($status);
}
