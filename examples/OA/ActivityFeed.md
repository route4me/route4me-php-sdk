# OA activity reads

Set `ROUTE4ME_OA_ORIGINAL_API_KEY` to the Route4Me-user API key authorized for OA in
the environment, then run either command with explicit inputs:

```sh
php examples/OA/ActivityFeed.php all
php examples/OA/ActivityFeed.php all filters.json
php examples/OA/ActivityFeed.php event EVENT_ID
```

An optional filter file contains a JSON object, for example:

```json
{"from_ts": 0, "trim_ts": 2000000000, "offset": 0, "limit": 10, "type": "route.created", "hidden": false}
```

Omitted or null filters stay absent. Integer timestamps and pagination, string
`type`, and boolean `hidden` are passed without SDK defaults. The `hidden` list
filter selects results; neither method changes an event's visibility.

`Route4Me\OA\ActivityFeed::getActivityFeed($originalApiKey, $params)` reads
`GET https://oa.route4me.com/api/v1/feed/all`.
`getActivityEvent($originalApiKey, $eventId)` reads
`GET https://oa.route4me.com/api/v1/feed/event/{event_id}`. The ID is encoded as one
path segment; slash and dot-only IDs are rejected by the shared path helper.

Both return the complete decoded response, including `data` and `metadata`, and
retain the SDK's `ApiError` behavior. The command prints only a completion message.
The explicit key is sent only in the documented `x-original-api-key` header for
Route4Me-user authentication. Credentials never enter the URL. The configured
account key and base URL are preserved, no account Authorization header is added,
and redirects are disabled. There is no implicit account-key fallback or inferred
OA-only key/token authentication scheme.

Contracts are the published cURL [list](https://github.com/route4me/route4me-curl/blob/643121fcc1fec191296281da8d972f9c5e432346/Windows/Route4Me%20OA/Activity%20Feed/Feed_all_activity.bat)
and [event](https://github.com/route4me/route4me-curl/blob/643121fcc1fec191296281da8d972f9c5e432346/Windows/Route4Me%20OA/Activity%20Feed/Feed_activity_event.bat)
requests, plus the public [list query schema](https://github.com/route4me/route4me-json-schemas/blob/af8c169776ecf14fd9d565ba0ea411dcdae358a3/oa/Feed_all_activity_query.json)
and [event query schema](https://github.com/route4me/route4me-json-schemas/blob/af8c169776ecf14fd9d565ba0ea411dcdae358a3/oa/Feed_activity_query.json).
The executable examples establish the OA hostname; the alternate hostname in the
schema prose is not treated as an alias. Both query schemas explicitly document
`x-original-api-key` as authorization by a Route4Me key in the HTTP request header.
The historical hide/unhide request is a separate mutation and is not implemented
here. Offline tests verify request construction; they do not establish live account
permissions or service availability.
