<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\Tracking\Track;

$apiKey = getenv('R4M_API_KEY');
if ($argc !== 2 || $apiKey === false || $apiKey === '' || $argv[1] === '') {
    fwrite(STDERR, 'Usage: php examples/Tracking/FindAssetRoute.php ASSET_QUERY' . PHP_EOL);
    fwrite(STDERR, 'Set R4M_API_KEY in the environment.' . PHP_EOL);
    exit(2);
}

require_once __DIR__ . '/../../vendor/autoload.php';
Route4Me::setApiKey($apiKey);

try {
    fwrite(STDOUT, Track::findAssetRoute($argv[1]));
} catch (ApiError $error) {
    fwrite(STDERR, 'Asset route lookup failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
}
