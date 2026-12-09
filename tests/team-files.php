<?php

namespace Route4Me;

use CURLFile;
use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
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
    if ($request[CURLOPT_URL] !== 'https://wh.route4me.com/modules/api/v5.0/team/files'
        || !in_array('Authorization: Bearer offline-key+abc', $request[CURLOPT_HTTPHEADER], true)
        || ($request[CURLOPT_POST] ?? null) !== 1 || ($request[CURLOPT_POSTREDIR] ?? null) !== 7
        || isset($request[CURLOPT_CUSTOMREQUEST]) || !is_array($body)
        || array_keys($body) !== ['upload_file', 'tags'] || !$body['upload_file'] instanceof CURLFile
        || $body['upload_file']->getFilename() !== realpath($inputFile) || $body['tags'] !== $tags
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
        [__DIR__, $tags], [$inputFile . '.missing', $tags], [$inputFile, []], [$inputFile, null]] as [$path, $invalidTags]) {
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
