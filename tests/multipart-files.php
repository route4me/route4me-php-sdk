<?php

namespace Route4Me;

use CURLFile;
use ErrorException;
use RuntimeException;

require_once __DIR__ . '/../src/Route4Me/CurlHttpClient.php';

// Intercept options and the transfer so no file data or HTTP request is sent.
function curl_setopt($handle, $option, $value)
{
    $GLOBALS['requestOptions'][$option] = $value;

    return true;
}

function curl_exec($handle)
{
    ++$GLOBALS['requestCount'];

    return "HTTP/1.1 200 OK\r\nContent-Type: text/plain\r\n\r\nupload accepted";
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return 200;
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

$files = [
    'route_file' => 'fixtures/route upload.csv',
    'picture' => 'fixtures/stop.png',
];
$fields = [
    'description' => 'Two files & a description',
    'count' => 0,
    'enabled' => false,
    'empty' => '',
    'literal' => '@not-a-file',
];
$client = new CurlHttpClient();
$requestCount = 0;
$result = $client->sendMultipartPostData('https://offline.invalid/upload', $fields, $files, null, 17);
if ($result !== 'upload accepted' || $requestCount !== 1) {
    throw new RuntimeException('Unexpected multipart response or request count');
}
if (($requestOptions[CURLOPT_URL] ?? null) !== 'https://offline.invalid/upload'
    || ($requestOptions[CURLOPT_POST] ?? null) !== true
    || ($requestOptions[CURLOPT_TIMEOUT] ?? null) !== 17
) {
    throw new RuntimeException('Multipart target, method or timeout changed');
}
$body = $requestOptions[CURLOPT_POSTFIELDS];
foreach ($fields as $key => $value) {
    if (!array_key_exists($key, $body) || $body[$key] !== $value) {
        throw new RuntimeException('Ordinary form field changed: ' . $key);
    }
}
foreach ($files as $key => $path) {
    $expectedPath = strpos(PHP_OS, 'WIN') !== false ? str_replace('/', '\\', $path) : $path;
    if (!($body[$key] instanceof CURLFile) || $body[$key]->getFilename() !== $expectedPath) {
        throw new RuntimeException('File field is not a CURLFile with its original path: ' . $key);
    }
}
if (count($body) !== count($fields) + count($files)) {
    throw new RuntimeException('Unexpected multipart fields');
}
if ($files['route_file'] !== 'fixtures/route upload.csv' || $files['picture'] !== 'fixtures/stop.png') {
    throw new RuntimeException('Caller file paths changed');
}

// File fields retain their existing precedence over a normal field of the same name.
$requestOptions = [];
$result = $client->sendMultipartPostData('https://offline.invalid/upload', ['route_file' => 'text'], ['route_file' => $files['route_file']]);
if ($result !== 'upload accepted' || !($requestOptions[CURLOPT_POSTFIELDS]['route_file'] instanceof CURLFile)) {
    throw new RuntimeException('The file did not replace its same-name form field');
}

// A multipart request without files keeps the original scalar form values.
$requestOptions = [];
$result = $client->sendMultipartPostData('https://offline.invalid/upload', $fields);
if ($result !== 'upload accepted' || $requestOptions[CURLOPT_POSTFIELDS] !== $fields || $requestCount !== 3) {
    throw new RuntimeException('A multipart request without files changed');
}

$result = $client->sendMultipartPostData('https://offline.invalid/upload', 'invalid-fields', $files);
if ($result !== false || $requestCount !== 3) {
    throw new RuntimeException('Invalid form fields should not start a transfer');
}

$client->close();
restore_error_handler();
