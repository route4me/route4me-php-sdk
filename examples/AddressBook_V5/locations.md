# Address Book locations

Set the account API key before calling the V5 locations methods. The list and combined views accept pagination, filters and field selections in the request body.

~~~php
use Route4Me\Route4Me;
use Route4Me\V5\AddressBook\Locations;

Route4Me::setApiKey(getenv('ROUTE4ME_API_KEY'));
$page = Locations::getLocationsCombined([
    'page' => 1,
    'per_page' => 20,
    'filters' => ['search_query' => 'warehouse'],
]);
~~~

The same class provides getLocationsList(), getLocationsClustering(), getLocationsHeatmap(), getLocationsTerritories() and getLocationsExportColumns(). Pass the request fields for the operation as an associative array. Use an empty object for nested filters when required by the API.

To start an export, use exportLocations() with the desired columns, filters and format. It starts a job and returns the status response. When the server supplies tracking headers, the result includes code, data, location and x_job_id.
