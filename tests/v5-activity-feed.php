<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\V5\Activities\ActivityFeed;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

function curl_setopt_array($handle, $options)
{
    $GLOBALS['requestOptions'] = $options;

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $GLOBALS['requestOptions'][$option] = $value;

    return true;
}

// All requests stay in-process; no provider calls are made.
function curl_exec($handle)
{
    ++$GLOBALS['requestCount'];

    return $GLOBALS['responseBody'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return $GLOBALS['responseCode'];
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setApiKey('offline-key');
Route4Me::setBaseUrl('https://configured.invalid');
$activities = new ActivityFeed();
$feedUrl = 'https://wh.route4me.com/modules/api/v5.0/activity/feed';
$responseCode = 200;
$cases = [
    'default' => [[], '', ['results' => [], 'total' => 0]],
    'empty options' => [[[]], '', ['results' => [], 'total' => 0]],
    'first page' => [
        [['offset' => 0, 'limit' => 40, 'unrelated' => 'excluded']],
        '?offset=0&limit=40',
        ['results' => [['activity_id' => 'offline-id', 'activity_type' => 'test']], 'total' => 1],
    ],
    'later page' => [[['offset' => 40, 'limit' => 20]], '?offset=40&limit=20', ['results' => [], 'total' => 40]],
    'filter team activities' => [
        [[
            'query' => 'A&B #1+',
            'route_id' => 'route/one',
            'activity_type' => 'route-optimized',
            'member_id' => 42,
            'team' => true,
            'start' => 0,
            'end' => 1700000000,
            'unrelated' => 'excluded',
        ]],
        '?query=A%26B+%231%2B&route_id=route%2Fone&activity_type=route-optimized'
            . '&member_id=42&team=true&start=0&end=1700000000',
        ['results' => [['activity_message' => 'A&B #1+', 'member_id' => 42]], 'total' => 1],
    ],
    'filter individual activities' => [
        [['offset' => 0, 'limit' => 5, 'query' => null, 'team' => false]],
        '?offset=0&limit=5&team=false',
        ['results' => [], 'total' => 0],
    ],
];

foreach ($cases as $name => [$arguments, $expectedQuery, $response]) {
    $originalArguments = $arguments;
    $responseBody = json_encode($response);
    $requestCount = 0;
    if (call_user_func_array([$activities, 'getActivityFeed'], $arguments) !== $response || $requestCount !== 1) {
        throw new RuntimeException('Activity response envelope changed for ' . $name);
    }
    if (($requestOptions[CURLOPT_URL] ?? null) !== $feedUrl . $expectedQuery
        || !in_array('Authorization: Bearer offline-key', $requestOptions[CURLOPT_HTTPHEADER], true)
        || isset($requestOptions[CURLOPT_POST])
        || isset($requestOptions[CURLOPT_CUSTOMREQUEST])
        || isset($requestOptions[CURLOPT_POSTFIELDS])
    ) {
        throw new RuntimeException('Incorrect V5 activity-feed request for ' . $name);
    }
    if ($arguments !== $originalArguments || Route4Me::getBaseUrl() !== 'https://configured.invalid') {
        throw new RuntimeException('Caller state changed for ' . $name);
    }
}

$responseCode = 403;
$responseBody = '{"error":"Access denied"}';
$errorThrown = false;

try {
    $activities->getActivityFeed();
} catch (ApiError $error) {
    $errorThrown = true;
    if ($error->getCode() !== 403 || $error->getMessage() !== 'Access denied' || $error->getSource() !== $responseBody) {
        throw new RuntimeException('API error details changed', 0, $error);
    }
}
if (!$errorThrown) {
    throw new RuntimeException('API error was suppressed');
}

restore_error_handler();
