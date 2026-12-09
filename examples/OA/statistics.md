# OA grouped statistics

Supply Unix timestamps for from_ts and trim_ts. Each reader returns the complete response, including the data series.

~~~php
use Route4Me\OA\Statistics;
use Route4Me\Route4Me;

Route4Me::setApiKey(getenv('ROUTE4ME_API_KEY'));
$result = Statistics::getCreatedRoutes($fromTs, $trimTs);
foreach ($result['data'] as $point) {
    echo $point['time'] . ' ' . $point['counter'] . PHP_EOL;
}
~~~

The other series are available through getReceivedGpsTracks(), getCreatedAnalysisSessions(), getDetectedDepots(), getCreatedRouteDestinations(), getDetectedStops() and getCreatedTelematicsConnections(). Each takes the same two timestamps.
