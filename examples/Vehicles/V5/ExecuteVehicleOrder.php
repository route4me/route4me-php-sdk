<?php

use Route4Me\V5\Vehicles\DataTypes\Vehicle;

require_once __DIR__ . '/cli.php';

runVehicleExample('VEHICLE_ID LATITUDE LONGITUDE', 3, function (string $vehicleId, string $latitude, string $longitude) {
    if (!is_numeric($latitude) || abs((float) $latitude) > 90
        || !is_numeric($longitude) || abs((float) $longitude) > 180
    ) {
        throw new InvalidArgumentException('Supply a valid latitude and longitude.');
    }

    return (new Vehicle())->executeVehicleOrder([
        'vehicle_id' => $vehicleId,
        'lat' => (float) $latitude,
        'lng' => (float) $longitude,
    ]);
});
