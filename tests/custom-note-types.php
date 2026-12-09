<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\V5\Addresses\AddressNote as V5AddressNote;
use Route4Me\V5\Enum\Endpoint;
use Route4Me\V5\Notes\CustomNoteTypes;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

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

// Requests are intercepted in-process; this regression never calls a provider.
function curl_exec($handle)
{
    ++$GLOBALS['requestCount'];

    return $GLOBALS['responseBody'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return $GLOBALS['responseCode'];
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setApiKey('offline-key');
Route4Me::setBaseUrl('https://configured.invalid');
$noteTypes = new CustomNoteTypes();
$responseCode = 200;
$listing = [[
    'note_custom_type_id' => 17,
    'note_custom_type' => 'Delivery',
    'root_owner_member_id' => 1,
    'note_custom_type_values' => ['Delivered', 'Returned'],
]];

foreach ([[], $listing] as $response) {
    $responseBody = json_encode($response);
    $requestCount = 0;
    if ($noteTypes->getAllCustomNoteTypes() !== $response || $requestCount !== 1) {
        throw new RuntimeException('Custom note type listing changed');
    }
    if (($requestOptions[CURLOPT_URL] ?? null) !== Endpoint::CUSTOM_NOTE_TYPE
        || !in_array('Authorization: Bearer offline-key', $requestOptions[CURLOPT_HTTPHEADER], true)
        || isset($requestOptions[CURLOPT_POST])
        || isset($requestOptions[CURLOPT_CUSTOMREQUEST])
        || isset($requestOptions[CURLOPT_POSTFIELDS])
    ) {
        throw new RuntimeException('Incorrect custom note type GET request');
    }
}

$cases = [
    ['type' => 'Delivery "status"', 'values' => ['Pass a package', 'Pickup package', '0']],
    ['type' => 'Text entry', 'values' => []],
];
foreach ($cases as $params) {
    $input = $params + ['unrelated' => 'excluded'];
    $originalInput = $input;
    $responseCode = 201;
    $responseBody = json_encode($params);
    $requestCount = 0;
    if ($noteTypes->createCustomNoteType($input) !== $params || $requestCount !== 1) {
        throw new RuntimeException('Custom note type creation response changed');
    }
    if (($requestOptions[CURLOPT_URL] ?? null) !== Endpoint::CUSTOM_NOTE_TYPE
        || !in_array('Authorization: Bearer offline-key', $requestOptions[CURLOPT_HTTPHEADER], true)
        || ($requestOptions[CURLOPT_POST] ?? null) !== 1
        || ($requestOptions[CURLOPT_POSTFIELDS] ?? null) !== json_encode($params)
        || !in_array('Content-Type: application/json', $requestOptions[CURLOPT_HTTPHEADER], true)
    ) {
        throw new RuntimeException('Incorrect custom note type POST request');
    }
    if ($input !== $originalInput || Route4Me::getBaseUrl() !== 'https://configured.invalid'
        || Route4Me::getApiKey() !== 'offline-key'
    ) {
        throw new RuntimeException('Caller state changed');
    }
}

// Existing note helpers retain their V4 endpoint, including the V5 address class.
$responseCode = 200;
$responseBody = json_encode($listing);
foreach ([new AddressNote(), new V5AddressNote()] as $legacyNotes) {
    $legacyNotes->getAllCustomNoteTypes();
    if ($requestOptions[CURLOPT_URL] !== 'https://configured.invalid/api.v4/note_custom_types.php'
        || !in_array('Authorization: Bearer offline-key', $requestOptions[CURLOPT_HTTPHEADER], true)) {
        throw new RuntimeException('Existing note listing endpoint changed');
    }
}

$responseCode = 403;
$responseBody = '{"error":"Access denied"}';
foreach (['getAllCustomNoteTypes' => [], 'createCustomNoteType' => [$cases[0]]] as $method => $arguments) {
    $errorThrown = false;

    try {
        call_user_func_array([$noteTypes, $method], $arguments);
    } catch (ApiError $error) {
        $errorThrown = true;
        if ($error->getCode() !== 403 || $error->getMessage() !== 'Access denied' || $error->getSource() !== $responseBody) {
            throw new RuntimeException('API error details changed', 0, $error);
        }
    }
    if (!$errorThrown) {
        throw new RuntimeException('API error was suppressed');
    }
}

restore_error_handler();
