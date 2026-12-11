<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\V5\TelematicsPlatform\AccountConnections;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Intercept every transfer in-process, including the runnable example.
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

function checkAccountConnectionsRequest(
    array $query,
    $url = 'https://wh.route4me.com/modules/api/v5.0/telematics/connections',
    $requestKey = 'offline-key'
) {
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected one account connection request');
    }
    $request = $GLOBALS['requests'][0];
    $expectedUrl = $url . ($query === [] ? '' : '?' . http_build_query($query));
    if ($request[CURLOPT_URL] !== $expectedUrl
        || isset($request[CURLOPT_POST]) || isset($request[CURLOPT_CUSTOMREQUEST]) || isset($request[CURLOPT_POSTFIELDS])
        || !in_array('Authorization: Bearer ' . $requestKey, $request[CURLOPT_HTTPHEADER], true)
        || !in_array('Accept: application/json', $request[CURLOPT_HTTPHEADER], true)
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true
        || Route4Me::getBaseUrl() !== 'https://configured.invalid' || Route4Me::getApiKey() !== 'offline-key'
    ) {
        throw new RuntimeException('Account connection request or shared configuration changed');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setBaseUrl('https://configured.invalid');
Route4Me::setApiKey('offline-key');
$connections = new AccountConnections();
$token = 'offline /+&?# token';
$filters = ['connection_token' => $token, 'page' => 2, 'per_page' => 100];
$input = $filters + ['api_key' => 'ignored-key', 'api_token' => 'ignored-token', 'unknown' => 'ignored'];
$response = [[
    'id' => 7, 'user_id' => null, 'name' => 'Offline connection', 'vendor' => null,
    'metadata' => ['nested' => ['enabled' => false, 'count' => 0]],
    'sync_entities' => [], 'additional_field' => 'preserved',
]];
$cases = [
    [null, []],
    [[], []],
    [(object)[], []],
    [['connection_token' => null, 'page' => null, 'per_page' => null], []],
    [['connection_token' => ''], ['connection_token' => '']],
    [['page' => 1, 'per_page' => 1], ['page' => 1, 'per_page' => 1]],
    [$input, $filters],
    [(object)$input, $filters],
];
$responseCode = 200;
foreach ($cases as [$params, $query]) {
    $original = serialize($params);
    foreach ([$response, []] as $expected) {
        $responseBody = json_encode($expected);
        $requests = [];
        if ($connections->getConnections($params) !== $expected || serialize($params) !== $original) {
            throw new RuntimeException('Account connection response or input changed');
        }
        checkAccountConnectionsRequest($query);
    }
}

// The no-argument path omits both pagination defaults and a trailing query marker.
$requests = [];
if ($connections->getConnections() !== []) {
    throw new RuntimeException('No-argument listing changed the empty response');
}
checkAccountConnectionsRequest([]);

foreach ([400, 404, 406, 500] as $responseCode) {
    $responseBody = '{"error":"Offline connection failure"}';
    $requests = [];

    try {
        $connections->getConnections($filters);
        throw new RuntimeException('Account connection error was suppressed');
    } catch (ApiError $error) {
        if ($error->getCode() !== $responseCode || $error->getMessage() !== 'Offline connection failure'
            || $error->getSource() !== $responseBody) {
            throw new RuntimeException('Account connection error details changed', 0, $error);
        }
    }
    checkAccountConnectionsRequest($filters);
}

foreach ([
    'invalid', false, 1,
    ['connection_token' => 7], ['connection_token' => []],
    ['page' => 0], ['page' => -1], ['page' => 1.5], ['page' => '2'], ['page' => false],
    ['per_page' => 0], ['per_page' => 101], ['per_page' => true],
] as $invalid) {
    $requests = [];

    try {
        $connections->getConnections($invalid);
        throw new RuntimeException('Invalid account connection filters were accepted');
    } catch (BadParam $error) {
        if ($requests !== []) {
            throw new RuntimeException('Invalid filters reached the transport');
        }
    }
}

// Run the real CLI through the same intercepted transport without printing records.
$previousEnvironmentKey = getenv('ROUTE4ME_API_KEY');
$previousEnvironmentToken = getenv('ROUTE4ME_CONNECTION_TOKEN');
putenv('ROUTE4ME_API_KEY=offline-example-key');
$responseCode = 200;
$responseBody = json_encode($response);

try {
    foreach ([[[], false, []], [['2', '100'], $token, $filters]] as [$arguments, $environmentToken, $query]) {
        putenv($environmentToken === false ? 'ROUTE4ME_CONNECTION_TOKEN' : 'ROUTE4ME_CONNECTION_TOKEN=' . $environmentToken);
        $requests = [];
        ob_start();

        try {
            (static function ($arguments) {
                $argv = array_merge(['ListAccountConnections.php'], $arguments);
                require __DIR__ . '/../examples/TelematicsGateway/ListAccountConnections.php';
            })($arguments);
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if ($output !== 'Telematics connections received.' . PHP_EOL) {
            throw new RuntimeException('Connection example emitted unexpected output');
        }
        checkAccountConnectionsRequest($query, 'https://wh.route4me.com/modules/api/v5.0/telematics/connections', 'offline-example-key');
    }
} finally {
    putenv($previousEnvironmentKey === false ? 'ROUTE4ME_API_KEY' : 'ROUTE4ME_API_KEY=' . $previousEnvironmentKey);
    putenv($previousEnvironmentToken === false ? 'ROUTE4ME_CONNECTION_TOKEN' : 'ROUTE4ME_CONNECTION_TOKEN=' . $previousEnvironmentToken);
}

$requests = [];
Route4Me::makeRequst(['url' => '/subsequent', 'HTTPHEADER' => 'Accept: application/json']);
checkAccountConnectionsRequest([], 'https://configured.invalid/subsequent');
restore_error_handler();
