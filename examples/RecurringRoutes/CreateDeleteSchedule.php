<?php

//**********************************************************************
// Create a test Route and a Schedule, then create, update, get and
// delete the RouteSchedule. Removes only what it created.
//**********************************************************************

namespace Route4Me;

$root = realpath(dirname(__FILE__) . '/../../');
require $root . '/vendor/autoload.php';

use Route4Me\Enum\AlgorithmType;
use Route4Me\Exception\ApiError;
use Route4Me\V5\RecurringRoutes\Schedules;
use Route4Me\V5\Vehicles\DataTypes\Vehicle;

// Set the api key in the Route4me class
Route4Me::setApiKey(Constants::API_KEY);

$optimization_id = null;
$route_id = null;
$schedule_uid = null;

try {
    // create a test route
    $problem = OptimizationProblem::optimize(OptimizationProblemParams::fromArray([
        'addresses' => [
            [
                'address' => '455 S 4th St, Louisville, KY 40202',
                'lat' => 38.251698,
                'lng' => -85.757308,
                'is_depot' => true,
                'time' => 300,
            ],
            [
                'address' => '1604 PARKRIDGE PKWY, Louisville, KY, 40214',
                'lat' => 38.141598,
                'lng' => -85.793846,
                'time' => 300,
            ],
            [
                'address' => '1407 MCCOY, Louisville, KY, 40215',
                'lat' => 38.202496,
                'lng' => -85.786514,
                'time' => 300,
            ],
        ],
        'parameters' => [
            'algorithm_type' => AlgorithmType::TSP,
            'route_name' => 'Route Schedule example ' . date('Y-m-d H:i:s'),
        ],
    ]));

    $optimization_id = $problem->optimization_problem_id;

    if (!isset($problem->routes[0]->route_id)) {
        throw new ApiError('The test route was not created.');
    }
    $route_id = $problem->routes[0]->route_id;
    $member_id = $problem->routes[0]->member_id;

    // get vehicle_id
    $vehicle = new Vehicle();
    $vehicles = $vehicle->getVehiclesPaginatedList([
        'with_pagination' => true,
        'page' => 1,
        'perPage' => 1,
    ]);

    $vehicle_id = null;
    if (is_array($vehicles) && isset($vehicles[0]) && is_array($vehicles[0]) && isset($vehicles[0]['vehicle_id'])) {
        $vehicle_id = $vehicles[0]['vehicle_id'];
    }
    $vehicle = null;

    if ($vehicle_id === null) {
        throw new ApiError('There is no any vehicle.');
    }

    // create Schedule
    $schedules = new Schedules;

    $schedule = $schedules->createSchedule([
        'name' => 'The bestest schedule',
        'schedule_blacklist' => [],
        'schedule' => null,
        'timezone' => 'UTC',
    ]);
    $schedule_uid = $schedule->schedule_uid;

    // work with RouteSchedule
    $route_schedule = $schedules->createRouteSchedule([
        'route_id' => $route_id,
        'schedule_uid' => $schedule_uid,
    ]);

    $route_schedule = $schedules->updateRouteSchedule($route_id, [
        'schedule_uid' => $schedule_uid,
        'member_id' => $member_id,
        'vehicle_id' => $vehicle_id,
    ]);

    $route_schedule = $schedules->getRouteSchedule($route_id);
    print_r($route_schedule);

    // remove the schedule from the route, the route is kept
    $res = $schedules->deleteRouteSchedules($route_id);
    echo var_export($res) . PHP_EOL;
} catch (\Exception $e) {
    echo $e->getMessage() . PHP_EOL;
}

// remove the test Schedule
if ($schedule_uid !== null) {
    try {
        $schedules = new Schedules;
        $schedules->deleteSchedule($schedule_uid);
    } catch (\Exception $e) {
        echo $e->getMessage() . PHP_EOL;
    }
}

// remove the test route
if ($route_id !== null) {
    try {
        $route = new Route();
        $route->deleteRoutes($route_id);
    } catch (\Exception $e) {
        echo $e->getMessage() . PHP_EOL;
    }
}

// remove the test optimization
if ($optimization_id !== null) {
    try {
        $problem = new OptimizationProblem();
        $problem->removeOptimization([
            'optimization_problem_ids' => [$optimization_id],
            'redirect' => 0,
        ]);
    } catch (\Exception $e) {
        echo $e->getMessage() . PHP_EOL;
    }
}
