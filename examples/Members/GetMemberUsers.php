<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\Members\Member;

require_once __DIR__ . '/../../vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);

try {
    $users = Member::getMemberUsers();
    // Process the member records without printing their account credentials.
    if (is_array($users)) {
        echo 'Member-list response received.' . PHP_EOL;
    }
} catch (ApiError $error) {
    echo 'Member-list request failed with HTTP status ' . $error->getCode() . PHP_EOL;
}
