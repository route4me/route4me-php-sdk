# File upload and batch geocoding

Set `ROUTE4ME_API_KEY` in your environment, then run the example from the repository root. Upload a local CSV file and use the upload ID from its response for the next two commands.

```sh
php examples/FileUpload/files.php upload stops.csv
php examples/FileUpload/files.php preview YOUR_UPLOAD_ID
php examples/FileUpload/files.php geocode-file YOUR_UPLOAD_ID stops.csv
```

To geocode an already-uploaded file using a JSON column mapping, supply the
upload ID and a file containing a JSON object:

```sh
php examples/FileUpload/files.php geocode-uploaded YOUR_UPLOAD_ID mapping.json
```

`FileUpload::geocodeUploadedFile($uploadId, $columnMapping)` posts that object
to `/actions/upload/csv-xls-geocode.php` with `strUploadID` in the query. It
sends no multipart file and leaves the existing `geocodeFile()` method intact.
The API key comes from `ROUTE4ME_API_KEY` and travels in the normal Bearer header.
The upload ID must not be empty. The method preserves the normal decoded
response and API exceptions; this example prints only a completion message.

Use the exact key `arrValidCSVColumns`, without a trailing space, and an object
mapping each destination field to its `valid_headers` list. A plain list of
field names is not accepted. For example, `mapping.json` can contain:

```json
{"arrValidCSVColumns":{"address":{"valid_headers":["Street"]}}}
```

The SDK forwards the caller's keys and values without renaming them, adding
defaults or interpreting columns. The service validates the mapping. This
separate JSON request is also implemented by
[Go's GeocodeUploaded](https://github.com/route4me/route4me-go-sdk/blob/5553ae45c96181ceebb3a3429b078983cea6fc69/fileuploads/uploads.go).

To send addresses directly as JSON, run:

```sh
php examples/FileUpload/files.php geocode-addresses
```

To upload your own batch to temporary geocoding storage, supply a JSON file containing an array of address objects. The SDK wraps that array in the `rows` field and posts it to `/actions/upload/json-geocode.php`. The example prints the API receipt, which can include `temporary_addresses_storage_id` and `address_count`.

```sh
php examples/FileUpload/files.php geocode-addresses addresses.json
```

The example reads one batch into memory. Applications that already process addresses in chunks can pass each chunk to `FileUpload::geocodeAddresses()` directly.
