<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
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

function checkRouteAction($pathAndQuery, $method, $body, $configuredHost)
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected one route action request');
    }
    $request = $GLOBALS['requests'][0];
    $headers = ['User-Agent: Route4Me php-sdk'];
    if ($method === 'POST') {
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        if (($request[CURLOPT_POST] ?? null) !== 1 || ($request[CURLOPT_POSTREDIR] ?? null) !== 7
            || isset($request[CURLOPT_CUSTOMREQUEST])) {
            throw new RuntimeException('Route rename did not use POST');
        }
    } else {
        if ($method === 'PUT') {
            $headers[] = 'Content-Type: application/json';
        }
        if (($request[CURLOPT_CUSTOMREQUEST] ?? null) !== $method || isset($request[CURLOPT_POST])) {
            throw new RuntimeException('Route action sent the wrong HTTP method');
        }
    }
    $headers[] = 'Authorization: Bearer offline-key';
    if ($request[CURLOPT_URL] !== 'https://api.route4me.com' . $pathAndQuery
        || ($request[CURLOPT_POSTFIELDS] ?? null) !== $body || $request[CURLOPT_HTTPHEADER] !== $headers
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true
        || Route4Me::getBaseUrl() !== $configuredHost || Route4Me::getApiKey() !== 'offline-key') {
        throw new RuntimeException('Route action encoding, body, headers or caller configuration changed');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);
// Existing Route construction sets the default host; configure the caller afterward.
$route = new Route();
Route4Me::setBaseUrl('https://configured.invalid');
Route4Me::setApiKey('offline-key');
$routeId = 'route /&+';
$routeName = 'Offline café &+=~?';
$renameBody = 'route_name=Offline+caf%C3%A9+%26%2B%3D%7E%3F&route_id=route+%2F%26%2B';
$renamePath = '/actions/route/rename_route.php?format=json';
$removePath = '/api.v4/route.php?route_id=route+%2F%26%2B&route_destination_id=7&format=json';
$movePath = '/api.v4/route.php?route_id=route+%2F%26%2B';
$moveBody = '{ "addresses": [{"route_destination_id":987654321098765432101, "sequence_no":0, "is_depot":false},'
    . '{"route_destination_id":7, "sequence_no":1}], "additional":null }';
$cases = [
    ['moveAddressesToRoute', [$routeId, $moveBody], $movePath, 'PUT', $moveBody,
        ['route_id' => $routeId, 'addresses' => [['route_destination_id' => 7]], 'additional' => null]],
    ['moveAddressesToRoute', [$routeId, '{}'], $movePath, 'PUT', '{}', ['addresses' => []]],
    ['renameRoute', [$routeId, $routeName], $renamePath, 'POST', $renameBody,
        ['success' => true, 'error' => null, 'future_field' => false]],
    ['renameRoute', [$routeId, ''], $renamePath, 'POST', 'route_name=&route_id=route+%2F%26%2B',
        ['success' => false, 'error' => 'Offline rejected name']],
    ['removeRouteDestination', [$routeId, 7], $removePath, 'DELETE', null, ['deleted' => true, 'future_field' => false]],
    ['removeRouteDestination', [$routeId, '7'], $removePath, 'DELETE', null, ['deleted' => false]],
    ['removeRouteDestination', [$routeId, 'destination /&+'],
        '/api.v4/route.php?route_id=route+%2F%26%2B&route_destination_id=destination+%2F%26%2B&format=json',
        'DELETE', null, ['deleted' => false]],
];
foreach ($cases as [$method, $arguments, $path, $verb, $body, $response]) {
    $original = serialize($arguments);
    foreach ([$response, [], null] as $expected) {
        $responseCode = 200;
        $responseBody = json_encode($expected);
        $requests = [];
        if (call_user_func_array([$route, $method], $arguments) !== $expected || serialize($arguments) !== $original) {
            throw new RuntimeException('Route action changed response or caller arguments');
        }
        checkRouteAction($path, $verb, $body, 'https://configured.invalid');
    }
    foreach ([[403, '{"error":"Offline denied"}', 'Offline denied'],
        [200, '{"errors":["Offline rejected"]}', 'Offline rejected']] as [$responseCode, $responseBody, $message]) {
        $requests = [];

        try {
            call_user_func_array([$route, $method], $arguments);
            throw new RuntimeException('Route action API error was suppressed');
        } catch (ApiError $error) {
            if ($error->getCode() !== $responseCode || $error->getMessage() !== $message || $error->getSource() !== $responseBody) {
                throw new RuntimeException('Route action API error details changed', 0, $error);
            }
        }
        checkRouteAction($path, $verb, $body, 'https://configured.invalid');
    }
}
$invalidCases = [
    ['moveAddressesToRoute', ['', '{}']], ['moveAddressesToRoute', [$routeId, '[]']],
    ['moveAddressesToRoute', [$routeId, 'null']], ['moveAddressesToRoute', [$routeId, '{"addresses":']],
    ['renameRoute', ['', 'name']], ['renameRoute', [' ', 'name']], ['renameRoute', [null, 'name']],
    ['renameRoute', [$routeId, null]], ['renameRoute', [$routeId, []]],
    ['removeRouteDestination', ['', 7]], ['removeRouteDestination', [false, 7]],
    ['removeRouteDestination', [$routeId, '']], ['removeRouteDestination', [$routeId, ' ']],
    ['removeRouteDestination', [$routeId, null]], ['removeRouteDestination', [$routeId, false]],
    ['removeRouteDestination', [$routeId, []]],
];
foreach ($invalidCases as [$method, $arguments]) {
    $requests = [];

    try {
        call_user_func_array([$route, $method], $arguments);
        throw new RuntimeException('Invalid route action input was accepted');
    } catch (BadParam $error) {
        if ($requests !== []) {
            throw new RuntimeException('Invalid route action reached transport');
        }
    }
}
// The raw POST opt-in leaves ordinary JSON bodies and the default host unchanged.
$responseCode = 200;
$responseBody = '{"ok":true}';
foreach ([['body' => 'raw&value=1'], ['body' => 'raw&value=1', 'body_raw' => false],
    ['body' => ['value' => false]]] as $options) {
    $requests = [];
    Route4Me::makeRequst(['url' => '/legacy', 'method' => 'POST'] + $options);
    if ($requests[0][CURLOPT_URL] !== 'https://configured.invalid/legacy'
        || !in_array('Authorization: Bearer offline-key', $requests[0][CURLOPT_HTTPHEADER], true)
        || $requests[0][CURLOPT_POSTFIELDS] !== json_encode($options['body'])) {
        throw new RuntimeException('Route actions changed default POST serialization');
    }
}
foreach ([
    ['method' => 'PUT', 'body' => 'plain text'],
    ['method' => 'PUT', 'body' => $moveBody, 'body_raw' => false],
    ['method' => 'PUT', 'body' => ['value' => false]],
    ['method' => 'DELETE', 'body' => $moveBody, 'body_raw' => true],
] as $options) {
    $requests = [];
    Route4Me::makeRequst(['url' => '/legacy'] + $options);
    if (count($requests) !== 1 || $requests[0][CURLOPT_POSTFIELDS] !== json_encode($options['body'])) {
        throw new RuntimeException('Ordinary PUT or DELETE body serialization changed');
    }
}
$previousKey = getenv('R4M_API_KEY');
putenv('R4M_API_KEY=offline-key');
$moveFile = tempnam(sys_get_temp_dir(), 'route-move-');
$examples = [
    ['MoveAddressesToRoute.php', [$routeId, $moveFile], $movePath, 'PUT', $moveBody, 'Route address move response received.'],
    ['RenameRoute.php', [$routeId, $routeName], $renamePath, 'POST', $renameBody, 'Route rename response received.'],
    ['RemoveRouteDestinationV4.php', [$routeId, '7'], $removePath, 'DELETE', null, 'Route destination removal response received.'],
];

try {
    file_put_contents($moveFile, $moveBody);
    foreach ($examples as [$example, $arguments, $path, $verb, $body, $message]) {
        Route4Me::setBaseUrl('https://api.route4me.com');
        $responseCode = 200;
        $responseBody = '{"success":true,"deleted":true}';
        $requests = [];
        ob_start();

        try {
            (static function ($example, $arguments) {
                $argv = array_merge([$example], $arguments);
                require __DIR__ . '/../examples/Routes/' . $example;
            })($example, $arguments);
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if ($output !== $message . PHP_EOL) {
            throw new RuntimeException('Route action example emitted private data or unexpected output');
        }
        checkRouteAction($path, $verb, $body, 'https://api.route4me.com');
    }
} finally {
    unlink($moveFile);
    putenv($previousKey === false ? 'R4M_API_KEY' : 'R4M_API_KEY=' . $previousKey);
}
restore_error_handler();
