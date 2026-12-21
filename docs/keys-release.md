# E3 · Keys 0.2.0 review

**21 December 2026 · Blocked on coordinated deployment.** Propose a
[breaking minor](decisions.md#d3--preserve-compatibility-and-release-deliberately)
for PHP 8.0+ and the native record format. **Keep `brightnucleus/keys:^0.1`
in the application until every reader can upgrade.** Check UUID loading
under the application's error handler. No tag or release was created.

| Published base | Proposed commit on `master` | Changes |
| --- | --- | --- |
| [v0.1.2 · 1eb8043](https://github.com/brightnucleus/keys/tree/1eb8043fea7a61b7ef17a8a2496e3fba79723762) | [0.2.0 · 3140845](https://github.com/brightnucleus/keys/tree/31408454eea1062465a515eff0b88283f9533f4a) | [Four direct commits](https://github.com/brightnucleus/keys/compare/1eb8043fea7a61b7ef17a8a2496e3fba79723762...31408454eea1062465a515eff0b88283f9533f4a) covering [P9](https://github.com/brightnucleus/duct-tape/issues/23), CI, shared references and the PHPUnit minimum |

GitHub and Packagist agreed on all three tags. There were no issues,
PRs, milestones or GitHub releases. The catalog and [Packagist](https://packagist.org/packages/brightnucleus/keys/dependents)
both listed Options Store as the sole direct consumer.

## Native records

The [D7 policy](decisions.md#d7--coordinate-upgrades-for-native-keys-serialization)
keeps `Serializable` to read `C:` records and writes `O:` objects. Removing
the interface in disposable copies broke the legacy Key test on PHP 8.0
and 8.6. Reflection matched all 47 existing public and protected members
across four types. Only `Key::__serialize()` and `Key::__unserialize()`
were added to the public API.

Fresh applications used the real v0.1.2 or a Git ZIP of `3140845`
offered to Composer as 0.2.0. Installed references and reflected paths
matched. Each of 15 writers produced trusted local records. Each reader
checked all 15 sets of records with the network disabled.

| Writer | v0.1.2 readers on PHP 7.4 and 8.0–8.6 | Candidate readers on PHP 8.0–8.6 |
| --- | --- | --- |
| v0.1.2 on PHP 7.4 and 8.0–8.6 | 64 restored | 56 restored |
| Candidate on PHP 8.0–8.6 | 56 rejected as expected | 49 restored |

- **F1 · Payloads.** The 169 successful pairs preserved identifiers and
  shared objects. All 56 incompatible pairs returned `false` with a
  diagnostic for the new Key, UUID, custom ID and nested record. JSON,
  direct payloads and a subclass with its own paired magic methods worked
  in all 225 pairs. The two earlier tags produced identical fixture bytes
  to v0.1.2 on PHP 7.4.33.
- **F2 · Shared references.** The [new test](https://github.com/brightnucleus/keys/blob/31408454eea1062465a515eff0b88283f9533f4a/tests/KeyTest.php)
  failed on PHP 8.0 and 8.6 at `378f887`. Serializing a subclass's data
  into a separate string duplicated objects also present in the enclosing
  record. With both payload hooks inherited, PHP now serializes object
  and array data in the same graph. Both reference orders and a cycle
  through a parent object passed. The [consumer fixture](../tests/fixtures/keys-serialization.php)
  also checks rewriting an actual v0.1.2 record with `007`, a NUL byte
  and a shared UUID. It verifies the old reader rejects a new Key.
- **F3 · Custom hooks.** UUID and consumer payload hooks retain control.
  A custom hook serializing its own object into a string still copied a
  shared child on PHP 8.0 and 8.6. A subclass exposing that child directly
  through paired magic methods preserved identity. Test real subclasses
  and migrate affected ones before allowing new writes.

## UUIDs and development checks

- **F4 · Validation.** Both Ramsey 3.0.0 and 3.9.7 accepted uppercase,
  URNs, Ramsey identifiers and stringable Keys. Invalid arrays and plain
  objects now return `false` instead of throwing a type error. Tests cover
  UUID versions 1, 3, 4 and 5, byte and hex conversions, comparison and
  the timestamp and node of a restored version 1 identifier.
- **F5 · First use.** With deprecations converted to exceptions before
  autoloading, plain Keys worked on PHP 8.0–8.6. UUID construction with
  Ramsey 3.9.7 failed on 8.4–8.6 at the implicitly nullable factory
  parameter. With 3.0.0 it failed from 8.1 at `Uuid::jsonSerialize()`.
  The [test bootstrap](https://github.com/brightnucleus/keys/blob/31408454eea1062465a515eff0b88283f9533f4a/tests/bootstrap.php)
  initializes the factory before PHPUnit converts diagnostics. Rehearse
  cold starts in the actual application. Keep `^3`. Changing only that
  constraint to `^4` installed 4.10.0 but class loading failed at
  `compareTo(): int`. The [4.x interface](https://github.com/ramsey/uuid/blob/4.10.0/src/UuidInterface.php)
  also requires a Hexadecimal object where Keys promises `getHex(): string`.
- **F6 · Development dependency.** GitHub marked the high-severity
  [PHPUnit advisory](https://github.com/sebastianbergmann/phpunit/security/advisories/GHSA-vvj3-c3rp-c85p)
  fixed on 19 December. Composer 2.11.4 blocked the tag's `~6` development
  solve. Removing only development requirements restored it. The manifest
  and CI now require `^9.6.33`, excluding affected 9.6 versions. There is
  no tracked lock. Temporary lock audits passed. Strict manifest validation
  still warns about unbounded Exceptions and Validation requirements.

All ten local and nine [hosted test jobs](https://github.com/brightnucleus/keys/actions/runs/50792599364)
passed **28 tests and 85 assertions** each with zero skips. Local runs
covered current dependencies on PHP 8.0–8.6, lowest on 8.0 and 8.6,
and coverage on 8.3 with 46 of 58 statements executed. CI omits the
extra 8.6 lowest run. Current and lowest selected PHPUnit 9.6.39 and
9.6.33 respectively. Lint, platform checks and `composer check` passed.
Local and [hosted quality checks](https://github.com/brightnucleus/keys/actions/runs/50792599495)
matched 62 findings with none new or stale. Clarifying the thrown type
in PHPDoc left 60 PHPCS findings, one PHPStan finding about `new static`
and PHPCompatibility's suggestion to remove `Serializable`.

## Consumer upgrades

- **M1 · Retention.** PHP 7.4.33 selected v0.1.2 and rejected `^0.2`.
  On PHP 8.0–8.6 a direct `^0.1` requirement retained v0.1.2. Options
  Store v0.1.12 requires Keys `>=0.1`. Without the pin, Options Store,
  [Admin Page](https://github.com/brightnucleus/admin-page/tree/d044cba20a0e246fdd9301edf095df9c6e0cba88)
  and [Form](https://github.com/brightnucleus/form/tree/001957f31cccdba1f4c50552fa92a5b6223fe314)
  all selected the candidate on PHP 8.0 and 8.6. Form's constraints on
  Validation and Options Store did not protect its Keys records.
- **M2 · Locks.** All 16 upgrades passed. Each of the four applications
  updated a PHP 7.4 lock and a native lock on PHP 8.0 and 8.6. Only Keys
  changed. Serialization and, where Values was installed, the
  [validation fixture](../tests/fixtures/validation.php) passed before
  and after each update.
- **M3 · Storage.** Changing only Keys left the published failures intact.
  In 27 standalone consumer installs the [storage fixture](../tests/fixtures/options-store.php)
  hit Config v0.5.1's class-loading failure six times on PHP 8.0. The
  remaining 21 reproduced Options Store v0.1.12 rejecting its stored
  integer. With [Options Store 0840b0d](https://github.com/brightnucleus/options-store/tree/0840b0dfba04980a479031bd52ebc25aa0a5a96e),
  simulated Config 0.5.2 and Values 0.3.0, both Keys versions passed
  34 tests and 110 assertions and reloaded the integer. The 16 runs
  covered PHP 8.0–8.6 and lowest dependencies on 8.0 with the control
  pinned to v0.1.2. See [L6](unfinished-packages.md) for WordPress limits.

## Recheck

From Duct Tape with the reviewed sibling checkouts, verify both
Validation versions and then change only Keys in the consumer.

```bash
bin/duct-tape release-plan validation keys values options-store
bin/duct-tape triage --refresh keys
BN_MIN_TESTS=28 bin/duct-tape verify keys --fresh --local validation=0.2.0 \
  --class 'validation=BrightNucleus\Validation\Validatable' \
  -- php "$PWD/../.github/ci/phpunit.php"
for app in admin-page form; do
  bin/duct-tape verify "$app" --fresh --local keys=0.2.0 \
    --class 'keys=BrightNucleus\Keys\Key' \
    -- php -d error_reporting=-1 "$PWD/tests/fixtures/keys-serialization.php"
done
```

Check the loaded paths and the `C:` and `O:` success lines. Repeat with
`tests/fixtures/validation.php` and `tests/fixtures/options-store.php`.
Use only trusted records for native deserialization.

Before a separately authorized release, rehearse the [upgrade and rollback](https://github.com/brightnucleus/keys/blob/31408454eea1062465a515eff0b88283f9533f4a/README.md#upgrading-stored-identifiers).
Back up persistent records, pause writes, drain workers, deploy every
reader and restart long-lived processes before resuming writes. After new
writes, rollback requires compatible readers or restored data with later
writes reconciled. Rebuild disposable caches. After publication verify the
Packagist reference and repeat with `--with brightnucleus/keys:0.2.0`
in place of `--local keys=0.2.0`.
