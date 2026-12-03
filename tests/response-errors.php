<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use RuntimeException;

require_once __DIR__ . '/../src/Route4Me/Enum/Endpoint.php';
require_once __DIR__ . '/../src/Route4Me/Exception/ApiError.php';
require_once __DIR__ . '/../src/Route4Me/Route4Me.php';

// These two cURL functions are resolved in the SDK namespace in this test process.
function curl_exec($handle)
{
    return $GLOBALS['responseBody'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL option');
    }

    return 422;
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE);

$cases = [
    'empty singular error' => ['{"error":""}', '{"error":""}'],
    'multiple errors' => ['{"errors":["first","second"]}', 'first' . PHP_EOL . 'second'],
    'singular error takes precedence' => ['{"error":"primary","errors":["other"]}', 'primary'],
    'empty errors list' => ['{"errors":[]}', '{"errors":[]}'],
    'empty singular error and list' => ['{"error":"","errors":[]}', ''],
    'invalid errors field' => ['{"errors":"bad"}', '{"errors":"bad"}'],
    'structured errors' => ['{"errors":[{"field":"invalid"}]}', '{"errors":[{"field":"invalid"}]}'],
];

foreach ($cases as $name => [$responseBody, $expected]) {
    try {
        Route4Me::makeRequst(['baseUrl' => 'file:///unused']);
    } catch (ApiError $error) {
        if ($error->getMessage() !== $expected || $error->getCode() !== 422 || $error->getSource() !== $responseBody) {
            throw new RuntimeException('Unexpected ApiError for ' . $name, 0, $error);
        }
        continue;
    }

    throw new RuntimeException('Missing ApiError for ' . $name);
}

restore_error_handler();
