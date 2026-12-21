# Shared PHP and WordPress quality checks

[T2](https://github.com/brightnucleus/duct-tape/issues/12) records the
isolated pilots and the exact package revisions. All 18 maintained
libraries run the checks on source and tests. See the [original A3 rollout](ci-rollout.md),
[Country Codes](country-codes-release.md#verification) and
[MIME Types](mime-types-release.md#verification) for the pinned callers
and per-package findings.

## Run in a package

Use a disposable checkout of trusted code. PHPStan loads the package
autoloader. Match the caller's tool PHP (8.5 by default, 8.6 for generated
libraries) and Composer 2.11.4, with Bash, curl, tar, DOM, mbstring,
SimpleXML, tokenizer, XML, XMLReader and XMLWriter.

```sh
composer --no-plugins --no-scripts --no-interaction install --prefer-dist --no-progress
bash tools/quality
```

A package that has adopted the checks needs no sibling checkouts. Its
[launcher](../quality/package.sh) downloads the pinned Duct Tape archive,
extracts only `quality/` into a temporary directory, validates both locks,
installs tools without scripts or plugins, runs the checks and removes the
temporary directory. The package install supplies the symbols for analysis.
If it lacks a lock, Composer resolves dependencies. Use the same lock in both
copies for an exact comparison.

The runner fails on missing tools, configuration or inputs. It lints every
selected PHP file on the tool PHP, then reports all three sets of findings
even when style fails. Errors and warnings outside a
[reviewed baseline](#review-existing-findings) fail the check. Compare
paths, lines and rule identifiers before deciding which changes to make.

| Check | Policy |
| --- | --- |
| Syntax | Multi-file `php -l` requires PHP 8.3+ for the tools. Keep the [runtime test matrix](testing.md) for actual version support. |
| PHPCS | Standalone libraries use PSR-12 and four spaces. WordPress code uses the full WordPress standard and tabs. Both use LF. |
| PHPCompatibility | Scan from the declared PHP minor through 8.6. The runner recognizes the maintained packages' simple `>=8.x` constraints from 8.0 through 8.6. Review absent or complex constraints individually before adoption. |
| PHPStan | Level 5 at the package minimum, with WordPress 7.2 symbols only for the WordPress profile. Stubs aid discovery. Test actual APIs on the intended core versions separately. |

The [main lock](../quality/composer.lock) pins PHPCS 4.0.4, PHPStan 2.4.0
and PHPCompatibility 10.0.0-alpha3. This prerelease adds PHP 8.6 checks and
requires PHPCS 4. The [WordPress lock](../quality/wordpress/composer.lock)
keeps WPCS 3.4.1 on its supported PHPCS 3.13.6. Neither tool installation
changes a package's Composer constraints or global PHPCS configuration.

## Adopt a profile

**A1** Start in a clean package copy. Choose `BrightNucleus` or
`BrightNucleusWordPress`. Review the pinned launcher and merge the matching
editor settings with existing preferences. The following example assumes new
files. For an update, compare the proposed files before replacing them.

```sh
(
  set -eu
  revision=77a789021eb5f21511aa1325bcc2c39ae8afa6fb
  profile=BrightNucleus
  source="https://raw.githubusercontent.com/brightnucleus/duct-tape/$revision/quality"
  work=$(mktemp -d)
  trap 'rm -rf "$work"' EXIT
  curl -fsSL "$source/package.sh" -o "$work/package.sh"
  curl -fsSL "$source/standards/$profile/.editorconfig" -o "$work/.editorconfig"
  mkdir -p tools
  test ! -e tools/quality
  test ! -e .editorconfig
  sed "s/DUCT_TAPE_SHA/$revision/" "$work/package.sh" > tools/quality
  cp "$work/.editorconfig" .editorconfig
)
```

**A2** List each source and test directory in `phpcs.xml.dist`. Use existing
nonempty directories relative to the package root. The runner passes the same
files to all checks. Keep exceptions narrow and explain them in this file.

[W5](https://github.com/brightnucleus/duct-tape/issues/10) generates
this profile, the matching EditorConfig and the pinned launcher. New
libraries start with zero findings and no baseline.

```xml
<ruleset name="Library">
    <file>config</file>
    <file>src</file>
    <file>tests</file>
    <rule ref="BrightNucleus"/>
</ruleset>
```

The `shortcodes` pilot uses its own 6.0 WordPress target and conventions.
WPCS 3 reads `minimum_wp_version`. It ignores the retired
`minimum_supported_wp_version` key. The PHP 8.0 requirement in
`dependencies` supplies no WordPress minimum. That decision remains open in
[#18](https://github.com/brightnucleus/duct-tape/issues/18).

```xml
<ruleset name="Shortcodes">
    <file>src</file>
    <file>includes</file>
    <file>tests</file>
    <config name="minimum_wp_version" value="6.0"/>
    <rule ref="BrightNucleusWordPress">
        <!-- Keep PSR-4 autoloading and the package's short array convention. -->
        <exclude name="WordPress.Files.FileName"/>
        <exclude name="Universal.Arrays.DisallowShortArraySyntax"/>
    </rule>
    <rule ref="Generic.Arrays.DisallowLongArraySyntax"/>
</ruleset>
```

**A3** Run the package commands above. Migrate direct calls to
`vendor/bin/phpcs` to `bash tools/quality` when switching profiles. Only the
shared runner registers these standards. For W5, keep project creation and
PHPUnit working on an author's lower PHP override. Run quality as a separate
development command on the tool PHP. Generate a fresh library and exercise
both the default and override before publishing a template change.

**A4** Add the read-only caller in `.github/workflows/code-quality.yml`.
Keep the [T1 caller](testing.md#caller) separate.

```yaml
name: Code quality

on:
  pull_request:
  push:
    branches: [main, master]
  workflow_dispatch:

permissions:
  contents: read

jobs:
  quality:
    uses: brightnucleus/.github/.github/workflows/reusable-code-quality-v2.yml@87fff0aa6dac3be4d91b55ca2d10bfeb5edddeb6
```

**A5** Compare a clean fixture and a deliberate violation before rollout.
Review missing symbols and possible behavior defects individually. Compare
any proposed baseline with a scan of the previous revision using the same
tools and profile. Keep formatting-only commits separate from behavior
fixes and contributor patches.

The [W5 revision](https://github.com/brightnucleus/.github/blob/68db2ae74ed4cf364198638f23ee7c8cf5f6073c/.github/workflows/reusable-code-quality-v2.yml)
accepts an optional `php-version` input and defaults to 8.5. Generated
callers pin that revision and pass `'8.6'` so Composer can install a library
whose minimum is 8.6. The earlier workflow above has no such input.
The package manifest still sets the lower bound for analysis.

## Review existing findings

Under [D14](decisions.md#d14--block-new-quality-findings-per-package),
the [A3 bundle](ci-rollout.md#reproduce) accepts
individual PHP files in addition to directories. When a manifest has no
PHP requirement, a single `<config name="analysis_php" value="8.0"/>`
selects a target for analysis only. Remove it once the manifest declares
a minimum. Localization uses this exception. WordPress
6.0 is a tool target where support is unconfirmed, including Dependencies
under [D6](decisions.md#d6--keep-wordpress-support-independent-of-php).

Without a baseline every finding fails the normal check. With a reviewed
`tools/quality-baseline.jsonl`, the checker still prints every diagnostic.
Each line records the tool, relative path, rule, severity, source-line
digest and message. Duplicate entries count separately. A new or stale
entry fails the check. Missing tools, lint errors and incomplete reports
always fail. The earlier T2 pilot bundle has no baseline support.

To review a baseline, install the package dependencies in a disposable
copy. Use the A3 launcher from the package directory.
The snapshot sends diagnostics to stderr and JSON lines to stdout.

```sh
(
  set -eu
  snapshot=$(mktemp)
  trap 'rm -f "$snapshot"' EXIT
  bash tools/quality --snapshot > "$snapshot"
  diff -u tools/quality-baseline.jsonl "$snapshot"
)
```

Inspect changed entries alongside the source diff. Remove resolved
entries and fix new violations. Never refresh the baseline automatically.
Delete the file once the last finding is fixed. The A3 launcher's
`--fix` mode runs the pinned style fixer and modifies the selected files.
Review its changes separately and rerun the normal check.

## Verify and update the shared checks

Run these commands from Duct Tape. The fixture tests work offline after
installation and cover both profiles, missing tools, syntax errors, PHP 8.6
deprecations and the WordPress 6.2 identifier placeholder.

```sh
bash quality/install.sh
php tests/quality.php
actionlint ../.github/.github/workflows/reusable-code-quality-v2.yml
```

For a local change, run `php /path/to/duct-tape/quality/check.php` from
the prepared package instead of downloading a new revision. For a tool
upgrade, update the affected Composer project and review its lock diff.
Repeat the fixtures and package comparisons. Publish the tested bundle and
reusable workflow commits before adopting their full SHAs. Refresh the
launcher, editor settings and caller together where needed. If a revision
changes, verify the new pin. To roll back, restore the previous pins and
package settings together and repeat the same checks.
