<?php

namespace Route4Me\Examples\TelematicsGateway;

use Route4Me\Enum\Endpoint;
use Route4Me\Route4Me;
use Route4Me\TelematicsGateway\TelematicsVendor;

require_once __DIR__ . '/_bootstrap.php';

exit(runExample(static function () {
    $accountKey = requiredEnvironment('ROUTE4ME_API_KEY');
    $memberId = positiveEnvironmentInteger('ROUTE4ME_TELEMATICS_MEMBER_ID');
    Route4Me::setApiKey($accountKey);
    Route4Me::setBaseUrl(Endpoint::BASE_URL);
    $result = TelematicsVendor::RegisterTelematicsMember(['member_id' => $memberId]);
    // Use a returned api_token only in your application's secure credential storage.
    reportResult($result, 'Member registration');
}));
