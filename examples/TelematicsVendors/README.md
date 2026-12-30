# Telematics vendors

Vendor requests use `GET https://wh.route4me.com/modules/api/v5.0/telematics/vendors/all`
with the normal Route4Me API key configured through `Route4Me::setApiKey()`.
The SDK sends that key in the Authorization header. `api_token` is not a vendor
query field.

`GetTelematicsVendors()` returns the full decoded response, with the vendor list
in `data`. It accepts `size`, `search`, `country`, `feature`, `is_integrated`,
`page` and `per_page` through an array or `TelematicsVendorParameters`.

For comparisons, pass `['vendors' => [17, 23]]`. Existing comma-separated strings
are also accepted; both forms are sent as repeated `vendors[]=ID` query fields.
Passing `vendor_id` selects one vendor using the same endpoint and returns the
first `data` item, or `null` if the list is empty. `getVendorById()` has the same
return shape. `GetRandomVendorID()` selects from `data` and returns `null` when
its inclusive offset/limit range contains no available vendor.

These endpoint and response changes follow the
[maintainer's contract correction](https://github.com/route4me/route4me-php-sdk/pull/193#pullrequestreview-6557938324).
