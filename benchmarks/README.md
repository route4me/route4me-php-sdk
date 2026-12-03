# Offline performance fixtures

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

## Metadata lookup investigation (#183)

`metadata-lookup.php` supplies a separate workload for `Route4Me::getObjectProperties`. It does not propose an optimization. The current method checks property existence and searches an exclusion list for every public property. The fixture makes that repeated work observable without changing the SDK or assuming it dominates a real request.

Use 1, 10, 100, 1,000 or 10,000 deterministic records. `single` performs one lookup per record; `repeated` performs five lookups, including misses, empty exclusions and duplicates. `dense`, `sparse` and `mixed` vary collection keys and exclusion keys. Half the objects have an additional subclass property; all share a nested caller-owned array. Null, false and zero values remain present. These small model shapes isolate field discovery, rather than representing the full cost of a route request.

~~~sh
php benchmarks/metadata-lookup.php sample 1000 single sparse /path/to/sdk/vendor/autoload.php
php benchmarks/metadata-lookup.php sample 1000 repeated sparse /path/to/sdk/vendor/autoload.php
php benchmarks/metadata-lookup.php count-work 1000 repeated mixed /path/to/sdk/vendor/autoload.php
~~~

`sample` times only the workload call after fixture construction, class loading and one warm-up lookup. It retains outputs during the sample and records CPU/elapsed time, memory, GC counters and key-sensitive input/output fingerprints. Use the same fixed fixture revision with each selected SDK revision, the paired-process protocol above, and a predeclared sample count and target. There are no automatic timing thresholds or speedup assertions. The 1/10/100/1,000/10,000 points establish size coverage; a doubling ratio still requires a separately declared doubling series. Do not label these irregular size steps as doubling measurements.

`count-work` is a separate process mode that installs namespace wrappers around `property_exists` and `array_search`, delegates to the native functions, and counts calls. It reports no timing or memory samples. The counters do not count individual comparisons, collection traversals, index memory or profiler allocations, and their instrumentation overhead must not be used as performance evidence. Compare its fingerprints with the uninstrumented `sample` output for the same runtime and inputs. The wrappers count unqualified calls in the SDK namespace; a future implementation using fully qualified calls or different operations needs updated instrumentation. No index or cache is constructed by this fixture. Both modes install a cURL guard that fails if the SDK attempts a provider connection.

The hosted compatibility step runs small deterministic cases without clocks or timing thresholds. It checks public/inherited field visibility, subclass magic methods remaining unused, duplicate/first-match behavior, numeric-string versus nonnumeric exclusion keys, sparse caller keys, field order and shared references. PHP 7.4 and PHP 8 compare nonnumeric field names with integer zero differently, so the expected behavior is runtime-specific; compare baseline/candidate only on the same runtime. A successful compatibility run does not establish a performance baseline or complete #183.
