# Offline CSV order import workload

This opt-in workload supports the serialization investigation in #185. It calls
the real `Order::addOrdersFromCsvFile()` with an in-memory CSV stream and captures
synthetic cURL requests. It contains no production optimization or performance
result. It depends on the CSV correctness fix in #158, exact base
`55397ec6151d61410c78201c230faffe535e7ff4`; uncorrected master rejects a nonempty
header and cannot serve as a meaningful import baseline. Keep the workload PR
based on `fix/php-csv-order-errors-62` until that fix lands, then retarget it.

Each deterministic ten-record cycle has five valid and five invalid records.
Inputs include quoted commas, doubled quotes, embedded newlines, Unicode,
numeric-string aliases, zero and boundary coordinates, invalid cached/curbside
coordinates and an empty required address. Every individual record is below
the importer's existing 512-byte line limit. Larger workloads repeat that cycle
with distinct synthetic row labels; they do not exercise larger individual rows.

The clock-free preflight checks complete success/failure arrays and row order,
progress output, unchanged caller mapping/stream contents, exact POST body bytes,
the account-key query, field types/defaults and request order. It asserts one
fake handle and request for each valid row. Verification modes also check that
an injected HTTP rejection preserves `ApiError` and stops at the rejected row.
All transport functions on this SDK path are replaced in-process; no native cURL
handle or provider request is created, and no environment credentials are read.

## Compatibility checks

The hosted PHP 7.4–8.5 matrix runs only the ten-record verification command:

~~~sh
php benchmarks/csv-orders.php verify 10
~~~

`verify` and `count-work` never call clocks or collect timing/memory samples.
Their work counts describe the successful import, excluding the separate
three-request error-propagation check. Request bytes count JSON bodies only;
CSV bytes include the header, quoting and record delimiters. Input, ordered
length-prefixed request, result and progress fingerprints must agree between
revisions before comparing measurements. The source loader requires no Composer
installation for this importer path; Composer startup is not measured.

## Opt-in sampling

Run only in the authorized isolated measurement environment. This workload does
not authorize provisioning, spending, live requests or local benchmark runs.
Use the same driver/fixture revision against both SDK source directories:

~~~sh
php benchmarks/csv-orders.php sample 10 /path/to/baseline/src
php benchmarks/csv-orders.php sample 10 /path/to/candidate/src
php benchmarks/csv-orders.php sample 100 /path/to/baseline/src
php benchmarks/csv-orders.php sample 1000 /path/to/baseline/src
php benchmarks/csv-orders.php sample 10000 /path/to/baseline/src
~~~

Pair each count with the candidate on the same environment. Use fresh processes,
alternate baseline/candidate order, retain raw records and record exact SDK and
fixture commits, runtime configuration, package versions and worker image.
Collect at least five independent process pairs and enough samples to justify
any reported p95; report median, p95, variability, absolute/percentage differences
and peak memory. No threshold or speedup claim is built into CI.

Each process performs one full-size untimed preflight, followed by one timed
import. Fixture construction, expected-wire serialization, stream preparation,
outer importer construction, class loading, checks, fingerprints and output
formatting are outside the timed interval. Sampling disables request capture and
handle counters; the response-index increment remains part of the synthetic
transport. The interval includes CSV parsing, validation, SDK mapping/model
creation, JSON encoding/decoding, fake transport, result accumulation and the
importer's progress writes to an output buffer. It is an importer-path sample,
not a pure CSV parser, native cURL, disk-I/O or end-to-end provider measurement.

The input CSV, expected results, response strings and in-memory stream remain
resident. Peak memory also includes the importer result and progress buffer;
PHP 8.2+ resets its peak immediately before import, while earlier versions report
the whole-process peak including preflight. Before/after memory is reported to
make that boundary visible. CPU time is null where `getrusage()` is unavailable.
Derive throughput from CSV bytes and elapsed import time only when labeling it
as this combined importer workload. Serialized request bytes are independently
checked during preflight; sampling does not measure temporary buffer lifetimes.

Actual baseline/candidate measurements and any production change remain separate
work under #182/#185. Preserve the no-change conclusion when measured differences
are noise or compatibility costs outweigh the benefit.
