# File upload and batch geocoding

Set `ROUTE4ME_API_KEY` in your environment, then run the example from the repository root. Upload a local CSV file and use the upload ID from its response for the next two commands.

```sh
php examples/FileUpload/files.php upload stops.csv
php examples/FileUpload/files.php preview YOUR_UPLOAD_ID
php examples/FileUpload/files.php geocode-file YOUR_UPLOAD_ID stops.csv
```

To send addresses directly as JSON, run:

```sh
php examples/FileUpload/files.php geocode-addresses
```

To upload your own batch to temporary geocoding storage, supply a JSON file containing an array of address objects. The SDK wraps that array in the `rows` field and posts it to `/actions/upload/json-geocode.php`. The example prints the API receipt, which can include `temporary_addresses_storage_id` and `address_count`.

```sh
php examples/FileUpload/files.php geocode-addresses addresses.json
```

The example reads one batch into memory. Applications that already process addresses in chunks can pass each chunk to `FileUpload::geocodeAddresses()` directly.
