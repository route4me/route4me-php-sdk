# Composer startup and first local request preparation

The workload starts in a fresh process, loads the generated Composer autoloader, constructs a team-management client, selects the fields for a local request and repeats construction and preparation. It records four separate timing intervals in sample mode. It makes no network request and uses no account key.

Generate each autoload mode in an isolated copy of the same SDK checkout, then pass that copy's autoloader to the **same fixture revision**. Compare default PSR-4, optimized (`composer dump-autoload --optimize`) and authoritative (`composer dump-autoload --classmap-authoritative`) modes. Generate autoload files separately from startup measurement.

```sh
php benchmarks/composer-startup.php sample default 1000 /path/to/default/vendor/autoload.php
php benchmarks/composer-startup.php sample optimized 1000 /path/to/optimized/vendor/autoload.php
php benchmarks/composer-startup.php sample authoritative 1000 /path/to/authoritative/vendor/autoload.php
```

Use a new PHP process for every sample. Pair baseline and candidate by mode, PHP version, Composer version, OPcache/JIT settings, dependency versions and iteration count. Compare request fingerprints before comparing time or memory. The PHP interpreter's own startup precedes the first interval. Measure whole-process time, autoloader generation time and installed size separately in the authorized measurement environment. [Baseline sampling guidance](README.md)

Hosted checks verify loading, classmap mode, independent client construction and equivalent request fields across all three modes. Timings and any change to default Composer settings remain outside the compatibility check. [Startup investigation](https://github.com/route4me/route4me-php-sdk/issues/188)
