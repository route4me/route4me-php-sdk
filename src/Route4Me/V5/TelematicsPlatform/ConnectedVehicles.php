<?php

namespace Route4Me\V5\TelematicsPlatform;

use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class ConnectedVehicles
{
    /**
     * Get vehicles and their last known positions for one telematics connection.
     * Uses the configured account API key and returns the full decoded response.
     *
     * @param string $connectionToken
     * @throws BadParam
     * @throws \Route4Me\Exception\ApiError
     */
    public function getVehicles($connectionToken)
    {
        if (!is_string($connectionToken) || trim($connectionToken) === '') {
            throw new BadParam('connection_token must be a non-empty string.');
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::TELEMATICS_CONNECTED_VEHICLES,
            'method' => 'GET',
            'query' => ['connection_token' => $connectionToken],
            'HTTPHEADER' => 'Accept: application/json',
        ]);
    }
}
