<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\Devices;
use Route4Me\OA\Participants;
use Route4Me\OA\UserVendors;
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

function checkUserRequest($path, $method, array $query, $body)
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected one OA user request');
    }
    $request = $GLOBALS['requests'][0];
    $expectedUrl = 'https://oa.route4me.com/api/v1/user/' . $path . ($query === [] ? '' : '?' . http_build_query($query));
    $actualMethod = isset($request[CURLOPT_POST]) ? 'POST' : ($request[CURLOPT_CUSTOMREQUEST] ?? 'GET');
    if ($request[CURLOPT_URL] !== $expectedUrl || $actualMethod !== $method
        || ($request[CURLOPT_POSTFIELDS] ?? null) !== ($body === null ? null : json_encode((object)$body))
        || !in_array('Accept: application/json', $request[CURLOPT_HTTPHEADER], true)
        || !in_array('Authorization: Bearer offline-key+abc', $request[CURLOPT_HTTPHEADER], true)
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true
        || $request[CURLOPT_FOLLOWLOCATION] !== true
        || ($method === 'POST' && ($request[CURLOPT_POSTREDIR] ?? null) !== 7)
    ) {
        throw new RuntimeException('OA user path, method, query, body or transport options changed');
    }
    if ($body !== null && !in_array('Content-Type: application/json', $request[CURLOPT_HTTPHEADER], true)) {
        throw new RuntimeException('Missing OA user JSON content type');
    }
    if (Route4Me::getBaseUrl() !== 'https://configured.invalid/custom' || Route4Me::getApiKey() !== 'offline-key+abc') {
        throw new RuntimeException('OA user request changed shared configuration');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);
Route4Me::setApiKey('offline-key+abc');
Route4Me::setBaseUrl('https://configured.invalid/custom');
$devices = new Devices();
$participants = new Participants();
$vendors = new UserVendors();
$id = 'offline-id ?#%';
$segment = 'offline-id%20%3F%23%25';
$connectionId = 'connection-&+';
$connectionSegment = 'connection-%26%2B';
$record = ['user_id' => 7, 'is_active' => false, 'unknown_future_field' => ['retained' => true]];
$single = ['data' => $record, 'metadata' => ['future' => 0]];
$list = ['data' => [$record], 'metadata' => ['total' => 1, 'future' => 0]];
$track = [['timestamp' => 0, 'speed' => 0, 'custom_data' => ['retained' => false]]];
$register = [
    'password' => 'offline-unused-value', 'affiliate_user_id' => '007', 'email' => 'participant@example.invalid',
    'phone_number' => '', 'last_name' => 'Participant', 'website' => 'https://example.invalid',
    'company_name' => 'Offline "company"', 'origin_r4m_member_id' => 0, 'first_name' => 'Offline',
];
$participantUpdate = [
    'is_active' => false, 'affiliate_user_id' => '007', 'phone_number' => '', 'last_name' => 'Participant',
    'first_name' => 'Offline', 'company_name' => 'Offline company', 'website' => 'https://example.invalid',
];
$vendorUpdate = [
    'is_active' => false, 'vendor_id' => 0, 'phone_number' => '', 'last_name' => 'Vendor',
    'website' => 'https://example.invalid', 'company_name' => 'Offline company', 'first_name' => 'Offline',
];
$ignored = ['api_key' => 'ignored', 'user_id' => 'ignored', 'role' => 'ignored'];
// Public receiver, method, arguments, independent expected path/method/query/body/response.
$cases = [
    [$devices, 'getDevices', [], 'members/devices', 'GET', [], null, $list],
    [$devices, 'getMemberDevices', [$id], 'members/' . $segment . '/devices', 'GET', [], null, $list],
    [$devices, 'getDevice', [$id], 'members/devices/' . $segment, 'GET', [], null, $list],
    [$devices, 'getDeviceTrack', [$id], 'members/devices/' . $segment . '/track', 'GET', [], null, $track],
    [$devices, 'getDeviceStop', [$id, 0], 'members/devices/' . $segment . '/stops/0', 'GET', [], null, $single],
    [$participants, 'getParticipants', [], 'participants/plain', 'GET', [], null, $list],
    [$participants, 'getInactiveParticipants', [], 'participants/non-active', 'GET', [], null, $list],
    [$participants, 'getParticipant', [$id], 'participants/' . $segment, 'GET', [], null, $single],
    [$participants, 'getTelematicsConnections', [], 'telematics-connections', 'GET', [], null, $list],
    [$participants, 'getTelematicsConnections', [null], 'telematics-connections', 'GET', [], null, $list],
    [$participants, 'getTelematicsConnections', [['limit' => 0, 'offset' => 0, 'page' => 9] + $ignored], 'telematics-connections', 'GET', ['limit' => 0, 'offset' => 0], null, $list],
    [$participants, 'getTelematicsConnections', [(object)['limit' => 3, 'offset' => 4]], 'telematics-connections', 'GET', ['limit' => 3, 'offset' => 4], null, $list],
    [$participants, 'getTelematicsConnection', [$id, $connectionId], 'participants/' . $segment . '/telematics-connection/' . $connectionSegment, 'GET', [], null, $single],
    [$participants, 'registerParticipant', [$register + $ignored], 'participants/register', 'POST', [], $register, $single],
    [$participants, 'registerParticipant', [(object)($register + $ignored)], 'participants/register', 'POST', [], $register, $single],
    [$participants, 'updateParticipant', [$id, $participantUpdate + $ignored + ['email' => 'ignored']], 'participants/' . $segment, 'PUT', [], $participantUpdate, $single],
    [$participants, 'updateParticipant', [$id, (object)$participantUpdate], 'participants/' . $segment, 'PUT', [], $participantUpdate, $single],
    [$participants, 'renameTelematicsConnection', [$id, $connectionId, 'Offline "name"'], 'participants/' . $segment . '/telematics-connection/' . $connectionSegment, 'PUT', [], ['name' => 'Offline "name"'], $single],
    [$vendors, 'getVendors', [], 'vendors', 'GET', [], null, $list],
    [$vendors, 'getActiveVendors', [], 'vendors/active', 'GET', [], null, $list],
    [$vendors, 'getVendor', [$id], 'vendors/' . $segment, 'GET', [], null, $single],
    [$vendors, 'updateVendor', [$id, $vendorUpdate + $ignored + ['email' => 'ignored']], 'vendors/' . $segment, 'PUT', [], $vendorUpdate, $single],
    [$vendors, 'updateVendor', [$id, (object)$vendorUpdate], 'vendors/' . $segment, 'PUT', [], $vendorUpdate, $single],
    [$vendors, 'updateVendor', [0, ['is_active' => true]], 'vendors/0', 'PUT', [], ['is_active' => true], $single],
    [$vendors, 'updateVendor', [$id, ['company_name' => null]], 'vendors/' . $segment, 'PUT', [], [], $single],
    [$participants, 'updateParticipant', [$id, []], 'participants/' . $segment, 'PUT', [], [], $single],
    [$participants, 'registerParticipant', [[]], 'participants/register', 'POST', [], [], $single],
];
foreach ($cases as [$receiver, $method, $arguments, $path, $verb, $query, $body, $response]) {
    $originalArguments = serialize($arguments);
    foreach ([$response, ['data' => []], [], null] as $expected) {
        $responseCode = 200;
        $responseBody = json_encode($expected);
        $requests = [];
        if (call_user_func_array([$receiver, $method], $arguments) !== $expected || serialize($arguments) !== $originalArguments) {
            throw new RuntimeException('OA user response envelope or caller input changed');
        }
        checkUserRequest($path, $verb, $query, $body);
    }
    foreach ([[403, '{"error":"Offline denied"}', 'Offline denied'],
        [422, '{"messages":{"name":["Offline invalid"]}}', 'name: Offline invalid'],
        [200, '{"errors":["Offline rejected"]}', 'Offline rejected']] as [$responseCode, $responseBody, $message]) {
        $requests = [];

        try {
            call_user_func_array([$receiver, $method], $arguments);
            throw new RuntimeException('OA user API error was suppressed');
        } catch (ApiError $error) {
            if ($error->getCode() !== $responseCode || $error->getMessage() !== $message || $error->getSource() !== $responseBody) {
                throw new RuntimeException('OA user API error details changed', 0, $error);
            }
        }
        checkUserRequest($path, $verb, $query, $body);
    }
}
foreach (['', ' ', '.', '..', 'segment/part', null, false, [], (object)[]] as $invalid) {
    $invalidCases = [
        [$devices, 'getMemberDevices', [$invalid]], [$devices, 'getDevice', [$invalid]],
        [$devices, 'getDeviceTrack', [$invalid]], [$devices, 'getDeviceStop', [$invalid, 0]],
        [$devices, 'getDeviceStop', [$id, $invalid]], [$participants, 'getParticipant', [$invalid]],
        [$participants, 'getTelematicsConnection', [$invalid, $connectionId]],
        [$participants, 'getTelematicsConnection', [$id, $invalid]],
        [$participants, 'updateParticipant', [$invalid, []]],
        [$participants, 'renameTelematicsConnection', [$invalid, $connectionId, 'name']],
        [$participants, 'renameTelematicsConnection', [$id, $invalid, 'name']],
        [$vendors, 'getVendor', [$invalid]], [$vendors, 'updateVendor', [$invalid, []]],
    ];
    foreach ($invalidCases as [$receiver, $method, $arguments]) {
        $requests = [];

        try {
            call_user_func_array([$receiver, $method], $arguments);
            throw new RuntimeException('Invalid OA user path argument was accepted');
        } catch (BadParam $error) {
            if ($requests !== []) {
                throw new RuntimeException('Invalid OA user argument reached the transport');
            }
        }
    }
}
$requests = [];

try {
    $participants->renameTelematicsConnection($id, $connectionId, null);
    throw new RuntimeException('Invalid connection name was accepted');
} catch (BadParam $error) {
    if ($requests !== []) {
        throw new RuntimeException('Invalid connection name reached the transport');
    }
}

// The example's commands use the same fake transport and only synthetic inputs.
$inputFile = tempnam(sys_get_temp_dir(), 'oa-users-offline-');
$previousKey = getenv('R4M_API_KEY');
putenv('R4M_API_KEY=offline-key+abc');
$examples = [
    [['devices', 'list'], 'members/devices', 'GET', [], null],
    [['devices', 'member', $id], 'members/' . $segment . '/devices', 'GET', [], null],
    [['devices', 'get', $id], 'members/devices/' . $segment, 'GET', [], null],
    [['devices', 'track', $id], 'members/devices/' . $segment . '/track', 'GET', [], null],
    [['devices', 'stop', $id, '0'], 'members/devices/' . $segment . '/stops/0', 'GET', [], null],
    [['participants', 'list'], 'participants/plain', 'GET', [], null],
    [['participants', 'inactive'], 'participants/non-active', 'GET', [], null],
    [['participants', 'get', $id], 'participants/' . $segment, 'GET', [], null],
    [['participants', 'connections'], 'telematics-connections', 'GET', [], null],
    [['participants', 'connections', '0'], 'telematics-connections', 'GET', ['limit' => 0], null],
    [['participants', 'connections', '0', '0'], 'telematics-connections', 'GET', ['limit' => 0, 'offset' => 0], null],
    [['participants', 'connection', $id, $connectionId], 'participants/' . $segment . '/telematics-connection/' . $connectionSegment, 'GET', [], null],
    [['participants', 'register', $inputFile], 'participants/register', 'POST', [], $register],
    [['participants', 'update', $id, $inputFile], 'participants/' . $segment, 'PUT', [], $participantUpdate],
    [['participants', 'rename', $id, $connectionId, 'Offline name'], 'participants/' . $segment . '/telematics-connection/' . $connectionSegment, 'PUT', [], ['name' => 'Offline name']],
    [['vendors', 'list'], 'vendors', 'GET', [], null],
    [['vendors', 'active'], 'vendors/active', 'GET', [], null],
    [['vendors', 'get', $id], 'vendors/' . $segment, 'GET', [], null],
    [['vendors', 'update', $id, $inputFile], 'vendors/' . $segment, 'PUT', [], $vendorUpdate],
];

try {
    foreach ($examples as [$arguments, $path, $verb, $query, $body]) {
        file_put_contents($inputFile, json_encode((object)($body ?? [])));
        $responseCode = 200;
        $responseBody = json_encode($single);
        $requests = [];
        ob_start();

        try {
            (static function ($arguments) {
                $argv = array_merge(['Users.php'], $arguments);
                require __DIR__ . '/../examples/OA/Users.php';
            })($arguments);
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if ($output !== 'OA user request completed.' . PHP_EOL) {
            throw new RuntimeException('OA user example emitted response data or unexpected output');
        }
        checkUserRequest($path, $verb, $query, $body);
    }
} finally {
    unlink($inputFile);
    putenv($previousKey === false ? 'R4M_API_KEY' : 'R4M_API_KEY=' . $previousKey);
}
$responseCode = 200;
$responseBody = '{"ok":true}';
$requests = [];
if (Route4Me::makeRequst(['url' => '/legacy']) !== ['ok' => true]
    || $requests[0][CURLOPT_URL] !== 'https://configured.invalid/custom/legacy'
    || !in_array('Authorization: Bearer offline-key+abc', $requests[0][CURLOPT_HTTPHEADER], true)
) {
    throw new RuntimeException('OA user operations changed a subsequent legacy request');
}
restore_error_handler();
