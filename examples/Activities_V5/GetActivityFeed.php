<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Route4Me\Route4Me;
use Route4Me\V5\Activities\ActivityFeed;

$apiKey = getenv('ROUTE4ME_API_KEY');
if ($apiKey === false || trim($apiKey) === '') {
    fwrite(STDERR, 'Set ROUTE4ME_API_KEY.' . PHP_EOL);
    exit(1);
}
Route4Me::setApiKey($apiKey);

$activities = new ActivityFeed();
$options = ['limit' => 40, 'activity_type' => 'route-optimized'];
$firstPage = $activities->getActivityFeed($options);
echo 'First activity page received.' . PHP_EOL;
if (isset($firstPage['next_page_cursor']) && $firstPage['next_page_cursor'] !== '') {
    $options['start_cursor'] = $firstPage['next_page_cursor'];
    $secondPage = $activities->getActivityFeed($options);
    echo 'Second activity page received.' . PHP_EOL;
}
