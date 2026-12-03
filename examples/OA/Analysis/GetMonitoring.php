<?php

namespace Route4Me;

use Route4Me\OA\Analysis;

require_once __DIR__ . '/../../../vendor/autoload.php';

Route4Me::setApiKey('YOUR_API_KEY');
$analysis = new Analysis();
$response = $analysis->getMonitoring([
    'start' => 0,
    'length' => 10,
    'ts_from' => 1704067200,
    'ts_to' => 1704153600,
]);

Route4Me::simplePrint($response, true);
