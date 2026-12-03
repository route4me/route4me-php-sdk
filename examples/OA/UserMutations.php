<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\Admins;
use Route4Me\OA\Affiliates;
use Route4Me\OA\ApiKeys;
use Route4Me\OA\Participants;
use Route4Me\OA\UserVendors;
use Route4Me\Route4Me;

// Set R4M_API_KEY for account operations; set R4M_OA_AUTH_TOKEN for keys commands.
// Run php examples/OA/UserMutations.php with one explicit command:
// affiliates create FIELDS_JSON_FILE | affiliates active ID true|false
// admins create FIELDS_JSON_FILE | admins active ID true|false
// participants create FIELDS_JSON_FILE | participants active ID true|false
// participants connection-create PARTICIPANT_ID FIELDS_JSON_FILE
// participants connection-delete PARTICIPANT_ID CONNECTION_ID
// participants draw START LENGTH DRAW | participants connections-draw START LENGTH DRAW
// vendors create FIELDS_JSON_FILE | vendors active ID true|false
// keys list [OFFSET [LIMIT]] | keys create USER_ID
// Keep passwords and connection credentials in private JSON input files.
// Draw commands read table pages; create, active and connection-delete change data.
$resource = $argv[1] ?? '';
$action = $argv[2] ?? '';
$command = $resource . ':' . $action;
$arguments = array_slice($argv, 3);
$commands = [
    'affiliates:create' => ['createAffiliate', [1]],
    'affiliates:active' => ['setAffiliateActive', [2]],
    'admins:create' => ['createAdmin', [1]],
    'admins:active' => ['setAdminActive', [2]],
    'participants:create' => ['createParticipant', [1]],
    'participants:active' => ['setParticipantActive', [2]],
    'participants:connection-create' => ['createTelematicsConnection', [2]],
    'participants:connection-delete' => ['deleteTelematicsConnection', [2]],
    'participants:draw' => ['drawParticipants', [3]],
    'participants:connections-draw' => ['drawTelematicsConnections', [3]],
    'vendors:create' => ['createVendor', [1]],
    'vendors:active' => ['setVendorActive', [2]],
    'keys:list' => ['getApiKeys', [0, 1, 2]],
    'keys:create' => ['createApiKey', [1]],
];
if (!isset($commands[$command]) || !in_array(count($arguments), $commands[$command][1], true)) {
    fwrite(STDERR, 'Supply an explicit command and arguments listed in this example.' . PHP_EOL);
    exit(2);
}
if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

try {
    if ($resource === 'keys') {
        $client = new ApiKeys(getenv('R4M_OA_AUTH_TOKEN'));
    } else {
        $apiKey = getenv('R4M_API_KEY');
        if ($apiKey === false || trim($apiKey) === '') {
            throw new BadParam('An account API key is required.');
        }
        Route4Me::setApiKey($apiKey);
        $classes = ['affiliates' => Affiliates::class, 'admins' => Admins::class, 'participants' => Participants::class, 'vendors' => UserVendors::class];
        $class = $classes[$resource];
        $client = new $class();
    }
    if (($action === 'create' && $resource !== 'keys') || $action === 'connection-create') {
        $index = $action === 'connection-create' ? 1 : 0;
        if (!is_file($arguments[$index]) || !is_readable($arguments[$index])) {
            throw new BadParam('A readable JSON file is required.');
        }
        $fields = json_decode(file_get_contents($arguments[$index]), false, 512, JSON_THROW_ON_ERROR);
        if (!is_object($fields)) {
            throw new BadParam('The JSON input must be an object.');
        }
        $arguments[$index] = $fields;
    } elseif ($action === 'active') {
        if (!in_array($arguments[1], ['true', 'false'], true)) {
            throw new BadParam('Use an explicit true or false active state.');
        }
        $arguments[1] = $arguments[1] === 'true';
    } elseif ($action === 'draw' || $action === 'connections-draw' || $command === 'keys:list') {
        $fieldNames = $command === 'keys:list' ? ['offset', 'limit'] : ['start', 'length', 'draw'];
        $fields = [];
        foreach ($arguments as $index => $argument) {
            $number = filter_var($argument, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($number === false) {
                throw new BadParam('Pagination arguments must be nonnegative integers.');
            }
            $fields[$fieldNames[$index]] = $number;
        }
        $arguments = [$fields];
    }
    $result = call_user_func_array([$client, $commands[$command][0]], $arguments);
    // Consume $result in your application without logging credentials or account data.
    echo 'OA request completed.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'OA request failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
} catch (BadParam | JsonException $error) {
    fwrite(STDERR, 'Check the required environment credential and explicit command arguments.' . PHP_EOL);
    exit(2);
}
