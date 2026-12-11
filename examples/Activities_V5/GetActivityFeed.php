<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Route4Me\Route4Me;
use Route4Me\V5\Activities\ActivityFeed;

Route4Me::setApiKey(getenv('ROUTE4ME_API_KEY'));

$activities = new ActivityFeed();
$result = $activities->getActivityFeed([
    'offset' => 0,
    'limit' => 40,
    'activity_type' => 'route-optimized',
    'team' => true,
]);
Route4Me::simplePrint($result);
