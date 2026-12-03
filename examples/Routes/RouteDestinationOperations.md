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
| `sequence points.json` | `getDestinationSequence` | A JSON list, for example `[{"lat":40,"lng":-73},{"lat":40.1,"lng":-73.1}]` |
| `edit-columns CONFIGURATOR_KEY order.json` | `editDestinationColumns` | A JSON list of column IDs in the desired order |

The final command changes the stored column order. Retrieve the current configuration with `columns` before choosing the IDs to send.
