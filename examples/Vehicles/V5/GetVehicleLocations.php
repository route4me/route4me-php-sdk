<?php

use Route4Me\V5\Vehicles\DataTypes\Vehicle;

require_once __DIR__ . '/cli.php';

runVehicleExample('VEHICLE_ID [VEHICLE_ID ...]', 1, function (string ...$vehicleIds) {
    return (new Vehicle())->getVehicleLocations(['ids' => $vehicleIds]);
}, true);
