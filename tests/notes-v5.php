<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\V5\Addresses\AddressNote as V5AddressNote;
use Route4Me\V5\Notes\Notes;
use RuntimeException;

require_once __DIR__ . '/../vendor/autoload.php';

// No real cURL handle or network connection is created by this fixture.
function curl_init()
{
    return (object)['options' => []];
}

function curl_setopt_array($handle, $options)
{
    $handle->options = $options;

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $handle->options[$option] = $value;

    return true;
}

function curl_exec($handle)
{
    $GLOBALS['requests'][] = $handle->options;

    return $GLOBALS['responseBody'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return $GLOBALS['responseCode'];
}

function curl_error($handle)
{
    return '';
}

function curl_close($handle)
{
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setApiKey('offline-key');
Route4Me::setBaseUrl('https://configured.invalid');
$notes = new Notes();
$create = [
    'route_id' => 'route-fixture', 'strNoteContents' => 'Delivered "package" & checked',
    'address_id' => 42, 'destination_uuid' => 'destination-fixture', 'strUpdateType' => 'dropoff',
    'dev_lat' => 0, 'dev_lng' => -1.25, 'remote_speed' => 0, 'remote_altitude' => 0,
    'device_type' => 'web', 'custom_note_type' => [3, 7],
    'utc_time' => 0, 'workflow_id' => 12, 'workflow_action_id' => 18, 'upload_type' => 'text',
];
$update = [
    'strNoteContents' => 'Delivery confirmed', 'strUpdateType' => 'dropoff',
    'device_type' => 'web', 'custom_note_type' => [], 'workflow_id' => 12, 'workflow_action_id' => 18,
];
$bulkItem = $create;
unset($bulkItem['upload_type']);
$bulkItem['upload_id'] = 'upload-fixture';
$bulk = ['notes' => [$bulkItem, ['route_id' => 'another-route', 'strNoteContents' => '0']], 'device_type' => 'web'];
$bulkInput = $bulk;
$bulkInput['notes'][0]['unrelated'] = 'excluded';
$type = ['note_custom_type' => 'Delivery', 'note_custom_type_values' => ['Complete', '0'], 'note_custom_field_type' => 1];
$cases = [
    ['createNote', [$create + ['unrelated' => 'excluded', 'api_key' => 'excluded']], '', 'POST', $create, []],
    ['createNote', [['route_id' => 'route', 'strNoteContents' => '0']], '', 'POST', ['route_id' => 'route', 'strNoteContents' => '0'], []],
    ['bulkCreateNotes', [$bulkInput + ['unrelated' => 'excluded']], '/bulk-create', 'POST', $bulk, []],
    ['bulkCreateNotes', [['notes' => []]], '/bulk-create', 'POST', ['notes' => []], []],
    ['getNote', [42], '/42', 'GET', null, []],
    ['getNote', ['note/ ?#%'], '/note%2F%20%3F%23%25', 'GET', null, []],
    ['updateNote', ['note/ ?#%', $update + ['route_id' => 'excluded']], '/note%2F%20%3F%23%25', 'POST', $update, []],
    ['updateNote', [42, ['strNoteContents' => '0']], '/42', 'POST', ['strNoteContents' => '0'], []],
    ['deleteNote', ['note/ ?#%'], '/note%2F%20%3F%23%25', 'DELETE', [], []],
    ['getNotesByRoute', ['route/ ?#%', ['page' => 2, 'per_page' => 25, 'unrelated' => 'excluded']], '/route/route%2F%20%3F%23%25', 'GET', null, ['page' => '2', 'per_page' => '25']],
    ['getNotesByRoute', ['route-fixture'], '/route/route-fixture', 'GET', null, []],
    ['getNotesByDestination', [42, ['page' => 3, 'per_page' => 10, 'route_id' => 'excluded']], '/destination/42', 'GET', null, ['page' => '3', 'per_page' => '10']],
    ['getNotesByDestination', ['destination/ ?#%'], '/destination/destination%2F%20%3F%23%25', 'GET', null, []],
    ['getNoteCustomTypes', [], '/custom-types', 'GET', null, []],
    ['createNoteCustomType', [$type + ['type' => 'excluded', 'values' => ['excluded']]], '/custom-types', 'POST', $type, []],
];

foreach ($cases as [$method, $arguments, $path, $verb, $body, $query]) {
    $originalArguments = $arguments;
    foreach ([['data' => ['note_id' => 42], 'meta' => ['total' => 1]], [], null] as $response) {
        $requests = [];
        $responseCode = 200;
        $responseBody = json_encode($response);
        $actual = call_user_func_array([$notes, $method], $arguments);
        if ($actual !== $response || count($requests) !== 1) {
            throw new RuntimeException('Notes response was changed by ' . $method);
        }
        $options = $requests[0];
        $url = parse_url($options[CURLOPT_URL]);
        parse_str($url['query'] ?? '', $actualQuery);
        $expectedQuery = $query;
        ksort($actualQuery);
        ksort($expectedQuery);
        $actualVerb = $options[CURLOPT_CUSTOMREQUEST] ?? (!empty($options[CURLOPT_POST]) ? 'POST' : 'GET');
        if ($url['scheme'] !== 'https' || $url['host'] !== 'wh.route4me.com'
            || $url['path'] !== '/modules/api/v5.0/notes' . $path || $actualQuery !== $expectedQuery
            || !in_array('Authorization: Bearer offline-key', $options[CURLOPT_HTTPHEADER], true)
            || $actualVerb !== $verb || ($options[CURLOPT_POSTFIELDS] ?? null) !== ($body === null ? null : json_encode((object)$body))) {
            throw new RuntimeException('Incorrect Notes request for ' . $method);
        }
        if ($body !== null && !in_array('Content-Type: application/json', $options[CURLOPT_HTTPHEADER], true)) {
            throw new RuntimeException('Notes body did not use JSON');
        }
        if ($arguments !== $originalArguments || Route4Me::getApiKey() !== 'offline-key'
            || Route4Me::getBaseUrl() !== 'https://configured.invalid') {
            throw new RuntimeException('Notes request changed caller state');
        }
    }

    foreach ([[403, ['error' => 'Access denied'], 'Access denied'], [200, ['errors' => ['Invalid note']], 'Invalid note']] as [$status, $errorBody, $message]) {
        $requests = [];
        $responseCode = $status;
        $responseBody = json_encode($errorBody);
        $thrown = false;

        try {
            call_user_func_array([$notes, $method], $arguments);
        } catch (ApiError $error) {
            $thrown = true;
            if ($error->getCode() !== $status || $error->getMessage() !== $message || $error->getSource() !== $responseBody) {
                throw new RuntimeException('Notes API error details changed', 0, $error);
            }
        }
        if (!$thrown || count($requests) !== 1) {
            throw new RuntimeException('Notes API error was suppressed');
        }
    }
}

foreach (['getNote', 'updateNote', 'deleteNote', 'getNotesByRoute', 'getNotesByDestination'] as $method) {
    foreach ([null, '', ' ', [], (object)[], false, '.', '..'] as $invalid) {
        $requests = [];
        $arguments = $method === 'updateNote' ? [$invalid, $update] : [$invalid];
        $thrown = false;

        try {
            call_user_func_array([$notes, $method], $arguments);
        } catch (BadParam $error) {
            $thrown = true;
        }
        if (!$thrown || $requests !== []) {
            throw new RuntimeException('Invalid identifier reached the transport');
        }
    }
}

foreach ([[], ['strNoteContents' => null]] as $incomplete) {
    $requests = [];

    try {
        $notes->updateNote(42, $incomplete);
        throw new RuntimeException('Update without note contents was accepted');
    } catch (BadParam $error) {
        if ($requests !== []) {
            throw new RuntimeException('Update without note contents reached the transport');
        }
    }
}

foreach (['not-an-array', [false]] as $invalidNotes) {
    $requests = [];
    $thrown = false;

    try {
        $notes->bulkCreateNotes(['notes' => $invalidNotes]);
    } catch (BadParam $error) {
        $thrown = true;
    }
    if (!$thrown || $requests !== []) {
        throw new RuntimeException('Invalid bulk note fields reached the transport');
    }
}

$requests = [];
$responseCode = 201;
$responseBody = '{"data":{"note_id":42}}';
if ($notes->createNote($create) !== ['data' => ['note_id' => 42]] || count($requests) !== 1) {
    throw new RuntimeException('Created note response changed');
}
$requests = [];
$responseCode = 202;
$responseBody = '{"status":true,"async":true}';
if ($notes->bulkCreateNotes($bulk) !== ['status' => true, 'async' => true] || count($requests) !== 1) {
    throw new RuntimeException('Asynchronous bulk creation result changed');
}
$requests = [];
$responseCode = 204;
$responseBody = '';
if ($notes->deleteNote(42) !== true || count($requests) !== 1) {
    throw new RuntimeException('No-content deletion result changed');
}

// Existing helpers, including the old V5 address class, keep their V4 contract.
$responseCode = 200;
$responseBody = '{}';
foreach ([AddressNote::class, V5AddressNote::class] as $legacyClass) {
    $requests = [];
    $legacyClass::GetAddressesNotes(['route_id' => 'route', 'route_destination_id' => 42]);
    if (strpos($requests[0][CURLOPT_URL], 'https://configured.invalid/api.v4/address.php?') !== 0) {
        throw new RuntimeException('Legacy note helper endpoint changed');
    }
}

restore_error_handler();
