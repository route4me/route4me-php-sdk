<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\ActivityFeed;

require_once __DIR__ . '/../../vendor/autoload.php';

// Set ROUTE4ME_OA_ORIGINAL_API_KEY to the Route4Me-user key explicitly authorized for OA.
// php examples/OA/ActivityFeed.php all [FILTERS.json]
// php examples/OA/ActivityFeed.php event EVENT_ID
$originalApiKey = getenv('ROUTE4ME_OA_ORIGINAL_API_KEY');
$operation = $argv[1] ?? '';
$arguments = array_slice($argv, 2);
if ($originalApiKey === false || trim($originalApiKey) === '') {
    fwrite(STDERR, 'Set ROUTE4ME_OA_ORIGINAL_API_KEY in the environment.' . PHP_EOL);
    exit(1);
}

try {
    $feed = new ActivityFeed();
    if ($operation === 'event' && count($arguments) === 1) {
        $result = $feed->getActivityEvent($originalApiKey, $arguments[0]);
    } elseif ($operation === 'all' && count($arguments) <= 1) {
        $params = [];
        if ($arguments !== []) {
            if (!is_file($arguments[0]) || !is_readable($arguments[0])) {
                throw new BadParam('The filter file must be readable.');
            }
            $contents = file_get_contents($arguments[0]);
            $decoded = json_decode($contents === false ? '' : $contents);
            if (!($decoded instanceof stdClass)) {
                throw new BadParam('The filter file must contain a JSON object.');
            }
            $params = (array)$decoded;
        }
        $result = $feed->getActivityFeed($originalApiKey, $params);
    } else {
        throw new BadParam('Usage: php ActivityFeed.php all [FILTERS.json] | event EVENT_ID');
    }
    // Use $result in your application without printing activity or account data.
    echo 'OA activity response received.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'OA activity request failed (HTTP ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
} catch (BadParam $error) {
    fwrite(STDERR, 'Invalid OA activity request inputs.' . PHP_EOL);
    exit(1);
}
