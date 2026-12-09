<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Members\Member;
use Route4Me\Tracking\Track;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// All SDK requests are intercepted in-process, without opening a connection.
function curl_init()
{
    return (object)['options' => []];
}

function curl_setopt_array($handle, $options)
{
    $handle->options = $options;

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $handle->options[$option] = $value;

    return true;
}

function curl_exec($handle)
{
    $GLOBALS['capturedRequest'] = $handle->options;
    ++$GLOBALS['transferCount'];

    return $GLOBALS['responseBody'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return $GLOBALS['responseCode'];
}

function curl_error($handle)
{
    return '';
}

function curl_close($handle)
{
}

function checkExistingTrackingRequest($path, array $query, $body = null)
{
    $request = $GLOBALS['capturedRequest'];
    $url = parse_url($request[CURLOPT_URL]);
    parse_str($url['query'] ?? '', $actualQuery);
    ksort($query);
    ksort($actualQuery);
    if ($url['scheme'] !== 'https' || $url['host'] !== 'offline.invalid'
        || $url['path'] !== '/custom' . $path || $actualQuery !== $query
        || !in_array('Authorization: Bearer offline-key', $request[CURLOPT_HTTPHEADER], true)
        || isset($request[CURLOPT_CUSTOMREQUEST])
        || Route4Me::getBaseUrl() !== 'https://offline.invalid/custom'
        || Route4Me::getApiKey() !== 'offline-key'
    ) {
        throw new RuntimeException('Existing tracking URL, query or configuration changed');
    }
    if ($body === null) {
        if (isset($request[CURLOPT_POST]) || isset($request[CURLOPT_POSTFIELDS])) {
            throw new RuntimeException('Existing reader no longer uses a bodyless GET');
        }
    } elseif (($request[CURLOPT_POST] ?? null) !== 1
        || json_decode($request[CURLOPT_POSTFIELDS], true) !== $body) {
        throw new RuntimeException('Existing device verification POST changed');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

$route = new Route();
$device = ['device_id' => 'offline-device', 'device_type' => 'web', 'format' => 'json'];
$deviceInputs = [
    $device + ['api_key' => 'ignored', 'query' => 'ignored'],
    (object)($device + ['api_key' => 'ignored', 'query' => 'ignored']),
    Member::fromArray($device + ['api_key' => 'ignored']),
];
Route4Me::setBaseUrl('https://offline.invalid/custom');
Route4Me::setApiKey('offline-key');
$GLOBALS['responseCode'] = 200;
$GLOBALS['transferCount'] = 0;
$responses = [[], ['results' => []], ['result' => ['value' => 0, 'enabled' => false]]];

foreach ($responses as $response) {
    $GLOBALS['responseBody'] = json_encode($response);
    if (Track::getUserLocations() !== $response) {
        throw new RuntimeException('Track user-location response changed');
    }
    checkExistingTrackingRequest('/api/track/view_user_locations.php', []);

    foreach ([null, '', '0', 'offline & /? #'] as $query) {
        $expectedQuery = $query === null ? [] : ['query' => $query];
        foreach ([Track::class, Member::class] as $reader) {
            if ($reader::getUserLocations($query) !== $response) {
                throw new RuntimeException('User-location search response changed');
            }
            checkExistingTrackingRequest('/api/track/view_user_locations.php', $expectedQuery);
        }
    }

    foreach ($deviceInputs as $input) {
        $original = serialize($input);
        if (Member::addDeviceRecord($input) !== $response || serialize($input) !== $original) {
            throw new RuntimeException('Device verification response or input changed');
        }
        checkExistingTrackingRequest('/api/device/verify_device_license.php', [
            'device_id' => 'offline-device', 'device_type' => 'web',
        ], $device);
    }

    $assetParams = ['tracking' => '0007', 'query' => 'ignored', 'api_key' => 'ignored'];
    if ($route->GetAssetTracking($assetParams) !== $response || $assetParams['tracking'] !== '0007') {
        throw new RuntimeException('Existing asset-status response or input changed');
    }
    checkExistingTrackingRequest('/api.v4/status.php', ['tracking' => '0007']);
}

$GLOBALS['capturedRequest'] = null;

try {
    Track::getUserLocationsForRoute('');
    throw new RuntimeException('Missing validation for an empty route ID');
} catch (BadParam $error) {
    if ($GLOBALS['capturedRequest'] !== null) {
        throw new RuntimeException('An empty route ID reached the transport');
    }
}

$routeId = 'North / 1?';
$first = ['route_id' => $routeId, 'device_id' => 'first'];
$second = ['route_id' => $routeId, 'device_id' => 'second'];
$single = ['member_data' => ['member_id' => '11'], 'tracking' => $first];
$multiple = ['from_cache' => false, 'tracking' => [null, $second, ['route_id' => strtolower($routeId)], $first]];
$records = ['b' => $single, 'empty' => ['tracking' => null], 'a' => $multiple];
$single['tracking'] = [$first];
$multiple['tracking'] = [$second, $first];
foreach ([
    [$records, [$single, $multiple]],
    [array_values($records), [$single, $multiple]],
    [[['tracking' => [['route_id' => 'other']]], ['tracking' => []]], []],
    [null, []],
] as [$response, $expected]) {
    $GLOBALS['responseBody'] = json_encode($response);
    $before = $GLOBALS['transferCount'];
    if (Track::getUserLocationsForRoute($routeId) !== $expected || $GLOBALS['transferCount'] !== $before + 1) {
        throw new RuntimeException('Route lookup changed the matching members, positions or request count');
    }
    checkExistingTrackingRequest('/api/track/view_user_locations.php', []);
}

$GLOBALS['capturedRequest'] = null;

try {
    Track::findAssetRoute('');
    throw new RuntimeException('Missing validation for an empty asset query');
} catch (BadParam $error) {
    if ($GLOBALS['capturedRequest'] !== null) {
        throw new RuntimeException('An empty asset query reached the transport');
    }
}

foreach (['0', 'asset + /?key=value&label=#7'] as $query) {
    foreach (['route lookup result', "{\"routes\": []}\n", '0', ''] as $body) {
        $GLOBALS['responseBody'] = $body;
        if (Track::findAssetRoute($query) !== $body) {
            throw new RuntimeException('Asset route lookup changed the response body');
        }
        checkExistingTrackingRequest('/api/asset/find_route.php', ['query' => $query]);
    }
}

$GLOBALS['responseCode'] = 422;
$GLOBALS['responseBody'] = '{"error":"Offline request error"}';
$calls = [
    static function () {
        return Track::getUserLocationsForRoute('north');
    },
    static function () {
        return Track::getUserLocations();
    },
    static function () {
        return Track::findAssetRoute('offline');
    },
    static function () {
        return Member::getUserLocations('offline');
    },
    static function () use ($device) {
        return Member::addDeviceRecord($device);
    },
    static function () use ($route) {
        return $route->GetAssetTracking(['tracking' => '0007']);
    },
];
foreach ($calls as $call) {
    try {
        $call();
        throw new RuntimeException('Missing existing tracking API error');
    } catch (ApiError $error) {
        if ($error->getCode() !== 422 || $error->getMessage() !== 'Offline request error'
            || $error->getSource() !== $GLOBALS['responseBody']) {
            throw new RuntimeException('Existing tracking API error changed', 0, $error);
        }
    }
}

restore_error_handler();
