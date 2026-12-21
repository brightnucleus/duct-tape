# E3 · Static Facade 0.2.0 review

**21 December 2026 · No remaining verification blockers.** Propose a
[breaking minor](decisions.md#d3--preserve-compatibility-and-release-deliberately)
for the PHP 8.0 minimum. Keep `^0.1` on older PHP. No tag or release was created.

| Published base | Proposed commit on `master` | Changes |
| --- | --- | --- |
| [v0.1.1 · 391e9bd](https://github.com/brightnucleus/static-facade/tree/391e9bd9b11c5eed4c2691bbbfa1bf99bdfc7bb3) | [0.2.0 · b137153](https://github.com/brightnucleus/static-facade/tree/b1371536c726ba54ec51d0f883e15b5b6d411e33) | [Five direct commits](https://github.com/brightnucleus/static-facade/compare/391e9bd9b11c5eed4c2691bbbfa1bf99bdfc7bb3...b1371536c726ba54ec51d0f883e15b5b6d411e33) covering README wording, [P8](https://github.com/brightnucleus/duct-tape/issues/22), shared tests, quality checks and scalar conversions |

GitHub and Packagist agreed on both tags. Neither the catalog nor
Packagist listed a direct consumer. There were no issues, PRs, milestones
or GitHub releases.

## Compatibility

- **F1 · Argument names.** v0.1.1 indexed short calls by position. The
  [tests](https://github.com/brightnucleus/static-facade/blob/b1371536c726ba54ec51d0f883e15b5b6d411e33/tests/ForwardingTest.php)
  for a skipped default and a mixed variadic call both failed on the tag
  on PHP 8.0–8.6. Unpacking up to four arguments preserves parameter names,
  defaults, variadic keys and strict scalar checks.
- **F2 · Longer calls.** The first P8 change unpacked every call. On
  `33ee1af`, three new cases with numeric strings threw `TypeError` on
  every PHP 8.0–8.6 run. The [fix](https://github.com/brightnucleus/static-facade/commit/b1371536c726ba54ec51d0f883e15b5b6d411e33)
  restores the tag's unqualified `call_user_func_array` for five or more
  arguments. Positional, named and mixed calls again accept compatible
  scalar conversions. Four arguments still reject a numeric string for
  an integer. Five still reject a nonnumeric string. Qualifying the
  callback with a leading backslash also lost the conversions in the
  strict trait. Pass the declared types at every argument count.
- **F3 · Errors and instances.** The default missing-method diagnostic
  retains the exception class, declaring class and encoded arguments.
  Using `self::class` removes the tag's PHP 8.3+ deprecation. Both the
  abstract class and direct trait consumers reused and replaced the
  selected object and propagated the original target exception. Explicit
  facade methods and custom exceptions still take precedence.

## Verification

All 16 local configurations and nine [hosted test jobs](https://github.com/brightnucleus/static-facade/actions/runs/50784884366)
passed **20 tests and 27 assertions** each with zero skips. Local checks
covered locked and fresh installs on PHP 8.0–8.6, lowest dependencies on
8.0 and Xdebug on 8.3. All 14 executable statements were covered. Lowest
selected PHPUnit 9.6.33 and Exceptions v0.2.0. The lock uses PHPUnit
9.6.39 and Exceptions v0.4.0. Lint, platform checks and `composer check`
passed. Local and [hosted quality checks](https://github.com/brightnucleus/static-facade/actions/runs/50784884397)
matched 35 PHPCS and two PHPStan findings with none new or stale.
PHPCompatibility found none.

GitHub marked all six development lock alerts fixed on 19 December.
[P8](https://github.com/brightnucleus/static-facade/commit/ab5813db34d097e19bbc68134b997ae6de56b27a)
upgraded PHPUnit 5.6.2 (two alerts) and removed Symfony YAML 3.1.5
(four). None were open or dismissed after the candidate push. Composer
2.11.4 reported seven advisories for the old lock and none for the new one.

## Consumer upgrades

Disposable Composer applications installed the published tags and Git
ZIPs of the reviewed commits offered as 0.2.0. The loaded files and
references matched the selected packages. All five public and protected
methods matched v0.1.1 on PHP 8.0–8.6, including visibility, parameter
names, types and defaults.

- **M1 · Retain 0.1.x.** With both lines available, PHP 7.4.33 installed
  v0.1.1 with Exceptions v0.3.0 and rejected `^0.2`. On PHP 8.0–8.6,
  `^0.1` retained v0.1.1 and allowing both lines selected 0.2.0.
- **M2 · Upgrade.** On PHP 8.0+ allow `^0.2` and update only
  `brightnucleus/static-facade`. All six facade checks passed after
  updating locks on PHP 8.0 and 8.6. Each runtime tested the PHP 7.4
  lock and two native locks with different Backtracer versions.
  Exceptions and Backtracer stayed locked.
- **M3 · Exceptions.** Strict Composer validation warns about the existing
  `>=0.2` requirement. Preserve it for compatible locks. On PHP 8.0 and
  8.6, v0.2.0, v0.2.1, v0.2.3–v0.2.5, v0.3.0 and v0.4.0 passed.
  Pinning [v0.2.2](https://github.com/brightnucleus/exceptions/blob/3b845348bb934599e39bfa8f838185b219ddd5a9/composer.json)
  prevented a fresh install with either facade because its development
  branch of `beberlei/assert` was unavailable. Move that pin to a
  resolvable version before testing the upgrade.
- **M4 · Caller detection.** The [application fixture](../tests/fixtures/facade-caller.php)
  ignores the probe and facade classes. Add `call_user_func_array` to
  the application's ignored functions for long calls. Without that
  filter the probe reported the callback in the global namespace on
  PHP 7.4, 8.0 and 8.6. With the filter, both facade versions resolved the
  closure for zero, four and five arguments on PHP 8.0–8.6 with
  [Backtracer 0.2.0](namespace-backtracer-release.md). Both tags passed
  on PHP 7.4. On 8.6 Backtracer v0.1.1 still misidentified the closure
  namespace with either facade, including after a facade-only update.
  The two upgrades can proceed independently.

## Recheck

From Duct Tape with the reviewed sibling checkouts, run the following.
Repeat without `--fresh` for the tracked development lock.

```bash
bin/duct-tape release-plan namespace-backtracer static-facade
bin/duct-tape triage --refresh static-facade
BN_MIN_TESTS=20 bin/duct-tape verify static-facade --fresh \
  -- php "$PWD/../.github/ci/phpunit.php"
```

On PHP 8.4+ use the Backtracer fix in both runs. Run the fixture directly
to avoid extra test runner frames. Check the first facade comes from
v0.1.1 and the second from the reviewed checkout at `b137153`.

```bash
(
    set -eu
    fixture="$PWD/tests/fixtures/facade-caller.php"
    backtracer=$(cd ../namespace-backtracer && pwd)
    facade=$(cd ../static-facade && pwd)
    temp=$(mktemp -d)
    trap 'rm -rf "$temp"' EXIT
    cd "$temp"
    echo '{}' > composer.json
    composer config repositories.backtracer path "$backtracer"
    composer --no-plugins --no-scripts -n require \
        brightnucleus/namespace-backtracer:dev-master 'brightnucleus/static-facade:^0.1'
    composer show --path brightnucleus/static-facade
    php -d error_reporting=-1 "$fixture"
    composer config repositories.facade path "$facade"
    composer --no-plugins --no-scripts -n require brightnucleus/static-facade:dev-master
    composer show --path brightnucleus/static-facade
    php -d error_reporting=-1 "$fixture"
)
```

After a separately authorized release, check the tag and Packagist source
reference. Repeat the second install without the facade path repository,
requiring the exact published 0.2.0.
