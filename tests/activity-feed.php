<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Enum\Endpoint;
use Route4Me\Exception\ApiError;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Capture transport options and supply responses without contacting an API.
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
    $GLOBALS['capturedRequest'] = $handle->options;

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

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

$filters = ['route_id' => 'offline-route', 'activity_type' => 'note-insert', 'limit' => 10, 'offset' => 0];
$model = ActivityParameters::fromArray($filters);
$expectedFilters = ['route_id' => 'offline-route', 'activity_type' => 'note-insert', 'limit' => '10', 'offset' => '0'];
$cases = [
    'omitted parameters' => [[], []],
    'null parameters' => [[null], []],
    'empty parameters' => [[[]], []],
    'array filters' => [[array_merge($filters, ['unknown_field' => 'ignored'])], $expectedFilters],
    'object filters' => [[(object)$filters], $expectedFilters],
    'SDK parameter model' => [[$model], $expectedFilters],
    'null fields omitted and zero preserved' => [[['route_id' => null, 'activity_type' => null, 'limit' => 0, 'offset' => 0]], ['limit' => '0', 'offset' => '0']],
];
$responses = [
    [],
    ['results' => []],
    ['results' => [['activity_id' => 'offline-activity', 'activity_type' => 'note-insert']], 'total' => 1],
];

Route4Me::setBaseUrl('https://offline.invalid/proxy');
Route4Me::setApiKey('offline-key');
$GLOBALS['responseCode'] = 200;

foreach ($cases as $name => [$arguments, $expectedQuery]) {
    foreach ($responses as $response) {
        $GLOBALS['responseBody'] = json_encode($response);
        $GLOBALS['capturedRequest'] = null;
        $originalArguments = serialize($arguments);
        $result = ActivityParameters::getActivityFeed(...$arguments);
        $request = $GLOBALS['capturedRequest'];

        $url = parse_url($request[CURLOPT_URL]);
        parse_str($url['query'] ?? '', $query);
        if ($url['host'] !== 'offline.invalid' || $url['path'] !== '/proxy' . Endpoint::ACTIVITY_FEED
            || $query !== $expectedQuery
            || !in_array('Authorization: Bearer offline-key', $request[CURLOPT_HTTPHEADER], true)
        ) {
            throw new RuntimeException('Unexpected activity feed query for ' . $name);
        }

        if (isset($request[CURLOPT_POSTFIELDS]) || !empty($request[CURLOPT_POST])
            || ($request[CURLOPT_CUSTOMREQUEST] ?? 'GET') !== 'GET'
        ) {
            throw new RuntimeException('Activity feed did not use a bodyless GET for ' . $name);
        }

        if ($result !== $response || serialize($arguments) !== $originalArguments
            || Route4Me::getBaseUrl() !== 'https://offline.invalid/proxy'
        ) {
            throw new RuntimeException('Activity feed response or caller state changed for ' . $name);
        }
    }
}

$GLOBALS['responseCode'] = 422;
$GLOBALS['responseBody'] = '{"error":"offline rejection"}';
$caught = false;

try {
    ActivityParameters::getActivityFeed($filters);
} catch (ApiError $error) {
    if ($error->getMessage() !== 'offline rejection' || $error->getCode() !== 422) {
        throw $error;
    }
    $caught = true;
}
if (!$caught) {
    throw new RuntimeException('Activity feed did not propagate the API error');
}

// Existing readers retain their legacy endpoint; logging retains its V4 POST.
$GLOBALS['responseCode'] = 200;
$GLOBALS['responseBody'] = '[]';
foreach (['getActivities', 'searchActivities', 'sendUserMessage'] as $method) {
    ActivityParameters::$method([]);
    $request = $GLOBALS['capturedRequest'];
    $expectedPath = $method === 'sendUserMessage' ? Endpoint::ACTIVITY_FEED : Endpoint::GET_ACTIVITIES;
    if (parse_url($request[CURLOPT_URL], PHP_URL_PATH) !== '/proxy' . $expectedPath
        || !empty($request[CURLOPT_POST]) !== ($method === 'sendUserMessage')
    ) {
        throw new RuntimeException('Existing activity method changed: ' . $method);
    }
}

restore_error_handler();
