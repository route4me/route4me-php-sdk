# Request field metadata under repeated use

The route query and route options models each construct a temporary model to list the fields of a fixed class. This fixture compares the current lookup with a fixture-only cache of one field list per logical client. Each request supplies fresh values. Only the two fixed class names can enter the cache. Request payloads, responses, authentication and host configuration stay outside it.

Two logical clients take turns in a single process. The cold case clears the active client's slot before each request. The warm case gives each client its own fixed model. Under churn each client switches models on every turn, forcing eviction once its slot is occupied. The uncached case calls the existing SDK method for every request.

Hosted checks use verify mode for both strategies and all three patterns. They check field ordering, the preservation of zero values, fresh request data, expected hits and misses, and the two-entry limit. Intercepted GETs check the host and synthetic account marker for each serial call. The SDK's legacy key is process-wide and must be set for each call. The fixture does not test concurrent use of that key.

For paired sampling in the authorized measurement environment, run the same revision of this fixture against both autoloaders. For example:

~~~sh
php benchmarks/cache-boundaries.php sample uncached warm 1000 /path/to/sdk/vendor/autoload.php
php benchmarks/cache-boundaries.php sample bounded warm 1000 /path/to/sdk/vendor/autoload.php
~~~

Repeat with 1, 100, 1,000 and 10,000 requests and include cold and churn cases. Use fresh processes, alternate strategies and follow the baseline's paired sampling protocol. Class loading precedes the timed loop. The elapsed time covers input construction, field lookup, request field selection and cache bookkeeping. Sample mode performs no transport. Memory readings refer to the PHP process and include allocator effects. The output reports the maximum count of live cache entries separately.

This fixture addresses serial metadata reuse in [#189](https://github.com/route4me/route4me-php-sdk/issues/189). Per-request tail latency, isolated cache size in bytes, bounded transport concurrency and a paired performance result remain open.
