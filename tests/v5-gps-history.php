<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Tracking\Track as LegacyTrack;
use Route4Me\V5\Tracking\Track;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// All responses are invented in-process; no provider data or connection is used.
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
    $GLOBALS['requests'][] = $handle->options;

    return json_encode($GLOBALS['response']);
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

function checkV5HistoryRequest($path, $field, $identifier)
{
    $request = end($GLOBALS['requests']);
    $url = parse_url($request[CURLOPT_URL]);
    parse_str($url['query'] ?? '', $query);
    if ($field === null) {
        $path .= rawurlencode((string)$identifier);
        $expectedQuery = [];
    } else {
        $expectedQuery = ['format' => 'json', $field => (string)$identifier];
    }
    if ($url['scheme'] !== 'https' || $url['host'] !== 'wh.route4me.com'
        || $url['path'] !== '/modules/api/v5.0' . $path || $query !== $expectedQuery
        || isset($url['fragment']) || isset($request[CURLOPT_POST]) || isset($request[CURLOPT_POSTFIELDS])
        || isset($request[CURLOPT_CUSTOMREQUEST])
        || !in_array('Accept: application/json', $request[CURLOPT_HTTPHEADER], true)
        || !in_array('Authorization: Bearer offline-key&+', $request[CURLOPT_HTTPHEADER], true)
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true
    ) {
        throw new RuntimeException('V5 history request scope or transport changed');
    }
    if (Route4Me::getBaseUrl() !== 'https://offline.invalid/custom' || Route4Me::getApiKey() !== 'offline-key&+') {
        throw new RuntimeException('V5 history request changed shared configuration');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setBaseUrl('https://offline.invalid/custom');
Route4Me::setApiKey('offline-key&+');
$track = new Track();
$GLOBALS['requests'] = [];
$GLOBALS['responseCode'] = 200;
$methods = [
    ['getVehicleTrackingHistory', '/gps', 'vehicle_id'],
    ['getVehicleTrack', '/tracking-history/vehicle/', null],
    ['exportMemberTrackingHistory', '/tracking-history/export', 'member_id'],
];
$responses = [
    [],
    ['data' => []],
    ['data' => [['ts' => 0, 'src' => 'offline']], 'total' => 1],
    ['opaque' => ['enabled' => false, 'value' => 0]],
    null,
];

foreach ($methods as [$method, $path, $field]) {
    foreach ([0, 17, '0017', $field === null ? 'offline ?&#%+' : 'offline /?&+'] as $identifier) {
        foreach ($responses as $response) {
            $GLOBALS['response'] = $response;
            if ($track->$method($identifier) !== $response) {
                throw new RuntimeException('V5 history response was reshaped');
            }
            checkV5HistoryRequest($path, $field, $identifier);
        }
    }
}

$errorCases = [
    [422, ['error' => 'Offline invalid request'], 'Offline invalid request'],
    [403, ['errors' => ['Offline denied']], 'Offline denied'],
    [200, ['errors' => ['Offline API error']], 'Offline API error'],
];
foreach ($methods as [$method, $path, $field]) {
    foreach ($errorCases as [$code, $response, $message]) {
        $GLOBALS['responseCode'] = $code;
        $GLOBALS['response'] = $response;

        try {
            $track->$method('offline');
            throw new RuntimeException('Missing V5 history API error');
        } catch (ApiError $error) {
            if ($error->getCode() !== $code || $error->getMessage() !== $message
                || $error->getSource() !== json_encode($response)) {
                throw new RuntimeException('V5 history API error changed', 0, $error);
            }
        }
        checkV5HistoryRequest($path, $field, 'offline');
    }
}

$requestCount = count($GLOBALS['requests']);
foreach ($methods as [$method, $path, $field]) {
    $invalidIdentifiers = [null, '', true, false, [], (object)[], 1.5];
    if ($field === null) {
        $invalidIdentifiers = array_merge($invalidIdentifiers, ['.', '..', 'a/b']);
    }
    foreach ($invalidIdentifiers as $invalidIdentifier) {
        try {
            $track->$method($invalidIdentifier);
            throw new RuntimeException('Accepted an invalid tracking identifier');
        } catch (BadParam $error) {
            if (count($GLOBALS['requests']) !== $requestCount) {
                throw new RuntimeException('Invalid identifier triggered a request');
            }
        }
    }
}

// A later V4 request must retain its configured host, key and search scope.
$GLOBALS['responseCode'] = 200;
$GLOBALS['response'] = ['legacy' => true];
if (LegacyTrack::getUserLocations('offline') !== ['legacy' => true]) {
    throw new RuntimeException('Later V4 response changed');
}
$legacyRequest = end($GLOBALS['requests']);
$legacyUrl = parse_url($legacyRequest[CURLOPT_URL]);
parse_str($legacyUrl['query'], $legacyQuery);
if ($legacyUrl['host'] !== 'offline.invalid' || $legacyUrl['path'] !== '/custom/api/track/view_user_locations.php'
    || $legacyQuery !== ['query' => 'offline']
    || !in_array('Authorization: Bearer offline-key&+', $legacyRequest[CURLOPT_HTTPHEADER], true)) {
    throw new RuntimeException('V5 history request affected a later V4 request');
}

restore_error_handler();
