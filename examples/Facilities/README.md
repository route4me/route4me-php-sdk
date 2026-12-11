# Facilities

Install Composer dependencies, set `ROUTE4ME_API_KEY` in your environment, and run these commands from the repository root with IDs from your account.

| Example | Operation |
| --- | --- |
| `php examples/Facilities/facilities.php list` | Read the first 20 facilities. |
| `php examples/Facilities/facilities.php get FACILITY_ID` | Retrieve one facility. |
| `php examples/Facilities/facilities.php types` | List facility types. |
| `php examples/Facilities/facilities.php type TYPE_ID` | Retrieve one facility type by numeric ID. |
| `php examples/Facilities/facilities.php create facility.json` | Create a facility from the supplied JSON file. |
| `php examples/Facilities/facilities.php update FACILITY_ID update.json` | Send the supplied fields to the identified facility via PUT. |
| `php examples/Facilities/facilities.php delete FACILITY_ID` | Delete the identified facility. |

For an update, provide a JSON object with the applicable `facility_alias`, `address`, `coordinates`, `facility_types`, and `status` fields. The SDK preserves nested coordinate and type-assignment objects.

For creation, supply the alias, address, coordinates and facility types. Use a facility type ID from your account. You may also include `status` and a `custom_data` object.

```json
{
  "facility_alias": "North depot",
  "address": "123 Industrial Blvd, Chicago, IL",
  "coordinates": {"lat": 41.8781, "lng": -87.6298},
  "facility_types": [{"facility_type_id": 1, "is_default": true}]
}
```
