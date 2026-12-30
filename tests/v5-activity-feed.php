<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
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
$feedUrl = 'https://wh.route4me.com/modules/api/v5.0/activity-feed';
$responseCode = 200;
$cases = [
    'default' => [[], '', ['results' => [], 'total' => 0]],
    'empty options' => [[[]], '', ['results' => [], 'total' => 0]],
    'first page' => [
        [['limit' => 40, 'unrelated' => 'excluded']],
        '?limit=40',
        ['results' => [['activity_id' => 'offline-id', 'activity_type' => 'test']], 'next_page_cursor' => 'a+/='],
    ],
    'later page' => [[['start_cursor' => 'a+/=', 'limit' => 20]], '?start_cursor=a%2B%2F%3D&limit=20', ['results' => [], 'next_page_cursor' => null]],
    'filter activities' => [
        [[
            'activity_type' => 'route-optimized',
            'member_id' => 42,
            'start' => 0,
            'end' => 1700000000,
            'unrelated' => 'excluded',
        ]],
        '?activity_type=route-optimized&member_id=42&start=0&end=1700000000',
        ['results' => [['activity_message' => 'A&B #1+', 'member_id' => 42]], 'total' => 1],
    ],
    'ignore unsupported query fields' => [
        [['offset' => 40, 'limit' => 5, 'query' => 'ignored', 'team' => false]],
        '?limit=5',
        ['results' => [], 'total' => 0],
    ],
    'route path' => [
        [['route_id' => 'route?#1', 'limit' => 5]],
        '/route%3F%231?limit=5',
        ['results' => [], 'total' => 0],
    ],
    'route with omitted filters' => [
        [['route_id' => 'example', 'start_cursor' => 'next', 'member_id' => null, 'start' => null, 'end' => null]],
        '/example?start_cursor=next',
        ['results' => []],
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

foreach (['', ' ', '..', 'route/other', []] as $invalid) {
    $requestCount = 0;

    try {
        $activities->getActivityFeed(['route_id' => $invalid]);
        throw new RuntimeException('Invalid route ID was accepted');
    } catch (BadParam $error) {
        if ($requestCount !== 0) {
            throw new RuntimeException('Invalid route ID reached the transport');
        }
    }
}

foreach ([['member_id' => 42], ['start' => 0], ['end' => 0], ['start' => 0, 'end' => 1700000000]] as $filters) {
    $requestCount = 0;

    try {
        $activities->getActivityFeed(['route_id' => 'example'] + $filters);
        throw new RuntimeException('Route feed accepted an unsupported member or date filter');
    } catch (BadParam $error) {
        if ($requestCount !== 0) {
            throw new RuntimeException('Unsupported route filters reached the transport');
        }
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
