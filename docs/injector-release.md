# E3 · Injector 0.6.0 review

**21 December 2026 · Blocked on published [Config 0.5.2](config-release.md).**
Keep the PHP 8.0 CI pin at Config v0.5.0 until unrestricted installs and
upgraded application locks pass with the published fix. An Injector-only
update left Config v0.5.1 installed and PHP 8.0 stopped at
`ArrayObject::__serialize()`. No tag or release was created.

| Published base | Proposed commit on `master` | Changes |
| --- | --- | --- |
| [v0.5.0 · ae14474](https://github.com/brightnucleus/injector/tree/ae144744b04ad2ccff6355bf5364e4b848c68df5) | [0.6.0 · 749ed69](https://github.com/brightnucleus/injector/tree/749ed6915c739b0acee289104e94b3a8e19436c9) | [Five direct commits](https://github.com/brightnucleus/injector/compare/ae144744b04ad2ccff6355bf5364e4b848c68df5...749ed6915c739b0acee289104e94b3a8e19436c9) covering PHP 8.4, [P7](https://github.com/brightnucleus/duct-tape/issues/21), CI and dispatch fixes |

GitHub and Packagist agreed on all 15 tags. There were no open PRs,
milestones or draft releases. Both reflectors retain the named-type
approach from [@svenvonarx’s PR #4](https://github.com/brightnucleus/injector/pull/4).
Keep [#2](https://github.com/brightnucleus/injector/issues/2) as a proposed
closure. The maintainer explained constructor injection at bootstrap
and service lookup across WordPress boundaries.

## Compatibility

Use a [breaking minor](decisions.md#d3--preserve-compatibility-and-release-deliberately)
for the PHP 8.0 floor and the exclusion of Laminas Code below 4.0.
The tag advertised PHP 7.0+ but already required Exceptions ≥0.4,
which requires PHP 8.0. Config ≥0.4 and Proxy Manager LTS ^1 remain
unchanged. Service Locator is the only direct catalog consumer.
Its `>=0.3` accepts 0.6.0. An application requiring `^0.5` retained
v0.5.0 on PHP 8.0–8.6.

- **F1 · Public API.** Composer 2.11.4 installed the tag and a Git ZIP
  of `749ed69` offered as 0.6.0 without development dependencies. Other
  versions and references matched within each PHP 8.0–8.6 pair, with
  simulated Config 0.5.2 on 8.0. Reflection confirmed the loaded files
  and matched all 99 methods, 11 properties and 44 constants on 15
  existing types. Loading the tag emitted one interpolation notice on
  PHP 8.2+ and seven more implicit nullable notices on 8.4+. The candidate
  emitted none. The optional APC constructor and TTL setter passed.
  Legacy APC storage functions were unavailable.
- **F2 · Dispatch.** Static calls retain the supplied object for inspection
  and invoke with a null receiver. Both reflectors handle relative types,
  defaults and same-line closures. The cache now distinguishes parameter
  names by case. A real provider with differently typed `$file` and
  `$File` failed on the tag and passed on the candidate across all seven
  PHP minors. A failed delegate could be retried and shared. Malformed
  preparations and method names now raise `InjectionException`. Invalid
  delegate receivers raise `ConfigException`. Callers catching PHP
  `TypeError` on these invalid inputs should catch those exceptions.
- **F3 · Mapping errors.** On `982caf5`, a config read error cached global
  `_()` and bypassed a translator loaded before a missing provider mapping.
  The tag and candidate agreed with global, early and late translators
  on all seven minors. Without `_()` the tag stopped at the first error.
  The candidate preserved both `InvalidMappingsException` messages.
  All five new [dispatch tests](https://github.com/brightnucleus/injector/blob/749ed6915c739b0acee289104e94b3a8e19436c9/tests/DispatchTest.php)
  failed on `982caf5` and passed on the candidate on PHP 8.0 and 8.6.

## Verification

All nine [hosted jobs](https://github.com/brightnucleus/injector/actions/runs/50776513426)
and both local matrices passed **134 tests and 244 assertions** each
with zero skips. Each matrix covered PHP 8.0–8.6, lowest dependencies on
8.0 and Xdebug on 8.3. Both local coverage jobs reached 502 of 613
statements. The suite also passed without gettext on PHP 8.5.4.

| Dependency set | Result |
| --- | --- |
| Current | CI used Config v0.5.0 on PHP 8.0 and v0.5.1 elsewhere. Proxy Manager LTS 1.0.19 selected Laminas Code 4.7.1 on 8.0 through 4.20.0 on 8.3–8.6. |
| Lowest | Config v0.4.0, Exceptions v0.4.0, Proxy Manager LTS 1.0.1 and Laminas Code 4.0.0 passed on 8.0. Composer flagged the abandoned Laminas Zend Framework bridge. |
| Simulated Config 0.5.2 | All nine jobs passed without the v0.5.0 pin. The lowest job explicitly selected 0.5.2. |

Platform checks passed. Audits found no advisories. Strict validation
warned about the two open-ended Bright Nucleus requirements. Local and
[hosted quality checks](https://github.com/brightnucleus/injector/actions/runs/50776513233)
matched 435 PHPCS and 43 PHPStan findings with none new or stale.
The callable change removed one PHPCS entry. PHPCompatibility found none.

The [benchmark](benchmarks.md) used PHP 8.5.4, ten alternating pairs
of 4,000 constructions and the same dependency lock. Both versions
preserved the graph and shared logger. The timing spreads overlap.

| Cache | v0.5.0 ns/op ± MAD | 0.6.0 ns/op ± MAD | Change | Same-tag repeat | Peak KiB, tag / candidate |
| --- | ---: | ---: | ---: | ---: | ---: |
| Cold | 10,972.7 ± 68.9 | 10,933.0 ± 116.0 | −0.36% | +0.06% | 889.9 / 888.8 |
| Warm | 8,526.6 ± 52.3 | 8,523.3 ± 42.8 | −0.04% | +0.88% | 890.2 / 889.2 |

## Consumers and locks

The [provider](../tests/fixtures/service-locator.php) and
[proxy](../tests/fixtures/injector-proxy.php) passed with Service Locator
v0.3.1 and both Injector versions on PHP 8.0–8.6. The checks also passed
with the earlier untagged `2bc329a` and separately with both proposed
packages on 8.0 and 8.6. Service Locator v0.3.1 itself emitted two
nullable notices on 8.4+. Its development lock on `add7d6a` requires
8.4.1+. Both locked and fresh comparisons passed on 8.5.4 with Pimple
3.6.2, abandoned Container Interop 1.2.0 and psr/container 1.1.2.

The optional [Shortcodes adapter](https://github.com/brightnucleus/shortcodes/blob/7c0fd7c9dfa5b2faf9b18d8ceae482c906602094/README.md#L342)
prefixed raw argument names with `:`. Both Injectors constructed the
parser, tag and UI with simulated Shortcodes 0.5.1, View and Config
0.5.2 on PHP 8.0 and 8.6. This covered construction before WordPress
registration.

- **M1 · PHP 7.4.** Keep Injector `^0.4`, Service Locator `^0.3` and the
  working lock. Composer selected v0.4.3, v0.3.1 and Config v0.4.12.
  The provider ran on PHP 7.4.33 with gettext. Composer rejected `^0.5`
  through Exceptions and `^0.6` directly. After upgrading PHP, updating
  only Injector left Exceptions v0.3.0 locked and failed resolution.
- **M2 · PHP 8.** An Injector-only update retained Config v0.5.1, which
  loaded on 8.6 and failed on 8.0. On 8.0, two older locks with Proxy
  Manager LTS 1.0.1 and Laminas Code 3.5.0 or 3.5.1 generated illegal
  `\mixed` signatures with Injector v0.5.0. Composer rejected both locks
  when updating only Injector to 0.6.0.
- **M3 · Joint update.** On PHP 8.0+ allow Injector `^0.6` and Laminas
  Code 4.x. Remove obsolete PHP platform overrides after upgrading the
  runtime. With simulated Injector 0.6.0 and Config 0.5.2, all six lock
  migrations passed the provider and proxy checks. These covered M1
  and a current v0.5.0 lock on both 8.0 and 8.6, plus both 3.5.x locks
  on 8.0. The PHP 7.4 lock switched from Ocramius to Proxy Manager LTS.

## Recheck

From Duct Tape on PHP 8.5 with the reviewed checkouts, run the following.
Repeat the consumer checks without `--fresh` for the tracked development
lock. Injector has no tracked lock.

```bash
bin/duct-tape release-plan injector service-locator
bin/duct-tape triage --refresh injector
BN_MIN_TESTS=134 bin/duct-tape verify injector --fresh --local config=0.5.2 \
  --class 'config=BrightNucleus\Config\Config' -- php "$PWD/../.github/ci/phpunit.php"
for fixture in service-locator injector-proxy; do
  bin/duct-tape verify service-locator --fresh --local injector=0.6.0 \
    --class 'injector=BrightNucleus\Injector\Injector' \
    -- php -d error_reporting=-1 "$PWD/tests/fixtures/$fixture.php"
done
```

Once Config 0.5.2 is published, verify its Packagist reference. Repeat
the fresh PHP 8.0 suite without overrides. Rehearse M3 in a disposable
application with the reviewed Injector candidate, then run both fixtures.

```bash
composer update brightnucleus/injector brightnucleus/config \
  friendsofphp/proxy-manager-lts laminas/laminas-code --with-all-dependencies
```

Remove the CI pin only after those checks pass. After a separately
authorized Injector release, verify its reference and repeat the fresh
consumer checks with `--with brightnucleus/injector:0.6.0` and no
`--local` before advancing Service Locator.
