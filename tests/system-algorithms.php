<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Enum\Endpoint;
use Route4Me\Exception\ApiError;
use Route4Me\OA\SystemAlgorithms;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

function curl_setopt_array($handle, $options)
{
    $GLOBALS['requestOptions'] = $options;

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $GLOBALS['requestOptions'][$option] = $value;

    return true;
}

// All requests stay in-process; no provider calls are made.
function curl_exec($handle)
{
    ++$GLOBALS['requestCount'];

    return $GLOBALS['responseBody'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return $GLOBALS['responseCode'];
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setApiKey('offline-key');
Route4Me::setBaseUrl('https://configured.invalid');
$algorithms = new SystemAlgorithms();
$responseCode = 200;
$cases = [
    [],
    ['data' => [['algo_id' => 'offline-algorithm', 'algo_name' => 'offline', 'algo_params' => ['precision' => 0.001]]]],
];

foreach ($cases as $response) {
    $responseBody = json_encode($response);
    $requestCount = 0;
    if ($algorithms->getSystemAlgorithms() !== $response || $requestCount !== 1) {
        throw new RuntimeException('Algorithm response envelope changed');
    }
    if (($requestOptions[CURLOPT_URL] ?? null) !== Endpoint::OA_SYSTEM_ALGOS
        || !in_array('Authorization: Bearer offline-key', $requestOptions[CURLOPT_HTTPHEADER], true)
        || isset($requestOptions[CURLOPT_POST])
        || isset($requestOptions[CURLOPT_CUSTOMREQUEST])
        || isset($requestOptions[CURLOPT_POSTFIELDS])
        || !in_array('Accept: application/json', $requestOptions[CURLOPT_HTTPHEADER], true)
    ) {
        throw new RuntimeException('Incorrect system-algorithm request');
    }
    if (Route4Me::getBaseUrl() !== 'https://configured.invalid' || Route4Me::getApiKey() !== 'offline-key') {
        throw new RuntimeException('Caller configuration changed');
    }
}

$responseCode = 403;
$responseBody = '{"error":"Access denied"}';
$errorThrown = false;

try {
    $algorithms->getSystemAlgorithms();
} catch (ApiError $error) {
    $errorThrown = true;
    if ($error->getCode() !== 403 || $error->getMessage() !== 'Access denied' || $error->getSource() !== $responseBody) {
        throw new RuntimeException('API error details changed', 0, $error);
    }
}
if (!$errorThrown) {
    throw new RuntimeException('API error was suppressed');
}

restore_error_handler();
