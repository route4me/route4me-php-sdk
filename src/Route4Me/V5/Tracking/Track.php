<?php

namespace Route4Me\V5\Tracking;

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class Track
{
    /**
     * Retrieve vehicle tracking history as JSON from the V5 GPS endpoint.
     *
     * @param int|string $vehicleId Vehicle identifier.
     * @return mixed The complete decoded response.
     * @throws ApiError
     * @throws BadParam
     */
    public function getVehicleTrackingHistory($vehicleId)
    {
        return self::request(Endpoint::GPS, 'vehicle_id', $vehicleId);
    }

    /**
     * Read a vehicle's track using its Route4Me vehicle ID.
     *
     * @param int|string $vehicleId
     * @return mixed The complete decoded response.
     * @throws ApiError
     * @throws BadParam
     */
    public function getVehicleTrack($vehicleId)
    {
        self::validateIdentifier($vehicleId);

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::TRACKING_HISTORY_VEHICLE . Route4Me::pathSegment($vehicleId),
            'method' => 'GET',
            'HTTPHEADER' => 'Accept: application/json',
        ]);
    }

    /**
     * Export one member's tracking history as JSON.
     *
     * @param int|string $memberId Member identifier.
     * @return mixed The complete decoded response, including its data envelope.
     * @throws ApiError
     * @throws BadParam
     */
    public function exportMemberTrackingHistory($memberId)
    {
        return self::request(Endpoint::TRACKING_HISTORY_EXPORT, 'member_id', $memberId);
    }

    private static function validateIdentifier($identifier)
    {
        if ((!is_string($identifier) && !is_int($identifier)) || $identifier === '') {
            throw new BadParam('A tracking identifier must be a nonempty string or integer.');
        }
    }

    private static function request($url, $identifierField, $identifier)
    {
        self::validateIdentifier($identifier);

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => $url,
            'method' => 'GET',
            'query' => ['format' => 'json', $identifierField => $identifier],
            'HTTPHEADER' => 'Accept: application/json',
        ]);
    }
}
