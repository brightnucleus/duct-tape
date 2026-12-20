# Bright Nucleus project status

Last checked **20 December 2026** · [Roadmap #1](https://github.com/brightnucleus/duct-tape/issues/1) · [Decision log](docs/decisions.md) · [Development workflows](README.md#development-workflows)

**[L4 · PHP 5.2 family](https://github.com/brightnucleus/duct-tape/issues/27)
is complete in Duct Tape.** The maintainer confirmed the freeze under
[D11](docs/decisions.md#d11--php-52-family).
All three package repositories, tags and Packagist listings are unchanged.

## Resume with L5

**A1** The L4 commit on Duct Tape `main` follows [214e762](https://github.com/brightnucleus/duct-tape/commit/214e76299f9e0be55a1243299064ed4c86991ac4).
It includes the support and triage catalogs, [migration guide](docs/php-52.md)
and [offline fixture](tests/fixtures/phpfeature.php). All three sibling
`master` branches are clean. [Config-52 cb2dea1](https://github.com/brightnucleus/config-52/tree/cb2dea1f5e7dd9b6a19c5c90e13b0953d340c246)
is at v0.1.0. [PHP Releases 8aa470b](https://github.com/brightnucleus/php-releases/commit/8aa470b08f48c4853e438344b379d78d071cc364)
adds one README comment after v0.1.0. [PHPFeature e45f517](https://github.com/brightnucleus/phpfeature/commit/e45f517a2326be5149ea18803c5e0795497a48ee)
adds two feature names after v0.2.7.

```sh
git status --short --branch
bin/duct-tape status config-52 --consumers
bin/duct-tape triage --refresh config-52 php-releases phpfeature
bin/duct-tape release-plan config-52 php-releases phpfeature
```

**A2** PHP 5.2.17 rejected runtime files in all 11 tags. No public consumer
outside the family was identified. All three original development installs
failed on PHP 8.5.4. With a reviewed release list and a temporary PHPUnit 9
harness, 118 tests passed on both the latest tags and the default branches.
The [offline replay](docs/php-52.md#replay-the-historical-behavior) passed
on PHP 8.0–8.6 with two deprecations per run on 8.4–8.6. All 180 Duct Tape
checks passed. A fresh Composer 2 solve for `phpfeature:^0.2` selected
v0.2.4 and reproduced the incorrect
strict minimum. See [#27](https://github.com/brightnucleus/duct-tape/issues/27)
for the six issue recommendations and verification details.

**A3** Start [L5 · Jasper SOAP](https://github.com/brightnucleus/duct-tape/issues/28)
by checking consumers, service documentation and the operation contract.
Keep the six PHPFeature issue actions separate.

## Planned work

| Work | Next step |
| --- | --- |
| [E3 · #4](https://github.com/brightnucleus/duct-tape/issues/4) | Recheck clean installs after the shared fixes and address the missing Custom Content PHP requirement. Keep publication separate from verification. |
| [E1 · #2](https://github.com/brightnucleus/duct-tape/issues/2) / [W5 · #10](https://github.com/brightnucleus/duct-tape/issues/10) | The [generator](https://github.com/brightnucleus/boilerplate/commit/485219d0e00b237a32ed1b4e0c3a03400626bd66) passed creation and simulated discovery. Add the shared quality profile and pinned workflow callers. Confirm live discovery when the first generated project is published. |
| [E2 · #3](https://github.com/brightnucleus/duct-tape/issues/3) | Shared infrastructure is complete. Confirm the next real pilot PR before expanding the testing workflow beyond Exceptions and Localization. |
| [E4 · #5](https://github.com/brightnucleus/duct-tape/issues/5) | Review [Jasper SOAP (L5)](https://github.com/brightnucleus/duct-tape/issues/28) and [Admin Page, Form and Chainmail (L6)](https://github.com/brightnucleus/duct-tape/issues/29). |

## Release blockers

Review the [pinned proposals and remaining checks](catalog/releases.json)
and [rerun the live preview](README.md#plan-independent-releases). Tags and
releases require explicit approval.

- **B1 · PHP 8.0.** Config v0.5.1 fails to load because of its serialization signature. Recheck affected consumers without temporary pins after the proposed 0.5.2 fix. Refresh the Settings lock then. Recheck the Service Locator lock after its dependencies ship.
- **B2 · WordPress consumers.** View v0.5.1 allows incompatible Doctrine Collections 3. Shortcodes needs the View 0.5.2 and Config fixes. Check both plugin orders because another plugin can load Doctrine first.
- **B3 · Package requirements.** Dependencies needs the Config fix, Invoker 0.3.1 for errors without gettext, and Admin Page and Testbed checks. Testbed still has obsolete installers and PHPUnit. Custom Content needs its PHP requirement and migration notes before 0.3.0.
- **B4 · Service Locator.** Reconcile the GitHub dependency alerts reported at push with the updated lock. Keep Pimple 3 and Interop 1.x behavior. A PSR-11 migration is outside P7.
- **B5 · P8.** GitHub reported five dependency alerts for Namespace Backtracer and six for Static Facade at push. Reconcile them with the updated locks before either 0.2.0 proposal advances. Composer audit reported no advisories for those locks.
- **B6 · P9.** GitHub reported one high-severity dependency alert per package at push. Reconcile all four before release. Temporary lock audits reported no advisories. Coordinate Keys readers before new writes. Ramsey UUID 3 still emits deprecations. Keep Values and Options Store experimental. Recheck Options Store with published Config 0.5.2 and Values 0.3.0 if released. Config v0.5.1 fails on PHP 8.0 and Values v0.2.0 fails strict tests on newer PHP. Form also needs Invoker and compatible constraints. Both consumers have WordPress callback and validation gaps under [L6](https://github.com/brightnucleus/duct-tape/issues/29).
- **B7 · L1.** Confirm the CLDR review schedule and keep the Unicode and MaxMind notices in the archive. D8 records the distribution decision for the historical CSV. The published Config v0.5.1 fails on PHP 8.0. Recheck a fresh install after Config 0.5.2. The extra PHP 8.6 lowest-dependency run exposed four Config v0.3.1 deprecations. Review that path separately. Keep Country Codes under review.
- **B8 · L3.** Confirm ongoing Apache reviews under [D10](docs/decisions.md#d10--bundle-a-versioned-apache-mime-map). Recheck the file terms and packaged map before release. Older installs can differ for `js`, `mts` and `audio/ogg`. Preserve the old working package, lock and map together.

## Completed work

The original [18 December 2026 audit](https://github.com/brightnucleus/duct-tape/issues/1)
covered [33 repositories and 31 Composer projects](catalog/repositories.json).
The [triage record](catalog/triage.json)
maps 36 issues and eight PRs to Duct Tape work. Proposed outcomes still
need separate upstream action.

| Milestone | What reached the default branches |
| --- | --- |
| [W1](https://github.com/brightnucleus/duct-tape/issues/6) · [W2](https://github.com/brightnucleus/duct-tape/issues/7) · [W3](https://github.com/brightnucleus/duct-tape/issues/8) · [W4](https://github.com/brightnucleus/duct-tape/issues/9) | Repository inventory, safe selective checkout, environment checks, isolated Composer comparisons, triage and release planning. |
| [T1](https://github.com/brightnucleus/duct-tape/issues/11) · [T2](https://github.com/brightnucleus/duct-tape/issues/12) · [T3](https://github.com/brightnucleus/duct-tape/issues/13) · [T4](https://github.com/brightnucleus/duct-tape/issues/14) | [Shared tests](docs/testing.md), [quality profiles](docs/quality.md), [real WordPress tests](docs/wordpress.md) and [benchmarks](docs/benchmarks.md) with failure controls. |
| [P1 · #15](https://github.com/brightnucleus/duct-tape/issues/15) | Verified Exceptions and Contracts. Restored Invoker exceptions without gettext. |
| [P2 · #16](https://github.com/brightnucleus/duct-tape/issues/16) | Repaired Config on PHP 8.0, tested loading and preserved native serialization. |
| [P3 · #17](https://github.com/brightnucleus/duct-tape/issues/17) | Excluded Doctrine 3 in View and exercised Collection with real WordPress queries. Collection remains experimental. |
| [P4 · #18](https://github.com/brightnucleus/duct-tape/issues/18) | Verified Dependencies, Localization and Custom Content through asset registration, translation fallback and content registration. |
| [P5 · #19](https://github.com/brightnucleus/duct-tape/issues/19) | Fixed Shortcodes factory calls and verified rendering, theme overrides and localized assets in both plugin orders. |
| [P6 · #20](https://github.com/brightnucleus/duct-tape/issues/20) | Added a working Settings example and tested registration, rendering and saves. Pushed [Settings 31dfee8](https://github.com/brightnucleus/settings/commit/31dfee81e468b537dc12477035ef5909069dedd0) and [Duct Tape 005b6a6](https://github.com/brightnucleus/duct-tape/commit/005b6a6d5a59dcf4fdba4a673eb6d62658c24687). |
| [P7 · #21](https://github.com/brightnucleus/duct-tape/issues/21) | Repaired dispatch and resolution in [Injector 1d9cacc](https://github.com/brightnucleus/injector/commit/1d9cacc57253fe6674f7daf78c75d5085d845e8b) and restored provider coverage in [Service Locator 38ee356](https://github.com/brightnucleus/service-locator/commit/38ee3567a343f429c71b8e98c536d5ce1db917c0). All 207 public and protected members matched their tags. Only the two fresh PHP 8.0 installs failed in 38 configurations. Both passed with the Config fix. |
| [P8 · #22](https://github.com/brightnucleus/duct-tape/issues/22) | Tested real nested calls in [Namespace Backtracer f60d750](https://github.com/brightnucleus/namespace-backtracer/commit/f60d7508243da485747be6d87a157a622b6c68f7) and fixed named arguments and missing-method diagnostics in [Static Facade ab5813d](https://github.com/brightnucleus/static-facade/commit/ab5813db34d097e19bbc68134b997ae6de56b27a). [Duct Tape f8e70a7](https://github.com/brightnucleus/duct-tape/commit/f8e70a74a8f888dbfac7edc37f924d0920f90eb8) records all 32 configurations, nine consumer installs and 17 matching public and protected members. Both propose 0.2.0 for PHP 8.0+. |
| [P9 · #23](https://github.com/brightnucleus/duct-tape/issues/23) | Tested [Validation fd1431a](https://github.com/brightnucleus/validation/commit/fd1431a35ea9cf7e4ca2c0c5729c3c7b88c81875), modernized native serialization in [Keys 255663f](https://github.com/brightnucleus/keys/commit/255663fcd385e97a58d8ac82c703ab6b45787818), preserved stored strings in [Values bcd983e](https://github.com/brightnucleus/values/commit/bcd983e0629e3b92bd60484c39fbbadadda22a7d) and restored integer reads in [Options Store 0840b0d](https://github.com/brightnucleus/options-store/commit/0840b0dfba04980a479031bd52ebc25aa0a5a96e). [Duct Tape fb0e6c8](https://github.com/brightnucleus/duct-tape/commit/fb0e6c8ea5337dd1525130f384f19f2e1a87275c) records all 212 matching public and protected members. 46 of 49 configurations passed, including every full local run. See [D7](docs/decisions.md#d7--coordinate-upgrades-for-native-keys-serialization) and B6 before any release. |
| [L1 · #24](https://github.com/brightnucleus/duct-tape/issues/24) | [Country Codes 563acaa](https://github.com/brightnucleus/country-codes/commit/563acaa02ac1ac253b166f24f2fda2fa20de79c6) replaced the Composer 1 plugin with an offline PHP 8.0+ library. [462fd69](https://github.com/brightnucleus/country-codes/commit/462fd690715284709dfb6f0cef6888a05181babb) uses the pinned MaxMind CSV and includes its MIT notice under [D8](docs/decisions.md#d8--use-cldr-names-and-keep-legacy-country-codes-inputs). [Duct Tape 14c1d63](https://github.com/brightnucleus/duct-tape/commit/14c1d63d7056c520e1522af54c74151cde059a5d) pins the follow-up. All 254 codes and 303 names stayed identical. Both ZIP installs passed. The 13 tests passed with 1,694 assertions in 15 of 17 configurations, including all seven local PHP 8.0–8.6 runs. See B7 for remaining checks. |
| [L2 · #25](https://github.com/brightnucleus/duct-tape/issues/25) | [Duct Tape 4022268](https://github.com/brightnucleus/duct-tape/commit/4022268a7fc562a4641a00014d4b063f0b897bbf) records [D9](docs/decisions.md#d9--separate-geolite-updates-from-composer), which recommends retiring the Composer plugin. The [migration guide](docs/geolite2-country.md) uses MaxMind’s `geoipupdate` and an external MMDB path. All seven offline cases passed on PHP 8.0–8.6 plus two lowest-dependency runs. The seeded v0.2.3 lock migrations passed on 8.0 and 8.6. All 180 Duct Tape checks passed. [GeoLite2 Country v0.2.3](https://github.com/brightnucleus/geolite2-country/tree/b1a0283f724de01fcf9a68a358a1be59ba03c9b8) is unchanged. No licensed database or real account was used. Keep retirement and registry actions separate. |
| [L3 · #26](https://github.com/brightnucleus/duct-tape/issues/26) | [MIME Types f4ff94c](https://github.com/brightnucleus/mime-types/commit/f4ff94cdf025125271688b58fb65971e964cbaab) replaces the Composer 1 plugin with an offline PHP 8.0+ library. [Duct Tape 214e762](https://github.com/brightnucleus/duct-tape/commit/214e76299f9e0be55a1243299064ed4c86991ac4) pins the proposed 0.3.0. All 1,000 current pairs matched v0.2.0 in both directions. The 15 tests passed with 3,803 assertions in all 16 PHP 8.0–8.6 configurations. Offline installs, updates, failed rebuild controls, both ZIP installs and seeded v0.2.0 migrations passed. PHP 7.4 kept the old lock and map. See B8. |

## Keeping this page current

Replace the opening checkpoint when work moves on. Keep one outcome per
completed milestone and link to the issue for detailed evidence. Record
changed decisions with their rationale in the [decision log](docs/decisions.md).
Use `git log -p -- STATUS.md` for earlier checkpoints.
