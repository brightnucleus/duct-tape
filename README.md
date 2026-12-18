# Bright Nucleus Duct Tape

Start here for changes that span Bright Nucleus packages. Each package keeps its
own Git history, Composer dependencies, tests and releases. The existing
[organization repository](https://github.com/brightnucleus/.github) hosts
reusable GitHub Actions and community defaults.

The [roadmap and package audit](https://github.com/brightnucleus/duct-tape/issues/1)
records the tested revisions, PHP and Composer results, and rollout order.
The inventory works from this checkout alone. The workspace installer,
shared test environment and benchmarks are planned.

## Find a package and its consumers

Use PHP CLI 8.0 or later. These lookups read the local catalog without
installing Composer dependencies or contacting GitHub.

```sh
bin/duct-tape inventory
bin/duct-tape inventory view
bin/duct-tape inventory brightnucleus/config
```

The list shows the declared PHP constraint, highest stable version tag
reachable from the default branch and commits since that tag. The last column
counts files named `*Test.php` under `test/` or `tests/`. Check the suite
before drawing conclusions about coverage.

A single-package lookup returns JSON. `source` includes the revision,
manifest requirements, test entry points and GitHub workflow states.
`consumers` separates runtime from development requirements and gives one
shortest path to each transitive runtime consumer. For example, `view`
reaches `testbed` through `shortcodes`. Optional integrations and WordPress
hooks can connect additional packages outside the Composer graph.

### Refresh the catalog

From the checkout root, use an authenticated GitHub CLI with support for
`gh api --paginate --slurp`. Only the generated [repository snapshot](catalog/repositories.json)
is updated. This command makes no remote changes and runs no package code.

```sh
bin/duct-tape inventory --refresh
git diff -- catalog/repositories.json
```

Review additions, renames and archives. Missing or transferred repositories,
non-public projects and incomplete reads stop replacement of the public
snapshot. Check access and the repository ID before reconciling a removal.
Duct Tape tracks its own identity and branch only, since a commit containing
its own revision would immediately go stale.

Run `php tests/inventory.php` for the offline checks.

### Support policy

The [W1](https://github.com/brightnucleus/duct-tape/issues/6)
[support catalog](catalog/support.json) records planning decisions separately
from the source snapshot. A test target does not establish compatibility.

| Status | Treatment |
| --- | --- |
| Maintained | Keep each package's declared PHP minimum and test through PHP 8.6. Review missing minimums individually. |
| Experimental | Check a real consumer before committing to support or release an unfinished package. |
| Legacy | Assess the PHP 5.2 use case for `config-52`, `php-releases` and `phpfeature` together. |
| Review | Verify the external service or data source and the Composer installation path for `country-codes`, `geolite2-country`, `mime-types` and `jasper-client`. |

For a package lookup, compare `source.require.php` with `policy.php`.
For example, `view` declares `>=8.0` while `localization` has no declared
minimum. Both target PHP 8.6. Infrastructure has no package test targets.

Composer 2 and WordPress 7.2 for WordPress integrations are proposed test
targets. WordPress minimums remain open. Select compatible PHPUnit and coding
standard versions using each project's development requirements.
`checkExtensions` identifies source-level dependencies to verify, including
optional and error paths. Explicit requirements remain in the manifest data.

Recheck the [PHP support calendar](https://www.php.net/supported-versions.php)
on refresh. Raising an existing PHP or WordPress minimum can exclude
consumers. Check their constraints first, plan a breaking release where
required and document the last compatible version and migration path.

## Development workflows

Invoke a skill from this checkout or follow its instructions directly.

| Start with | Use it to | Related work |
| --- | --- | --- |
| [`$bn-inventory`](.agents/skills/bn-inventory/SKILL.md) | Find packages, release gaps and affected consumers. | [W1 · Inventory](https://github.com/brightnucleus/duct-tape/issues/6) |
| [`$bn-triage`](.agents/skills/bn-triage/SKILL.md) | Check an issue or proposed patch against current code and releases. | [W4 · Maintenance](https://github.com/brightnucleus/duct-tape/issues/9) |
| [`$bn-refresh`](.agents/skills/bn-refresh/SKILL.md) | Assess or implement a PHP and Composer upgrade for a package. | [E3 · Packages](https://github.com/brightnucleus/duct-tape/issues/4) and [E4 · Legacy support](https://github.com/brightnucleus/duct-tape/issues/5) |
| [`$bn-verify`](.agents/skills/bn-verify/SKILL.md) | Test a change in isolation and through affected consumers. | [W3 · Local dependencies](https://github.com/brightnucleus/duct-tape/issues/8) and [T3 · WordPress](https://github.com/brightnucleus/duct-tape/issues/13) |
| [`$bn-benchmark`](.agents/skills/bn-benchmark/SKILL.md) | Compare equivalent workloads at two revisions. | [T4 · Benchmarks](https://github.com/brightnucleus/duct-tape/issues/14) |
| [`$bn-release-plan`](.agents/skills/bn-release-plan/SKILL.md) | Order independent releases and identify missing evidence. | [E1 · Workspace](https://github.com/brightnucleus/duct-tape/issues/2) |

For example, to assess a change in `view`, start with its direct consumers.
Use `shortcodes` to compare a published install with the local candidate.
Check the loaded source path and rendered output before comparing performance.
The [shared checks epic](https://github.com/brightnucleus/duct-tape/issues/3)
tracks how to run those same checks in CI.
