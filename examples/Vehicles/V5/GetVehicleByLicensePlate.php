<?php

use Route4Me\V5\Vehicles\DataTypes\Vehicle;

require_once __DIR__ . '/cli.php';

runVehicleExample('LICENSE_PLATE', 1, function (string $plate) {
    return (new Vehicle())->getVehicleByLicensePlate(['vehicle_license_plate' => $plate]);
});
