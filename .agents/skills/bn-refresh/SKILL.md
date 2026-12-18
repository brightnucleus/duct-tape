---
name: bn-refresh
description: Assess or update a Bright Nucleus package for current PHP, Composer and PHPUnit. Separate toolchain blockers, runtime incompatibilities and missing regression coverage.
---

# Refresh one package

For assessment, collect a baseline and propose changes. Edit package source
only for an implementation request. Check the package's own instructions,
its [support decision](https://github.com/brightnucleus/duct-tape/issues/6)
and the latest tag before changing a compatibility promise.

## Separate the failure modes

Use a clean disposable copy for experiments. Record the revision, actual
runtime, extensions, Composer version and any configured platform override.
Check the [current PHP release lines](https://www.php.net/supported-versions.php)
instead of inferring the latest version from the shared CI matrix.

```sh
php -v
php -m
composer --version
composer --no-plugins --no-scripts validate --strict
composer --no-plugins --no-scripts update --dry-run --no-install --no-audit
```

Inspect each exit status separately. Distinguish schema warnings, stale locks,
advisory blocks and unsatisfiable constraints. With a tracked lock, also check
the locked install separately. Keep Composer's platform and advisory checks
enabled. Run the package audit separately on the chosen lock when appropriate.

For a failing fresh solve, repeat it in a second disposable directory with only
`require-dev` removed from a copy of the manifest. Preserve any relative
repository paths. Composer can still resolve development requirements during
`update --no-dev`. A successful control narrows the blocker to the development
set. Verify runtime behavior separately using a clean consumer.

## Establish behavior

- Lint tracked PHP files with all errors visible. Record deprecations even on
  exit zero. Then exercise autoloading, public entry points and error paths.
  A dependency signature mismatch can appear only when loading a class.
- Check both PHPUnit XML filenames, actual suites, bootstrap, compatible runner
  and test counts. Distinguish a missing extension such as gettext from a
  version regression by changing one variable at a time.
- For a Composer plugin, check API constraints, lifecycle methods, consent to
  activate, and behavior on install and update in an isolated consumer.
  Use offline fixtures and preserve known-good data on failure. Disabling hooks
  for diagnosis cannot establish plugin compatibility.

## Deliver the smallest supported change

If implementing, reproduce the defect in a failing test, reuse reviewed
upstream work with attribution, fix the failure, then run that test and the
affected consumer checks. Keep minimum-version changes, optional redesigns and
style migrations explicit. For legacy lines such as `config-52`, establish
whether the old runtime is the point of the package before proposing a new floor.

Report the tested combinations, dependency versions, changes or proposed fixes,
downstream impact and unrun checks. Distinguish an experimental constraint
from a supported version range.
