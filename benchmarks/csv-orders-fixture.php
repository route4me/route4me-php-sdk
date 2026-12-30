<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use RuntimeException;

class CsvOrderHandle
{
    public $options = [];
    public $status = 200;
}

// Every cURL function called by the importer transport is intercepted here.
// No native handle, socket, provider response or environment credential is used.
function curl_init()
{
    if ($GLOBALS['csvOrderCapture']) {
        ++$GLOBALS['csvOrderHandles'];
    }

    return new CsvOrderHandle();
}

function curl_setopt_array($handle, $options)
{
    foreach ($options as $option => $value) {
        $handle->options[$option] = $value;
    }

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $handle->options[$option] = $value;

    return true;
}

function curl_exec($handle)
{
    $index = $GLOBALS['csvOrderNextResponse']++;
    if (!isset($GLOBALS['csvOrderResponses'][$index])) {
        throw new RuntimeException('Unexpected CSV order request');
    }
    if ($GLOBALS['csvOrderCapture']) {
        $GLOBALS['csvOrderRequests'][] = $handle->options;
    }
    if ($index + 1 === $GLOBALS['csvOrderFailAt']) {
        $handle->status = 422;

        return '{"error":"Synthetic order rejection"}';
    }

    return $GLOBALS['csvOrderResponses'][$index];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected CSV transport info option');
    }

    return $handle->status;
}

function curl_error($handle)
{
    return '';
}

function curl_close($handle)
{
}

function csvOrderLine(array $fields)
{
    $quoted = array_map(static function ($value) {
        return '"' . str_replace('"', '""', $value) . '"';
    }, $fields);

    return implode(',', $quoted) . "\n";
}

function csvOrderFixture($count)
{
    $mapping = [
        'cached_lat' => 0,
        'cached_lng' => 1,
        'curbside_lat' => 2,
        'curbside_lng' => 3,
        'address_1' => 4,
        'day_scheduled_for_YYMMDD' => 5,
        'address_alias' => 6,
    ];
    $csv = csvOrderLine(array_keys($mapping));
    $bodies = [];
    $responses = [];
    $results = ['fail' => [], 'success' => []];
    $output = '';
    for ($row = 1; $row <= $count; ++$row) {
        $kind = ($row - 1) % 10;
        $address = 'Synthetic, "quoted" café 東 ' . $row;
        $fields = ['40.25', '-73.5', '0', '0', $address, '261203', sprintf('%06d', $row)];
        $failure = null;
        switch ($kind) {
            case 0:
                $fields[0] = $fields[1] = $fields[2] = $fields[3] = '0';
                break;
            case 1:
                $fields[0] = 'not-a-coordinate';
                $failure = 'Wrong cached_lat';
                break;
            case 2:
                $fields[0] = $fields[2] = '90';
                $fields[1] = $fields[3] = '180';
                break;
            case 3:
                $fields[1] = '-181';
                $failure = 'Wrong cached_lng';
                break;
            case 4:
                $fields[0] = $fields[2] = '-90';
                $fields[1] = $fields[3] = '-180';
                break;
            case 5:
                $fields[2] = '91';
                $failure = 'Wrong curbside_lat';
                break;
            case 7:
                $fields[3] = 'not-a-coordinate';
                $failure = 'Wrong curbside_lng';
                break;
            case 8:
                $fields[4] = "Synthetic line one\nline two, \"quoted\" café 東 " . $row;
                break;
            case 9:
                $fields[4] = '';
                $failure = 'one of the parameters cached_lat, cached_lng, address_1 is not set';
                break;
        }
        $csv .= csvOrderLine($fields);
        if ($failure !== null) {
            $results['fail'][] = $row . ' --> ' . $failure;
            continue;
        }
        // Explicit expected wire fields, including existing string coordinates
        // and default fields; these do not call the SDK's mapping helpers.
        $bodies[] = json_encode([
            'address_1' => $fields[4],
            'cached_lat' => $fields[0],
            'cached_lng' => $fields[1],
            'curbside_lat' => $fields[2],
            'curbside_lng' => $fields[3],
            'address_alias' => $fields[6],
            'day_scheduled_for_YYMMDD' => $fields[5],
            'address_stop_type' => 'DELIVERY',
            'addresses' => [],
        ], JSON_THROW_ON_ERROR);
        $id = 'synthetic-' . count($bodies);
        $responses[] = json_encode(['order_id' => $id], JSON_THROW_ON_ERROR);
        $results['success'][] = 'The order with order_id = ' . $id . ' added successfuly.';
        $output .= $row . ' --> 5, 261203<br>';
    }

    return ['csv' => $csv, 'mapping' => $mapping, 'bodies' => $bodies, 'responses' => $responses,
        'results' => $results, 'output' => $output];
}

function csvOrderCpuUs()
{
    if (!function_exists('getrusage')) {
        return null;
    }
    $usage = getrusage();

    return ($usage['ru_utime.tv_sec'] + $usage['ru_stime.tv_sec']) * 1000000
        + $usage['ru_utime.tv_usec'] + $usage['ru_stime.tv_usec'];
}

function csvOrderRun(array $fixture, $capture, $sample = false, $failAt = 0)
{
    $GLOBALS['csvOrderCapture'] = $capture;
    $GLOBALS['csvOrderHandles'] = 0;
    $GLOBALS['csvOrderRequests'] = [];
    $GLOBALS['csvOrderResponses'] = $fixture['responses'];
    $GLOBALS['csvOrderNextResponse'] = 0;
    $GLOBALS['csvOrderFailAt'] = $failAt;
    $stream = fopen('php://memory', 'w+');
    if ($stream === false || fwrite($stream, $fixture['csv']) !== strlen($fixture['csv'])) {
        throw new RuntimeException('Could not prepare the in-memory CSV stream');
    }
    rewind($stream);
    $importer = new Order();
    $mapping = $fixture['mapping'];
    $metrics = [];
    $result = null;
    $error = null;
    ob_start();

    try {
        if ($sample) {
            if (function_exists('memory_reset_peak_usage')) {
                memory_reset_peak_usage();
            }
            $beforeBytes = memory_get_usage();
            $beforeCpu = csvOrderCpuUs();
            $start = hrtime(true);
        }

        try {
            $result = $importer->addOrdersFromCsvFile($stream, $mapping);
        } catch (ApiError $caught) {
            $error = $caught;
        }
        if ($sample) {
            $elapsed = hrtime(true) - $start;
            $afterCpu = csvOrderCpuUs();
            $metrics = [
                'import_elapsed_ns' => $elapsed,
                'import_cpu_us' => $beforeCpu === null || $afterCpu === null ? null : $afterCpu - $beforeCpu,
                'before_bytes' => $beforeBytes,
                'after_bytes' => memory_get_usage(),
                'peak_bytes' => memory_get_peak_usage(),
                'peak_scope' => function_exists('memory_reset_peak_usage') ? 'import_with_resident_fixture' : 'whole_process',
            ];
        }
        $output = ob_get_contents();
        if (!is_resource($stream) || ($error === null && ftell($stream) !== strlen($fixture['csv']))) {
            throw new RuntimeException('The importer closed its caller stream or did not consume the CSV');
        }
        rewind($stream);
        if (stream_get_contents($stream) !== $fixture['csv'] || $mapping !== $fixture['mapping']) {
            throw new RuntimeException('The importer changed its caller input');
        }

        return ['result' => $result, 'output' => $output, 'error' => $error, 'metrics' => $metrics];
    } finally {
        ob_end_clean();
        if (is_resource($stream)) {
            fclose($stream);
        }
    }
}

function csvOrderCheckRequests(array $fixture, $count)
{
    if (count($GLOBALS['csvOrderRequests']) !== $count || $GLOBALS['csvOrderHandles'] !== $count
        || $GLOBALS['csvOrderNextResponse'] !== $count) {
        throw new RuntimeException('CSV request or fake-handle count changed');
    }
    foreach ($GLOBALS['csvOrderRequests'] as $index => $options) {
        if (($options[CURLOPT_URL] ?? null) !== 'https://api.route4me.com/api.v4/order.php'
            || ($options[CURLOPT_POST] ?? null) !== 1
            || ($options[CURLOPT_POSTFIELDS] ?? null) !== $fixture['bodies'][$index]
            || ($options[CURLOPT_HTTPHEADER] ?? null) !== ['User-Agent: Route4Me php-sdk', 'Authorization: Bearer offline-csv-key']
            || ($options[CURLOPT_SSL_VERIFYHOST] ?? null) !== 2
            || ($options[CURLOPT_SSL_VERIFYPEER] ?? null) !== true) {
            throw new RuntimeException('CSV order request method, fields, types, bytes or order changed');
        }
    }
}
