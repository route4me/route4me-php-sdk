<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\V5\Routes\AddonRoutesApi\Route as AddonRoute;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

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

function checkRouteRequest($host, $method, array $query, $body, $configuredHost)
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected one route request');
    }
    $request = $GLOBALS['requests'][0];
    $headers = ['User-Agent: Route4Me php-sdk'];
    if (isset($query['recompute_directions']) && $body !== null) {
        $headers[] = 'Content-Type: application/json';
    }
    $headers[] = 'Authorization: Bearer offline-key';
    if ($request[CURLOPT_URL] !== $host . '/api.v4/route.php?' . http_build_query($query)
        || ($request[CURLOPT_CUSTOMREQUEST] ?? 'GET') !== $method || isset($request[CURLOPT_POST])
        || ($request[CURLOPT_POSTFIELDS] ?? null) !== ($body === null ? null : json_encode($body))
        || $request[CURLOPT_HTTPHEADER] !== $headers
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true) {
        throw new RuntimeException('Route method, URL, query, body or transport options changed');
    }
    if (Route4Me::getBaseUrl() !== $configuredHost || Route4Me::getApiKey() !== 'offline-key') {
        throw new RuntimeException('Route request changed shared configuration');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

// Construct before configuring the caller host: constructor behavior is separate.
$routes = [new Route(), new AddonRoute()];
Route4Me::setBaseUrl('https://configured.invalid');
Route4Me::setApiKey('offline-key');
$routeId = 'offline route/&+';
$parameters = (object)['member_id' => 7];
$addresses = [['route_destination_id' => 7, 'sequence_no' => 0]];
$record = ['route_id' => $routeId, 'future_field' => ['retained' => false]];
$cases = [
    // The published recompute request keeps the flag in the query and parameters in JSON.
    [['route_id' => $routeId, 'recompute_directions' => 1, 'parameters' => $parameters, 'api_key' => 'ignored'],
        ['route_id' => $routeId, 'recompute_directions' => 1], ['parameters' => $parameters]],
    // Existing query/body fields and zero/false values keep their old serialization.
    [['route_id' => $routeId, 'reoptimize' => 0, 'route_destination_id' => 7, 'recompute_directions' => 0,
        'addresses' => $addresses, 'parameters' => $parameters, 'unlink_from_master_optimization' => false, 'unknown' => 'ignored'],
        ['route_id' => $routeId, 'reoptimize' => 0, 'route_destination_id' => 7, 'recompute_directions' => 0],
        ['addresses' => $addresses, 'parameters' => $parameters, 'unlink_from_master_optimization' => false]],
    [['route_id' => $routeId, 'recompute_directions' => false], ['route_id' => $routeId, 'recompute_directions' => false], null],
    [['route_id' => $routeId, 'recompute_directions' => null], ['route_id' => $routeId], null],
    [['route_id' => $routeId, 'parameters' => $parameters], ['route_id' => $routeId], ['parameters' => $parameters]],
    [['route_id' => $routeId], ['route_id' => $routeId], null],
];
foreach ($routes as $index => $route) {
    // V4 honors the configured host; the V5 addon already scopes these V4 calls.
    $host = $index === 0 ? 'https://configured.invalid' : 'https://api.route4me.com';
    foreach ($cases as [$params, $query, $body]) {
        $original = serialize($params);
        foreach ([$record, [], null] as $expected) {
            $responseCode = 200;
            $responseBody = json_encode($expected);
            $requests = [];
            if ($route->updateRoute($params) !== $expected || serialize($params) !== $original) {
                throw new RuntimeException('Route update response or caller input changed');
            }
            checkRouteRequest($host, 'PUT', $query, $body, 'https://configured.invalid');
        }
        $responseCode = 422;
        $responseBody = '{"error":"Offline invalid route"}';
        $requests = [];

        try {
            $route->updateRoute($params);
            throw new RuntimeException('Route update API error was suppressed');
        } catch (ApiError $error) {
            if ($error->getCode() !== 422 || $error->getMessage() !== 'Offline invalid route' || $error->getSource() !== $responseBody) {
                throw new RuntimeException('Route update API error details changed', 0, $error);
            }
        }
        checkRouteRequest($host, 'PUT', $query, $body, 'https://configured.invalid');
    }

    // These are existing GET readers, not the conflicting historical POST variants.
    $pointQueries = [
        ['route_id' => $routeId, 'route_path_output' => 'Points'],
        ['route_id' => $routeId, 'route_path_output' => 'Points', 'compress_path_points' => true],
        ['route_id' => $routeId, 'directions' => 1],
    ];
    foreach ($pointQueries as $query) {
        foreach ([$query, (object)$query] as $params) {
            $original = serialize($params);
            foreach ([['path' => [], 'directions' => [], 'future_field' => false], [], null] as $expected) {
                $responseCode = 200;
                $responseBody = json_encode($expected);
                $requests = [];
                if ($route->getRoutePoints($params) !== $expected || serialize($params) !== $original) {
                    throw new RuntimeException('Existing route path reader changed response or input');
                }
                checkRouteRequest($host, 'GET', $query, null, 'https://configured.invalid');
            }
        }
    }
}
$requests = [];
Route4Me::makeRequst(['url' => '/subsequent']);
if ($requests[0][CURLOPT_URL] !== 'https://configured.invalid/subsequent'
    || !in_array('Authorization: Bearer offline-key', $requests[0][CURLOPT_HTTPHEADER], true)) {
    throw new RuntimeException('Route operations affected a subsequent request');
}

$previousKey = getenv('ROUTE4ME_API_KEY');
putenv('ROUTE4ME_API_KEY=offline-key');
$inputFile = tempnam(sys_get_temp_dir(), 'recompute-offline-');
Route4Me::setBaseUrl('https://api.route4me.com');

try {
    file_put_contents($inputFile, json_encode($parameters));
    $responseCode = 200;
    $responseBody = json_encode($record);
    $requests = [];
    ob_start();

    try {
        (static function ($routeId, $inputFile) {
            $argv = ['RecomputeRouteDirections.php', $routeId, $inputFile];
            require __DIR__ . '/../examples/Routes/RecomputeRouteDirections.php';
        })($routeId, $inputFile);
        $output = ob_get_contents();
    } finally {
        ob_end_clean();
    }
    if ($output !== 'Route directions recomputation response received.' . PHP_EOL) {
        throw new RuntimeException('Recomputation example emitted private data or unexpected output');
    }
    checkRouteRequest(
        'https://api.route4me.com',
        'PUT',
        ['route_id' => $routeId, 'recompute_directions' => 1],
        ['parameters' => $parameters],
        'https://api.route4me.com'
    );
} finally {
    unlink($inputFile);
    putenv($previousKey === false ? 'ROUTE4ME_API_KEY' : 'ROUTE4ME_API_KEY=' . $previousKey);
}
restore_error_handler();
