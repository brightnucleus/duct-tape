# Bright Nucleus development decisions

[Current work](../STATUS.md) · [Roadmap](https://github.com/brightnucleus/duct-tape/issues/1) · [Support catalog](../catalog/support.json) · [Release proposals](../catalog/releases.json)

When a decision changes, date the change, explain why and identify the
earlier guidance it replaces. Keep candidate versions and test results
with the relevant work item.

## D1 · Keep package development independent

**18 December 2026** · [Workspace epic](https://github.com/brightnucleus/duct-tape/issues/2)

Use Duct Tape for the workspace CLI, skills, shared rules, cross-package
fixtures and benchmarks. Use [brightnucleus/.github](https://github.com/brightnucleus/.github)
for reusable Actions and community defaults. Each package owns its API,
regression tests, workflow callers, Git history and releases.

We borrowed selective clones and local Composer paths from
[wp-cli-dev](https://github.com/wp-cli/wp-cli-dev/tree/284cddc676e69ae0a1ada54bf3b9000c66409843).
Bright Nucleus packages install independently. A shared vendor directory
could hide missing requirements and incompatible versions. Compare isolated
installs and verify the loaded class paths.

## D2 · Separate current PHP support from the next release

**19 December 2026** · [W1 policy](https://github.com/brightnucleus/duct-tape/issues/6) · [Release planning](https://github.com/brightnucleus/duct-tape/issues/9)

The original plan kept every declared minimum and reviewed missing ones
individually. That still describes how we assess existing versions. For
the **next release** of a package with a previous stable tag, require
**PHP 8.0 or higher** and retain any stricter minimum. Review first releases individually.
This gives maintained packages a common test baseline without rewriting
what existing consumers can install.

Test maintained packages from their minimum through PHP 8.6, including
lowest dependencies at the minimum. Recheck the [PHP support calendar](https://www.php.net/supported-versions.php)
on refresh. A missing manifest requirement remains unknown. Compare
`source.require.php` with `policy.nextReleasePhp` in `bin/duct-tape inventory <name>`.

## D3 · Preserve compatibility and release deliberately

**18–19 December 2026** · [Roadmap](https://github.com/brightnucleus/duct-tape/issues/1) · [Release procedure](../README.md#plan-independent-releases)

Compare the last tag's public and protected APIs, accepted inputs, effective
requirements and consumer behavior. Group changes into semantically versioned
releases. Dropping PHP support is breaking. Use a new minor before 1.0 or a
major from 1.0 onward. Keep older releases available and test the migration
path. D2 replaced the earlier patch proposals for Custom Content and Injector
with new minor versions.

Work may land on `main` or `master`. A push, a closed issue or a successful
`--local` simulation does not authorize publication. **Create no tags or
releases without explicit approval.** Verify the exact commit, tag and
Packagist reference before relying on a published dependency.

## D4 · Default new libraries to PHP 8.3

**18 December 2026** · [W5 generator](https://github.com/brightnucleus/duct-tape/issues/10)

Suggest PHP 8.3 and let authors override it. The generator itself requires
PHP 8.1. The generated library's runtime constraint determines its test
tools. Run the shared quality tools separately so their PHP requirements
do not raise the library's minimum.

## D5 · Review maintenance status before scheduling releases

**18 December 2026** · [Support categories](../README.md#support-policy) · [E4](https://github.com/brightnucleus/duct-tape/issues/5)

Treat Config-52, PHP Releases and PHPFeature as one legacy family. Keep
unfinished packages experimental until a real consumer establishes the
need. Review external data sources, licensing and service contracts before
committing to support. The PHP floor alone neither schedules a release
nor retires a package.

## D6 · Keep WordPress support independent of PHP

**18 December 2026** · [Quality pilot](https://github.com/brightnucleus/duct-tape/issues/12) · [P4](https://github.com/brightnucleus/duct-tape/issues/18)

The Dependencies setting of 8.0 came from a PHP update and used a retired
WPCS key. Its WordPress minimum remains **unconfirmed** pending package
review. Shortcodes' 6.0 target belongs to that package. The WordPress
6.0.19 and 7.2 test runs establish evidence for those combinations only.

## D7 · Coordinate upgrades for native Keys serialization

**19 December 2026** · [P9](https://github.com/brightnucleus/duct-tape/issues/23) · [Compatibility policy](#d3--preserve-compatibility-and-release-deliberately)

For the proposed Keys 0.2.0, read legacy PHP `C:` records and write the
modern `O:` format. Keep `Serializable` for old records and delegate the
new methods to the existing payload hooks. Preserve JSON, string casts,
direct payloads and subclass overrides. PHP 8.1 deprecated relying on
`Serializable` alone. Keys v0.1.2 cannot read the new native records,
including keys nested in other serialized data.

Keep `^0.1` until every reader can upgrade. Review transitive updates
through Options Store. Back up persistent data, pause writes, drain old
workers and deploy compatible readers everywhere before resuming writes.
Old records can be read in place. To roll back after new writes, keep a
compatible reader or restore compatible data and reconcile later writes.
Rebuild disposable caches. Reverting code alone is unsafe.
