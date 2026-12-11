<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Route4Me\Exception\ApiError;
use Route4Me\Route4Me;
use Route4Me\V5\AddressBook\LocationTypes;

function locationTypeUsage()
{
    fwrite(STDERR, "Set ROUTE4ME_API_KEY and run php LocationTypes.php with one of:\n"
        . "  list\n  get LOCATION_TYPE_ID\n  delete LOCATION_TYPE_ID\n"
        . "  create INPUT.json\n"
        . "  update LOCATION_TYPE_ID NAME IS_PARENT_0_OR_1 IS_CHILD_0_OR_1 [DESCRIPTION]\n");
    exit(1);
}

$apiKey = getenv('ROUTE4ME_API_KEY');
$operation = $argv[1] ?? '';
$arguments = array_slice($argv, 2);
if ($apiKey === false || $apiKey === '') {
    locationTypeUsage();
}
Route4Me::setApiKey($apiKey);
$types = new LocationTypes();

try {
    switch ($operation) {
        case 'create':
            if (count($arguments) !== 1 || !is_file($arguments[0]) || !is_readable($arguments[0])) {
                locationTypeUsage();
            }
            $contents = file_get_contents($arguments[0]);
            $params = json_decode($contents === false ? '' : $contents);
            if (!($params instanceof stdClass)) {
                throw new InvalidArgumentException('The input file must contain a JSON object.');
            }
            $result = $types->createLocationType((array)$params);
            break;
        case 'list':
            if ($arguments !== []) {
                locationTypeUsage();
            }
            $result = $types->getLocationTypes();
            break;
        case 'get':
        case 'delete':
            if (count($arguments) !== 1) {
                locationTypeUsage();
            }
            $result = $operation === 'get'
                ? $types->getLocationTypeById($arguments[0])
                : $types->deleteLocationType($arguments[0]);
            break;
        case 'update':
            if (count($arguments) < 4 || count($arguments) > 5
                || !in_array($arguments[2], ['0', '1'], true) || !in_array($arguments[3], ['0', '1'], true)
            ) {
                locationTypeUsage();
            }
            $params = ['name' => $arguments[1], 'is_parent_type' => $arguments[2] === '1', 'is_child_type' => $arguments[3] === '1'];
            if (isset($arguments[4])) {
                $params['description'] = $arguments[4];
            }
            $result = $types->updateLocationType($arguments[0], $params);
            break;
        default:
            locationTypeUsage();
    }
    // Keep response links and account details out of command-line output.
    echo 'Location type operation completed.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Location type request failed (HTTP ' . $error->getCode() . ').' . PHP_EOL);
    exit(1);
} catch (InvalidArgumentException $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
