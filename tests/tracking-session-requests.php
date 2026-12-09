<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Enum\DeviceType;
use Route4Me\Enum\Endpoint;
use Route4Me\Enum\Format;
use Route4Me\Exception\ApiError;
use Route4Me\Members\Member;
use Route4Me\Tracking\Track;
use Route4Me\Tracking\TrackSetParams;
use RuntimeException;

spl_autoload_register(static function ($class) {
    if (strpos($class, 'Route4Me\\') !== 0) {
        return;
    }
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Intercept all transfers and inspect the options prepared by the real transport.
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

    return $GLOBALS['responseBody'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL option');
    }

    return $GLOBALS['responseCode'];
}

function inspectRequest($endpoint, $post, array $expectedQuery)
{
    $options = $GLOBALS['requestOptions'];
    $url = $options[CURLOPT_URL] ?? '';
    if ($GLOBALS['requestCount'] !== 1 || explode('?', $url, 2)[0] !== $endpoint
        || !in_array('Authorization: Bearer offline-test-key', $options[CURLOPT_HTTPHEADER], true)
        || !empty($options[CURLOPT_POST]) !== $post || isset($options[CURLOPT_POSTFIELDS])) {
        throw new RuntimeException('Unexpected request method, endpoint or body');
    }
    $query = [];
    parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $query);
    foreach ($expectedQuery as $key => $value) {
        $expectedQuery[$key] = (string)$value;
    }
    ksort($query);
    ksort($expectedQuery);
    if ($query !== $expectedQuery) {
        throw new RuntimeException('Unexpected query parameters');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE);
Route4Me::setApiKey('offline-test-key');
$tracking = [
    'member_id' => 42,
    'route_id' => 'offline-route',
    'course' => 0,
    'speed' => 0,
    'lat' => 0,
    'lng' => 0,
    'device_type' => DeviceType::ANDROID_PHONE,
    'device_guid' => 'offline device & identifier',
];
$session = ['session_guid' => 'offline session & identifier', 'user_id' => 42, 'format' => 'json'];
$responseCode = 200;
$responseBody = '{"status":true,"details":{"count":0}}';

foreach ([
    static function () use ($tracking) {
        return Track::createRouteTracking($tracking + ['ignored' => 'omitted', 'api_key' => 'unused']);
    },
    static function () use ($session) {
        return Member::expireSession($session + ['ignored' => 'omitted']);
    },
    static function () use ($session) {
        return Member::expireSession((object)$session);
    },
] as $index => $call) {
    $requestCount = 0;
    $requestOptions = [];
    Route4Me::setBaseUrl('https://example.invalid');
    $result = $call();
    if ($result !== ['status' => true, 'details' => ['count' => 0]] || Route4Me::getBaseUrl() !== 'https://example.invalid') {
        throw new RuntimeException('Response or shared base URL was changed');
    }
    inspectRequest(
        Endpoint::BASE_URL . ($index === 0 ? Endpoint::TRACK_SET : Endpoint::EXPIRE_SESSION),
        $index === 0,
        $index === 0 ? $tracking + ['frm' => 'JSON'] : $session
    );
}

// Existing GET tracking still uses the original model and query format.
$params = TrackSetParams::fromArray($tracking + ['format' => Format::JSON]);
$requestCount = 0;
$requestOptions = [];
Track::set($params);
inspectRequest(Endpoint::BASE_URL . Endpoint::TRACK_SET, false, $tracking + ['format' => Format::JSON]);

// Existing JSON POST bodies remain encoded as before.
$requestCount = 0;
$requestOptions = [];
Route4Me::makeRequst([
    'baseUrl' => 'https://example.invalid',
    'url' => '/json',
    'method' => 'POST',
    'body' => ['enabled' => false, 'count' => 0],
]);
if ($requestCount !== 1 || empty($requestOptions[CURLOPT_POST])
    || json_decode($requestOptions[CURLOPT_POSTFIELDS] ?? '', true) !== ['enabled' => false, 'count' => 0]) {
    throw new RuntimeException('Existing JSON POST body behavior changed');
}

foreach ([
    static function () use ($tracking) {
        return Track::createRouteTracking($tracking);
    },
    static function () use ($session) {
        return Member::expireSession($session);
    },
] as $call) {
    $requestCount = 0;
    $requestOptions = [];
    $responseCode = 403;
    $responseBody = '{"error":"Fixture request rejected"}';
    $caughtError = null;

    try {
        $call();
    } catch (ApiError $error) {
        $caughtError = $error;
    }
    if ($requestCount !== 1 || $caughtError === null || $caughtError->getCode() !== 403
        || $caughtError->getMessage() !== 'Fixture request rejected' || $caughtError->getSource() !== $responseBody) {
        throw new RuntimeException('API error propagation changed');
    }
}

restore_error_handler();
