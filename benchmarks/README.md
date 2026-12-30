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

## Native collections and existing bulk endpoints

The investigative workload for #190 has two separate comparisons. It changes no SDK implementation and makes no performance claim. Hosted checks run only `tests/native-bulk.php`, which checks deterministic behavior without clocks. Timing remains opt-in in the authorized measurement environment using the sampling protocol above.

- `loop` and `native` select fields from ordinary arrays. Both preserve outer keys and duplicates, use the AddressBook whitelist's field order, omit null/missing fields, and retain false, zero, empty strings and arrays. The native alternative uses `array_intersect_key`, `array_replace` and a null-only `array_filter`. This is an array-only comparison; it is not a replacement for the SDK helper's object support or general callback semantics.
- `scalar` calls public V5 `AddressBook::addAddress` once per row. `chunked` calls `addMultipleAddresses` once per chunk, using the SDK's separate `/address-book/addresses/batch-create` endpoint and `{data: [...]}` body. Every cURL operation is replaced in process before the SDK loads; no network handle or provider call is created. Only a synthetic placeholder key is used.

~~~sh
php benchmarks/native-bulk.php loop 1000 1 /path/to/sdk/vendor/autoload.php
php benchmarks/native-bulk.php native 1000 1 /path/to/sdk/vendor/autoload.php
php benchmarks/native-bulk.php scalar 1000 1 /path/to/sdk/vendor/autoload.php
php benchmarks/native-bulk.php chunked 1000 100 /path/to/sdk/vendor/autoload.php
~~~

Record and chunk sizes are 1, 10, 100, 1000 and 10000. These are synthetic workload sizes, not verified provider request limits. Fixtures include sparse outer keys, repeated records, skewed nested data sizes, null/missing fields and falsy values. CI checks all record sizes, matching chunk sizes, a final short chunk, the existing Address model's validation, array/model payload equivalence, and unchanged input. The request ledger checks exact endpoint, method, authentication, JSON envelope and submitted record sequence. It retains wire bodies, so memory and CPU include fake-transport validation, JSON decoding/replies and ledger overhead; they are not pure production transport costs.

Scalar results are individual `ResponseAddress` objects; bulk results are one boolean per chunk. The harness associates each boolean with the chunk's original keys. It does not invent per-record IDs, successful-record counts, response reordering or equivalence between these return types. A synthetic 422 at request two verifies fail-fast behavior, original error details and the submitted records attributable to that request. A false bulk status remains false. These cases do not establish server atomicity or partial-failure behavior; the harness does not retry or expose partial results after an exception.

Compare local field-selection timings only against each other. Compare request construction separately, reporting request count and JSON body bytes alongside timings; fewer requests are not evidence that native field selection is faster. `output_sha256` should match for loop/native but is intentionally different for scalar/chunked results; `wire_records_sha256` must match for the latter. Request counts describe submitted operations, not successful provider work, and body bytes exclude HTTP headers and transport framing. No latency, compression or server throughput is simulated.

The runner includes chunk construction and result retention in the timed stage. It reports time to the first SDK result, which means one address object for scalar or one chunk boolean for bulk. Fixture creation, class warmup, fingerprints, verification and JSON reporting are outside that stage. CPU/record, records/second, GC and memory use the same process-level limitations as the baseline, including whole-process peaks before PHP 8.2. Compare each size/chunk combination in separate processes. Any production change or server-limit recommendation still requires authorized measurements and further contract evidence; #190 remains an investigation.
