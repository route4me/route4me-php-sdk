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
     * Pass the current check-in speed to preserve that setting. All numeric
     * fields must be non-negative integers. The service can return HTTP 200
     * with unchanged settings when the account lacks permission.
     *
     * @param string $polygonType Either circle or rect.
     * @param int $sizeMetres Polygon size in metres.
     * @param int $timeOnSite Time on site in seconds.
     * @param int $currentCheckinSpeed Miles per hour, even for metric accounts.
     * @return array The confirmed settings, including any additional response fields.
     * @throws BadParam
     * @throws ApiError If the request fails or the returned settings differ.
     */
    public function updateGeofence($polygonType, $sizeMetres, $timeOnSite, $currentCheckinSpeed)
    {
        if (!in_array($polygonType, ['circle', 'rect'], true)) {
            throw new BadParam('Geofence polygon type must be circle or rect.');
        }
        foreach ([$sizeMetres, $timeOnSite, $currentCheckinSpeed] as $value) {
            if (!is_int($value) || $value < 0) {
                throw new BadParam('Geofence size, time on site and check-in speed must be non-negative integers.');
            }
        }

        $settings = [
            'geofence_polygon_type' => $polygonType,
            'geofence_polygon_size' => $sizeMetres,
            'geofence_time_on_site' => $timeOnSite,
            'geofence_checkin_speed' => $currentCheckinSpeed,
        ];
        $response = Route4Me::makeRequst([
            'baseUrl' => '',
            'url' => Endpoint::ACCOUNT_SETTINGS_DATA,
            'method' => 'PUT',
            'HTTPHEADER' => 'Content-Type: application/json',
            'body' => $settings,
        ]);
        foreach ($settings as $field => $expected) {
            $actual = $response[$field] ?? null;
            $matches = is_int($expected) ? is_numeric($actual) && $actual == $expected : $actual === $expected;
            if (!$matches) {
                throw new ApiError('The account did not confirm ' . $field . '. Check team permissions.', $response === true ? 204 : 200);
            }
        }

        return $response;
    }
}
