<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\OA\VehicleInfo;
use RuntimeException;

require_once __DIR__ . '/../vendor/autoload.php';

function curl_setopt_array($handle, $options)
{
    $GLOBALS['options'] = $options;

    return true;
}

function curl_exec($handle)
{
    ++$GLOBALS['calls'];

    return $GLOBALS['fixtureBody'];
}

function curl_getinfo($handle, $option)
{
    return $GLOBALS['code'];
}

putenv('ROUTE4ME_API_KEY=offline');
Route4Me::setBaseUrl('https://example.invalid');
$calls = 0;
$code = 200;
$fixtureBody = '{"data":[{"vehicle_id":"example","latitude":0}],"metadata":{"total":13}}';
$argv = ['GetVehicleInfo.php', '10'];
ob_start();
require __DIR__ . '/../examples/OA/GetVehicleInfo.php';
$actual = json_decode(ob_get_clean(), true, 512, JSON_THROW_ON_ERROR);
if ($calls !== 1 || $actual !== json_decode($fixtureBody, true)
    || $options[CURLOPT_URL] !== 'https://oa.route4me.com/api/v1/vehicles_info/all?limit=10'
    || !in_array('Authorization: Bearer offline', $options[CURLOPT_HTTPHEADER], true)
    || !in_array('Accept: application/json', $options[CURLOPT_HTTPHEADER], true)
    || isset($options[CURLOPT_POSTFIELDS]) || Route4Me::getBaseUrl() !== 'https://example.invalid'
) {
    throw new RuntimeException('Unexpected OA vehicle information request or result');
}
$fixtureBody = '{"data":[],"metadata":{"total":0}}';
if (VehicleInfo::getAll(1) !== ['data' => [], 'metadata' => ['total' => 0]]) {
    throw new RuntimeException('Empty vehicle information page lost its metadata');
}
$code = 403;
$fixtureBody = '{"error":"Access denied"}';

try {
    VehicleInfo::getAll(1);
} catch (ApiError $error) {
    if ($error->getCode() === 403 && $error->getMessage() === 'Access denied') {
        return;
    }
}
throw new RuntimeException('Expected the standard OA vehicle information error');
