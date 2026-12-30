# Location types

Set `ROUTE4ME_API_KEY` in your environment. To create a location type, save a JSON
object in a file and run:

```sh
php examples/AddressBook_V5/LocationTypes.php create location-type.json
```

Example `location-type.json`:

```json
{
  "name": "Delivery location",
  "is_parent_type": false,
  "is_child_type": true,
  "description": null
}
```

The command creates a record in your account. Both flags must be JSON booleans.
Description is optional: omitting it leaves the field out of the request, while
`null` and an empty string are sent as supplied. The server enforces the documented
128-character name limit; the SDK sends Unicode names unchanged. Other input fields
are excluded. Keep account credentials in the environment, outside the input file.

The request follows the [Create Location Type reference](https://integrate.route4me.com/reference/create-location-type):
`POST https://wh.route4me.com/modules/api/v5.0/address-book/locations/types` with a JSON
body. The SDK returns the complete decoded response and throws its usual `ApiError`
for API failures. The CLI prints a completion message without printing the response.

The existing `list`, `get`, `update` and `delete` commands are listed in the script's
usage message. Mutations require explicit inputs.

Updates replace the full record. Supply `name`, `description`, `is_parent_type` and `is_child_type` together. Both flags must be booleans in SDK calls. Omitting `description` clears the stored description; the command requires an explicit description argument (use an empty string only to clear it):

```sh
php examples/AddressBook_V5/LocationTypes.php update LOCATION_TYPE_ID "Delivery location" 0 1 "Existing description"
```
