<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\OA\Statistics;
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

    return $GLOBALS['response'];
}

function curl_getinfo($handle, $option)
{
    return $GLOBALS['code'];
}

Route4Me::setApiKey('offline');
Route4Me::setBaseUrl('https://example.invalid');
$calls = 0;
$code = 200;
$response = '{"data":[{"time":100,"counter":0}]}';
foreach ([
    'getReceivedGpsTracks' => 'gps-track/received',
    'getCreatedAnalysisSessions' => 'analysis-session/created',
    'getDetectedDepots' => 'depot/detected',
    'getCreatedRoutes' => 'route/created',
    'getCreatedRouteDestinations' => 'route-destination/created',
    'getDetectedStops' => 'stop/detected',
    'getCreatedTelematicsConnections' => 'telematic-connection/created',
] as $method => $path) {
    $before = $calls;
    $result = Statistics::$method(0, 100);
    $url = 'https://oa.route4me.com/api/v1/statistics/' . $path . '/count-grouped?from_ts=0&trim_ts=100';
    if ($calls !== $before + 1 || $options[CURLOPT_URL] !== $url || $result !== ['data' => [['time' => 100, 'counter' => 0]]]
        || !in_array('Accept: application/json', $options[CURLOPT_HTTPHEADER], true)
        || !in_array('Authorization: Bearer offline', $options[CURLOPT_HTTPHEADER], true)
        || Route4Me::getBaseUrl() !== 'https://example.invalid'
    ) {
        throw new RuntimeException('Incorrect OA statistics request or result for ' . $method);
    }
}
$response = '{"data":[]}';
if (Statistics::getDetectedStops(100, 101) !== ['data' => []]) {
    throw new RuntimeException('Expected to preserve an empty statistics series');
}
$code = 403;
$response = '{"errors":["Access denied"]}';

try {
    Statistics::getCreatedRoutes(0, 100);
} catch (ApiError $error) {
    if ($error->getCode() === 403 && $error->getMessage() === 'Access denied') {
        return;
    }
}
throw new RuntimeException('Expected a statistics API error');
