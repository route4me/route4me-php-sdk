<?php

namespace Route4Me\Benchmarks\NativeBulk;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use Route4Me\V5\AddressBook\Address;
use Route4Me\V5\AddressBook\AddressBook;
use Route4Me\V5\AddressBook\ResponseAddress;
use RuntimeException;

require_once __DIR__ . '/../benchmarks/native-bulk-fixture.php';
require_once __DIR__ . '/../benchmarks/native-bulk-offline.php';

spl_autoload_register(static function ($class) {
    $prefix = 'Route4Me\\';
    if (strpos($class, $prefix) === 0) {
        require_once __DIR__ . '/../src/Route4Me/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    }
});

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE);

function check(bool $condition, string $message) : void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function wireRows(array $rows) : array
{
    // JSON preserves the wire values, but can turn integral floats into integers.
    return json_decode(json_encode(array_values($rows), JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
}

$book = new AddressBook();
Route4Me::setApiKey('offline-placeholder');
$mask = fieldMask();

foreach (SIZES as $count) {
    $input = fixture($count);
    $before = fingerprint($input);
    $loop = selectFields($input, $mask, 'loop');
    check($loop === selectFields($input, $mask, 'native'), 'Native field selection changed keys, types or order');
    check(array_keys($loop) === array_keys($input), 'Outer keys changed');
    foreach ($input as $key => $row) {
        check($loop[$key] === Route4Me::generateRequestParameters(array_keys($mask), $row), 'SDK field selection differs');
    }
    $expected = wireRows($loop);
    if ($count > 1) {
        check($expected[0] === $expected[1], 'Fixture must contain duplicate records');
    }

    Transport::reset();
    $scalar = createAddresses($book, $input, 'scalar', 1);
    check(count(Transport::$requests) === $count, 'Scalar request count');
    check(Transport::records() === $expected, 'Scalar request order or values');
    check(array_keys($scalar) === array_keys($input), 'Scalar caller keys');
    $position = 0;
    foreach ($scalar as $response) {
        check($response instanceof ResponseAddress, 'Scalar return type');
        check($response->address_1 === $expected[$position]['address_1'], 'Scalar response order');
        check($response->address_id === (int)$expected[$position]['address_reference_no'] + 1, 'Scalar response ID');
        ++$position;
    }
    $scalarBytes = Transport::$payloadBytes;
    unset($scalar);

    foreach (SIZES as $chunkSize) {
        if ($chunkSize > $count) {
            continue;
        }
        Transport::reset();
        $chunks = createAddresses($book, $input, 'chunked', $chunkSize);
        check(count(Transport::$requests) === intdiv($count + $chunkSize - 1, $chunkSize), 'Chunk request count');
        check(Transport::records() === $expected, 'Chunked request order, duplicates or values');
        $keys = [];
        foreach ($chunks as $chunk) {
            check($chunk['result'] === true, 'Bulk returns one boolean, not scalar address objects');
            foreach ($chunk['keys'] as $key) {
                $keys[] = $key;
            }
        }
        check($keys === array_keys($input), 'Chunk attribution changed caller order or keys');
        check(Transport::$payloadBytes > $scalarBytes, 'Wire bytes include batch envelope and separators');
    }
    check(fingerprint($input) === $before, 'Workload modified caller input');
}

// Numeric-string keys that PHP keeps as strings, sparse integer keys and empty rows.
$edgeRows = [
    '01' => [],
    7 => [
        'eligible_pickup' => false, 'address_pieces' => 0, 'address_alias' => '',
        'schedule_blacklist' => [], 'address_priority' => null, 'ignored' => 1,
    ],
];
$edgeExpected = [
    '01' => [],
    7 => ['address_alias' => '', 'schedule_blacklist' => [], 'address_pieces' => 0, 'eligible_pickup' => false],
];
check(selectFields($edgeRows, $mask, 'loop') === $edgeExpected, 'Loop edge semantics');
check(selectFields($edgeRows, $mask, 'native') === $edgeExpected, 'Native edge semantics');
check(selectFields([], $mask, 'native') === [], 'Empty collection semantics');

// Public Address model construction keeps its validation before either request path.
$modelInput = [
    'address_1' => 'Synthetic model', 'cached_lat' => 0.0, 'cached_lng' => 0.0,
    'address_stop_type' => 'DELIVERY', 'address_reference_no' => '0',
];
$model = new Address($modelInput);
Transport::reset();
$book->addAddress($model);
$modelWire = Transport::records();
check($modelWire === wireRows(selectFields([$modelInput], $mask, 'loop')), 'Array and model payloads differ');
Transport::reset();
check($book->addMultipleAddresses(['model' => $model, 9 => $model]) === true, 'Model bulk result');
check(Transport::records() === [$modelWire[0], $modelWire[0]], 'Model selection or duplication changed');
Transport::reset();

try {
    new Address(['address_1' => 'Incomplete synthetic model']);
    throw new RuntimeException('Expected existing model validation');
} catch (ApiError $error) {
    check(Transport::$requests === [], 'Model validation must not send a request');
}

$input = fixture(10);
$expected = wireRows(selectFields($input, $mask, 'loop'));
foreach (['scalar' => 1, 'chunked' => 3] as $mode => $chunkSize) {
    // Request-level failure only: this does not invent server per-record outcomes.
    Transport::reset(2);

    try {
        createAddresses($book, $input, $mode, $chunkSize);
        throw new RuntimeException('Expected synthetic request failure');
    } catch (ApiError $error) {
        check($error->getCode() === 422 && $error->getMessage() === 'synthetic request failure', 'Error details changed');
        check($error->getSource() === '{"error":"synthetic request failure"}', 'Error source changed');
        check(count(Transport::$requests) === 2, 'Workload must stop without retries after an exception');
        check(Transport::records() === array_slice($expected, 0, 2 * $chunkSize), 'Failed-request input attribution');
    }
}

Transport::reset(null, false);
$chunks = createAddresses($book, $input, 'chunked', 3);
check(count($chunks) === 4 && count($chunks[3]['keys']) === 1, 'Final short chunk');
foreach ($chunks as $chunk) {
    check($chunk['result'] === false, 'Preserve false bulk status without inventing per-record success');
}
check(Transport::records() === $expected, 'False status must not discard submitted records');
check(Route4Me::getApiKey() === 'offline-placeholder' && Route4Me::getBaseUrl() === '', 'Configured state changed');
Transport::reset();
restore_error_handler();
echo 'Native collection and bulk workload checks passed.' . PHP_EOL;
