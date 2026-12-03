<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Members\Member;
use Route4Me\V5\AccountProfile;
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

// Intercept transfers while exercising the public methods and real transport.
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

function inspectAccountRequest($endpoint, $baseUrl)
{
    $options = $GLOBALS['requestOptions'];
    if ($GLOBALS['requestCount'] !== 1 || ($options[CURLOPT_URL] ?? null) !== $endpoint . '?api_key=offline-test-key'
        || Route4Me::getBaseUrl() !== $baseUrl || !empty($options[CURLOPT_POST])
        || isset($options[CURLOPT_POSTFIELDS]) || isset($options[CURLOPT_CUSTOMREQUEST])) {
        throw new RuntimeException('Wrong GET request or shared base URL changed');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE);
Route4Me::setApiKey('offline-test-key');

$cases = [
    [static function () {
        return Member::getMemberUsers();
    }, 'https://api.route4me.com/api/member/view_users.php', [['member_id' => 42, 'is_active' => false]]],
    [static function () {
        return AccountProfile::getAccountProfile();
    }, 'https://wh.route4me.com/modules/api/v5.0/profile-api', [
        'member_id' => 42, 'root_member_id' => 7, 'preferred_units' => 'mi',
        'email' => 'fixture@example.invalid', 'api_key' => 'offline-profile-key',
        'additional_data' => ['count' => 0, 'enabled' => false, 'empty' => null],
    ]],
];

foreach ($cases as $case) {
    [$call, $endpoint, $response] = $case;
    foreach ([$response, []] as $fixture) {
        $requestCount = 0;
        $requestOptions = [];
        $responseCode = 200;
        $responseBody = json_encode($fixture);
        Route4Me::setBaseUrl('https://example.invalid');
        if ($call() !== $fixture) {
            throw new RuntimeException('Decoded response was changed');
        }
        inspectAccountRequest($endpoint, 'https://example.invalid');
    }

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
    if ($caughtError === null || $caughtError->getCode() !== 403
        || $caughtError->getMessage() !== 'Fixture request rejected' || $caughtError->getSource() !== $responseBody) {
        throw new RuntimeException('API error propagation changed');
    }
    inspectAccountRequest($endpoint, 'https://example.invalid');
}

// The existing API-key user reader continues to use its original V4 endpoint.
$requestCount = 0;
$requestOptions = [];
$responseCode = 200;
$responseBody = '[{"member_id":42}]';
Route4Me::setBaseUrl('https://api.route4me.com');
if (Member::getUsers() !== [['member_id' => 42]]) {
    throw new RuntimeException('Existing user response changed');
}
inspectAccountRequest('https://api.route4me.com/api.v4/user.php', 'https://api.route4me.com');

// AccountProfile remains usable as the existing data model.
$profile = AccountProfile::fromArray(['member_id' => 42, 'preferred_units' => 'km']);
if (!$profile instanceof AccountProfile || $profile->member_id !== 42 || $profile->preferred_units !== 'km') {
    throw new RuntimeException('Existing account profile hydration changed');
}

restore_error_handler();
