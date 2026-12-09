<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\Depots;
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

// All transfers remain in this process.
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

function checkDepotRequest($suffix, array $expectedQuery)
{
    $options = end($GLOBALS['requests']);
    $url = parse_url($options[CURLOPT_URL]);
    parse_str($url['query'] ?? '', $query);
    ksort($query);
    ksort($expectedQuery);
    if ($url['scheme'] !== 'https' || $url['host'] !== 'oa.route4me.com'
        || $url['path'] !== '/api/v1/depot/' . $suffix || $query !== $expectedQuery
        || !in_array('Authorization: Bearer offline-key', $options[CURLOPT_HTTPHEADER], true)
        || !in_array('Accept: application/json', $options[CURLOPT_HTTPHEADER], true)
        || isset($options[CURLOPT_POST]) || isset($options[CURLOPT_POSTFIELDS]) || isset($options[CURLOPT_CUSTOMREQUEST])
        || Route4Me::getBaseUrl() !== 'https://configured.invalid' || Route4Me::getApiKey() !== 'offline-key') {
        throw new RuntimeException('Unexpected depot GET request or changed shared configuration');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);
Route4Me::setApiKey('offline-key');
Route4Me::setBaseUrl('https://configured.invalid');
$depots = new Depots();
$requests = [];
$filters = ['algo_id' => 0, 'member_id' => '00042', 'ignored' => 'omitted', 'api_key' => 'unused'];
$cases = [
    ['getDepots', [], '', []],
    ['getDepots', [$filters], '', ['algo_id' => '0', 'member_id' => '00042']],
    ['getDepots', [(object)$filters], '', ['algo_id' => '0', 'member_id' => '00042']],
    ['getDepots', [['algo_id' => null]], '', []],
    ['getDepot', [42], '42', []],
    ['getDepot', ['00042'], '00042', []],
    ['getDepot', ['9007199254740993'], '9007199254740993', []],
    ['getDepot', ['depot +?#%'], 'depot%20%2B%3F%23%25', []],
];
foreach ($cases as [$method, $args, $path, $query]) {
    $originalArgs = serialize($args);
    foreach ([['data' => [['id' => 'fixture-depot']], 'meta' => ['count' => 0, 'enabled' => false]], []] as $fixture) {
        $requests = [];
        $responseCode = 200;
        $responseBody = json_encode($fixture);
        if (call_user_func_array([$depots, $method], $args) !== $fixture || count($requests) !== 1
            || serialize($args) !== $originalArgs) {
            throw new RuntimeException('Depot response, input or request count changed');
        }
        checkDepotRequest($path, $query);
    }
    $requests = [];
    $responseCode = 403;
    $responseBody = '{"error":"Fixture depot request rejected"}';
    $caught = null;

    try {
        call_user_func_array([$depots, $method], $args);
    } catch (ApiError $error) {
        $caught = $error;
    }
    if ($caught === null || $caught->getCode() !== 403 || $caught->getSource() !== $responseBody
        || $caught->getMessage() !== 'Fixture depot request rejected' || count($requests) !== 1) {
        throw new RuntimeException('Depot API error changed');
    }
    checkDepotRequest($path, $query);
}

foreach (['', '.', '..', 'depot/other', null, false, 1.5, [], (object)[]] as $invalidId) {
    $requests = [];
    $caught = null;

    try {
        $depots->getDepot($invalidId);
    } catch (BadParam $error) {
        $caught = $error;
    }
    if ($caught === null || $requests !== []) {
        throw new RuntimeException('Invalid depot identifier was not rejected before transfer');
    }
}
restore_error_handler();
