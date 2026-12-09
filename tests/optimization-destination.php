<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Inspect the public destination update without opening a network connection.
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

    return json_encode($GLOBALS['response']);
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

Route4Me::setApiKey('offline-key');
$GLOBALS['responseCode'] = 200;
$expectedBody = [
    'alias' => '', 'is_depot' => false, 'lat' => 0, 'lng' => 0, 'time' => 0,
    'custom_fields' => ['order' => '0001'], 'first_name' => 'Updated first name', 'last_name' => 'Updated last name',
];
ksort($expectedBody);
$responses = [
    ['optimization_problem_id' => 'offline-optimization', 'addresses' => [
        ['route_destination_id' => 21, 'first_name' => 'Other destination'],
        ['route_destination_id' => 22, 'first_name' => 'Updated first name'],
    ]],
    ['addresses' => []],
    [],
];

foreach ([null, 'offline-route'] as $routeId) {
    $params = array_merge($expectedBody, [
        'optimization_problem_id' => 'offline-optimization',
        'route_destination_id' => 22,
        'route_id' => $routeId,
        'unsupported_field' => 'ignored',
    ]);
    foreach ([$params, (object)$params, Address::fromArray($params)] as $input) {
        Route4Me::setBaseUrl('https://offline.invalid/custom');
        $originalInput = serialize($input);
        foreach ($responses as $response) {
            $GLOBALS['response'] = $response;
            $result = OptimizationProblem::updateDestination($input);
            $request = $GLOBALS['capturedRequest'];
            $url = parse_url($request[CURLOPT_URL]);
            parse_str($url['query'], $query);
            $expectedQuery = ['optimization_problem_id' => 'offline-optimization', 'route_destination_id' => '22'];
            if ($routeId !== null) {
                $expectedQuery['route_id'] = $routeId;
            }
            $body = json_decode($request[CURLOPT_POSTFIELDS], true);
            ksort($body);
            if ($url['scheme'] !== 'https' || $url['host'] !== 'offline.invalid'
                || $url['path'] !== '/custom/api.v4/optimization_problem.php'
                || $query !== $expectedQuery || $body !== $expectedBody
                || !in_array('Authorization: Bearer offline-key', $request[CURLOPT_HTTPHEADER], true)
                || ($request[CURLOPT_CUSTOMREQUEST] ?? null) !== 'PUT'
                || isset($request[CURLOPT_POST])
                || !in_array('Content-Type: application/json', $request[CURLOPT_HTTPHEADER], true)
                || $result !== $response
            ) {
                throw new RuntimeException('Optimization destination request or response changed');
            }
            if (serialize($input) !== $originalInput || Route4Me::getBaseUrl() !== 'https://offline.invalid/custom') {
                throw new RuntimeException('Optimization destination update mutated caller state');
            }
        }
    }
}

$GLOBALS['responseCode'] = 422;
$GLOBALS['response'] = ['error' => 'Invalid destination'];

try {
    OptimizationProblem::updateDestination($params);
    throw new RuntimeException('Missing destination API error');
} catch (ApiError $error) {
    if ($error->getCode() !== 422 || $error->getMessage() !== 'Invalid destination') {
        throw new RuntimeException('Destination API error changed', 0, $error);
    }
}

restore_error_handler();
