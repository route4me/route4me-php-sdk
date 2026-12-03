<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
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
    return $GLOBALS['response'];
}

function curl_getinfo($handle, $option)
{
    return $GLOBALS['status'];
}

function expectTeamRequest(string $url, string $method, $body = null)
{
    $options = $GLOBALS['options'];
    $actual = $options[CURLOPT_CUSTOMREQUEST] ?? (isset($options[CURLOPT_POST]) ? 'POST' : 'GET');
    if ($options[CURLOPT_URL] !== $url || $actual !== $method
        || ($options[CURLOPT_POSTFIELDS] ?? null) !== ($body === null ? null : json_encode($body))
    ) {
        throw new RuntimeException('Unexpected team member request');
    }
}

Route4Me::setApiKey('offline');
$team = new TeamManagement();
$list = 'https://wh.route4me.com/modules/api/v5.0/team/users';
$status = 200;
$response = '[{"member_id":17,"member_first_name":"Example"}]';
$members = $team->getUsers();
expectTeamRequest($list . '?api_key=offline', 'GET');
if (!($members[0] instanceof ResponseTeam) || $members[0]->member_id !== 17) {
    throw new RuntimeException('Unfiltered team member hydration changed');
}
Route4Me::setBaseUrl('https://example.invalid');
$members = $team->getFilteredUsers('East & West', false, '01/A');
expectTeamRequest($list . '?query=East+%26+West&drivers_only=0&optimization_problem_id=01%2FA&api_key=offline', 'GET');
if (!($members[0] instanceof ResponseTeam) || $members[0]->member_id !== 17
    || Route4Me::getBaseUrl() !== 'https://example.invalid'
) {
    throw new RuntimeException('Filtered read changed member hydration or the caller host');
}
$response = '[]';
if ($team->getFilteredUsers(null, true) !== []) {
    throw new RuntimeException('Expected empty filtered list');
}
expectTeamRequest($list . '?drivers_only=1&api_key=offline', 'GET');
$team->getFilteredUsers();
expectTeamRequest($list . '?api_key=offline', 'GET');
$response = 'null';
if ($team->getFilteredUsers('East') !== null) {
    throw new RuntimeException('Expected the existing nullable collection behavior');
}

Route4Me::setBaseUrl('');
$response = '{"member_id":17}';
$member = $team->getUser(17);
expectTeamRequest($list . '/17?api_key=offline', 'GET');
if ($member->member_id !== 17) {
    throw new RuntimeException('Incorrect individual member');
}
$team->update(17, ['member_first_name' => 'New']);
expectTeamRequest($list . '/17?api_key=offline', 'PATCH', ['member_first_name' => 'New']);
$team->delete(17);
expectTeamRequest($list . '/17?api_key=offline', 'DELETE');
$response = '[{"member_id":17}]';
$users = [['member_first_name' => 'One'], ['member_first_name' => 'Two']];
$team->bulkInsert($users, ['conflicts' => 'skip']);
expectTeamRequest('https://wh.route4me.com/modules/api/v5.0/team/bulk-insert?conflicts=skip&api_key=offline', 'POST', ['users' => $users]);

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
