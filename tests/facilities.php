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
    'facility_types' => [['facility_type_id' => 1, 'is_default' => false]], 'status' => 0, 'accountable_person_id' => 123,
    'custom_data' => ['region' => 'north', 'obsolete' => null, 'enabled' => false, 'count' => 0],
];
$updateFileHandle = tmpfile();
fwrite($updateFileHandle, json_encode($payload + ['facility_id' => 'ignored']));
fflush($updateFileHandle);
$createPayload = $payload;
$createPayload['status'] = 1;
$createPayload['custom_data'] = ['region' => 'north', 'obsolete' => null];
$createFileHandle = tmpfile();
fwrite($createFileHandle, json_encode($createPayload + ['facility_id' => 'ignored']));
fflush($createFileHandle);
$cases = [
    [['list'], 'GET', '', ['page' => '1', 'per_page' => '20'], null, 200, '{"data":[]}'],
    [['get', $id], 'GET', $pathId, [], null, 200, '{"facility_alias":"Example"}'],
    [['types'], 'GET', '/types', [], null, 200, '{"data":[{"facility_type_id":2}]}'],
    [['type', '2'], 'GET', '/types/2', [], null, 200, '{"facility_type_id":2}'],
    [['create', stream_get_meta_data($createFileHandle)['uri']], 'POST', '', [], $createPayload, 200, '{"facility_id":"new-site","status":1}'],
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
fclose($createFileHandle);

// Updates retain the same custom-data JSON object and null behavior as creation.
$updateFields = $payload;
unset($updateFields['custom_data']);
$status = 200;
$response = '{"facility_alias":"Example"}';
foreach ([
    [[], null],
    [['custom_data' => null], 'null'],
    [['custom_data' => []], '{}'],
    [['custom_data' => (object)[]], '{}'],
    [['custom_data' => ['zero', 'one']], '{"0":"zero","1":"one"}'],
] as [$optional, $customDataJson]) {
    $input = $updateFields + $optional + ['unrecognized' => 'ignored'];
    $original = serialize($input);
    $expectedBody = $updateFields;
    if ($customDataJson !== null) {
        $expectedBody['custom_data'] = json_decode($customDataJson);
    }
    $before = $transfers;
    if (Facilities::updateFacility($id, $input) !== ['facility_alias' => 'Example']
        || $transfers !== $before + 1
        || $request[CURLOPT_POSTFIELDS] !== json_encode($expectedBody)
        || serialize($input) !== $original) {
        throw new RuntimeException('Facility update changed custom-data shape, other fields or caller input');
    }
}

$requiredFields = $createPayload;
unset($requiredFields['status'], $requiredFields['custom_data'], $requiredFields['accountable_person_id']);
$response = '{"facility_id":"new-site"}';
$status = 200;
foreach ([[], ['custom_data' => null], ['custom_data' => []]] as $optional) {
    $input = $requiredFields + $optional;
    $original = $input;
    $expectedBody = $input;
    if (isset($expectedBody['custom_data'])) {
        $expectedBody['custom_data'] = (object)[];
    }
    if (Facilities::createFacility($input) !== ['facility_id' => 'new-site']
        || $request[CURLOPT_POSTFIELDS] !== json_encode($expectedBody)
        || $input !== $original) {
        throw new RuntimeException('Facility creation changed optional fields or input');
    }
}
$status = 406;
$response = '{"error":"Invalid facility type"}';
$creationError = false;

try {
    Facilities::createFacility($requiredFields);
} catch (ApiError $error) {
    $creationError = $error->getCode() === 406 && $error->getMessage() === 'Invalid facility type'
        && $error->getSource() === $response;
}
if (!$creationError) {
    throw new RuntimeException('Facility creation lost the API error details');
}

$status = 200;
$response = '{"data":[]}';
$filters = ['status' => 0, 'facility_type_id' => 2, 'search_query' => 'A & B'];
Facilities::getFacilities($filters + ['unrecognized' => 'ignore']);
if ($request[CURLOPT_URL] !== $url . '?' . http_build_query(['search_query' => 'A & B', 'filters' => ['status' => [0], 'types' => [2]]])
    || !in_array('Authorization: Bearer offline', $request[CURLOPT_HTTPHEADER], true)) {
    throw new RuntimeException('Incorrect facility list filters');
}
$before = $transfers;
foreach (array_keys($requiredFields) as $missing) {
    $incomplete = $requiredFields;
    unset($incomplete[$missing]);

    try {
        Facilities::createFacility($incomplete);
    } catch (BadParam $error) {
        if ($before === $transfers) {
            continue;
        }
    }
    throw new RuntimeException('Incomplete facility creation started a transfer');
}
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
