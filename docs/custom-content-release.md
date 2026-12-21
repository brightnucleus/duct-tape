# E3 · Custom Content 0.3.0 review

**21 December 2026 · Blocked on a fresh PHP 8.0 install.** The
[proposal](../catalog/releases.json) raises the PHP minimum to 8.0.
Use a new minor under [D3](decisions.md#d3--preserve-compatibility-and-release-deliberately).
Keep the Config v0.5.0 CI pin until an unrestricted install passes with
published [Config 0.5.2](config-release.md). Neither proposal is published.

| Published base | Proposed commit on `master` | Changes |
| --- | --- | --- |
| [v0.2.0 · 1ca7c11](https://github.com/brightnucleus/custom-content/tree/1ca7c118217e5d79699524fb29d7a1f19b8f394c) | [0.3.0 · e897aff](https://github.com/brightnucleus/custom-content/tree/e897affa58d6838c60dce20f9a701373397900df) | [Four direct commits](https://github.com/brightnucleus/custom-content/compare/1ca7c118217e5d79699524fb29d7a1f19b8f394c...e897affa58d6838c60dce20f9a701373397900df) covering [P4](https://github.com/brightnucleus/duct-tape/issues/18), shared CI, PHP requirements, callbacks and examples |

GitHub and Packagist agreed on all 11 tags. All six issues and three
milestones were closed, all five PRs merged and no draft release was pending.

## Compatibility

- **F1 · Registration.** All 214 public and protected members matched
  v0.2.0 on PHP 8.0–8.6 across 21 types, including 47 methods, three
  properties and 164 constants. Flat and namespaced definitions produced
  identical arguments. Reserved terms and invalid types kept their exceptions.
  Config v0.4.4 failed at `ConfigFactory::createSubConfig()` with the tag.
  The candidate requires the first working version, v0.4.5.
- **F2 · Post messages.** Calling an unknown method on v0.2.0 or
  `a44cafe` read an undefined property and raised `TypeError` on PHP 8.
  The [fix](https://github.com/brightnucleus/custom-content/commit/e897affa58d6838c60dce20f9a701373397900df)
  checks registered filters first, preserves callable properties on
  subclasses and throws the documented `BadMethodCallException` for
  missing callbacks.
- **F3 · Translations and examples.** Only two of 54 German catalog
  entries changed. The default singular forms now read “Taxonomie” and
  “taxonomie”. All four [registration examples](https://github.com/brightnucleus/custom-content/blob/e897affa58d6838c60dce20f9a701373397900df/README.md#basic-usage)
  ran in WordPress on PHP 8.0, 8.1 and 8.6 after correcting the imports
  and activation callback. Activation flushed rewrite rules once.

All nine local and [hosted jobs](https://github.com/brightnucleus/custom-content/actions/runs/50759780403)
passed 12 tests and 35 assertions each with zero skips, including lowest
dependencies on PHP 8.0 and Xdebug coverage on 8.3. All nine local suites
also passed with `_()` disabled. Lowest selected Config v0.4.5 and Doctrine
Collections 1.6.8. The PHP 8.0 current job used Config v0.5.0 and Doctrine
1.8.0. The suite also passed without the pin using simulated Config 0.5.2.

Local `composer check` and [Code quality](https://github.com/brightnucleus/custom-content/actions/runs/50759780329)
matched 399 PHPCS, three PHPCompatibility and four PHPStan findings with
none new or stale. Platform checks and audits passed for the matrix.
Strict validation warned about five existing unbounded constraints.

## Upgrading from 0.2.x

Composer 2.11.4 compared production installs of v0.2.0 and a ZIP archive
of `e897aff` offered as 0.3.0. Reflection confirmed the loaded paths.
Each PHP 8 pair used identical dependency versions and references, including
the Config v0.5.0 control on PHP 8.0.

| PHP | Fresh install and migration |
| --- | --- |
| 7.4.33 | Keep `^0.2` and the working lock. Composer selected v0.2.0 with Config v0.4.12 even when offered both versions. WordPress 6.0.19 passed. Requiring 0.3.0 failed at resolution. |
| 8.0.30 | Both versions selected Config v0.5.1 and failed to load at `ArrayObject::__serialize()`. The candidate passed WordPress 6.0.19 with Config v0.4.5, v0.5.0 or simulated 0.5.2. A runtime-only install also passed with Doctrine 1.3.0. |
| 8.1–8.3 | Both versions registered with Config v0.5.1 and Doctrine 2.6.0. |
| 8.4–8.6 | Both registered with Config v0.5.1 and Doctrine 3.1.1 in isolation. On 8.6, Config v0.4.5 and v0.4.12 emitted two implicit-nullability deprecations each. |

After publication, change `^0.2` to `^0.3` on PHP 8.0+ and update
`brightnucleus/custom-content` and `brightnucleus/config` together.
Check the selected versions. A PHP upgrade alone left `^0.2` on v0.2.0.

- **M1 · Config v0.5.1 on PHP 8.0.** Updating Custom Content alone
  retained the fatal error. Updating both selected simulated Config
  [0.5.2](https://github.com/brightnucleus/config/tree/4b1e44fa24c3f19d226217826f3e814fdbccd0a9)
  and passed WordPress 6.0.19.
- **M2 · Config v0.4.4.** A partial update to exactly 0.3.0 failed.
  Allowing either minor left the broken v0.2.0 pair locked on PHP 8.6.
  Updating both packages restored registration on both PHP versions.
- **M3 · PHP 7.4 lock.** Updating both packages retained working Config
  v0.4.12 on PHP 8.0 and 8.6. With `--with-all-dependencies`, Composer
  selected simulated 0.5.2 on PHP 8.0 and v0.5.1 on 8.6. WordPress
  passed with both PHP 8.0 locks and the full PHP 8.6 update.

[Testbed](https://github.com/brightnucleus/testbed/tree/3b31215f1cf278ae6f014fe601fe01f7022f2680)
is the only catalog consumer. Its `^0.1.1` constraint excludes both
versions. An isolated root selected v0.1.9. Testbed locks v0.1.1 and
requires Composer Plugin API 1 and older PHP development packages.
Composer blocked both fresh solves on advisories for `composer/installers` 1.x and
PHPUnit 4.8. No Testbed upgrade was verified.

## WordPress plugin order

The [shared runner](wordpress.md) passed eight cases at 61 assertions each
on PHP 8.1.34 / WordPress 6.0.19 and PHP 8.6.1 / WordPress 7.2 with
MySQL 8.0.46. Adding Collection passed eight cases at 70 assertions each.
The [consumer](../tests/wordpress/ConsumerTest.php) publishes a book and
checks the real `post_updated_messages` filter, existing messages, translated
text, permalink and preview link. Removing the hook from a disposable copy
failed both orders on the missing `bn_book` entry.

Both fixture locks select Doctrine 2.6.0. In separate installs on WordPress
7.2, Render used Shortcodes v0.5.0 and simulated View 0.5.2. With either
version of Custom Content, loading Render first let Content's autoloader
supply Doctrine 3.1.1 and broke `Locations::add()`. Content first passed.
Both orders passed when both plugins bundled 2.6.0. Align or isolate the
copies as described in the [View review](view-release.md#wordpress-plugin-order).
Custom Content itself works with both Doctrine versions.

## Recheck

From Duct Tape on PHP 8.1–8.6 with the reviewed checkouts, run the
package suite and both plugin orders.

```bash
bin/duct-tape release-plan custom-content
bin/duct-tape triage --refresh custom-content
bin/duct-tape verify custom-content --fresh -- php vendor/bin/phpunit --no-coverage
bin/duct-tape verify custom-content --fresh --local config=0.5.2 \
  --class 'config=BrightNucleus\Config\ConfigFactory' \
  -- php vendor/bin/phpunit --no-coverage
tests/wordpress/run.sh --local custom-content=0.3.0
tests/wordpress/run.sh --local custom-content=0.3.0 --collection
```

On PHP 8.0, repeat the unrestricted `verify custom-content --fresh`
command after Config 0.5.2 is published. Verify the selected Config tag,
source SHA and test count before removing the pin. Repeat the joint lock
update and both plugin orders. Follow the [publication checks](../README.md#recheck-and-resume)
for any separately approved release.
