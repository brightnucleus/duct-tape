# E3 · Validation 0.2.0 review

**21 December 2026 · No remaining verification blockers.** Propose a
[breaking minor](decisions.md#d3--preserve-compatibility-and-release-deliberately)
for the PHP 8.0 minimum. The native interfaces are unchanged. Keep `^0.1`
on older PHP and with Form. No tag or release was created.

| Published base | Proposed commit on `master` | Changes |
| --- | --- | --- |
| [v0.1.0 · 5c9be02](https://github.com/brightnucleus/validation/tree/5c9be02c942da6c88bbbe30ab314441e535677f2) | [0.2.0 · 13a5097](https://github.com/brightnucleus/validation/tree/13a5097b6d62999ca0fbd6b98d5a4ebb7578a008) | [Four direct commits](https://github.com/brightnucleus/validation/compare/5c9be02c942da6c88bbbe30ab314441e535677f2...13a5097b6d62999ca0fbd6b98d5a4ebb7578a008) covering [P9](https://github.com/brightnucleus/duct-tape/issues/23), CI, exception tests and the PHPUnit minimum |

GitHub and Packagist agreed on the only tag. There were no issues,
PRs, milestones or GitHub releases. The catalog and [Packagist](https://packagist.org/packages/brightnucleus/validation/dependents)
both listed Keys, Values and Form as direct consumers.

## Contracts and verification

- **F1 · Interfaces.** Reflection matched `Validatable::validate($value)`,
  static `isValid($value): bool` and the two module methods inherited by
  `ValidationException` from `ExceptionInterface`. The only source edit
  describes a thrown failure as `ValidationException&\Throwable` in
  PHPDoc. Making the interface extend `Throwable` would break ordinary
  classes that implement the marker. A consumer implementing the marker
  without extending an exception still loaded with either version.
- **F2 · Exception test.** Removing the parent interface in disposable
  copies left both original tests green on PHP 8.0 and 8.6. Bright
  Nucleus's `DomainException` already implemented the parent. The
  [new fixture](https://github.com/brightnucleus/validation/blob/13a5097b6d62999ca0fbd6b98d5a4ebb7578a008/tests/ValidatableTest.php)
  uses PHP's `DomainException` and the module trait. The base catch
  failed on both altered copies. The real package preserved the
  normalized string `"0"`, the failure message and the module name.
- **F3 · Development dependency.** GitHub marked its one high-severity
  [PHPUnit advisory](https://github.com/sebastianbergmann/phpunit/security/advisories/GHSA-vvj3-c3rp-c85p)
  fixed on 19 December. It concerned the tag's `~6` development
  requirement. Composer 2.11.4 blocked that solve. Removing only
  development requirements restored it. P9 moved to `^9.6`, which
  still admits 9.6.32. The manifest and CI now require `^9.6.33`, the
  first patched version on that line or a compatible update. There is
  no tracked lock. Temporary lock audits passed.

All eight local configurations and eight [hosted test jobs](https://github.com/brightnucleus/validation/actions/runs/50787479168)
passed **three tests and seven assertions** each with zero skips.
Fresh installs on PHP 8.0–8.6 selected PHPUnit 9.6.39 and Exceptions
v0.4.0. Lowest dependencies on PHP 8.0 selected 9.6.33 and v0.2.0.
There are no executable statements for coverage. Lint, platform checks
and `composer check` passed. Local and [hosted quality checks](https://github.com/brightnucleus/validation/actions/runs/50787478936)
matched four existing PHPCS findings with none new or stale. PHPStan and
PHPCompatibility reported none.

## Consumer upgrades

Applications installed v0.1.0 or a Git ZIP of `13a5097` offered as
0.2.0. Composer references and reflected source paths matched the
selected packages. The [consumer fixture](../tests/fixtures/validation.php)
checks a Keys subclass with `"007"` and an integer validator that accepts
`0` and rejects `"0"`. Both failures retain their concrete exception,
validation interface and module methods.

- **M1 · Retain 0.1.x.** PHP 7.4.33 selected v0.1.0 with Exceptions
  v0.3.0 and rejected `^0.2`. On PHP 8.0–8.6, `^0.1` retained v0.1.0.
  With only Keys v0.1.2 and Values v0.2.0 required, Composer selected
  0.2.0 through their `>=0.1` constraints.
- **M2 · Upgrade.** On PHP 8.0+ allow `^0.2` for direct use and run
  `composer update brightnucleus/validation`. All six application
  upgrades passed. PHP 8.0 and 8.6 each tested a PHP 7.4 lock, a
  direct requirement and a transitive install. No other package moved.
  Keep Keys locked until the [D7 rollout](decisions.md#d7--coordinate-upgrades-for-native-keys-serialization).
- **M3 · Exceptions.** Strict manifest validation warns about the existing
  `>=0.2` requirement. Preserve it for compatible locks. Both Validation
  versions passed on PHP 8.0 and 8.6 with Exceptions v0.2.0, v0.2.1,
  v0.2.3–v0.2.5, v0.3.0 and v0.4.0. Pinning
  [v0.2.2](https://github.com/brightnucleus/exceptions/blob/6d41bc26c3aff956e46e5ee4fa00d053fe0516f5/composer.json)
  blocked both installs because its Assert branch was unavailable.
- **M4 · Consumers.** The current [Keys](https://github.com/brightnucleus/keys/tree/378f8877ad7daf2edd54ef689d365fcf06578393)
  and [Values](https://github.com/brightnucleus/values/tree/bcd983e0629e3b92bd60484c39fbbadadda22a7d)
  suites passed against both Validation versions in all eight dependency
  sets per package. The 32 runs exercised 25 tests and 73 assertions for
  Keys or 76 tests and 96 assertions for Values. Only Validation changed
  within each pair. Ramsey UUID 3.9.7 emitted the same PHP 8.4+ deprecation.
- **M5 · Applications.** On PHP 8.0 and 8.6, Admin Page admitted 0.2.0
  through Options Store. Form retained v0.1.0 and rejected 0.2.0 under
  `^0.1.0`. Both ran the fixture. The released Keys serialization and
  JSON deprecations remain on PHP 8.1+. With either Validation version,
  the [storage fixture](../tests/fixtures/options-store.php) on PHP 8.5.4
  reproduced the Values string filter deprecation and Options Store
  v0.1.12 rejecting its stored integer. These checks used standalone PHP.
  See [L6](unfinished-packages.md) for WordPress hooks and support limits.

## Recheck

From Duct Tape with the reviewed sibling checkouts, run the shared suite
and compare both consumers. Default and `--fresh` installs of Validation
both resolve from the manifest.

```bash
bin/duct-tape release-plan validation keys values options-store
bin/duct-tape triage --refresh validation
BN_MIN_TESTS=3 bin/duct-tape verify validation --fresh \
  -- php "$PWD/../.github/ci/phpunit.php"
BN_MIN_TESTS=25 bin/duct-tape verify keys --fresh --local validation=0.2.0 \
  --class 'validation=BrightNucleus\Validation\Validatable' \
  -- php "$PWD/../.github/ci/phpunit.php"
BN_MIN_TESTS=76 bin/duct-tape verify values --fresh --local validation=0.2.0 \
  --class 'validation=BrightNucleus\Validation\Validatable' \
  -- php "$PWD/../.github/ci/phpunit.php"
```

Check the loaded files and both success messages in Admin Page's
dependency graph. Only Validation should change between installs.

```bash
bin/duct-tape verify admin-page --fresh --local validation=0.2.0 \
  --class 'validation=BrightNucleus\Validation\Validatable' \
  --class 'keys=BrightNucleus\Keys\Key' \
  --class 'values=BrightNucleus\Values\Value\IntegerValue' \
  -- php -d error_reporting=-1 "$PWD/tests/fixtures/validation.php"
```

After a separately authorized release, match the tag to the Packagist
source reference. Repeat the Keys and Values checks with
`--with brightnucleus/validation:0.2.0` in place of `--local validation=0.2.0`.
