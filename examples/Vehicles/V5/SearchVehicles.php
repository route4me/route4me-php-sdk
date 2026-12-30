<?php

use Route4Me\V5\Vehicles\DataTypes\Vehicle;

require_once __DIR__ . '/cli.php';

runVehicleExample('LATITUDE LONGITUDE VEHICLE_ID [VEHICLE_ID ...]', 3, function (string $latitude, string $longitude, string ...$vehicleIds) {
    if (!is_numeric($latitude) || abs((float)$latitude) > 90
        || !is_numeric($longitude) || abs((float)$longitude) > 180
    ) {
        throw new InvalidArgumentException('Supply a valid latitude and longitude.');
    }

    return (new Vehicle())->searchVehicles([
        'vehicle_ids' => $vehicleIds,
        'lat' => (float)$latitude,
        'lng' => (float)$longitude,
    ]);
}, true);
