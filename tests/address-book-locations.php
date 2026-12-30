<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\V5\AddressBook\Locations;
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
    if (isset($GLOBALS['options'][CURLOPT_HEADERFUNCTION])) {
        $header = $GLOBALS['options'][CURLOPT_HEADERFUNCTION];
        $header($handle, "Location: /jobs/sample\r\n");
        $header($handle, "X-Job-Id: sample\r\n");
    }

    return $GLOBALS['response'];
}

function curl_getinfo($handle, $option)
{
    return $GLOBALS['status'];
}

Route4Me::setApiKey('offline');
Route4Me::setBaseUrl('https://example.invalid');
$host = 'https://wh.route4me.com/modules/api/v5.0/address-book/locations';
$params = ['page' => 1, 'filters' => ['search_query' => '', 'is_assigned' => [false]]];
$status = 200;
foreach ([
    'getLocationsList' => '/list',
    'getLocationsCombined' => '/list/combined',
    'getLocationsClustering' => '/clustering',
    'getLocationsHeatmap' => '/heatmap',
    'getLocationsTerritories' => '/territories',
    'getLocationsExportColumns' => '/export/columns',
    'exportLocations' => '/export',
] as $method => $path) {
    $export = $method === 'exportLocations';
    $payload = $export ? ['columns' => ['address_id'], 'format' => 'csv'] : $params;
    $status = $export ? 202 : 200;
    $response = $export ? '{"status":true}' : '[]';
    $result = Locations::$method($payload);
    if ($options[CURLOPT_URL] !== $host . $path
        || !in_array('Authorization: Bearer offline', $options[CURLOPT_HTTPHEADER], true)
        || empty($options[CURLOPT_POST])
        || $options[CURLOPT_POSTFIELDS] !== json_encode($payload)
        || !in_array('Content-Type: application/json', $options[CURLOPT_HTTPHEADER], true)
        || !in_array('Accept: application/json', $options[CURLOPT_HTTPHEADER], true)
        || $result !== ($export ? ['code' => 202, 'data' => ['status' => true], 'location' => '/jobs/sample', 'x_job_id' => 'sample'] : [])
        || Route4Me::getBaseUrl() !== 'https://example.invalid'
    ) {
        throw new RuntimeException('Incorrect locations request or response for ' . $method);
    }
}

Locations::getLocationsList();
if ($options[CURLOPT_POSTFIELDS] !== '{}') {
    throw new RuntimeException('Expected an empty JSON object for the default list request');
}
$status = 422;
$response = '{"errors":["Invalid location filter"]}';

try {
    Locations::getLocationsCombined(['filters' => ['view_mode' => 'unknown']]);
} catch (ApiError $error) {
    if ($error->getCode() === 422 && $error->getMessage() === 'Invalid location filter') {
        return;
    }
}

throw new RuntimeException('Expected the standard locations API error');
