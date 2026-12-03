<?php

namespace Route4Me;

use Route4Me\OA\Analysis;

require_once __DIR__ . '/../../../vendor/autoload.php';

Route4Me::setApiKey('YOUR_API_KEY');
$analysis = new Analysis();
$report = $analysis->downloadReport([
    'member_id' => 'YOUR_MEMBER_ID',
    'from_ts' => 1704067200,
    'trim_ts' => 1704153600,
    'format' => 'xls',
]);

// Preserve the downloaded bytes; do not JSON-decode the spreadsheet.
file_put_contents('AnalysisReport.xls', $report);
