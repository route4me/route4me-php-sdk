<?php

namespace Route4Me;

use Route4Me\Depot\DepotJobs;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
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
    ++$GLOBALS['transfers'];

    return $GLOBALS['response'];
}

function curl_getinfo($handle, $option)
{
    return $GLOBALS['code'];
}

function checkDepotAuthorization($expected)
{
    $authorization = array_values(array_filter($GLOBALS['options'][CURLOPT_HTTPHEADER], static function ($header) {
        return stripos($header, 'Authorization:') === 0;
    }));
    if ($authorization !== ($expected === null ? [] : [$expected])) {
        throw new RuntimeException('Unexpected depot authorization headers');
    }
}

Route4Me::setApiKey('offline');
Route4Me::setBaseUrl('https://example.invalid');
$base = 'https://apps.route4me.com/depots/api/v0.1';
$transfers = 0;
$code = 200;
$response = '[{"id":"sample"}]';
if (DepotJobs::getJobs() !== [['id' => 'sample']] || $options[CURLOPT_URL] !== $base . '/jobs') {
    throw new RuntimeException('Unexpected depot jobs list');
}
checkDepotAuthorization('Authorization: Bearer offline');
if (DepotJobs::getJob('sample /1') !== [['id' => 'sample']] || $options[CURLOPT_URL] !== $base . '/job/view/sample%20%2F1') {
    throw new RuntimeException('Unexpected depot job details');
}
checkDepotAuthorization(null);
$response = '{}';
foreach ([
    ['updateJob', '/job/one', ['annual_inflation' => '0']],
    ['updateDepot', '/depot/one', ['name' => 'North', 'recurring_fee' => 0]],
] as [$method, $path, $fields]) {
    if (!DepotJobs::$method('one', $fields + ['unknown' => 'unused'])
        || $options[CURLOPT_URL] !== $base . $path
        || $options[CURLOPT_CUSTOMREQUEST] !== 'PUT'
        || $options[CURLOPT_POSTFIELDS] !== ($fields + ['api_key' => 'offline'])
        || Route4Me::getBaseUrl() !== 'https://example.invalid'
    ) {
        throw new RuntimeException('Unexpected depot multipart PUT');
    }
    checkDepotAuthorization(null);
}
Route4Me::makeRequst(['url' => '/existing', 'method' => 'PUT', 'body' => ['key' => 'value']]);
if ($options[CURLOPT_POSTFIELDS] !== '{"key":"value"}') {
    throw new RuntimeException('The default PUT encoding changed');
}
checkDepotAuthorization('Authorization: Bearer offline');

// Opting out removes only the shared account credential, not an explicit caller header.
Route4Me::makeRequst([
    'baseUrl' => 'https://rapid.route4me.com',
    'url' => '/offline',
    'include_api_key' => false,
    'query' => ['api_key' => 'ignored', 'keep' => 0],
    'HTTPHEADERS' => ['Authorization: Custom offline'],
]);
if ($options[CURLOPT_URL] !== 'https://rapid.route4me.com/offline?keep=0'
    || Route4Me::getApiKey() !== 'offline' || Route4Me::getBaseUrl() !== 'https://example.invalid') {
    throw new RuntimeException('Account-key opt-out changed query or shared state');
}
checkDepotAuthorization('Authorization: Custom offline');

$before = $transfers;
foreach ([['getJob', ['..']], ['updateDepot', ['id', []]], ['updateJob', ['id', ['annual_inflation' => []]]]] as [$method, $args]) {
    try {
        DepotJobs::$method(...$args);
    } catch (BadParam $error) {
        if ($before === $transfers) {
            continue;
        }
    }
    throw new RuntimeException('Expected invalid input to fail before transfer');
}
$code = 404;
$response = '{"error":"Unknown job"}';

try {
    DepotJobs::getJob('missing');
} catch (ApiError $error) {
    if ($error->getCode() === 404 && $error->getMessage() === 'Unknown job') {
        return;
    }
}
throw new RuntimeException('Expected a depot API error');
