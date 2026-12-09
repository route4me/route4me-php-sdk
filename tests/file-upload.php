<?php

namespace Route4Me;

use CURLFile;
use InvalidArgumentException;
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
    return 200;
}

Route4Me::setApiKey('offline');
Route4Me::setBaseUrl('https://example.invalid');
$transfers = 0;
$rows = [['address' => 'A & B'], ['address' => 'C', 'lat' => 0]];
$cases = [
    ['uploadFile', [__FILE__], 'upload.php', ['format' => 'json'], 'file'],
    ['getFilePreview', ['a /+b', 'xml'], 'csv-xls-preview.php', ['strUploadID' => 'a /+b', 'format' => 'xml'], 'get'],
    ['geocodeFile', ['a /+b', __FILE__], 'csv-xls-geocode.php', ['strUploadID' => 'a /+b'], 'file'],
    ['geocodeAddresses', [[1 => $rows[0], 3 => $rows[1]]], 'json-geocode.php', [], 'json'],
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
    } elseif (json_decode($options[CURLOPT_POSTFIELDS], true) !== ['rows' => $rows]
        || !in_array('Content-Type: application/json', $options[CURLOPT_HTTPHEADER], true)
    ) {
        throw new RuntimeException('Incorrect batch geocoding body');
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
