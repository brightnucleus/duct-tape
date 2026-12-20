# A3 · Package CI rollout

**20 December 2026 · Staged rollout.** [A3 #30](https://github.com/brightnucleus/duct-tape/issues/30)
covers all 16 maintained libraries and the generator in the
[support catalog](../catalog/support.json). The [Testing](testing.md) and
[quality](quality.md) guides cover installation and rollback. At the start, Exceptions
and Localization ran Testing v2 on their default branches. Eight old Testing
callers were inactive.

## Where to resume

- **A3.1 · Pilot.** [Exceptions #3](https://github.com/brightnucleus/exceptions/pull/3)
  passed all 12 checks, including the [nine test jobs and final gate](https://github.com/brightnucleus/exceptions/actions/runs/50686331241)
  and [quality on 17 files](https://github.com/brightnucleus/exceptions/actions/runs/50686331292).
  The merge at `3361cb0` passed [push](https://github.com/brightnucleus/exceptions/actions/runs/50686495099)
  and [manual](https://github.com/brightnucleus/exceptions/actions/runs/50686518167)
  tests with Clover. Both [push](https://github.com/brightnucleus/exceptions/actions/runs/50686495110)
  and [manual](https://github.com/brightnucleus/exceptions/actions/runs/50686522772) quality checks were clean.
- **A3.2 · Shared pins.** Contracts and Namespace Backtracer also use existing
  pins. Verify the actual download and the minimum-only input on GitHub
  before wider adoption. If a SHA changes, update and retest every affected caller.
- **A3.3 · Other callers.** Compare hosted counts and findings with the
  table. Enable inactive Testing workflows only after the new caller is
  installed under the approved rollout. Verify both triggers for each
  package. Preserve Localization’s separate lock jobs. Pause on differences.
- **A3.4 · Handoff.** Record run URLs and landed heads, refresh the inventory
  and review affected [release proposals](../catalog/releases.json) against
  the new default branches. Keep publication separate under
  [D3](decisions.md#d3--preserve-compatibility-and-release-deliberately).

## Local evidence

All 142 jobs passed with 4,044 test executions, 10,738 assertions and no
skips. Each row gives the tests and assertions **per job** and the findings
**per quality run**. All library branches are `ci/shared-checks` except the
pilot. Config targets `main`. The other libraries target `master`.

| Library | Base | Local | Tests / assertions | PHPCS | PHPCompatibility | PHPStan |
| --- | --- | --- | ---: | ---: | ---: | ---: |
| config | 0710ca0 | d873a89 | 55 / 305 | 67 | 3 | 30 |
| contracts | ecf313a | 1a385d1 | 4 / 20 | 0 | 0 | 0 |
| custom-content | 7499157 | a44cafe | 10 / 32 | 399 | 3 | 4 |
| dependencies | 3776b7d | 8f149f0 | 9 / 32 | 0 | 0 | 1 |
| exceptions | 8cb6f4a | 0d636b3 | 14 / 119 | 0 | 0 | 0 |
| injector | 1d9cacc | 982caf5 | 129 / 232 | 436 | 0 | 43 |
| invoker | 397b9d1 | d110ac5 | 54 / 72 | 23 | 0 | 9 |
| keys | 255663f | 378f887 | 25 / 73 | 60 | 1 | 2 |
| localization | c36236c | f548ead | 9 / 10 | 204 | 0 | 0 |
| namespace-backtracer | f60d750 | 7af337d | 6 / 11 | 0 | 0 | 0 |
| service-locator | 38ee356 | add7d6a | 7 / 30 | 12 | 0 | 7 |
| settings | 31dfee8 | bf32207 | 7 / 18 | 30 | 0 | 10 |
| shortcodes | d222adc | 0706deb | 44 / 87 | 324 | 0 | 17 |
| static-facade | ab5813d | 33ee1af | 15 / 22 | 35 | 0 | 2 |
| validation | fd1431a | b58a2bd | 2 / 6 | 4 | 0 | 1 |
| view | 256de1d | 98b3280 | 60 / 127 | 240 | 1 | 15 |

**F1 · Matrix.** PHP 8.0.30 through 8.6.1, Composer 2.11.4 and PHPUnit
9.6.33 or 9.6.39. The callers select 112 current jobs, 16 lowest on 8.0
and 14 coverage jobs with Xdebug 3.5.1 on 8.3. Contracts and Validation
contain only interfaces. The empty Clover control failed for both, so
keep their tests and omit coverage. Strict coverage flagged 50 Config
tests and 59 View tests as risky until their helper classes were listed
with `@uses`. Strict checks remain enabled.

**F2 · Temporary constraints.** Published Config v0.5.1 failed to load on
PHP 8.0 in Custom Content, Dependencies, Injector, Service Locator,
Settings, Shortcodes and View. Only their current 8.0 jobs pin Config
v0.5.0. Shortcodes also limits Doctrine Collections to `<3` in all jobs.
View v0.5.1 with Collections 3.1.1 failed on 8.4–8.6. Remove the respective
constraints and rerun after compatible [Config](https://github.com/brightnucleus/duct-tape/issues/16)
and [View](https://github.com/brightnucleus/duct-tape/issues/17) releases.
Keys still emits a Ramsey UUID 3 deprecation on 8.4–8.6. No package runtime
requirements, APIs or locks changed.

**F3 · Tracked locks.** Separately tested Localization, Namespace Backtracer,
Service Locator, Settings and Static Facade on PHP 8.0, 8.5 and 8.6.
Thirteen of 15 passed. On 8.0, Service Locator locks Symfony dependencies
requiring 8.4.1+ and Settings loads Config v0.5.1. Service Locator’s audit
also reports abandoned `container-interop/container-interop` on 8.5 and
8.6 with no vulnerability advisories. Preserve Interop compatibility.

**F4 · Quality.** Blank-line edits cleared the three clean packages.
The other 13 have 1,983 findings. The [reviewed baselines](quality.md#review-existing-findings)
matched on PHP 8.5.4 and 8.5.13. Replaying the selected profiles on the original
revisions matched every entry byte for byte, including duplicates.
[D14](decisions.md#d14--block-new-quality-findings-per-package) keeps them visible,
including the serialization warnings in Config and Keys and the deprecated
`E_USER_ERROR` in View. Keep the legacy reader required by [D7](decisions.md#d7--coordinate-upgrades-for-native-keys-serialization).

**F5 · Generator.** Duct Tape `415e975` checks [Boilerplate 485219d](https://github.com/brightnucleus/boilerplate/commit/485219d0e00b237a32ed1b4e0c3a03400626bd66).
All 20 creation checks passed on each PHP minor from 8.1 through 8.6.
The 11 generator files have 59 PHPCS, one PHPCompatibility and two PHPStan
findings. Composer supplies the hooks’ symbols in a disposable copy.
Keep CI files in Duct Tape so they cannot leak into generated libraries.
[W5](https://github.com/brightnucleus/duct-tape/issues/10) owns the templates.

## Reproduce

Check the branch and commit in each independent clone. Run the
[shared runner](testing.md#reproduce-locally) with the inputs in the
package’s `.github/workflows/testing.yml`. Use the lowest example for
`BN_MODE=lowest` and set `BN_MODE=coverage` with Xdebug for coverage.
For the current job at the minimum only, append any
`minimum-current-constraints` to `BN_TEST_TOOLS` on separate lines.

| Component | Published pin | Local candidate |
| --- | --- | --- |
| Testing v2 | `0619e55e10e7c547b85cbec0c8e7366996242ea2` | `d499873243c9a18e4f7ce91eb5694a033e19e03f` for the seven Config pins |
| Test helper | `07004c2e46d0e7a633d82a5c3b582e5399b0dc34` | Unchanged |
| Quality v2 | `87fff0aa6dac3be4d91b55ca2d10bfeb5edddeb6` | Unchanged |
| Quality bundle | `86e97105dd64274d2dd55209b5e41fe4f205e199` | `77a789021eb5f21511aa1325bcc2c39ae8afa6fb` for the 13 library baselines |

Run from the Duct Tape candidate on PHP 8.5 with Composer 2.11.4.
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
