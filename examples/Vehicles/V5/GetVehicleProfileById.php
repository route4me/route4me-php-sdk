<?php

use Route4Me\V5\Vehicles\DataTypes\VehicleProfile;

require_once __DIR__ . '/cli.php';

runVehicleExample('PROFILE_ID', 1, function (string $profileId) {
    return (new VehicleProfile())->getVehicleProfileById($profileId);
});
