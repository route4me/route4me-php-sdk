<?php

namespace Route4Me;

use CURLFile;
use InvalidArgumentException;
use Route4Me\Exception\ApiError;
use RuntimeException;

require_once __DIR__ . '/../src/Route4Me/Enum/Endpoint.php';
require_once __DIR__ . '/../src/Route4Me/Exception/ApiError.php';
require_once __DIR__ . '/../src/Route4Me/Route4Me.php';
require_once __DIR__ . '/../src/Route4Me/FileUpload.php';

function curl_setopt_array($handle, $options)
{
    $GLOBALS['options'] = $options;

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $GLOBALS['options'][$option] = $value;

    return true;
}

function curl_exec($handle)
{
    ++$GLOBALS['transfers'];

    return $GLOBALS['response'] ?? '{"status":true,"count":0}';
}

function curl_getinfo($handle, $option)
{
    return $GLOBALS['status'] ?? 200;
}

function curl_error($handle)
{
    return '';
}

Route4Me::setApiKey('offline');
Route4Me::setBaseUrl('https://example.invalid');
$transfers = 0;
$rows = [['address' => 'A & B'], ['address' => 'C', 'lat' => 0]];
$mapping = [
    'arrValidCSVColumns' => ['address' => ['valid_headers' => ['Street']]],
    'arrIgnoreCSVColumns' => ['Café & notes'],
    'extra' => (object)['zero' => 0, 'enabled' => false, 'value' => null],
];
$cases = [
    ['uploadFile', [__FILE__], 'upload.php', ['format' => 'json'], 'file'],
    ['getFilePreview', ['a /+b', 'xml'], 'csv-xls-preview.php', ['strUploadID' => 'a /+b', 'format' => 'xml'], 'get'],
    ['geocodeFile', ['a /+b', __FILE__], 'csv-xls-geocode.php', ['strUploadID' => 'a /+b'], 'file'],
    ['geocodeAddresses', [[1 => $rows[0], 3 => $rows[1]]], 'json-geocode.php', [], 'json'],
    ['geocodeUploadedFile', ['a /+b', $mapping], 'csv-xls-geocode.php', ['strUploadID' => 'a /+b'], 'mapping'],
    ['geocodeUploadedFile', ['upload-empty', []], 'csv-xls-geocode.php', ['strUploadID' => 'upload-empty'], 'empty-mapping'],
];
foreach ($cases as [$method, $args, $path, $query, $type]) {
    $before = $transfers;
    $result = FileUpload::$method(...$args);
    $expectedUrl = 'https://example.invalid/actions/upload/' . $path . ($query === [] ? '' : '?' . http_build_query($query));
    if ($result !== ['status' => true, 'count' => 0] || $transfers !== $before + 1 || $options[CURLOPT_URL] !== $expectedUrl
        || !in_array('Authorization: Bearer offline', $options[CURLOPT_HTTPHEADER], true)) {
        throw new RuntimeException('Incorrect request or result for ' . $method);
    }
    if ($type === 'get') {
        if (isset($options[CURLOPT_POST]) || isset($options[CURLOPT_POSTFIELDS])) {
            throw new RuntimeException('Preview must use GET without a body');
        }
    } elseif (empty($options[CURLOPT_POST])) {
        throw new RuntimeException('Expected POST for ' . $method);
    } elseif ($type === 'file') {
        $file = $options[CURLOPT_POSTFIELDS]['strFilename'] ?? null;
        if (!($file instanceof CURLFile) || $file->getFilename() !== __FILE__) {
            throw new RuntimeException('Multipart file is missing from ' . $method);
        }
    } else {
        $expectedBody = $type === 'json' ? json_encode(['rows' => $rows])
            : ($type === 'mapping' ? json_encode((object)$mapping) : '{}');
        if ($options[CURLOPT_POSTFIELDS] !== $expectedBody
            || !in_array('Content-Type: application/json', $options[CURLOPT_HTTPHEADER], true)) {
            throw new RuntimeException('Incorrect JSON geocoding body');
        }
    }
}

foreach ([__DIR__, __FILE__ . '.missing'] as $invalidPath) {
    try {
        FileUpload::uploadFile($invalidPath);
    } catch (InvalidArgumentException $error) {
        if ($transfers === count($cases)) {
            continue;
        }
    }
    throw new RuntimeException('Invalid upload file started a request');
}

// Mapping requests retain decoded responses, source error bytes and caller state.
foreach (['', ' ', "\t\n"] as $invalidUploadId) {
    $before = $transfers;

    try {
        FileUpload::geocodeUploadedFile($invalidUploadId, $mapping);
        throw new RuntimeException('Empty upload ID was accepted');
    } catch (InvalidArgumentException $error) {
        if ($transfers !== $before) {
            throw new RuntimeException('Empty upload ID reached transport');
        }
    }
}
$originalMapping = $mapping;
foreach (['{"result":{"processed":0,"complete":false,"details":null}}', '[]', 'null'] as $response) {
    if (FileUpload::geocodeUploadedFile('upload-id', $mapping) !== json_decode($response, true)
        || $mapping !== $originalMapping || Route4Me::getBaseUrl() !== 'https://example.invalid'
        || Route4Me::getApiKey() !== 'offline') {
        throw new RuntimeException('Uploaded-file result or caller state changed');
    }
}
foreach ([
    [406, '{"messages":{"mapping":["Invalid columns"]}}', 'mapping: Invalid columns'],
    [404, '{"error":"Upload not found"}', 'Upload not found'],
    [200, '{"errors":["Mapping rejected"]}', 'Mapping rejected'],
] as [$status, $response, $message]) {
    $before = $transfers;

    try {
        FileUpload::geocodeUploadedFile('upload-id', $mapping);
        throw new RuntimeException('Uploaded-file API error was suppressed');
    } catch (ApiError $error) {
        if ($transfers !== $before + 1 || $error->getCode() !== $status
            || $error->getMessage() !== $message || $error->getSource() !== $response) {
            throw new RuntimeException('Uploaded-file API error details changed', 0, $error);
        }
    }
}
$status = 200;

// Run the public bulk-file example using a synthetic address file and receipt.
$batch = tmpfile();
fwrite($batch, '[{"address":"First","custom_data":{}},{"address":"Second","lat":0}]');
fflush($batch);
$argv = ['files.php', 'geocode-addresses', stream_get_meta_data($batch)['uri']];
$argc = count($argv);
$response = '{"status":true,"temporary_addresses_storage_id":"storage-example","address_count":2}';
putenv('ROUTE4ME_API_KEY=offline');
$before = $transfers;
ob_start();
require __DIR__ . '/../examples/FileUpload/files.php';
$output = ob_get_clean();
fclose($batch);
if ($transfers !== $before + 1 || empty($options[CURLOPT_POST])
    || $options[CURLOPT_URL] !== 'https://example.invalid/actions/upload/json-geocode.php'
    || !in_array('Authorization: Bearer offline', $options[CURLOPT_HTTPHEADER], true)
    || $options[CURLOPT_POSTFIELDS] !== '{"rows":[{"address":"First","custom_data":{}},{"address":"Second","lat":0}]}'
    || strpos($output, '[temporary_addresses_storage_id] => storage-example') === false
    || strpos($output, '[address_count] => 2') === false
) {
    throw new RuntimeException('Incorrect bulk address file request or receipt');
}

// The actual mapping CLI reads an object, including nested empty objects.
$mappingFile = tmpfile();
$mappingJson = '{"arrValidCSVColumns":{"address":{"valid_headers":["Street"]}},"arrIgnoreCSVColumns":[],"options":{},"enabled":false,"offset":0,"value":null}';
fwrite($mappingFile, $mappingJson);
fflush($mappingFile);
$argv = ['files.php', 'geocode-uploaded', 'a /+b', stream_get_meta_data($mappingFile)['uri']];
$argc = count($argv);
$response = '{"status":true,"processed":0}';
$before = $transfers;
ob_start();
require __DIR__ . '/../examples/FileUpload/files.php';
$output = ob_get_clean();
fclose($mappingFile);
if ($transfers !== $before + 1 || empty($options[CURLOPT_POST])
    || $options[CURLOPT_URL] !== 'https://example.invalid/actions/upload/csv-xls-geocode.php?strUploadID=a+%2F%2Bb'
    || $options[CURLOPT_POSTFIELDS] !== $mappingJson
    || $options[CURLOPT_HTTPHEADER] !== ['User-Agent: Route4Me php-sdk', 'Content-Type: application/json', 'Authorization: Bearer offline']
    || $output !== 'Uploaded-file geocoding response received.' . PHP_EOL
    || $result !== ['status' => true, 'processed' => 0]
    || Route4Me::getBaseUrl() !== 'https://example.invalid' || Route4Me::getApiKey() !== 'offline') {
    throw new RuntimeException('Incorrect uploaded-file mapping example request or response');
}
