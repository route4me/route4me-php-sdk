<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\Admins;
use Route4Me\Route4Me;

// Set R4M_API_KEY in the environment, then choose one operation:
// php examples/OA/Admins.php list
// php examples/OA/Admins.php active
// php examples/OA/Admins.php get ADMIN_ID
// php examples/OA/Admins.php update ADMIN_ID FIELDS_JSON_FILE
// The update file contains a JSON object using only the desired published fields:
// website, last_name, password, is_active, phone_number, first_name, locale,
// timezone and company_name. Keep any password in that private input file.
$apiKey = getenv('R4M_API_KEY');
$operation = $argv[1] ?? '';
$arguments = array_slice($argv, 2);
$argumentCounts = ['list' => 0, 'active' => 0, 'get' => 1, 'update' => 2];
if ($apiKey === false || trim($apiKey) === '' || !isset($argumentCounts[$operation])
    || count($arguments) !== $argumentCounts[$operation]) {
    fwrite(STDERR, 'Set R4M_API_KEY and choose list, active, get ID, or update ID FIELDS_JSON_FILE.' . PHP_EOL);
    exit(2);
}
if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}
Route4Me::setApiKey($apiKey);
$admins = new Admins();

try {
    switch ($operation) {
        case 'list':
            $result = $admins->getAdmins();
            break;
        case 'active':
            $result = $admins->getActiveAdmins();
            break;
        case 'get':
            $result = $admins->getAdmin($arguments[0]);
            break;
        case 'update':
            if (!is_file($arguments[1]) || !is_readable($arguments[1])) {
                throw new BadParam('The administrator JSON file must be readable.');
            }
            $params = json_decode(file_get_contents($arguments[1]), false, 512, JSON_THROW_ON_ERROR);
            if (!is_object($params)) {
                throw new BadParam('The administrator JSON file must contain an object.');
            }
            $result = $admins->updateAdmin($arguments[0], $params);
            break;
    }
    // Use $result in your application; it can contain personal account details.
    echo 'Administrator request completed.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Administrator request failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
} catch (BadParam | JsonException $error) {
    fwrite(STDERR, 'Invalid administrator request input.' . PHP_EOL);
    exit(2);
}
