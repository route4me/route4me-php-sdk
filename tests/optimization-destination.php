<?php

namespace Route4Me;

use ErrorException;
use InvalidArgumentException;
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
    foreach ([$params, (object)$params, Address::fromArray($params), Address::fromArray(array_replace($params, ['is_depot' => true]))] as $input) {
        Route4Me::setBaseUrl('https://offline.invalid/custom');
        $originalInput = serialize($input);
        $expectedDestination = $expectedBody + ['route_destination_id' => 22];
        if ($input instanceof Address) {
            if ($input->is_depot === false) {
                unset($expectedDestination['is_depot']);
            } else {
                $expectedDestination['is_depot'] = true;
            }
        }
        ksort($expectedDestination);
        foreach ($responses as $response) {
            $GLOBALS['response'] = $response;
            $result = OptimizationProblem::updateDestination($input);
            $request = $GLOBALS['capturedRequest'];
            $url = parse_url($request[CURLOPT_URL]);
            parse_str($url['query'], $query);
            $expectedQuery = ['optimization_problem_id' => 'offline-optimization'];
            if ($routeId !== null) {
                $expectedQuery['route_id'] = $routeId;
            }
            $body = json_decode($request[CURLOPT_POSTFIELDS], true);
            if (array_keys($body) !== ['addresses'] || count($body['addresses']) !== 1) {
                throw new RuntimeException('Destination update must contain exactly one addresses item');
            }
            $destination = $body['addresses'][0];
            ksort($destination);
            if ($url['scheme'] !== 'https' || $url['host'] !== 'offline.invalid'
                || $url['path'] !== '/custom/api.v4/optimization_problem.php'
                || $query !== $expectedQuery || $destination !== $expectedDestination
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

$defaultAddress = Address::fromArray(['optimization_problem_id' => 'offline-optimization', 'route_destination_id' => 22]);
Route4Me::setBaseUrl('https://offline.invalid/custom');
$before = serialize($defaultAddress);
OptimizationProblem::updateDestination($defaultAddress);
if (json_decode($GLOBALS['capturedRequest'][CURLOPT_POSTFIELDS], true) !== ['addresses' => [['route_destination_id' => 22]]]
    || serialize($defaultAddress) !== $before) {
    throw new RuntimeException('Untouched address defaults could overwrite destination fields');
}

foreach ([
    [],
    ['optimization_problem_id' => 'offline-optimization'],
    ['route_destination_id' => 22],
    ['optimization_problem_id' => '', 'route_destination_id' => 22],
    ['optimization_problem_id' => ' ', 'route_destination_id' => 22],
    ['optimization_problem_id' => 'offline-optimization', 'route_destination_id' => null],
    ['optimization_problem_id' => 'offline-optimization', 'route_destination_id' => 0],
    ['optimization_problem_id' => 'offline-optimization', 'route_destination_id' => false],
    ['optimization_problem_id' => 'offline-optimization', 'route_destination_id' => 'new'],
] as $invalid) {
    foreach ([$invalid, (object)$invalid] as $input) {
        $GLOBALS['capturedRequest'] = null;
        $before = serialize($input);

        try {
            OptimizationProblem::updateDestination($input);
            throw new RuntimeException('Missing or invalid destination identifiers were accepted');
        } catch (InvalidArgumentException $expected) {
            if ($GLOBALS['capturedRequest'] !== null || serialize($input) !== $before) {
                throw new RuntimeException('Invalid destination request transferred or changed caller input');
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
