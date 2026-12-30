<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\V5\Routes\AddonRoutesApi\Route;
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

function checkCustomDataUpdate($routeId, $body)
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected one custom-data update');
    }
    $request = $GLOBALS['requests'][0];
    $url = 'https://wh.route4me.com/modules/api/v5.0/routes/' . rawurlencode($routeId) . '/custom-data';
    if ($request[CURLOPT_URL] !== $url || ($request[CURLOPT_CUSTOMREQUEST] ?? null) !== 'PUT'
        || isset($request[CURLOPT_POST]) || $request[CURLOPT_POSTFIELDS] !== json_encode((object)$body)
        || !in_array('Content-Type: application/json', $request[CURLOPT_HTTPHEADER], true)
        || !in_array('Authorization: Bearer offline-key+abc', $request[CURLOPT_HTTPHEADER], true)
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true
        || Route4Me::getBaseUrl() !== 'https://configured.invalid/custom' || Route4Me::getApiKey() !== 'offline-key+abc') {
        throw new RuntimeException('Incorrect custom-data update or changed caller configuration');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);
Route4Me::setBaseUrl('https://configured.invalid/custom');
Route4Me::setApiKey('offline-key+abc');
$routeId = '0123456789abcdef0123456789ABCDEF';
$dictionary = ['reference' => 'Offline "value" &+', 'empty' => '', '0' => 'zero', 'clear' => null];
$cases = [$dictionary, (object)$dictionary, ['clear' => null], [], (object)[]];
foreach ($cases as $customData) {
    $original = serialize($customData);
    foreach ([['reference' => 'Offline', 'future_field' => null], [], null] as $expected) {
        $responseCode = 200;
        $responseBody = json_encode($expected);
        $requests = [];
        if (Route::updateRouteCustomData($routeId, $customData) !== $expected || serialize($customData) !== $original) {
            throw new RuntimeException('Custom-data update changed response or input');
        }
        checkCustomDataUpdate($routeId, $customData);
    }
    $responseCode = 422;
    $responseBody = '{"error":"Offline invalid custom data"}';
    $requests = [];

    try {
        Route::updateRouteCustomData($routeId, $customData);
        throw new RuntimeException('Custom-data update API error was suppressed');
    } catch (ApiError $error) {
        if ($error->getCode() !== 422 || $error->getMessage() !== 'Offline invalid custom data' || $error->getSource() !== $responseBody) {
            throw new RuntimeException('Custom-data update error details changed', 0, $error);
        }
    }
    checkCustomDataUpdate($routeId, $customData);
}
$responseCode = 200;
$responseBody = '{}';
$requests = [];
Route::updateRouteCustomData('route-with ?#&', $dictionary);
checkCustomDataUpdate('route-with ?#&', $dictionary);
$invalidCases = [['', []], [' ', []], ['.', []], ['..', []], ['route/with', []], [$routeId, null],
    [$routeId, false], [$routeId, 'invalid'], [$routeId, ['nested' => []]], [$routeId, ['number' => 0]], [$routeId, ['flag' => false]]];
foreach ($invalidCases as [$invalidId, $invalidBody]) {
    $requests = [];

    try {
        Route::updateRouteCustomData($invalidId, $invalidBody);
        throw new RuntimeException('Invalid custom-data input was accepted');
    } catch (BadParam $error) {
        if ($requests !== []) {
            throw new RuntimeException('Invalid custom-data input reached transport');
        }
    }
}
$inputFile = tempnam(sys_get_temp_dir(), 'custom-data-offline-');
$previousKey = getenv('R4M_API_KEY');
putenv('R4M_API_KEY=offline-key+abc');

try {
    file_put_contents($inputFile, json_encode((object)$dictionary));
    $responseCode = 200;
    $responseBody = '{}';
    $requests = [];
    ob_start();

    try {
        (static function ($routeId, $inputFile) {
            $argv = ['UpdateRouteCustomData.php', $routeId, $inputFile];
            require __DIR__ . '/../examples/Routes/UpdateRouteCustomData.php';
        })($routeId, $inputFile);
        $output = ob_get_contents();
    } finally {
        ob_end_clean();
    }
    if ($output !== 'Route custom-data replacement completed.' . PHP_EOL) {
        throw new RuntimeException('Custom-data example emitted private data or unexpected output');
    }
    checkCustomDataUpdate($routeId, $dictionary);
} finally {
    unlink($inputFile);
    putenv($previousKey === false ? 'R4M_API_KEY' : 'R4M_API_KEY=' . $previousKey);
}
$requests = [];
Route4Me::makeRequst(['url' => '/legacy']);
if ($requests[0][CURLOPT_URL] !== 'https://configured.invalid/custom/legacy'
    || !in_array('Authorization: Bearer offline-key+abc', $requests[0][CURLOPT_HTTPHEADER], true)
) {
    throw new RuntimeException('Custom-data update changed a subsequent legacy request');
}
restore_error_handler();
