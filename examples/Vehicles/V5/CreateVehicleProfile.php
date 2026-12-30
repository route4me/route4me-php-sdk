<?php

use Route4Me\V5\Enum\VehicleSizeUnits;
use Route4Me\V5\Enum\VehicleWeightUnits;
use Route4Me\V5\Vehicles\DataTypes\VehicleProfile;

require_once __DIR__ . '/cli.php';

runVehicleExample('PROFILE_NAME', 1, function (string $name) {
    return (new VehicleProfile())->createVehicleProfile([
        'name' => $name,
        'height' => 3.5,
        'width' => 2.5,
        'length' => 16,
        'height_unit' => VehicleSizeUnits::METER,
        'width_unit' => VehicleSizeUnits::METER,
        'length_unit' => VehicleSizeUnits::METER,
        'weight' => 12000,
        'weight_unit' => VehicleWeightUnits::KILOGRAM,
        'max_weight_per_axle' => 6000,
        'max_weight_per_axle_unit' => VehicleWeightUnits::KILOGRAM,
        'is_predefined' => false,
        'is_default' => false,
    ]);
});
