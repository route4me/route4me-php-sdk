# JSON request and response conversion

The fixture exercises the SDK's public request method with deterministic payloads of 1 KB, 100 KB or 10 MB. It calls an in-process transport stub. The encode stage sends a large JSON body and receives a small reply. The decode stage sends a small GET and receives the large JSON reply. The inputs include nested addresses, Unicode, null, false, zero, empty arrays and objects, and numeric-string identifiers.

In the authorized measurement environment, keep the fixture revision fixed and supply the SDK autoloader under comparison. Use identical input sizes for the two SDK revisions. [Baseline sampling guidance](README.md)

```sh
php benchmarks/json-conversion.php sample encode 100000 /path/to/sdk/vendor/autoload.php
php benchmarks/json-conversion.php sample decode 100000 /path/to/sdk/vendor/autoload.php
```

The timed region includes SDK request setup and response handling. Fixture construction, validation, hashing and reporting occur outside it. Use the reported byte count and elapsed time for throughput. Compare wire and result fingerprints within each stage before interpreting timings. On PHP versions before 8.2, the peak includes fixture preparation. Ensure sufficient memory for both the SDK result and the post-sample comparison when using the 10 MB input.

Hosted CI verifies the wire bytes and decoded PHP values using small inputs. Comparative measurements, query encoding, multipart and CSV workloads remain open in [the serialization investigation](https://github.com/route4me/route4me-php-sdk/issues/185).
