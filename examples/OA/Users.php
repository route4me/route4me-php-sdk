<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\Devices;
use Route4Me\OA\Participants;
use Route4Me\OA\UserVendors;
use Route4Me\Route4Me;

// Set R4M_API_KEY, then run php examples/OA/Users.php with one command:
// devices list | devices member MEMBER_ID | devices get DEVICE_ID
// devices track DEVICE_ID | devices stop DEVICE_ID TIMESTAMP
// participants list | participants inactive | participants get PARTICIPANT_ID
// participants connections [LIMIT [OFFSET]]
// participants connection PARTICIPANT_ID CONNECTION_ID
// participants register FIELDS_JSON_FILE
// participants update PARTICIPANT_ID FIELDS_JSON_FILE
// participants rename PARTICIPANT_ID CONNECTION_ID NAME
// vendors list | vendors active | vendors get VENDOR_USER_ID
// vendors update VENDOR_USER_ID FIELDS_JSON_FILE
// JSON files contain the fields documented by each SDK method. Keep passwords
// in the private input file. Responses can contain credentials and personal data.
$apiKey = getenv('R4M_API_KEY');
$resource = $argv[1] ?? '';
$operation = $argv[2] ?? '';
$command = $resource . ':' . $operation;
$arguments = array_slice($argv, 3);
$commands = [
    'devices:list' => ['getDevices', [0]],
    'devices:member' => ['getMemberDevices', [1]],
    'devices:get' => ['getDevice', [1]],
    'devices:track' => ['getDeviceTrack', [1]],
    'devices:stop' => ['getDeviceStop', [2]],
    'participants:list' => ['getParticipants', [0]],
    'participants:inactive' => ['getInactiveParticipants', [0]],
    'participants:get' => ['getParticipant', [1]],
    'participants:connections' => ['getTelematicsConnections', [0, 1, 2]],
    'participants:connection' => ['getTelematicsConnection', [2]],
    'participants:register' => ['registerParticipant', [1]],
    'participants:update' => ['updateParticipant', [2]],
    'participants:rename' => ['renameTelematicsConnection', [3]],
    'vendors:list' => ['getVendors', [0]],
    'vendors:active' => ['getActiveVendors', [0]],
    'vendors:get' => ['getVendor', [1]],
    'vendors:update' => ['updateVendor', [2]],
];
if ($apiKey === false || trim($apiKey) === '' || !isset($commands[$command])
    || !in_array(count($arguments), $commands[$command][1], true)) {
    fwrite(STDERR, 'Set R4M_API_KEY and supply a devices, participants or vendors command listed in this example.' . PHP_EOL);
    exit(2);
}
if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}
Route4Me::setApiKey($apiKey);
$resources = ['devices' => new Devices(), 'participants' => new Participants(), 'vendors' => new UserVendors()];

try {
    if ($command === 'participants:connections') {
        $params = [];
        foreach ($arguments as $index => $argument) {
            $value = filter_var($argument, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($value === false) {
                throw new BadParam('Limit and offset must be nonnegative integers.');
            }
            $params[$index === 0 ? 'limit' : 'offset'] = $value;
        }
        $arguments = [$params];
    } elseif ($operation === 'register' || $operation === 'update') {
        $index = $operation === 'register' ? 0 : 1;
        if (!is_file($arguments[$index]) || !is_readable($arguments[$index])) {
            throw new BadParam('The input JSON file must be readable.');
        }
        $params = json_decode(file_get_contents($arguments[$index]), false, 512, JSON_THROW_ON_ERROR);
        if (!is_object($params)) {
            throw new BadParam('The input JSON file must contain an object.');
        }
        $arguments[$index] = $params;
    }
    $result = call_user_func_array([$resources[$resource], $commands[$command][0]], $arguments);
    // Consume $result in your application without logging credentials or account details.
    echo 'OA user request completed.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'OA user request failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
} catch (BadParam | JsonException $error) {
    fwrite(STDERR, 'Invalid OA user request input.' . PHP_EOL);
    exit(2);
}
