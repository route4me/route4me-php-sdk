<?php

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\OA\Affiliates;
use Route4Me\Route4Me;

// Set R4M_API_KEY in the environment, then choose one operation:
// php examples/OA/Affiliates.php list [LIMIT]
// php examples/OA/Affiliates.php active
// php examples/OA/Affiliates.php get AFFILIATE_ID
// php examples/OA/Affiliates.php update AFFILIATE_ID FIELDS_JSON_FILE
// The update file contains a JSON object using only the desired published fields:
// is_active, company_name, first_name, phone_number, email, website and last_name.
$apiKey = getenv('R4M_API_KEY');
$operation = $argv[1] ?? '';
$arguments = array_slice($argv, 2);
$argumentCounts = ['list' => [0, 1], 'active' => [0], 'get' => [1], 'update' => [2]];
if ($apiKey === false || trim($apiKey) === '' || !isset($argumentCounts[$operation])
    || !in_array(count($arguments), $argumentCounts[$operation], true)) {
    fwrite(STDERR, 'Set R4M_API_KEY and choose list [LIMIT], active, get ID, or update ID FIELDS_JSON_FILE.' . PHP_EOL);
    exit(2);
}
if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}
Route4Me::setApiKey($apiKey);
$affiliates = new Affiliates();

try {
    switch ($operation) {
        case 'list':
            $params = [];
            if (isset($arguments[0])) {
                $limit = filter_var($arguments[0], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
                if ($limit === false) {
                    throw new BadParam('The limit must be a nonnegative integer.');
                }
                $params['limit'] = $limit;
            }
            $result = $affiliates->getAffiliates($params);
            break;
        case 'active':
            $result = $affiliates->getActiveAffiliates();
            break;
        case 'get':
            $result = $affiliates->getAffiliate($arguments[0]);
            break;
        case 'update':
            if (!is_file($arguments[1]) || !is_readable($arguments[1])) {
                throw new BadParam('The affiliate JSON file must be readable.');
            }
            $params = json_decode(file_get_contents($arguments[1]), false, 512, JSON_THROW_ON_ERROR);
            if (!is_object($params)) {
                throw new BadParam('The affiliate JSON file must contain an object.');
            }
            $result = $affiliates->updateAffiliate($arguments[0], $params);
            break;
    }
    // Use $result in your application; it can contain personal account details.
    echo 'Affiliate request completed.' . PHP_EOL;
} catch (ApiError $error) {
    fwrite(STDERR, 'Affiliate request failed with HTTP status ' . $error->getCode() . PHP_EOL);
    exit(1);
} catch (BadParam | JsonException $error) {
    fwrite(STDERR, 'Invalid affiliate request input.' . PHP_EOL);
    exit(2);
}
