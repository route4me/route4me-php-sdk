<?php

namespace Route4Me;

use ErrorException;
use RuntimeException;

require_once __DIR__ . '/../src/Route4Me/CurlHttpClient.php';

// Retain options across transfers, just as a reused cURL handle does.
function curl_setopt($handle, $option, $value)
{
    $GLOBALS['handleOptions'][$option] = $value;

    return true;
}

function curl_exec($handle)
{
    if ($handle !== $GLOBALS['expectedHandle']) {
        throw new RuntimeException('The test must reuse the original cURL handle');
    }
    if (($GLOBALS['handleOptions'][CURLOPT_INTERFACE] ?? null) !== $GLOBALS['expectedInterface']) {
        throw new RuntimeException('A transfer retained the wrong interface');
    }
    ++$GLOBALS['requestCount'];

    return "HTTP/1.1 200 OK\r\nContent-Type: text/plain\r\n\r\noffline response";
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return 200;
}

function performRequest($client, $method, $stream, $ip = null)
{
    $arguments = ['https://offline.invalid/interface'];
    switch ($method) {
        case 'sendPostData':
            $arguments[] = ['field' => 'value'];
            break;
        case 'fetchIntoFile':
            $arguments[] = $stream;
            break;
        case 'sendMultipartPostData':
            $arguments[] = ['field' => 'value'];
            $arguments[] = [];
            break;
    }
    // Null deliberately omits the argument to exercise the public default.
    if ($ip !== null) {
        $arguments[] = $ip;
    }
    $GLOBALS['expectedInterface'] = $ip ?: '';
    $previousCount = $GLOBALS['requestCount'];
    $result = call_user_func_array([$client, $method], $arguments);
    $expectedResult = $method === 'fetchIntoFile' ? true : 'offline response';
    if ($result !== $expectedResult || $GLOBALS['requestCount'] !== $previousCount + 1) {
        throw new RuntimeException('Unexpected result or request count for ' . $method);
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

$handleOptions = [];
$requestCount = 0;
$client = new CurlHttpClient();
$expectedHandle = $client->ch;
$stream = tmpfile();
if ($stream === false) {
    throw new RuntimeException('Could not create the offline output stream');
}
$methods = ['sendPostData', 'fetchUrl', 'fetchIntoFile', 'sendMultipartPostData'];

try {
    // Every method clears a previous binding for its default or explicit empty IP.
    foreach ($methods as $method) {
        foreach ([null, '', false] as $unbound) {
            performRequest($client, $method, $stream, '192.0.2.10');
            performRequest($client, $method, $stream, $unbound);
        }
    }

    // Check every cross-method transition without clearing captured handle state.
    foreach ($methods as $boundMethod) {
        foreach ($methods as $unboundMethod) {
            performRequest($client, $boundMethod, $stream, '192.0.2.20');
            performRequest($client, $unboundMethod, $stream);
        }
    }
} finally {
    $client->close();
    fclose($stream);
    restore_error_handler();
}
