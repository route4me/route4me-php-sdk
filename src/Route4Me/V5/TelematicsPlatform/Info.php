<?php

namespace Route4Me\V5\TelematicsPlatform;

use InvalidArgumentException;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class Info
{
    /**
     * Retrieve information for a production telematics vehicle.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function getTelematicsVehicle(string $apiToken, string $vehicleId)
    {
        return $this->request($apiToken, $this->vehiclePath($vehicleId));
    }

    /**
     * Retrieve tracking information for a production telematics vehicle.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function getTelematicsVehicleTracking(string $apiToken, string $vehicleId)
    {
        return $this->request($apiToken, $this->vehiclePath($vehicleId) . '/track');
    }

    /**
     * Retrieve information for production telematics vehicles.
     * @return array
     * @throws \Route4Me\Exception\ApiError
     */
    public function getTelematicsVehicles(string $apiToken)
    {
        return $this->request($apiToken, '/vehicles');
    }

    private function vehiclePath(string $vehicleId)
    {
        if (trim($vehicleId) === '') {
            throw new InvalidArgumentException('A vehicle ID is required.');
        }

        return '/vehicle/' . rawurlencode($vehicleId);
    }

    private function request(string $apiToken, string $path)
    {
        if (trim($apiToken) === '') {
            throw new InvalidArgumentException('An API token is required.');
        }

        return Route4Me::makeRequst([
            'baseUrl' => Endpoint::TELEMATICS_PRODUCTION_INFO . $path . '?'
                . http_build_query(['api_token' => $apiToken], '', '&', PHP_QUERY_RFC3986),
            'method' => 'GET',
            'include_api_key' => false,
            'HTTPHEADER' => 'Accept: text/html',
        ]);
    }
}
