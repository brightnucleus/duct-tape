# E3 · Settings 0.2.0 review

**21 December 2026 · Blocked on published [Config 0.5.2](config-release.md).**
Refresh the development lock and repeat fresh, locked and migrated PHP 8.0
installs before removing the v0.5.0 CI pin. Also recheck the standalone
menu error with [Invoker 0.3.1](invoker-release.md). The
[proposal](../catalog/releases.json) raises the PHP minimum to 8.0.
Keep `^0.1` and the working lock on older sites. No tag or release was created.

| Published base | Proposed commit on `master` | Changes |
| --- | --- | --- |
| [v0.1.5 · 76d7e74](https://github.com/brightnucleus/settings/tree/76d7e74294a2457cc4411a5aaa8b7fcb13f3ecce) | [0.2.0 · cbc55ef](https://github.com/brightnucleus/settings/tree/cbc55ef3d32a38b7be6fde0ee27b3d3504ef2a7b) | [Four direct commits](https://github.com/brightnucleus/settings/compare/76d7e74294a2457cc4411a5aaa8b7fcb13f3ecce...cbc55ef3d32a38b7be6fde0ee27b3d3504ef2a7b) covering [P6](https://github.com/brightnucleus/duct-tape/issues/20), CI and late translators |

GitHub and Packagist agreed on all six tags. No milestone or draft release
was pending. The [example](https://github.com/brightnucleus/settings/tree/cbc55ef3d32a38b7be6fde0ee27b3d3504ef2a7b/examples)
addresses [#3](https://github.com/brightnucleus/settings/issues/3). The
[interpolation fix credited to @2ndkauboy](https://github.com/brightnucleus/settings/pull/6)
still reverses cleanly from the candidate. Verify both before proposing
closure. Keep [default views](https://github.com/brightnucleus/settings/issues/4)
deferred. Omitting a view still renders nothing.

## Compatibility

The tag declares no PHP minimum. Dropping older PHP requires a new minor
under [D3](decisions.md#d3--preserve-compatibility-and-release-deliberately).
Config ≥0.2, Exceptions ≥0.2 and Invoker ≥0.1 remain unchanged. Dependencies
is optional. No catalog package requires Settings and Packagist listed no
dependents.

- **F1 · Public API.** Composer 2.11.4 compared production installs of
  v0.1.5 and a Git ZIP of `cbc55ef` offered as 0.2.0. All other versions and
  references matched within each PHP 8.0–8.6 pair, using simulated Config
  0.5.2 on 8.0. Reflection confirmed the loaded paths and matched 19 methods
  and three properties, including trait members. Named construction worked
  with explicit null and an invalid manager still raised `TypeError`.
- **F2 · Diagnostics.** Loading v0.1.5 emitted three interpolation notices
  on PHP 8.2–8.6 and an implicit nullable parameter notice on 8.4–8.6.
  The candidate emitted none. The constructor explicitly accepts a nullable
  manager and the callback names from [PR #5](https://github.com/brightnucleus/settings/pull/5)
  still work across the WordPress 6.0 change.
- **F3 · Missing views.** On PHP 8.0 and 8.6, `bf32207` cached the global
  `_()` after the first page error. Loading an application translator then
  had no effect on section and field errors. The [regression test](https://github.com/brightnucleus/settings/blob/cbc55ef3d32a38b7be6fde0ee27b3d3504ef2a7b/tests/SettingsTest.php#L206)
  failed on that revision and passed after the fix on both runtimes. It
  passed on the tag on PHP 8.0. On 8.6 the tag's four deprecations stopped
  the isolated PHPUnit case. Separate production probes recorded those
  diagnostics and confirmed that global, early and late translator results
  matched the tag across all seven PHP minors. Without `_()`
  only the candidate raised the expected `DomainException` with the view
  type and path in all 21 cases.

## Verification

All nine [hosted jobs](https://github.com/brightnucleus/settings/actions/runs/50771293966)
and both local matrices passed eight tests and 21 assertions each with
zero skips. Each matrix covered PHP 8.0–8.6, lowest dependencies on 8.0
and Xdebug on 8.3. The second local matrix used simulated Config 0.5.2 and
Invoker 0.3.1, including both as constraints in its lowest job. Both local
coverage runs reached 74 of 76 statements. The suite also passed without
the gettext extension on PHP 8.5.4.

| Dependency set | Result |
| --- | --- |
| Published, current | Fresh and tracked installs passed on 8.1–8.6. Both failed loading Config v0.5.1 on 8.0 at `ArrayObject::__serialize()`. CI uses Config v0.5.0 there. |
| Published, lowest | PHP 8.0 passed with Config v0.2.1, Exceptions v0.2.0, Invoker v0.1.1 and PHPUnit 9.6.33. Current jobs used PHPUnit 9.6.39. |
| Simulated Config 0.5.2 alone | PHP 8.0 passed a fresh solve, a Config-only update of the tracked lock and a clean install from that updated lock. Other versions stayed fixed. |

Platform checks and audits passed. Strict validation warned about the
three open-ended requirements. Local and [hosted quality checks](https://github.com/brightnucleus/settings/actions/runs/50771294001)
matched 29 PHPCS and ten PHPStan findings with none new or stale. The
translator change removed one PHPCS entry. PHPCompatibility reported none.

## WordPress

The [shared example](wordpress.md#check-the-settings-example) passed **32
cases** with MySQL 8.0.46. Each row compared both Settings versions with
and without the manager, first with Dependencies v0.3.5 and Invoker v0.3.0,
then with simulated [Dependencies 0.4.0](dependencies-release.md),
Invoker 0.3.1 and Config 0.5.2. The PHP 8.0 runs used disposable PHP-compatible
locks with simulated Config 0.5.2 in both sets.

| PHP | WordPress | Callback parameter | Cases |
| --- | --- | --- | ---: |
| 8.0.30 | 5.9.21 | `$function` | 8 |
| 8.0.30 | 6.0.19 | `$callback` | 8 |
| 8.1.34 | 6.0.19 | `$callback` | 8 |
| 8.6.1 | 7.2 | `$callback` | 8 |

The 38 assertions with the manager and 37 without it checked both menus,
the allowed option group, form action and nonce, sanitization, escaping,
missing views and actual footer output. The test uses `update_option()`
for saves. Repeated renders printed one preview script with the manager
and none without it. Replacing a saved `"0"` with an empty string in a
disposable checkout failed both local cases on 7.2. Both controls passed.
These results leave the WordPress minimum [unconfirmed](decisions.md#d6--keep-wordpress-support-independent-of-php).

In 16 extra cases with PHP's `_()` disabled and Invoker v0.3.0, reflection
confirmed that WordPress provided the function from `wp-includes/compat.php`.
A rejected menu still produced the expected exception and reason.

## Existing locks

With `^0.1.5 || ^0.2.0`, Composer selected v0.1.5 for PHP 5.6.40
(platform override) and 7.4.33 and rejected `^0.2` on both. Both menus
rendered with stubs on the actual runtimes. On PHP 8.0–8.6 the same
choice selected simulated 0.2.0, while `^0.1` retained v0.1.5.

- **M1 · PHP 7.4 lock.** Updating Settings alone kept Config v0.4.12 and
  Invoker v0.2.0. Menus rendered on PHP 8.0 and 8.6. Config emitted two
  implicit nullable parameter deprecations on 8.6.
- **M2 · PHP 8 locks.** Updating Settings alone retained Config v0.5.1
  and Invoker v0.3.0. PHP 8.0 failed during class loading. Where Config
  loaded, both older Invoker versions lost the [registration error](../tests/fixtures/settings.php)
  without `_()` outside WordPress.
- **M3 · Joint update.** Changing the constraint to `^0.2` and updating
  Settings, Config and Invoker with `--with-all-dependencies` passed all
  four migrations on 8.0 and 8.6, including errors without `_()`. The
  simulated shared versions were 0.5.2 and 0.3.1 respectively.

## Recheck

Run from Duct Tape on PHP 8.1–8.6 with the reviewed checkouts. Repeat the
first suite with `--fresh`. The standalone error comparison currently
reports `published exit 255` at Invoker's absent `_()` and `local exit 0`.
With gettext enabled both pass.

```bash
bin/duct-tape release-plan settings
bin/duct-tape triage --refresh settings
BN_MIN_TESTS=8 bin/duct-tape verify settings --local config=0.5.2 --local invoker=0.3.1 \
  --class 'config=BrightNucleus\Config\Config' --class 'invoker=BrightNucleus\Invoker\FunctionInvokerTrait' \
  -- php "$PWD/../.github/ci/phpunit.php"
bin/duct-tape verify settings --fresh --local invoker=0.3.1 \
  --class 'invoker=BrightNucleus\Invoker\FunctionInvokerTrait' \
  -- php -d disable_functions=_ "$PWD/tests/fixtures/settings.php"
tests/wordpress/run.sh --local settings=0.2.0
```

After publication of the shared fixes, verify their Packagist references.
On PHP 8.0 update Config in a disposable copy of the development lock and
repeat the locked and unrestricted fresh suites without overrides. Recheck
M3 and the standalone error before requesting [release approval](../README.md#recheck-and-resume).
