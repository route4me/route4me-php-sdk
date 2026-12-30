<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\V5\Enum\Endpoint;
use Route4Me\V5\Routes\RouteStatus;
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

// All reads and mutations are intercepted; no provider calls are made.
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
$statuses = new RouteStatus();
$routeId = 'offline+route ?#';
$encodedRouteId = 'offline%2Broute%20%3F%23';
$status = ['route_id' => $routeId, 'status' => 'started', 'lat' => 0, 'lng' => 0, 'started_at' => 0, 'completed_at' => null];
$update = ['status' => 'started', 'lat' => 0, 'lng' => 0, 'event_timestamp' => 0];
$cases = [
    'current status' => ['getRouteStatus', [$routeId], '/' . $encodedRouteId, '', null, $status],
    'unfiltered history' => ['getRouteStatusHistory', [$routeId], '/' . $encodedRouteId . '/history', '', null, ['data' => []]],
    'filtered history' => [
        'getRouteStatusHistory',
        [$routeId, ['order_by' => 'asc', 'start' => 0, 'end' => 172800, 'unrelated' => 'excluded']],
        '/' . $encodedRouteId . '/history',
        'order_by=asc&start=0&end=172800',
        null,
        ['data' => [$status]],
    ],
    'rollback' => ['rollbackRouteStatus', [$routeId], '/' . $encodedRouteId . '/rollback', '', null, $status],
    'update' => ['updateRouteStatus', [$routeId, $update + ['route_id' => 'excluded', 'unrelated' => 'excluded']], '/' . $encodedRouteId, '', json_encode($update), $status],
    'cancel with reason' => ['updateRouteStatus', [$routeId, ['status' => 'canceled', 'reason' => 'Weather']], '/' . $encodedRouteId, '', '{"status":"canceled","reason":"Weather"}', $status],
    'cancel with reason code' => ['updateRouteStatus', [$routeId, ['status' => 'canceled', 'reason_code' => 'OTHER']], '/' . $encodedRouteId, '', '{"status":"canceled","reason_code":"OTHER"}', $status],
    'empty update object' => ['updateRouteStatus', [$routeId, []], '/' . $encodedRouteId, '', '{}', []],
    'planned routes' => ['setPlannedRouteStatus', [[$routeId, 'route"two']], '/planned', '', json_encode(['route_ids' => [$routeId, 'route"two']]), ['data' => [$status]]],
    'empty planned list' => ['setPlannedRouteStatus', [[]], '/planned', '', '{"route_ids":[]}', ['data' => []]],
    'nonsequential planned list' => ['setPlannedRouteStatus', [[2 => $routeId, 5 => 'route-two']], '/planned', '', json_encode(['route_ids' => [$routeId, 'route-two']]), ['data' => []]],
];

foreach ($cases as $name => [$method, $arguments, $path, $query, $body, $response]) {
    $originalArguments = $arguments;
    $responseCode = $body === null ? 200 : 201;
    $responseBody = json_encode($response);
    $requestCount = 0;
    if (call_user_func_array([$statuses, $method], $arguments) !== $response || $requestCount !== 1) {
        throw new RuntimeException('Route status response changed for ' . $name);
    }
    if (($requestOptions[CURLOPT_URL] ?? null) !== Endpoint::ROUTE_STATUS . $path . ($query !== '' ? '?' . $query : '')
        || !in_array('Authorization: Bearer offline-key', $requestOptions[CURLOPT_HTTPHEADER], true)
        || isset($requestOptions[CURLOPT_CUSTOMREQUEST])
    ) {
        throw new RuntimeException('Incorrect route status endpoint for ' . $name);
    }
    if ($body === null) {
        if (isset($requestOptions[CURLOPT_POST]) || isset($requestOptions[CURLOPT_POSTFIELDS])) {
            throw new RuntimeException('Expected GET without body for ' . $name);
        }
    } elseif (($requestOptions[CURLOPT_POST] ?? null) !== 1
        || ($requestOptions[CURLOPT_POSTFIELDS] ?? null) !== $body
        || !in_array('Content-Type: application/json', $requestOptions[CURLOPT_HTTPHEADER], true)
    ) {
        throw new RuntimeException('Incorrect JSON POST request for ' . $name);
    }
    if ($arguments !== $originalArguments || Route4Me::getBaseUrl() !== 'https://configured.invalid'
        || Route4Me::getApiKey() !== 'offline-key'
    ) {
        throw new RuntimeException('Caller state changed for ' . $name);
    }

    $responseCode = 403;
    $responseBody = '{"error":"Access denied"}';
    $errorThrown = false;

    try {
        call_user_func_array([$statuses, $method], $arguments);
    } catch (ApiError $error) {
        $errorThrown = true;
        if ($error->getCode() !== 403 || $error->getMessage() !== 'Access denied' || $error->getSource() !== $responseBody) {
            throw new RuntimeException('API error details changed', 0, $error);
        }
    }
    if (!$errorThrown) {
        throw new RuntimeException('API error was suppressed for ' . $name);
    }
}

$responseCode = 200;
$responseBody = '[]';
Route4Me::makeRequst(['url' => '/subsequent', 'method' => 'GET']);
if ($requestOptions[CURLOPT_URL] !== 'https://configured.invalid/subsequent'
    || !in_array('Authorization: Bearer offline-key', $requestOptions[CURLOPT_HTTPHEADER], true)) {
    throw new RuntimeException('Route status request changed subsequent request host');
}

restore_error_handler();
