<?php

use Route4Me\V5\Vehicles\DataTypes\Vehicle;

require_once __DIR__ . '/cli.php';

runVehicleExample('VEHICLE_ID LICENSE_PLATE MEMBER_ID', 3, function (string $vehicleId, string $plate, string $memberId) {
    return (new Vehicle())->createTemporaryVehicle([
        'vehicle_id' => $vehicleId,
        'vehicle_license_plate' => $plate,
        'assigned_member_id' => $memberId,
        'expires_at' => time() + 3600,
        'force_assignment' => false,
    ]);
});
