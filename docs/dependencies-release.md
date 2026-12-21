# E3 · Dependencies 0.4.0 review

**21 December 2026 · Blocked on two published dependencies.** Keep the
Config v0.5.0 CI pin until a fresh PHP 8.0 install passes with published
[Config 0.5.2](config-release.md). Repeat the missing-handle checks
without `_()` with published [Invoker 0.3.1](invoker-release.md).
All three versions are [unpublished proposals](../catalog/releases.json).
The WordPress minimum remains [unconfirmed](decisions.md#d6--keep-wordpress-support-independent-of-php).

| Published base | Proposed commit on `master` | Changes |
| --- | --- | --- |
| [v0.3.5 · b2ad12e](https://github.com/brightnucleus/dependencies/tree/b2ad12e30e01c8359e2f2e5338cfcbbfd1a90892) | [0.4.0 · 0ef9fde](https://github.com/brightnucleus/dependencies/tree/0ef9fde6bfa8dcb2cda01a3298842783fccbc5f1) | [Seven direct commits](https://github.com/brightnucleus/dependencies/compare/b2ad12e30e01c8359e2f2e5338cfcbbfd1a90892...0ef9fde6bfa8dcb2cda01a3298842783fccbc5f1) covering PHP requirements, [P4](https://github.com/brightnucleus/duct-tape/issues/18), CI and asset handling |

Use a new minor under [D3](decisions.md#d3--preserve-compatibility-and-release-deliberately).
The candidate requires PHP ≥8.0, Config ≥0.5, Contracts ≥0.2, Exceptions
≥0.3 and Invoker ≥0.2. Config v0.5.0 itself requires Exceptions ≥0.4.
GitHub and Packagist agreed on all 18 tags. Six issues are closed and the
only PR was merged. No milestones or draft releases were pending.

## Compatibility

Composer 2.11.4 compared production installs of v0.3.5 and a Git ZIP
archive of `0ef9fde` offered as 0.4.0. All other dependency versions and
references matched in each PHP 8.0–8.6 pair, using Config v0.5.0 on 8.0.
Reflection confirmed the loaded paths. All 59 existing public and protected
members in six types matched, including 50 methods, four properties and
five constants. The two new `ScriptHandler` overrides keep their inherited
signatures.

- **F1 · Function lookup.** The PHP 8 update bypassed the WordPress
  function overrides [supported since 0.3.0](https://github.com/brightnucleus/dependencies/commit/bce70e605e13ea7eeb5226bed6c0b48c3416703b).
  The candidate and v0.3.5 honored all eight calls in a probe covering
  script and style checks, both enqueue hooks, localization and inline
  code. The [isolated test](https://github.com/brightnucleus/dependencies/blob/0ef9fde6bfa8dcb2cda01a3298842783fccbc5f1/tests/DependencyManagerTest.php)
  keeps these functions out of the global fallback tests.
- **F2 · Script placement.** WordPress 6.3 renamed the fifth parameter
  from `in_footer` to `args`. Invoker maps by name. The candidate supplies
  the legacy flag under both names when no explicit `args` are present.
  The [consumer](../tests/wordpress/ConsumerTest.php) captured the emitted
  head and footer tags. Both versions placed the legacy script in the
  footer on 6.0.19. Only the candidate did so on 7.2. Explicit modern
  options kept the second script in the head with a deferred strategy.
- **F3 · Manual requests.** Passing `edit.php` to `enqueue_handle()`
  caused an offset error on PHP 8. The candidate passes the suffix as
  `wp_context`, as the automatic hook does. Mixing registration and a
  manual request printed the same inline code twice on v0.3.5. The manager
  now remembers the last successful snippet per handle, accepts different
  callback results and restores code after deregistration. The
  [localization guard](https://github.com/brightnucleus/dependencies/pull/7)
  still retains the first context. Indexed localizations and style data
  remain outside this release.
- **F4 · Errors.** On PHP 8, v0.3.5 raised `TypeError` on omitted and null
  enqueue arguments. With gettext, the candidate reported the expected
  `InvalidArgumentException` in all 12 register and enqueue cases for
  scripts and styles with omitted, null or empty arguments. Without `_()`,
  all six enqueue tests failed with Invoker v0.3.0 on 8.0 and 8.6. They
  passed with simulated 0.3.1. WordPress supplies its own fallback.

## Verification

All nine local and nine [hosted jobs](https://github.com/brightnucleus/dependencies/actions/runs/50764600911)
passed 12 tests and 45 assertions each with zero skips, including lowest
dependencies on PHP 8.0 and Xdebug coverage on 8.3. Lowest used Config
v0.5.0, Invoker v0.2.0 and OptionsResolver v2.8.0. Platform checks and
audits passed. Strict validation warned about four open-ended constraints.
Local `composer check` and [Code quality](https://github.com/brightnucleus/dependencies/actions/runs/50764600862)
matched one existing PHPStan docblock finding with none new or stale.

The [WordPress runner](wordpress.md) passed eight cases at 62 assertions
each on PHP 8.1.34 / WordPress 6.0.19 and PHP 8.6.1 / WordPress 7.2
with MySQL 8.0.46. Adding Collection passed eight cases at 71 assertions
each. Disabling inline deduplication in a temporary copy failed both local
orders on 7.2 and left the published controls passing. The corrected
configuration, initialization and conditional examples ran on real core
on PHP 8.0, 8.1 and 8.6.

## Consumers

All three direct requirements admit 0.4.0. Settings uses the manager
optionally. Tests with candidate archives are simulations.

| Consumer | Comparison against v0.3.5 |
| --- | --- |
| [Shortcodes](https://github.com/brightnucleus/shortcodes/tree/0706deb27ae20a42f12ead32b968164a645e6186) | Both versions passed 44 tests and 87 assertions on PHP 8.0, 8.1 and 8.6. Two requests queued one script. Used proposed Config on 8.0 and proposed View on 8.6. |
| [Admin Page](unfinished-packages.md) | Both versions queued one script across two direct callback calls on PHP 8.0 and 8.6. The modern menu signature still lost the callback with both. Four existing implicit-nullability deprecations appeared on 8.6. Keep experimental. |
| [Settings](../tests/wordpress/SettingsTest.php) | With Dependencies installed, Settings v0.1.5 and simulated 0.2.0 passed all 12 WordPress combinations on PHP 8.0, 8.1 and 8.6 at 31 assertions each. Repeated rendering queued one preview script. |
| [Testbed](https://github.com/brightnucleus/testbed/tree/3b31215f1cf278ae6f014fe601fe01f7022f2680) | The committed lock needs Composer Plugin API 1 and older PHP development packages. Both fresh solves were blocked by advisories for `composer/installers` 1.x and PHPUnit 4.8. The normal install remains unverified. |

### Testbed runtime

In disposable copies only, removed the lock, `composer/installers` and
`require-dev`. Kept all four Bright Nucleus requirements and the original
plugin, configuration and template. Activated `bn-testbed.php` with
Shortcodes v0.5.0. Rendered `[bn_test_shortcode number="7"]` and again
with `8`. Both values reached the template. The Ace handle entered the
queue once, localization retained `7` and the external `jquery-ui-core`
handle was enqueued. The test requested no external assets.

| PHP / WordPress | With published shared libraries | With simulated shared fixes |
| --- | --- | --- |
| 8.0.30 / 6.0.19 | Both versions failed to load Config v0.5.1. | 0.4.0 passed with Config 0.5.2, Invoker 0.3.1 and View 0.5.2. |
| 8.1.34 / 6.0.19 | Both passed with the script in the footer. | 0.4.0 also passed with all three proposals. |
| 8.6.1 / 7.2 | Both hit the [View and Doctrine 3 conflict](view-release.md). | With just View 0.5.2 and Doctrine 2.6.0 both rendered, but only 0.4.0 preserved the footer. All three proposals together also passed. |

## Existing locks

PHP 7.4.33 selected v0.3.5 with Config v0.4.12 and Invoker v0.2.0 even
when both versions were available. WordPress 6.0.19 registered and queued
assets. Requiring 0.4.0 failed at resolution. Keep `^0.3` and the working
lock on older PHP. That constraint also retained v0.3.5 on PHP 8.6.

After publication, change to `^0.4` on PHP 8.0+ and [update the shared
dependencies together](https://github.com/brightnucleus/dependencies/blob/0ef9fde6bfa8dcb2cda01a3298842783fccbc5f1/README.md#upgrading-from-03x).
Six migrated locks passed on real WordPress, one of each kind on PHP 8.0
and 8.6.

- **M1 · PHP 7.4 lock.** Updating Dependencies alone left Config v0.4.12
  fixed and failed resolution. `--with-all-dependencies` selected compatible
  versions of all four libraries.
- **M2 · PHP 8 lock.** A partial update kept Config v0.5.1 and Invoker
  v0.3.0. Updating both with Dependencies restored PHP 8.0 class loading
  and all 12 standalone errors without gettext.
- **M3 · Testbed runtime lock.** A Dependencies-only update on 8.6 left
  Doctrine 3.1.1 and View v0.5.1 locked. Including View and Doctrine in the
  update with `--with-all-dependencies` restored rendering.

## Recheck

From Duct Tape on PHP 8.1–8.6 with the reviewed checkouts, run the
following comparisons. The Invoker comparison currently returns a failure
for the published control and zero for the candidate.

```bash
bin/duct-tape release-plan dependencies
bin/duct-tape triage --refresh dependencies
bin/duct-tape verify dependencies --fresh -- php vendor/bin/phpunit --no-coverage
bin/duct-tape verify dependencies --fresh --local invoker=0.3.1 \
  --class 'invoker=BrightNucleus\Invoker\FunctionInvokerTrait' \
  -- php -d disable_functions=_ vendor/bin/phpunit --no-coverage
bin/duct-tape verify shortcodes --fresh --with 'doctrine/collections:^2' \
  --local dependencies=0.4.0 --class 'dependencies=BrightNucleus\Dependency\DependencyManager' \
  -- php "$PWD/tests/fixtures/shortcodes.php"
tests/wordpress/run.sh --local dependencies=0.4.0
tests/wordpress/run.sh --local dependencies=0.4.0 --collection
```

After the shared patches are published, repeat the unrestricted fresh
suite on PHP 8.0 and repeat with `-d disable_functions=_` on 8.0 and 8.6.
Verify both published references, the migrated locks and both plugin
orders before changing CI or requesting [release approval](../README.md#recheck-and-resume).
