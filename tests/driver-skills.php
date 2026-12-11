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

// All SDK and example transfers are captured without contacting the service.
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

function expectSkillsRequest(int $userId, array $body, string $baseUrl, $key = 'offline-key')
{
    if (count($GLOBALS['requests']) !== 1) {
        throw new RuntimeException('Expected one driver skills request');
    }
    $request = $GLOBALS['requests'][0];
    if ($request[CURLOPT_URL] !== 'https://wh.route4me.com/modules/api/v5.0/team/users/' . $userId
        || ($request[CURLOPT_CUSTOMREQUEST] ?? null) !== 'PATCH' || isset($request[CURLOPT_POST])
        || ($request[CURLOPT_POSTFIELDS] ?? null) !== json_encode($body)
        || !in_array('Content-Type: application/json', $request[CURLOPT_HTTPHEADER], true)
        || !in_array('Authorization: Bearer ' . $key, $request[CURLOPT_HTTPHEADER], true)
        || Route4Me::getBaseUrl() !== $baseUrl || Route4Me::getApiKey() !== 'offline-key'
    ) {
        throw new RuntimeException('Incorrect driver skills payload, authentication or shared state');
    }
}

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE | E_DEPRECATED);

$team = new TeamManagement();
// Constructor host behavior is covered separately; configure the host after it.
Route4Me::setBaseUrl('');
Route4Me::setApiKey('offline-key');
$responseCode = 200;
$responseBody = '{"member_id":17}';
$legacy = [
    'member_first_name' => 'Offline',
    'READONLY_USER' => false,
    'custom_data' => ['driver_skills' => 'ignored'],
    'unknown' => 'ignored',
];
$requests = [];
$member = $team->update(17, $legacy);
expectSkillsRequest(17, ['member_first_name' => 'Offline', 'READONLY_USER' => false], '');
if (!($member instanceof ResponseTeam) || $member->member_id !== 17) {
    throw new RuntimeException('Existing team update response changed');
}

Route4Me::setBaseUrl('https://configured.invalid');
$cases = [
    [17, ['cold chain', 'lift & gate'], 'cold chain,lift & gate'],
    [17, [3 => 'same', 9 => '技能', 12 => 'same', 15 => '', 21 => 'comma,value'], 'same,技能,same,,comma,value'],
    [PHP_INT_MAX, ['one'], 'one'],
    [17, [''], ''],
];
foreach ($cases as [$userId, $skills, $joined]) {
    $before = serialize($skills);
    $data = ['driver_skills' => $joined, 'response_only_value' => 'preserved'];
    $responseBody = json_encode(['member_id' => $userId, 'custom_data' => $data, 'READONLY_USER' => false]);
    $requests = [];
    $member = $team->addSkillsToDriver($userId, $skills);
    if (!($member instanceof ResponseTeam) || $member->member_id !== $userId
        || $member->custom_data !== $data || $member->READONLY_USER !== false || serialize($skills) !== $before) {
        throw new RuntimeException('Driver skills response hydration or caller input changed');
    }
    expectSkillsRequest($userId, ['custom_data' => ['driver_skills' => $joined]], 'https://configured.invalid');
}

foreach ([[], [null], [7], [false], [[]], [(object)[]]] as $invalidSkills) {
    $requests = [];

    try {
        $team->addSkillsToDriver(17, $invalidSkills);
        throw new RuntimeException('Invalid driver skills were accepted');
    } catch (BadParam $error) {
        if ($requests !== []) {
            throw new RuntimeException('Invalid skills reached the transport');
        }
    }
}

$responseCode = 406;
$responseBody = '{"messages":{"driver_skills":["Offline invalid skills"]}}';
$requests = [];

try {
    $team->addSkillsToDriver(17, ['one']);
    throw new RuntimeException('Driver skill API error was suppressed');
} catch (ApiError $error) {
    if ($error->getCode() !== 406 || $error->getMessage() !== 'driver_skills: Offline invalid skills'
        || $error->getSource() !== $responseBody) {
        throw new RuntimeException('Driver skill API error details changed', 0, $error);
    }
}
expectSkillsRequest(17, ['custom_data' => ['driver_skills' => 'one']], 'https://configured.invalid');

$responseCode = 200;
$responseBody = 'null';
$requests = [];

try {
    $team->addSkillsToDriver(17, ['one']);
    throw new RuntimeException('Invalid team response bypassed the existing conversion');
} catch (ApiError $error) {
    if ($error->getMessage() !== 'Can not convert result to ResponseTeam object.') {
        throw new RuntimeException('Team conversion error changed', 0, $error);
    }
}
expectSkillsRequest(17, ['custom_data' => ['driver_skills' => 'one']], 'https://configured.invalid');

// Exercise the real mutation example with explicit synthetic inputs and no record output.
$previousEnvironmentKey = getenv('ROUTE4ME_API_KEY');
putenv('ROUTE4ME_API_KEY=offline-example-key');
$responseBody = '{"member_id":17,"custom_data":{"driver_skills":"one,two"}}';
$requests = [];
ob_start();

try {
    $exampleMember = (static function () {
        $argv = ['AddSkillsToDriver.php', '17', 'one', 'two'];
        require __DIR__ . '/../examples/TeamManagement/AddSkillsToDriver.php';

        return $member;
    })();
    $output = ob_get_contents();
} finally {
    ob_end_clean();
    putenv($previousEnvironmentKey === false ? 'ROUTE4ME_API_KEY' : 'ROUTE4ME_API_KEY=' . $previousEnvironmentKey);
}
if ($output !== 'Driver skills update response received.' . PHP_EOL
    || !($exampleMember instanceof ResponseTeam) || $exampleMember->custom_data !== ['driver_skills' => 'one,two']) {
    throw new RuntimeException('Driver skills example output or result changed');
}
expectSkillsRequest(17, ['custom_data' => ['driver_skills' => 'one,two']], 'https://configured.invalid', 'offline-example-key');

// The existing update whitelist still excludes custom_data after the new operation.
Route4Me::setBaseUrl('');
$requests = [];
$team->update(17, $legacy);
expectSkillsRequest(17, ['member_first_name' => 'Offline', 'READONLY_USER' => false], '');
Route4Me::setBaseUrl('https://configured.invalid');
$requests = [];
Route4Me::makeRequst(['url' => '/subsequent']);
if (count($requests) !== 1 || $requests[0][CURLOPT_URL] !== 'https://configured.invalid/subsequent') {
    throw new RuntimeException('Driver skill updates changed a later request');
}
restore_error_handler();
