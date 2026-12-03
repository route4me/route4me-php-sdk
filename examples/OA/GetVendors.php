<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Route4Me\OA\Vendors;
use Route4Me\Route4Me;

Route4Me::setApiKey(getenv('ROUTE4ME_API_KEY'));

$vendors = new Vendors();
$result = $vendors->getVendors();
Route4Me::simplePrint($result);
