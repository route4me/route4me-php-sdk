<?php

namespace Route4Me\Examples\TelematicsGateway;

use InvalidArgumentException;
use Route4Me\TelematicsGateway\TelematicsConnection;

require_once __DIR__ . '/_bootstrap.php';

exit(runExample(static function () {
    $apiToken = requiredEnvironment('ROUTE4ME_TELEMATICS_API_TOKEN');
    $refreshRate = positiveEnvironmentInteger('ROUTE4ME_TELEMATICS_VEHICLE_POSITION_REFRESH_RATE');
    if ($refreshRate < 60 || $refreshRate > 999) {
        throw new InvalidArgumentException('ROUTE4ME_TELEMATICS_VEHICLE_POSITION_REFRESH_RATE must be 60 to 999 seconds.');
    }
    $params = [
        'vendor_id' => positiveEnvironmentInteger('ROUTE4ME_TELEMATICS_VENDOR_ID'),
        'name' => requiredEnvironment('ROUTE4ME_TELEMATICS_CONNECTION_NAME'),
        'vehicle_position_refresh_rate' => $refreshRate,
    ];
    // Supply only the credentials required by the selected vendor.
    foreach (['account_id', 'username', 'password', 'host', 'api_key'] as $field) {
        $value = getenv('ROUTE4ME_TELEMATICS_VENDOR_' . strtoupper($field));
        if ($value !== false && $value !== '') {
            $params[$field] = $value;
        }
    }
    configureConnectionRequest();
    $result = (new TelematicsConnection())->createTelematicsConnection($apiToken, $params);
    reportResult($result, 'Connection creation');
}));
