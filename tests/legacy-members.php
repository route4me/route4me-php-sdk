<?php

namespace Route4Me;

use ErrorException;
use InvalidArgumentException;
use Route4Me\Exception\ApiError;
use Route4Me\Members\LegacyMembers;
use Route4Me\Members\Member;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $prefix = 'Route4Me\\';
    if (strpos($class, $prefix) === 0) {
        require_once __DIR__ . '/../src/Route4Me/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    }
});

function curl_init()
{
    return (object)[];
}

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
    ++$GLOBALS['calls'];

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
    return 'Synthetic transfer failure';
}

function curl_close($handle)
{
}

function checkLegacy(bool $condition, string $message) : void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function inspectLegacy(string $method, $payload) : void
{
    $options = $GLOBALS['requestOptions'];
    checkLegacy($options[CURLOPT_URL] === 'https://www.route4me.com/api/member/view_users.php'
        && in_array('Authorization: Bearer offline-account', $options[CURLOPT_HTTPHEADER], true), 'Legacy endpoint or authentication');
    checkLegacy(($options[CURLOPT_CUSTOMREQUEST] ?? null) === $method && empty($options[CURLOPT_POST]), 'Legacy HTTP verb');
    checkLegacy($options[CURLOPT_POSTFIELDS] === json_encode($payload), 'Caller JSON body changed');
    checkLegacy(in_array('Accept: application/json', $options[CURLOPT_HTTPHEADER], true)
        && in_array('Content-Type: application/json', $options[CURLOPT_HTTPHEADER], true), 'Legacy JSON headers');
    checkLegacy($options[CURLOPT_FOLLOWLOCATION] === false && !isset($options[CURLOPT_POSTREDIR]), 'Legacy credentials must not follow redirects');
    checkLegacy($options[CURLOPT_SSL_VERIFYPEER] === true && $options[CURLOPT_SSL_VERIFYHOST] === 2, 'TLS defaults changed');
    checkLegacy(Route4Me::getBaseUrl() === 'https://example.invalid' && Route4Me::getApiKey() === 'offline-account', 'Shared configuration changed');
}

set_error_handler(static function ($severity, $message, $file, $line) {
    if (error_reporting() & $severity) {
        throw new ErrorException($message, 0, $severity, $file, $line);
    }

    return false;
}, E_WARNING | E_NOTICE);
Route4Me::setApiKey('offline-account');
Route4Me::setBaseUrl('https://example.invalid');
$requestOptions = [];
$calls = 0;
$responseCode = 200;
$update = ['member_id' => 73, 'member_phone' => 'synthetic-phone', 'caller_field' => false,
    'zero' => 0, 'empty' => [], 'nullable' => null, 'nested' => (object)['value' => 'synthetic'],
];
$delete = (object)['member_id' => '73'];

foreach (['update' => $update, 'delete' => $delete] as $operation => $payload) {
    $before = serialize($payload);
    foreach (["opaque\0reply\xff\n", '{"unmodelled":{"value":false}}', '[]', ''] as $responseBody) {
        $calls = 0;
        checkLegacy(LegacyMembers::$operation($payload) === $responseBody, 'Successful bytes were decoded or changed');
        checkLegacy($calls === 1 && serialize($payload) === $before, 'Call count or caller input changed');
        inspectLegacy($operation === 'update' ? 'PUT' : 'DELETE', $payload);
    }
    $responseCode = 204;
    $responseBody = '';
    checkLegacy(LegacyMembers::$operation($payload) === '', 'Empty successful bytes must remain a string');
    $responseCode = 200;

    foreach ([[422, '{"error":"synthetic rejection"}', 'synthetic rejection'],
        [200, '{"errors":["synthetic failure"]}', 'synthetic failure'],
        [0, false, 'Synthetic transfer failure'],
    ] as [$responseCode, $responseBody, $message]) {
        $caught = null;

        try {
            LegacyMembers::$operation($payload);
        } catch (ApiError $error) {
            $caught = $error;
        }
        checkLegacy($caught !== null && $caught->getCode() === $responseCode && $caught->getMessage() === $message, 'Transport/API error details changed');
        checkLegacy($caught->getSource() === ($responseBody === false ? '' : $responseBody), 'Error source changed');
        inspectLegacy($operation === 'update' ? 'PUT' : 'DELETE', $payload);
    }
    $responseCode = 200;
}

foreach ([null, 'not an object', [], (object)[], ['member_id' => 0], ['member_id' => ''],
    ['member_id' => -1], ['member_id' => 'invalid'], ['member_id' => 73, 'invalid' => NAN],
] as $invalid) {
    $beforeCalls = $calls;
    foreach (['update', 'delete'] as $operation) {
        $caught = false;

        try {
            LegacyMembers::$operation($invalid);
        } catch (InvalidArgumentException $error) {
            $caught = true;
        }
        checkLegacy($caught && $calls === $beforeCalls, 'Invalid input sent a request');
    }
}

// Existing V4 member requests retain their endpoint and ordinary JSON decoding.
Route4Me::setBaseUrl('https://api.route4me.com');
$responseCode = 200;
$responseBody = '{"member_id":73}';
checkLegacy(Member::getUser(['member_id' => 73]) === ['member_id' => 73], 'Existing member read changed');
checkLegacy($requestOptions[CURLOPT_URL] === 'https://api.route4me.com/api.v4/user.php?member_id=73'
    && in_array('Authorization: Bearer offline-account', $requestOptions[CURLOPT_HTTPHEADER], true), 'Existing V4 request changed');
checkLegacy($requestOptions[CURLOPT_FOLLOWLOCATION] === true, 'Default redirect behavior changed');
Route4Me::setBaseUrl('https://example.invalid');

require_once __DIR__ . '/../examples/Members/LegacyMembers.php';
$inputFile = tempnam(sys_get_temp_dir(), 'r4m-legacy-input-');
$outputFile = tempnam(sys_get_temp_dir(), 'r4m-legacy-output-');
$oldKey = getenv('ROUTE4ME_API_KEY');
putenv('ROUTE4ME_API_KEY=offline-account');

try {
    foreach (['update' => $update, 'delete' => $delete] as $operation => $payload) {
        file_put_contents($inputFile, json_encode($payload));
        unlink($outputFile);
        $responseBody = "saved\0opaque\xffreply\n";
        $responseCode = 200;
        $calls = 0;
        ob_start();
        $status = \runLegacyMemberExample(['LegacyMembers.php', $operation, $inputFile, $outputFile]);
        $printed = ob_get_clean();
        checkLegacy($status === 0 && $calls === 1 && file_get_contents($outputFile) === $responseBody, 'CLI did not preserve response bytes');
        checkLegacy($printed === 'Legacy member response saved.' . PHP_EOL, 'CLI printed caller or response data');
        inspectLegacy($operation === 'update' ? 'PUT' : 'DELETE', $payload);
    }
    $calls = 0;
    checkLegacy(\runLegacyMemberExample(['LegacyMembers.php', 'delete', $inputFile, $outputFile]) === 1, 'CLI must reject an existing output file');
    checkLegacy($calls === 0 && file_get_contents($outputFile) === $responseBody, 'Existing output changed or mutation was sent');
    unlink($outputFile);
    $responseCode = 403;
    $responseBody = '{"error":"synthetic account rejection"}';
    checkLegacy(\runLegacyMemberExample(['LegacyMembers.php', 'delete', $inputFile, $outputFile]) === 1, 'CLI must report API failure');
    checkLegacy(!file_exists($outputFile), 'CLI left an empty result file on failure');
} finally {
    if (file_exists($inputFile)) {
        unlink($inputFile);
    }
    if (file_exists($outputFile)) {
        unlink($outputFile);
    }
    putenv($oldKey === false ? 'ROUTE4ME_API_KEY' : 'ROUTE4ME_API_KEY=' . $oldKey);
}

restore_error_handler();
echo 'Legacy member request checks passed.' . PHP_EOL;
