<?php

namespace Route4Me;

use Route4Me\OA\Depots;

require_once __DIR__ . '/../../vendor/autoload.php';

Route4Me::setApiKey(Constants::API_KEY);
// Replace with an OA depot identifier from your account.
$depot = (new Depots())->getDepot('YOUR_DEPOT_ID');
Route4Me::simplePrint($depot, true);
