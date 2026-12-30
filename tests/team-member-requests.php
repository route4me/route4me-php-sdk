<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\V5\TeamManagement\Permission;
use Route4Me\V5\TeamManagement\ResponseTeam;
use Route4Me\V5\TeamManagement\TeamManagement;
use RuntimeException;

require_once __DIR__ . '/../vendor/autoload.php';

function curl_setopt_array($handle, $options)
{
    $GLOBALS['options'] = $options;

    return true;
}

function curl_setopt($handle, $option, $value)
{
    $GLOBALS['options'][$option] = $value;

    return true;
}

function curl_exec($handle)
{
    ++$GLOBALS['requestCount'];

    return $GLOBALS['response'];
}

function curl_getinfo($handle, $option)
{
    return $GLOBALS['status'];
}

function expectTeamRequest(string $url, string $method, $body = null, string $apiKey = 'offline')
{
    $options = $GLOBALS['options'];
    $actual = $options[CURLOPT_CUSTOMREQUEST] ?? (isset($options[CURLOPT_POST]) ? 'POST' : 'GET');
    if ($options[CURLOPT_URL] !== $url || $actual !== $method
        || !in_array('Authorization: Bearer ' . $apiKey, $options[CURLOPT_HTTPHEADER], true)
        || ($options[CURLOPT_POSTFIELDS] ?? null) !== ($body === null ? null : json_encode($body))
    ) {
        throw new RuntimeException('Unexpected team member request');
    }
}

Route4Me::setApiKey('offline');
$team = new TeamManagement();
$list = 'https://wh.route4me.com/modules/api/v5.0/team/users';
$status = 200;
$requestCount = 0;
$response = '[{"member_id":17,"member_first_name":"Example"}]';
$members = $team->getUsers();
expectTeamRequest($list, 'GET');
if (!($members[0] instanceof ResponseTeam) || $members[0]->member_id !== 17) {
    throw new RuntimeException('Unfiltered team member hydration changed');
}
Route4Me::setBaseUrl('https://example.invalid');
$members = $team->getFilteredUsers('East & West', false, '01/A');
expectTeamRequest($list . '?query=East+%26+West&drivers_only=0&optimization_problem_id=01%2FA', 'GET');
if (!($members[0] instanceof ResponseTeam) || $members[0]->member_id !== 17
    || Route4Me::getBaseUrl() !== 'https://example.invalid'
) {
    throw new RuntimeException('Filtered read changed member hydration or the caller host');
}
$requestCount = 0;
$permissionValues = ['text', true, false, ['one', 'two'], [], null];
$permissions = array_map(static function ($value) {
    return ['value' => $value];
}, $permissionValues);
$response = json_encode([['member_id' => 17, 'member_first_name' => 'Example', 'permissions' => $permissions]]);
$members = $team->getFilteredUsers(null, true);
expectTeamRequest($list . '?drivers_only=1', 'GET');
if ($requestCount !== 1 || count($members) !== 1 || !($members[0] instanceof ResponseTeam)
    || $members[0]->member_id !== 17 || $members[0]->member_first_name !== 'Example'
    || Route4Me::getBaseUrl() !== 'https://example.invalid'
) {
    throw new RuntimeException('Driver-only request changed typed members or the caller host');
}
foreach ($permissionValues as $index => $value) {
    if (!($members[0]->permissions[$index] instanceof Permission)
        || $members[0]->permissions[$index]->value !== $value) {
        throw new RuntimeException('Team permission value changed during hydration');
    }
}
$response = '[]';
if ($team->getFilteredUsers(null, true) !== []) {
    throw new RuntimeException('Expected empty filtered list');
}
expectTeamRequest($list . '?drivers_only=1', 'GET');
$team->getFilteredUsers();
expectTeamRequest($list, 'GET');
$response = 'null';
if ($team->getFilteredUsers('East') !== null) {
    throw new RuntimeException('Expected the existing nullable collection behavior');
}

Route4Me::setBaseUrl('');
$response = '{"member_id":17}';
$member = $team->getUser(17);
expectTeamRequest($list . '/17', 'GET');
if ($member->member_id !== 17) {
    throw new RuntimeException('Incorrect individual member');
}
$team->update(17, ['member_first_name' => 'New']);
expectTeamRequest($list . '/17', 'PATCH', ['member_first_name' => 'New']);
$team->delete(17);
expectTeamRequest($list . '/17', 'DELETE');
$response = '[{"member_id":17}]';
$users = [['member_first_name' => 'One'], ['member_first_name' => 'Two']];
$team->bulkInsert($users, ['conflicts' => 'skip']);
expectTeamRequest('https://wh.route4me.com/modules/api/v5.0/team/bulk-insert?conflicts=skip', 'POST', ['users' => $users]);

// Exercise the actual driver-list CLI with only synthetic credentials and transfers.
$oldEnvironmentKey = getenv('ROUTE4ME_API_KEY');
putenv('ROUTE4ME_API_KEY=offline-driver-example');
Route4Me::setBaseUrl('https://example.invalid');

try {
    foreach (['[{"member_id":17}]', '[]'] as $response) {
        $requestCount = 0;
        ob_start();

        try {
            $drivers = (static function () {
                $argv = ['GetDrivers.php'];
                require __DIR__ . '/../examples/TeamManagement/GetDrivers.php';

                return $drivers;
            })();
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        expectTeamRequest($list . '?drivers_only=1', 'GET', null, 'offline-driver-example');
        if ($requestCount !== 1 || $output !== 'Driver-list response received.' . PHP_EOL
            || count($drivers) !== count(json_decode($response, true))
            || ($drivers !== [] && (!($drivers[0] instanceof ResponseTeam) || $drivers[0]->member_id !== 17))
            || Route4Me::getApiKey() !== 'offline' || Route4Me::getBaseUrl() !== 'https://example.invalid'
        ) {
            throw new RuntimeException('Driver-list CLI changed its records, output or shared state');
        }
    }
} finally {
    putenv($oldEnvironmentKey === false ? 'ROUTE4ME_API_KEY' : 'ROUTE4ME_API_KEY=' . $oldEnvironmentKey);
}

$requestCount = 0;
$response = '{"error":"Driver list unavailable"}';
$status = 403;

try {
    $team->getFilteredUsers(null, true);
    throw new RuntimeException('Expected the driver-list API error');
} catch (ApiError $error) {
    if ($error->getCode() !== 403 || $error->getMessage() !== 'Driver list unavailable'
        || $error->getSource() !== $response || $requestCount !== 1) {
        throw new RuntimeException('Driver-list API error propagation changed', 0, $error);
    }
}
expectTeamRequest($list . '?drivers_only=1', 'GET');

$response = '{"error":"Invalid filter"}';
$status = 422;

try {
    $team->getFilteredUsers('East');
} catch (ApiError $error) {
    if ($error->getCode() === 422 && $error->getMessage() === 'Invalid filter') {
        return;
    }
}

throw new RuntimeException('Expected the standard team filter error');
