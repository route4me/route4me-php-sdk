<?php

namespace Route4Me;

use ArgumentCountError;
use ErrorException;
use ReflectionClass;
use Route4Me\V5\AddressBook\AssignedTo;
use Route4Me\V5\AddressBook\ScheduleItem;
use Route4Me\V5\AddressBook\UpdateAddress;
use RuntimeException;
use stdClass;
use TypeError;

require_once __DIR__ . '/../src/Route4Me/Common.php';
require_once __DIR__ . '/../src/Route4Me/V5/AddressBook/AssignedTo.php';
require_once __DIR__ . '/../src/Route4Me/V5/AddressBook/ScheduleItem.php';
require_once __DIR__ . '/../src/Route4Me/V5/AddressBook/ResponseAddress.php';
require_once __DIR__ . '/../src/Route4Me/V5/AddressBook/UpdateAddress.php';

set_error_handler(static function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_WARNING | E_NOTICE);

foreach ([[15, 15], [0, 0], ['15', 15], [15.0, 15], [true, 1], [false, 0]] as [$input, $expected]) {
    $address = new UpdateAddress($input);
    if ($address->service_time !== $expected || $address->toArray() !== ['service_time' => $expected]) {
        throw new RuntimeException('Scalar service time behavior changed');
    }
}

foreach ([null, 'invalid', new stdClass()] as $input) {
    try {
        new UpdateAddress($input);
    } catch (TypeError $error) {
        continue;
    }

    throw new RuntimeException('Unsupported scalar input was accepted');
}

try {
    new UpdateAddress();
    throw new RuntimeException('Missing constructor argument was accepted');
} catch (ArgumentCountError $error) {
}

$reflection = new ReflectionClass(UpdateAddress::class);
if ($reflection->getConstructor()->getParameters()[0]->getName() !== 'service_time') {
    throw new RuntimeException('The service_time parameter name changed');
}
if (PHP_VERSION_ID >= 80000 && $reflection->newInstanceArgs(['service_time' => 15])->service_time !== 15) {
    throw new RuntimeException('Named service_time argument failed');
}

$existingSchedule = new ScheduleItem(['enable' => true, 'mode' => 'monthly', 'monthly' => ['every' => 2]]);
$existingAssignment = new AssignedTo(['member_id' => 7, 'member_first_name' => 'Morgan']);
$constructors = [
    'constructor' => static function ($params) {
        return new UpdateAddress($params);
    },
    'factory' => static function ($params) {
        return UpdateAddress::fromArray($params);
    },
];

foreach ($constructors as $name => $create) {
    $address = $create(['address_1' => '123 Example Street']);
    if ($address->address_1 !== '123 Example Street' || $address->service_time !== null) {
        throw new RuntimeException('Partial address hydration failed for ' . $name);
    }

    $address = $create([
        'address_1' => '123 Example Street',
        'service_time' => 0,
        'eligible_pickup' => false,
        'address_custom_data' => ['reference' => 'offline'],
        'schedule' => [
            ['enable' => false, 'mode' => 'monthly', 'monthly' => ['every' => 1]],
            $existingSchedule,
        ],
        'assigned_to' => ['member_id' => 42, 'member_first_name' => 'Jordan'],
        'unknown_field' => 'ignored',
    ]);
    if (!($address instanceof UpdateAddress) || $address->service_time !== 0 || $address->eligible_pickup !== false) {
        throw new RuntimeException('Scalar field hydration failed for ' . $name);
    }
    if ($address->address_custom_data !== ['reference' => 'offline'] || property_exists($address, 'unknown_field')) {
        throw new RuntimeException('Address field filtering changed for ' . $name);
    }
    if (count($address->schedule) !== 2 || !($address->schedule[0] instanceof ScheduleItem)
        || $address->schedule[0]->enable !== false || $address->schedule[0]->monthly !== ['every' => 1]
        || $address->schedule[1] !== $existingSchedule) {
        throw new RuntimeException('Schedule hydration failed for ' . $name);
    }
    if (!($address->assigned_to instanceof AssignedTo) || $address->assigned_to->member_id !== 42
        || $address->assigned_to->member_first_name !== 'Jordan') {
        throw new RuntimeException('Assignment hydration failed for ' . $name);
    }
    $payload = $address->toArray();
    if ($payload['service_time'] !== 0 || $payload['eligible_pickup'] !== false) {
        throw new RuntimeException('Zero or false fields were lost for ' . $name);
    }

    $address = $create(['assigned_to' => $existingAssignment]);
    if ($address->assigned_to !== $existingAssignment) {
        throw new RuntimeException('Existing assignment was changed by ' . $name);
    }
}

restore_error_handler();
