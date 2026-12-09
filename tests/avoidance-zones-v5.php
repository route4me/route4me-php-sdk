<?php

namespace Route4Me;

use Route4Me\V5\AvoidanceZones\AvoidanceZones;
use RuntimeException;

require_once __DIR__ . '/../src/Route4Me/Enum/Endpoint.php';
require_once __DIR__ . '/../src/Route4Me/V5/Enum/Endpoint.php';
require_once __DIR__ . '/../src/Route4Me/Route4Me.php';
require_once __DIR__ . '/../src/Route4Me/V5/AvoidanceZones/AvoidanceZones.php';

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
    return 200;
}

Route4Me::setApiKey('offline');
Route4Me::setBaseUrl('https://example.invalid');
$transfers = 0;
foreach ([[], [['territory_id' => 42, 'territory_name' => 'Example zone']]] as $zones) {
    $expected = ['results' => $zones];
    $response = json_encode($expected);
    $before = $transfers;
    $actual = AvoidanceZones::getAvoidanceZones();
    if ($transfers !== $before + 1 || $actual !== $expected
        || $request[CURLOPT_URL] !== 'https://wh.route4me.com/modules/api/v5.0/avoidance'
        || !in_array('Authorization: Bearer offline', $request[CURLOPT_HTTPHEADER], true)
        || isset($request[CURLOPT_POST]) || isset($request[CURLOPT_CUSTOMREQUEST]) || isset($request[CURLOPT_POSTFIELDS])
        || Route4Me::getBaseUrl() !== 'https://example.invalid'
    ) {
        throw new RuntimeException('Incorrect avoidance-zone request, response, or shared base URL');
    }
}
