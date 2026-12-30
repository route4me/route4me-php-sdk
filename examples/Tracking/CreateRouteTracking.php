<?php

namespace Route4Me;

use Route4Me\Exception\ApiError;
use Route4Me\Tracking\Track;

require __DIR__ . '/../../vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);

try {
    // Replace the example member, route and device identifiers before running.
    $result = Track::createRouteTracking([
        'member_id' => 12345,
        'route_id' => 'YOUR_ROUTE_ID',
        'course' => 0,
        'speed' => 0,
        'lat' => 40.7128,
        'lng' => -74.0060,
        'device_type' => 'android_phone',
        'device_guid' => 'YOUR_DEVICE_GUID',
    ]);
    print_r($result);
} catch (ApiError $error) {
    echo $error->getMessage() . PHP_EOL;
}
