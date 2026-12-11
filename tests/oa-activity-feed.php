<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\ActivityFeed;
use RuntimeException;

require_once __DIR__ . '/../vendor/autoload.php';

// Every transfer, including calls made by the actual example, stays in-process.
function curl_init()
{
    return (object)['options' => []];
}

function curl_setopt_array($handle, $options)
{
    $handle->options = $options;

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $handle->options[$option] = $value;

    return true;
}

function curl_exec($handle)
{
    $GLOBALS['requests'][] = $handle->options;

    return $GLOBALS['responseBody'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return $GLOBALS['responseCode'];
}

function curl_error($handle)
{
    return '';
}

function curl_close($handle)
{
}

function expectOaActivityRequest(string $pathAndQuery)
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected exactly one OA activity request');
    }
    $request = $GLOBALS['requests'][0];
    if ($request[CURLOPT_URL] !== 'https://oa.route4me.com/api/v1/feed' . $pathAndQuery
        || isset($request[CURLOPT_POST]) || isset($request[CURLOPT_CUSTOMREQUEST]) || isset($request[CURLOPT_POSTFIELDS])
        || $request[CURLOPT_HTTPHEADER] !== ['User-Agent: Route4Me php-sdk', 'Accept: application/json', 'x-original-api-key: offline-route4me-key/+?&=#']
        || $request[CURLOPT_FOLLOWLOCATION] !== false || $request[CURLOPT_SSL_VERIFYHOST] !== 2
        || $request[CURLOPT_SSL_VERIFYPEER] !== true
        || Route4Me::getBaseUrl() !== 'https://configured.invalid' || Route4Me::getApiKey() !== 'unrelated-account-key'
    ) {
        throw new RuntimeException('OA request, authentication isolation or caller configuration changed');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setBaseUrl('https://configured.invalid');
Route4Me::setApiKey('unrelated-account-key');
$feed = new ActivityFeed();
$originalApiKey = 'offline-route4me-key/+?&=#';
$filters = ['from_ts' => 0, 'trim_ts' => PHP_INT_MAX, 'offset' => 0, 'limit' => 10, 'type' => 'route.created', 'hidden' => false];
$filteredPath = '/all?from_ts=0&trim_ts=' . PHP_INT_MAX . '&offset=0&limit=10&type=route.created&hidden=0';
$eventId = 'event ?#%+界';
$eventPath = '/event/event%20%3F%23%25%2B%E7%95%8C';
$cases = [
    ['getActivityFeed', [$originalApiKey], '/all'],
    ['getActivityFeed', [$originalApiKey, []], '/all'],
    ['getActivityFeed', [$originalApiKey, ['from_ts' => null, 'trim_ts' => null, 'offset' => null, 'limit' => null, 'type' => null, 'hidden' => null]], '/all'],
    ['getActivityFeed', [$originalApiKey, $filters + ['api_key' => 'ignored', 'auth_token' => 'ignored', 'original_api_key' => 'ignored', 'hide' => true, 'unknown' => 'ignored']], $filteredPath],
    ['getActivityFeed', [$originalApiKey, ['limit' => 0, 'hidden' => true]], '/all?limit=0&hidden=1'],
    ['getActivityEvent', [$originalApiKey, $eventId], $eventPath],
    ['getActivityEvent', [$originalApiKey, '0'], '/event/0'],
];
$responses = [
    ['data' => [], 'metadata' => ['total' => 0, 'next' => null]],
    ['data' => [['id' => 'offline-event', 'nested' => ['enabled' => false, 'value' => 0]]], 'metadata' => ['total' => 1], 'extra' => 'preserved'],
    ['data' => ['id' => 'offline-event', 'hidden' => false], 'metadata' => []],
];
$responseCode = 200;
foreach ($cases as [$method, $arguments, $expectedPath]) {
    $before = serialize($arguments);
    foreach ($responses as $response) {
        $responseBody = json_encode($response);
        $requests = [];
        if (call_user_func_array([$feed, $method], $arguments) !== $response || serialize($arguments) !== $before) {
            throw new RuntimeException('OA response envelope or caller input changed');
        }
        expectOaActivityRequest($expectedPath);
    }
}

foreach (['getActivityFeed' => [$originalApiKey, $filters], 'getActivityEvent' => [$originalApiKey, $eventId]] as $method => $arguments) {
    foreach ([403, 500] as $responseCode) {
        $responseBody = '{"error":"Offline OA rejection"}';
        $requests = [];

        try {
            call_user_func_array([$feed, $method], $arguments);
            throw new RuntimeException('OA API error was suppressed');
        } catch (ApiError $error) {
            if ($error->getCode() !== $responseCode || $error->getMessage() !== 'Offline OA rejection'
                || $error->getSource() !== $responseBody) {
                throw new RuntimeException('OA API error details changed', 0, $error);
            }
        }
        expectOaActivityRequest($method === 'getActivityFeed' ? $filteredPath : $eventPath);
    }
}

foreach ([
    ['getActivityFeed', ['', []]],
    ['getActivityFeed', ['bad key', []]],
    ['getActivityEvent', ["bad\nkey", 'event']],
    ['getActivityEvent', [$originalApiKey, '']],
    ['getActivityEvent', [$originalApiKey, ' ']],
    ['getActivityEvent', [$originalApiKey, '.']],
    ['getActivityEvent', [$originalApiKey, '..']],
    ['getActivityEvent', [$originalApiKey, 'other/event']],
    ['getActivityFeed', [$originalApiKey, ['from_ts' => '1']]],
    ['getActivityFeed', [$originalApiKey, ['offset' => false]]],
    ['getActivityFeed', [$originalApiKey, ['limit' => []]]],
    ['getActivityFeed', [$originalApiKey, ['type' => []]]],
    ['getActivityFeed', [$originalApiKey, ['hidden' => 0]]],
] as [$method, $arguments]) {
    $requests = [];

    try {
        call_user_func_array([$feed, $method], $arguments);
        throw new RuntimeException('Invalid OA inputs were accepted');
    } catch (BadParam $error) {
        if ($requests !== []) {
            throw new RuntimeException('Invalid OA inputs reached the transport');
        }
    }
}

// Both actual CLI modes use the explicit environment key and retain decoded results.
$previousEnvironmentKey = getenv('ROUTE4ME_OA_ORIGINAL_API_KEY');
$filterFile = tempnam(sys_get_temp_dir(), 'oa-feed-offline-');
$responseCode = 200;
$response = ['data' => [], 'metadata' => ['total' => 0]];
$responseBody = json_encode($response);

try {
    file_put_contents($filterFile, json_encode($filters));
    putenv('ROUTE4ME_OA_ORIGINAL_API_KEY=' . $originalApiKey);
    foreach ([
        [['all'], '/all'],
        [['all', $filterFile], $filteredPath],
        [['event', $eventId], $eventPath],
    ] as [$arguments, $expectedPath]) {
        $requests = [];
        ob_start();

        try {
            $exampleResult = (static function ($arguments) {
                $argv = array_merge(['ActivityFeed.php'], $arguments);
                require __DIR__ . '/../examples/OA/ActivityFeed.php';

                return $result;
            })($arguments);
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if ($exampleResult !== $response || $output !== 'OA activity response received.' . PHP_EOL) {
            throw new RuntimeException('OA example result or output changed');
        }
        expectOaActivityRequest($expectedPath);
    }
} finally {
    unlink($filterFile);
    putenv($previousEnvironmentKey === false ? 'ROUTE4ME_OA_ORIGINAL_API_KEY' : 'ROUTE4ME_OA_ORIGINAL_API_KEY=' . $previousEnvironmentKey);
}

// An unrelated account request retains the pre-existing authentication and redirect defaults.
$requests = [];
Route4Me::makeRequst(['url' => '/subsequent', 'query' => ['api_key' => 'ignored']]);
if (count($requests) !== 1 || $requests[0][CURLOPT_URL] !== 'https://configured.invalid/subsequent'
    || !in_array('Authorization: Bearer unrelated-account-key', $requests[0][CURLOPT_HTTPHEADER], true)
    || $requests[0][CURLOPT_FOLLOWLOCATION] !== true) {
    throw new RuntimeException('OA calls changed the next account request');
}
restore_error_handler();
