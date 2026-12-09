<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\Affiliates;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// All requests, including PUT, are intercepted before any provider connection.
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

function checkAffiliateRequest($path, $method, array $query, $body)
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected exactly one affiliate request');
    }
    $request = $GLOBALS['requests'][0];
    $expectedUrl = 'https://oa.route4me.com/api/v1/user/affiliates' . $path . ($query === [] ? '' : '?' . http_build_query($query));
    if ($request[CURLOPT_URL] !== $expectedUrl || ($request[CURLOPT_CUSTOMREQUEST] ?? 'GET') !== $method
        || isset($request[CURLOPT_POST]) || ($request[CURLOPT_POSTFIELDS] ?? null) !== $body
        || !in_array('Accept: application/json', $request[CURLOPT_HTTPHEADER], true)
        || !in_array('Authorization: Bearer offline-key+abc', $request[CURLOPT_HTTPHEADER], true)
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true
        || $request[CURLOPT_FOLLOWLOCATION] !== true
    ) {
        throw new RuntimeException('Affiliate URL, method, query, body or transport settings changed');
    }
    if ($body !== null && !in_array('Content-Type: application/json', $request[CURLOPT_HTTPHEADER], true)) {
        throw new RuntimeException('Missing affiliate JSON content type');
    }
    if (Route4Me::getBaseUrl() !== 'https://configured.invalid/custom' || Route4Me::getApiKey() !== 'offline-key+abc') {
        throw new RuntimeException('Affiliate request changed shared configuration');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

Route4Me::setBaseUrl('https://configured.invalid/custom');
Route4Me::setApiKey('offline-key+abc');
$affiliates = new Affiliates();
$affiliateId = 'offline-affiliate ?#%';
$affiliatePath = '/offline-affiliate%20%3F%23%25';
$fields = [
    'is_active' => false,
    'company_name' => 'Offline "company"',
    'first_name' => 'Offline',
    'phone_number' => '',
    'email' => 'affiliate@example.invalid',
    'website' => 'https://example.invalid',
    'last_name' => 'Affiliate',
];
$input = $fields + ['api_key' => 'ignored', 'user_id' => 'ignored', 'role' => 'ignored', 'unsupported' => 'ignored'];
$record = [
    'user_id' => 7, 'company_name' => 'Offline company', 'locale' => 'offline',
    'measurement' => 0, 'unknown_future_field' => ['retained' => true],
];
$listInput = ['limit' => 0, 'offset' => 20, 'page' => 3, 'api_key' => 'ignored', 'is_active' => true];
$cases = [
    ['getAffiliates', [], '', 'GET', [], null, ['data' => [$record]]],
    ['getAffiliates', [$listInput], '', 'GET', ['limit' => 0], null, ['data' => [$record]]],
    ['getAffiliates', [(object)$listInput], '', 'GET', ['limit' => 0], null, ['data' => [$record]]],
    ['getAffiliates', [null], '', 'GET', [], null, ['data' => []]],
    ['getActiveAffiliates', [], '/active', 'GET', [], null, ['data' => [$record]]],
    ['getAffiliate', [$affiliateId], $affiliatePath, 'GET', [], null, ['data' => $record]],
    ['getAffiliate', [0], '/0', 'GET', [], null, ['data' => $record]],
    ['updateAffiliate', [$affiliateId, $input], $affiliatePath, 'PUT', [], json_encode($fields), ['data' => $record]],
    ['updateAffiliate', [$affiliateId, (object)$input], $affiliatePath, 'PUT', [], json_encode($fields), ['data' => $record]],
    ['updateAffiliate', ['007', ['is_active' => true]], '/007', 'PUT', [], '{"is_active":true}', ['data' => $record]],
    ['updateAffiliate', [$affiliateId, []], $affiliatePath, 'PUT', [], '{}', ['data' => []]],
    ['updateAffiliate', [$affiliateId, ['company_name' => null]], $affiliatePath, 'PUT', [], '{}', ['data' => []]],
];
foreach ($cases as [$method, $arguments, $path, $verb, $query, $body, $response]) {
    $originalArguments = serialize($arguments);
    $responseCode = 200;
    foreach ([$response, ['data' => []], [], null] as $expected) {
        $responseBody = json_encode($expected);
        $requests = [];
        if (call_user_func_array([$affiliates, $method], $arguments) !== $expected
            || serialize($arguments) !== $originalArguments) {
            throw new RuntimeException('Affiliate response envelope or caller input changed');
        }
        checkAffiliateRequest($path, $verb, $query, $body);
    }
    foreach ([[403, '{"error":"Offline denied"}', 'Offline denied'],
        [422, '{"messages":{"email":["Offline invalid"]}}', 'email: Offline invalid'],
        [200, '{"errors":["Offline rejected"]}', 'Offline rejected']] as [$responseCode, $responseBody, $message]) {
        $requests = [];

        try {
            call_user_func_array([$affiliates, $method], $arguments);
            throw new RuntimeException('Affiliate API error was suppressed');
        } catch (ApiError $error) {
            if ($error->getCode() !== $responseCode || $error->getMessage() !== $message || $error->getSource() !== $responseBody) {
                throw new RuntimeException('Affiliate API error details changed', 0, $error);
            }
        }
        checkAffiliateRequest($path, $verb, $query, $body);
    }
}
$responseCode = 204;
$responseBody = '';
$requests = [];
if ($affiliates->updateAffiliate($affiliateId, $fields) !== true) {
    throw new RuntimeException('No-content affiliate response changed');
}
checkAffiliateRequest($affiliatePath, 'PUT', [], json_encode($fields));
foreach (['', ' ', '.', '..', 'segment/part', null, false, [], (object)[]] as $invalidId) {
    foreach ([['getAffiliate', [$invalidId]], ['updateAffiliate', [$invalidId, $fields]]] as [$method, $arguments]) {
        $requests = [];

        try {
            call_user_func_array([$affiliates, $method], $arguments);
            throw new RuntimeException('Invalid affiliate ID was accepted');
        } catch (BadParam $error) {
            if ($requests !== []) {
                throw new RuntimeException('Invalid affiliate ID triggered a transfer');
            }
        }
    }
}

// Run every CLI operation against the same fake transport and synthetic input.
$inputFile = tempnam(sys_get_temp_dir(), 'affiliate-offline-');
$previousKey = getenv('R4M_API_KEY');
putenv('R4M_API_KEY=offline-key+abc');
$examples = [
    [['list'], '', 'GET', [], null],
    [['list', '0'], '', 'GET', ['limit' => 0], null],
    [['active'], '/active', 'GET', [], null],
    [['get', $affiliateId], $affiliatePath, 'GET', [], null],
    [['update', $affiliateId, $inputFile], $affiliatePath, 'PUT', [], json_encode($fields)],
];

try {
    file_put_contents($inputFile, json_encode($input));
    foreach ($examples as [$arguments, $path, $verb, $query, $body]) {
        $responseCode = 200;
        $responseBody = json_encode(['data' => $record]);
        $requests = [];
        ob_start();

        try {
            (static function ($arguments) {
                $argv = array_merge(['Affiliates.php'], $arguments);
                require __DIR__ . '/../examples/OA/Affiliates.php';
            })($arguments);
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if ($output !== 'Affiliate request completed.' . PHP_EOL) {
            throw new RuntimeException('Affiliate example emitted account data or unexpected output');
        }
        checkAffiliateRequest($path, $verb, $query, $body);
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
    throw new RuntimeException('Affiliate operations changed a later legacy request');
}
restore_error_handler();
