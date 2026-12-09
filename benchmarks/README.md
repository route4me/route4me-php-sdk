# Address batch performance fixture

This fixture supplies two warm-process samples for the PHP SDK performance baseline in #182. One stage hydrates Address objects from input arrays. The second selects the query fields accepted by the SDK. The input is deterministic and includes repeated IDs, missing and null fields, zero and false values, nested arrays, and unknown fields. Record counts range from one address to 10,000.

## Collecting comparable samples

Run the same fixture revision in the authorized measurement environment for both SDK revisions. Supply the absolute path to each checkout's Composer autoloader as the third argument. Record both Git commit IDs, the fixture revision, dependency versions, Composer autoload mode, runtime configuration and worker image with the results.

~~~sh
php benchmarks/address-batch.php hydrate 1000 /path/to/sdk/vendor/autoload.php
php benchmarks/address-batch.php prepare-request 1000 /path/to/sdk/vendor/autoload.php
~~~

Run each stage and count in a fresh process. Alternate baseline and candidate order. Collect at least five independent process pairs and enough samples for any reported percentile. Keep instrumented profiling runs separate. Class loading, fixture construction, hashing and output formatting are outside the timed loop. Compare the input and output fingerprints per stage and size before comparing timings. A changed fingerprint requires investigation.

Each process emits one JSON record with elapsed time, CPU time, memory, garbage collection counters, runtime settings and fingerprints. PHP 8.2 and newer can reset the peak before the stage. Older versions report the whole-process peak, which includes fixture preparation. Analyze each PHP version separately. This fixture is opt-in and is never timed by the pull request checks.

Transport, CSV and multipart processing, startup and other workload families have separate investigations in the [performance milestone](https://github.com/route4me/route4me-php-sdk/milestone/7).

For model hydration, serialization and release across repeated batches, see [Order object lifetimes](order-lifetimes.md).
