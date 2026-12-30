# Repeated offline page requests

This workload exercises the existing `CurlHttpClient::fetchUrl()` path with a new client for every request (`fresh`) or one client for the logical operation (`reused`). It uses 10, 100 or 1,000 records per page across 1, 10 or 100 nonempty pages. The synthetic server returns one final empty body. The caller stops there, or cancels after half the nonempty pages, rounded up. This is a fixture protocol, not a claim about any Route4Me endpoint's pagination contract.

Every cURL function used by this path is replaced in-process before the SDK loads. Fake handles cannot make provider requests. There are no credentials, sleeps, synthetic delays, socket connections or file downloads. The client sees valid HTTP headers and raw page bytes, so the workload adds neither a JSON codec comparison nor model hydration. Page text includes duplicate numeric-string identifiers, zero/boolean text and Unicode. The driver verifies exact returned bytes, request order, terminal/cancellation behavior and a length-prefixed fingerprint.

In the authorized measurement environment, keep this fixture revision fixed and select each SDK through its absolute Composer autoloader path. Use the same lifetime, scenario and sizes for baseline and candidate; compare fingerprints before interpreting measurements. Follow the [baseline guidance](README.md) for pinned dependencies, runtime settings, alternating independent process pairs and uncertainty. `fresh` versus `reused` is a caller workload distinction, not a proposed SDK optimization or proof of a performance gain.

```sh
php benchmarks/transport-pages.php count-work reused 100 10 complete /path/to/sdk/vendor/autoload.php
php benchmarks/transport-pages.php sample reused 100 10 complete /path/to/sdk/vendor/autoload.php
php benchmarks/transport-pages.php sample fresh 100 10 cancel /path/to/sdk/vendor/autoload.php
```

`verify` and `count-work` use no clocks. They check current timeout, TLS, header and GET behavior; count requests, response bytes and fake-handle creation/release; and require no handle to remain after completion or cancellation. These are fake-handle counts, not TCP connection or operating-system descriptor counts. Only small `verify` cases run in hosted CI.

`sample` disables the fake-handle/request instrumentation. It warms the same fetch path using a separate client, then records the sum of per-request elapsed/CPU intervals and the first page's call interval. Client creation and configuration occur inside those intervals when needed; fresh-client close is included, while the reused client's final cleanup is outside them. Fixture construction, byte checks, fingerprints and reporting are outside the intervals. The timers still include the in-process substitute and SDK header parsing; they do not isolate native libcurl, network latency or pure request preparation. They are not end-to-end completion latency. Heap figures cover the driver and calls, including the resident prebuilt responses; PHP before 8.2 reports a whole-process peak that also includes preparation.

No measured improvement or no-change performance conclusion is available. Real connection reuse, first network byte, buffering/streaming downloads, multipart uploads, redirects and transport-error cleanup remain open in [#186](https://github.com/route4me/route4me-php-sdk/issues/186). Known interface-reset and redirect correctness fixes retain their existing issues. This workload uses successful nonredirected GET requests and does not bypass those prerequisites or change production code.
