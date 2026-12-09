<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\V5\Facilities\Facilities;
use RuntimeException;

require_once __DIR__ . '/../vendor/autoload.php';

function curl_setopt_array($handle, $options)
{
    $GLOBALS['request'] = $options;

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $GLOBALS['request'][$option] = $value;

    return true;
}

function curl_exec($handle)
{
    ++$GLOBALS['transfers'];

    return $GLOBALS['response'];
}

function curl_getinfo($handle, $option)
{
    return $GLOBALS['status'];
}

putenv('ROUTE4ME_API_KEY=offline');
Route4Me::setBaseUrl('https://example.invalid');
$transfers = 0;
$url = 'https://wh.route4me.com/modules/api/v5.0/facilities';
$id = 'site /+';
$pathId = '/site%20%2F%2B';
$payload = [
    'facility_alias' => 'Example', 'address' => 'Sample site', 'coordinates' => ['lat' => 0, 'lng' => -10],
    'facility_types' => [['facility_type_id' => 1, 'is_default' => false]], 'status' => 0,
];
$updateFileHandle = tmpfile();
fwrite($updateFileHandle, json_encode($payload + ['facility_id' => 'ignored']));
fflush($updateFileHandle);
$cases = [
    [['list'], 'GET', '', ['page' => '1', 'per_page' => '20'], null, 200, '{"data":[]}'],
    [['get', $id], 'GET', $pathId, [], null, 200, '{"facility_alias":"Example"}'],
    [['types'], 'GET', '/types', [], null, 200, '{"data":[{"facility_type_id":2}]}'],
    [['type', '2'], 'GET', '/types/2', [], null, 200, '{"facility_type_id":2}'],
    [['update', $id, stream_get_meta_data($updateFileHandle)['uri']], 'PUT', $pathId, [], $payload, 200, '{"facility_alias":"Example"}'],
    [['delete', $id], 'DELETE', $pathId, [], null, 204, ''],
];
foreach ($cases as [$args, $method, $path, $query, $body, $status, $response]) {
    $argv = array_merge(['facilities.php'], $args);
    $before = $transfers;
    ob_start();
    require __DIR__ . '/../examples/Facilities/facilities.php';
    $display = ob_get_clean();
    $expected = $status === 204 ? true : json_decode($response, true);
    $actualBody = isset($request[CURLOPT_POSTFIELDS]) ? json_decode($request[CURLOPT_POSTFIELDS], true, 512, JSON_THROW_ON_ERROR) : null;
    $actualMethod = $request[CURLOPT_CUSTOMREQUEST] ?? (empty($request[CURLOPT_POST]) ? 'GET' : 'POST');
    if ($transfers !== $before + 1 || $actualMethod !== $method || $actualBody !== $body
        || json_decode($display, true, 512, JSON_THROW_ON_ERROR) !== $expected
        || $request[CURLOPT_URL] !== $url . $path . ($query === [] ? '' : '?' . http_build_query($query))
        || !in_array('Authorization: Bearer offline', $request[CURLOPT_HTTPHEADER], true)
        || !in_array('Accept: application/json', $request[CURLOPT_HTTPHEADER], true)
        || ($body !== null && !in_array('Content-Type: application/json', $request[CURLOPT_HTTPHEADER], true))
        || Route4Me::getBaseUrl() !== 'https://example.invalid'
    ) {
        throw new RuntimeException('Incorrect facility example request or response for ' . $args[0]);
    }
}
fclose($updateFileHandle);

$status = 200;
$response = '{"data":[]}';
$filters = ['status' => 0, 'facility_type_id' => 2, 'search_query' => 'A & B'];
Facilities::getFacilities($filters + ['unrecognized' => 'ignore']);
if ($request[CURLOPT_URL] !== $url . '?' . http_build_query($filters)
    || !in_array('Authorization: Bearer offline', $request[CURLOPT_HTTPHEADER], true)) {
    throw new RuntimeException('Incorrect facility list filters');
}
$before = $transfers;
foreach ([['getFacility', ['.']], ['deleteFacility', ['..']], ['updateFacility', ['', $payload]], ['updateFacility', [$id, []]]] as [$method, $args]) {
    try {
        Facilities::$method(...$args);
    } catch (BadParam $error) {
        if ($before === $transfers) {
            continue;
        }
    }
    throw new RuntimeException('Invalid facility request started a transfer');
}
$status = 404;
$response = '{"errors":["Unknown facility"]}';

try {
    Facilities::getFacility('missing');
} catch (ApiError $error) {
    if ($error->getCode() === 404 && $error->getMessage() === 'Unknown facility') {
        return;
    }
}
throw new RuntimeException('Expected the normal API error for a missing facility');
