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
    if (isset($GLOBALS['accountResponses'])) {
        $options = $GLOBALS['requestOptions'];
        $response = array_shift($GLOBALS['accountResponses']);
        if ($response === null || $options[CURLOPT_URL] !== $response[0] || !empty($options[CURLOPT_POST])
            || !in_array('Authorization: Bearer offline-test-key', $options[CURLOPT_HTTPHEADER], true)
            || isset($options[CURLOPT_POSTFIELDS]) || isset($options[CURLOPT_CUSTOMREQUEST])) {
            throw new RuntimeException('Unexpected preferred-unit request');
        }
        $GLOBALS['responseCode'] = $response[1];

        return json_encode($response[2]);
    }

    return $GLOBALS['responseBody'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL option');
    }

    return $GLOBALS['responseCode'];
}

function inspectAccountRequest($endpoint, $baseUrl, array $query = [])
{
    $options = $GLOBALS['requestOptions'];
    $expectedUrl = $query === [] ? $endpoint : $endpoint . '?' . http_build_query($query);
    if ($GLOBALS['requestCount'] !== 1 || ($options[CURLOPT_URL] ?? null) !== $expectedUrl
        || Route4Me::getBaseUrl() !== $baseUrl || !empty($options[CURLOPT_POST])
        || !in_array('Authorization: Bearer offline-test-key', $options[CURLOPT_HTTPHEADER], true)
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

// Pagination is optional, filters unsupported fields, and retains zero offsets.
foreach ([
    [null, []],
    [[], []],
    [['limit' => 10, 'offset' => 0, 'ignored' => 1, 'api_key' => 'ignored'], ['limit' => 10, 'offset' => 0]],
    [(object)['offset' => 25, 'limit' => 5], ['limit' => 5, 'offset' => 25]],
    [['limit' => null, 'offset' => 0], ['offset' => 0]],
    [['limit' => 0, 'offset' => null], ['limit' => 0]],
] as [$params, $query]) {
    $before = serialize($params);
    $requestCount = 0;
    $requestOptions = [];
    $responseCode = 200;
    $responseBody = '[{"member_id":42}]';
    Route4Me::setBaseUrl('https://example.invalid');
    if (Member::getMemberUsers($params) !== [['member_id' => 42]] || serialize($params) !== $before) {
        throw new RuntimeException('Paginated member response or input changed');
    }
    inspectAccountRequest('https://api.route4me.com/api/member/view_users.php', 'https://example.invalid', $query);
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

// A team member's profile can report different units from the owner's.
$profileReply = static function (array $body, $status = 200) {
    return ['https://wh.route4me.com/modules/api/v5.0/profile-api', $status, $body];
};
$ownerReply = static function (array $body, $status = 200) {
    return ['https://api.route4me.com/api.v4/user.php?member_id=7', $status, $body];
};
$teamProfile = $profileReply(['root_member_id' => 7, 'member_id' => 42, 'preferred_units' => 'mi']);
Route4Me::setBaseUrl('https://example.invalid');
foreach ([
    [[$teamProfile, $ownerReply(['preferred_units' => 'km'])], 'km', null],
    [[$profileReply(['root_member_id' => '7']), $ownerReply([])], null, null],
    [[$teamProfile, $ownerReply(['preferred_units' => []])], null, null],
    [[$profileReply(['member_id' => 42, 'preferred_units' => 'mi'])], null, null],
    [[$profileReply(['root_member_id' => 0])], null, null],
    [[$profileReply(['root_member_id' => ['invalid']])], null, null],
    [[$profileReply(['error' => 'Profile unavailable'], 403)], null, 403],
    [[$teamProfile, $ownerReply(['error' => 'Owner unavailable'], 404)], null, 404],
] as [$responses, $expected, $expectedStatus]) {
    $accountResponses = $responses;
    $unit = null;
    $status = null;

    try {
        $unit = AccountProfile::getAccountPreferredUnit();
    } catch (ApiError $error) {
        $status = $error->getCode();
    }
    if ($unit !== $expected || $status !== $expectedStatus || $accountResponses !== []
        || Route4Me::getBaseUrl() !== 'https://example.invalid') {
        throw new RuntimeException('Account preferred unit or request isolation changed');
    }
}
unset($accountResponses);

$runExample = static function (array $argv) {
    ob_start();
    include __DIR__ . '/../examples/Members/GetMemberUsers.php';

    return ob_get_clean();
};
$oldKey = getenv('ROUTE4ME_API_KEY');
putenv('ROUTE4ME_API_KEY=offline-test-key');

try {
    foreach ([
        [['GetMemberUsers.php'], []],
        [['GetMemberUsers.php', '10', '0'], ['limit' => 10, 'offset' => 0]],
    ] as [$arguments, $query]) {
        $requestCount = 0;
        $responseCode = 200;
        $responseBody = '[{"member_id":42}]';
        Route4Me::setBaseUrl('https://example.invalid');
        if ($runExample($arguments) !== 'Member-list response received.' . PHP_EOL) {
            throw new RuntimeException('Member-list example output changed');
        }
        inspectAccountRequest('https://api.route4me.com/api/member/view_users.php', 'https://example.invalid', $query);
    }
} finally {
    putenv($oldKey === false ? 'ROUTE4ME_API_KEY' : 'ROUTE4ME_API_KEY=' . $oldKey);
}

restore_error_handler();
