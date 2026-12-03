# JSON request and response conversion

The fixture exercises the SDK's public request method with deterministic payloads of 1 KB, 100 KB or 10 MB. It calls an in-process transport stub. The encode stage sends a large JSON body and receives a small reply. The decode stage sends a small GET and receives the large JSON reply. The inputs include nested addresses, Unicode, null, false, zero, empty arrays and objects, and numeric-string identifiers.

In the authorized measurement environment, keep the fixture revision fixed and supply the SDK autoloader under comparison. Use identical input sizes for the two SDK revisions. [Baseline sampling guidance](README.md)

```sh
php benchmarks/json-conversion.php sample encode 100000 /path/to/sdk/vendor/autoload.php
php benchmarks/json-conversion.php sample decode 100000 /path/to/sdk/vendor/autoload.php
```

The timed region includes SDK request setup and response handling. Fixture construction, validation, hashing and reporting occur outside it. Use the reported byte count and elapsed time for throughput. Compare wire and result fingerprints within each stage before interpreting timings. On PHP versions before 8.2, the peak includes fixture preparation. Ensure sufficient memory for both the SDK result and the post-sample comparison when using the 10 MB input.

Hosted CI verifies the wire bytes and decoded PHP values using small inputs.

## Query encoding and multipart preparation

Use the same two modes and sizes with the form fixture. Its size argument is the length of a synthetic text field. The query stage checks the complete ordered URL, including escaping, omission of null, zero, false, empty values, and a numeric-string identifier. The multipart stage captures the fields given to cURL, including the file object's path, upload name and MIME type. It performs no upload or multipart boundary serialization. Both stages check the small decoded response.

~~~sh
php benchmarks/form-conversion.php sample query 100000 /path/to/sdk/vendor/autoload.php
php benchmarks/form-conversion.php sample multipart 100000 /path/to/sdk/vendor/autoload.php
~~~

The form sampler includes SDK request setup and the synthetic reply. It excludes constructing the input and checking the captured request. PHP before 8.2 reports the process peak. Paired measurements and the CSV order workload remain open in [the serialization investigation](https://github.com/route4me/route4me-php-sdk/issues/185). On the current default branch the order importer rejects a nonempty header. The proposed fix in [#158](https://github.com/route4me/route4me-php-sdk/pull/158) is a prerequisite for measuring successful imports.
