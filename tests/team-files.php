<?php

namespace Route4Me;

use CURLFile;
use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\V5\TeamManagement\AccountSettings;
use Route4Me\V5\TeamManagement\Files;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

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

function checkTeamUpload($inputFile, $tags)
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected exactly one team upload');
    }
    $request = $GLOBALS['requests'][0];
    $body = $request[CURLOPT_POSTFIELDS];
    $fields = $tags === null ? ['upload_file'] : ['upload_file', 'tags'];
    if ($request[CURLOPT_URL] !== 'https://wh.route4me.com/modules/api/v5.0/files'
        || !in_array('Authorization: Bearer offline-key+abc', $request[CURLOPT_HTTPHEADER], true)
        || ($request[CURLOPT_POST] ?? null) !== 1 || ($request[CURLOPT_POSTREDIR] ?? null) !== 7
        || isset($request[CURLOPT_CUSTOMREQUEST]) || !is_array($body)
        || array_keys($body) !== $fields || !$body['upload_file'] instanceof CURLFile
        || $body['upload_file']->getFilename() !== realpath($inputFile) || ($body['tags'] ?? null) !== $tags
        || !in_array('Content-Type: multipart/form-data', $request[CURLOPT_HTTPHEADER], true)
        || !in_array('Accept: application/json', $request[CURLOPT_HTTPHEADER], true)
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true
        || $request[CURLOPT_FOLLOWLOCATION] !== true
    ) {
        throw new RuntimeException('Team upload method, fields, file or transport settings changed');
    }
    if (Route4Me::getBaseUrl() !== 'https://configured.invalid/custom' || Route4Me::getApiKey() !== 'offline-key+abc') {
        throw new RuntimeException('Team upload changed caller configuration');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);
Route4Me::setBaseUrl('https://configured.invalid/custom');
Route4Me::setApiKey('offline-key+abc');
$settings = new AccountSettings();
foreach (['circle', 'rect'] as $type) {
    $requests = [];
    $responseCode = 200;
    $confirmed = ['geofence_polygon_type' => $type, 'geofence_polygon_size' => '30',
        'geofence_time_on_site' => 0, 'geofence_checkin_speed' => '4', 'extra' => 'retained'];
    $responseBody = json_encode($confirmed);
    $reply = $settings->updateGeofence($type, 30, 0, 4);
    $request = $requests[0];
    if (count($requests) !== 1 || $reply !== $confirmed
        || $request[CURLOPT_URL] !== 'https://wh.route4me.com/modules/api/v5.0/account/settings/data'
        || $request[CURLOPT_CUSTOMREQUEST] !== 'PUT' || isset($request[CURLOPT_POST])
        || !in_array('Content-Type: application/json', $request[CURLOPT_HTTPHEADER], true)
        || !in_array('Authorization: Bearer offline-key+abc', $request[CURLOPT_HTTPHEADER], true)
        || json_decode($request[CURLOPT_POSTFIELDS], true) !== [
            'geofence_polygon_type' => $type,
            'geofence_polygon_size' => 30,
            'geofence_time_on_site' => 0,
            'geofence_checkin_speed' => 4,
        ] || Route4Me::getBaseUrl() !== 'https://configured.invalid/custom'
        || Route4Me::getApiKey() !== 'offline-key+abc') {
        throw new RuntimeException('Unexpected geofence settings request or reply');
    }
}
$requests = [];
foreach ([['square', 30, 1, 4], ['circle', NAN, 1, 4], ['rect', 30, false, 4],
    ['circle', 30.5, 0, 4], ['rect', 30, 1.5, 0], ['circle', 30, 0, 3.5],
    ['circle', -1, 1, 4], ['rect', 0, -1, 4], ['circle', 0, 0, -1],
    ['rect', 30, 1, null], ['circle', 30, 1, INF]] as $invalid) {
    try {
        $settings->updateGeofence(...$invalid);
        throw new RuntimeException('Invalid geofence settings accepted');
    } catch (BadParam $error) {
        if ($requests !== []) {
            throw new RuntimeException('Invalid settings reached transport');
        }
    }
}
$zero = ['geofence_polygon_type' => 'circle', 'geofence_polygon_size' => 0,
    'geofence_time_on_site' => 0, 'geofence_checkin_speed' => 0];
$responseBody = json_encode($zero);
if ($settings->updateGeofence('circle', 0, 0, 0) !== $zero
    || json_decode($requests[0][CURLOPT_POSTFIELDS], true) !== $zero) {
    throw new RuntimeException('Zero geofence values changed');
}
foreach (['geofence_polygon_type' => 'rect', 'geofence_polygon_size' => '1',
    'geofence_time_on_site' => 30, 'geofence_checkin_speed' => 5] as $field => $other) {
    $incomplete = $zero;
    unset($incomplete[$field]);
    foreach ([$incomplete, [$field => $other] + $zero, [$field => false] + $zero] as $mismatch) {
        $responseBody = json_encode($mismatch);

        try {
            $settings->updateGeofence('circle', 0, 0, 0);
            throw new RuntimeException('Unconfirmed HTTP 200 response was accepted');
        } catch (ApiError $error) {
            if ($error->getCode() !== 200 || strpos($error->getMessage(), $field) === false) {
                throw new RuntimeException('Incorrect geofence mismatch details', 0, $error);
            }
        }
    }
}
$responseCode = 403;
$responseBody = '{"error":"Offline denied"}';

try {
    $settings->updateGeofence('rect', 30, 1, 4);
    throw new RuntimeException('Geofence permission error was suppressed');
} catch (ApiError $error) {
    if ($error->getCode() !== 403 || $error->getMessage() !== 'Offline denied') {
        throw new RuntimeException('Geofence permission error changed', 0, $error);
    }
}

$files = new Files();
$inputFile = tempnam(sys_get_temp_dir(), 'team-offline-');
$bytes = "PK\x03\x04\0\xffoffline\r\n";
$tags = 'offline "tag" &+;=';
$previousKey = getenv('R4M_API_KEY');

try {
    file_put_contents($inputFile, $bytes);
    $record = [
        'id' => 7, 'name' => 'offline.xlsx', 'download_url' => 'https://example.invalid/offline',
        'started_at' => 'offline', 'finished_at' => null, 'is_finished' => false, 'is_failed' => null,
        'error' => null, 'source_file_type_id' => 0, 'source_file_type' => 'offline',
        'tags' => ['offline'], 'unknown_future_field' => ['retained' => true],
    ];
    foreach ([$record, [], null] as $expected) {
        $responseCode = 200;
        $responseBody = json_encode($expected);
        $requests = [];
        if ($files->upload($inputFile, $tags) !== $expected || file_get_contents($inputFile) !== $bytes) {
            throw new RuntimeException('Team upload changed file bytes or response metadata');
        }
        checkTeamUpload($inputFile, $tags);
    }
    $requests = [];
    $responseBody = json_encode($record);
    if ($files->upload($inputFile) !== $record) {
        throw new RuntimeException('Untagged upload changed response metadata');
    }
    checkTeamUpload($inputFile, null);
    foreach ([[403, '{"error":"Offline denied"}', 'Offline denied'],
        [422, '{"messages":{"upload_file":["Offline invalid"]}}', 'upload_file: Offline invalid'],
        [200, '{"errors":["Offline rejected"]}', 'Offline rejected']] as [$responseCode, $responseBody, $message]) {
        $requests = [];

        try {
            $files->upload($inputFile, $tags);
            throw new RuntimeException('Team upload API error was suppressed');
        } catch (ApiError $error) {
            if ($error->getCode() !== $responseCode || $error->getMessage() !== $message || $error->getSource() !== $responseBody) {
                throw new RuntimeException('Team upload API error details changed', 0, $error);
            }
        }
        checkTeamUpload($inputFile, $tags);
    }
    foreach ([[null, $tags], ['', $tags], ["invalid\0path", $tags], [[], $tags],
        [__DIR__, $tags], [$inputFile . '.missing', $tags], [$inputFile, []], [$inputFile, false]] as [$path, $invalidTags]) {
        $requests = [];

        try {
            $files->upload($path, $invalidTags);
            throw new RuntimeException('Invalid team upload input was accepted');
        } catch (BadParam $error) {
            if ($requests !== []) {
                throw new RuntimeException('Invalid team upload triggered a transfer');
            }
        }
    }
    $responseCode = 200;
    $responseBody = json_encode($record);
    $requests = [];
    putenv('R4M_API_KEY=offline-key+abc');
    $responseBody = json_encode($zero);
    ob_start();

    try {
        (static function () {
            $argv = ['UpdateGeofence.php', '--update-team', 'circle', '0', '0', '0'];
            require __DIR__ . '/../examples/TeamManagement/UpdateGeofence.php';
        })();
        if (ob_get_contents() !== 'Team geofence settings confirmed.' . PHP_EOL
            || json_decode($requests[0][CURLOPT_POSTFIELDS], true) !== $zero) {
            throw new RuntimeException('Geofence example changed integer settings or confirmation');
        }
    } finally {
        ob_end_clean();
    }
    $requests = [];
    $responseBody = json_encode($record);
    ob_start();

    try {
        (static function ($inputFile, $tags) {
            $argv = ['UploadFile.php', $inputFile, $tags];
            require __DIR__ . '/../examples/TeamManagement/UploadFile.php';
        })($inputFile, $tags);
        $output = ob_get_contents();
    } finally {
        ob_end_clean();
    }
    if ($output !== 'Team file upload completed.' . PHP_EOL || file_get_contents($inputFile) !== $bytes) {
        throw new RuntimeException('Team upload example changed the file or printed private metadata');
    }
    checkTeamUpload($inputFile, $tags);
    $requests = [];
    Route4Me::makeRequst(['url' => '/legacy', 'method' => 'POST', 'body' => ['value' => false]]);
    if ($requests[0][CURLOPT_URL] !== 'https://configured.invalid/custom/legacy'
        || !in_array('Authorization: Bearer offline-key+abc', $requests[0][CURLOPT_HTTPHEADER], true)
        || $requests[0][CURLOPT_POSTFIELDS] !== '{"value":false}') {
        throw new RuntimeException('Team upload changed a later legacy JSON request');
    }
} finally {
    unlink($inputFile);
    putenv($previousKey === false ? 'R4M_API_KEY' : 'R4M_API_KEY=' . $previousKey);
}
restore_error_handler();
