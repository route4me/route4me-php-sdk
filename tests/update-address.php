<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Enum\Endpoint;
use Route4Me\V5\Routes\AddonRoutesApi\Route as RouteV5;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Capture requests in this process, including the V5 class's V4 endpoint override.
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

    return '{"route_destination_id":123,"alias":"Updated"}';
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return 200;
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

$explicitAddress = ['alias' => 'Explicit address', 'custom_fields' => ['reference' => 'offline']];
$storedAddress = ['alias' => 'Stored address', 'route_destination_id' => 123];
$parameters = (object)['custom_fields' => ['reference' => 'parameter fallback']];
$modelAddress = new Address();
$modelAddress->alias = 'Address model';
$modelAddress->route_destination_id = 123;

$cases = [
    'default properties' => [[], null, []],
    'null properties' => [['addresses' => null, 'parameters' => null], null, []],
    'null addresses with parameters' => [['addresses' => null, 'parameters' => $parameters], null, (array)$parameters],
    'empty addresses with parameters' => [['addresses' => [], 'parameters' => $parameters], null, (array)$parameters],
    'missing first address with parameters' => [['addresses' => [1 => $storedAddress], 'parameters' => $parameters], null, (array)$parameters],
    'array parameters' => [['parameters' => $explicitAddress], null, $explicitAddress],
    'stored address takes precedence' => [['addresses' => [$storedAddress], 'parameters' => $parameters], null, $storedAddress],
    'stored model address' => [['addresses' => [$modelAddress]], null, $modelAddress],
    'explicit address with no state' => [[], $explicitAddress, $explicitAddress],
    'explicit address takes precedence' => [['addresses' => [$storedAddress], 'parameters' => $parameters], $explicitAddress, $explicitAddress],
    'explicit empty address takes precedence' => [['addresses' => [$storedAddress], 'parameters' => $parameters], [], []],
    'explicit model address' => [[], $modelAddress, $modelAddress],
];

foreach ([Route::class, RouteV5::class] as $routeClass) {
    foreach ($cases as $name => [$state, $address, $expectedBody]) {
        $route = new $routeClass();
        $route->route_id = 'offline-route';
        foreach ($state as $property => $value) {
            $route->{$property} = $value;
        }
        Route4Me::setBaseUrl('https://offline.invalid');
        Route4Me::setApiKey('offline-key');
        $originalRoute = serialize($route);
        $originalAddress = serialize($address);
        $GLOBALS['capturedRequest'] = null;

        $result = $route->updateAddress($address);
        $request = $GLOBALS['capturedRequest'];
        $caseName = $routeClass . ': ' . $name;
        if (($request[CURLOPT_CUSTOMREQUEST] ?? null) !== 'PUT') {
            throw new RuntimeException('Expected PUT for ' . $caseName);
        }

        $url = parse_url($request[CURLOPT_URL]);
        parse_str($url['query'] ?? '', $query);
        $expectedHost = $routeClass === Route::class ? 'offline.invalid' : parse_url(Endpoint::BASE_URL, PHP_URL_HOST);
        if ($url['host'] !== $expectedHost || $url['path'] !== Endpoint::ADDRESS_V4
            || ($query['route_id'] ?? null) !== 'offline-route'
        ) {
            throw new RuntimeException('Unexpected address target for ' . $caseName);
        }

        if (($request[CURLOPT_POSTFIELDS] ?? null) !== json_encode($expectedBody)) {
            throw new RuntimeException('Unexpected address payload for ' . $caseName);
        }

        if ($result !== ['route_destination_id' => 123, 'alias' => 'Updated']) {
            throw new RuntimeException('Unexpected address response for ' . $caseName);
        }

        if (serialize($route) !== $originalRoute || serialize($address) !== $originalAddress) {
            throw new RuntimeException('Caller data changed for ' . $caseName);
        }
    }
}

restore_error_handler();
