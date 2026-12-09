<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\V5\Routes\AddonRoutesApi\Route;
use RuntimeException;

spl_autoload_register(static function ($class) {
    if (strpos($class, 'Route4Me\\') !== 0) {
        return;
    }
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Intercept transfers while exercising the public methods and real transport.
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

function curl_exec($handle)
{
    ++$GLOBALS['requestCount'];

    return $GLOBALS['responseBody'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL option');
    }

    return $GLOBALS['responseCode'];
}

function inspectCustomDataRequest($path, $body)
{
    $options = $GLOBALS['requestOptions'];
    $expectedUrl = 'https://wh.route4me.com/modules/api/v5.0/routes/' . $path;
    if ($GLOBALS['requestCount'] !== 1 || ($options[CURLOPT_URL] ?? null) !== $expectedUrl
        || !in_array('Authorization: Bearer offline-test-key', $options[CURLOPT_HTTPHEADER], true)
        || Route4Me::getBaseUrl() !== 'https://example.invalid') {
        throw new RuntimeException('Wrong request URL, count or shared base URL');
    }
    if ($body === null) {
        if (!empty($options[CURLOPT_POST]) || isset($options[CURLOPT_POSTFIELDS]) || isset($options[CURLOPT_CUSTOMREQUEST])) {
            throw new RuntimeException('Expected a bodyless GET request');
        }
    } elseif (empty($options[CURLOPT_POST])
        || json_decode($options[CURLOPT_POSTFIELDS] ?? '', true) !== $body
        || !in_array('Content-Type: application/json', $options[CURLOPT_HTTPHEADER], true)) {
        throw new RuntimeException('Expected a JSON POST request with route_ids');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE);

Route4Me::setApiKey('offline-test-key');
$routeId = '0123456789ABCDEF0123456789ABCDEF';
$secondRouteId = 'abcdef0123456789abcdef0123456789';
$cases = [
    [static function () use ($routeId) {
        return Route::getRouteCustomData($routeId);
    }, $routeId . '/custom-data', null, ['reference' => 'A & B', 'count' => 0, 'enabled' => false, 'empty' => null]],
    [static function () use ($routeId, $secondRouteId) {
        return Route::getBulkRouteCustomData([2 => $routeId, 7 => $secondRouteId]);
    }, 'custom-data/bulk', ['route_ids' => [$routeId, $secondRouteId]], ['data' => [$routeId => ['reference' => 'A'], $secondRouteId => []]]],
    [static function () {
        return Route::getRouteCustomDataKeys();
    }, 'custom-data/keys', null, ['reference', 'delivery note']],
];

foreach ($cases as $case) {
    [$call, $path, $body, $response] = $case;
    foreach ([$response, []] as $fixture) {
        $requestCount = 0;
        $requestOptions = [];
        $responseCode = 200;
        $responseBody = json_encode($fixture);
        Route4Me::setBaseUrl('https://example.invalid');
        if ($call() !== $fixture) {
            throw new RuntimeException('Decoded response was changed');
        }
        inspectCustomDataRequest($path, $body);
    }

    $requestCount = 0;
    $requestOptions = [];
    $responseCode = 403;
    $responseBody = '{"error":"Fixture request rejected"}';
    $caughtError = null;

    try {
        $call();
    } catch (ApiError $error) {
        $caughtError = $error;
    }
    if ($caughtError === null || $caughtError->getCode() !== 403
        || $caughtError->getMessage() !== 'Fixture request rejected' || $caughtError->getSource() !== $responseBody) {
        throw new RuntimeException('API error propagation changed');
    }
    inspectCustomDataRequest($path, $body);
}

// An identifier remains one path segment, even if it contains URL delimiters.
$requestCount = 0;
$requestOptions = [];
$responseCode = 200;
$responseBody = '{}';
Route::getRouteCustomData('route-with ?#&');
inspectCustomDataRequest('route-with%20%3F%23%26/custom-data', null);

$requestCount = 0;

try {
    Route::getRouteCustomData('route/with');
    throw new RuntimeException('Invalid route path was accepted');
} catch (BadParam $error) {
    if ($requestCount !== 0) {
        throw new RuntimeException('Invalid route path reached the transport');
    }
}

// An empty bulk list remains a JSON list for the API to validate.
$requestCount = 0;
$requestOptions = [];
Route::getBulkRouteCustomData([]);
inspectCustomDataRequest('custom-data/bulk', ['route_ids' => []]);

restore_error_handler();
