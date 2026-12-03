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
