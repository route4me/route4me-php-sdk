# Depot simulation jobs

~~~php
use Route4Me\Depot\DepotJobs;
use Route4Me\Route4Me;

Route4Me::setApiKey(getenv('ROUTE4ME_API_KEY'));
$jobs = DepotJobs::getJobs();
~~~

Use getJob($jobId) with the ID of a simulation to read its details. updateJob($id, $settings) accepts fuel_cost_per_gallon, annual_inflation and miles_per_gallon. updateDepot($id, $settings) requires a name and accepts cost_per_driver_per_hour, cost_per_vehicle_per_hour, onetime_fee and recurring_fee. Both update methods return true after a successful request and propagate SDK errors.
