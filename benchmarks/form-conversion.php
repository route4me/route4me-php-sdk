<?php

namespace Route4Me;

use CURLFile;
use RuntimeException;

function curl_setopt_array($handle, $options)
{
    $GLOBALS['preparedUrl'] = $options[CURLOPT_URL];
    $GLOBALS['preparedHeaders'] = $options[CURLOPT_HTTPHEADER];

    return true;
}

function curl_setopt($handle, $option, $value)
{
    if ($option === CURLOPT_POSTFIELDS) {
        $GLOBALS['preparedFields'] = $value;
    }

    return true;
}

function curl_exec($handle)
{
    return '{}';
}

function curl_getinfo($handle, $option)
{
    return 200;
}

$mode = $argv[1] ?? '';
$stage = $argv[2] ?? '';
$bytes = filter_var($argv[3] ?? null, FILTER_VALIDATE_INT);
if (!in_array($mode, ['verify', 'sample'], true) || !in_array($stage, ['query', 'multipart'], true)
    || !in_array($bytes, [1000, 100000, 10000000], true)
) {
    fwrite(STDERR, 'Choose verify or sample, query or multipart, and 1000, 100000 or 10000000 text bytes.' . PHP_EOL);
    exit(2);
}
$autoload = $argv[4] ?? __DIR__ . '/../vendor/autoload.php';
require $autoload;

Route4Me::setApiKey('offline');
$options = ['baseUrl' => 'https://example.invalid', 'url' => '/fixture'];
Route4Me::makeRequst($options);
$text = str_repeat('x', $bytes);
if ($stage === 'query') {
    $options['query'] = [
        'id' => '000042', 'filters' => ['empty' => '', 'flag' => false, 'limit' => 0],
        'reserved' => 'a &/東京', 'omitted' => null, 'text' => $text,
    ];
} else {
    $file = tmpfile();
    if ($file === false) {
        throw new RuntimeException('Could not prepare synthetic file');
    }
    fwrite($file, 'fixture');
    $filePath = stream_get_meta_data($file)['uri'];
    $attachment = new CURLFile($filePath, 'text/plain', 'sample.txt');
    $options += [
        'method' => 'POST', 'HTTPHEADER' => 'Content-Type: multipart/form-data',
        'body' => ['label' => '01', 'text' => $text, 'document' => $attachment],
    ];
}
$preparedUrl = null;
$preparedFields = null;
$preparedHeaders = [];
if ($mode === 'sample') {
    if (function_exists('memory_reset_peak_usage')) {
        memory_reset_peak_usage();
    }
    $memory = memory_get_usage();
    $start = hrtime(true);
}
$result = Route4Me::makeRequst($options);
$metrics = [];
if ($mode === 'sample') {
    $metrics = ['elapsed_ns' => hrtime(true) - $start, 'memory_before_bytes' => $memory,
        'memory_after_bytes' => memory_get_usage(), 'peak_bytes' => memory_get_peak_usage(),
        'peak_scope' => function_exists('memory_reset_peak_usage') ? 'stage' : 'whole_process'];
}
if ($result !== []) {
    throw new RuntimeException('Synthetic reply changed');
}
if ($stage === 'query') {
    $expected = 'https://example.invalid/fixture?id=000042&filters%5Bempty%5D=&filters%5Bflag%5D=0'
        . '&filters%5Blimit%5D=0&reserved=a+%26%2F%E6%9D%B1%E4%BA%AC&text=' . $text;
    if ($preparedUrl !== $expected || !in_array('Authorization: Bearer offline', $preparedHeaders, true)
        || $preparedFields !== null) {
        throw new RuntimeException('Prepared query bytes changed');
    }
    $metrics['url_bytes'] = strlen($preparedUrl);
} else {
    if ($preparedUrl !== 'https://example.invalid/fixture'
        || !in_array('Authorization: Bearer offline', $preparedHeaders, true)
        || !in_array('Content-Type: multipart/form-data', $preparedHeaders, true)
        || $preparedFields !== $options['body'] || $preparedFields['document']->getFilename() !== $filePath
        || $preparedFields['document']->getMimeType() !== 'text/plain'
        || $preparedFields['document']->getPostFilename() !== 'sample.txt'
    ) {
        throw new RuntimeException('Multipart fields or file metadata changed');
    }
    fclose($file);
}
echo json_encode(['mode' => $mode, 'stage' => $stage, 'text_bytes' => $bytes, 'php' => PHP_VERSION] + $metrics, JSON_THROW_ON_ERROR) . PHP_EOL;
