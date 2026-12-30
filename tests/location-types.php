<?php

namespace Route4Me;

use ErrorException;
use InvalidArgumentException;
use Route4Me\Exception\ApiError;
use Route4Me\V5\AddressBook\LocationTypes;
use Route4Me\V5\Enum\Endpoint;
use RuntimeException;

require_once __DIR__ . '/../vendor/autoload.php';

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

// All requests, including creation, updates and deletion, stay in-process.
function curl_exec($handle)
{
    ++$GLOBALS['requestCount'];

    return $GLOBALS['responseBody'];
}

function curl_getinfo($handle, $option)
{
    return $GLOBALS['responseCode'];
}

function checkLocationTypeRequest($path, $verb, $body)
{
    $options = $GLOBALS['requestOptions'];
    $actualVerb = !empty($options[CURLOPT_POST]) ? 'POST' : ($options[CURLOPT_CUSTOMREQUEST] ?? 'GET');
    if (($options[CURLOPT_URL] ?? null) !== Endpoint::LOCATION_TYPES . $path
        || !in_array('Authorization: Bearer offline-key', $options[CURLOPT_HTTPHEADER], true)
        || $actualVerb !== $verb
        || ($verb === 'POST' && (($options[CURLOPT_POST] ?? null) !== 1 || isset($options[CURLOPT_CUSTOMREQUEST])))
        || ($verb !== 'POST' && isset($options[CURLOPT_POST]))
        || ($options[CURLOPT_POSTFIELDS] ?? null) !== $body
    ) {
        throw new RuntimeException('Incorrect location type request');
    }
    if ($body !== null && !in_array('Content-Type: application/json', $options[CURLOPT_HTTPHEADER], true)) {
        throw new RuntimeException('Missing JSON content type');
    }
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
$create = ['name' => str_repeat('界', 128), 'is_parent_type' => false, 'is_child_type' => false];
$createNull = array_replace($create, ['is_parent_type' => true]) + ['description' => null];
$createEmpty = ['name' => 'An "escaped" type', 'is_parent_type' => false, 'is_child_type' => true, 'description' => ''];
$created = ['data' => ['location_type_id' => 'created-type', 'description' => null], 'extra' => ['enabled' => false]];
$cases = [
    ['createLocationType', [$create + ['unrelated' => 'excluded', 'api_key' => 'excluded']], '', 'POST', json_encode($create), $created],
    ['createLocationType', [$createNull], '', 'POST', json_encode($createNull), []],
    ['createLocationType', [$createEmpty], '', 'POST', json_encode($createEmpty), null],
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
    checkLocationTypeRequest($path, $verb, $body);
    if ($arguments !== $originalArguments || Route4Me::getBaseUrl() !== 'https://configured.invalid'
        || Route4Me::getApiKey() !== 'offline-key'
    ) {
        throw new RuntimeException('Caller configuration changed');
    }
    $responseCode = 403;
    $responseBody = '{"error":"Access denied"}';
    $requestCount = 0;
    $errorThrown = false;

    try {
        call_user_func_array([$types, $method], $arguments);
    } catch (ApiError $error) {
        $errorThrown = true;
        if ($error->getCode() !== 403 || $error->getMessage() !== 'Access denied' || $error->getSource() !== $responseBody) {
            throw new RuntimeException('API error details changed', 0, $error);
        }
    }
    if (!$errorThrown || $requestCount !== 1) {
        throw new RuntimeException('API error was suppressed');
    }
    checkLocationTypeRequest($path, $verb, $body);
}
$responseCode = 204;
$responseBody = '';
if ($types->deleteLocationType($typeId) !== true) {
    throw new RuntimeException('No-content deletion response changed');
}
$invalidCalls = [
    ['createLocationType', [[]]],
    ['createLocationType', [['name' => 'type', 'is_parent_type' => false]]],
    ['createLocationType', [['name' => 'type', 'is_child_type' => false]]],
    ['createLocationType', [array_replace($create, ['name' => ' '])]],
    ['createLocationType', [array_replace($create, ['name' => false])]],
    ['createLocationType', [array_replace($create, ['is_parent_type' => null])]],
    ['createLocationType', [array_replace($create, ['is_child_type' => 0])]],
    ['createLocationType', [$create + ['description' => []]]],
    ['getLocationTypeById', ['']],
    ['deleteLocationType', [' ']],
    ['updateLocationType', ['', $params]],
    ['updateLocationType', [$typeId, []]],
    ['updateLocationType', [$typeId, ['name' => 'type', 'is_parent_type' => false]]],
    ['updateLocationType', [$typeId, ['name' => 'type', 'is_child_type' => false]]],
    ['updateLocationType', [$typeId, array_replace($params, ['is_parent_type' => null])]],
    ['updateLocationType', [$typeId, array_replace($params, ['is_child_type' => 0])]],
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

// Name length is validated by the API, without a byte-based local restriction.
foreach ([
    [array_replace($create, ['name' => str_repeat('界', 129)]), 406, ['errors' => ['Name exceeds 128 characters']], 'Name exceeds 128 characters'],
    [$create, 500, ['error' => 'Location type service unavailable'], 'Location type service unavailable'],
] as [$input, $responseCode, $errorResponse, $message]) {
    $responseBody = json_encode($errorResponse);
    $requestCount = 0;
    $errorThrown = false;

    try {
        $types->createLocationType($input);
    } catch (ApiError $error) {
        $errorThrown = true;
        if ($error->getCode() !== $responseCode || $error->getMessage() !== $message || $error->getSource() !== $responseBody) {
            throw new RuntimeException('Location type creation error details changed', 0, $error);
        }
    }
    if (!$errorThrown || $requestCount !== 1) {
        throw new RuntimeException('Location type creation error was suppressed');
    }
    checkLocationTypeRequest('', 'POST', json_encode($input));
}

// Run the actual create command with caller-supplied JSON and an environment key.
$inputFile = tempnam(sys_get_temp_dir(), 'location-type-offline-');
$previousApiKey = getenv('ROUTE4ME_API_KEY');
$responseCode = 200;
$responseBody = json_encode($created);
$requestCount = 0;
$cliInput = ['name' => '配送拠点', 'is_parent_type' => false, 'is_child_type' => true, 'description' => null];

try {
    file_put_contents($inputFile, json_encode($cliInput));
    putenv('ROUTE4ME_API_KEY=offline-key');
    ob_start();

    try {
        $result = (static function ($inputFile) {
            $argv = ['LocationTypes.php', 'create', $inputFile];
            require __DIR__ . '/../examples/AddressBook_V5/LocationTypes.php';

            return $result;
        })($inputFile);
        $output = ob_get_contents();
    } finally {
        ob_end_clean();
    }
    if ($result !== $created || $requestCount !== 1 || $output !== 'Location type operation completed.' . PHP_EOL
        || Route4Me::getBaseUrl() !== 'https://configured.invalid') {
        throw new RuntimeException('Location type creation example changed its result or output');
    }
    checkLocationTypeRequest('', 'POST', json_encode($cliInput));
} finally {
    unlink($inputFile);
    putenv($previousApiKey === false ? 'ROUTE4ME_API_KEY' : 'ROUTE4ME_API_KEY=' . $previousApiKey);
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
