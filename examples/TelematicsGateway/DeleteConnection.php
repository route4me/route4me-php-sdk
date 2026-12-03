<?php

namespace Route4Me\Examples\TelematicsGateway;

use Route4Me\TelematicsGateway\TelematicsConnection;

require_once __DIR__ . '/_bootstrap.php';

exit(runExample(static function () {
    $apiToken = requiredEnvironment('ROUTE4ME_TELEMATICS_API_TOKEN');
    // This explicitly identifies the existing connection to delete.
    $connectionToken = requiredEnvironment('ROUTE4ME_TELEMATICS_CONNECTION_TOKEN');
    configureConnectionRequest();
    $result = (new TelematicsConnection())->deleteTelematicsConnection($apiToken, $connectionToken);
    reportResult($result, 'Connection deletion');
}));
