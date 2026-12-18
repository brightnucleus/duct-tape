# Compare PHP and WordPress performance

The [T4 benchmarks](https://github.com/brightnucleus/duct-tape/issues/14)
measure a locked release and a candidate on one runner. Timings are
informational. A wrong result, missing input, changed dependency outside
the selected package or unexpected loaded file fails the run.

## Establish a baseline

From Duct Tape, choose a new directory for each run. Each command below
repeats the same release in fresh processes. Use the spread to estimate how
much timing varies on the current machine.

```sh
php benchmarks/run.php --output benchmarks/results/php
tests/wordpress/run.sh --benchmark benchmarks/results/wordpress
```

The [PHP runner](../benchmarks/run.php) needs Git, Composer 2.9+ and PHP CLI
with mbstring and gettext. Its [tool lock](../benchmarks/composer.lock)
currently resolves on PHP 8.4.1 through 8.6. Use PHP 8.6 and Composer 2.11.4
to match CI. Installation needs Packagist and GitHub access or a populated
cache. PHP benchmarks run independently of Docker.

The [WordPress runner](wordpress.md) needs Git, Bash and Docker. Benchmark
mode uses the current pair only, with PHP 8.6.1, WordPress 7.2, MySQL 8.0.46
and Doctrine Collections 2.6.0. The optional collection query and lower pair
remain separate integration checks. Tool versions leave package minimums
unchanged.

## Compare a checkout

Use trusted code. The [W3 install](../README.md#compare-published-and-local-dependencies)
starts from the release lock and updates only the selected package using a
Composer path repository. Supply the same `--root DIR` as sync when needed.
The candidate must resolve with the cached dependencies. Avoid changing
source files while a comparison is running.

```sh
bin/duct-tape sync config injector view
php benchmarks/run.php --output benchmarks/results/config --local config
php benchmarks/run.php --output benchmarks/results/injector --local injector=0.5.1
tests/wordpress/run.sh --benchmark benchmarks/results/view --local view
```

The injector example simulates [the proposed version](../catalog/releases.json)
for an untagged checkout. Verify a release with its published artifact and
no local overrides. Review the public API, package constraints and downstream
behavior separately before deciding the semantic version of a change.
These commands create no commits, tags or releases.

## What one operation does

The [workloads](../benchmarks/workloads.php) check the result on every
iteration. Timings include those checks. Each worker warms up for 10% of
the batch size before starting the clock.

| Workload | Operations per batch | Input and expected behavior |
| --- | ---: | --- |
| `config-access` | 10,000 | Two four-level hits in the [base file](../benchmarks/fixtures/base.php) return `Home` and `/contact`. One missing key returns false. |
| `config-merge` | 20,000 | Merge the cached base and [override](../benchmarks/fixtures/override.php) in order. Change one label, add a title and retain both URLs and the footer label. Check all five values. |
| `injector-cold` | 4,000 | Create an injector and an empty reflection cache. Construct a controller and handler sharing one logger through a configured interface alias. |
| `injector-warm` | 4,000 | Construct the same injector and graph with a reused, warmed reflector. The objects belong to the new injector. |
| `shortcode` | 1,000 | Render `[bn_greeting tone="bright"]Hello & welcome[/bn_greeting]` through the filesystem view. Check exact escaped HTML, one queued script and one localization. Count SQL queries in the timed batch. |

Before measuring WordPress, both T3 plugin orders must pass. Timed workers
use the render plugin first, a fresh core bootstrap and a warmed script
queue. Database setup, plugin activation and the initial enqueue are outside
the measured interval. Zero queries during rendering is a valid result.

## Interpret the reports

- **F1** `results.json` records the command, Duct Tape revision, package
  versions and commits, loaded class paths and hashes, PHP binary and
  extensions, runtime settings and raw samples. Installation and downloads
  are grouped separately from local preparation, worker startup and warmup.
  Treat a dirty checkout or simulated version as experimental.
- **F2** Each workload has ten pairs, alternating which side runs first.
  Each batch gets a separate PHP process. CLI OPcache, JIT and coverage
  are off. The [worker](../benchmarks/worker.php) uses `hrtime(true)` and
  resets peak memory after warmup. Peak PHP memory includes the live runtime.
- **F3** `summary.md` shows medians in nanoseconds per operation, median
  absolute deviations (MAD), percentage change, maximum peak memory and
  the query range per batch. Positive time changes mean slower operations.
  Repeat on the same host if a difference is close to the observed noise.
  These runs set no CI performance threshold.

## Check the harness and CI

```sh
php tests/benchmarks.php
php tests/benchmarks.php --pilot benchmarks/results/pilot
actionlint .github/workflows/benchmarks.yml
```

The first command checks statistics, dependency drift, loaded sources and
missing input offline. The [pilot](../tests/benchmarks.php) also clones
config v0.5.1 into a temporary directory, compares it with the release,
rejects incorrect merged output and hashes 4 KiB of extra data on each
candidate merge. Only the deliberate slowdown rehearsal checks that the
two medians differ by more than their combined MADs.

Run the manual [Benchmarks workflow](../.github/workflows/benchmarks.yml)
with `repeat` for both baselines or select a package. A package defaults to
its current default branch. For a reproducible candidate supply a full
commit SHA available in the clone and, when needed, a simulated version.
The workflow posts the comparison to the job summary and retains the JSON
and Markdown reports as an artifact for 14 days.
