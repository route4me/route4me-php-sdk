<?php

namespace Route4Me\V5\Tracking;

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class Track
{
    /**
     * Read a vehicle's track using its 32-character Route4Me vehicle ID.
     *
     * @param string $vehicleId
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
        self::validateIdentifier($memberId);

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::TRACKING_HISTORY_EXPORT,
            'method' => 'GET',
            'query' => ['format' => 'json', 'member_id' => $memberId],
            'HTTPHEADER' => 'Accept: application/json',
        ]);
    }

    private static function validateIdentifier($identifier)
    {
        if ((!is_string($identifier) && !is_int($identifier)) || $identifier === '') {
            throw new BadParam('A tracking identifier must be a nonempty string or integer.');
        }
    }
}
