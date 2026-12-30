<?php

namespace Route4Me\Examples\TelematicsGateway;

use Route4Me\TelematicsGateway\TelematicsConnection;

require_once __DIR__ . '/_bootstrap.php';

exit(runExample(static function () {
    $apiToken = requiredEnvironment('ROUTE4ME_TELEMATICS_API_TOKEN');
    $connectionToken = requiredEnvironment('ROUTE4ME_TELEMATICS_CONNECTION_TOKEN');
    configureConnectionRequest();
    $result = (new TelematicsConnection())->getTelematicsConnection($apiToken, $connectionToken);
    reportResult($result, 'Connection lookup');
}));
