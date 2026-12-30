<?php

use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use Route4Me\V5\Members\AuthHistory;

require __DIR__ . '/../../vendor/autoload.php';

// Set ROUTE4ME_API_KEY and run php examples/Members/GetAuthHistoryApiConfig.php.
$key = getenv('ROUTE4ME_API_KEY');
if ($key === false || $key === '') {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY before reading the API configuration.' . PHP_EOL);
    exit(1);
}
Route4Me::setApiKey($key);

try {
    $config = AuthHistory::getApiConfig();
    echo 'API capabilities: ' . count($config['api_capabilities']) . PHP_EOL;
    echo 'API preferences: ' . count($config['api_preferences']) . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Could not read the API configuration (code ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
}
