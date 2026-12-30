<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\V5\Territories\Territories;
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

Route4Me::setApiKey('offline');
Route4Me::setBaseUrl('https://example.invalid');
$base = 'https://wh.route4me.com/modules/api/v5.0';
$addresses = [];
$nextId = 1;
foreach (range(0, 199) as $index) {
    $addresses[] = ['id' => $nextId++, 'lat' => 0, 'lng' => $index - 100.5];
}
$calls = 0;
$code = 200;
foreach ([
    ['getTerritories', [], '/territories?addresses=true', null, '{"results":[]}'],
    ['getTerritories', [false], '/territories?addresses=false', null, '{"results":[]}'],
    ['createJob', [$addresses], '/automatic-territories', ['addresses' => $addresses, 'mode' => 0, 'params' => []], '{"job_id":"fixture"}'],
    ['createJob', [$addresses, 1, ['example']], '/automatic-territories', ['addresses' => $addresses, 'mode' => 1, 'params' => ['example']], '{"job_id":"fixture"}'],
    ['getJobStatus', ['job /1'], '/automatic-territories/job-tracker/status/job%20%2F1', null, '{"status":"processing"}'],
    ['getJobStatus', ['job /1'], '/automatic-territories/job-tracker/status/job%20%2F1', null, '{"result":[{"id":1}]}'],
    ['getJobResult', ['job /1'], '/automatic-territories/job-tracker/result/job%20%2F1', null, '{"result":[]}'],
] as [$method, $args, $path, $body, $response]) {
    $before = $calls;
    $result = Territories::$method(...$args);
    $actualBody = isset($options[CURLOPT_POSTFIELDS]) ? json_decode($options[CURLOPT_POSTFIELDS], true) : null;
    if ($method === 'createJob' && array_column($actualBody['addresses'], 'id') !== range(1, 200)) {
        throw new RuntimeException('Territory job must preserve all 200 positive address IDs');
    }
    if ($calls !== $before + 1 || $options[CURLOPT_URL] !== $base . $path
        || ($method === 'getJobStatus' && ($options[CURLOPT_FOLLOWLOCATION] ?? false) !== true)
        || !in_array('Authorization: Bearer offline', $options[CURLOPT_HTTPHEADER], true)
        || $result !== json_decode($response, true) || $actualBody !== $body
        || ($body !== null && (empty($options[CURLOPT_POST]) || !in_array('Content-Type: application/json', $options[CURLOPT_HTTPHEADER], true)))
        || Route4Me::getBaseUrl() !== 'https://example.invalid'
    ) {
        throw new RuntimeException('Incorrect V5 territory request or response for ' . $method);
    }
}
foreach ([['getJobResult', ['..']], ['getJobStatus', ['']], ['createJob', [[]]]] as [$method, $args]) {
    $before = $calls;

    try {
        Territories::$method(...$args);
    } catch (BadParam $error) {
        if ($before === $calls) {
            continue;
        }
    }
    throw new RuntimeException('Invalid territory request reached the transport');
}
foreach ([[404, 'Unknown job'], [422, 'Job failed']] as [$code, $message]) {
    $response = json_encode(['error' => $message]);

    try {
        Territories::getJobStatus('fixture');
    } catch (ApiError $error) {
        if ($error->getCode() === $code && $error->getMessage() === $message) {
            continue;
        }
    }
    throw new RuntimeException('Expected a territory API error');
}
