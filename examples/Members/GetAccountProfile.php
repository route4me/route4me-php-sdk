<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\V5\AccountProfile;

require_once __DIR__ . '/../../vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);

try {
    $profile = AccountProfile::getAccountProfile();
    // The profile can contain credentials, so display only these fields.
    if (is_array($profile)) {
        echo 'Member ID: ' . ($profile['member_id'] ?? '') . PHP_EOL;
        echo 'Preferred units: ' . ($profile['preferred_units'] ?? '') . PHP_EOL;
    }
} catch (ApiError $error) {
    echo 'Profile request failed with HTTP status ' . $error->getCode() . PHP_EOL;
}
