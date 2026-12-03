# Depot API readers

`Route4Me\Depot\DepotApi` reads the published Depot simulation service on
`apps.route4me.com`. These operations are separate from OA depot administration
and the Depot job operations.

- `getChannel()` returns the decoded channel response.
- `getDocumentation()` returns the complete decoded API documentation response.
- `getRoutes($depotId)` returns the complete decoded routes response for one depot.

Channel and documentation requests contain no account key, even if the SDK has
one configured. The routes request uses the configured account key in its query
and encodes the depot identifier as a single path segment. All methods preserve
the caller's default host and key and propagate the SDK's normal API errors.

After installing Composer dependencies, run:

~~~sh
php examples/Depot/ReadDepotApi.php channel
php examples/Depot/ReadDepotApi.php docs
ROUTE4ME_API_KEY=... php examples/Depot/ReadDepotApi.php routes DEPOT_ID
~~~

The example confirms completion without printing account or route values. Its
`$response` variable holds the complete decoded response for application use.
