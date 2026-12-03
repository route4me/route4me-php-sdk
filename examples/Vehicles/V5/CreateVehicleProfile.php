<?php

use Route4Me\V5\Enum\VehicleSizeUnits;
use Route4Me\V5\Vehicles\DataTypes\VehicleProfile;

require_once __DIR__ . '/cli.php';

runVehicleExample('PROFILE_NAME', 1, function (string $name) {
    return (new VehicleProfile())->createVehicleProfile([
        'name' => $name,
        'height' => 3.5,
        'width' => 2.5,
        'length' => 16,
        'height_units' => VehicleSizeUnits::METER,
        'width_units' => VehicleSizeUnits::METER,
        'length_units' => VehicleSizeUnits::METER,
        'is_predefined' => false,
        'is_default' => false,
    ]);
});
