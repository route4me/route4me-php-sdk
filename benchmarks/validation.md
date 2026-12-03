# Tracking and order validation

Run each stage in a fresh process. The tracking stages cover a valid model with missing or present optional fields, early format errors, and late device or timestamp errors. The order stages exercise coordinate bounds, numeric strings and nonnumeric inputs. Long strings are deterministic. No request is sent.

In the authorized comparison environment use the same fixture revision, stage and iteration count for each SDK revision. Choose `tracking-valid`, `tracking-early-error`, `tracking-late-error`, `order-valid` or `order-invalid`. Each iteration visits every case in that stage.

```sh
php benchmarks/validation.php sample tracking-late-error 1000 /path/to/sdk/vendor/autoload.php
```

Sample mode reports counts, wall and CPU time, memory change and peak. It warms and verifies each case first. Divide total time by the sum of accepted and rejected cases when comparing stages. Use the [baseline sampling guidance](README.md) for repeated runs. Older PHP versions report a whole-process memory peak.

CI uses verification mode to check error order, messages, accepted values, coordinate bounds and caller-owned inputs. Logging, other route-validation paths and comparative measurements remain open in [the validation investigation](https://github.com/route4me/route4me-php-sdk/issues/187).
