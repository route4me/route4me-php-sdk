<?php

namespace Route4Me\V5\TelematicsPlatform;

use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class Connections
{
    /**
     * Retrieve production telematics connection accounts.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function getTelematicsConnections(string $apiToken)
    {
        return $this->request($apiToken, '');
    }

    /**
     * Retrieve the vehicles belonging to a telematics connection.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function getTelematicsConnectionVehicles(string $apiToken, string $connectionToken)
    {
        return $this->request($apiToken, '/' . rawurlencode($connectionToken) . '/vehicles');
    }

    /**
     * Retrieve the locations of a telematics connection's vehicles.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function getTelematicsVehicleLocations(string $apiToken, string $connectionToken)
    {
        return $this->request($apiToken, '/' . rawurlencode($connectionToken) . '/vehicles/locations');
    }

    /**
     * Request vehicle resynchronization for a telematics connection.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function resyncTelematicsVehicles(string $apiToken, string $connectionToken)
    {
        return $this->request($apiToken, '/' . rawurlencode($connectionToken) . '/vehicles/resync');
    }

    private function request(string $apiToken, string $path)
    {
        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::TELEMATICS_PRODUCTION_CONNECTIONS . $path,
            'method' => 'GET',
            'query' => ['api_token' => $apiToken],
            'HTTPHEADER' => 'Accept: text/html',
        ]);
    }
}
