<?php

use Route4Me\V5\Vehicles\DataTypes\VehicleProfile;

require_once __DIR__ . '/cli.php';

runVehicleExample('', 0, function () {
    return (new VehicleProfile())->getVehicleProfiles(['with_pagination' => true, 'page' => 1, 'perPage' => 20]);
});
