<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Geocoding;
use Route4Me\Route4Me;

if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

// Set ROUTE4ME_API_KEY in the environment. Quote ADDRESS as one unencoded argument.
// php examples/Geocoding/AutocompleteAddress.php ADDRESS INCLUDE_AB INCLUDE_ORDERS
// Both flags must be true or false.
$apiKey = getenv('ROUTE4ME_API_KEY');
if ($apiKey === false || trim($apiKey) === '' || count($argv) !== 4
    || !in_array($argv[2], ['true', 'false'], true) || !in_array($argv[3], ['true', 'false'], true)) {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY. Usage: php AutocompleteAddress.php ADDRESS true|false true|false' . PHP_EOL);
    exit(1);
}
$previousKey = Route4Me::getApiKey();
$exitCode = 0;

try {
    Route4Me::setApiKey($apiKey);
    $suggestions = Geocoding::autocompleteAddress($argv[1], $argv[2] === 'true', $argv[3] === 'true');
    // Use $suggestions in your application; the response can contain account addresses.
    echo 'Autocomplete response received.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Autocomplete request failed (HTTP ' . $error->getCode() . ').' . PHP_EOL);
    $exitCode = 1;
} catch (BadParam $error) {
    fwrite(STDERR, 'Invalid account key.' . PHP_EOL);
    $exitCode = 1;
} finally {
    Route4Me::setApiKey($previousKey);
}
if ($exitCode !== 0) {
    exit($exitCode);
}
