<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\Stops;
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
    return $GLOBALS['code'];
}

putenv('ROUTE4ME_API_KEY=offline');
Route4Me::setBaseUrl('https://example.invalid');
$calls = 0;
$code = 200;
$response = '{"stops":[{"index":0,"stop_duration":60}]}';
$payload = ['trace' => [[1, 2, 3, 4], [5, 6, 7, 8]], 'max_distance' => 0.5, 'vehicle_median_int' => 15];
$fileHandle = tmpfile();
fwrite($fileHandle, json_encode($payload));
fflush($fileHandle);
$argv = ['DetectStops.php', stream_get_meta_data($fileHandle)['uri']];
ob_start();
require __DIR__ . '/../examples/OA/DetectStops.php';
$output = ob_get_clean();
fclose($fileHandle);
if ($calls !== 1 || json_decode($output, true) !== json_decode($response, true)
    || $options[CURLOPT_URL] !== 'https://oa.route4me.com/api/v1/stops/detect'
    || !in_array('Authorization: Bearer offline', $options[CURLOPT_HTTPHEADER], true)
    || empty($options[CURLOPT_POST]) || !in_array('Content-Type: application/json', $options[CURLOPT_HTTPHEADER], true)
    || !in_array('Accept: application/json', $options[CURLOPT_HTTPHEADER], true)
    || json_decode($options[CURLOPT_POSTFIELDS], true) !== $payload
    || Route4Me::getBaseUrl() !== 'https://example.invalid'
) {
    throw new RuntimeException('Unexpected OA stop detection example request or response');
}

try {
    Stops::detect([], 0.5, 15);
    throw new RuntimeException('Expected an empty trace to fail');
} catch (BadParam $error) {
    if ($calls !== 1) {
        throw new RuntimeException('An invalid trace reached the transport');
    }
}
$code = 422;
$response = '{"error":"Invalid trace"}';

try {
    Stops::detect($payload['trace'], 0.5, 15);
} catch (ApiError $error) {
    if ($error->getCode() === 422 && $error->getMessage() === 'Invalid trace') {
        return;
    }
}
throw new RuntimeException('Expected the normal stop detection API error');
