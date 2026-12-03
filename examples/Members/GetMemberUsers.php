<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\Members\Member;

if (!class_exists(Route4Me::class)) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

$apiKey = getenv('ROUTE4ME_API_KEY');
$params = [];
if (!$apiKey || count($argv) > 3) {
    fwrite(STDERR, 'Usage: ROUTE4ME_API_KEY=... php examples/Members/GetMemberUsers.php [LIMIT [OFFSET]]' . PHP_EOL);
    exit(2);
}
foreach (['limit' => 1, 'offset' => 2] as $field => $index) {
    if (isset($argv[$index])) {
        $value = filter_var($argv[$index], FILTER_VALIDATE_INT, ['options' => ['min_range' => $field === 'limit' ? 1 : 0]]);
        if ($value === false) {
            fwrite(STDERR, 'LIMIT must be positive and OFFSET must be nonnegative.' . PHP_EOL);
            exit(2);
        }
        $params[$field] = $value;
    }
}
Route4Me::setApiKey($apiKey);

try {
    $users = Member::getMemberUsers($params);
    // Process the member records without printing their account credentials.
    if (is_array($users)) {
        echo 'Member-list response received.' . PHP_EOL;
    }
} catch (ApiError $error) {
    echo 'Member-list request failed with HTTP status ' . $error->getCode() . PHP_EOL;
}
