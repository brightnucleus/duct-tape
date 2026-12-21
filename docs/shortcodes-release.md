# E3 · Shortcodes 0.5.1 review

**21 December 2026 · Blocked on published [Config 0.5.2](config-release.md)
and [View 0.5.2](view-release.md).** Keep the two CI constraints until fresh
installs and migrated locks pass with both patches. The
[proposal](../catalog/releases.json) keeps PHP ≥8.0 and all runtime
requirements. No tag or release was created.

| Published base | Proposed commit on `master` | Changes |
| --- | --- | --- |
| [v0.5.0 · b0452cd](https://github.com/brightnucleus/shortcodes/tree/b0452cd0b39c99aa0dafe0a1814cf29b1ca6cbe7) | [0.5.1 · 7c0fd7c](https://github.com/brightnucleus/shortcodes/tree/7c0fd7c9dfa5b2faf9b18d8ceae482c906602094) | [Four direct commits](https://github.com/brightnucleus/shortcodes/compare/b0452cd0b39c99aa0dafe0a1814cf29b1ca6cbe7...7c0fd7c9dfa5b2faf9b18d8ceae482c906602094) covering [P5](https://github.com/brightnucleus/duct-tape/issues/19), CI, zero values and factory errors |

GitHub and Packagist agreed on all 34 tags. No milestone or draft release
was pending. Keep [#28](https://github.com/brightnucleus/shortcodes/issues/28)
and [PR #29](https://github.com/brightnucleus/shortcodes/pull/29) open until
the published patch is verified. Keep [#24](https://github.com/brightnucleus/shortcodes/issues/24)
deferred until a replacement preserves the template overrides below.

## Compatibility

Composer 2.11.4 compared production installs of v0.5.0 and a Git ZIP
of `7c0fd7c` offered as 0.5.1. All other versions and references matched
within each PHP 8.0–8.6 pair. Both sides used simulated Config 0.5.2 on
8.0 and simulated View 0.5.2 on 8.4–8.6. Reflection confirmed the loaded
files and matched all 115 public and protected members in 13 types
(89 methods, 18 properties and eight constants) and the `do_tag()` function.

- **F1 · Factories.** Three of the original eight [factory tests](https://github.com/brightnucleus/shortcodes/blob/7c0fd7c9dfa5b2faf9b18d8ceae482c906602094/tests/Unit/ShortcodeFactoryTest.php)
  failed on v0.5.0 on PHP 8.0 and 8.6. Applying the conflicting PR's
  `array_values()` unconditionally broke four working cases covering
  reordered, variadic, mixed and dynamic arguments. The
  [adaptation credited to @jairoprez](https://github.com/brightnucleus/shortcodes/commit/d222adcb672ef66982d31e5469a6a0d5d3096d9e)
  selects constructor order only when the factory cannot accept the named
  arguments. It calls the factory once. A returned class name still receives
  the original argument map.
- **F2 · Errors.** Returning a plain object caused a PHP conversion error
  and returning an array raised a warning. The candidate reports the type
  in `FailedToInstantiateObject` and keeps existing string messages.
  Exceptions thrown by factories retain their cause. For a missing class
  outside WordPress without `_()`, [Invoker v0.3.0](invoker-release.md)
  failed on every tested PHP minor. Simulated 0.3.1 preserved the exception
  chain. WordPress supplies its own fallback.
- **F3 · Context.** v0.5.0 and `0706deb` dropped `"0"` before passing
  attributes to Gamajo and script localization. The candidate preserves
  string, integer and floating-point zero, including in `add_context()`.
  Other empty values still clear previous entries. Check callers that
  used zero to clear a key. Pass null to remove it explicitly.
- **F4 · Injection.** Bright Nucleus Injector interprets unprefixed keys
  as class bindings. Passing the manager's map directly raised `TypeError`.
  The [adapter convention](https://github.com/brightnucleus/shortcodes/blob/7c0fd7c9dfa5b2faf9b18d8ceae482c906602094/README.md#using-an-external-di)
  prefixes each key with `:` for an existing value. With fresh injectors,
  all eight combinations of both Shortcodes versions, Injector v0.5.0
  and simulated 0.6.0 on PHP 8.0 and 8.6 built the parser, shortcode
  and nested UI. Injector v0.5.0 emitted deprecations on 8.6.

## Verification

All nine [hosted jobs](https://github.com/brightnucleus/shortcodes/actions/runs/50768059461)
and two nine-job local matrices passed 46 tests and 92 assertions each
with zero skips. Each matrix covered PHP 8.0–8.6, lowest dependencies on
8.0 and Xdebug coverage on 8.3. The second local matrix used simulated
Config 0.5.2, Invoker 0.3.1, View 0.5.2 and Dependencies 0.4.0 without a
Doctrine override. Lowest selected Doctrine 1.6.8 and PHPUnit 9.6.33.
Current used PHPUnit 9.6.39. Platform checks and audits passed.
Strict validation warned about seven existing open-ended requirements.
Local `composer cs-check` and [Code quality](https://github.com/brightnucleus/shortcodes/actions/runs/50768059632)
matched 324 PHPCS and 17 PHPStan findings with none new or stale.

Shortcodes tracks no lock. With only the PHPUnit tool constraint, the
[shared runner](testing.md) gave the following fresh results. Offering
just the two proposed ZIPs let Composer choose both fixes without a pin.

| PHP | Published libraries | Simulated Config and View 0.5.2 |
| --- | --- | --- |
| 8.0 | Config v0.5.1 failed at `ArrayObject::__serialize()` | Passed with Doctrine 1.8.0 |
| 8.1–8.3 | Passed with Doctrine 2.6.0 | Passed with Doctrine 2.6.0 |
| 8.4–8.6 | View v0.5.1 failed at `Locations::add()` with Doctrine 3.1.1 | Passed with Doctrine 2.6.0 |

## WordPress and Testbed

- **WP1 · Rendering.** The package integration suite passed five tests
  and nine assertions with both dependency sets on PHP 8.0.30 and 8.1.34
  with WordPress 6.0.19 and PHP 8.6.1 with WordPress 7.2. The
  [shared comparison](wordpress.md) passed eight cases at 64 assertions
  each and eight with Collection at 73 each on the standard pairs. It
  checked renamed and reordered factories, child then parent then plugin
  template precedence, fallback views, escaped content, direct calls and
  one localized script. Reverting the zero fix in a disposable copy failed
  both local orders on 7.2 while both controls passed.
- **WP2 · Two bundled copies.** Twelve additional cases loaded v0.5.0 and
  the candidate in independent plugins in both orders on the three pairs.
  The first plugin defined `do_tag()`. The second autoloader supplied the
  manager unless the first plugin loaded it early. The second supplied
  `Shortcode` at registration. An old manager still rejected renamed
  arguments and an old handler still dropped zero, even when the other
  class was current. Align or isolate both plugins' copies, including
  [Doctrine](view-release.md#wordpress-plugin-order).
- **WP3 · Testbed.** Its [manifest](https://github.com/brightnucleus/testbed/blob/3b31215f1cf278ae6f014fe601fe01f7022f2680/composer.json)
  admits 0.5.1 through `>=0.2`. The lock needs Composer Plugin API 1.
  Composer blocks fresh installer 1.x and PHPUnit 4.8 installs. Using the
  [runtime-only procedure](dependencies-release.md#testbed-runtime), the
  unchanged plugin passed all six comparisons across the three pairs.
  One set used only the necessary shared fix on each PHP version. The
  other used all four proposals. Values `0`, `8` and `7` reached the
  template, Ace queued once, localization retained `"0"` and the external
  jQuery UI handle queued. Dependencies 0.4.0 restored footer placement
  on 7.2.
- **WP4 · Shortcake.** The active 0.7.4 plugin read Testbed's field and
  post type from the nested Config object. The [button example](https://github.com/brightnucleus/shortcodes/blob/7c0fd7c9dfa5b2faf9b18d8ceae482c906602094/README.md#registering-a-basic-shortcode)
  originally failed on undefined `$atts`. Its corrected `$context`
  template, defaults, escaping and UI registration passed on all three
  pairs. Shortcake itself emitted a dynamic property deprecation on PHP
  8.6. These checks cover server-side registration only.

## Recheck

Run from Duct Tape with the reviewed checkouts. The following comparison
uses the published controls and simulated versions on PHP 8.1–8.6.

```bash
bin/duct-tape release-plan shortcodes
bin/duct-tape triage --refresh shortcodes
BN_MIN_TESTS=46 bin/duct-tape verify shortcodes --fresh \
  --with 'phpunit/phpunit:^9.6' --with 'doctrine/collections:^2' \
  --local config=0.5.2 --local invoker=0.3.1 --local view=0.5.2 --local dependencies=0.4.0 \
  --class 'config=BrightNucleus\Config\Config' --class 'invoker=BrightNucleus\Invoker\Helper' \
  --class 'view=BrightNucleus\View\ViewBuilder' --class 'dependencies=BrightNucleus\Dependency\DependencyManager' \
  -- php "$PWD/../.github/ci/phpunit.php"
tests/wordpress/run.sh --local shortcodes=0.5.1
tests/wordpress/run.sh --local shortcodes=0.5.1 --collection
```

After both patches are published, repeat on PHP 8.0–8.6 without local
overrides or compatibility pins. Check the selected references against
Packagist. Keep the PHPUnit tool version fixed.

```bash
BN_MIN_TESTS=46 bin/duct-tape verify shortcodes --fresh --with 'phpunit/phpunit:^9.6' \
  --class 'config=BrightNucleus\Config\Config' --class 'view=BrightNucleus\View\ViewBuilder' \
  -- php "$PWD/../.github/ci/phpunit.php"
```

Replay existing locks in a disposable consumer before rollout. Updating
Shortcodes alone left Config v0.5.1 locked on PHP 8.0 and View v0.5.1 with
Doctrine 3.1.1 on 8.6. Only the PHP 8.1 partial update passed. Updating
Shortcodes, Config, View, Doctrine Collections, Invoker and Dependencies
together with `--with-all-dependencies` matched fresh simulated installs
and passed all three Testbed runtime checks. Review the
[Dependencies 0.4.0 migration](dependencies-release.md#existing-locks)
before crossing that minor boundary. Verify actual installed files when
reusing a version label for simulations. Use a distinct archive URL per
commit to avoid stale Composer cache entries.
