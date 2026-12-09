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

// Exercise the public method without opening any network connection.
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

$params = OptimizationProblemParams::fromArray([
    'addresses' => [
        ['address' => 'Offline delivery', 'lat' => 0, 'lng' => 0, 'time' => 0],
    ],
    'parameters' => [
        'algorithm_type' => 1, 'route_name' => 'Offline prediction', 'route_time' => 0, 'rt' => false, 'store_route' => false,
    ],
]);
$params->addDepot(Address::fromArray([
    'address' => 'Offline depot', 'lat' => 1, 'lng' => 2, 'is_depot' => true,
]));
$originalParams = serialize($params);
Route4Me::setBaseUrl('https://offline.invalid/custom');
Route4Me::setApiKey('offline-key');
$GLOBALS['responseCode'] = 200;

$cases = [
    ['time-prediction' => [
        ['model' => 'matrix', 'value' => 0, 'unit' => 'seconds'],
        ['model' => 'optimization', 'value' => 12, 'unit' => 'seconds'],
        ['model' => 'direction', 'value' => 3, 'unit' => 'seconds'],
    ]],
    ['time-prediction' => []],
    [],
];

foreach ($cases as $response) {
    $GLOBALS['response'] = $response;
    $result = OptimizationProblem::predictOptimizationTime($params);
    $request = $GLOBALS['capturedRequest'];
    $body = json_decode($request[CURLOPT_POSTFIELDS], true);
    if ($request[CURLOPT_URL] !== 'https://offline.invalid/custom/api.v4/predict-optimization-time.php'
        || !in_array('Authorization: Bearer offline-key', $request[CURLOPT_HTTPHEADER], true)
        || ($request[CURLOPT_POST] ?? null) !== 1
        || isset($request[CURLOPT_CUSTOMREQUEST])
        || !in_array('Content-Type: application/json', $request[CURLOPT_HTTPHEADER], true)
        || $result !== $response
    ) {
        throw new RuntimeException('Prediction request or response changed');
    }
    if ($body !== [
        'addresses' => [['address' => 'Offline delivery', 'is_depot' => false, 'lat' => 0, 'lng' => 0, 'time' => 0]],
        'depots' => [['address' => 'Offline depot', 'is_depot' => true, 'lat' => 1, 'lng' => 2]],
        'parameters' => ['rt' => false, 'route_name' => 'Offline prediction', 'route_time' => 0, 'store_route' => false, 'algorithm_type' => 1],
    ]) {
        throw new RuntimeException('Prediction payload lost or changed optimization fields');
    }
    if (serialize($params) !== $originalParams || Route4Me::getBaseUrl() !== 'https://offline.invalid/custom') {
        throw new RuntimeException('Prediction mutated caller state');
    }
}

$GLOBALS['responseCode'] = 422;
$GLOBALS['response'] = ['error' => 'Invalid prediction parameters'];

try {
    OptimizationProblem::predictOptimizationTime($params);
    throw new RuntimeException('Missing prediction API error');
} catch (ApiError $error) {
    if ($error->getCode() !== 422 || $error->getMessage() !== 'Invalid prediction parameters') {
        throw new RuntimeException('Prediction API error changed', 0, $error);
    }
}

restore_error_handler();
