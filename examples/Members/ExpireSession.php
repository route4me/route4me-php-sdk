<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\Members\Member;

require __DIR__ . '/../../vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);

try {
    // Replace these identifiers with the user session to expire.
    $result = Member::expireSession([
        'session_guid' => 'YOUR_SESSION_GUID',
        'user_id' => 12345,
        'format' => 'json',
    ]);
    print_r($result);
} catch (ApiError $error) {
    echo $error->getMessage() . PHP_EOL;
}
