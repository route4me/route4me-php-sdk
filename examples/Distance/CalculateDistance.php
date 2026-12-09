<?php

use Route4Me\Distance;
use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;

$apiKey = getenv('R4M_API_KEY');
if ($argc !== 3 || $argv[1] === '' || $argv[2] === '' || $apiKey === false || $apiKey === '') {
    fwrite(STDERR, 'Usage: php examples/Distance/CalculateDistance.php START END' . PHP_EOL);
    fwrite(STDERR, 'Set R4M_API_KEY in the environment. Pass each endpoint value as one unencoded argument.' . PHP_EOL);
    exit(2);
}

require_once __DIR__ . '/../../vendor/autoload.php';

Route4Me::setApiKey($apiKey);

try {
    echo (new Distance())->calculate($argv[1], $argv[2]);
} catch (ApiError $error) {
    fwrite(STDERR, 'Distance request failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
}
