<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\Authentication;
use RuntimeException;
use stdClass;

require_once __DIR__ . '/../vendor/autoload.php';

// These functions intercept the real SDK transport; no native transfer occurs.
function curl_init()
{
    $GLOBALS['initializations']++;
    $GLOBALS['options'] = [];

    return new stdClass();
}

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
    $GLOBALS['transfers']++;

    return $GLOBALS['response'];
}

function curl_getinfo($handle, $option)
{
    return $GLOBALS['status'];
}

function curl_error($handle)
{
    return '';
}

function curl_close($handle)
{
}

function expectLogout(bool $condition, string $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function expectLogoutRequest(?string $cookie)
{
    $options = $GLOBALS['options'];
    $headers = ['User-Agent: Route4Me php-sdk', 'Accept: application/json'];
    if ($cookie !== null) {
        $headers[] = 'Cookie: ' . $cookie;
    }
    expectLogout($options[CURLOPT_URL] === 'https://oa.route4me.com/api/v1/user/logout'
        && $options[CURLOPT_HTTPHEADER] === $headers
        && $options[CURLOPT_FOLLOWLOCATION] === false
        && !isset($options[CURLOPT_POST]) && !isset($options[CURLOPT_POSTFIELDS])
        && !isset($options[CURLOPT_CUSTOMREQUEST])
        && !isset($options[CURLOPT_POSTREDIR]), 'Unexpected OA logout method, body, host, headers or redirects');
    expectLogout(Route4Me::getApiKey() === 'unrelated-account-key'
        && Route4Me::getBaseUrl() === 'https://example.invalid', 'OA logout changed caller configuration');
}

Route4Me::setApiKey('unrelated-account-key');
Route4Me::setBaseUrl('https://example.invalid');
$initializations = 0;
$transfers = 0;
$status = 200;
$fixture = ['status' => 'logout', 'extra' => ['active' => false, 'count' => 0, 'next' => null]];
$response = json_encode($fixture, JSON_THROW_ON_ERROR);
$cookie = 'existing_oa_session=synthetic%2Bvalue; preference=dark';
expectLogout(Authentication::logout($cookie) === $fixture, 'OA logout discarded response fields');
expectLogoutRequest($cookie);
expectLogout($transfers === 1, 'OA logout made an unexpected number of requests');

// A subsequent logout has no inherited cookie, including the default argument.
expectLogout(Authentication::logout() === $fixture, 'Default OA logout changed the response');
expectLogoutRequest(null);
Authentication::logout('');
expectLogoutRequest(null);
$status = 204;
$response = '';
expectLogout(Authentication::logout(null) === true, 'OA logout changed the SDK 204 response convention');
expectLogoutRequest(null);

// Neither an unrelated SDK request nor login inherits the logout cookie.
$status = 200;
$response = '{}';
Route4Me::makeRequst(['url' => '/offline-follow-up', 'method' => 'GET']);
expectLogout($options[CURLOPT_URL] === 'https://example.invalid/offline-follow-up'
    && $options[CURLOPT_HTTPHEADER] === ['User-Agent: Route4Me php-sdk', 'Authorization: Bearer unrelated-account-key']
    && $options[CURLOPT_FOLLOWLOCATION] === true, 'OA logout leaked state into an ordinary request');
Authentication::login('fixture@example.invalid', 'synthetic-password');
expectLogout(
    $options[CURLOPT_URL] === 'https://oa.route4me.com/api/v1/user/login'
    && $options[CURLOPT_POST] === 1 && $options[CURLOPT_FOLLOWLOCATION] === false
    && $options[CURLOPT_HTTPHEADER] === ['User-Agent: Route4Me php-sdk', 'Content-Type: application/json', 'Accept: application/json']
    && json_decode($options[CURLOPT_POSTFIELDS], true) === ['email' => 'fixture@example.invalid', 'password' => 'synthetic-password'],
    'OA logout changed the login request'
);

foreach ([401, 307, 500, 200] as $status) {
    $response = $status === 200 ? '{"errors":["Session rejected"]}' : '{"error":"Session rejected"}';
    $failed = false;
    $before = $transfers;

    try {
        Authentication::logout($cookie);
    } catch (ApiError $error) {
        $failed = $error->getCode() === $status && $error->getMessage() === 'Session rejected'
            && $error->getSource() === $response;
    }
    expectLogout($failed && $transfers === $before + 1, 'OA logout changed HTTP/API error handling');
    expectLogoutRequest($cookie);
}

// Header control characters must fail before a handle or transfer is created.
foreach (array_merge(range(0, 31), [127]) as $code) {
    $before = $initializations;
    $failed = false;

    try {
        Authentication::logout('session=synthetic' . chr($code) . 'suffix');
    } catch (BadParam $error) {
        $failed = $error->getMessage() === 'The OA session cookie must not contain control characters.';
    }
    expectLogout($failed && $initializations === $before, 'OA cookie validation did not reject a control character before transport');
}

// Run the actual environment-based example with and without cookie context.
$savedCookie = getenv('R4M_OA_SESSION_COOKIE');
$status = 200;
$response = '{"status":"logout","private":"must not print"}';

try {
    foreach ([$cookie, null] as $exampleCookie) {
        putenv($exampleCookie === null ? 'R4M_OA_SESSION_COOKIE' : 'R4M_OA_SESSION_COOKIE=' . $exampleCookie);
        $before = $transfers;
        ob_start();
        require __DIR__ . '/../examples/OA/Logout.php';
        $output = ob_get_clean();
        expectLogout(
            $output === "OA logout request completed.\n" && $transfers === $before + 1,
            'OA logout example printed private data or made an unexpected number of requests'
        );
        expectLogoutRequest($exampleCookie);
    }
} finally {
    putenv($savedCookie === false ? 'R4M_OA_SESSION_COOKIE' : 'R4M_OA_SESSION_COOKIE=' . $savedCookie);
}
