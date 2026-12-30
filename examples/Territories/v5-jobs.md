# V5 territories

An automatic territory job requires **at least 200 addresses**. The API rejects shorter lists. Give each address a unique positive integer `id`, starting at 1. An ID of 0 can cause a job to fail after the API accepts it.

Start with your own `$locations` array of latitude and longitude pairs. Build a list with a separate counter so zero-based or sparse PHP array keys cannot become address IDs.

~~~php
use Route4Me\Route4Me;
use Route4Me\V5\Territories\Territories;

if (count($locations) < 200) {
    throw new \InvalidArgumentException('Supply at least 200 addresses.');
}

$addresses = [];
$nextId = 1;
foreach ($locations as $location) {
    $addresses[] = [
        'id' => $nextId++,
        'lat' => $location['lat'],
        'lng' => $location['lng'],
    ];
}

Route4Me::setApiKey(getenv('ROUTE4ME_API_KEY'));
$job = Territories::createJob($addresses);
~~~

The optional `createJob()` arguments default to mode `0` and an empty `params` array.

Pass the returned job identifier to `getJobStatus($jobId)`. Poll again only while the response is `{"status":"processing"}`. When the job finishes, the SDK follows the redirect and returns the result itself, without a `status` field. Stop polling and use that result directly. There is no success status to wait for and no need to call `getJobResult($jobId)` again. A failed job raises `Route4Me\Exception\ApiError`.

`getTerritories()` lists territories with address details. Pass `false` to request the listing without addresses.
