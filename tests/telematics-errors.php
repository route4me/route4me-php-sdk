<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\V5\TelematicsPlatform\Errors;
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

// No network connection is opened by this fixture.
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

function checkTelematicsErrorsRequest(array $expectedPagination, $accountKey)
{
    $options = end($GLOBALS['requests']);
    $expectedQuery = array_merge(['api_token' => 'offline token&?#='], $expectedPagination);
    $expectedUrl = 'https://production-api-telematics.route4me.com/api/errors?'
        . http_build_query($expectedQuery, '', '&', PHP_QUERY_RFC3986);
    $authorization = array_filter($options[CURLOPT_HTTPHEADER], static function ($header) {
        return stripos($header, 'authorization:') === 0;
    });
    if (count($GLOBALS['requests']) !== 1 || $options[CURLOPT_URL] !== $expectedUrl
        || isset($options[CURLOPT_POST]) || isset($options[CURLOPT_CUSTOMREQUEST]) || isset($options[CURLOPT_POSTFIELDS])
        || !in_array('Accept: text/html', $options[CURLOPT_HTTPHEADER], true)
        || $authorization !== []
        || Route4Me::getBaseUrl() !== 'https://configured.invalid' || Route4Me::getApiKey() !== $accountKey) {
        throw new RuntimeException('Unexpected telematics GET request or changed shared configuration');
    }
    parse_str(parse_url($options[CURLOPT_URL], PHP_URL_QUERY), $query);
    if (isset($query['api_key']) || ($query['api_token'] ?? null) !== 'offline token&?#=') {
        throw new RuntimeException('Account key leaked into token authentication');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);
Route4Me::setBaseUrl('https://configured.invalid');
$errors = new Errors();
$apiToken = 'offline token&?#=';
$params = ['page' => 0, 'limit' => 20, 'api_key' => 'ignored', 'api_token' => 'ignored', 'unsupported' => 'omitted'];
$cases = [
    [null, []],
    [[], []],
    [$params, ['page' => 0, 'limit' => 20]],
    [(object)$params, ['page' => 0, 'limit' => 20]],
    [['page' => null, 'limit' => 0], ['limit' => 0]],
];
foreach (['unrelated-account-key', 'unrelated account key', null] as $accountKey) {
    Route4Me::setApiKey($accountKey);
    foreach ($cases as [$input, $pagination]) {
        $originalInput = serialize($input);
        foreach ([['current_page' => 1, 'data' => [['error' => 'fixture record', 'is_error' => 0]], 'total' => 1], []] as $fixture) {
            $requests = [];
            $responseCode = 200;
            $responseBody = json_encode($fixture);
            if ($errors->getTelematicsErrors($apiToken, $input) !== $fixture || serialize($input) !== $originalInput) {
                throw new RuntimeException('Telematics response or caller input changed');
            }
            checkTelematicsErrorsRequest($pagination, $accountKey);
        }
    }
}

Route4Me::setApiKey('unrelated-account-key');
foreach ([[403, '{"error":"Fixture request rejected"}', 'Fixture request rejected'], [503, 'Unavailable', 'Unavailable']] as [$code, $body, $message]) {
    $requests = [];
    $responseCode = $code;
    $responseBody = $body;
    $caught = null;

    try {
        $errors->getTelematicsErrors($apiToken);
    } catch (ApiError $error) {
        $caught = $error;
    }
    if ($caught === null || $caught->getCode() !== $code || $caught->getSource() !== $body || $caught->getMessage() !== $message) {
        throw new RuntimeException('Telematics server error changed');
    }
    checkTelematicsErrorsRequest([], 'unrelated-account-key');
}

// Account authentication is still available afterward, without the telematics token or host.
$requests = [];
$responseCode = 200;
$responseBody = '[]';
Route4Me::makeRequst(['url' => '/subsequent', 'method' => 'GET']);
if (count($requests) !== 1 || $requests[0][CURLOPT_URL] !== 'https://configured.invalid/subsequent'
    || !in_array('Authorization: Bearer unrelated-account-key', $requests[0][CURLOPT_HTTPHEADER], true)) {
    throw new RuntimeException('Telematics authentication changed a later account request');
}
restore_error_handler();
