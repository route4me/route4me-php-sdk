<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\V5\Routes\RouteStopStatus;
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
$code = 200;
$response = '{"status":true}';
$calls = 0;
foreach (['Skipped', 'Completed', 'Failed', 'Empty'] as $status) {
    $argv = ['UpdateRouteStopStatus.php', $status, '17', '22'];
    $before = $calls;
    ob_start();
    require __DIR__ . '/../examples/Routes/UpdateRouteStopStatus.php';
    $output = ob_get_clean();
    if ($calls !== $before + 1 || json_decode($output, true) !== ['status' => true]
        || $options[CURLOPT_URL] !== 'https://wh.route4me.com/modules/api/v5.0/route-stop-status'
        || !in_array('Authorization: Bearer offline', $options[CURLOPT_HTTPHEADER], true)
        || empty($options[CURLOPT_POST]) || !in_array('Content-Type: application/json', $options[CURLOPT_HTTPHEADER], true)
        || json_decode($options[CURLOPT_POSTFIELDS], true) !== ['destination_ids' => [17, 22], 'status' => $status]
        || Route4Me::getBaseUrl() !== 'https://example.invalid'
    ) {
        throw new RuntimeException('Unexpected stop status request or response');
    }
}
foreach ([[[], 'Failed'], [[0], 'Empty'], [[17], 'unknown']] as [$destinations, $invalidStatus]) {
    $before = $calls;

    try {
        RouteStopStatus::update($destinations, $invalidStatus);
    } catch (BadParam $error) {
        if ($before === $calls) {
            continue;
        }
    }
    throw new RuntimeException('Invalid stop status input reached the transport');
}
$code = 422;
$response = '{"error":"Unknown destination"}';

try {
    RouteStopStatus::update([17], 'Completed');
} catch (ApiError $error) {
    if ($error->getCode() === 422 && $error->getMessage() === 'Unknown destination') {
        return;
    }
}
throw new RuntimeException('Expected a stop status API error');
