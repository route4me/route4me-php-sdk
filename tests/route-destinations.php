<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\V5\Routes\RouteDestinations;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Mutations are captured in process; no native cURL handle is created.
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

function checkDestinationRequest($path, $method, $body)
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected one V5 destination request');
    }
    $request = $GLOBALS['requests'][0];
    $url = 'https://wh.route4me.com/modules/api/v5.0/route-destinations' . $path;
    $verb = $request[CURLOPT_CUSTOMREQUEST] ?? (!empty($request[CURLOPT_POST]) ? 'POST' : 'GET');
    if ($request[CURLOPT_URL] !== $url || $verb !== $method || ($method === 'POST') !== isset($request[CURLOPT_POST])
        || !in_array('Authorization: Bearer offline-key', $request[CURLOPT_HTTPHEADER], true)
        || ($request[CURLOPT_POSTFIELDS] ?? null) !== $body
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true
        || $request[CURLOPT_FOLLOWLOCATION] !== true
    ) {
        throw new RuntimeException('Destination URL, method, payload or transport settings changed');
    }
    if ($body !== null && !in_array('Content-Type: application/json', $request[CURLOPT_HTTPHEADER], true)) {
        throw new RuntimeException('Missing destination JSON content type');
    }
    if (Route4Me::getBaseUrl() !== 'https://configured.invalid/custom' || Route4Me::getApiKey() !== 'offline-key') {
        throw new RuntimeException('Destination request changed shared configuration');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setBaseUrl('https://configured.invalid/custom');
Route4Me::setApiKey('offline-key');
$destinations = new RouteDestinations();
$params = [
    'route_id' => 'offline-route',
    'route_destination_id' => 7,
    'is_visited' => false,
    'lat' => 0,
    'lng' => -0.5,
];
$responseCode = 200;
$responses = [
    [
        'route_destination_id' => 7,
        'route_id' => 'offline-route',
        'original_route_id' => 'offline-original',
        'member_id' => 0,
        'is_visited' => false,
        'timestamp_last_visited' => 0,
        'EXT_FIELD_custom_data' => ['offline' => 'value'],
        'unknown_future_field' => ['preserved' => true],
    ],
    [],
    null,
    ['data' => [['route_destination_id' => 5]], 'meta' => ['total' => 1], 'links' => ['next' => null]],
];
$input = $params + ['api_key' => 'ignored', 'status' => 'ignored', 'destination_ids' => [9], 'unknown' => 'ignored'];
$calls = [
    ['updateVisitedStatus', [$input], '', 'PUT', json_encode($params)],
    ['updateVisitedStatus', [(object)$input], '', 'PUT', json_encode($params)],
    ['updateVisitedStatus', [array_replace($params, ['is_visited' => true, 'lng' => 0])], '', 'PUT',
        json_encode(array_replace($params, ['is_visited' => true, 'lng' => 0]))],
    ['delete', [7], '/7', 'DELETE', null],
    ['delete', ['007'], '/007', 'DELETE', null],
    ['delete', ['offline/destination ?#%'], '/offline%2Fdestination%20%3F%23%25', 'DELETE', null],
    ['getDestination', ['007/?'], '/007%2F%3F', 'GET', null],
    ['getDestinationsByOrder', ['00/a'], '/order/00%2Fa', 'GET', null],
    ['getDestinationByLabelCode', ['A+B C'], '/sorting?label_code=A%2BB+C', 'GET', null],
    ['getDestinationColumns', ['key #1'], '/columns?columns_configurator_key=key+%231', 'GET', null],
    ['getDestinationFields', [], '/list/fields', 'GET', null],
    ['getDestinationsList', [[]], '/list', 'POST', '{}'],
    ['getDestinationsList', [(object)['filters' => ['route_ids' => ['001']], 'page' => 1, 'per_page' => 10,
        'fields' => ['route_id'], 'unrecognized' => 'ignored']], '/list', 'POST',
        '{"filters":{"route_ids":["001"]},"page":1,"per_page":10,"fields":["route_id"]}'],
    ['getDestinationSequence', [[2 => (object)['lng' => 0, 'lat' => 0], 4 => ['lat' => 1.5, 'lng' => -1]]],
        '/sequence', 'POST', '{"coordinates":[{"lat":0,"lng":0},{"lat":1.5,"lng":-1}]}'],
    ['editDestinationColumns', ['my key', [3 => 'first', 9 => '001']], '/columns', 'PUT',
        '{"columns_configurator_key":"my key","order":["first","001"]}'],
];
foreach ($calls as [$method, $arguments, $path, $verb, $body]) {
    $originalArguments = serialize($arguments);
    foreach ($responses as $response) {
        $requests = [];
        $responseBody = json_encode($response);
        if (call_user_func_array([$destinations, $method], $arguments) !== $response
            || serialize($arguments) !== $originalArguments) {
            throw new RuntimeException('Destination response fields or caller input changed');
        }
        checkDestinationRequest($path, $verb, $body);
    }
    foreach ([[422, '{"error":"Offline invalid destination"}', 'Offline invalid destination'],
        [503, 'Offline unavailable', 'Offline unavailable'],
        [200, '{"errors":["Offline rejected"]}', 'Offline rejected']] as [$responseCode, $responseBody, $message]) {
        $requests = [];

        try {
            call_user_func_array([$destinations, $method], $arguments);
            throw new RuntimeException('Destination API error was suppressed');
        } catch (ApiError $error) {
            if ($error->getCode() !== $responseCode || $error->getMessage() !== $message || $error->getSource() !== $responseBody) {
                throw new RuntimeException('Destination API error details changed', 0, $error);
            }
        }
        checkDestinationRequest($path, $verb, $body);
    }
    $responseCode = 204;
    $responseBody = '';
    $requests = [];
    if (call_user_func_array([$destinations, $method], $arguments) !== true) {
        throw new RuntimeException('Destination no-content behavior changed');
    }
    checkDestinationRequest($path, $verb, $body);
    $responseCode = 200;
}

$invalidCalls = [
    ['getDestination', ['..']], ['getDestinationsByOrder', ['.']],
    ['getDestinationByLabelCode', [' ']], ['getDestinationColumns', [false]],
    ['getDestinationsList', [null]], ['getDestinationSequence', [[['lat' => 0]]]],
    ['getDestinationSequence', [[['lat' => NAN, 'lng' => 0]]]], ['editDestinationColumns', ['key', [5]]],
    ['delete', ['']], ['delete', [' ']], ['delete', ['.']], ['delete', ['..']],
    ['delete', [null]], ['delete', [false]], ['delete', [[]]], ['delete', [(object)[]]],
    ['updateVisitedStatus', [null]], ['updateVisitedStatus', [[]]], ['updateVisitedStatus', [[$params, $params]]],
];
foreach (array_keys($params) as $field) {
    $missing = $params;
    unset($missing[$field]);
    $invalidCalls[] = ['updateVisitedStatus', [$missing]];
}
foreach ([['is_visited' => 'false'], ['is_visited' => 0], ['route_id' => ''], ['route_destination_id' => false],
    ['lat' => '0'], ['lng' => []], ['lat' => INF], ['lng' => NAN]] as $invalid) {
    $invalidCalls[] = ['updateVisitedStatus', [array_replace($params, $invalid)]];
}
foreach ($invalidCalls as [$method, $arguments]) {
    $requests = [];

    try {
        call_user_func_array([$destinations, $method], $arguments);
        throw new RuntimeException('Invalid destination input was accepted');
    } catch (BadParam $error) {
        if ($requests !== []) {
            throw new RuntimeException('Invalid destination input triggered a transfer');
        }
    }
}

// Runnable examples require explicit target IDs and preserve request scoping.
$previousKey = getenv('R4M_API_KEY');
putenv('R4M_API_KEY=offline-key');
$exampleBody = array_replace($params, ['lat' => 0.0]);
$examples = [
    ['UpdateDestinationVisitedStatus.php', ['offline-route', '7', 'false', '0', '-0.5'],
        '', 'PUT', json_encode($exampleBody), 'Destination visited-state request completed.'],
    ['DeleteRouteDestinationV5.php', ['007'], '/007', 'DELETE', null, 'Destination deletion request completed.'],
];

try {
    foreach ($examples as [$filename, $arguments, $path, $verb, $body, $message]) {
        $responseBody = json_encode($responses[0]);
        $requests = [];
        ob_start();

        try {
            (static function ($filename, $arguments) {
                $argv = array_merge([$filename], $arguments);
                require __DIR__ . '/../examples/Routes/' . $filename;
            })($filename, $arguments);
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if ($output !== $message . PHP_EOL) {
            throw new RuntimeException('Example emitted destination data or unexpected output');
        }
        checkDestinationRequest($path, $verb, $body);
    }
} finally {
    putenv($previousKey === false ? 'R4M_API_KEY' : 'R4M_API_KEY=' . $previousKey);
}

$inputFile = tempnam(sys_get_temp_dir(), 'destination-request-');
if ($inputFile === false) {
    throw new RuntimeException('Cannot create destination fixture input');
}
$cliCases = [
    [['get', '007'], null, '/007', 'GET', null],
    [['label', 'code +'], null, '/sorting?label_code=code+%2B', 'GET', null],
    [['columns', 'scope'], null, '/columns?columns_configurator_key=scope', 'GET', null],
    [['fields'], null, '/list/fields', 'GET', null],
    [['order', '00/a'], null, '/order/00%2Fa', 'GET', null],
    [['list', $inputFile], '{"page":1}', '/list', 'POST', '{"page":1}'],
    [['sequence', $inputFile], '[{"lat":0,"lng":0}]', '/sequence', 'POST', '{"coordinates":[{"lat":0,"lng":0}]}'],
    [['edit-columns', 'scope', $inputFile], '["label"]', '/columns', 'PUT', '{"columns_configurator_key":"scope","order":["label"]}'],
];
putenv('R4M_API_KEY=offline-key &+');

try {
    foreach ($cliCases as [$arguments, $contents, $path, $verb, $body]) {
        if ($contents !== null) {
            file_put_contents($inputFile, $contents);
        }
        $requests = [];
        ob_start();

        try {
            (static function ($arguments) {
                $argv = array_merge(['RouteDestinationOperations.php'], $arguments);
                require __DIR__ . '/../examples/Routes/RouteDestinationOperations.php';
            })($arguments);
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if ($output !== 'Destination request completed.' . PHP_EOL) {
            throw new RuntimeException('Unexpected destination operation output');
        }
        checkDestinationRequest($path, $verb, $body);
    }
} finally {
    unlink($inputFile);
    putenv($previousKey === false ? 'R4M_API_KEY' : 'R4M_API_KEY=' . $previousKey);
}
$responseBody = '{"ok":true}';
$requests = [];
if (Route4Me::makeRequst(['url' => '/legacy']) !== ['ok' => true]
    || $requests[0][CURLOPT_URL] !== 'https://configured.invalid/custom/legacy'
    || !in_array('Authorization: Bearer offline-key', $requests[0][CURLOPT_HTTPHEADER], true)) {
    throw new RuntimeException('Destination requests changed a later legacy request');
}
restore_error_handler();
