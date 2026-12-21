# Bright Nucleus project status

Last checked **21 December 2026** · [Roadmap #1](https://github.com/brightnucleus/duct-tape/issues/1) · [Decision log](docs/decisions.md) · [Development workflows](README.md#development-workflows)

**[A2 · Upstream review](https://github.com/brightnucleus/duct-tape/issues/31) is complete.**
Under [D15](docs/decisions.md#d15--keep-a2-replies-in-duct-tape), the
[triage catalog](catalog/triage.json) holds twelve unsent replies in
`proposedReply`. The 36 issues and seven PRs remain open. No upstream
action is scheduled. The review is recorded on Duct Tape `main` following
[8ce5fe6](https://github.com/brightnucleus/duct-tape/commit/8ce5fe69a68eba4dabbf35a4261c34590db7fb30).
No package changes, tags or releases.

## Resume work

- **E3 · Next step.** The 15 package reviews through [P9](https://github.com/brightnucleus/duct-tape/issues/23)
  are complete. E3 stays open for fresh installs and consumer upgrades
  with published dependencies. Start with `bin/duct-tape release-plan config invoker view`.
  If separately approved and published, [recheck Config 0.5.2](docs/config-release.md#recheck)
  first on PHP 8.0. Keep the eight CI pins until unrestricted installs pass.
  The live preview matched all 17 [proposals](catalog/releases.json) to
  their branch heads and all 17 published bases to Packagist. Config,
  Invoker, MIME Types, Namespace Backtracer, Static Facade, Validation
  and View have no listed blockers. Ten remain blocked. Contracts, Exceptions and
  Localization have no runtime proposals.
  Keep Settings PR 6, Shortcodes PR 29 and Shortcodes issue 28 open
  for verification against published versions.
- **E4 · MIME Types verification.** [MIME Types b4cd544](https://github.com/brightnucleus/mime-types/commit/b4cd544a9887c250addf6451fa8eb81aedad4c62)
  on `master` adopted shared CI without changing the map or runtime.
  [Duct Tape 437cc15](https://github.com/brightnucleus/duct-tape/commit/437cc15b38d646ab07b277b1c28e37e248ab8ca7)
  records the [D10 maintenance decision](docs/decisions.md#d10--bundle-a-versioned-apache-mime-map).
  All 22 local jobs and all nine
  PHP jobs on [each hosted trigger](docs/mime-types-release.md#verification)
  passed 15 tests and 3,803 assertions each. Both quality runs matched
  the eight reviewed style findings. All 18 maintained libraries have
  both workflows active. All 1,000 current pairs matched v0.2.0 in both
  directions. Two GitHub ZIP installs and four offline upgrades passed.
  PHP 7.4 retained its lock and map. Duct Tape passed 199 checks,
  four refresh checks and all six [generator jobs](https://github.com/brightnucleus/duct-tape/actions/runs/50827256498).
  Actionlint passed the Duct Tape, MIME Types and shared v2 workflows.
- **E4 · Country Codes verification.** [Country Codes 45458f6](https://github.com/brightnucleus/country-codes/commit/45458f6f7835eb4506041b794f7c9a9123c2d4f2)
  on `master` adopted shared CI under [D8](docs/decisions.md#d8--use-cldr-names-and-keep-legacy-country-codes-inputs).
  [Duct Tape daca123](https://github.com/brightnucleus/duct-tape/commit/daca1231e2a1840a46d048f7723231f14eae990a)
  records the maintenance decision. All nine jobs passed locally,
  on push and on manual dispatch with 14 tests and 1,695 assertions
  each. Both [quality runs](docs/country-codes-release.md#verification)
  matched the 18 reviewed findings. The GitHub ZIP preserved
  the map and notices.
  All 249 CLDR outputs and 254 historical names passed with published
  and simulated Config. Four joint upgrades passed with simulated 0.5.2.
  All 12 [L1 dispositions](https://github.com/brightnucleus/duct-tape/issues/24)
  remain current. Duct Tape passed 199 checks, four refresh checks and
  all six [generator jobs](https://github.com/brightnucleus/duct-tape/actions/runs/50820278166).
  Actionlint passed the Duct Tape, Country Codes and shared v2 workflows.
- **E3 · Options Store verification.** Nine local jobs passed 40 tests
  and 136 assertions each with simulated dependencies. The extra PHP
  8.6 lowest job failed six tests with Config v0.4.7. Updating Config
  and Exceptions together cleared them. Options Store has no hosted
  workflows. The [review](docs/options-store-release.md) covers eight
  real WordPress runs, 20 plugin load orders and eight joint application
  updates. See B6 before deploying. Duct Tape passed 199 checks, four
  refresh checks and all six [generator jobs](https://github.com/brightnucleus/duct-tape/actions/runs/50810849170).
  Actionlint passed the Duct Tape and shared v2 workflows.
- **E3 · Values verification.** All ten local jobs and four extension
  checks passed 79 tests and 112 assertions each. Values has no hosted
  workflows. All 55 existing public and protected members matched
  v0.2.0. The [review](docs/values-release.md) covers 7,200 native reads,
  12 application upgrades and four more with a disposable Form change.
  Duct Tape passed 199 checks, four refresh checks and all six
  [generator jobs](https://github.com/brightnucleus/duct-tape/actions/runs/50796550690).
  Actionlint passed the Duct Tape and shared v2 workflows.
- **E3 · Keys verification.** All ten local and nine hosted jobs passed
  28 tests and 85 assertions each. All 47 existing public and protected
  members matched v0.1.2. The [review](docs/keys-release.md) covers the
  shared reference fix, 169 successful native reads, 56 expected old
  reader failures, 16 application upgrades and 16 Options Store runs.
  Duct Tape passed 199 checks, four refresh checks and all six
  [generator jobs](https://github.com/brightnucleus/duct-tape/actions/runs/50793607910).
  Actionlint passed the Duct Tape, Keys and shared v2 workflows.
- **E3 · Validation verification.** All eight local and eight hosted jobs
  passed three tests and seven assertions each. Both interfaces matched
  v0.1.0. The [review](docs/validation-release.md) covers 32 Keys and
  Values suite runs, seven Exceptions versions, six application upgrades
  and the PHP 7.4 fallback. Duct Tape passed 199 checks, four refresh
  checks and all six [generator jobs](https://github.com/brightnucleus/duct-tape/actions/runs/50788048766).
  Actionlint passed the Duct Tape, Validation and shared v2 workflows.
- **E3 · Static Facade verification.** All 16 local and nine hosted jobs
  passed 20 tests and 27 assertions each. All five public and protected
  methods matched v0.1.1. The [review](docs/static-facade-release.md)
  covers six application upgrades, seven Exceptions versions, the PHP
  7.4 fallback and caller detection through both dispatch paths. Duct Tape
  passed 199 checks, four refresh checks and all six [generator jobs](https://github.com/brightnucleus/duct-tape/actions/runs/50785482025).
  Actionlint passed the Duct Tape, Static Facade and shared v2 workflows.
- **E3 · Namespace Backtracer verification.** All 16 local and nine hosted
  jobs passed 10 tests and 18 assertions each. All 12 public and protected
  methods matched v0.1.1. The [review](docs/namespace-backtracer-release.md)
  covers four application lock upgrades, the PHP 7.4 fallback and caller
  detection through both Static Facade versions. Duct Tape passed 199
  checks, four refresh checks and all six [generator jobs](https://github.com/brightnucleus/duct-tape/actions/runs/50782911751).
  Actionlint passed the Duct Tape, Namespace Backtracer and shared v2 workflows.
- **E3 · Service Locator verification.** All 18 local and nine hosted
  jobs passed 13 tests and 47 assertions each. All 53 public and protected
  members matched v0.3.1. The [review](docs/service-locator-release.md)
  covers five container combinations, the PHP 8.4.1+ development lock
  and five joint application upgrades. Duct Tape passed 199 checks, four
  refresh checks and all six [generator jobs](https://github.com/brightnucleus/duct-tape/actions/runs/50780373241).
  Actionlint passed the Duct Tape, Service Locator and shared v2 workflows.
- **E3 · Injector verification.** All 18 local and nine hosted jobs
  passed 134 tests and 244 assertions each. All 154 public and protected
  members matched v0.5.0. The [review](docs/injector-release.md) covers
  real providers, lazy proxies, the Shortcodes adapter and six joint
  lock updates. Duct Tape passed 199 checks, four refresh checks and
  all six [generator jobs](https://github.com/brightnucleus/duct-tape/actions/runs/50777490609).
  Actionlint passed the Duct Tape, Injector and shared v2 workflows.
- **E3 · Settings verification.** All 18 local and nine hosted matrix
  jobs passed eight tests and 21 assertions each. All 22 public and
  protected members matched v0.1.5. The [review](docs/settings-release.md)
  covers 32 WordPress cases, 16 more with PHP's `_()` disabled and four
  joint consumer lock updates. Duct Tape passed 199 checks, four refresh
  checks and all six [generator jobs](https://github.com/brightnucleus/duct-tape/actions/runs/50772895690).
  Actionlint passed the Duct Tape, Settings and shared v2 workflows.
- **E3 · Shortcodes verification.** All 18 local and nine hosted jobs
  passed 46 tests and 92 assertions each. All 115 public and protected
  members and `do_tag()` matched v0.5.0. Six package integration runs,
  16 WordPress cases and three joint Testbed runtime lock updates passed.
  Duct Tape passed 199 checks, four refresh checks and all six
  [generator jobs](https://github.com/brightnucleus/duct-tape/actions/runs/50769134073).
  Actionlint passed the v2 workflows and their callers. The older
  [testing workflow](https://github.com/brightnucleus/.github/blob/68db2ae74ed4cf364198638f23ee7c8cf5f6073c/.github/workflows/reusable-testing.yml#L156)
  still references Codecov v3. See the [review](docs/shortcodes-release.md)
  for mixed plugin copies, Shortcake and the Testbed installation limits.
- **E3 · Dependencies verification.** All nine local and nine hosted jobs
  passed 12 tests and 45 assertions each. All 59 existing public and
  protected members matched v0.3.5. PHP 7.4.33 retained v0.3.5. All 16
  WordPress cases, six joint lock updates and 12 Settings cases passed.
  Duct Tape passed 199 checks. See the [review](docs/dependencies-release.md)
  for the standalone error cases and consumer limitations.
- **E3 · Custom Content verification.** All nine local and nine hosted
  jobs passed 12 tests and 35 assertions each. All 214 public and protected
  members matched v0.2.0. PHP 7.4.33 retained v0.2.0. Both WordPress orders
  passed with and without Collection, as did four migrated locks. Duct Tape
  passed 199 checks. See the [review](docs/custom-content-release.md) and
  B1–B3 before rollout.
- **E3 · View verification.** All nine local and nine hosted jobs passed
  64 tests and 146 assertions each. All 128 existing public and protected
  members matched v0.5.1. The simulated patch restored fresh Shortcodes
  installs on PHP 8.4–8.6 without a Doctrine override. Eight locked
  WordPress cases passed with and without Collection. Duct Tape passed
  199 checks. See [the review](docs/view-release.md) and B2 for existing
  locks and independent plugin installs.
- **E3 · Invoker verification.** All nine local and hosted jobs passed 55
  tests and 75 assertions each. Only the candidate preserved the expected
  exceptions in all four direct consumers without `_()`. WordPress supplies
  its own fallback and all eight cases passed. In standalone applications
  an already loaded v0.3.0 trait keeps the old behavior. See the
  [review and recheck commands](docs/invoker-release.md). Duct Tape passed
  199 checks.
- **E3 · Config verification.** All nine local and hosted jobs passed 56
  tests and 306 assertions each. All 196 native serialization pairs and
  16 standard WordPress cases passed. The simulated archive restored all
  seven pinned PHP 8.0 suites without a Config constraint. Duct Tape passed
  199 checks. See [the review](docs/config-release.md) and B1 before rollout.

## Planned work

| Work | Next step |
| --- | --- |
| [E3 · #4](https://github.com/brightnucleus/duct-tape/issues/4) | Package reviews complete. Recheck fresh and migrated installs starting with published Config 0.5.2 after separate approval. See B1–B6. |

## Release blockers

Review the [pinned proposals and remaining checks](catalog/releases.json)
and [rerun the live preview](README.md#plan-independent-releases). Tags and
releases require explicit approval.

- **B1 · PHP 8.0.** Keep the eight Config v0.5.0 CI pins until unrestricted installs pass with published 0.5.2. Replace all plugin copies of v0.5.1 because the first one loaded can stop the request. Check custom overrides from v0.5.0 for the return types required by v0.5.1. A Config-only update fixed the disposable Settings development lock. Refresh it after publication and [update consumer locks together](docs/settings-release.md#existing-locks). Recheck rejected menus outside WordPress without `_()` with published Invoker 0.3.1. Service Locator's lock separately requires PHP 8.4.1+.
- **B2 · WordPress consumers.** Keep Shortcodes' Config and Doctrine CI constraints until fresh installs pass with published Config and View 0.5.2. A Shortcodes-only update retained broken Config on PHP 8.0 and View v0.5.1 with Doctrine 3.1.1 on 8.6. Update the shared packages together. [Align or isolate bundled copies](docs/shortcodes-release.md#wordpress-and-testbed). A plugin supplying the old manager can still reject renamed factory parameters. A separate plugin supplying Doctrine 3.1.1 still broke one order with the View candidate. See [View #4](https://github.com/brightnucleus/view/issues/4).
- **B3 · Package requirements.** Recheck Dependencies with published Config 0.5.2 and Invoker 0.3.1. Without `_()`, Invoker v0.3.0 failed all six enqueue error tests. Keep the WordPress minimum unconfirmed. The Admin Page callback enqueued once when called directly, but the menu hook still fails. Testbed's runtime code passed with compatible Config and View. Composer still blocks its installer 1.x and PHPUnit 4.8. Its `^0.1.1` excludes both Custom Content versions. For 0.3.0, update Custom Content and Config together.
- **B4 · Injector and Service Locator.** Updating either package alone retained broken Config v0.5.1 on PHP 8.0. [Update all three together](docs/service-locator-release.md#application-upgrades) and keep [Laminas Code at 4.x](docs/injector-release.md#consumers-and-locks). GitHub marked all eight [development lock alerts](docs/service-locator-release.md#development-lock-and-alerts) fixed. Recheck fresh and migrated installs with published Config 0.5.2 and Injector 0.6.0, then refresh Service Locator's lock on PHP 8.4.1+. Keep Pimple 3 and Interop 1.x behavior. A PSR-11 migration is outside P7.
- **B5 · P8 resolved.** GitHub marked all five Namespace Backtracer and six Static Facade development lock alerts fixed. Both lock audits passed. [Avoid pinning Exceptions v0.2.2](docs/static-facade-release.md#consumer-upgrades) because its Assert branch is unavailable. The [nested-call request](https://github.com/brightnucleus/namespace-backtracer/issues/1) remains open for separate action.
- **B6 · P9.** GitHub marked all four PHPUnit alerts fixed. Keep Keys locked to `^0.1` until all readers are ready under [D7](docs/decisions.md#d7--coordinate-upgrades-for-native-keys-serialization). Options Store can pull in Keys 0.2.0 transitively. [Check custom serialization hooks](docs/keys-release.md#native-records) and cold UUID loading. Ramsey 3.9.7 raises a deprecation on PHP 8.4+. Keep Values and Options Store experimental pending a confirmed caller and maintenance decision. If retained, recheck with published Config 0.5.2 and Values 0.3.0. Config v0.5.1 fails on PHP 8.0. Published Values triggers four strict errors on PHP 8.1+. [Align or isolate plugin copies](docs/options-store-release.md#wordpress-and-plugin-order) and inspect historical writes under both prefixes. An old repository or option trait can redirect writes even with the new package installed. See [L6](docs/unfinished-packages.md) for the separate Form and Admin Page blockers.
- **B7 · L1.** Before release, review stable CLDR and keep both notices under [D8](docs/decisions.md#d8--use-cldr-names-and-keep-legacy-country-codes-inputs). After Config 0.5.2 is published, [recheck unrestricted installs and joint upgrades](docs/country-codes-release.md#recheck) with Config and Exceptions. A Country Codes-only update retained broken Config v0.5.1 on PHP 8.0. Config v0.3.1 through v0.5.0 triggered deprecations in strict PHP 8.6 tests. Preserve the old working package, lock and map for rollback.
- **B8 · L3 resolved.** Review stable Apache releases before each package release and when a mapping change is reported under [D10](docs/decisions.md#d10--bundle-a-versioned-apache-mime-map). [Recheck the file terms and packaged map](docs/mime-types-release.md#recheck) before release. Older installs can differ for `js`, `mts` and `audio/ogg`. The numeric extension key `123` moves from last to first in the raw index on PHP 8.0 and 8.1. Lookup order is unchanged. Preserve the old working package, lock and map together.

## Completed work

All 24 original work items and [A3](https://github.com/brightnucleus/duct-tape/issues/30)
are complete. [W5](https://github.com/brightnucleus/duct-tape/issues/10)
closed the [workspace epic](https://github.com/brightnucleus/duct-tape/issues/2).
[E4](https://github.com/brightnucleus/duct-tape/issues/5) closed with
Country Codes and MIME Types maintained as offline libraries. See B7
and B8 for release checks. L2 and L4–L6 have confirmed dispositions
and migration guidance.

The [18 December 2026 audit](https://github.com/brightnucleus/duct-tape/issues/1)
covered 33 public repositories and 31 Composer projects. The current
[inventory](catalog/repositories.json) includes Example Library, bringing
the totals to 34 and 32. The [triage record](catalog/triage.json) maps
the original 36 issues and eight PRs to Duct Tape work and records the
merged A3 pilot separately. The live refresh found no changes across
33 upstream repositories.

**[A2 · #31](https://github.com/brightnucleus/duct-tape/issues/31)** prepared
replies for five implemented or answered requests, two PHPFeature metric
reports and five superseded PRs. The rechecks covered eight WordPress
runs of the Settings example, both Country Codes plugin failures, all
254 historical country names and seven offline GeoLite2 cases. All 199
Duct Tape checks and four refresh checks passed.

| Milestone | What reached the default branches |
| --- | --- |
| [W1](https://github.com/brightnucleus/duct-tape/issues/6) · [W2](https://github.com/brightnucleus/duct-tape/issues/7) · [W3](https://github.com/brightnucleus/duct-tape/issues/8) · [W4](https://github.com/brightnucleus/duct-tape/issues/9) | Repository inventory, safe selective checkout, environment checks, isolated Composer comparisons, triage and release planning. |
| [W5 · #10](https://github.com/brightnucleus/duct-tape/issues/10) | [Boilerplate 3115bfc](https://github.com/brightnucleus/boilerplate/commit/3115bfc392ef8addd98706bc67905264f6bed45f) on `master` generates libraries with shared tests and [quality checks](https://github.com/brightnucleus/.github/commit/68db2ae74ed4cf364198638f23ee7c8cf5f6073c) from `.github/main`. [Duct Tape d403534](https://github.com/brightnucleus/duct-tape/commit/d4035341684997ae88893059f54d07d945a28654) on `main` records the automatic update to [Example Library ab9135b](https://github.com/brightnucleus/example-library/commit/ab9135b1a81d5b126a8449b2476250c6980697a2) on `main`. See [W5 verification](#w5-verification). |
| [T1](https://github.com/brightnucleus/duct-tape/issues/11) · [T2](https://github.com/brightnucleus/duct-tape/issues/12) · [T3](https://github.com/brightnucleus/duct-tape/issues/13) · [T4](https://github.com/brightnucleus/duct-tape/issues/14) | [Shared tests](docs/testing.md), [quality profiles](docs/quality.md), [real WordPress tests](docs/wordpress.md) and [benchmarks](docs/benchmarks.md) with failure controls. |
| [P1 · #15](https://github.com/brightnucleus/duct-tape/issues/15) | Verified Exceptions and Contracts. [Invoker 0.3.1 review](docs/invoker-release.md) covers missing and late translators. |
| [P2 · #16](https://github.com/brightnucleus/duct-tape/issues/16) | Repaired Config on PHP 8.0, tested loading and preserved native serialization. |
| [P3 · #17](https://github.com/brightnucleus/duct-tape/issues/17) | Excluded Doctrine 3 in View and exercised Collection with real WordPress queries. Collection remains experimental. The [View 0.5.2 review](docs/view-release.md) covers template paths, exceptions and migration of Shortcodes locks. |
| [P4 · #18](https://github.com/brightnucleus/duct-tape/issues/18) | Verified asset registration, translation fallback and content registration. The [Dependencies 0.4.0 review](docs/dependencies-release.md) covers emitted scripts and consumer locks. The [Custom Content 0.3.0 review](docs/custom-content-release.md) covers post messages, plugin order and lock migrations. |
| [P5 · #19](https://github.com/brightnucleus/duct-tape/issues/19) | Fixed Shortcodes factory calls and verified rendering, theme overrides and localized assets in both plugin orders. The [0.5.1 review](docs/shortcodes-release.md) covers zero attributes, invalid factory results, mixed plugin versions and Testbed. |
| [P6 · #20](https://github.com/brightnucleus/duct-tape/issues/20) | Added a working Settings example and tested registration, rendering and saves. The [0.2.0 review](docs/settings-release.md) covers the WordPress 6.0 callback rename, form nonces, zero values, optional assets and late translators. |
| [P7 · #21](https://github.com/brightnucleus/duct-tape/issues/21) | Repaired dispatch and resolution in [Injector 1d9cacc](https://github.com/brightnucleus/injector/commit/1d9cacc57253fe6674f7daf78c75d5085d845e8b) and restored provider coverage in [Service Locator 38ee356](https://github.com/brightnucleus/service-locator/commit/38ee3567a343f429c71b8e98c536d5ce1db917c0). All 207 public and protected members matched their tags. Only the two fresh PHP 8.0 installs failed in 38 configurations. Both passed with the Config fix. |
| [P8 · #22](https://github.com/brightnucleus/duct-tape/issues/22) | Tested real nested calls in [Namespace Backtracer f60d750](https://github.com/brightnucleus/namespace-backtracer/commit/f60d7508243da485747be6d87a157a622b6c68f7) and fixed named arguments and missing-method diagnostics in [Static Facade ab5813d](https://github.com/brightnucleus/static-facade/commit/ab5813db34d097e19bbc68134b997ae6de56b27a). [Duct Tape f8e70a7](https://github.com/brightnucleus/duct-tape/commit/f8e70a74a8f888dbfac7edc37f924d0920f90eb8) records all 32 configurations, nine consumer installs and 17 matching public and protected members. Both propose 0.2.0 for PHP 8.0+. |
| [P9 · #23](https://github.com/brightnucleus/duct-tape/issues/23) | Tested [Validation fd1431a](https://github.com/brightnucleus/validation/commit/fd1431a35ea9cf7e4ca2c0c5729c3c7b88c81875), modernized native serialization in [Keys 255663f](https://github.com/brightnucleus/keys/commit/255663fcd385e97a58d8ac82c703ab6b45787818), preserved stored strings in [Values bcd983e](https://github.com/brightnucleus/values/commit/bcd983e0629e3b92bd60484c39fbbadadda22a7d) and restored integer reads in [Options Store 0840b0d](https://github.com/brightnucleus/options-store/commit/0840b0dfba04980a479031bd52ebc25aa0a5a96e). [Duct Tape fb0e6c8](https://github.com/brightnucleus/duct-tape/commit/fb0e6c8ea5337dd1525130f384f19f2e1a87275c) records all 212 matching public and protected members. 46 of 49 configurations passed, including every full local run. See [D7](docs/decisions.md#d7--coordinate-upgrades-for-native-keys-serialization) and B6 before any release. |
| [L1 · #24](https://github.com/brightnucleus/duct-tape/issues/24) | [Country Codes 563acaa](https://github.com/brightnucleus/country-codes/commit/563acaa02ac1ac253b166f24f2fda2fa20de79c6) replaced the Composer 1 plugin with an offline PHP 8.0+ library. [462fd69](https://github.com/brightnucleus/country-codes/commit/462fd690715284709dfb6f0cef6888a05181babb) uses the pinned MaxMind CSV and includes its MIT notice under [D8](docs/decisions.md#d8--use-cldr-names-and-keep-legacy-country-codes-inputs). [Duct Tape 14c1d63](https://github.com/brightnucleus/duct-tape/commit/14c1d63d7056c520e1522af54c74151cde059a5d) pins the follow-up. All 254 codes and 303 names stayed identical. Both ZIP installs passed. The 13 tests passed with 1,694 assertions in 15 of 17 configurations, including all seven local PHP 8.0–8.6 runs. See B7 for remaining checks. |
| [L2 · #25](https://github.com/brightnucleus/duct-tape/issues/25) | [Duct Tape 4022268](https://github.com/brightnucleus/duct-tape/commit/4022268a7fc562a4641a00014d4b063f0b897bbf) records [D9](docs/decisions.md#d9--separate-geolite-updates-from-composer), which recommends retiring the Composer plugin. The [migration guide](docs/geolite2-country.md) uses MaxMind’s `geoipupdate` and an external MMDB path. All seven offline cases passed on PHP 8.0–8.6 plus two lowest-dependency runs. The seeded v0.2.3 lock migrations passed on 8.0 and 8.6. All 180 Duct Tape checks passed. [GeoLite2 Country v0.2.3](https://github.com/brightnucleus/geolite2-country/tree/b1a0283f724de01fcf9a68a358a1be59ba03c9b8) is unchanged. No licensed database or real account was used. Keep retirement and registry actions separate. |
| [L3 · #26](https://github.com/brightnucleus/duct-tape/issues/26) | [MIME Types f4ff94c](https://github.com/brightnucleus/mime-types/commit/f4ff94cdf025125271688b58fb65971e964cbaab) replaces the Composer 1 plugin with an offline PHP 8.0+ library. [Duct Tape 214e762](https://github.com/brightnucleus/duct-tape/commit/214e76299f9e0be55a1243299064ed4c86991ac4) pins the proposed 0.3.0. All 1,000 current pairs matched v0.2.0 in both directions. The 15 tests passed with 3,803 assertions in all 16 PHP 8.0–8.6 configurations. Offline installs, updates, failed rebuild controls, both ZIP installs and seeded v0.2.0 migrations passed. PHP 7.4 kept the old lock and map. See B8. |
| [L4 · #27](https://github.com/brightnucleus/duct-tape/issues/27) | [Duct Tape b9ef47a](https://github.com/brightnucleus/duct-tape/commit/b9ef47a4d62908ff3eb0fef5ad1c63c07fa545cb) records [D11](docs/decisions.md#d11--php-52-family) and the [migration guide](docs/php-52.md). Freeze Config-52 and PHP Releases at v0.1.0 and PHPFeature at v0.2.7. PHP 5.2.17 rejected runtime files in all 11 tags. The offline replay passed on PHP 8.0–8.6 and all 180 Duct Tape checks passed. Package repositories and registry listings are unchanged. Keep six upstream issue actions separate. |
| [L5 · #28](https://github.com/brightnucleus/duct-tape/issues/28) | [Duct Tape 9f49332](https://github.com/brightnucleus/duct-tape/commit/9f4933235d4c3ff030181a092de8b4ffe0d5107b) records [D12](docs/decisions.md#d12--freeze-jasper-client). Freeze Jasper Client at v0.1.3 and [migrate callers](docs/jasper-client.md) to operator-approved APIs. None of ten HTTPS WSDLs binds `GetLineInformation`. Four operations and one fault replayed offline on PHP 7.4.33. All 180 Duct Tape checks passed. The package and registry are unchanged. |
| [L6 · #29](https://github.com/brightnucleus/duct-tape/issues/29) | [Duct Tape 2e8336c](https://github.com/brightnucleus/duct-tape/commit/2e8336c80558235d8c5ce97614ffd7e08b74c0df) records [D13](docs/decisions.md#d13--keep-admin-page-form-and-chainmail-experimental), which keeps Admin Page, Form and Chainmail experimental. The [assessment](docs/unfinished-packages.md) records dependency combinations, WordPress plugin order, offline rendering, optional migrations and repairs conditional on a confirmed caller. |
| [A3 · #30](https://github.com/brightnucleus/duct-tape/issues/30) | [E2](https://github.com/brightnucleus/duct-tape/issues/3) workflows were activated in the 16 libraries maintained at A3. The [rollout record](docs/ci-rollout.md) links the 64 verified library runs and both generator runs at the updated catalog revision. |

### W5 verification

- **W5.1 · Templates.** [Boilerplate 399f17b](https://github.com/brightnucleus/boilerplate/commit/399f17be4748c5da54f22f9ab94d1f9722d228f6)
  generated [the initial example](https://github.com/brightnucleus/example-library/commit/164c00a889abcc55a46224b7de67278dfcc9d019)
  with the PHP 8.3 default. All six selectable minimums passed quality
  checks and all 32 local matrix jobs passed. [D4](docs/decisions.md#d4--default-new-libraries-to-php-83)
  records the coverage limit for an 8.6 minimum.
- **W5.2 · Generator checks.** [Push](https://github.com/brightnucleus/duct-tape/actions/runs/50727275778)
  and [manual dispatch](https://github.com/brightnucleus/duct-tape/actions/runs/50727276516)
  passed on PHP 8.1–8.6. The generator retained 62 reviewed findings with
  none new or stale. Duct Tape passed 199 checks and four refresh checks.
  Actionlint accepted 39 workflows.
- **W5.3 · Public example.** Testing passed on [push](https://github.com/brightnucleus/example-library/actions/runs/50727024433)
  and [manual dispatch](https://github.com/brightnucleus/example-library/actions/runs/50727128594).
  Each run covered PHP 8.3–8.6, lowest dependencies and coverage on 8.3.
  All 12 jobs ran two tests and two assertions with no skips. Code quality
  reported zero findings on [push](https://github.com/brightnucleus/example-library/actions/runs/50727024340)
  and [manual dispatch](https://github.com/brightnucleus/example-library/actions/runs/50727134965).
- **W5.4 · Discovery.** Live W1 found the generated commit, one test file,
  both workflows and the Config dependency. On PHP 8.5.4 the example
  passed against Config v0.5.1 and simulated 0.5.2.
- **W5.5 · Automatic updates.** The [Boilerplate push](https://github.com/brightnucleus/boilerplate/actions/runs/50726949368)
  ran [Duct Tape ee9c461](https://github.com/brightnucleus/duct-tape/commit/ee9c46189197a6384f60ae537e6996b4ff76e857)
  and updated the example description. The [repeat run](https://github.com/brightnucleus/boilerplate/actions/runs/50727071941)
  made no commit. See the [refresh procedure](README.md#refresh-example-library).
  All W5 work is on the default branches. No local changes remain.
  Packagist still lists Boilerplate v0.1.7. Example Library is untagged.

## Keeping this page current

Replace the opening checkpoint when work moves on. Keep one outcome per
completed milestone and link to the issue for detailed evidence. Record
changed decisions with their rationale in the [decision log](docs/decisions.md).
Use `git log -p -- STATUS.md` for earlier checkpoints.
