<?php

namespace Route4Me;

use Route4Me\OA\Analysis;

require_once __DIR__ . '/../../../vendor/autoload.php';

Route4Me::setApiKey('YOUR_API_KEY');
$analysis = new Analysis();
$response = $analysis->getOriginalRouteSummary('YOUR_ORIGINAL_ROUTE_ID', [
    'show_savings' => true,
    'show_business_summary' => true,
    'show_location_analysis_summary' => true,
    'show_location_analysis' => true,
    'show_detailed_routes_analysis' => true,
]);

Route4Me::simplePrint($response, true);
