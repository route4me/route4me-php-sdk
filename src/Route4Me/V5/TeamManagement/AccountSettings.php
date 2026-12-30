<?php

namespace Route4Me\V5\TeamManagement;

use Route4Me\Exception\ApiError;
use Route4Me\Exception\BadParam;
use Route4Me\Route4Me;
use Route4Me\V5\Enum\Endpoint;

class AccountSettings
{
    /**
     * Update geofences for the whole team. Requires an account owner or admin.
     * Pass the current check-in speed to preserve that setting.
     *
     * @param string $polygonType Either circle or rect.
     * @param int|float $sizeMetres
     * @param int|float $timeOnSite
     * @param int|float $currentCheckinSpeed
     * @return mixed The decoded response, or true on HTTP 204.
     * @throws BadParam
     * @throws ApiError
     */
    public function updateGeofence($polygonType, $sizeMetres, $timeOnSite, $currentCheckinSpeed)
    {
        if (!in_array($polygonType, ['circle', 'rect'], true)) {
            throw new BadParam('Geofence polygon type must be circle or rect.');
        }
        foreach ([$sizeMetres, $timeOnSite, $currentCheckinSpeed] as $value) {
            if (!is_int($value) && !(is_float($value) && is_finite($value))) {
                throw new BadParam('Supply numeric size, time on site and current check-in speed.');
            }
        }

        return Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::ACCOUNT_SETTINGS_DATA,
            'method' => 'PUT',
            'HTTPHEADER' => 'Content-Type: application/json',
            'body' => [
                'geofence_polygon_type' => $polygonType,
                'geofence_polygon_size' => $sizeMetres,
                'geofence_time_on_site' => $timeOnSite,
                'geofence_checkin_speed' => $currentCheckinSpeed,
            ],
        ]);
    }
}
