# V4 telematics gateway examples

Install the SDK with Composer, then run one script with PHP. Provide inputs through your environment or secret manager. Do not put credentials in command arguments or source files. The scripts print only outcome messages; responses can contain API tokens and vendor credentials.

| Script | Required environment variables |
| --- | --- |
| `GetConnections.php` | `ROUTE4ME_TELEMATICS_API_TOKEN` |
| `GetConnection.php` | `ROUTE4ME_TELEMATICS_API_TOKEN`, `ROUTE4ME_TELEMATICS_CONNECTION_TOKEN` |
| `CreateConnection.php` | `ROUTE4ME_TELEMATICS_API_TOKEN`, `ROUTE4ME_TELEMATICS_VENDOR_ID`, `ROUTE4ME_TELEMATICS_CONNECTION_NAME` |
| `UpdateConnection.php` | `ROUTE4ME_TELEMATICS_API_TOKEN`, `ROUTE4ME_TELEMATICS_CONNECTION_TOKEN`, `ROUTE4ME_TELEMATICS_CONNECTION_NAME` |
| `DeleteConnection.php` | `ROUTE4ME_TELEMATICS_API_TOKEN`, `ROUTE4ME_TELEMATICS_CONNECTION_TOKEN` |
| `RegisterMember.php` | `ROUTE4ME_API_KEY`, `ROUTE4ME_TELEMATICS_MEMBER_ID` |

For creation, set only the credentials required by your selected vendor: `ROUTE4ME_TELEMATICS_VENDOR_ACCOUNT_ID`, `ROUTE4ME_TELEMATICS_VENDOR_USERNAME`, `ROUTE4ME_TELEMATICS_VENDOR_PASSWORD`, and/or `ROUTE4ME_TELEMATICS_VENDOR_HOST`. Other scripts do not send these values. Delete removes the explicitly selected connection; registration and creation also change account state.

For example, after setting the required environment variables:

```sh
php examples/TelematicsGateway/GetConnections.php
```

Missing inputs and API failures produce a nonzero exit status. Empty successful responses are reported separately from responses containing data. Private response fields and API error details are not printed. Connection operations use only the telematics token; member registration uses only the account API key and member ID.

The update example renames the connection selected by its token. It sends only the new name in the form body.
