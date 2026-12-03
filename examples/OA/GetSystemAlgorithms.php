<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Route4Me\OA\SystemAlgorithms;
use Route4Me\Route4Me;

Route4Me::setApiKey(getenv('ROUTE4ME_API_KEY'));

$algorithms = new SystemAlgorithms();
$result = $algorithms->getSystemAlgorithms();
Route4Me::simplePrint($result);
