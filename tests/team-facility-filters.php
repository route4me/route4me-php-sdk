<?php

namespace Route4Me;

use ErrorException;
use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\V5\TeamManagement\ResponseTeam;
use Route4Me\V5\TeamManagement\TeamManagement;
use RuntimeException;

spl_autoload_register(static function ($class) {
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

// Every transfer, including the actual CLI and old methods, stays in process.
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
    $GLOBALS['facilityRequests'][] = $handle->options;

    return $GLOBALS['facilityResponse'];
}

function curl_getinfo($handle, $option)
{
    if ($option !== CURLINFO_HTTP_CODE) {
        throw new RuntimeException('Unexpected facility request info option');
    }

    return $GLOBALS['facilityStatus'];
}

function curl_error($handle)
{
    return '';
}

function curl_close($handle)
{
}

function expectFacilityRequest(string $queryString, string $requestKey = 'offline-key')
{
    if (count($GLOBALS['facilityRequests']) !== 1) {
        throw new RuntimeException('Expected exactly one facility-filtered request');
    }
    $request = $GLOBALS['facilityRequests'][0];
    $url = 'https://wh.route4me.com/modules/api/v5.0/team/users' . ($queryString === '' ? '' : '?' . $queryString);
    if ($request[CURLOPT_URL] !== $url || isset($request[CURLOPT_POST])
        || isset($request[CURLOPT_CUSTOMREQUEST]) || isset($request[CURLOPT_POSTFIELDS])
        || $request[CURLOPT_HTTPHEADER] !== ['User-Agent: Route4Me php-sdk', 'Authorization: Bearer ' . $requestKey]
        || $request[CURLOPT_SSL_VERIFYHOST] !== 2 || $request[CURLOPT_SSL_VERIFYPEER] !== true
        || Route4Me::getBaseUrl() !== 'https://caller.invalid' || Route4Me::getApiKey() !== 'offline-key') {
        throw new RuntimeException('Facility query, authentication, GET or shared state changed');
    }
}

function expectFacilityMembers($members)
{
    if (!is_array($members) || count($members) !== 2 || !($members[0] instanceof ResponseTeam)
        || !($members[1] instanceof ResponseTeam) || $members[0]->member_id !== 0 || $members[1]->member_id !== 7
        || $members[0]->can_edit !== false || $members[0]->custom_data !== ['value' => 0, 'enabled' => false]
        || $members[1]->member_first_name !== 'Offline member') {
        throw new RuntimeException('Facility-filtered typed member collection changed');
    }
}

// Existing subclasses retain their exact original public signatures.
class LegacyTeamFilterSubclass extends TeamManagement
{
    public function getUsers() : ?array
    {
        return [];
    }

    public function getFilteredUsers(?string $query = null, ?bool $driversOnly = null, ?string $optimizationProblemId = null) : ?array
    {
        return [];
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

$team = new TeamManagement();
$child = new LegacyTeamFilterSubclass();
Route4Me::setBaseUrl('https://caller.invalid');
Route4Me::setApiKey('offline-key');
$firstId = str_repeat('a', 32);
$secondId = str_repeat('B', 32);
$memberJson = '[{"member_id":0,"can_edit":false,"custom_data":{"value":0,"enabled":false}},{"member_id":7,"member_first_name":"Offline member"}]';
$facilityStatus = 200;
$facilityResponse = $memberJson;
foreach ([[$firstId], [8 => $firstId, 'second' => $secondId, 19 => $firstId], []] as $ids) {
    $before = $ids;
    $facilityRequests = [];
    expectFacilityMembers($team->getUsersByFacilities($ids));
    if ($ids !== $before) {
        throw new RuntimeException('Facility IDs were modified');
    }
    $expectedQuery = $ids === [] ? '' : (count($ids) === 1 ? 'facility_ids[]=' . $firstId
        : 'facility_ids[]=' . $firstId . '&facility_ids[]=' . $secondId . '&facility_ids[]=' . $firstId);
    expectFacilityRequest($expectedQuery);
}
$facilityRequests = [];
expectFacilityMembers($child->getUsersByFacilities([$secondId], 'Offline +&?# café', false, '00/A&B'));
expectFacilityRequest('query=Offline+%2B%26%3F%23+caf%C3%A9&drivers_only=0&optimization_problem_id=00%2FA%26B&facility_ids[]=' . $secondId);
if ($child->getUsers() !== [] || $child->getFilteredUsers('text', false, 'id') !== []) {
    throw new RuntimeException('Existing subclass methods changed');
}
foreach (['[]' => [], 'null' => null] as $facilityResponse => $expected) {
    $facilityRequests = [];
    if ($team->getUsersByFacilities([], '', true, '') !== $expected) {
        throw new RuntimeException('Empty or nullable facility response changed');
    }
    expectFacilityRequest('query=&drivers_only=1&optimization_problem_id=');
}
foreach ([
    [406, '{"error":"Offline invalid filter"}', 'Offline invalid filter'],
    [200, '{"errors":["Offline failure"]}', 'Offline failure'],
] as [$facilityStatus, $facilityResponse, $message]) {
    $facilityRequests = [];

    try {
        $team->getUsersByFacilities([$firstId]);
        throw new RuntimeException('Facility API error was suppressed');
    } catch (ApiError $error) {
        if ($error->getCode() !== $facilityStatus || $error->getMessage() !== $message || $error->getSource() !== $facilityResponse) {
            throw new RuntimeException('Facility API error details changed', 0, $error);
        }
    }
    expectFacilityRequest('facility_ids[]=' . $firstId);
}
foreach (['', str_repeat('a', 31), str_repeat('a', 33), str_repeat('g', 32), $firstId . "\n", 'x&api_key=ignored', 7, null, false, [], new \stdClass()] as $invalidId) {
    $facilityRequests = [];

    try {
        $team->getUsersByFacilities([$firstId, $invalidId]);
        throw new RuntimeException('Invalid facility ID was accepted');
    } catch (BadParam $error) {
        if ($facilityRequests !== [] || Route4Me::getApiKey() !== 'offline-key' || Route4Me::getBaseUrl() !== 'https://caller.invalid') {
            throw new RuntimeException('Invalid facilities reached transport or changed shared state');
        }
    }
}

$oldEnvironmentKey = getenv('ROUTE4ME_API_KEY');
putenv('ROUTE4ME_API_KEY=offline-example-key');
$facilityStatus = 200;
$facilityResponse = $memberJson;
$facilityRequests = [];
ob_start();

try {
    $exampleMembers = (static function ($firstId, $secondId) {
        $argv = ['GetUsersByFacilities.php', $firstId, $secondId];
        require __DIR__ . '/../examples/TeamManagement/GetUsersByFacilities.php';

        return $members;
    })($firstId, $secondId);
    $output = ob_get_contents();
} finally {
    ob_end_clean();
    putenv($oldEnvironmentKey === false ? 'ROUTE4ME_API_KEY' : 'ROUTE4ME_API_KEY=' . $oldEnvironmentKey);
}
if ($output !== 'Facility-filtered team response received.' . PHP_EOL) {
    throw new RuntimeException('Facility example printed unexpected output');
}
expectFacilityMembers($exampleMembers);
expectFacilityRequest('facility_ids[]=' . $firstId . '&facility_ids[]=' . $secondId, 'offline-example-key');

// Both older entry points retain their response and query behavior.
$facilityRequests = [];
expectFacilityMembers($team->getFilteredUsers('Offline &', false, '01/A'));
expectFacilityRequest('query=Offline+%26&drivers_only=0&optimization_problem_id=01%2FA');
Route4Me::setBaseUrl('');
$facilityRequests = [];
expectFacilityMembers($team->getUsers());
Route4Me::setBaseUrl('https://caller.invalid');
expectFacilityRequest('');

// Ordinary callers still receive the shared helper's original indexed-array encoding.
$facilityRequests = [];
Route4Me::makeRequst(['url' => '/ordinary', 'query' => ['facility_ids' => [$firstId, $secondId]]]);
if ($facilityRequests[0][CURLOPT_URL] !== 'https://caller.invalid/ordinary?facility_ids%5B0%5D=' . $firstId . '&facility_ids%5B1%5D=' . $secondId) {
    throw new RuntimeException('Shared query serialization changed');
}
restore_error_handler();
