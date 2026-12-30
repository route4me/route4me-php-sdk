<?php

namespace Route4Me;

use CURLFile;
use ErrorException;
use RuntimeException;

require_once __DIR__ . '/../src/Route4Me/CurlHttpClient.php';

// Intercept options and the transfer so no file data or HTTP request is sent.
function curl_setopt($handle, $option, $value)
{
    if ($option === CURLOPT_POSTFIELDS) {
        ++$GLOBALS['postFieldsAttempts'];
        if ($GLOBALS['rejectPostFields']) {
            return false;
        }
    }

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
$postFieldsAttempts = 0;
$rejectPostFields = false;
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

// Empty optional file paths are omitted before constructing CURLFile objects.
// A skipped file must not replace an ordinary field with the same name.
$optionalFiles = ['blank_upload' => '', 'null_upload' => null, 'description' => '', 'count' => null];
foreach ([false, true] as $withFile) {
    $submittedFiles = $optionalFiles;
    if ($withFile) {
        $submittedFiles['picture'] = $files['picture'];
    }
    $originalFiles = $submittedFiles;
    $before = $requestCount;
    $result = $client->sendMultipartPostData('https://offline.invalid/upload', $fields, $submittedFiles);
    $body = $requestOptions[CURLOPT_POSTFIELDS];
    if ($result !== 'upload accepted' || $requestCount !== $before + 1 || $submittedFiles !== $originalFiles) {
        throw new RuntimeException('Optional file paths changed the caller or request result');
    }
    if ($withFile) {
        $expectedPath = strpos(PHP_OS, 'WIN') !== false ? str_replace('/', '\\', $files['picture']) : $files['picture'];
        if (!($body['picture'] instanceof CURLFile) || $body['picture']->getFilename() !== $expectedPath) {
            throw new RuntimeException('A valid file beside empty paths was lost');
        }
        unset($body['picture']);
    }
    if ($body !== $fields) {
        throw new RuntimeException('Empty file paths changed the ordinary form fields');
    }
}

$client->close();

// A rejected native option must not send an empty request or a reused string body.
foreach ([false, true] as $withPreviousPost) {
    $requestOptions = [];
    $client = new CurlHttpClient();
    if ($withPreviousPost) {
        $result = $client->sendPostData('https://offline.invalid/previous', 'previous=body');
        if ($result !== 'upload accepted' || $requestOptions[CURLOPT_POSTFIELDS] !== 'previous=body') {
            throw new RuntimeException('Previous ordinary POST was not retained');
        }
    }
    $previousOptions = $requestOptions;
    $before = $requestCount;
    $beforeAttempts = $postFieldsAttempts;
    $rejectPostFields = true;
    $result = $client->sendMultipartPostData('https://offline.invalid/rejected', $fields, $files);
    $rejectPostFields = false;
    if ($result !== false || $requestCount !== $before || $postFieldsAttempts !== $beforeAttempts + 1) {
        throw new RuntimeException('Rejected multipart setup must stop before any transfer');
    }
    if (($requestOptions[CURLOPT_POSTFIELDS] ?? null) !== ($previousOptions[CURLOPT_POSTFIELDS] ?? null)) {
        throw new RuntimeException('The option rejection double did not retain the previous body');
    }

    // The same client can still make a successful request after setup is rejected.
    $result = $client->sendMultipartPostData('https://offline.invalid/recovery', ['recovery' => 'ready']);
    if ($result !== 'upload accepted' || $requestCount !== $before + 1
        || $requestOptions[CURLOPT_POSTFIELDS] !== ['recovery' => 'ready']) {
        throw new RuntimeException('A rejected multipart setup broke the next request');
    }
    $client->close();
}

restore_error_handler();
