# V4 telematics gateway examples

Install the SDK with Composer, then run one script with PHP. Provide inputs through your environment or secret manager. Do not put credentials in command arguments or source files. The scripts print only outcome messages; responses can contain API tokens and vendor credentials.

| Script | Required environment variables |
| --- | --- |
| `GetConnections.php` | `ROUTE4ME_TELEMATICS_API_TOKEN` |
| `GetConnection.php` | `ROUTE4ME_TELEMATICS_API_TOKEN`, `ROUTE4ME_TELEMATICS_CONNECTION_TOKEN` |
| `CreateConnection.php` | `ROUTE4ME_TELEMATICS_API_TOKEN`, `ROUTE4ME_TELEMATICS_VENDOR_ID`, `ROUTE4ME_TELEMATICS_CONNECTION_NAME`, `ROUTE4ME_TELEMATICS_VEHICLE_POSITION_REFRESH_RATE` |
| `UpdateConnection.php` | `ROUTE4ME_TELEMATICS_API_TOKEN`, `ROUTE4ME_TELEMATICS_CONNECTION_TOKEN`, `ROUTE4ME_TELEMATICS_CONNECTION_NAME` |
| `DeleteConnection.php` | `ROUTE4ME_TELEMATICS_API_TOKEN`, `ROUTE4ME_TELEMATICS_CONNECTION_TOKEN` |
| `RegisterMember.php` | `ROUTE4ME_API_KEY`, `ROUTE4ME_TELEMATICS_MEMBER_ID` |

Set `ROUTE4ME_TELEMATICS_VEHICLE_POSITION_REFRESH_RATE` to a whole number from 60 to 999 seconds. The creation example sends this as `vehicle_position_refresh_rate`, which vehicle tracking vendors require.

For creation, set only the credentials your vendor requires. The example supports `ROUTE4ME_TELEMATICS_VENDOR_ACCOUNT_ID`, `ROUTE4ME_TELEMATICS_VENDOR_USERNAME`, `ROUTE4ME_TELEMATICS_VENDOR_PASSWORD`, `ROUTE4ME_TELEMATICS_VENDOR_HOST` and `ROUTE4ME_TELEMATICS_VENDOR_API_KEY`. The last variable supplies the vendor's `api_key` in the form body. Keep your Route4Me account key separate. Other scripts omit vendor credentials.

Creation and registration change account state. Deletion removes the explicitly selected connection.

For example, after setting the required environment variables:

```sh
php examples/TelematicsGateway/GetConnections.php
```

Missing inputs and API failures produce a nonzero exit status. Empty successful responses are reported separately from responses containing data. Private response fields and API error details are not printed. Connection operations use only the telematics token; member registration uses only the account API key and member ID.

The update example renames the connection selected by its token. It sends only the new name in the form body.
