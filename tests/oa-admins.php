<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\Admins;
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

function checkAdminRequest($path, $method, $body)
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected exactly one administrator request');
    }
    $request = $GLOBALS['requests'][0];
    $expectedUrl = 'https://oa.route4me.com/api/v1/user/admins' . $path;
    if ($request[CURLOPT_URL] !== $expectedUrl || ($request[CURLOPT_CUSTOMREQUEST] ?? 'GET') !== $method
        || isset($request[CURLOPT_POST]) || ($request[CURLOPT_POSTFIELDS] ?? null) !== $body
        || !in_array('Accept: application/json', $request[CURLOPT_HTTPHEADER], true)
        || !in_array('Authorization: Bearer offline-key+abc', $request[CURLOPT_HTTPHEADER], true)
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true
        || $request[CURLOPT_FOLLOWLOCATION] !== true
    ) {
        throw new RuntimeException('Administrator URL, method, query, body or transport settings changed');
    }
    if ($body !== null && !in_array('Content-Type: application/json', $request[CURLOPT_HTTPHEADER], true)) {
        throw new RuntimeException('Missing administrator JSON content type');
    }
    if (Route4Me::getBaseUrl() !== 'https://configured.invalid/custom' || Route4Me::getApiKey() !== 'offline-key+abc') {
        throw new RuntimeException('Administrator request changed shared configuration');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setBaseUrl('https://configured.invalid/custom');
Route4Me::setApiKey('offline-key+abc');
$admins = new Admins();
$adminId = 'offline-admin ?#%';
$adminPath = '/offline-admin%20%3F%23%25';
$fields = [
    'website' => 'https://example.invalid',
    'last_name' => 'Administrator',
    'password' => 'offline-unused-value',
    'is_active' => false,
    'phone_number' => '',
    'first_name' => 'Offline',
    'locale' => 'offline',
    'timezone' => 'UTC',
    'company_name' => 'Offline "company"',
];
$input = $fields + ['api_key' => 'ignored', 'user_id' => 'ignored', 'email' => 'ignored', 'role' => 'ignored'];
$record = [
    'user_id' => 7, 'company_name' => 'Offline company', 'locale' => 'offline',
    'email' => 'admin@example.invalid', 'measurement' => 0, 'unknown_future_field' => ['retained' => true],
];
$cases = [
    ['getAdmins', [], '', 'GET', null, ['data' => [$record]]],
    ['getActiveAdmins', [], '/active', 'GET', null, ['data' => [$record]]],
    ['getAdmin', [$adminId], $adminPath, 'GET', null, ['data' => $record]],
    ['getAdmin', [0], '/0', 'GET', null, ['data' => $record]],
    ['updateAdmin', [$adminId, $input], $adminPath, 'PUT', json_encode($fields), ['data' => $record]],
    ['updateAdmin', [$adminId, (object)$input], $adminPath, 'PUT', json_encode($fields), ['data' => $record]],
    ['updateAdmin', ['007', ['is_active' => true]], '/007', 'PUT', '{"is_active":true}', ['data' => $record]],
    ['updateAdmin', [$adminId, []], $adminPath, 'PUT', '{}', ['data' => []]],
    ['updateAdmin', [$adminId, ['company_name' => null]], $adminPath, 'PUT', '{}', ['data' => []]],
];
foreach ($cases as [$method, $arguments, $path, $verb, $body, $response]) {
    $originalArguments = serialize($arguments);
    $responseCode = 200;
    foreach ([$response, ['data' => []], [], null] as $expected) {
        $responseBody = json_encode($expected);
        $requests = [];
        if (call_user_func_array([$admins, $method], $arguments) !== $expected
            || serialize($arguments) !== $originalArguments) {
            throw new RuntimeException('Administrator response envelope or caller input changed');
        }
        checkAdminRequest($path, $verb, $body);
    }
    foreach ([[403, '{"error":"Offline denied"}', 'Offline denied'],
        [422, '{"messages":{"locale":["Offline invalid"]}}', 'locale: Offline invalid'],
        [200, '{"errors":["Offline rejected"]}', 'Offline rejected']] as [$responseCode, $responseBody, $message]) {
        $requests = [];

        try {
            call_user_func_array([$admins, $method], $arguments);
            throw new RuntimeException('Administrator API error was suppressed');
        } catch (ApiError $error) {
            if ($error->getCode() !== $responseCode || $error->getMessage() !== $message || $error->getSource() !== $responseBody) {
                throw new RuntimeException('Administrator API error details changed', 0, $error);
            }
        }
        checkAdminRequest($path, $verb, $body);
    }
}
$responseCode = 204;
$responseBody = '';
$requests = [];
if ($admins->updateAdmin($adminId, $fields) !== true) {
    throw new RuntimeException('No-content administrator response changed');
}
checkAdminRequest($adminPath, 'PUT', json_encode($fields));
foreach (['', ' ', '.', '..', 'segment/part', null, false, [], (object)[]] as $invalidId) {
    foreach ([['getAdmin', [$invalidId]], ['updateAdmin', [$invalidId, $fields]]] as [$method, $arguments]) {
        $requests = [];

        try {
            call_user_func_array([$admins, $method], $arguments);
            throw new RuntimeException('Invalid administrator ID was accepted');
        } catch (BadParam $error) {
            if ($requests !== []) {
                throw new RuntimeException('Invalid administrator ID triggered a transfer');
            }
        }
    }
}

// Every CLI operation uses the same fake transport and synthetic input.
$inputFile = tempnam(sys_get_temp_dir(), 'admin-offline-');
$previousKey = getenv('R4M_API_KEY');
putenv('R4M_API_KEY=offline-key+abc');
$examples = [
    [['list'], '', 'GET', null],
    [['active'], '/active', 'GET', null],
    [['get', $adminId], $adminPath, 'GET', null],
    [['update', $adminId, $inputFile], $adminPath, 'PUT', json_encode($fields)],
];

try {
    file_put_contents($inputFile, json_encode($input));
    foreach ($examples as [$arguments, $path, $verb, $body]) {
        $responseCode = 200;
        $responseBody = json_encode(['data' => $record]);
        $requests = [];
        ob_start();

        try {
            (static function ($arguments) {
                $argv = array_merge(['Admins.php'], $arguments);
                require __DIR__ . '/../examples/OA/Admins.php';
            })($arguments);
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if ($output !== 'Administrator request completed.' . PHP_EOL) {
            throw new RuntimeException('Administrator example emitted account data or unexpected output');
        }
        checkAdminRequest($path, $verb, $body);
    }
} finally {
    unlink($inputFile);
    putenv($previousKey === false ? 'R4M_API_KEY' : 'R4M_API_KEY=' . $previousKey);
}
$responseBody = '{"ok":true}';
$requests = [];
if (Route4Me::makeRequst(['url' => '/legacy']) !== ['ok' => true]
    || $requests[0][CURLOPT_URL] !== 'https://configured.invalid/custom/legacy'
    || !in_array('Authorization: Bearer offline-key+abc', $requests[0][CURLOPT_HTTPHEADER], true)
) {
    throw new RuntimeException('Administrator operations changed a later legacy request');
}
restore_error_handler();
