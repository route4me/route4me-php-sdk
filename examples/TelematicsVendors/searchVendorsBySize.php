<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Route4Me\Route4Me;
use Route4Me\TelematicsGateway\TelematicsVendor;
use Route4Me\TelematicsGateway\TelematicsVendorParameters;

Route4Me::setApiKey(getenv('ROUTE4ME_API_KEY'));

$parameters = TelematicsVendorParameters::fromArray([
    'size' => 'global',
    'page' => 1,
    'per_page' => 10,
]);

$vendors = TelematicsVendor::GetTelematicsVendors($parameters);
Route4Me::simplePrint($vendors['data']);
