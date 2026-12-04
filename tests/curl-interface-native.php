<?php

namespace Route4Me;

use ErrorException;
use RuntimeException;
use WeakReference;

require_once __DIR__ . '/../src/Route4Me/CurlHttpClient.php';

// Exercise the installed ext/curl option parser; never execute a native transfer.
function curl_setopt($handle, $option, $value)
{
    $accepted = \curl_setopt($handle, $option, $value);
    if ($option === CURLOPT_INTERFACE) {
        $GLOBALS['interfaceCalls'][] = [$value, $accepted];
    }

    return $accepted;
}

function curl_exec($handle)
{
    ++$GLOBALS['transferCount'];

    return "HTTP/1.1 200 OK\r\nContent-Type: text/plain\r\n\r\noffline response";
}

function curl_getinfo($handle, $option)
{
    return $option === CURLINFO_HTTP_CODE ? 200 : \curl_getinfo($handle, $option);
}

function checkNativeInterface($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function nativeRequest($client, $method, $stream, $ip = null)
{
    switch ($method) {
        case 'sendPostData':
            return $client->sendPostData('https://offline.invalid/native-options', ['field' => 'value'], $ip);
        case 'fetchIntoFile':
            return $client->fetchIntoFile('https://offline.invalid/native-options', $stream, $ip);
        case 'sendMultipartPostData':
            return $client->sendMultipartPostData('https://offline.invalid/native-options', ['field' => 'value'], [], $ip);
        default:
            return $client->fetchUrl('https://offline.invalid/native-options', $ip);
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

$interfaceCalls = [];
$transferCount = 0;
$stream = tmpfile();
checkNativeInterface($stream !== false, 'Could not create the offline stream');
$client = new CurlHttpClient();
$originalHandle = $client->ch;
checkNativeInterface(\curl_setopt($client->ch, CURLOPT_PRIVATE, 'retained-private-option'), 'Could not set private option');
checkNativeInterface(\curl_setopt($client->ch, CURLOPT_COOKIEFILE, ''), 'Could not enable the cookie engine');
checkNativeInterface(\curl_setopt($client->ch, CURLOPT_COOKIELIST, "offline.invalid\tFALSE\t/\tFALSE\t0\tfixture\tretained"), 'Could not set synthetic cookie');
$cookies = \curl_getinfo($client->ch, CURLINFO_COOKIELIST);
checkNativeInterface(count($cookies) === 1, 'Synthetic cookie was not stored');

try {
    foreach (['fetchUrl', 'sendPostData', 'fetchIntoFile', 'sendMultipartPostData'] as $method) {
        $expected = $method === 'fetchIntoFile' ? true : 'offline response';
        if ($interfaceCalls === []) {
            checkNativeInterface(nativeRequest($client, $method, $stream) === $expected, 'Fresh unbound call failed');
            checkNativeInterface($interfaceCalls === [], 'Fresh call set an interface');
        }
        checkNativeInterface(nativeRequest($client, $method, $stream, '192.0.2.10') === $expected, 'Native bind option was rejected');
        $previousCount = $transferCount;
        $previousInfo = \curl_getinfo($client->ch);
        $result = nativeRequest($client, $method, $stream);
        $attempt = $interfaceCalls[count($interfaceCalls) - 1];
        checkNativeInterface($attempt[0] === '', 'Reset was not attempted');
        checkNativeInterface($result === ($attempt[1] ? $expected : false), 'Reset result ignored native acceptance');
        checkNativeInterface($transferCount === $previousCount + ($attempt[1] ? 1 : 0), 'Rejected reset attempted a transfer');
        if (!$attempt[1]) {
            checkNativeInterface(\curl_getinfo($client->ch) === $previousInfo, 'Rejected reset changed request or last-transfer state');
            checkNativeInterface(\curl_errno($client->ch) !== 0, 'Native rejection error was hidden');
        }
        checkNativeInterface($client->ch === $originalHandle, 'Public handle was replaced');
        checkNativeInterface(\curl_getinfo($client->ch, CURLINFO_PRIVATE) === 'retained-private-option', 'Private option was lost');
        checkNativeInterface(\curl_getinfo($client->ch, CURLINFO_COOKIELIST) === $cookies, 'Cookie engine state was lost');
    }

    // Assigning the public handle to null must release it immediately when the
    // caller holds no other reference, for both bound and unbound requests.
    foreach ([null, '192.0.2.20'] as $binding) {
        $lifetimeClient = new CurlHttpClient();
        checkNativeInterface(nativeRequest($lifetimeClient, 'fetchUrl', $stream, $binding) === 'offline response', 'Lifetime setup failed');
        if (PHP_VERSION_ID >= 80000) {
            $weakHandle = WeakReference::create($lifetimeClient->ch);
            $lifetimeClient->ch = null;
            checkNativeInterface($weakHandle->get() === null, 'Client kept the released CurlHandle alive');
        } else {
            $resourceId = (int)$lifetimeClient->ch;
            $lifetimeClient->ch = null;
            $liveResources = get_resources('curl');
            checkNativeInterface(!isset($liveResources[$resourceId]), 'Client kept the released cURL resource alive');
            unset($liveResources);
        }
    }
} finally {
    $client->close();
    fclose($stream);
    restore_error_handler();
}
