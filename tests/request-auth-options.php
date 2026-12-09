<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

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

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);
Route4Me::setApiKey('offline-account+key');
Route4Me::setBaseUrl('https://configured.invalid');
$baseOptions = ['url' => '/resource', 'method' => 'POST', 'body' => ['value' => false]];
$responseCode = 200;
$responseBody = '{"ok":true}';
foreach ([[], ['include_api_key' => true, 'follow_redirects' => true],
    ['include_api_key' => null, 'follow_redirects' => null],
    ['include_api_key' => 0, 'follow_redirects' => 0]] as $flags) {
    $requests = [];
    if (Route4Me::makeRequst($baseOptions + $flags) !== ['ok' => true]) {
        throw new RuntimeException('Default request response changed');
    }
    $request = $requests[0];
    if (count($requests) !== 1 || $request[CURLOPT_URL] !== 'https://configured.invalid/resource'
        || !in_array('Authorization: Bearer offline-account+key', $request[CURLOPT_HTTPHEADER], true)
        || $request[CURLOPT_FOLLOWLOCATION] !== true || ($request[CURLOPT_POSTREDIR] ?? null) !== 7
        || $request[CURLOPT_POSTFIELDS] !== '{"value":false}') {
        throw new RuntimeException('Default account key, redirect or body behavior changed');
    }
}
$tokenOptions = [
    'baseUrl' => '', 'url' => 'https://oa.route4me.com/api/v1/api_keys', 'method' => 'GET',
    'include_api_key' => false, 'follow_redirects' => false,
    'HTTPHEADERS' => ['x-auth-token: offline-token', 'Accept: application/json'],
];
foreach ([[], ['offset' => 0, 'limit' => 7, 'text' => 'offline &+']] as $query) {
    $requests = [];
    Route4Me::makeRequst($tokenOptions + ['query' => $query]);
    $request = $requests[0];
    $expectedUrl = 'https://oa.route4me.com/api/v1/api_keys' . ($query === [] ? '' : '?' . http_build_query($query));
    if (count($requests) !== 1 || $request[CURLOPT_URL] !== $expectedUrl
        || $request[CURLOPT_FOLLOWLOCATION] !== false || isset($request[CURLOPT_POSTREDIR])
        || isset($request[CURLOPT_POSTFIELDS])
        || $request[CURLOPT_HTTPHEADER] !== ['User-Agent: Route4Me php-sdk', 'x-auth-token: offline-token', 'Accept: application/json']
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true) {
        throw new RuntimeException('Token request key omission, query encoding or redirect scope changed');
    }
}
// The street-data exception also honors account-key opt-out.
$requests = [];
Route4Me::makeRequst([
    'baseUrl' => 'https://rapid.route4me.com/street_data/', 'url' => 'fixture',
    'include_api_key' => false, 'query' => ['api_key' => 'offline-account+key', 'limit' => 0],
    'HTTPHEADER' => 'Authorization: Bearer request-token',
]);
if ($requests[0][CURLOPT_URL] !== 'https://rapid.route4me.com/street_data/fixture?limit=0'
    || $requests[0][CURLOPT_HTTPHEADER] !== ['User-Agent: Route4Me php-sdk', 'Authorization: Bearer request-token']) {
    throw new RuntimeException('Street-data request did not isolate explicit credentials');
}

$postOptions = array_merge($tokenOptions, ['method' => 'POST', 'body' => ['user_id' => 'offline'], 'HTTPHEADER' => 'Content-Type: application/json']);
$requests = [];
Route4Me::makeRequst($postOptions);
if ($requests[0][CURLOPT_URL] !== 'https://oa.route4me.com/api/v1/api_keys'
    || $requests[0][CURLOPT_FOLLOWLOCATION] !== false || isset($requests[0][CURLOPT_POSTREDIR])
    || ($requests[0][CURLOPT_POST] ?? null) !== 1 || $requests[0][CURLOPT_POSTFIELDS] !== '{"user_id":"offline"}') {
    throw new RuntimeException('Token POST changed the URL, body or redirect scope');
}

// A disabled redirect remains an error response, without a second transfer.
$responseCode = 302;
$responseBody = '{"error":"Offline redirect"}';
$requests = [];

try {
    Route4Me::makeRequst($postOptions);
    throw new RuntimeException('Redirect response was accepted');
} catch (ApiError $error) {
    if ($error->getCode() !== 302 || $error->getMessage() !== 'Offline redirect' || $error->getSource() !== $responseBody
        || count($requests) !== 1 || $requests[0][CURLOPT_FOLLOWLOCATION] !== false || isset($requests[0][CURLOPT_POSTREDIR])) {
        throw new RuntimeException('Disabled redirect error or transfer behavior changed', 0, $error);
    }
}

// The file branch must also honor the explicit redirect setting.
$inputFile = tempnam(sys_get_temp_dir(), 'auth-options-offline-');

try {
    file_put_contents($inputFile, 'offline');
    $responseCode = 200;
    $responseBody = '{"ok":true}';
    $requests = [];
    Route4Me::makeRequst($tokenOptions + ['FILE' => $inputFile]);
    if ($requests[0][CURLOPT_FOLLOWLOCATION] !== false || $requests[0][CURLOPT_URL] !== 'https://oa.route4me.com/api/v1/api_keys') {
        throw new RuntimeException('File transfer re-enabled redirects or account key');
    }
} finally {
    unlink($inputFile);
}
if (Route4Me::getApiKey() !== 'offline-account+key' || Route4Me::getBaseUrl() !== 'https://configured.invalid') {
    throw new RuntimeException('Per-request authentication options changed shared state');
}
$requests = [];
Route4Me::makeRequst($baseOptions);
if ($requests[0][CURLOPT_URL] !== 'https://configured.invalid/resource'
    || !in_array('Authorization: Bearer offline-account+key', $requests[0][CURLOPT_HTTPHEADER], true)
    || $requests[0][CURLOPT_FOLLOWLOCATION] !== true || $requests[0][CURLOPT_POSTREDIR] !== 7) {
    throw new RuntimeException('Per-request options affected a later default call');
}
restore_error_handler();
