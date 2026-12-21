# Shared PHP tests

[T1](https://github.com/brightnucleus/duct-tape/issues/11) records the pilot
runs, including the deliberate failures. The
[versioned caller target](https://github.com/brightnucleus/.github/blob/0619e55e10e7c547b85cbec0c8e7366996242ea2/.github/workflows/reusable-testing-v2.yml)
lives alongside the old workflow. All 18 maintained libraries use Testing
v2. See the [original A3 rollout](ci-rollout.md), [Country Codes](country-codes-release.md#verification)
and [MIME Types](mime-types-release.md#verification) for the pinned
revisions, verified runs, test counts and known dependency failures.

## Caller

The [Exceptions caller](https://github.com/brightnucleus/exceptions/blob/3361cb009a2d0607a0f51951014a1875a4fbe88b/.github/workflows/testing.yml)
is below.
Keep pull requests read-only. Manual dispatch replaces the daily schedule
that GitHub disabled after inactivity.

```yaml
name: Testing

on:
  pull_request:
  push:
    branches: [main, master]
  workflow_dispatch:

permissions:
  contents: read

jobs:
  test:
    uses: brightnucleus/.github/.github/workflows/reusable-testing-v2.yml@0619e55e10e7c547b85cbec0c8e7366996242ea2
    with:
      minimum-php: '8.0'
      minimum-tests: 14
      coverage-php: '8.3'
      test-tools: |
        phpunit/phpunit:^9.6
```

| Input | Meaning |
| --- | --- |
| `minimum-php` | Required. Run current dependencies on every listed PHP minor from this version through 8.6, plus lowest dependencies at the minimum. The list starts at 8.0. Unknown versions fail planning. |
| `minimum-tests` | Set a positive floor from an observed run. Defaults to 1. Review any reduction. |
| `test-tools` | Optional Composer constraints, one per line. Every matrix job honors them. Localization adds `brain/monkey:^2.8` and expects 9 tests with the P4 fallback case. |
| `configuration` | Optional package-relative PHPUnit XML file. Otherwise supply exactly one of `phpunit.xml` or `phpunit.xml.dist`. A missing or empty selection fails. |
| `extensions` | Additional required PHP extensions, comma separated. The base set includes DOM, mbstring, SimpleXML, tokenizer, XML and XMLWriter. |
| `coverage-php` | Optional additional Xdebug job on a selected minor. Only pushes and manual runs save the verified Clover file as a seven-day GitHub artifact. Fork pull requests need no secrets. |

The [A3 workflow](https://github.com/brightnucleus/.github/blob/d499873243c9a18e4f7ce91eb5694a033e19e03f/.github/workflows/reusable-testing-v2.yml) adds
`minimum-current-constraints` with the same line format as `test-tools`.
Only the current job at `minimum-php` receives those extra constraints.
Lowest, coverage and higher minors keep the original inputs. The published
T1 pin above does not accept this option. Document the failing control and
removal condition in any caller using it.

The [library generator](../README.md#check-the-package-generator) sets
`minimum-php` from the author's choice and `minimum-tests` to 2. The
manifest supplies PHPUnit. Coverage runs at the selected minimum through
PHP 8.5. A library requiring 8.6 gets current and lowest jobs without
coverage because stable Xdebug 3.5 does not support PHP 8.6.

Composer 2.11.4 runs a fresh update with scripts and plugins disabled.
The lowest job prefers the lowest stable versions compatible with the
test tools and advisory policy. Check a tracked lock separately. The original
Localization lock failed on PHP 8.5.4 with Patchwork 2.2.2 even when a fresh
install passed. [P4](https://github.com/brightnucleus/duct-tape/issues/18)
updates the lock to Patchwork 2.2.6. The [Localization caller](https://github.com/brightnucleus/localization/blob/f548ead1d4512f4845913778b8701af92c914fc0/.github/workflows/testing.yml)
tests it on PHP 8.0 and 8.6 separately
from the fresh matrix. PHP 8.0 is the CI baseline and the
[next-release minimum](../README.md#support-policy) for Localization.
The v0.2.0 manifest has no declared PHP minimum.

The [runner](https://github.com/brightnucleus/.github/tree/07004c2e46d0e7a633d82a5c3b582e5399b0dc34/ci)
reports the configuration, paths and PHPUnit results. It requires a fresh
JUnit report, enough test cases, no skips and a successful exit. The
`Required PHP tests` job fails on a failed, skipped or cancelled matrix.

## Reproduce locally

In a new workspace, check out the default branches beside Duct Tape.
The local checks execute code from the shared checkout.

```sh
bin/duct-tape sync .github exceptions localization
```

Run the offline checks with PHP 8+, the base extensions above, Bash and
[actionlint](https://github.com/rhysd/actionlint). The PHP script accepts
`--root DIR` for another checkout parent.

```sh
php tests/workflows.php
actionlint ../.github/.github/workflows/reusable-testing-v2.yml \
  ../exceptions/.github/workflows/testing.yml ../localization/.github/workflows/testing.yml
```

Run the current dependencies in disposable copies with Composer and network
access. For the tracked localization lock, omit `--fresh` and both `--with`
arguments on its command.

```sh
BN_MIN_TESTS=14 bin/duct-tape verify exceptions --fresh --with 'phpunit/phpunit:^9.6' \
  -- php "$PWD/../.github/ci/phpunit.php"
BN_MIN_TESTS=9 bin/duct-tape verify localization --fresh --with 'phpunit/phpunit:^9.6' \
  --with 'brain/monkey:^2.8' -- php "$PWD/../.github/ci/phpunit.php"
```

To reproduce the lowest job, use PHP 8.0 and the shared installation
script in a disposable export. It replaces the lock and vendor tree.
This example runs in a subshell and removes only its own export.

```sh
(
  set -eu
  ci="$PWD/../.github/ci"
  work=$(mktemp -d)
  trap 'rm -rf "$work"' EXIT
  git -C ../exceptions archive HEAD | tar -xf - -C "$work"
  cd "$work"
  export BN_PHP=8.0 BN_MODE=lowest BN_MIN_TESTS=14
  export BN_EXTENSIONS='dom, mbstring, simplexml, tokenizer, xml, xmlwriter'
  export BN_TEST_TOOLS='phpunit/phpunit:^9.6'
  bash "$ci/install.sh"
  php "$ci/phpunit.php"
)
```

## Rollout and rollback

- **A1** Review action releases and resolve each tag to its full commit.
  Publish changes to `.github/ci` before pinning the helper in the reusable
  workflow. Keep both commits reachable. A squash or rebase that changes
  either SHA requires a new pin and another run.
- **A2** Pin one caller to the reviewed workflow commit. Compare the test
  counts with the package baseline, exercise a failure and an empty suite
  on isolated branches, then remove the pilot-only trigger. Run `actionlint`
  and verify the actual matrix and final job on GitHub.
- **A3** On approved rollout, check the installed caller on the default
  branch. Re-enable `testing.yml` in Actions if inactive, dispatch it and
  record the run URL, SHA, job results and test counts in
  [#30](https://github.com/brightnucleus/duct-tape/issues/30). Confirm a
  pull request and the default-branch push before expanding adoption.
- **A4** To roll back, restore the previous proven caller SHA and inputs,
  rerun the same checks and record the result. For a first migration with
  no passing predecessor, pause rollout and fix the pilot. The legacy
  workflow can skip suites and still references Codecov v3.
