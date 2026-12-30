# Route destinations

Set `R4M_API_KEY` in the environment and run `php examples/Routes/RouteDestinationOperations.php` with one of these argument lists. The SDK returns the complete decoded response. The example prints an outcome message.

| Arguments | SDK method | Input |
| --- | --- | --- |
| `get DESTINATION_ID` | `getDestination` | One destination ID |
| `label LABEL_CODE` | `getDestinationByLabelCode` | The label code to look up |
| `columns CONFIGURATOR_KEY` | `getDestinationColumns` | A column configuration key |
| `fields` | `getDestinationFields` | None |
| `order ORDER_UUID` | `getDestinationsByOrder` | The order UUID |
| `list criteria.json` | `getDestinationsList` | A JSON object, for example `{"fields":["route_destination_id"],"page":1,"per_page":10}` |
| `sequence points.json` | `getDestinationSequence` | A JSON list of at least three points, for example `[{"lat":40,"lng":-73},{"lat":40.1,"lng":-73.1},{"lat":40.2,"lng":-73.2}]` |
| `edit-columns CONFIGURATOR_KEY order.json` | `editDestinationColumns` | A JSON list of column IDs in the desired order |

The final command changes the stored column order. Retrieve the current configuration with `columns` before choosing the IDs to send.

## Legacy GET status actions

The separate `examples/Addresses/SetStatusViaGet.php` example uses `R4M_API_KEY` and takes `visited|departed ROUTE_ID ADDRESS_ID true|false [MEMBER_ID]`. Both commands mutate destination status; the explicit boolean is sent as `1` or `0`. A member ID is optional. IDs and values are query parameters, with no request body.

- `Address::setVisitedViaGet` calls GET `/actions/address/update_address_visited.php` and returns the decoded count response without coercing its scalar type.
- `Address::setDepartedViaGet` calls GET `/api/route/mark_address_departed.php` and retains the complete decoded `status`/`error` response, including a false status and extra fields.

Both use `https://api.route4me.com` for the individual request. The example prints only that a response arrived; callers should inspect the returned count or status. Existing `markAsVisited`, `markAsDeparted` and the explicit PUT action methods keep their behavior.
