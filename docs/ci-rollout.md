# A3 · Package CI rollout

**20 December 2026 · Complete.** [A3 #30](https://github.com/brightnucleus/duct-tape/issues/30)
landed read-only Testing and Code quality workflows in all 16 maintained
libraries. Eight inactive Testing workflows were re-enabled. Duct Tape
checks the [generator](#generator) separately. The [Testing](testing.md)
and [quality](quality.md) guides cover installation and rollback.

**21 December 2026 · E4.** [Country Codes](country-codes-release.md#verification)
became the 17th maintained library and the eighth to pin Config in the
current PHP 8.0 job. [MIME Types](mime-types-release.md#verification)
became the 18th. It has no runtime dependency beyond PHP and needs no
Config pin. All 18 have both workflows active. The figures below cover
the original A3 rollout.

## Verification

- **A3.1 · Pilot.** [Exceptions #3](https://github.com/brightnucleus/exceptions/pull/3)
  passed all 12 checks before merging as [3361cb0](https://github.com/brightnucleus/exceptions/commit/3361cb009a2d0607a0f51951014a1875a4fbe88b).
  Its [nine PHP jobs](https://github.com/brightnucleus/exceptions/actions/runs/50686331241)
  each ran 14 tests and 119 assertions. The final gate passed and
  [quality](https://github.com/brightnucleus/exceptions/actions/runs/50686331292)
  checked 17 files with no findings.
- **A3.2 · Tests.** All 142 matrix jobs passed locally, on push and on
  manual dispatch. Each set ran 4,044 tests with 10,738 assertions and
  no skips. All 16 final gates and all 14 Clover uploads passed per
  trigger. Localization’s two lock jobs passed separately on both triggers.
- **A3.3 · Quality.** All 32 library quality runs matched the local scans
  by file, line, rule, message and duplicate count. Three libraries are
  clean. Under [D14](decisions.md#d14--block-new-quality-findings-per-package),
  the other 13 report 1,983 findings and the generator reports 62. New
  findings and stale entries fail the check.
- **A3.4 · Compatibility.** Compared each landed revision with its base
  and checked ancestry against the stable tag. PHP edits only adjusted
  blank lines or added coverage annotations. Runtime requirements, locks
  and APIs stayed unchanged. [Duct Tape 3ff1d4f](https://github.com/brightnucleus/duct-tape/commit/3ff1d4fbf59510524f534ce4d9c6d88c1f86d5e7)
  records the new heads in the inventory, triage and 13 affected
  [release proposals](../catalog/releases.json). No tags or releases were created.

## Library results

Counts show tests and assertions **per matrix job** and findings **per
quality run**. Links point to the successful runs at the landed revisions
on `main` for Config and `master` for the other libraries.

| Library | Base | Landed | Tests / assertions | PHPCS | PHPCompatibility | PHPStan | Testing | Quality |
| --- | --- | --- | ---: | ---: | ---: | ---: | --- | --- |
| config | 0710ca0 | d873a89 | 55 / 305 | 67 | 3 | 30 | [push](https://github.com/brightnucleus/config/actions/runs/50686987565) · [manual](https://github.com/brightnucleus/config/actions/runs/50686989670) | [push](https://github.com/brightnucleus/config/actions/runs/50686987683) · [manual](https://github.com/brightnucleus/config/actions/runs/50686994720) |
| contracts | ecf313a | 1a385d1 | 4 / 20 | 0 | 0 | 0 | [push](https://github.com/brightnucleus/contracts/actions/runs/50686741416) · [manual](https://github.com/brightnucleus/contracts/actions/runs/50686743488) | [push](https://github.com/brightnucleus/contracts/actions/runs/50686741467) · [manual](https://github.com/brightnucleus/contracts/actions/runs/50686748808) |
| custom-content | 7499157 | a44cafe | 10 / 32 | 399 | 3 | 4 | [push](https://github.com/brightnucleus/custom-content/actions/runs/50688102837) · [manual](https://github.com/brightnucleus/custom-content/actions/runs/50688105908) | [push](https://github.com/brightnucleus/custom-content/actions/runs/50688102866) · [manual](https://github.com/brightnucleus/custom-content/actions/runs/50688110747) |
| dependencies | 3776b7d | 8be33e0 | 9 / 32 | 0 | 0 | 1 | [push](https://github.com/brightnucleus/dependencies/actions/runs/50687530007) · [manual](https://github.com/brightnucleus/dependencies/actions/runs/50687531789) | [push](https://github.com/brightnucleus/dependencies/actions/runs/50687530010) · [manual](https://github.com/brightnucleus/dependencies/actions/runs/50687675809) |
| exceptions | 8cb6f4a | 3361cb0 | 14 / 119 | 0 | 0 | 0 | [push](https://github.com/brightnucleus/exceptions/actions/runs/50686495099) · [manual](https://github.com/brightnucleus/exceptions/actions/runs/50686518167) | [push](https://github.com/brightnucleus/exceptions/actions/runs/50686495110) · [manual](https://github.com/brightnucleus/exceptions/actions/runs/50686522772) |
| injector | 1d9cacc | 982caf5 | 129 / 232 | 436 | 0 | 43 | [push](https://github.com/brightnucleus/injector/actions/runs/50687911322) · [manual](https://github.com/brightnucleus/injector/actions/runs/50688022132) | [push](https://github.com/brightnucleus/injector/actions/runs/50687911325) · [manual](https://github.com/brightnucleus/injector/actions/runs/50687920570) |
| invoker | 397b9d1 | d110ac5 | 54 / 72 | 23 | 0 | 9 | [push](https://github.com/brightnucleus/invoker/actions/runs/50687690538) · [manual](https://github.com/brightnucleus/invoker/actions/runs/50687694348) | [push](https://github.com/brightnucleus/invoker/actions/runs/50687690541) · [manual](https://github.com/brightnucleus/invoker/actions/runs/50687888877) |
| keys | 255663f | 378f887 | 25 / 73 | 60 | 1 | 2 | [push](https://github.com/brightnucleus/keys/actions/runs/50687696203) · [manual](https://github.com/brightnucleus/keys/actions/runs/50687694068) | [push](https://github.com/brightnucleus/keys/actions/runs/50687696417) · [manual](https://github.com/brightnucleus/keys/actions/runs/50687698702) |
| localization | c36236c | f548ead | 9 / 10 | 204 | 0 | 0 | [push](https://github.com/brightnucleus/localization/actions/runs/50686987299) · [manual](https://github.com/brightnucleus/localization/actions/runs/50686989503) | [push](https://github.com/brightnucleus/localization/actions/runs/50686987289) · [manual](https://github.com/brightnucleus/localization/actions/runs/50686994396) |
| namespace-backtracer | f60d750 | 7af337d | 6 / 11 | 0 | 0 | 0 | [push](https://github.com/brightnucleus/namespace-backtracer/actions/runs/50686746950) · [manual](https://github.com/brightnucleus/namespace-backtracer/actions/runs/50686744504) | [push](https://github.com/brightnucleus/namespace-backtracer/actions/runs/50686747005) · [manual](https://github.com/brightnucleus/namespace-backtracer/actions/runs/50686749379) |
| service-locator | 38ee356 | add7d6a | 7 / 30 | 12 | 0 | 7 | [push](https://github.com/brightnucleus/service-locator/actions/runs/50687915890) · [manual](https://github.com/brightnucleus/service-locator/actions/runs/50687914904) | [push](https://github.com/brightnucleus/service-locator/actions/runs/50687915784) · [manual](https://github.com/brightnucleus/service-locator/actions/runs/50687920538) |
| settings | 31dfee8 | bf32207 | 7 / 18 | 30 | 0 | 10 | [push](https://github.com/brightnucleus/settings/actions/runs/50687916367) · [manual](https://github.com/brightnucleus/settings/actions/runs/50687914315) | [push](https://github.com/brightnucleus/settings/actions/runs/50687916490) · [manual](https://github.com/brightnucleus/settings/actions/runs/50687919998) |
| shortcodes | d222adc | 0706deb | 44 / 87 | 324 | 0 | 17 | [push](https://github.com/brightnucleus/shortcodes/actions/runs/50688101983) · [manual](https://github.com/brightnucleus/shortcodes/actions/runs/50688105936) | [push](https://github.com/brightnucleus/shortcodes/actions/runs/50688101985) · [manual](https://github.com/brightnucleus/shortcodes/actions/runs/50688110908) |
| static-facade | ab5813d | 33ee1af | 15 / 22 | 35 | 0 | 2 | [push](https://github.com/brightnucleus/static-facade/actions/runs/50687696118) · [manual](https://github.com/brightnucleus/static-facade/actions/runs/50687693780) | [push](https://github.com/brightnucleus/static-facade/actions/runs/50687696086) · [manual](https://github.com/brightnucleus/static-facade/actions/runs/50687699539) |
| validation | fd1431a | b58a2bd | 2 / 6 | 4 | 0 | 1 | [push](https://github.com/brightnucleus/validation/actions/runs/50687710427) · [manual](https://github.com/brightnucleus/validation/actions/runs/50687708920) | [push](https://github.com/brightnucleus/validation/actions/runs/50687710532) · [manual](https://github.com/brightnucleus/validation/actions/runs/50687713707) |
| view | 256de1d | 98b3280 | 60 / 127 | 240 | 1 | 15 | [push](https://github.com/brightnucleus/view/actions/runs/50688102391) · [manual](https://github.com/brightnucleus/view/actions/runs/50688105799) | [push](https://github.com/brightnucleus/view/actions/runs/50688102423) · [manual](https://github.com/brightnucleus/view/actions/runs/50688110569) |

**F1 · Matrix.** PHP 8.0.30 through 8.6.1, Composer 2.11.4 and PHPUnit
9.6.33 or 9.6.39. The callers select 112 current jobs, 16 lowest on 8.0
and 14 coverage jobs on 8.3. Local runs used PHP 8.3.37 with Xdebug
3.5.1 and PHP 8.5.13. GitHub used PHP 8.3.38 with Xdebug 3.5.3 and
PHP 8.5.14. Contracts and Validation contain only interfaces. The empty
Clover control failed for both, so keep their tests and omit coverage.
Strict coverage flagged 50 Config tests and 59 View tests as risky
until their helper classes were listed with `@uses`. Strict checks
remain enabled.

**F2 · Temporary constraints.** Published Config v0.5.1 failed to load on
PHP 8.0 in Custom Content, Dependencies, Injector, Service Locator,
Settings, Shortcodes and View. Only their current 8.0 jobs pin Config
v0.5.0. Shortcodes also limits Doctrine Collections to `<3` in all jobs.
View v0.5.1 with Collections 3.1.1 failed on 8.4–8.6. Remove the respective
constraints and rerun after compatible [Config](https://github.com/brightnucleus/duct-tape/issues/16)
and [View](https://github.com/brightnucleus/duct-tape/issues/17) releases.
Keys still emits a Ramsey UUID 3 deprecation on 8.4–8.6. The constrained
jobs cannot establish that fresh, unrestricted consumer installs work.

**F3 · Tracked locks.** Local checks covered Localization, Namespace Backtracer,
Service Locator, Settings and Static Facade on PHP 8.0, 8.5 and 8.6.
Thirteen of 15 passed. On 8.0, Service Locator locks Symfony dependencies
requiring 8.4.1+ and Settings loads Config v0.5.1. Service Locator’s audit
also reports abandoned `container-interop/container-interop` on 8.5 and
8.6 with no vulnerability advisories. Preserve Interop compatibility.

**F4 · Quality.** Replaying the selected profiles on the original revisions
matched all 2,045 [baseline entries](quality.md#review-existing-findings)
byte for byte, including duplicates. The library results matched on local
PHP 8.5.4 and 8.5.13. The downloaded bundle matched the Git archive and
all 13 library launchers using it reproduced the same findings.
[D14](decisions.md#d14--block-new-quality-findings-per-package) keeps them visible,
including the serialization warnings in Config and Keys and the deprecated
`E_USER_ERROR` in View. Keep the legacy reader required by [D7](decisions.md#d7--coordinate-upgrades-for-native-keys-serialization).

## Trigger recovery

GitHub showed Testing as active in Dependencies but did not start a push
run. Two empty verification commits (`6ee60c3`, `8be33e0`)
kept the tree at `8f149f0` unchanged. Explicitly enabling Testing restored
the push trigger. The table uses the verified final runs.

On 20 December GitHub still listed five superseded manual runs as queued
with zero jobs. GitHub returned HTTP 409 on cancellation. Exclude these
from the counts above. Their replacements passed.

- **R1 · Dependencies** [50686989747](https://github.com/brightnucleus/dependencies/actions/runs/50686989747), [50687279928](https://github.com/brightnucleus/dependencies/actions/runs/50687279928), [50687536937](https://github.com/brightnucleus/dependencies/actions/runs/50687536937)
- **R2 · Invoker** [50687699079](https://github.com/brightnucleus/invoker/actions/runs/50687699079)
- **R3 · Injector** [50687914779](https://github.com/brightnucleus/injector/actions/runs/50687914779)

## Generator

[Duct Tape’s workflow](https://github.com/brightnucleus/duct-tape/blob/3ff1d4fbf59510524f534ce4d9c6d88c1f86d5e7/.github/workflows/boilerplate.yml)
checks [Boilerplate 485219d](https://github.com/brightnucleus/boilerplate/commit/485219d0e00b237a32ed1b4e0c3a03400626bd66).
At `3ff1d4f`, the [push](https://github.com/brightnucleus/duct-tape/actions/runs/50688655614) and
[manual run](https://github.com/brightnucleus/duct-tape/actions/runs/50688655383) each passed 20 creation checks
on every PHP minor from 8.1 through 8.6.
The 11 generator files have 59 PHPCS, one PHPCompatibility and two PHPStan
findings. Composer supplies the hooks’ symbols in a disposable copy.
[W5](https://github.com/brightnucleus/duct-tape/issues/10) added a
[refresh caller](../README.md#check-the-package-generator) to Boilerplate.
Setup verifies and removes that caller before writing the library workflows.

## Reproduce

Check the branch and commit in each independent clone. Run the
[shared runner](testing.md#reproduce-locally) with the inputs in the
package’s `.github/workflows/testing.yml`. Use the lowest example for
`BN_MODE=lowest` and set `BN_MODE=coverage` with Xdebug for coverage.
For the current job at the minimum only, append any
`minimum-current-constraints` to `BN_TEST_TOOLS` on separate lines.

| Component | Pinned commit | Used by |
| --- | --- | --- |
| Testing v2 | `0619e55e10e7c547b85cbec0c8e7366996242ea2` | Nine libraries without the Config constraint |
| Testing v2 | `d499873243c9a18e4f7ce91eb5694a033e19e03f` | Seven libraries with the PHP 8.0 Config constraint |
| Test helper | `07004c2e46d0e7a633d82a5c3b582e5399b0dc34` | All 16 libraries |
| Quality v2 | `87fff0aa6dac3be4d91b55ca2d10bfeb5edddeb6` | All 16 libraries |
| Quality bundle | `86e97105dd64274d2dd55209b5e41fe4f205e199` | Three clean libraries |
| Quality bundle | `77a789021eb5f21511aa1325bcc2c39ae8afa6fb` | 13 libraries with baselines |

Run from Duct Tape on PHP 8.5 with Composer 2.11.4.
Use a trusted checkout. The generator rehearsal executes creation hooks.

```sh
BN_MIN_TESTS=14 bin/duct-tape verify exceptions --fresh --with 'phpunit/phpunit:^9.6' \
  -- php "$PWD/../.github/ci/phpunit.php"
bin/duct-tape verify exceptions -- bash tools/quality
bash quality/install.sh
bin/duct-tape verify config -- php "$PWD/quality/check.php"
php tests/boilerplate.php
bash tests/boilerplate-quality.sh
```

The Config command runs the local checker directly. Repeat with
`bash tools/quality` to verify the pinned archive.
