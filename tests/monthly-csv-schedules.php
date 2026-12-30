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

// Replace all transfers and allow only the valid rows named by each case.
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
    if ($GLOBALS['expectedAddresses'] === []) {
        throw new RuntimeException('An invalid schedule row attempted a request');
    }
    $address = array_shift($GLOBALS['expectedAddresses']);
    $options = $GLOBALS['requestOptions'];
    $body = json_decode($options[CURLOPT_POSTFIELDS] ?? '', true);
    if (($body['address_1'] ?? null) !== $address
        || ($body['cached_lat'] ?? null) !== '40'
        || ($body['cached_lng'] ?? null) !== '-73'
        || ($options[CURLOPT_URL] ?? null) !== Endpoint::BASE_URL . Endpoint::ADDRESS_BOOK_V4
        || !in_array('Authorization: Bearer offline-key', $options[CURLOPT_HTTPHEADER], true)
        || ($options[CURLOPT_POST] ?? null) !== 1
    ) {
        throw new RuntimeException('An invalid row was submitted or location fields changed');
    }
    ++$GLOBALS['requestCount'];

    return json_encode(['address_id' => 'offline-' . $GLOBALS['requestCount']]);
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return 200;
}

function importLocations($rows, $expectedAddresses)
{
    $handle = tmpfile();
    if ($handle === false) {
        throw new RuntimeException('Could not create the temporary CSV stream');
    }
    $columns = array_keys($rows[0]);
    fputcsv($handle, $columns, ',', '"', '\\');
    foreach ($rows as $row) {
        fputcsv($handle, array_values($row), ',', '"', '\\');
    }
    rewind($handle);
    $GLOBALS['expectedAddresses'] = $expectedAddresses;
    $GLOBALS['requestCount'] = 0;

    try {
        $result = (new AddressBookLocation())->addLocationsFromCsvFile($handle, array_flip($columns));
        if ($GLOBALS['expectedAddresses'] !== []) {
            throw new RuntimeException('A valid schedule row was not submitted');
        }

        return $result;
    } finally {
        fclose($handle);
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setApiKey('offline-key');
$base = [
    'cached_lat' => '40',
    'cached_lng' => '-73',
    'address_1' => 'Offline address',
    'schedule_mode' => 'monthly',
    'schedule_enabled' => 'true',
    'schedule_every' => '1',
    'schedule_weekdays' => '1,3,5',
    'monthly_mode' => 'dates',
    'monthly_dates' => '1,15,31',
    'monthly_nth_n' => '2',
    'monthly_nth_what' => '3',
];
$invalidCases = [
    'monthly date zero' => [['monthly_dates' => '0'], 'Wrong monthly dates'],
    'monthly date too large' => [['monthly_dates' => '32'], 'Wrong monthly dates'],
    'monthly mode' => [['monthly_mode' => 'invalid'], 'Wrong monthly mode'],
    'monthly nth occurrence' => [['monthly_mode' => 'nth', 'monthly_nth_n' => '6'], 'Wrong parameter sched_nth_n'],
    'monthly nth target' => [['monthly_mode' => 'nth', 'monthly_nth_what' => '11'], 'Wrong parameter sched_nth_what'],
    'daily interval' => [['schedule_mode' => 'daily', 'schedule_every' => '0'], 'The parameter sched_every is not set'],
    'weekly weekday' => [['schedule_mode' => 'weekly', 'schedule_weekdays' => '8'], 'Wrong weekdays'],
];
foreach ($invalidCases as $name => [$changes, $failure]) {
    $row = array_replace($base, $changes);
    if (importLocations([$row], []) !== ['fail' => ['1 --> ' . $failure], 'success' => []]) {
        throw new RuntimeException('Unexpected validation result for ' . $name);
    }
}

$validCases = [
    'monthly dates' => [],
    'monthly nth' => ['monthly_mode' => 'nth'],
    'daily' => ['schedule_mode' => 'daily'],
    'weekly' => ['schedule_mode' => 'weekly'],
];
$success = 'The schedule location with address_id = offline-1 added successfuly.';
foreach ($validCases as $name => $changes) {
    $row = array_replace($base, $changes, ['address_1' => $name]);
    if (importLocations([$row], [$name]) !== ['fail' => [], 'success' => [$success]]) {
        throw new RuntimeException('Valid schedule row was rejected: ' . $name);
    }
}

$invalid = array_replace($base, ['monthly_dates' => '32', 'address_1' => 'Invalid monthly']);
$valid = array_replace($base, ['address_1' => 'Valid monthly']);
if (importLocations([$invalid, $valid], ['Valid monthly']) !== [
    'fail' => ['1 --> Wrong monthly dates'],
    'success' => [$success],
]) {
    throw new RuntimeException('A rejected monthly row prevented the following valid row');
}

restore_error_handler();
