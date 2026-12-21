# E3 · Options Store 0.2.0 review

**21 December 2026 · Experimental, publication blocked.** Confirm a
caller and ongoing maintenance for Options Store and Values under
[D5](decisions.md#d5--review-maintenance-status-before-scheduling-releases).
The proposed [breaking minor](decisions.md#d3--preserve-compatibility-and-release-deliberately)
requires PHP 8.0+. Keep `^0.1` on PHP 7.4 and with Form. No tag or
release was created.

| Published base | Proposed commit on `master` | Changes |
| --- | --- | --- |
| [v0.1.12 · 9a9ef2a](https://github.com/brightnucleus/options-store/tree/9a9ef2a160bbacd69fe3e9db0be8ed89e6905ef1) | [0.2.0 · d76d429](https://github.com/brightnucleus/options-store/tree/d76d429adec123631b45237b89c302f03c8e06d6) | [Two direct commits](https://github.com/brightnucleus/options-store/compare/9a9ef2a160bbacd69fe3e9db0be8ed89e6905ef1...d76d429adec123631b45237b89c302f03c8e06d6) covering [P9](https://github.com/brightnucleus/duct-tape/issues/23), repository ownership and the PHPUnit minimum |

GitHub and Packagist agreed on all 13 tags. There were no issues, PRs,
milestones or GitHub releases. The catalog and [Packagist](https://packagist.org/packages/brightnucleus/options-store/dependents)
both listed Admin Page and Form as direct consumers.

## Compatibility

Fresh Composer applications compared the tag and proposed Git ZIP on
PHP 8.0–8.6. All 27 existing types matched, including 362 public and
protected members counted with inherited members per type. The only new
type is internal. All 14 serialized samples per PHP version matched the
tag byte for byte, including a store with a volatile repository.

- **F1 · Repository ownership.** Five [regression cases](https://github.com/brightnucleus/options-store/blob/d76d429adec123631b45237b89c302f03c8e06d6/tests/PersistenceTest.php)
  failed at `0840b0d` on PHP 8.0 and 8.6. Registering a second repository
  for the same key redirected writes and could even change the first
  option's type. The candidate tracks owners by object identity and clones
  a reused schema option for the second repository. Aggregates use the first
  matching repository. Standalone options and key-only lookups still use
  the most recent registration.
- **F2 · Writes and retries.** Keep the store alive. After an identity map
  purge, fetch the option again. Writing through a purged handle or one
  whose repository expired now throws `UnknownOptionKey`. Setters still
  return the option. Check `save()` or `persist()` for failure. Retry
  `persist()` on the same store. Aggregates still attempt the other writes.
- **F3 · Validation.** Both versions accepted 81 and rejected 111 of 192
  setter cases per PHP version. Failed setters kept the prior value. In
  15 cases the tag called a missing factory and raised `Error`. The
  candidate raises `FailedToValidate`. Pass integers to the public setter.
  Use `Value::CAN_BE_EMPTY` for zero. Only canonical decimal strings in
  the PHP integer range convert on read. Leading zeroes, fractions,
  trailing text and overflow remain invalid.

## WordPress and plugin order

Eight runs used WordPress 6.0.19 / PHP 8.1.34 and 7.2 / PHP 8.6.1
with MySQL 8.0.46. Each pair tested both versions in a direct application
and an Admin Page install with simulated Config 0.5.2 and Values 0.3.0.
These tests exercised the repository directly. See [L6](unfinished-packages.md#wordpress-checks)
for the separate callback and submission failures.

- **WP1 · Prefixes.** With `first_label` and `second_label`, the tag wrote
  the first handle's value to the second prefix. The candidate kept
  both independent. Returning the previous value from WordPress's
  `pre_update_option_first_label` filter made persistence fail. Removing
  the filter allowed a retry. The other prefix was untouched.
- **WP2 · Storage.** After flushing caches and clearing the identity map,
  the tag rejected `42`, `-7` and both PHP integer limits. It returned
  optional zero as a string. The candidate restored all five as integers.
  A second persist succeeded without an update event or changed SQL bytes.
- **WP3 · Bundled copies.** Twenty separate PHP 8.0 and 8.6 processes
  loaded Form with v0.1.12 and Admin Page with the proposal in both orders.
  Each process preloaded nothing, the identity map, the repository, the
  option trait or a whole store before the second autoloader. All 20
  single-store writes worked, including after a purge. With a duplicate
  key, all six cases using both the new repository and trait routed the
  write correctly, even with an old map. Calling new methods on that
  map failed in an earlier local build. Keeping ownership in a separate
  internal class fixed that failure. The other 14 still wrote to
  the wrong prefix. Align all plugin copies or isolate their namespaces.
  Inspect prior values under both prefixes against a backup. The upgrade
  cannot infer the intended owner of historical writes.

## Verification

The shared runner passed **40 tests and 136 assertions** with zero skips
in the seven current jobs using [Config 0.5.2](config-release.md) and
[Values 0.3.0](values-release.md), the lowest PHP 8.0 job with Config
v0.4.7 and simulated Values, and PHP 8.3 coverage (155 of 238 statements).
Keys stayed at v0.1.2 throughout. Options Store has no hosted workflows.

| Control | PHP 8.0 | PHP 8.1–8.6 |
| --- | --- | --- |
| Published Config v0.5.1 and Values v0.2.0 | Config fails to load | Four strict `FILTER_SANITIZE_STRING` errors per run |
| Change only Config to 0.5.2 | Passed | Same four errors per run |
| Change only Values to 0.3.0 | Same Config failure | Passed on every minor |
| Both proposals | Passed | Passed on every minor |

**F4 · Extra lowest job on PHP 8.6.** Six tests failed with Config
v0.4.7. Under a strict handler `ConfigFactory::createFromArray()` caught
the implicit nullable constructor diagnostic and returned null. This
reproduced through v0.4.12 and v0.5.0. With Exceptions v0.4.0, Config
v0.5.1 and simulated 0.5.2 each passed all 40 tests. Config 0.5.x
requires Exceptions 0.4+, so updating only Config from the lowest lock
failed resolution. Avoid v0.5.1 on PHP 8.0.

**F5 · Tooling.** GitHub marked the old [PHPUnit advisory](https://github.com/sebastianbergmann/phpunit/security/advisories/GHSA-vvj3-c3rp-c85p)
fixed on 19 December. Composer 2.11.4 blocked the tag's `~6` development
solve. Removing only development requirements restored it. Development
now requires `^9.6.33`. Lowest and current selected PHPUnit 9.6.33 and
9.6.39 and Doctrine Collections 1.6.8 and 1.8.0. Lint, platform checks,
temporary lock audits, optimized autoloading and `composer check` passed
on the compatible sets. There is no tracked lock. Strict validation
warns about four unbounded Bright Nucleus requirements. The local library
profile matched all 83 PHPCS and 13 PHPStan findings with none new.
PHPCompatibility found none.

## Consumer upgrades

PHP 7.4.33 selected v0.1.12 and rejected `^0.2`. On PHP 8.0 and 8.6
each application started from a PHP 7.4 lock and a native lock. The
[storage fixture](../tests/fixtures/options-store.php) checked prefixes
before loading Config. Keep Keys locked to `^0.1` until the
[D7 rollout](decisions.md#d7--coordinate-upgrades-for-native-keys-serialization).
The v0.1.2 key still emits serialization and JSON deprecations on PHP 8.1+.

- **M1 · Direct and Admin Page.** All eight targeted updates changed
  only Options Store. Both native PHP 8.0 locks retained broken Config
  v0.5.1. All eight joint updates passed with simulated Options Store,
  Config and Values. The four older locks also moved Exceptions from
  v0.3.0 to v0.4.0. Admin Page v0.1.6 permits the proposal via `>=0.1.6`.
- **M2 · Form.** The [untagged checkout](https://github.com/brightnucleus/form/tree/001957f31cccdba1f4c50552fa92a5b6223fe314)
  rejected all four updates under `^0.1.0`. Changing just that requirement
  to `^0.2` in disposable copies allowed all four. Integer reload and
  [both text controls](../tests/fixtures/values.php) passed. Its other
  constraints still exclude proposed Values, Validation and current
  Exceptions. Keep both consumers experimental under [D13](decisions.md#d13--keep-admin-page-form-and-chainmail-experimental).

## Recheck

Run from Duct Tape with clean sibling checkouts. On PHP 8.5.4 the
suite comparison exits nonzero because the published control fails
four tests. Check the local result separately. Admin Page should
reproduce both tag failures and pass both candidate checks. Form
exercises the old line.

```bash
bin/duct-tape release-plan validation keys values options-store
bin/duct-tape triage --refresh options-store
BN_MIN_TESTS=40 bin/duct-tape verify options-store --fresh \
  --local config=0.5.2 --local values=0.3.0 --with brightnucleus/keys:0.1.2 \
  --class 'config=BrightNucleus\Config\Config' --class 'keys=BrightNucleus\Keys\Key' \
  --class 'values=BrightNucleus\Values\Value\StringValue' -- php "$PWD/../.github/ci/phpunit.php"
bin/duct-tape verify admin-page --fresh --local options-store=0.2.0 \
  --with brightnucleus/keys:0.1.2 --class 'keys=BrightNucleus\Keys\Key' \
  --class 'options-store=BrightNucleus\OptionsStore\ConfigurableOptionsStore' \
  -- php -d error_reporting=-1 "$PWD/tests/fixtures/options-store.php"
bin/duct-tape verify form --fresh --with brightnucleus/keys:0.1.2 \
  -- php -d error_reporting=-1 "$PWD/tests/fixtures/options-store.php"
```

Repeat the Admin Page command with `-d auto_prepend_file="$map"` after
`php` to exercise the old map. Set `map=$(mktemp)`, run
`git -C ../options-store show v0.1.12:src/OptionRepository/IdentityMap.php > "$map"`
and remove that file afterwards. The fixture uses in-memory WordPress
functions. Recheck WP1–WP3 in the caller's environment before deployment.
If Config and Values are separately approved and published, repeat
fresh and migrated installs without local repositories or test pins.
Verify the tag and Packagist SHA before relying on any publication.
