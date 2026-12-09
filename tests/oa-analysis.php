<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\Analysis;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Every transfer stays in this process; no cURL handle or connection is opened.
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
    if (isset($handle->options[CURLOPT_HEADERFUNCTION])) {
        foreach ($GLOBALS['responseHeaders'] as $header) {
            $handle->options[CURLOPT_HEADERFUNCTION]($handle, $header);
        }
    }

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
    return $GLOBALS['curlError'];
}

function curl_close($handle)
{
}

function checkAnalysisRequest($path, array $query, $download)
{
    $request = end($GLOBALS['requests']);
    $url = parse_url($request[CURLOPT_URL]);
    parse_str($url['query'] ?? '', $actualQuery);
    ksort($query);
    ksort($actualQuery);
    $accept = $download
        ? 'Accept: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        : 'Accept: application/json';
    if ($url['scheme'] !== 'https' || $url['host'] !== 'oa.route4me.com'
        || $url['path'] !== '/api/v1/analysis' . $path || $actualQuery !== $query
        || !in_array($accept, $request[CURLOPT_HTTPHEADER], true)
        || !in_array('Authorization: Bearer offline-key', $request[CURLOPT_HTTPHEADER], true)
        || isset($request[CURLOPT_POST]) || isset($request[CURLOPT_POSTFIELDS])
        || isset($request[CURLOPT_CUSTOMREQUEST])
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true
        || $request[CURLOPT_FOLLOWLOCATION] !== true
    ) {
        throw new RuntimeException('Unexpected analysis request for ' . $path);
    }
    if (Route4Me::getBaseUrl() !== 'https://offline.invalid/custom' || Route4Me::getApiKey() !== 'offline-key') {
        throw new RuntimeException('Analysis request changed shared configuration');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setBaseUrl('https://offline.invalid/custom');
Route4Me::setApiKey('offline-key');
$analysis = new Analysis();
$GLOBALS['requests'] = [];
$GLOBALS['responseCode'] = 200;
$GLOBALS['responseHeaders'] = [];
$GLOBALS['curlError'] = '';
$flags = [
    'show_savings' => 0, 'show_business_summary' => false, 'show_location_analysis_summary' => 1,
    'show_location_analysis' => true, 'show_detailed_routes_analysis' => '1',
];
$flagQuery = [
    'show_savings' => '0', 'show_business_summary' => '0', 'show_location_analysis_summary' => '1',
    'show_location_analysis' => '1', 'show_detailed_routes_analysis' => '1',
];
$identifier = 'route ?#%';
$encodedIdentifier = 'route%20%3F%23%25';
$cases = [
    ['downloadReport', null, ['member_id' => '0012', 'from_ts' => 0, 'trim_ts' => 60, 'format' => 'xls'],
        '/download/report', ['member_id' => '0012', 'from_ts' => '0', 'trim_ts' => '60', 'format' => 'xls'], true],
    ['downloadRoutesComparisonReport', $identifier, ['format' => 'xls', 'analyzed_route_id' => 'ignored'],
        '/routes_comparison/' . $encodedIdentifier . '/download/report', ['analyzed_route_id' => $identifier, 'format' => 'xls'], true],
    ['getMonitoring', null, ['start' => 0, 'length' => 10, 'ts_to' => 60, 'ts_from' => 0, 'trim_ts' => 'ignored'],
        '/monitoring', ['start' => '0', 'length' => '10', 'ts_to' => '60', 'ts_from' => '0'], false],
    ['getReport', $identifier, $flags, '/report/' . $encodedIdentifier, $flagQuery, false],
    ['getMemberSummary', null, array_merge($flags, ['member_id' => 12, 'from_ts' => 0, 'trim_ts' => 60, 'ts_to' => 'ignored']),
        '/summary', array_merge($flagQuery, ['member_id' => '12', 'from_ts' => '0', 'trim_ts' => '60']), false],
    ['getOriginalRouteSummary', $identifier, $flags, '/summary/' . $encodedIdentifier, $flagQuery, false],
    ['getAnalyzedRouteSummary', $identifier, $flags, '/route/' . $encodedIdentifier, $flagQuery, false],
];
$binaryBodies = [
    "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1\x00\xFF\x80",
    "PK\x03\x04\x00\x00\xFFspreadsheet\x00bytes",
    "\x00\xFF<?xml not an XML response\x80",
    '',
];
$jsonBodies = ['[]', '{"rows":[]}', '{"value":0,"enabled":false,"nested":{"count":2}}'];

foreach ($cases as [$method, $id, $params, $path, $query, $download]) {
    $params['unsupported'] = 'ignored';
    $params['api_key'] = 'ignored';
    foreach ([$params, (object)$params, null] as $input) {
        $expectedQuery = $input === null ? [] : $query;
        if ($method === 'downloadRoutesComparisonReport') {
            $expectedQuery['analyzed_route_id'] = $identifier;
        }
        $originalInput = serialize($input);
        foreach ($download ? $binaryBodies : $jsonBodies as $body) {
            $GLOBALS['responseBody'] = $body;
            $result = $id === null ? $analysis->$method($input) : $analysis->$method($id, $input);
            if ($result !== ($download ? $body : json_decode($body, true)) || serialize($input) !== $originalInput) {
                throw new RuntimeException('Analysis response or input changed for ' . $method);
            }
            checkAnalysisRequest($path, $expectedQuery, $download);
        }
    }
}

// Both download entry points keep the established JSON/API error behavior.
$errors = [
    [422, '{"error":"Invalid report"}', 'Invalid report'],
    [422, '{"errors":["first","second"]}', 'first' . PHP_EOL . 'second'],
    [422, '{"errors":[{"field":"invalid"}]}', '{"errors":[{"field":"invalid"}]}'],
    [503, 'Service unavailable', 'Service unavailable'],
    [200, '{"errors":["Report not ready"]}', 'Report not ready'],
];
foreach (['downloadReport', 'downloadRoutesComparisonReport', 'getMonitoring'] as $method) {
    foreach ($errors as [$code, $body, $message]) {
        $GLOBALS['responseCode'] = $code;
        $GLOBALS['responseBody'] = $body;

        try {
            $method === 'downloadRoutesComparisonReport' ? $analysis->$method('route') : $analysis->$method();
            throw new RuntimeException('Missing analysis API error');
        } catch (ApiError $error) {
            if ($error->getCode() !== $code || $error->getMessage() !== $message || $error->getSource() !== $body) {
                throw new RuntimeException('Analysis API error changed', 0, $error);
            }
        }
    }
}

foreach ([0, 200] as $code) {
    $GLOBALS['responseCode'] = $code;
    $GLOBALS['responseBody'] = false;
    $GLOBALS['curlError'] = 'Offline transfer failure';

    try {
        $analysis->downloadReport();
        throw new RuntimeException('Missing transfer error');
    } catch (ApiError $error) {
        if ($error->getCode() !== $code || $error->getMessage() !== 'Offline transfer failure') {
            throw new RuntimeException('Download transfer error changed', 0, $error);
        }
    }
}

// Invalid path identifiers fail before a transfer, including dot segments.
$requestCount = count($GLOBALS['requests']);
foreach (['getReport', 'getOriginalRouteSummary', 'getAnalyzedRouteSummary', 'downloadRoutesComparisonReport'] as $method) {
    foreach (['', '.', '..', 'route/id', null, false, [], (object)[]] as $id) {
        try {
            $analysis->$method($id);
            throw new RuntimeException('Accepted an invalid analysis identifier');
        } catch (BadParam $error) {
            if (count($GLOBALS['requests']) !== $requestCount) {
                throw new RuntimeException('Invalid identifier triggered a transfer');
            }
        }
    }
}

// Raw downloads do not change decoding or host selection for later requests.
$GLOBALS['curlError'] = '';
$GLOBALS['responseCode'] = 200;
$GLOBALS['responseBody'] = '{"ok":true}';
if ($analysis->getReport(0) !== ['ok' => true]) {
    throw new RuntimeException('Integer report identifier or JSON decoding changed');
}
checkAnalysisRequest('/report/0', [], false);
if (Route4Me::makeRequst(['url' => '/legacy']) !== ['ok' => true]
    || end($GLOBALS['requests'])[CURLOPT_URL] !== 'https://offline.invalid/custom/legacy'
    || !in_array('Authorization: Bearer offline-key', end($GLOBALS['requests'])[CURLOPT_HTTPHEADER], true)
) {
    throw new RuntimeException('Analysis changed later legacy requests');
}
$GLOBALS['responseBody'] = '<?xml version="1.0"?><response><ok>yes</ok></response>';
if (Route4Me::makeRequst(['url' => '/legacy']) !== ['ok' => 'yes']) {
    throw new RuntimeException('Default XML decoding changed');
}
$GLOBALS['responseCode'] = 204;
$GLOBALS['responseBody'] = '';
if ($analysis->downloadReport() !== '' || Route4Me::makeRequst(['url' => '/legacy']) !== true) {
    throw new RuntimeException('Raw or default empty response behavior changed');
}

// Existing header envelopes can carry bytes without changing default JSON mode.
$GLOBALS['responseCode'] = 200;
$GLOBALS['responseBody'] = $binaryBodies[0];
$GLOBALS['responseHeaders'] = ["Content-Type: application/octet-stream\r\n"];
$response = Route4Me::makeRequst([
    'url' => '/download', 'return_raw' => true, 'return_headers' => ['content-type'],
]);
if ($response !== ['code' => 200, 'data' => $binaryBodies[0], 'content_type' => 'application/octet-stream']) {
    throw new RuntimeException('Raw response header envelope changed');
}
$GLOBALS['responseBody'] = '{"ok":true}';
$response = Route4Me::makeRequst(['url' => '/legacy', 'return_headers' => ['content-type']]);
if ($response !== ['code' => 200, 'data' => ['ok' => true], 'content_type' => 'application/octet-stream']) {
    throw new RuntimeException('Default response header envelope changed');
}

restore_error_handler();
