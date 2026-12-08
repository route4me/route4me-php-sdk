<?php

namespace Route4Me;

use ErrorException;
use RuntimeException;
use WeakReference;

require_once __DIR__ . '/../src/Route4Me/CurlHttpClient.php';

// Exercise the installed ext/curl option parser; never execute a native transfer.
// The lifetime cases also inject reset rejection, regardless of native support.
function curl_setopt($handle, $option, $value)
{
    $accepted = $option === CURLOPT_INTERFACE && $value === '' && $GLOBALS['rejectReset']
        ? false
        : \curl_setopt($handle, $option, $value);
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

function checkNativeOwnership($client, $handle, $stream)
{
    checkNativeInterface($client->ch === $handle, 'Request replaced the caller-owned handle');
    checkNativeInterface(\curl_getinfo($handle, CURLINFO_PRIVATE) === 'lifetime-owner', 'Caller handle is no longer usable');
    checkNativeInterface(is_resource($stream), 'Request closed the caller-owned stream');
    $offset = ftell($stream);
    $marker = 'caller-owned';
    checkNativeInterface(fwrite($stream, $marker) === strlen($marker), 'Caller stream is no longer writable');
    checkNativeInterface(fseek($stream, $offset) === 0, 'Caller stream is no longer seekable');
    checkNativeInterface(fread($stream, strlen($marker)) === $marker, 'Caller stream is no longer readable');
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

$interfaceCalls = [];
$transferCount = 0;
$rejectReset = false;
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

    // File requests retain caller resources after every successful or rejected
    // call. Binding bookkeeping must not extend a handle's lifetime afterward.
    foreach (['unbound', 'bound', 'rejected-reset'] as $mode) {
        $lifetimeClient = new CurlHttpClient();
        $callerHandle = $lifetimeClient->ch;
        $callerStream = tmpfile();
        checkNativeInterface($callerStream !== false, 'Could not create caller-owned stream');
        checkNativeInterface(\curl_setopt($callerHandle, CURLOPT_PRIVATE, 'lifetime-owner'), 'Could not set caller handle option');

        try {
            $binding = $mode === 'unbound' ? null : '192.0.2.20';
            $rejectReset = $mode === 'rejected-reset';
            for ($iteration = 0; $iteration < 3; ++$iteration) {
                $previousCount = $transferCount;
                checkNativeInterface(nativeRequest($lifetimeClient, 'fetchIntoFile', $callerStream, $binding) === true, 'File request failed');
                checkNativeInterface($transferCount === $previousCount + 1, 'File request did not execute once');
                checkNativeOwnership($lifetimeClient, $callerHandle, $callerStream);
                if ($rejectReset) {
                    $previousCount = $transferCount;
                    $previousCalls = count($interfaceCalls);
                    checkNativeInterface(nativeRequest($lifetimeClient, 'fetchIntoFile', $callerStream) === false, 'Rejected reset succeeded');
                    checkNativeInterface($transferCount === $previousCount, 'Rejected file request attempted transfer');
                    checkNativeInterface(count($interfaceCalls) === $previousCalls + 1, 'File request did not attempt reset');
                    checkNativeOwnership($lifetimeClient, $callerHandle, $callerStream);
                }
            }
            if (PHP_VERSION_ID >= 80000) {
                $weakHandle = WeakReference::create($callerHandle);
            } else {
                $resourceId = (int)$callerHandle;
            }
            $lifetimeClient->ch = null;
            checkNativeInterface(\curl_getinfo($callerHandle, CURLINFO_PRIVATE) === 'lifetime-owner', 'Caller reference lost its handle');
            unset($callerHandle);
            if (PHP_VERSION_ID >= 80000) {
                checkNativeInterface($weakHandle->get() === null, 'Client kept the released CurlHandle alive');
            } else {
                $liveResources = get_resources('curl');
                checkNativeInterface(!isset($liveResources[$resourceId]), 'Client kept the released cURL resource alive');
                unset($liveResources);
            }
            checkNativeInterface(is_resource($callerStream) && fwrite($callerStream, 'x') === 1, 'Handle release closed the caller stream');
        } finally {
            $rejectReset = false;
            $lifetimeClient->ch = null;
            unset($callerHandle);
            if (is_resource($callerStream)) {
                fclose($callerStream);
            }
        }
    }
} finally {
    $client->close();
    fclose($stream);
    restore_error_handler();
}
