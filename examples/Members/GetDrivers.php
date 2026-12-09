<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\Members\Member;

require_once __DIR__ . '/../../vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);

try {
    $drivers = Member::getDrivers();
    // Process the decoded driver records without printing personal account data.
    if (is_array($drivers)) {
        echo 'Driver-list response received.' . PHP_EOL;
    }
} catch (ApiError $error) {
    echo 'Driver-list request failed with HTTP status ' . $error->getCode() . PHP_EOL;
}
