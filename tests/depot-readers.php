<?php

namespace Route4Me;

use ErrorException;
use InvalidArgumentException;
use Route4Me\Depot\DepotApi;
use Route4Me\Exception\ApiError;
use RuntimeException;

spl_autoload_register(static function ($class) {
    if (strpos($class, 'Route4Me\\') === 0) {
        $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
        if (is_file($path)) {
            require_once $path;
        }
    }
});

function curl_init()
{
    return (object)[];
}

function curl_setopt_array($handle, $options)
{
    $GLOBALS['depotOptions'] = $options;

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $GLOBALS['depotOptions'][$option] = $value;

    return true;
}

function curl_exec($handle)
{
    ++$GLOBALS['depotCalls'];

    return $GLOBALS['depotResponse'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected depot transport info option');
    }

    return $GLOBALS['depotCode'];
}

function curl_error($handle)
{
    return 'Synthetic depot transport failure';
}

function curl_close($handle)
{
}

function checkDepot($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function inspectDepotRequest($url)
{
    $options = $GLOBALS['depotOptions'];
    checkDepot($options[CURLOPT_URL] === $url, 'Depot path, encoding or credential scope changed');
    checkDepot(!isset($options[CURLOPT_POST]) && !isset($options[CURLOPT_CUSTOMREQUEST])
        && !isset($options[CURLOPT_POSTFIELDS]), 'Depot reader must remain a bodyless GET');
    checkDepot($options[CURLOPT_HTTPHEADER] === ['User-Agent: Route4Me php-sdk'], 'Depot reader added an unexpected header');
    checkDepot($options[CURLOPT_SSL_VERIFYHOST] === 2 && $options[CURLOPT_SSL_VERIFYPEER] === true, 'Depot TLS defaults changed');
    checkDepot(Route4Me::getBaseUrl() === 'https://caller.invalid/custom', 'Depot request changed the caller host');
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);
Route4Me::setApiKey('synthetic +/&?');
Route4Me::setBaseUrl('https://caller.invalid/custom');
$depotCalls = 0;
$depotCode = 200;
$depotOptions = [];
$operations = [
    ['getChannel', [], 'https://apps.route4me.com/depots/api/v0.1/channel/', ['channel' => 'synthetic-channel']],
    ['getDocumentation', [], 'https://apps.route4me.com/depots/docs/', ['info' => ['version' => 'synthetic'], 'paths' => (object)[]]],
    ['getRoutes', ['depot/a b?#'], 'https://apps.route4me.com/depots/api/v0.1/routes/depot%2Fa%20b%3F%23?api_key=synthetic%20%2B%2F%26%3F', ['routes' => []]],
];

foreach ($operations as [$method, $arguments, $url, $response]) {
    $beforeArguments = $arguments;
    foreach ([$response, ['extra' => ['zero' => 0, 'false' => false, 'null' => null]], [], null] as $expected) {
        $depotResponse = json_encode($expected);
        $depotCalls = 0;
        checkDepot(DepotApi::$method(...$arguments) === json_decode($depotResponse, true), 'Complete decoded depot response changed');
        checkDepot($depotCalls === 1 && $arguments === $beforeArguments, 'Depot request count or caller arguments changed');
        inspectDepotRequest($url);
        checkDepot(Route4Me::getApiKey() === 'synthetic +/&?', 'Depot reader changed the caller key');
    }
    $depotCode = 204;
    $depotResponse = '';
    checkDepot(DepotApi::$method(...$arguments) === true, 'Existing 204 response handling changed');
    foreach ([[422, '{"error":"synthetic rejection"}', 'synthetic rejection'],
        [200, '{"errors":["synthetic error"]}', 'synthetic error'],
    ] as [$depotCode, $depotResponse, $message]) {
        $caught = null;

        try {
            DepotApi::$method(...$arguments);
        } catch (ApiError $error) {
            $caught = $error;
        }
        checkDepot($caught !== null && $caught->getMessage() === $message
            && $caught->getCode() === $depotCode && $caught->getSource() === $depotResponse, 'Depot API error was changed');
        inspectDepotRequest($url);
    }
    $depotCode = 200;
}

foreach (['', ' ', '.', '..'] as $invalid) {
    $beforeCalls = $depotCalls;
    $caught = false;

    try {
        DepotApi::getRoutes($invalid);
    } catch (InvalidArgumentException $error) {
        $caught = true;
    }
    checkDepot($caught && $depotCalls === $beforeCalls, 'Invalid depot identifier sent a request');
}

// The service-specific opt-out must not change a later account request.
Route4Me::setApiKey('subsequent-account-key');
$depotCode = 200;
$depotResponse = '[]';
Route4Me::makeRequst(['url' => '/subsequent', 'method' => 'GET']);
checkDepot($depotOptions[CURLOPT_URL] === 'https://caller.invalid/custom/subsequent'
    && in_array('Authorization: Bearer subsequent-account-key', $depotOptions[CURLOPT_HTTPHEADER], true), 'Depot request changed subsequent account authentication');

require_once __DIR__ . '/../examples/Depot/ReadDepotApi.php';
Route4Me::setApiKey('caller-key');
$oldEnvironmentKey = getenv('ROUTE4ME_API_KEY');
putenv('ROUTE4ME_API_KEY');

try {
    foreach (['channel', 'docs', 'routes'] as $index => $command) {
        $arguments = ['ReadDepotApi.php', $command];
        if ($command === 'routes') {
            $arguments[] = 'depot/a b?#';
            putenv('ROUTE4ME_API_KEY=synthetic +/&?');
        }
        $depotCode = 200;
        $depotResponse = '{"synthetic":"private response value"}';
        $depotCalls = 0;
        ob_start();
        $status = \runDepotReaderExample($arguments);
        $output = ob_get_clean();
        checkDepot($status === 0 && $depotCalls === 1, 'Depot CLI did not execute its named operation');
        checkDepot($output === 'Depot ' . $command . ' response received.' . PHP_EOL, 'Depot CLI printed account or response data');
        inspectDepotRequest($operations[$index][2]);
        checkDepot(Route4Me::getApiKey() === 'caller-key', 'Depot CLI changed the caller key');
    }
    putenv('ROUTE4ME_API_KEY');
    $beforeCalls = $depotCalls;
    checkDepot(\runDepotReaderExample(['ReadDepotApi.php', 'routes', 'synthetic']) === 2
        && $depotCalls === $beforeCalls, 'Depot CLI accepted a missing account key');
    $depotCode = 403;
    $depotResponse = '{"error":"synthetic account details"}';
    checkDepot(\runDepotReaderExample(['ReadDepotApi.php', 'channel']) === 1, 'Depot CLI swallowed an API error');
} finally {
    putenv($oldEnvironmentKey === false ? 'ROUTE4ME_API_KEY' : 'ROUTE4ME_API_KEY=' . $oldEnvironmentKey);
    restore_error_handler();
}

echo 'Depot reader checks passed.' . PHP_EOL;
