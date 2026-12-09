<?php

namespace Route4Me;

use ErrorException;
use InvalidArgumentException;
use Route4Me\Exception\ApiError;
use Route4Me\V5\AddressBook\LocationTypes;
use Route4Me\V5\Enum\Endpoint;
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

// All requests, including updates and deletion, stay in-process.
function curl_exec($handle)
{
    ++$GLOBALS['requestCount'];

    return $GLOBALS['responseBody'];
}

function curl_getinfo($handle, $option)
{
    return $GLOBALS['responseCode'];
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setApiKey('offline-key');
Route4Me::setBaseUrl('https://configured.invalid');
$types = new LocationTypes();
$typeId = 'offline/type ?#';
$encodedId = '/offline%2Ftype%20%3F%23';
$params = ['name' => 'An "escaped" type', 'description' => '', 'is_parent_type' => false, 'is_child_type' => true];
$resource = $params + ['location_type_id' => $typeId, 'root_member_id' => 17];
$cases = [
    ['getLocationTypes', [], '', 'GET', null, ['data' => [], 'meta' => ['current_page' => 1], 'links' => ['next' => null]]],
    ['getLocationTypes', [], '', 'GET', null, ['data' => [$resource], 'meta' => ['total' => 1], 'links' => []]],
    ['getLocationTypeById', [$typeId], $encodedId, 'GET', null, $resource],
    ['updateLocationType', [$typeId, $params + ['unrelated' => 'excluded']], $encodedId, 'PUT', json_encode($params), $resource],
    ['deleteLocationType', [$typeId], $encodedId, 'DELETE', null, ['status' => true]],
    ['deleteLocationType', [$typeId], $encodedId, 'DELETE', null, ['status' => false]],
];
foreach ($cases as [$method, $arguments, $path, $verb, $body, $response]) {
    $originalArguments = $arguments;
    $responseCode = 200;
    $responseBody = json_encode($response);
    $requestCount = 0;
    if (call_user_func_array([$types, $method], $arguments) !== $response || $requestCount !== 1) {
        throw new RuntimeException('Location type response changed');
    }
    if (($requestOptions[CURLOPT_URL] ?? null) !== Endpoint::LOCATION_TYPES . $path
        || !in_array('Authorization: Bearer offline-key', $requestOptions[CURLOPT_HTTPHEADER], true)
        || isset($requestOptions[CURLOPT_POST])
        || ($requestOptions[CURLOPT_CUSTOMREQUEST] ?? 'GET') !== $verb
        || ($requestOptions[CURLOPT_POSTFIELDS] ?? null) !== $body
    ) {
        throw new RuntimeException('Incorrect location type request');
    }
    if ($body !== null && !in_array('Content-Type: application/json', $requestOptions[CURLOPT_HTTPHEADER], true)) {
        throw new RuntimeException('Missing JSON content type');
    }
    if ($arguments !== $originalArguments || Route4Me::getBaseUrl() !== 'https://configured.invalid'
        || Route4Me::getApiKey() !== 'offline-key'
    ) {
        throw new RuntimeException('Caller configuration changed');
    }
    $responseCode = 403;
    $responseBody = '{"error":"Access denied"}';
    $errorThrown = false;

    try {
        call_user_func_array([$types, $method], $arguments);
    } catch (ApiError $error) {
        $errorThrown = true;
        if ($error->getCode() !== 403 || $error->getMessage() !== 'Access denied' || $error->getSource() !== $responseBody) {
            throw new RuntimeException('API error details changed', 0, $error);
        }
    }
    if (!$errorThrown) {
        throw new RuntimeException('API error was suppressed');
    }
}
$responseCode = 204;
$responseBody = '';
if ($types->deleteLocationType($typeId) !== true) {
    throw new RuntimeException('No-content deletion response changed');
}
$invalidCalls = [
    ['getLocationTypeById', ['']],
    ['deleteLocationType', [' ']],
    ['updateLocationType', ['', $params]],
    ['updateLocationType', [$typeId, []]],
    ['updateLocationType', [$typeId, ['name' => ' ']]],
];
foreach ($invalidCalls as [$method, $arguments]) {
    $requestCount = 0;
    $errorThrown = false;

    try {
        call_user_func_array([$types, $method], $arguments);
    } catch (InvalidArgumentException $error) {
        $errorThrown = true;
    }
    if (!$errorThrown || $requestCount !== 0) {
        throw new RuntimeException('Missing location type input reached the transport');
    }
}
$responseCode = 200;
$responseBody = '[]';
Route4Me::makeRequst(['url' => '/subsequent', 'method' => 'GET']);
if ($requestOptions[CURLOPT_URL] !== 'https://configured.invalid/subsequent'
    || !in_array('Authorization: Bearer offline-key', $requestOptions[CURLOPT_HTTPHEADER], true)
) {
    throw new RuntimeException('Location type request changed a later request');
}
restore_error_handler();
