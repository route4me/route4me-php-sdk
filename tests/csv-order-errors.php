<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Enum\Endpoint;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Only explicitly expected valid rows may reach this in-process transfer stub.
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
    if ($GLOBALS['expectedRequests'] === []) {
        throw new RuntimeException('An invalid CSV row attempted an order request');
    }
    $expected = array_shift($GLOBALS['expectedRequests']);
    $options = $GLOBALS['requestOptions'];
    $body = json_decode($options[CURLOPT_POSTFIELDS] ?? '', true);
    foreach ($expected as $field => $value) {
        if (!isset($body[$field]) || $body[$field] !== $value) {
            throw new RuntimeException('Unexpected order field: ' . $field);
        }
    }
    if (($options[CURLOPT_URL] ?? null) !== Endpoint::BASE_URL . Endpoint::ORDER_V4
        || ($options[CURLOPT_POST] ?? null) !== 1
        || !in_array('Authorization: Bearer offline-key', $options[CURLOPT_HTTPHEADER] ?? [], true)
    ) {
        throw new RuntimeException('Order request target, method or authorization changed');
    }
    ++$GLOBALS['requestCount'];

    return json_encode(['order_id' => 'offline-' . $GLOBALS['requestCount']]);
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return 200;
}

function importCsv($csv, $mapping, $expectedRequests, &$progress = null)
{
    $handle = tmpfile();
    if ($handle === false) {
        throw new RuntimeException('Could not create the temporary CSV stream');
    }
    fwrite($handle, $csv);
    rewind($handle);
    $GLOBALS['expectedRequests'] = $expectedRequests;
    $GLOBALS['requestCount'] = 0;
    ob_start();

    try {
        $results = (new Order())->addOrdersFromCsvFile($handle, $mapping);
        if ($GLOBALS['expectedRequests'] !== []) {
            throw new RuntimeException('A valid CSV row was not imported');
        }

        return $results;
    } finally {
        $progress = ob_get_clean();
        fclose($handle);
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setApiKey('offline-key');
$mapping = [
    'cached_lat' => 0,
    'cached_lng' => 1,
    'curbside_lat' => 2,
    'curbside_lng' => 3,
    'address_1' => 4,
    'day_scheduled_for_YYMMDD' => 5,
];
$header = "cached_lat,cached_lng,curbside_lat,curbside_lng,address_1,day_scheduled_for_YYMMDD\n";

foreach (['', "\n"] as $emptyCsv) {
    if (importCsv($emptyCsv, $mapping, []) !== ['fail' => ['Empty CSV table'], 'success' => []]) {
        throw new RuntimeException('An empty CSV did not return its failure');
    }
}
if (importCsv($header, $mapping, []) !== ['fail' => [], 'success' => []]) {
    throw new RuntimeException('A header-only CSV did not return empty results');
}

$invalidCsv = $header
    . "not-lat,-73,40,-73,Invalid latitude,261203\n"
    . "40,not-lng,40,-73,Invalid longitude,261203\n"
    . "91,-73,40,-73,Out of range latitude,261203\n"
    . "40,-181,40,-73,Out of range longitude,261203\n"
    . "40,-73,invalid,-73,Invalid curbside latitude,261203\n"
    . "40,-73,40,181,Invalid curbside longitude,261203\n"
    . "40\n";
$expectedFailures = [
    '1 --> Wrong cached_lat',
    '2 --> Wrong cached_lng',
    '3 --> Wrong cached_lat',
    '4 --> Wrong cached_lng',
    '5 --> Wrong curbside_lat',
    '6 --> Wrong curbside_lng',
    '7 --> one of the parameters cached_lat, cached_lng, address_1 is not set',
];
if (importCsv($invalidCsv, $mapping, []) !== ['fail' => $expectedFailures, 'success' => []]) {
    throw new RuntimeException('Invalid coordinates did not return the expected row failures');
}

$mixedCsv = $header
    . "invalid,-73,40,-73,Invalid latitude,261203\n"
    . "40,-73,40,-73,\"Valid, quoted address\",261203\n"
    . "40,invalid,40,-73,Invalid longitude,261203\n"
    . "0,0,0,0,Zero coordinates,261203\n";
$expectedRequests = [
    ['address_1' => 'Valid, quoted address', 'cached_lat' => '40', 'cached_lng' => '-73'],
    ['address_1' => 'Zero coordinates', 'cached_lat' => '0', 'cached_lng' => '0'],
];
$expected = [
    'fail' => ['1 --> Wrong cached_lat', '3 --> Wrong cached_lng'],
    'success' => [
        'The order with order_id = offline-1 added successfuly.',
        'The order with order_id = offline-2 added successfuly.',
    ],
];
if (importCsv($mixedCsv, $mapping, $expectedRequests) !== $expected) {
    throw new RuntimeException('Mixed CSV results or row numbering changed');
}

// The documented importer example does not map the optional curbside columns.
unset($mapping['curbside_lat'], $mapping['curbside_lng']);
$csv = $header . "40,-73,,,No curbside coordinates,261203\n";
$expectedRequests = [['address_1' => 'No curbside coordinates', 'cached_lat' => '40', 'cached_lng' => '-73']];
if (importCsv($csv, $mapping, $expectedRequests) !== [
    'fail' => [],
    'success' => ['The order with order_id = offline-1 added successfuly.'],
]) {
    throw new RuntimeException('Unmapped optional curbside coordinates prevented import');
}

$longAddress = str_repeat('a', 700);
$longCsv = "lng,lat,alias,address,city,state,zip\n-73,40,Depot," . $longAddress . ",Albany,NY,01234\n";
$longMapping = ['cached_lng' => 0, 'cached_lat' => 1, 'address_alias' => 2, 'address_1' => 3,
    'address_city' => 4, 'address_state_id' => 5, 'address_zip' => 6];
$longRequest = ['address_1' => $longAddress, 'address_city' => 'Albany', 'address_state_id' => 'NY', 'address_zip' => '01234'];
if (importCsv($longCsv, $longMapping, [$longRequest]) !== [
    'fail' => [],
    'success' => ['The order with order_id = offline-1 added successfuly.'],
]) {
    throw new RuntimeException('Long CSV line was split or truncated');
}

$minimum = ['address_1' => 0, 'cached_lat' => 1, 'cached_lng' => 2];
$shortCsv = "address,lat,lng,day,alias,city\n\"Third, Ave\",40,-73\n";
$shortRequests = [['address_1' => 'Third, Ave', 'cached_lat' => '40', 'cached_lng' => '-73']];
foreach ([[$minimum, '1 --> , <br>'],
    [$minimum + ['day_scheduled_for_YYMMDD' => 3, 'address_alias' => 4, 'address_city' => 5], '1 --> 3, <br>']] as [$columns, $expectedProgress]) {
    $result = importCsv($shortCsv, $columns, $shortRequests, $progress);
    $body = json_decode($GLOBALS['requestOptions'][CURLOPT_POSTFIELDS], true);
    if ($result !== ['fail' => [], 'success' => ['The order with order_id = offline-1 added successfuly.']]
        || $progress !== $expectedProgress || array_key_exists('day_scheduled_for_YYMMDD', $body) || array_key_exists('address_alias', $body)) {
        throw new RuntimeException('Missing optional CSV columns changed the row, progress or result');
    }
}

restore_error_handler();
