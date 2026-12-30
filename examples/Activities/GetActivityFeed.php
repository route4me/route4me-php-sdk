<?php

namespace Route4Me;

use Route4Me\Enum\ActivityTypes;

require __DIR__ . '/../../vendor/autoload.php';

Route4Me::setApiKey('YOUR_API_KEY');

// Omit route_id or activity_type to retrieve a broader activity feed.
$feed = ActivityParameters::getActivityFeed([
    'route_id' => 'YOUR_ROUTE_ID',
    'activity_type' => ActivityTypes::NOTE_INSERT,
    'limit' => 10,
    'offset' => 0,
]);

Route4Me::simplePrint($feed);
