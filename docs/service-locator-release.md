# E3 · Service Locator 0.4.0 review

**21 December 2026 · Blocked on published [Config 0.5.2](config-release.md)
and [Injector 0.6.0](injector-release.md).** Keep the Config v0.5.0 CI pin
until an unrestricted PHP 8.0 install passes with the published fix.
Refresh the development lock after both dependencies ship. No tag or
release was created.

| Published base | Proposed commit on `master` | Changes |
| --- | --- | --- |
| [v0.3.1 · 6adc14e](https://github.com/brightnucleus/service-locator/tree/6adc14e3a0fa9d71cef4c9fdab10ec0c1bba69ae) | [0.4.0 · e553fe3](https://github.com/brightnucleus/service-locator/tree/e553fe3655d09d8635562275f89d3cd77768cafc) | [Four direct commits](https://github.com/brightnucleus/service-locator/compare/6adc14e3a0fa9d71cef4c9fdab10ec0c1bba69ae...e553fe3655d09d8635562275f89d3cd77768cafc) covering [P7](https://github.com/brightnucleus/duct-tape/issues/21), CI, provider registration and error translation |

GitHub and Packagist agreed on all seven tags. There were no issues,
PRs, milestones or GitHub releases. The catalog and Packagist listed no
direct consumers. The application checks below used disposable installs.

## Compatibility

Use a [breaking minor](decisions.md#d3--preserve-compatibility-and-release-deliberately)
for the PHP 8.0 floor. The tag declared no PHP minimum. Keep the existing
dependency ranges and `RuntimeException` contract. Applications requiring
`^0.3` retained v0.3.1 on PHP 8.0–8.6 even with the candidate available.

- **F1 · Public API.** Composer 2.11.4 installed the tag and a Git ZIP of
  `e553fe3` offered as 0.4.0 without development dependencies. All other
  locked packages matched within each pair, with simulated Config 0.5.2
  on 8.0. Reflection confirmed the loaded sources and matched 44 methods,
  seven properties and two constants across four types on all seven PHP
  minors. The tag emitted two implicit nullable notices on 8.4+. The
  candidate emitted none from Service Locator.
- **F2 · Queue.** Registering a provider inside another provider could run
  the next queued provider twice. Replacing a pending entry could run the
  old provider and lose the replacement. Both happened on v0.3.1. The
  candidate checks each live entry and respects its dependencies and
  values. A three-stage chain still drains in order. A failed registration
  still leaves the remaining entries available for the next check.
- **F3 · Target container.** When `register()` receives a different
  container, existing services there win. A duplicate in the original
  container no longer prevents registration elsewhere. A read-only
  Interop target now triggers the existing warning. The tag attempted
  to call a missing `put()` method.
- **F4 · Translation.** On `add7d6a`, a missing lookup cached global
  `_()` and bypassed a translator loaded before a mapping error. The tag
  and candidate agreed with global, early and late translators on all
  seven minors. Without `_()`, the tag stopped at the first lookup error.
  The candidate preserved the exception messages.

All six new [regression tests](https://github.com/brightnucleus/service-locator/blob/e553fe3655d09d8635562275f89d3cd77768cafc/tests/ContainerTest.php)
failed on `add7d6a` and passed on the candidate on PHP 8.0, 8.5 and 8.6.

## Verification

All nine [hosted test jobs](https://github.com/brightnucleus/service-locator/actions/runs/50779715346)
and both local matrices passed **13 tests and 47 assertions** per job,
with zero skips. Each matrix covered PHP 8.0–8.6, lowest dependencies on
8.0 and Xdebug on 8.3. Both local coverage jobs reached 127 of 171
statements. The current jobs also passed locally with `_()` disabled.

| Dependency set | Result |
| --- | --- |
| Published | CI used Config v0.5.0 for current dependencies on PHP 8.0 and v0.5.1 on newer PHP. Unrestricted 8.0 failed at `ArrayObject::__serialize()` in Config v0.5.1. |
| Lowest on 8.0 | Config v0.4.7, Exceptions v0.2.0, Injector v0.3.0, Ocramius Proxy Manager 2.11.0, Laminas Code 4.0.0 and psr/log 1.0.0 passed. |
| Simulated [Config 0.5.2](https://github.com/brightnucleus/config/commit/4b1e44fa24c3f19d226217826f3e814fdbccd0a9) and [Injector 0.6.0](https://github.com/brightnucleus/injector/commit/749ed6915c739b0acee289104e94b3a8e19436c9) | All nine jobs passed without the v0.5.0 pin. Lowest explicitly selected both proposals with Exceptions v0.4.0, Proxy Manager LTS 1.0.1 and Laminas Code 4.0.0. |

The [provider](../tests/fixtures/service-locator.php) and
[lazy proxy](../tests/fixtures/injector-proxy.php) passed all 16 local
current and lowest combinations. Published Injector versions emitted
reflection, interpolation or nullable deprecations on some paths. The
simulated pair emitted none. The provider also verified shared identity,
missing and unresolvable services, and the actual container interfaces.

| Pimple | Interop | psr/container | PSR-11 interface | PHP |
| --- | --- | --- | --- | --- |
| 3.0.0 | 1.0.0 | absent | No | 8.0 |
| 3.2.3 | 1.1.0 | 1.0.0 | No | 8.0 |
| 3.3.1 | 1.2.0 | 1.0.0 | Yes | 8.0 |
| 3.6.2 | 1.2.0 | 1.1.2 | Yes | 8.0–8.6 |
| 3.6.2 | 1.1.0 | 2.0.2 | No | 8.6 |

Composer rejected Interop 1.2.0 with psr/container 2.0.2. Use Pimple
3.6.2 on current PHP. A PSR-11 migration needs separate review.

Local and [hosted quality checks](https://github.com/brightnucleus/service-locator/actions/runs/50779715148)
matched 12 PHPCS and six PHPStan findings with none new or stale.
The target container check removed one PHPStan finding. PHPCompatibility
found none. Strict Composer validation warned about three open-ended
Bright Nucleus constraints.

## Development lock and alerts

GitHub marked all eight alerts on the old development lock fixed on
19 December. None were open or dismissed after the `e553fe3` push.
The [P7 lock update](https://github.com/brightnucleus/service-locator/commit/38ee3567a343f429c71b8e98c536d5ce1db917c0)
upgraded PHPUnit 4.8.27 to 9.6.39 (two alerts) and PHPCS 2.7.0 to
3.13.6 (two), and removed Symfony YAML 3.1.5 (four). The lock has
not changed since. Composer found no advisories. Its default audit
still exits 1 because Container Interop is abandoned. The lowest
installs also included the abandoned Laminas Zend Framework bridge.

The tracked lock requires PHP 8.4.1+ through Symfony Filesystem 8.2.2
and OptionsResolver 8.2.0. Doctrine Instantiator 2.2.0 requires PHP
8.4+. PHP 8.0–8.3 rejected that lock. The suite and both fixtures passed
on 8.4–8.6 with the tracked lock and with disposable locks updating only
Config and Injector to their simulated versions. Every other package
matched. Use fresh installs for lower PHP versions.

## Application upgrades

Keep Service Locator `^0.3`, Injector `^0.4`, gettext and the working
lock on PHP 7.4. With a 7.4.33 platform, Composer selected v0.3.1,
v0.4.3 and Config v0.4.12 even when offered both Service Locator lines.
The provider ran on PHP 7.4.33. Composer rejected `^0.4` of Service
Locator there.

After upgrading PHP, remove obsolete platform overrides and allow
Service Locator `^0.4`. Where required directly, allow Config 0.5.2,
Injector `^0.6` and Laminas Code 4.x. The following comparisons started
from published application locks and offered all three simulated releases.

| Starting lock | Target PHP | Updating Service Locator alone |
| --- | --- | --- |
| 7.4 | 8.0 | Both fixtures passed with Injector v0.4.3 and a deprecated `ReflectionParameter::getClass()` call. |
| 7.4 | 8.6 | Locked Ocramius Proxy Manager 2.13.1 rejected PHP 8.6. |
| 8.0 | 8.0 | Platform checks passed but Config v0.5.1 failed to load. |
| 8.6 | 8.6 | Both fixtures passed with Injector v0.5.0 deprecations. |
| 8.6 | 8.0 | Locked Symfony OptionsResolver 8.2.0 required PHP 8.4.1+. |

All five joint updates passed both fixtures without deprecations.
The legacy locks switched to Proxy Manager LTS 1.0.19. Rehearse this
in a disposable application with the reviewed candidate available.

```bash
composer update brightnucleus/service-locator brightnucleus/config \
  brightnucleus/injector --with-all-dependencies
```

## Recheck

From Duct Tape on PHP 8.5 with the reviewed sibling checkouts, run the
following. Repeat without `--fresh` for the tracked development lock.
The published and simulated comparisons both passed on PHP 8.5.4.

```bash
bin/duct-tape release-plan injector service-locator
bin/duct-tape triage --refresh service-locator
for check in "$PWD/../.github/ci/phpunit.php" "$PWD/tests/fixtures/"{service-locator,injector-proxy}.php; do
  BN_MIN_TESTS=13 bin/duct-tape verify service-locator --fresh \
    --local config=0.5.2 --local injector=0.6.0 \
    --class 'config=BrightNucleus\Config\Config' \
    --class 'injector=BrightNucleus\Injector\Injector' \
    -- php -d error_reporting=-1 "$check"
done
```

Once Config and Injector ship, verify both Packagist references.
Repeat the unrestricted fresh PHP 8.0 checks without the local overrides,
then repeat the application upgrades. Remove the CI pin only after
the published fix passes. On PHP 8.4.1+ update just Config and Injector
in the development lock and repeat the locked checks. Review the
resulting diff and repin the proposal before any release decision.
