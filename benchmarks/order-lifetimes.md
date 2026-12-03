# Order object lifetimes

This workload exercises order hydration, conversion back to arrays and release of both representations. The input arrays stay alive across batches, as they would in a worker holding a source page. It includes numeric-string IDs, zero, false, null, nested arrays shared through copy-on-write and an explicit reference owned by the caller.

Use the same fixture revision and an autoloader from each SDK revision being compared. Use the baseline's [sampling guidance](README.md) to record the runtime and dependencies. In the authorized measurement environment, choose 1, 100 or 10,000 records and either a single batch or ten batches in the same process.

```sh
php benchmarks/order-lifetimes.php memory 100 10 /path/to/sdk/vendor/autoload.php
```

One JSON record per batch reports PHP heap usage before hydration, after hydration, while holding both representations, after releasing the objects and after releasing the arrays. Record allocator behavior for each PHP version separately. PHP 8.2 and later report a batch peak. Earlier versions report a whole-process peak. Garbage collection counters cover natural collections during the batch. No collection is forced.

Hosted checks run only the deterministic `verify` mode. It checks independent objects, nested mutation, caller-owned references, serialization and object release across ten batches. Memory readings, comparisons and any performance changes remain part of [the memory investigation](https://github.com/route4me/route4me-php-sdk/issues/184).
