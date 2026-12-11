# Assign an optimization profile to an order group

Set `R4M_API_KEY` in your environment, install the SDK dependencies, and run:

```sh
php examples/OrderQueries/AssignOptimizationProfile.php PROFILE_ID GROUP_ID
```

Both arguments must be explicit, nonempty identifiers from your account. This
operation changes the optimization profile assigned to the selected order group.
It sends `group_id` and `optimization_profile_id` as JSON strings in a POST to
`/orders/aggregation/assign-optimization-profile` on the V5 host. The SDK's account
credential is sent in the Bearer header.

`Orders::assignOptimizationProfile($optimizationProfileId, $groupId)` returns the
complete decoded JSON response, or the unchanged response bytes when the response
is not JSON. HTTP and API errors retain the SDK's `ApiError` behavior. The example
prints JSON, including a JSON string for a text response, and exits nonzero on
invalid input or a failed request.

The request and response behavior follow the published
[Python operation](https://github.com/route4me/route4me-python-sdk/blob/ba72e2f1bc3a0e63f921b3ab6212cccac027b6fc/route4me/orders_group.py#L48),
[Python endpoint](https://github.com/route4me/route4me-python-sdk/blob/ba72e2f1bc3a0e63f921b3ab6212cccac027b6fc/route4me/api_endpoints.py),
[Go operation](https://github.com/route4me/route4me-go-sdk/blob/327c5293841e4f49939355a57408a0c28d32c8a6/orders/group_profile.go),
and [cURL example](https://github.com/route4me/route4me-curl/blob/604f2629d9d318b8b3f0231b795c9bfe2d7df5ff/API_5/Linux/Orders/assign_optimization_profile.sh).

Hosted checks run the public method and this example against an in-process cURL
double on PHP 7.4–8.5. They do not contact the service or establish live acceptance.
