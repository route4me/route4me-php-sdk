# Depot API operations

`Route4Me\Depot\DepotApi` reads the published Depot simulation service on
`apps.route4me.com`. These operations are separate from OA depot administration.

- `getChannel()` returns the decoded channel response.
- `getDocumentation()` returns the complete decoded API documentation response.
- `getRoutes($depotId)` returns the complete decoded routes response for one depot.
- `deleteJob($jobId)` removes an explicitly selected job; the documented HTTP 204
  response returns `true` through the existing SDK response handling.
- `downloadJob($jobId)` returns the exact downloaded workbook bytes as a string.

Channel, documentation and job-download requests contain no account key, even
if the SDK has one configured. Routes and job-deletion requests use the configured
account key in their query. Identifiers are encoded as single path segments. All methods preserve
the caller's default host and key and propagate the SDK's normal API errors.

After installing Composer dependencies, run:

~~~sh
php examples/Depot/ReadDepotApi.php channel
php examples/Depot/ReadDepotApi.php docs
ROUTE4ME_API_KEY=... php examples/Depot/ReadDepotApi.php routes DEPOT_ID
php examples/Depot/ManageDepotJob.php download JOB_ID NEW_OUTPUT.xlsx
ROUTE4ME_API_KEY=... php examples/Depot/ManageDepotJob.php delete JOB_ID
~~~

The example confirms completion without printing account or route values. Its
`$response` variable holds the complete decoded response for application use.
The download command creates a new output file exclusively, preserves existing
files and removes its new file if the request fails. It writes downloaded bytes
without parsing them. The delete command requires an explicit job ID and changes
that job; it is not part of the reader example.
