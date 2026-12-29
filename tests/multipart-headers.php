<?php

namespace Route4Me;

use CURLFile;
use ErrorException;
use RuntimeException;

require_once __DIR__ . '/../src/Route4Me/Enum/Endpoint.php';
require_once __DIR__ . '/../src/Route4Me/Exception/ApiError.php';
require_once __DIR__ . '/../src/Route4Me/Route4Me.php';

// Capture the cURL options and replace the transfer; no HTTP or file data is sent.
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

function curl_exec($handle)
{
    ++$GLOBALS['requestCount'];

    return '{"status":true}';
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

Route4Me::setApiKey('offline-key');
$cases = [
    'multipart at offset zero' => ['multipart/form-data', true],
    'multipart after prefix' => ['Content-Type: multipart/form-data', true],
    'JSON header' => ['Content-Type: application/json', false],
    'array JSON header' => [['Content-Type: application/json'], false],
    'array multipart header' => [['Content-Type: multipart/form-data'], false],
    'empty array header' => [[], false],
    'missing header' => [null, false],
];

foreach (['POST', 'PATCH'] as $method) {
    foreach ($cases as $name => [$header, $multipart]) {
        $body = ['description' => 'An upload & note', 'count' => 0, 'enabled' => false];
        if ($multipart) {
            $body['upload'] = new CURLFile('fixtures/offline-upload.txt', 'text/plain', 'upload.txt');
        }
        if (is_array($header)) {
            $body['addresses'] = [
                ['address' => '123 Example Street', 'lat' => 40.5, 'lng' => -73.5],
            ];
        }
        $options = [
            'baseUrl' => 'https://offline.invalid',
            'url' => '/upload',
            'method' => $method,
            'body' => $body,
            'HTTPHEADERS' => ['X-Test: offline'],
        ];
        $headers = ['User-Agent: Route4Me php-sdk'];
        if ($header !== null) {
            $options['HTTPHEADER'] = $header;
            $headers[] = $header;
        }
        $headers[] = 'X-Test: offline';
        $headers[] = 'Authorization: Bearer offline-key';
        $requestOptions = [];
        $requestCount = 0;
        $result = Route4Me::makeRequst($options);

        if ($result !== ['status' => true] || $requestCount !== 1) {
            throw new RuntimeException('Unexpected response or count for ' . $method . ': ' . $name);
        }
        if (($requestOptions[CURLOPT_URL] ?? null) !== 'https://offline.invalid/upload'
            || ($requestOptions[CURLOPT_HTTPHEADER] ?? null) !== $headers
        ) {
            throw new RuntimeException('URL or headers changed for ' . $method . ': ' . $name);
        }
        $expectedBody = $multipart ? $body : json_encode($body);
        if (($requestOptions[CURLOPT_POSTFIELDS] ?? null) !== $expectedBody) {
            throw new RuntimeException('Unexpected body encoding for ' . $method . ': ' . $name);
        }
        if ($method === 'POST') {
            if (($requestOptions[CURLOPT_POST] ?? null) !== 1 || ($requestOptions[CURLOPT_POSTREDIR] ?? null) !== 7) {
                throw new RuntimeException('POST options changed for ' . $name);
            }
        } elseif (($requestOptions[CURLOPT_CUSTOMREQUEST] ?? null) !== 'PATCH') {
            throw new RuntimeException('PATCH method changed for ' . $name);
        }
        if ($multipart) {
            $file = $requestOptions[CURLOPT_POSTFIELDS]['upload'];
            if ($file !== $body['upload'] || $file->getFilename() !== 'fixtures/offline-upload.txt'
                || $file->getMimeType() !== 'text/plain' || $file->getPostFilename() !== 'upload.txt'
            ) {
                throw new RuntimeException('Multipart file metadata changed for ' . $method . ': ' . $name);
            }
        }
        if ($options['body'] !== $body) {
            throw new RuntimeException('Caller input changed for ' . $method . ': ' . $name);
        }
    }
}

restore_error_handler();
