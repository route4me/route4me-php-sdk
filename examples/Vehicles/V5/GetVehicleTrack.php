<?php

use Route4Me\V5\Vehicles\DataTypes\Vehicle;

require_once __DIR__ . '/cli.php';

runVehicleExample('VEHICLE_ID', 1, function (string $vehicleId) {
    return (new Vehicle())->getVehicleTrack(['vehicle_id' => $vehicleId]);
});
