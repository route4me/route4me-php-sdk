<?php

namespace Route4Me;

use InvalidArgumentException;
use Route4Me\Exception\ApiError;
use Route4Me\V5\Vehicles\Fleet;
use RuntimeException;

require_once __DIR__ . '/../vendor/autoload.php';

function curl_setopt_array($handle, $options)
{
    $GLOBALS['options'] = $options;

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $GLOBALS['options'][$option] = $value;

    return true;
}

function curl_exec($handle)
{
    ++$GLOBALS['calls'];

    return $GLOBALS['response'];
}

function curl_getinfo($handle, $option)
{
    return $GLOBALS['status'];
}

Route4Me::setApiKey('offline');
Route4Me::setBaseUrl('https://example.invalid');
$calls = 0;
$status = 202;
$response = '{"job_id":"pending"}';
$url = 'https://wh.route4me.com/modules/api/v5.0/vehicles';
$ids = [2 => 'id/A', 4 => 'id &B'];
$largeFleet = array_map(static function ($id) {
    return str_pad((string)$id, 32, '0', STR_PAD_LEFT);
}, range(1, 153));
foreach (['activate', 'deactivate', 'restore', 'delete'] as $operation) {
    $method = 'bulk' . ucfirst($operation);
    foreach ([$ids, $largeFleet] as $vehicleIds) {
        if (Fleet::$method($vehicleIds) !== ['job_id' => 'pending']
            || !in_array('Authorization: Bearer offline', $options[CURLOPT_HTTPHEADER], true)
            || !in_array('Content-Type: application/json', $options[CURLOPT_HTTPHEADER], true)
            || $options[CURLOPT_URL] !== $url . '/bulk/' . $operation
            || ($options[CURLOPT_POST] ?? null) !== 1
            || json_decode($options[CURLOPT_POSTFIELDS], true) !== ['vehicle_ids' => array_values($vehicleIds)]
        ) {
            throw new RuntimeException('Incorrect bulk request for ' . $operation);
        }
    }
}

$status = 204;
$response = '';
$record = ['vehicle_id' => 'id/A', 'capacity' => 0, 'attributes' => ['enabled' => false]];
if (Fleet::bulkUpdate([3 => $record]) !== true || $options[CURLOPT_URL] !== $url . '/bulk/update'
    || !in_array('Authorization: Bearer offline', $options[CURLOPT_HTTPHEADER], true)
    || ($options[CURLOPT_POST] ?? null) !== 1
    || json_decode($options[CURLOPT_POSTFIELDS], true) !== ['vehicles' => [$record]]
    || !in_array('Content-Type: application/json', $options[CURLOPT_HTTPHEADER], true)
) {
    throw new RuntimeException('Vehicle update payload or empty response changed');
}

$status = 200;
$response = '{"data":[],"metadata":{"total":0}}';
if (Fleet::getByState('pending') !== ['data' => [], 'metadata' => ['total' => 0]]
    || $options[CURLOPT_URL] !== $url . '?show=pending'
    || isset($options[CURLOPT_POST]) || isset($options[CURLOPT_POSTFIELDS])
    || Route4Me::getBaseUrl() !== 'https://example.invalid'
) {
    throw new RuntimeException('Incorrect state filter, response, or host');
}

$sort = [['vehicle_alias', 'desc'], ['vehicle_type_id', 'asc']];
$pageOptions = ['page' => 2, 'per_page' => 10, 'order_by' => $sort, 'show' => 'pending', 'search_query' => 'A&B'];
if (Fleet::getPage($pageOptions) !== ['data' => [], 'metadata' => ['total' => 0]]
    || $options[CURLOPT_URL] !== $url . '/paginate?' . http_build_query($pageOptions)
    || isset($options[CURLOPT_POST]) || isset($options[CURLOPT_POSTFIELDS])
) {
    throw new RuntimeException('Incorrect pagination query, sorting, or response');
}
Fleet::getPage();
if ($options[CURLOPT_URL] !== $url . '/paginate'
    || !in_array('Authorization: Bearer offline', $options[CURLOPT_HTTPHEADER], true)) {
    throw new RuntimeException('Default pagination should leave options to the API');
}

foreach ([['bulkActivate', []], ['bulkDelete', [' ']], ['bulkRestore', [null]], ['bulkUpdate', []], ['getByState', '']] as [$method, $argument]) {
    try {
        Fleet::$method($argument);
    } catch (InvalidArgumentException $error) {
        continue;
    }

    throw new RuntimeException('Expected invalid input to be rejected by ' . $method);
}
if ($calls !== 12) {
    throw new RuntimeException('Invalid input reached the transport');
}

Route4Me::makeRequst(['url' => '/existing', 'method' => 'POST', 'body' => 'text']);
if ($options[CURLOPT_POSTFIELDS] !== '"text"') {
    throw new RuntimeException('Default string body encoding changed');
}

$status = 422;
$response = '{"error":"Bad vehicle"}';

try {
    Fleet::bulkDeactivate(['id/A']);
} catch (ApiError $error) {
    if ($error->getCode() === 422 && $error->getMessage() === 'Bad vehicle') {
        return;
    }
}

throw new RuntimeException('The vehicle API error was lost');
