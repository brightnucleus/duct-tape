# E3 · Config 0.5.2 review

**21 December 2026 · Recommend a patch against v0.5.1.**
[E3 #4](https://github.com/brightnucleus/duct-tape/issues/4) found and fixed
a subclass regression before publication. The [proposal](../catalog/releases.json)
is unpublished. On **PHP 8.0**, check custom overrides from v0.5.0 and
replace every plugin copy of v0.5.1 when upgrading. A plugin that loads
v0.5.1 first can still stop the entire request.

| Published base | Proposed commit on `main` | Runtime requirements |
| --- | --- | --- |
| [v0.5.1 · 37e5f4d](https://github.com/brightnucleus/config/tree/37e5f4d6873c2cb1b50573b9293df98e37a33be5) | [0.5.2 · 4b1e44f](https://github.com/brightnucleus/config/tree/4b1e44fa24c3f19d226217826f3e814fdbccd0a9) | Unchanged PHP ≥8.0, Exceptions ≥0.4 and Symfony OptionsResolver ≥2.8 |

## What would ship

[Five direct commits](https://github.com/brightnucleus/config/compare/37e5f4d6873c2cb1b50573b9293df98e37a33be5...4b1e44fa24c3f19d226217826f3e814fdbccd0a9)
include [P2 #16](https://github.com/brightnucleus/duct-tape/issues/16),
the subclass fix, coverage annotations and two CI changes.
Config loads on PHP 8.0, reports missing keys below scalars and nulls,
restores output buffers on loader failures and skips null merge paths.
PHP and JSON loading and error messages work without mbstring and gettext.
Factory fallback, file precedence, delimiters and top-level schema rules
stay intact.
All five [open issues](../catalog/triage.json) are unchanged. No PR is
pending. Stricter validation and missing-file behavior stay separate.

### Subclass compatibility

The previous candidate `d873a89` required return types on both serialization
overrides. A subclass using `#[\ReturnTypeWillChange]` loaded with v0.5.1
and failed with that candidate. The [regression test](https://github.com/brightnucleus/config/blob/4b1e44fa24c3f19d226217826f3e814fdbccd0a9/tests/CompatibilityTest.php)
now exercises both methods. On PHP 8.1+ Config again inherits the methods
from `ArrayObject`. Only PHP 8.0 needs typed forwarding methods to load.

On PHP 8.0, custom subclasses upgrading from **v0.5.0** must declare
`__serialize(): array` and `__unserialize(array $data): void` as required
by [v0.5.1's interface](https://github.com/brightnucleus/config/blob/37e5f4d6873c2cb1b50573b9293df98e37a33be5/src/ConfigInterface.php).
No catalog consumer overrides them. Use Composer autoloading. Manual
class-loading probes must include `src/ConfigSerialization.php` before
`src/AbstractConfig.php`.

### Verification

- **F1 · API.** On PHP 8.1–8.6 all 282 public and protected members on the
  23 existing types matched v0.5.1, including inherited members, declaring
  classes, parameter names, defaults and return types. The new
  `ConfigSerialization` trait and `Message` helper are internal. Optimized
  authoritative Composer class maps passed on all seven PHP minors.
- **F2 · Stored data.** All 196 native reader/writer pairs passed. Each
  PHP minor ran the candidate and a released control, v0.5.0 on PHP 8.0
  and v0.5.1 on 8.1–8.6. The [fixture](../tests/fixtures/config-serialization.php)
  checks both property orders and byte equality on the same PHP version,
  including a schema, validator, custom delimiter, flags, null and defaults.
  No data conversion is needed. On PHP 8.0, directly passing the live
  `__serialize()` array into `__unserialize()` lost delimiter state on
  both v0.5.0 and the candidate. Use native `serialize()` and `unserialize()`.
- **F3 · Suite.** All nine jobs passed locally and in
  [GitHub Actions](https://github.com/brightnucleus/config/actions/runs/50730807959)
  with 56 tests, 306 assertions and zero skips per job. They covered every
  minor from PHP 8.0.30 to 8.6.1, lowest dependencies on 8.0 with
  OptionsResolver 2.8.0, and
  coverage on 8.3. Production-only loader and exception checks passed
  with both optional functions disabled on all seven minors. Use a current
  compatible resolver on PHP 8.1+ to avoid P2's 2.8 and 3.4 deprecations.
- **F4 · Tooling.** [Code quality](https://github.com/brightnucleus/config/actions/runs/50730807915)
  and local `composer check` passed with 99 matched findings, none new
  or stale. Adding the trait resolved one blank-line finding. A line-specific
  PHPCS exception covers the two mutually exclusive definitions of the same
  PSR-4 trait. Platform checks and audit passed. An unrestricted PHP 8.6 install
  also passed the suite. Strict Composer validation still warns on the
  two open-ended package constraints in both manifests.

## Consumer results

Fourteen of 15 direct constraints admit 0.5.2. Composer 2.11.4 compared
controls against copies offering a Git archive of `4b1e44f` as 0.5.2.
Fresh solves used no Config pin. All 28 installable pairs,
including the Settings lock update and the Shortcodes retry, matched on
every other package version and reference. The installed Config source
matched the selected commit under `vendor/brightnucleus/config/src`.
These are simulations. The [catalog](../catalog/repositories.json) records
the full consumer revisions.

| Consumer | Tests / assertions on success | PHP 8.0.30, v0.5.1 → candidate | PHP 8.6.1, both versions |
| --- | ---: | --- | --- |
| Custom Content `a44cafe` | 10 / 32 | Load failure → pass | Pass |
| Dependencies `8be33e0` | 9 / 32 | Load failure → pass | Pass |
| Injector `982caf5` | 129 / 232 | Load failure → pass | Pass |
| Service Locator `add7d6a` | 7 / 30 | Load failure → pass | Pass |
| Settings `bf32207` | 7 / 18 | Load failure → pass | Pass |
| Shortcodes `0706deb` | 44 / 87 | Load failure → pass | View v0.5.1 fails with Doctrine Collections 3.1.1. Both pass with 2.6.0. |
| View `98b3280` | 60 / 127 | Load failure → pass | Pass |
| Country Codes `462fd69` | 13 / 1,694 | Load failure → pass | Pass |
| Options Store `0840b0d` | 34 / 110 | Load failure → pass | Four deprecations in Values v0.2.0 from `FILTER_SANITIZE_STRING` |
| Example Library `ab9135b` | 2 / 2 | Both pass at its PHP 8.3 minimum | Pass |

The first seven rows were the [pinned CI jobs at A3](ci-rollout.md#verification).
All 266 tests and 558 assertions passed with the candidate on PHP 8.0.
Updating only Config in a disposable Settings lock also restored its suite.
Service Locator's lock still requires newer PHP, including Symfony 8.2
packages requiring PHP 8.4.1+. A Config-only update cannot repair that lock.

- **F5 · Focused checks.** Boilerplate loaded its PHP 8.3 default and
  template extension with both versions on PHP 8.1 and 8.6. Admin Page
  read a nested page title and Chainmail preserved section overrides in
  both mail formats. Both recovered on 8.0 and worked with either version
  on 8.6 with existing deprecations. Chainmail used runtime dependencies
  only. [L6](unfinished-packages.md) still applies to rendering and hooks.
- **F6 · Limits.** Composer blocked Testbed's installer 1.x and PHPUnit
  4.8 on both versions. Jasper Client's `^0.4.3` excludes both versions.
  Form's transitive dependency resolved to Config v0.4.12 in both solves.

## WordPress load order

Both plugin orders passed with neither, either or both plugins upgraded.
The [standard runner](wordpress.md#compare-a-local-package) passed 16 cases
with 55 assertions each on PHP 8.1.34 / WordPress 6.0.19 and PHP 8.6.1 /
WordPress 7.2.0. Both use MySQL 8.0.46 and Doctrine Collections 2.6.0.

For PHP 8.0.30 and WordPress 6.0.19, disposable copies used fresh runner
and plugin locks without the fixtures' Doctrine 2.6 constraint. Composer
selected Collections 1.8.0. All four cases loading v0.5.1 first failed
on the inherited serialization signature. All four loading the candidate
first passed. With v0.5.0 as the control all eight passed. Keep the
working v0.5.0 pin until the fix is available. Avoid relying on plugin order.

## Recheck

Run from Duct Tape on PHP 8.1–8.6 with the reviewed checkouts.

```sh
bin/duct-tape release-plan config
bin/duct-tape triage --refresh config
bin/duct-tape verify view --fresh --local config=0.5.2 \
  --class 'config=BrightNucleus\Config\Config' \
  -- php -d error_reporting=-1 "$PWD/tests/fixtures/config-serialization.php"
tests/wordpress/run.sh --local config=0.5.2
```

For the PHP 8.0 simulation add `--with 'brightnucleus/config:0.5.0 || 0.5.2'`
before `--class` so the released control loads. The [shared test runner](testing.md#reproduce-locally)
uses each consumer's PHPUnit settings. Omit the minimum-job Config pin
when testing the candidate.

Before any [separately approved publication](../README.md#recheck-and-resume),
recheck the base, head, tag, drafts and Packagist. After publication,
replace `--local config=0.5.2` in the View command with
`--with brightnucleus/config:0.5.2`. Verify the published reference, then
repeat unrestricted installs before removing the eight CI pins. Include
[Country Codes](country-codes-release.md#recheck), which adopted shared
CI after A3. Recheck both development locks separately. Keep the
Shortcodes Doctrine restriction until the View fix is available.
