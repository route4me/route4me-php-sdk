<?php

//**********************************************************************
// Get the Route Schedule by Route ID, then remove it. The Route is kept.
//**********************************************************************

namespace Route4Me;

use Route4Me\V5\RecurringRoutes\Schedules as Schedules;

$root = realpath(dirname(__FILE__) . '/../../');
require $root . '/vendor/autoload.php';

// Set the api key in the Route4me class
Route4Me::setApiKey(Constants::API_KEY);

try {
    $schedules = new Schedules();

    $route_id = '66C2AC4A323053FF0A40FEB6918ACF5E';

    $route_schedule = $schedules->getRouteSchedule($route_id);
    print_r($route_schedule);

    $res = $schedules->deleteRouteSchedules($route_id);
    echo var_export($res) . PHP_EOL;
} catch (\Exception $e) {
    echo $e->getMessage() . PHP_EOL;
}
