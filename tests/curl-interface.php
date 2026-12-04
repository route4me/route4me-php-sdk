<?php

namespace Route4Me;

use ErrorException;
use RuntimeException;

require_once __DIR__ . '/../src/Route4Me/CurlHttpClient.php';

function handleKey($handle)
{
    return is_object($handle) ? 'object-' . spl_object_id($handle) : 'resource-' . (int)$handle;
}

function checkInterface($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

// Retain options and last-transfer information independently for each handle.
function curl_setopt($handle, $option, $value)
{
    $key = handleKey($handle);
    if ($option === CURLOPT_INTERFACE) {
        $GLOBALS['interfaceCalls'][] = [$key, $value];
        if ($GLOBALS['rejectInterface'] === $value) {
            $GLOBALS['errors'][$key] = CURLE_BAD_FUNCTION_ARGUMENT;

            return false;
        }
    }
    $GLOBALS['errors'][$key] = 0;
    $GLOBALS['handleOptions'][$key][$option] = $value;

    return true;
}

function curl_exec($handle)
{
    $key = handleKey($handle);
    $options = $GLOBALS['handleOptions'][$key];
    checkInterface($handle === $GLOBALS['expectedHandle'], 'The request replaced the public handle');
    checkInterface(($options[CURLOPT_INTERFACE] ?? null) === $GLOBALS['expectedInterface'], 'Wrong interface');
    foreach ($GLOBALS['retainedOptions'] as $option => $value) {
        checkInterface(($options[$option] ?? null) === $value, 'Caller option was lost');
    }
    $GLOBALS['lastUrls'][$key] = $options[CURLOPT_URL];
    ++$GLOBALS['requestCount'];

    return "HTTP/1.1 200 OK\r\nContent-Type: text/plain\r\n\r\noffline response";
}

function curl_getinfo($handle, $option)
{
    if ($option === CURLINFO_EFFECTIVE_URL) {
        return $GLOBALS['lastUrls'][handleKey($handle)] ?? '';
    }
    checkInterface($option === CURLINFO_HTTP_CODE, 'Unexpected cURL info option');

    return 200;
}

function curl_errno($handle)
{
    return $GLOBALS['errors'][handleKey($handle)] ?? 0;
}

function curl_error($handle)
{
    return curl_errno($handle) ? 'Synthetic interface option rejection' : '';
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

    return call_user_func_array([$client, $method], $arguments);
}

function expectTransfer($client, $method, $stream, $ip, $interface)
{
    $GLOBALS['expectedHandle'] = $client->ch;
    $GLOBALS['expectedInterface'] = $interface;
    $previousCount = $GLOBALS['requestCount'];
    $result = performRequest($client, $method, $stream, $ip);
    checkInterface($result === ($method === 'fetchIntoFile' ? true : 'offline response'), 'Wrong result');
    checkInterface($GLOBALS['requestCount'] === $previousCount + 1, 'Wrong transfer count');
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

$handleOptions = [];
$errors = [];
$lastUrls = [];
$interfaceCalls = [];
$rejectInterface = null;
$requestCount = 0;
$retainedOptions = [
    CURLOPT_PRIVATE => 'caller-state',
    CURLOPT_COOKIE => 'fixture=retained',
    CURLOPT_USERPWD => 'synthetic:credentials',
    CURLOPT_USERAGENT => 'caller-agent',
    CURLOPT_PROXY => 'http://proxy.invalid',
    CURLOPT_CONNECTTIMEOUT => 17,
];
$client = new CurlHttpClient();
$originalHandle = $client->ch;
$stream = tmpfile();
checkInterface($stream !== false, 'Could not create the offline stream');
foreach ($retainedOptions as $option => $value) {
    curl_setopt($client->ch, $option, $value);
}
$methods = ['sendPostData', 'fetchUrl', 'fetchIntoFile', 'sendMultipartPostData'];

try {
    // Fresh unbound requests must not set an unsupported empty option at all.
    foreach ($methods as $method) {
        expectTransfer($client, $method, $stream, null, null);
    }
    checkInterface($interfaceCalls === [], 'Fresh unbound request changed the interface');

    foreach ($methods as $method) {
        foreach ([null, '', false] as $unbound) {
            expectTransfer($client, $method, $stream, '192.0.2.10', '192.0.2.10');
            expectTransfer($client, $method, $stream, $unbound, '');
            $previousCalls = count($interfaceCalls);
            expectTransfer($client, $method, $stream, $unbound, '');
            checkInterface(count($interfaceCalls) === $previousCalls, 'Unbound request unnecessarily reset again');
        }
    }
    foreach ($methods as $boundMethod) {
        foreach ($methods as $unboundMethod) {
            expectTransfer($client, $boundMethod, $stream, '192.0.2.20', '192.0.2.20');
            expectTransfer($client, $unboundMethod, $stream, null, '');
        }
    }

    foreach ($methods as $method) {
        expectTransfer($client, $method, $stream, '192.0.2.30', '192.0.2.30');
        $before = $handleOptions[handleKey($client->ch)];
        $previousCount = $requestCount;
        $lastUrl = $client->getEffectiveUrl();
        $rejectInterface = '';
        $client->debug = true;
        ob_start();
        $result = performRequest($client, $method, $stream);
        $debug = ob_get_clean();
        $client->debug = false;
        checkInterface($result === false && $requestCount === $previousCount, 'Rejected reset attempted transfer');
        checkInterface($client->ch === $originalHandle && $handleOptions[handleKey($client->ch)] === $before, 'Rejected reset discarded state');
        checkInterface($client->getEffectiveUrl() === $lastUrl && $client->getHttpResponseCode() === 200, 'Last-transfer state changed');
        checkInterface($debug === "Error Occured in Curl\n" . $client->getErrorMsg(), 'Wrong failure debug output');
        checkInterface(strpos($client->getErrorMsg(), 'Synthetic interface option rejection') !== false, 'Native option error was hidden');
        // A second reset must still be attempted after the first rejection.
        $rejectInterface = null;
        expectTransfer($client, $method, $stream, null, '');
    }

    $rejectInterface = 'rejected-binding';
    $previousCount = $requestCount;
    checkInterface(performRequest($client, 'fetchUrl', $stream, $rejectInterface) === false, 'Rejected binding was accepted');
    checkInterface($requestCount === $previousCount, 'Rejected binding attempted transfer');
    $rejectInterface = null;

    // Swapping A -> B -> A must retain A's SDK binding without changing B's
    // caller-owned interface. Neither handle may be replaced by the client.
    expectTransfer($client, 'fetchUrl', $stream, '192.0.2.35', '192.0.2.35');
    $client->ch = \curl_init();
    $replacementHandle = $client->ch;
    foreach ($retainedOptions as $option => $value) {
        curl_setopt($client->ch, $option, $value);
    }
    curl_setopt($client->ch, CURLOPT_INTERFACE, 'caller-interface');
    $previousCalls = count($interfaceCalls);
    expectTransfer($client, 'fetchUrl', $stream, null, 'caller-interface');
    checkInterface(count($interfaceCalls) === $previousCalls, 'Caller-owned binding was cleared');
    $client->ch = $originalHandle;
    expectTransfer($client, 'fetchUrl', $stream, null, '');
    checkInterface(count($interfaceCalls) === $previousCalls + 1, 'A lost its SDK binding while B was current');
    $client->ch = $replacementHandle;
    expectTransfer($client, 'fetchUrl', $stream, '192.0.2.40', '192.0.2.40');
    expectTransfer($client, 'fetchUrl', $stream, null, '');

    $client->debug = true;
    ob_start();
    expectTransfer($client, 'fetchUrl', $stream, '192.0.2.50', '192.0.2.50');
    $debug = ob_get_clean();
    $client->debug = false;
    checkInterface($debug === "Binding to ip 192.0.2.50\n", 'Explicit binding debug output changed');

    $client->close();
    $client->init();
    $retainedOptions = [];
    $previousCalls = count($interfaceCalls);
    expectTransfer($client, 'fetchUrl', $stream, null, null);
    checkInterface(count($interfaceCalls) === $previousCalls, 'Reinitialized client retained binding state');
} finally {
    $client->close();
    if (PHP_VERSION_ID < 80000) {
        \curl_close($originalHandle);
    }
    fclose($stream);
    restore_error_handler();
}
