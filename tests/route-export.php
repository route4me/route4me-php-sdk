<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\V5\Routes\Exporter;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Every cURL operation stays in this process; no native handle is created.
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
    return $GLOBALS['curlError'];
}

function curl_close($handle)
{
}

function checkRouteExportRequest($encodedId, $body)
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected exactly one export request');
    }
    $request = $GLOBALS['requests'][0];
    $url = 'https://wh.route4me.com/modules/api/v5.0/route-export/' . $encodedId . '/export';
    if ($request[CURLOPT_URL] !== $url || ($request[CURLOPT_POST] ?? null) !== 1
        || isset($request[CURLOPT_CUSTOMREQUEST]) || $request[CURLOPT_POSTFIELDS] !== $body
        || !in_array('Content-Type: application/x-www-form-urlencoded', $request[CURLOPT_HTTPHEADER], true)
        || !in_array('Authorization: Bearer offline-key+abc', $request[CURLOPT_HTTPHEADER], true)
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true
        || $request[CURLOPT_FOLLOWLOCATION] !== true || $request[CURLOPT_POSTREDIR] !== 7
        || $request[CURLOPT_RETURNTRANSFER] !== true || $request[CURLOPT_TIMEOUT] !== 120
    ) {
        throw new RuntimeException('Export URL, form body or transport options changed');
    }
    if (Route4Me::getBaseUrl() !== 'https://configured.invalid/custom' || Route4Me::getApiKey() !== 'offline-key+abc') {
        throw new RuntimeException('Route export changed shared configuration');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setBaseUrl('https://configured.invalid/custom');
Route4Me::setApiKey('offline-key+abc');
$exporter = new Exporter();
$routeId = 'offline-route ?#%';
$encodedId = 'offline-route%20%3F%23%25';
$responseCode = 200;
$curlError = '';
$defaultBody = 'all_custom_fields=True&format=csv';
$params = [
    'format' => 'csv +&~',
    'all_custom_fields' => false,
    'columns' => ['name', 'name', 'custom /?&+', 'caf' . "\xC3\xA9" . ' ~', ''],
    'api_key' => 'ignored',
    'route_id' => 'ignored',
    'unsupported' => 'ignored',
];
$formBody = 'all_custom_fields=False&format=csv+%2B%26~'
    . '&columns%5B%5D=name&columns%5B%5D=name&columns%5B%5D=custom+%2F%3F%26%2B&columns%5B%5D=caf%C3%A9+~&columns%5B%5D=';
$cases = [
    [null, $defaultBody],
    [[], $defaultBody],
    [(object)[], $defaultBody],
    [['columns' => null], $defaultBody],
    [['columns' => []], $defaultBody],
    [['all_custom_fields' => false], 'all_custom_fields=False&format=csv'],
    [$params, $formBody],
    [(object)$params, $formBody],
];
$bodies = [
    "\xEF\xBB\xBFname,value\r\n\"quoted\",\"line\r\nbreak\"\r\n",
    "PK\x03\x04\x00\xFF\x80export\x00\r\nbytes",
    "\x00\xFF<?xml not an XML response\x80",
    '{"download":"keep JSON bytes","enabled":false}',
    '0',
    '',
];
foreach ($cases as [$input, $body]) {
    $originalInput = serialize($input);
    foreach ($bodies as $responseBody) {
        $requests = [];
        if ($exporter->exportRoute($routeId, $input) !== $responseBody || serialize($input) !== $originalInput) {
            throw new RuntimeException('Export bytes or caller input changed');
        }
        checkRouteExportRequest($encodedId, $body);
    }
}
foreach ([201, 202, 204] as $responseCode) {
    $responseBody = '';
    $requests = [];
    if ($exporter->exportRoute(0) !== '') {
        throw new RuntimeException('Empty export response changed');
    }
    checkRouteExportRequest('0', $defaultBody);
}

// Downloads retain the SDK's ordinary HTTP and JSON error details.
$errors = [
    [422, '{"error":"Invalid export"}', 'Invalid export'],
    [422, '{"errors":["first","second"]}', 'first' . PHP_EOL . 'second'],
    [422, '{"messages":{"format":["Unsupported"]}}', 'format: Unsupported'],
    [503, 'Service unavailable', 'Service unavailable'],
    [200, '{"errors":["Export not ready"]}', 'Export not ready'],
];
foreach ($errors as [$responseCode, $responseBody, $message]) {
    $requests = [];

    try {
        $exporter->exportRoute($routeId);
        throw new RuntimeException('Missing export API error');
    } catch (ApiError $error) {
        if ($error->getCode() !== $responseCode || $error->getMessage() !== $message || $error->getSource() !== $responseBody) {
            throw new RuntimeException('Export API error changed', 0, $error);
        }
    }
    checkRouteExportRequest($encodedId, $defaultBody);
}
foreach ([0, 200] as $responseCode) {
    $responseBody = false;
    $curlError = 'Offline transfer failure';
    $requests = [];

    try {
        $exporter->exportRoute($routeId);
        throw new RuntimeException('Missing export transfer error');
    } catch (ApiError $error) {
        if ($error->getCode() !== $responseCode || $error->getMessage() !== 'Offline transfer failure') {
            throw new RuntimeException('Export transfer failure changed', 0, $error);
        }
    }
    checkRouteExportRequest($encodedId, $defaultBody);
}

$invalidInputs = [
    ['', null], [' ', null], ['.', null], ['..', null], ['offline/route', null],
    [null, null], [false, null], [[], null], [(object)[], null],
    [$routeId, ['format' => '']], [$routeId, ['format' => []]],
    [$routeId, ['all_custom_fields' => 'false']], [$routeId, ['all_custom_fields' => 0]],
    [$routeId, ['columns' => 'name']], [$routeId, ['columns' => [false]]],
];
foreach ($invalidInputs as [$id, $input]) {
    $requests = [];

    try {
        $exporter->exportRoute($id, $input);
        throw new RuntimeException('Invalid export input was accepted');
    } catch (BadParam $error) {
        if ($requests !== []) {
            throw new RuntimeException('Invalid export input triggered a transfer');
        }
    }
}

// The runnable CLI preserves stdout bytes, including line endings and NULs.
$previousKey = getenv('R4M_API_KEY');
putenv('R4M_API_KEY=offline-key+abc');
$curlError = '';
$responseCode = 200;
$exampleCases = [
    [[$routeId], $defaultBody],
    [[$routeId, 'csv', 'false', 'first column', 'second'],
        'all_custom_fields=False&format=csv&columns%5B%5D=first+column&columns%5B%5D=second'],
];

try {
    foreach ($exampleCases as [$arguments, $body]) {
        $responseBody = $bodies[1];
        $requests = [];
        ob_start();

        try {
            (static function ($arguments) {
                $argv = array_merge(['ExportRoute.php'], $arguments);
                require __DIR__ . '/../examples/Routes/ExportRoute.php';
            })($arguments);
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if ($output !== $responseBody) {
            throw new RuntimeException('CLI changed export bytes or added output');
        }
        checkRouteExportRequest($encodedId, $body);
    }
} finally {
    putenv($previousKey === false ? 'R4M_API_KEY' : 'R4M_API_KEY=' . $previousKey);
}

// Raw request bodies are opt-in and independent of response decoding.
$responseBody = '{"ok":true,"count":0}';
foreach ([['value' => false], 'a=b&c=d', ''] as $body) {
    foreach ([[], ['body_raw' => false]] as $extra) {
        $requests = [];
        $result = Route4Me::makeRequst($extra + ['url' => '/legacy', 'method' => 'POST', 'body' => $body]);
        if ($result !== ['ok' => true, 'count' => 0] || count($requests) !== 1
            || $requests[0][CURLOPT_POSTFIELDS] !== json_encode($body)
            || $requests[0][CURLOPT_URL] !== 'https://configured.invalid/custom/legacy'
            || !in_array('Authorization: Bearer offline-key+abc', $requests[0][CURLOPT_HTTPHEADER], true)
        ) {
            throw new RuntimeException('Default JSON request or response behavior changed');
        }
    }
}
$requests = [];
$result = Route4Me::makeRequst([
    'url' => '/form', 'method' => 'POST', 'body' => 'value=0&value=1', 'body_raw' => true,
]);
if ($result !== ['ok' => true, 'count' => 0] || $requests[0][CURLOPT_POSTFIELDS] !== 'value=0&value=1') {
    throw new RuntimeException('Raw request-body option changed JSON response decoding');
}
$responseBody = '<?xml version="1.0"?><response><ok>yes</ok></response>';
if (Route4Me::makeRequst(['url' => '/legacy']) !== ['ok' => 'yes']) {
    throw new RuntimeException('Default XML response decoding changed');
}
$responseBody = '';
$responseCode = 204;
if (Route4Me::makeRequst(['url' => '/legacy']) !== true) {
    throw new RuntimeException('Default no-content response changed');
}

restore_error_handler();
