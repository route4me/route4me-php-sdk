# V5 territories

Use the configured account key to start an automatic territory job for an array of addresses. Each address has an id, lat and lng.

~~~php
use Route4Me\Route4Me;
use Route4Me\V5\Territories\Territories;

Route4Me::setApiKey(getenv('ROUTE4ME_API_KEY'));
$job = Territories::createJob($addresses);
~~~

Pass the job identifier returned by the service to getJobStatus($jobId) and getJobResult($jobId). createJob() also accepts a mode and a params array. The default mode is 0 and params defaults to an empty array.

getTerritories() lists territories with address details. Pass false to request the listing without addresses.
