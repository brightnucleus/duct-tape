---
name: bn-verify
description: Verify a Bright Nucleus change in standalone PHP, Composer consumers and real WordPress. Compare released dependencies with selected local package revisions and diagnose differences.
---

# Verify a cross-package change

Select the changed package and the smallest consumer path that exercises its
contract. Start with `bin/duct-tape inventory view` and
`bin/duct-tape doctor @pilot` for the example below. A view change can
reach a WordPress shortcode through
`config → view → shortcodes`. Check the package in isolation before using a
consumer so another project's dependencies cannot supply a missing requirement.

## Run from Duct Tape

Use the [isolated Composer workflow](../../../README.md#compare-published-and-local-dependencies)
with verified sibling clones or the same `--root DIR` used for sync.
Check the tracked lock and a fresh solve separately. For example, after
checking `config` on its own, run the focused consumer comparison.

```sh
bin/duct-tape verify config -- php vendor/bin/phpunit --no-coverage
bin/duct-tape verify view --fresh --local config \
  --class 'config=BrightNucleus\Config\ConfigFactory' \
  -- php vendor/bin/phpunit --no-coverage --filter testCustomConfig tests/ViewBuilderTest.php
```

If [Doctrine 3 blocks loading](https://github.com/brightnucleus/duct-tape/issues/17),
record the failure and rerun with `--with 'doctrine/collections:^2'` before
`--`. Report the temporary constraint. The command after `--` runs in each
install. Confirm the intended test ran in both. The local dependencies are
live symlinks, so avoid commands that write to their source trees.

## Prove which version runs

Use two clean copies of the same consumer with separate vendor directories.
Keep PHP, extensions, development tools and unrelated dependency versions
equal. Record any differences that cannot be held fixed.

1. **Released control.** Resolve the intended published versions. Check the
   lock and source references. Distinguish a package's committed lock from a
   fresh downstream solve.
2. **Local candidate.** In the second disposable root only, put Composer
   `path` repositories for the selected clones before Packagist. Use the actual
   Composer names and update just the relevant dependency set. If a branch
   fails a constraint, record the conflict before testing a proposed version.
   A path repository may report `dev-master` even at the tagged commit. For
   an identical-source control, compare the clean checkout's HEAD with
   the published lock's `source.reference` before setting the path repository's
   `options.versions` mapping to the matching tag. Label a simulated candidate
   version explicitly and keep it out of release evidence. For instance,
   `--local config=0.5.2` simulates that version in the local copy.
3. **Source check.** Verify the lock, path and a representative loaded class.
   Reject a comparison if Composer silently used a release instead of the
   checkout. Run this example from a consumer of `brightnucleus/view`.

```sh
composer show brightnucleus/view --path
php -r 'require "vendor/autoload.php"; echo realpath((new ReflectionClass(BrightNucleus\Views::class))->getFileName()), PHP_EOL;'
```

## Choose the test environment

For `boilerplate`, use the [generator rehearsal](../../../README.md#check-the-package-generator)
on a trusted checkout. It runs the Composer creation hooks in temporary copies.
Check the generated library on the default PHP minimum and the selected override.

| Scope | Evidence |
| --- | --- |
| PHP unit | Inspect the actual PHPUnit configuration and test scripts. Start with the focused test, then run the affected suite on the supported minimum and current PHP. |
| WordPress unit | Where the bootstrap supplies mocks, verify registration arguments, return values and error handling without a database. |
| WordPress integration | Inspect the package's wp-env mappings and `WP_TESTS_DIR`. Use a disposable database, real core and the integration bootstrap. Verify a known test ran and assert observable results such as rendered content and enqueue counts. |
| Multiple plugins | If dependency collisions are suspected, test independently installed plugins in both load orders and record the actual loaded class paths. |

For `shortcodes` and `collection`, inspect `tests/Unit`, `tests/Integration` and
`phpunit-integration.xml` separately. The default XML may discover both suites
under the unit bootstrap. A missing WordPress library can terminate the
bootstrap with a message and a successful exit status. Check counts, risky,
incomplete and skipped tests, not just the exit code.
Use the [shared PHP test instructions](../../../docs/testing.md) to reproduce
the current and lowest dependency jobs. Record the workflow SHA, PHP version,
JUnit counts and final job result in [T1](https://github.com/brightnucleus/duct-tape/issues/11)
when working on the pilot. Keep a passing stub or unit test separate from the
[T3 real WordPress check](../../../docs/wordpress.md).

Run `tests/wordpress/run.sh` for the published plugins on both PHP and
WordPress pairs. Use `--local config=0.5.2` for the [Config rehearsal](../../../docs/config-release.md)
with either or both plugins upgraded. Use `--local invoker=0.3.1` to check
the WordPress `_()` fallback. Run the [standalone comparisons](../../../docs/invoker-release.md#recheck)
separately because core defines that function before loading plugins.
For the [View rehearsal](../../../docs/view-release.md) add `--local view=0.5.2`
and check which plugin supplies Doctrine in each order. Use `--local view`
for a clean copy of the locked tag. Rehearse unrestricted Shortcodes
resolution separately because both plugin locks constrain Doctrine.
Use `--local custom-content=0.3.0` for the [Custom Content rehearsal](../../../docs/custom-content-release.md).
Check translated post messages and links in both installs. Recheck PHP 8.0
separately because the lower WordPress pair uses PHP 8.1.
Use `--local dependencies=0.4.0` to check the emitted script tags, inline
code and admin hook suffixes. Run the [standalone and consumer checks](../../../docs/dependencies-release.md#recheck)
separately for missing handles without gettext and Testbed's installer constraints.
Use `--local shortcodes=0.5.1` for renamed and reordered factories, theme
overrides and the zero attribute in both the template and localized script.
Repeat the [Shortcodes checks](../../../docs/shortcodes-release.md#recheck)
without the CI constraints for Config and Doctrine when reviewing a release.
Use `--local settings=0.2.0` without `--collection` to check menu callbacks,
the form nonce, saved values and footer output with and without Dependencies.
Repeat the [Settings checks](../../../docs/settings-release.md#recheck)
for the tracked lock, fresh PHP 8.0 installs and rejected menus outside WordPress.
Use the same `--root DIR` as sync. Add `--collection` only
with that experimental checkout present. Check reflected paths in both
plugin orders, rendered HTML, one queued script and localization, content registration and any
query result. Record the Doctrine 2.6.0 lock and PHP 8.0 blocker. Use
`tests/wordpress/pilot.sh` to recheck failure detection in disposable clones.

For Injector, run the [provider and proxy checks](../../../docs/injector-release.md#recheck)
in Service Locator with its lock and a fresh solve. Check shared identity
and lookup errors, then confirm the generated proxy initializes once and
preserves `mixed` values. Recheck PHP 8.0 separately from the development
lock. Include Config, Proxy Manager LTS and Laminas Code in the migration.
For [Service Locator](../../../docs/service-locator-release.md#recheck), compare
the suite and both fixtures with published dependencies and with Config
0.5.2 and Injector 0.6.0 together. Check the actual Interop and PSR-11
interfaces. Rehearse a joint application update separately from the
PHP 8.4.1+ development lock.

For [Namespace Backtracer](../../../docs/namespace-backtracer-release.md#recheck),
test real nested calls and supplied frames. Compare the raw caller with
the reflected closure name and the namespace with the declaring function's
namespace. Check both sides of PHP 8.4. Run the facade fixture directly
in a disposable application so a test runner adds no extra stack frames.

For [Static Facade](../../../docs/static-facade-release.md#recheck), keep
Backtracer fixed while upgrading the facade. Verify strict scalar types
at four arguments and numeric string conversion at five. Ignore the
`call_user_func_array` frame in the application when tracing longer calls.
Check the locked Exceptions version and the missing-method message.

For [Validation](../../../docs/validation-release.md#recheck), change only
Validation in the Keys and Values suites and in the application lock.
Check both exception interfaces with an SPL base class so the parent
class cannot supply the interface under test. Keep Keys locked until
the [serialization rollout](../../../docs/decisions.md#d7--coordinate-upgrades-for-native-keys-serialization).

For [Keys](../../../docs/keys-release.md#recheck), hold the other packages
fixed. Check both native formats with the [shared object fixture](../../../tests/fixtures/keys-serialization.php).
Test custom payload hooks separately and confirm that old readers reject
new records. Check UUID loading under the application's error handler
before the test bootstrap initializes Ramsey's factory.

For [Values](../../../docs/values-release.md#recheck), keep Keys locked.
Compare raw bytes, sanitized storage, a second save and each output
context with the [string fixture](../../../tests/fixtures/values.php).
Test malformed UTF-8 with mbstring and the iconv fallback. Form pins
`^0.2.0`. Keep any change to that constraint in a disposable copy.

For [Options Store](../../../docs/options-store-release.md#recheck), keep
Keys at v0.1.2. Compare Config and Values separately. Give two live stores
the same key and different prefixes. Check a retained option, a fresh lookup
and a failed write followed by a retry before clearing the identity map.
Then flush WordPress caches, reopen the store and compare integer types
with the database strings. Check which repository and option trait each
plugin order loads.

For [Country Codes](../../../docs/country-codes-release.md#recheck), run
the [full comparison](../../../README.md#rehearse-country-codes) with the
pinned MaxMind CSV and English CLDR labels before accepting a new test
digest. Check both notices in the archive and repeat a locked application
upgrade with Config and Exceptions together. Preserve the old working
package and map for rollback.

For changes to [shared quality checks](../../../docs/quality.md), run
`bash quality/install.sh` and `php tests/quality.php` on PHP 8.3+.
Compare the same package and lock in both environments. Check the profile,
target versions, file count and individual findings, including the missing
tool control. Keep the tool PHP version separate from package support.

Return a matrix by consumer, source revision, runtime, test command, count and
result. Identify the first differing behavior and any blocked environments.
Remove only environments and fixtures created for this run.
