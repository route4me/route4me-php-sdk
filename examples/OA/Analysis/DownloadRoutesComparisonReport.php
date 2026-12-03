<?php

namespace Route4Me;

use Route4Me\OA\Analysis;

require_once __DIR__ . '/../../../vendor/autoload.php';

Route4Me::setApiKey('YOUR_API_KEY');
$analysis = new Analysis();
$report = $analysis->downloadRoutesComparisonReport('YOUR_ANALYZED_ROUTE_ID', ['format' => 'xls']);

file_put_contents('RoutesComparisonReport.xls', $report);
