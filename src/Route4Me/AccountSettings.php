<?php

namespace Route4Me;

use InvalidArgumentException;
use Route4Me\Enum\Endpoint;

class AccountSettings
{
    /**
     * Update the account's geofence form fields and return the response bytes.
     */
    public static function updateGeofence(array $settings) : string
    {
        $form = [];
        foreach (['geofence_type', 'geofence_size', 'geofence_time_on_site'] as $field) {
            $value = $settings[$field] ?? null;
            if (!is_string($value) && !is_int($value) && !is_float($value)) {
                throw new InvalidArgumentException('Supply a text or numeric value for ' . $field);
            }
            $form[$field] = (string)$value;
        }

        return Route4Me::makeRequst([
            'baseUrl' => Endpoint::BASE_URL,
            'url' => Endpoint::ACCOUNT_SETTINGS,
            'method' => 'POST',
            'HTTPHEADER' => 'Content-Type: multipart/form-data',
            'body' => $form,
            'return_raw' => true,
        ]);
    }
}
