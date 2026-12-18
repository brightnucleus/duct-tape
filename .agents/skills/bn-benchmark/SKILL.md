---
name: bn-benchmark
description: Design or run a reproducible Bright Nucleus performance comparison for PHP components or a WordPress consumer. Use when assessing a performance change, establishing a baseline or evaluating a regression.
---

# Compare equivalent workloads

State the operation, baseline and candidate revisions, and the behavior that
must remain identical. Start with the [shared benchmarks](../../../docs/benchmarks.md)
for config, injector and the WordPress shortcode. For other operations use
the package harness or a disposable driver and include its invocation and fixture.
For a planning request, specify the protocol and leave timings unclaimed.

From Duct Tape use `bin/duct-tape inventory view` and
`bin/duct-tape status view --consumers` with the selected name. Start
with a [verified consumer pair](../../../README.md#compare-published-and-local-dependencies).
Run the relevant same-revision control, then use a new directory for the
candidate. For example, with a trusted `view` checkout beside Duct Tape, run

```sh
tests/wordpress/run.sh --benchmark benchmarks/results/repeat
tests/wordpress/run.sh --benchmark benchmarks/results/candidate --local view
```

The runner checks [both plugin orders](../../../docs/wordpress.md) before
timing. For PHP, use `php benchmarks/run.php --output benchmarks/results/php`
and repeat with `--local config` or a reviewed injector version such as
`--local injector=0.5.1` for the untagged change. Supply the same
`--root DIR` as sync. Confirm the lock, actual revision, loaded files and
any simulated version in `results.json`. Read `summary.md` alongside the raw
samples. Keep simulations separate from release evidence. Rehearse the
slowdown check with `php tests/benchmarks.php --pilot benchmarks/results/pilot`.

## Select one representative operation

| Component | Fixed inputs | Correctness check |
| --- | --- | --- |
| Config | Key depth, key count, merge order and hit/miss mix | Same merged values and missing-key behavior |
| Injector | Object graph, aliases and shared bindings | Same constructed types and instance reuse |
| View and shortcodes | Template, attributes, inner content and dependencies | Identical rendered output and registered handles |
| Collection | Seeded WordPress data, query, sort and page size | Same ordered IDs and number of rows |

Use the [consumer verification procedure](../bn-verify/SKILL.md) to check actual
source paths before timing. If a candidate returns early, changes the expected
output or fails to load, record a correctness failure and stop that comparison.

## Measure and report

- Hold host, PHP build, extensions, OPcache/JIT, fixtures and unrelated locks
  constant. Record differences. Disable coverage during timing. Keep setup
  and downloads outside the timed region unless measuring setup itself.
- Separate a fresh process from repeated work with warm caches. Warm up both
  revisions equally. Alternate their order and retain raw samples. Use a
  monotonic clock such as `hrtime(true)` and enough work per sample to exceed
  timer noise. Isolate peak memory measurements by process.
- For WordPress, fix the core version and cache state, reset database fixtures
  consistently, and record query count alongside latency.
- Report the invocation, sample count, units, median, spread, peak memory and
  relative change. Include a same-revision repeat to estimate noise. Flag
  changed dependencies or overlapping variability before calling a regression.
  Keep measured results distinct from proposed CI thresholds.
