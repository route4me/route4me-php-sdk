<?php

namespace Route4Me;

use Route4Me\OA\Depots;

require_once __DIR__ . '/../../vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);
// Replace with your OA algorithm and member identifiers.
$depots = (new Depots())->getDepots(['algo_id' => 'YOUR_ALGORITHM_ID', 'member_id' => 'YOUR_MEMBER_ID']);
Route4Me::simplePrint($depots, true);
