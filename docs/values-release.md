# E3 · Values 0.3.0 review

**21 December 2026 · Experimental, publication blocked.** The proposed
[breaking minor](decisions.md#d3--preserve-compatibility-and-release-deliberately)
requires PHP 8.0+. Keep `^0.2` on PHP 7.4 and with Form. Under
[D5](decisions.md#d5--review-maintenance-status-before-scheduling-releases),
confirm an active caller and ongoing maintenance before scheduling a
release. No tag or release was created.

| Published base | Proposed commit on `master` | Changes |
| --- | --- | --- |
| [v0.2.0 · e9bdfbe](https://github.com/brightnucleus/values/tree/e9bdfbec949f6f964631aacaccaa98a0f13d916f) | [0.3.0 · c9caf3b](https://github.com/brightnucleus/values/tree/c9caf3bad0244205c8bdb29e1685676ad7371959) | [Two direct commits](https://github.com/brightnucleus/values/compare/e9bdfbec949f6f964631aacaccaa98a0f13d916f...c9caf3bad0244205c8bdb29e1685676ad7371959) covering [P9](https://github.com/brightnucleus/duct-tape/issues/23), failure messages, malformed UTF-8 output and the PHPUnit minimum |

GitHub and Packagist agreed on all three tags. There were no issues,
PRs, milestones or GitHub releases. The catalog and [Packagist](https://packagist.org/packages/brightnucleus/values/dependents)
both listed Form and Options Store as direct consumers.

## Compatibility

Fresh Composer applications installed v0.2.0 and a Git ZIP of `c9caf3b`
offered as 0.3.0 on PHP 8.0–8.6. A PHP 7.4.33 application used v0.2.0.
Installed references and reflected paths matched. All 55 public and
protected members across 12 types matched on each PHP 8 version.

- **F1 · Storage and output.** The 32 samples included 24 strings, five
  integers, two email values and a NullValue. Raw values, sanitized bytes,
  string casts, HTML, attributes and JavaScript output matched the tag.
  A second save preserved previously encoded quotes. Ampersands remain
  literal in storage and are escaped on output, including those in stored
  entities. Keep the existing filter by name while PHP provides it.
  Replacing it with HTML escaping would change persisted data.
- **F2 · Encoding.** Four checks failed at `bcd983e` on PHP 8.0 and 8.6.
  One reproduced an iconv notice on malformed UTF-8 under a strict error
  handler. The candidate returns the same empty output without the notice
  and retains the original bytes. Both packages matched with mbstring,
  iconv alone, both or neither. Without either function even valid input
  renders empty. Enable at least one for output and use the filter
  extension for validation and sanitization.
- **F3 · Failures.** The other three checks caught a missing class name
  at construction, the previous value appearing in a failed assignment's
  message and an array-to-string warning during email sanitization.
  Passing the concrete class name avoids casting the value object.
  The failure factories still include the rejected argument in messages.
  Catch the exception type rather than matching message text.
- **F4 · Inputs.** All 384 constructor and setter cases per install
  agreed, with 154 accepted and 230 rejected. A rejected setter kept the
  previous value. Required values still treat `0` and `"0"` as empty.
  Use `Value::CAN_BE_EMPTY` for optional zeroes. The legacy check also
  accepts empty input with an unrelated nonzero flag. Tightening that
  behavior would reject inputs accepted by the tag. NullValue still
  returns `''`, now checked with strict assertions.
- **F5 · Native records.** Each of 15 readers restored all 32 locally
  generated records from each of 15 writers. All 7,200 reads preserved
  types, flags, values and output. PHP 8.1+ wrote the inherited email
  properties first. PHP 7.4 and 8.0 wrote `validated` first. Both
  versions read either order. This does not change the separate
  [Keys rollout](decisions.md#d7--coordinate-upgrades-for-native-keys-serialization).

## Verification

The shared runner passed **79 tests and 112 assertions** with zero skips
in ten local jobs. Current dependencies ran on PHP 8.0–8.6 and lowest
on 8.0 and 8.6. Coverage on 8.3 executed 85 of 99 statements. Four more
suite runs passed on 8.0 and 8.6 with `mb_check_encoding` or `iconv`
disabled individually. Values has no hosted workflows. The local library
profile found 129 PHPCS and 16 PHPStan findings, 11 fewer in total and
none new. PHPCompatibility found none.

GitHub marked the high-severity [PHPUnit advisory](https://github.com/sebastianbergmann/phpunit/security/advisories/GHSA-vvj3-c3rp-c85p)
fixed on 19 December. Composer 2.11.4 blocked the tag's `^6` development
solve. Removing only development requirements restored it. Development
now requires `^9.6.33`, excluding affected 9.6 versions. Lowest and
current selected PHPUnit 9.6.33 and 9.6.39, Doctrine Collections 1.6.8
and 1.8.0, and Exceptions v0.2.0 and v0.4.0 respectively. Temporary
lock audits, lint, platform checks and `composer check` passed. There
is no tracked lock. Strict manifest validation still warns about
unbounded Exceptions and Validation requirements.

## Consumer upgrades

- **M1 · Locks.** PHP 7.4 selected v0.2.0 and rejected `^0.3`. On PHP
  8.0 and 8.6 a direct application, Options Store v0.1.12 and Admin Page
  each upgraded both a PHP 7.4 lock and a native lock. In all 12 cases
  only Values changed. Options Store's `>=0.2` admits 0.3.0. Use a
  targeted `composer update brightnucleus/values` with Keys locked.
- **M2 · Form.** The [untagged checkout](https://github.com/brightnucleus/form/tree/001957f31cccdba1f4c50552fa92a5b6223fe314)
  rejected all four upgrades under `^0.2.0`. Changing only that constraint
  to `^0.3` in disposable copies allowed all four. The [string fixture](../tests/fixtures/values.php)
  exercised both text controls, a real Options Store repository with
  in-memory WordPress functions, a second save and a string zero. See
  [L6](unfinished-packages.md) for separate hook and submission failures.
- **M3 · Options Store.** With [0840b0d](https://github.com/brightnucleus/options-store/tree/0840b0dfba04980a479031bd52ebc25aa0a5a96e),
  simulated Config 0.5.2 and Keys v0.1.2, both Values versions passed
  current and lowest on PHP 8.0. On 8.1–8.6 v0.2.0 triggered four
  `FILTER_SANITIZE_STRING` errors per run. Updating only Values restored
  all 34 tests and 110 assertions in every case. The [integer fixture](../tests/fixtures/options-store.php)
  still hit Config v0.5.1's loading failure in six of 27 fresh consumer
  installs and v0.1.12's integer rejection in the remaining 21.

## Recheck

From Duct Tape with the reviewed sibling checkouts, compare Validation
versions, then change only Values in Admin Page. Keep Form on its
declared requirements.

```bash
bin/duct-tape release-plan validation keys values options-store
bin/duct-tape triage --refresh values
BN_MIN_TESTS=79 bin/duct-tape verify values --fresh --local validation=0.2.0 \
  --class 'validation=BrightNucleus\Validation\Validatable' \
  -- php "$PWD/../.github/ci/phpunit.php"
bin/duct-tape verify admin-page --fresh --local values=0.3.0 \
  --class 'values=BrightNucleus\Values\Value\StringValue' --class 'keys=BrightNucleus\Keys\Key' \
  -- php -d error_reporting=-1 "$PWD/tests/fixtures/values.php"
bin/duct-tape verify form --fresh --class 'values=BrightNucleus\Values\Value\StringValue' \
  --class 'keys=BrightNucleus\Keys\Key' -- php -d error_reporting=-1 "$PWD/tests/fixtures/values.php"
```

On PHP 8.5.4 this comparison exits nonzero because the published control
fails four tests. Verify the local result separately.

```bash
BN_MIN_TESTS=34 bin/duct-tape verify options-store --fresh --local values=0.3.0 \
  --with brightnucleus/keys:0.1.2 --class 'values=BrightNucleus\Values\Value\StringValue' \
  --class 'keys=BrightNucleus\Keys\Key' -- php "$PWD/../.github/ci/phpunit.php"
```

If separately authorized and released, match the tag to Packagist and
replace `--local values=0.3.0` with `--with brightnucleus/values:0.3.0`.
Before advancing Options Store repeat a fresh published install with
Config 0.5.2 and no temporary constraints.
