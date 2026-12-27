<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\Admins;
use Route4Me\OA\Affiliates;
use Route4Me\OA\ApiKeys;
use Route4Me\OA\Participants;
use Route4Me\OA\UserVendors;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Let the native extension validate the options. Intercept the transfer before any network I/O.
function curl_setopt_array($handle, $options)
{
    if (!\curl_setopt_array($handle, $options)) {
        throw new RuntimeException('cURL rejected the request options');
    }
    $GLOBALS['requestOptions'] = $options;

    return true;
}

function curl_setopt($handle, $option, $value)
{
    if (!\curl_setopt($handle, $option, $value)) {
        throw new RuntimeException('cURL rejected request option ' . $option);
    }
    $GLOBALS['requestOptions'][$option] = $value;

    return true;
}

function curl_exec($handle)
{
    $GLOBALS['requests'][] = $GLOBALS['requestOptions'];
    unset($GLOBALS['requestOptions']);

    return $GLOBALS['responseBody'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected cURL info option');
    }

    return $GLOBALS['responseCode'];
}

function checkUserMutation($path, $method, array $query, $body, $encoding, $tokenAuth)
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected one OA resource request');
    }
    $request = $GLOBALS['requests'][0];
    $expectedUrl = 'https://oa.route4me.com/api/v1/' . $path . ($query === [] ? '' : '?' . http_build_query($query));
    $actualMethod = isset($request[CURLOPT_POST]) ? 'POST' : ($request[CURLOPT_CUSTOMREQUEST] ?? 'GET');
    $expectedBody = $body === null ? null : ($encoding === 'form' ? $body : json_encode((object)$body));
    $headers = ['User-Agent: Route4Me php-sdk'];
    if ($encoding !== 'none') {
        $headers[] = $encoding === 'form' ? 'Content-Type: multipart/form-data' : 'Content-Type: application/json';
    }
    $headers[] = 'Accept: application/json';
    $headers[] = $tokenAuth ? 'x-auth-token: offline-token' : 'Authorization: Bearer offline-account+key';
    if ($request[CURLOPT_URL] !== $expectedUrl || $actualMethod !== $method
        || ($request[CURLOPT_POSTFIELDS] ?? null) !== $expectedBody || $request[CURLOPT_HTTPHEADER] !== $headers
        || $request[CURLOPT_FOLLOWLOCATION] !== false || isset($request[CURLOPT_POSTREDIR])
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true) {
        throw new RuntimeException('OA resource URL, authentication, redirect, body or header contract changed');
    }
    if (Route4Me::getApiKey() !== 'offline-account+key' || Route4Me::getBaseUrl() !== 'https://configured.invalid/custom') {
        throw new RuntimeException('OA resource request changed shared configuration');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);
Route4Me::setApiKey('offline-account+key');
Route4Me::setBaseUrl('https://configured.invalid/custom');
$affiliates = new Affiliates();
$admins = new Admins();
$participants = new Participants();
$vendors = new UserVendors();
$keys = new ApiKeys('offline-token');
$id = 'offline-user ?&+';
$segment = 'offline-user%20%3F%26%2B';
$connectionId = 'offline-connection ?&+';
$connectionSegment = 'offline-connection%20%3F%26%2B';
$affiliateFields = ['password' => 'offline-password', 'last_name' => 'User', 'phone_number' => '', 'email' => 'user@example.invalid', 'first_name' => 'Offline', 'company_name' => 'Offline', 'website' => 'https://example.invalid'];
$adminFields = ['company_name' => 'Offline', 'first_name' => 'Offline', 'password' => 'offline-password', 'last_name' => 'User', 'website' => 'https://example.invalid', 'email' => 'user@example.invalid', 'phone_number' => ''];
$participantFields = ['affiliate_user_id' => '007', 'phone_number' => '', 'origin_r4m_member_id' => 0, 'website' => 'https://example.invalid', 'last_name' => 'User', 'email' => 'user@example.invalid', 'company_name' => 'Offline', 'first_name' => 'Offline', 'password' => 'offline-password'];
$connectionFields = ['participant_user_id' => 'explicit-body-user', 'name' => 'Offline "name"', 'vendor_id' => 0, 'validate_remote_credentials' => false, 'api_key' => 'offline-connection-key', 'vehicle_position_refresh_rate' => 0];
$vendorFields = ['password' => 'offline-password', 'email' => 'user@example.invalid', 'vendor_id' => 0, 'phone_number' => '', 'last_name' => 'User', 'website' => 'https://example.invalid', 'company_name' => 'Offline', 'first_name' => 'Offline'];
$drawFields = ['start' => 0, 'length' => 10, 'draw' => 0];
$extra = ['api_key' => 'ignored', 'unknown' => 'ignored', 'role' => 'ignored'];
$record = ['data' => ['user_id' => 'offline', 'future' => false], 'metadata' => ['retained' => true]];
$page = ['data' => [['future' => false]], 'recordsTotal' => 1, 'recordsFiltered' => 0, 'draw' => 0];
$deleted = ['data' => null, 'metadata' => ['retained' => true]];
$cases = [];
foreach ([[$affiliates, 'createAffiliate', [], 'user/affiliates', $affiliateFields],
    [$admins, 'createAdmin', [], 'user/admins', $adminFields],
    [$participants, 'createParticipant', [], 'user/participants', $participantFields],
    [$participants, 'createTelematicsConnection', [$id], 'user/participants/' . $segment . '/telematics-connection', $connectionFields],
    [$vendors, 'createVendor', [], 'user/vendors', $vendorFields]] as [$receiver, $method, $prefix, $path, $fields]) {
    foreach ([$fields + $extra, (object)($fields + $extra)] as $input) {
        $cases[] = [$receiver, $method, array_merge($prefix, [$input]), $path, 'POST', [], $fields, 'json', false, $record];
    }
}
foreach ([[$affiliates, 'setAffiliateActive', 'user/affiliates/'], [$admins, 'setAdminActive', 'user/admins/'],
    [$participants, 'setParticipantActive', 'user/participants/'], [$vendors, 'setVendorActive', 'user/vendors/']] as [$receiver, $method, $prefix]) {
    foreach ([false, true] as $active) {
        $cases[] = [$receiver, $method, [$id, $active], $prefix . $segment, 'PATCH', [], ['is_active' => $active], 'json', false, $record];
    }
}
$cases[] = [$participants, 'deleteTelematicsConnection', [$id, $connectionId], 'user/participants/' . $segment . '/telematics-connection/' . $connectionSegment, 'DELETE', [], null, 'json', false, $deleted];
foreach ([['drawParticipants', 'user/participants/plain'], ['drawTelematicsConnections', 'user/telematics-connections']] as [$method, $path]) {
    foreach ([$drawFields + $extra + ['offset' => 7], (object)$drawFields] as $input) {
        $cases[] = [$participants, $method, [$input], $path, 'POST', [], $drawFields, 'form', false, $page];
    }
}
$cases[] = [$keys, 'getApiKeys', [], 'api_keys', 'GET', [], null, 'none', true, ['data' => [], 'metadata' => ['retained' => true]]];
$cases[] = [$keys, 'getApiKeys', [null], 'api_keys', 'GET', [], null, 'none', true, ['data' => []]];
$cases[] = [$keys, 'getApiKeys', [['offset' => 0, 'limit' => '1&api_key=ignored'] + $extra], 'api_keys', 'GET', ['offset' => 0, 'limit' => '1&api_key=ignored'], null, 'none', true, ['data' => []]];
$cases[] = [$keys, 'getApiKeys', [(object)['offset' => 0, 'limit' => 5]], 'api_keys', 'GET', ['offset' => 0, 'limit' => 5], null, 'none', true, ['data' => []]];
$cases[] = [$keys, 'createApiKey', [$id], 'api_keys', 'POST', [], ['user_id' => $id], 'json', true, ['data' => ['api_key' => 'offline-created-key']]];
$cases[] = [$keys, 'createApiKey', [0], 'api_keys', 'POST', [], ['user_id' => '0'], 'json', true, ['data' => []]];
$cases[] = [$affiliates, 'createAffiliate', [['email' => null]], 'user/affiliates', 'POST', [], [], 'json', false, $record];
foreach ($cases as [$receiver, $method, $arguments, $path, $verb, $query, $body, $encoding, $tokenAuth, $response]) {
    $original = serialize($arguments);
    foreach ([$response, [], null] as $expected) {
        $responseCode = 200;
        $responseBody = json_encode($expected);
        $requests = [];
        if (call_user_func_array([$receiver, $method], $arguments) !== $expected || serialize($arguments) !== $original) {
            throw new RuntimeException('OA mutation changed response or caller input');
        }
        checkUserMutation($path, $verb, $query, $body, $encoding, $tokenAuth);
    }
    foreach ([[403, '{"error":"Offline denied"}', 'Offline denied'],
        [302, '{"error":"Offline redirect"}', 'Offline redirect'],
        [422, '{"messages":{"user_id":["Offline invalid"]}}', 'user_id: Offline invalid']] as [$responseCode, $responseBody, $message]) {
        $requests = [];

        try {
            call_user_func_array([$receiver, $method], $arguments);
            throw new RuntimeException('OA mutation error was suppressed');
        } catch (ApiError $error) {
            if ($error->getCode() !== $responseCode || $error->getMessage() !== $message || $error->getSource() !== $responseBody) {
                throw new RuntimeException('OA mutation error details changed', 0, $error);
            }
        }
        checkUserMutation($path, $verb, $query, $body, $encoding, $tokenAuth);
    }
}
foreach ([null, '', ' ', false, [], "invalid\r\nheader", "invalid\0token"] as $invalidToken) {
    $requests = [];

    try {
        new ApiKeys($invalidToken);
        throw new RuntimeException('Invalid token was accepted');
    } catch (BadParam $error) {
        if ($requests !== []) {
            throw new RuntimeException('Invalid token reached transport');
        }
    }
}
$invalidCases = [[$keys, 'createApiKey', [null]], [$keys, 'createApiKey', [' ']], [$keys, 'createApiKey', [false]],
    [$participants, 'createTelematicsConnection', ['', $connectionFields]],
    [$participants, 'deleteTelematicsConnection', ['', $connectionId]],
    [$participants, 'deleteTelematicsConnection', [$id, '..']],
    [$participants, 'deleteTelematicsConnection', [$id, 'connection/part']]];
foreach ([[$affiliates, 'setAffiliateActive'], [$admins, 'setAdminActive'], [$participants, 'setParticipantActive'], [$vendors, 'setVendorActive']] as [$receiver, $method]) {
    foreach (['false', 0, 1, null, []] as $invalid) {
        $invalidCases[] = [$receiver, $method, [$id, $invalid]];
    }
    $invalidCases[] = [$receiver, $method, ['..', false]];
    $invalidCases[] = [$receiver, $method, ['user/part', false]];
}
foreach ($invalidCases as [$receiver, $method, $arguments]) {
    $requests = [];

    try {
        call_user_func_array([$receiver, $method], $arguments);
        throw new RuntimeException('Invalid OA mutation input was accepted');
    } catch (BadParam $error) {
        if ($requests !== []) {
            throw new RuntimeException('Invalid OA mutation input reached transport');
        }
    }
}

$inputFile = tempnam(sys_get_temp_dir(), 'oa-mutations-offline-');
$previousKey = getenv('R4M_API_KEY');
$previousToken = getenv('R4M_OA_AUTH_TOKEN');
putenv('R4M_API_KEY=offline-account+key');
putenv('R4M_OA_AUTH_TOKEN=offline-token');
$examples = [
    [['affiliates', 'create', $inputFile], 'user/affiliates', 'POST', [], $affiliateFields, 'json', false],
    [['affiliates', 'active', $id, 'false'], 'user/affiliates/' . $segment, 'PATCH', [], ['is_active' => false], 'json', false],
    [['admins', 'create', $inputFile], 'user/admins', 'POST', [], $adminFields, 'json', false],
    [['admins', 'active', $id, 'true'], 'user/admins/' . $segment, 'PATCH', [], ['is_active' => true], 'json', false],
    [['participants', 'create', $inputFile], 'user/participants', 'POST', [], $participantFields, 'json', false],
    [['participants', 'active', $id, 'false'], 'user/participants/' . $segment, 'PATCH', [], ['is_active' => false], 'json', false],
    [['participants', 'connection-create', $id, $inputFile], 'user/participants/' . $segment . '/telematics-connection', 'POST', [], $connectionFields, 'json', false],
    [['participants', 'connection-delete', $id, $connectionId], 'user/participants/' . $segment . '/telematics-connection/' . $connectionSegment, 'DELETE', [], null, 'json', false],
    [['participants', 'draw', '0', '10', '0'], 'user/participants/plain', 'POST', [], $drawFields, 'form', false],
    [['participants', 'connections-draw', '0', '10', '0'], 'user/telematics-connections', 'POST', [], $drawFields, 'form', false],
    [['vendors', 'create', $inputFile], 'user/vendors', 'POST', [], $vendorFields, 'json', false],
    [['vendors', 'active', $id, 'false'], 'user/vendors/' . $segment, 'PATCH', [], ['is_active' => false], 'json', false],
    [['keys', 'list'], 'api_keys', 'GET', [], null, 'none', true],
    [['keys', 'list', '0'], 'api_keys', 'GET', ['offset' => 0], null, 'none', true],
    [['keys', 'list', '0', '5'], 'api_keys', 'GET', ['offset' => 0, 'limit' => 5], null, 'none', true],
    [['keys', 'create', $id], 'api_keys', 'POST', [], ['user_id' => $id], 'json', true],
];

try {
    foreach ($examples as [$arguments, $path, $verb, $query, $body, $encoding, $tokenAuth]) {
        file_put_contents($inputFile, json_encode((object)($body ?? [])));
        $responseCode = 200;
        $responseBody = json_encode($record);
        $requests = [];
        ob_start();

        try {
            (static function ($arguments) {
                $argv = array_merge(['UserMutations.php'], $arguments);
                require __DIR__ . '/../examples/OA/UserMutations.php';
            })($arguments);
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if ($output !== 'OA request completed.' . PHP_EOL) {
            throw new RuntimeException('OA mutation example emitted private data or unexpected output');
        }
        checkUserMutation($path, $verb, $query, $body, $encoding, $tokenAuth);
    }
} finally {
    unlink($inputFile);
    putenv($previousKey === false ? 'R4M_API_KEY' : 'R4M_API_KEY=' . $previousKey);
    putenv($previousToken === false ? 'R4M_OA_AUTH_TOKEN' : 'R4M_OA_AUTH_TOKEN=' . $previousToken);
}
$responseCode = 200;
$responseBody = '{"ok":true}';
$requests = [];
Route4Me::makeRequst(['url' => '/legacy', 'method' => 'POST', 'body' => ['value' => false]]);
if ($requests[0][CURLOPT_URL] !== 'https://configured.invalid/custom/legacy'
    || !in_array('Authorization: Bearer offline-account+key', $requests[0][CURLOPT_HTTPHEADER], true)
    || $requests[0][CURLOPT_FOLLOWLOCATION] !== true || $requests[0][CURLOPT_POSTREDIR] !== 7
    || $requests[0][CURLOPT_POSTFIELDS] !== '{"value":false}') {
    throw new RuntimeException('OA mutations affected a subsequent default request');
}
restore_error_handler();
