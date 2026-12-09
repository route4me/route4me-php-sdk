<?php

use Route4Me\V5\Vehicles\DataTypes\VehicleProfile;

require_once __DIR__ . '/cli.php';

runVehicleExample('PROFILE_ID NEW_NAME', 2, function (string $profileId, string $name) {
    return (new VehicleProfile())->updateVehicleProfile(['vehicle_profile_id' => $profileId, 'name' => $name]);
});
