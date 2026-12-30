<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Enum\DeviceType;
use Route4Me\Enum\Endpoint;
use Route4Me\Enum\Format;
use Route4Me\Exception\BadParam;
use Route4Me\Tracking\Track;
use Route4Me\Tracking\TrackSetParams;
use RuntimeException;
use stdClass;

require_once __DIR__ . '/../src/Route4Me/Common.php';
require_once __DIR__ . '/../src/Route4Me/Enum/DeviceType.php';
require_once __DIR__ . '/../src/Route4Me/Enum/Endpoint.php';
require_once __DIR__ . '/../src/Route4Me/Enum/Format.php';
require_once __DIR__ . '/../src/Route4Me/Exception/ApiError.php';
require_once __DIR__ . '/../src/Route4Me/Exception/BadParam.php';
require_once __DIR__ . '/../src/Route4Me/Route4Me.php';
require_once __DIR__ . '/../src/Route4Me/Tracking/TrackSetParams.php';
require_once __DIR__ . '/../src/Route4Me/Tracking/Track.php';

// Capture tracking requests in this process; no HTTP transfer is performed.
function curl_setopt_array($handle, $options)
{
    $GLOBALS['requestOptions'] = $options;

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $GLOBALS['requestOptions'][$option] = $value;

    return true;
}

function curl_exec($handle)
{
    ++$GLOBALS['requestCount'];

    return '{"status":true}';
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL option');
    }

    return 200;
}

function getTrackingQuery()
{
    $options = $GLOBALS['requestOptions'];
    $url = $options[CURLOPT_URL] ?? '';
    $expectedPrefix = Endpoint::BASE_URL . Endpoint::TRACK_SET . '?';
    if ($GLOBALS['requestCount'] !== 1 || strpos($url, $expectedPrefix) !== 0
        || ($options[CURLOPT_CUSTOMREQUEST] ?? 'GET') !== 'GET' || !empty($options[CURLOPT_POST])) {
        throw new RuntimeException('Unexpected tracking request');
    }
    $query = [];
    parse_str(parse_url($url, PHP_URL_QUERY), $query);

    return $query;
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE);

Route4Me::setApiKey('offline-test-key');
$baseParams = [
    'format' => Format::JSON,
    'route_id' => 'offline-route',
    'member_id' => 42,
    'course' => 0,
    'speed' => 0,
    'lat' => 0,
    'lng' => 0,
    'device_type' => DeviceType::ANDROID_PHONE,
    'device_guid' => 'offline-device',
];
$validTimestamps = [
    '2024-02-29 12:34:56.123',
    '2024-02-29 12:34:56Z',
    '2024-02-29 12:34:56+0200',
    '2026-12-29 10:00:00 UTC',
    '2026-12-29 10:00:00 GMT',
    '2026-12-29 10:00:00 EST',
    '2026-12-29 10:00:00CEST',
    '2026-12-29 10:00:00+0200',
    '2026-12-29 10:00:00 +02:00',
    '2026-12-29 10:00:00+00',
    '2026-12-29 10:00:00-05',
    '2026-12-29 10:00:00 -0530',
    '2026-12-29 10:00:00 Z',
    '2026-12-29 10:00:00.123456 UTC',
    '2026-12-29 10:00:00+02:00',
    '2026-12-29 10:00:00.123456-05:30',
    '2026-12-29 10:00:00.0Z',
    '2024-02-29 12:34:56',
    '2000-02-29 00:00:00',
    '2400-02-29 23:59:59',
    '2023-12-31 23:59:59',
    '0001-01-01 00:00:00',
    '9999-12-31 23:59:59',
];
foreach ($validTimestamps as $timestamp) {
    $params = TrackSetParams::fromArray($baseParams + ['device_timestamp' => $timestamp]);
    if ($params->device_timestamp !== $timestamp) {
        throw new RuntimeException('Accepted timestamp was changed');
    }
    $requestCount = 0;
    $requestOptions = [];
    $result = Track::set($params);
    $query = getTrackingQuery();
    if ($result !== ['status' => true] || ($query['device_timestamp'] ?? null) !== $timestamp) {
        throw new RuntimeException('Accepted timestamp was not forwarded unchanged');
    }
}

$invalidTimestamps = [
    'prefix' => 'prefix2024-02-29 12:34:56',
    'suffix' => '2024-02-29 12:34:56suffix',
    'leading space' => ' 2024-02-29 12:34:56',
    'trailing space' => '2024-02-29 12:34:56 ',
    'trailing newline' => "2024-02-29 12:34:56\n",
    'trailing carriage return' => "2024-02-29 12:34:56\r\n",
    'trailing null byte' => "2024-02-29 12:34:56\0",
    'ISO separator' => '2024-02-29T12:34:56',
    'empty fraction' => '2024-02-29 12:34:56.Z',
    'malformed offset' => '2024-02-29 12:34:56+02:0',
    'unpadded offset' => '2024-02-29 12:34:56+2',
    'short offset hours' => '2024-02-29 12:34:56+24',
    'compact offset hours' => '2024-02-29 12:34:56+2400',
    'compact offset minutes' => '2024-02-29 12:34:56+0260',
    'two zone names' => '2024-02-29 12:34:56 UTC GMT',
    'two spaces before zone' => '2024-02-29 12:34:56  UTC',
    'invalid date with named zone' => '2023-02-29 12:34:56 UTC',
    'invalid time with short offset' => '2024-02-29 24:00:00+00',
    'offset hours' => '2024-02-29 12:34:56+24:00',
    'offset minutes' => '2024-02-29 12:34:56-05:60',
    'two zones' => '2024-02-29 12:34:56Z+00:00',
    'invalid date with offset' => '2023-02-29 12:34:56.123-05:00',
    'unpadded month' => '2024-2-29 12:34:56',
    'unpadded time' => '2024-02-29 1:2:3',
    'nonleap year' => '2023-02-29 12:34:56',
    'nonleap century' => '1900-02-29 12:34:56',
    'future nonleap century' => '2100-02-29 12:34:56',
    'short month' => '2024-04-31 12:34:56',
    'zero year' => '0000-01-01 12:34:56',
    'zero month' => '2024-00-01 12:34:56',
    'large month' => '2024-13-01 12:34:56',
    'zero day' => '2024-01-00 12:34:56',
    'large day' => '2024-01-32 12:34:56',
    'large hour' => '2024-01-01 24:00:00',
    'large minute' => '2024-01-01 12:60:00',
    'large second' => '2024-01-01 12:00:60',
    'empty string' => '',
    'integer' => 20240229,
    'float' => 1.5,
    'true' => true,
    'false' => false,
    'array' => ['2024-02-29 12:34:56'],
    'object' => new stdClass(),
];
foreach ($invalidTimestamps as $name => $timestamp) {
    $requestCount = 0;
    $requestOptions = [];
    $caughtError = null;

    try {
        Track::set(TrackSetParams::fromArray($baseParams + ['device_timestamp' => $timestamp]));
    } catch (BadParam $error) {
        $caughtError = $error;
    }
    if ($caughtError === null || $caughtError->getMessage() !== 'device_timestamp is invalid.' || $requestCount !== 0) {
        throw new RuntimeException('Invalid timestamp was not rejected before transfer: ' . $name);
    }
}

foreach ([$baseParams, $baseParams + ['device_timestamp' => null]] as $input) {
    $params = TrackSetParams::fromArray($input);
    if ($params->device_timestamp !== null || array_key_exists('device_timestamp', $params->toArray())) {
        throw new RuntimeException('Absent timestamp behavior changed');
    }
    $requestCount = 0;
    $requestOptions = [];
    Track::set($params);
    if (array_key_exists('device_timestamp', getTrackingQuery())) {
        throw new RuntimeException('Absent timestamp was added to the request');
    }
}

restore_error_handler();
