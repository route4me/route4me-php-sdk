# Depot API operations

`Route4Me\Depot\DepotApi` reads the published Depot simulation service on
`apps.route4me.com`. These operations are separate from OA depot administration.

- `getChannel()` returns the decoded channel response.
- `getDocumentation()` returns the complete decoded API documentation response.
- `getRoutes($depotId)` returns the complete decoded routes response for one depot.
- `deleteJob($jobId)` removes an explicitly selected job; the documented HTTP 204
  response returns `true` through the existing SDK response handling.
- `downloadJob($jobId)` returns the exact downloaded workbook bytes as a string.
- `createSimulation($depotsCsv, $locationsCsv, $fields)` submits two local CSV files
  to the published optimization simulation operation, without polling the job.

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

## Submit a simulation

Set `ROUTE4ME_API_KEY` in the environment and run with explicit input files:

~~~sh
php examples/Depot/CreateSimulation.php DEPOTS.csv LOCATIONS.csv [SETTINGS.json]
~~~

This submits a new simulation job. Both uploads must be readable local regular
files; remote URLs and stream wrappers are rejected. Files are uploaded unchanged,
with only their basename in the multipart filename. The caller retains its files.

The optional settings file is a JSON object whose values are strings. Supported
keys are `fuel`, `miles`, `work_days`, `cost_per_vehicle_per_hour`,
`cost_per_driver_per_hour`, `labor_peak_season`, `hours`, `drivers`, `avg_time`,
`peak_season_start`, `peak_season_stop`, `vehicle_cost_per_time_period`,
`departure_day`, `departure_time` and `name`. For example, `{"fuel":"0.000","name":""}`
retains both the numeric spelling and empty name. Omitted settings stay absent;
the SDK does not invent simulation defaults or parse the CSV contents.

The request is a POST to `https://apps.route4me.com/depots/api/v0.1/optimization/`.
Every multipart name has the `simulation.` prefix: `simulation.depots`,
`simulation.locations`, `simulation.api_key` and `simulation.<setting>`.
Authentication is confined to the form body; the URL has no credentials, no
automatic account Authorization header is added, and redirects are disabled.
The configured host and key remain unchanged.

The complete JSON response is returned, including the recorded `result.job`
identifier. Non-JSON response bytes are preserved. Errors use the normal SDK
`ApiError` behavior. The CLI prints only a completion message and returns nonzero
on an invalid input or failed request; its `$response` is available for application use.

This exact multipart shape is corroborated by the published
[cURL request](https://github.com/route4me/route4me-curl/blob/ab02ec55cdd1eb55d83c3201112d8ae4fdf2989f/Windows/Depot%20API/optimization_simulation_create.bat)
and [C++ implementation](https://github.com/route4me/route4me-cpp-sdk/blob/d0249a496f3c1da79fa115a5895ca465c4cf4790/src/route4me.cpp).
The [captured response](https://github.com/route4me/route4me-curl/blob/643121fcc1fec191296281da8d972f9c5e432346/Windows/Depot%20API/optimization_simulation_create_RESPONSE.json)
records the job envelope. It does not establish a different `optimization_id`/`routes`
request variant. Hosted PHP 7.4–8.5 checks intercept the operation and CLI in-process;
they submit no job and do not establish live service acceptance.
