<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\Tracking\Track;

$apiKey = getenv('R4M_API_KEY');
if ($argc > 2 || $apiKey === false || $apiKey === '') {
    fwrite(STDERR, 'Usage: php examples/Tracking/ListUserLocations.php [SEARCH_TEXT]' . PHP_EOL);
    fwrite(STDERR, 'Set R4M_API_KEY in the environment.' . PHP_EOL);
    exit(2);
}

require_once __DIR__ . '/../../vendor/autoload.php';
Route4Me::setApiKey($apiKey);

try {
    $response = Track::getUserLocations($argv[1] ?? null);
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'User-location request failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
}
