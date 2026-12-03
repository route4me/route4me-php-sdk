<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Route4Me\Route4Me;
use Route4Me\TelematicsGateway\TelematicsVendor;
use Route4Me\TelematicsGateway\TelematicsVendorParameters;

Route4Me::setApiKey(getenv('ROUTE4ME_API_KEY'));

$parameters = TelematicsVendorParameters::fromArray([
    'api_token' => getenv('ROUTE4ME_TELEMATICS_API_TOKEN'),
]);

$vendors = TelematicsVendor::GetTelematicsVendors($parameters);
Route4Me::simplePrint($vendors);
