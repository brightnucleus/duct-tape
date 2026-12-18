# Bright Nucleus Duct Tape

Start here for changes that span Bright Nucleus packages. Each package keeps its
own Git history, Composer dependencies, tests and releases. The existing
[organization repository](https://github.com/brightnucleus/.github) hosts
reusable GitHub Actions and community defaults.

The [roadmap and package audit](https://github.com/brightnucleus/duct-tape/issues/1)
records the tested revisions, PHP and Composer results, and rollout order.
Use Duct Tape to inspect packages, prepare checkouts and compare isolated
Composer installs. Shared integration tests and benchmarks are planned.

## Set up a workspace

Start with PHP CLI 8.0 or later and Git 2.29 or later. From the Duct Tape
root, preview the checkout, sync it and inspect the result.

```sh
bin/duct-tape sync view --dependencies --dry-run
bin/duct-tape sync view --dependencies
bin/duct-tape status view --dependencies
```

This selects `view`, `config` and `exceptions`. Each gets an independent Git
checkout beside Duct Tape, for example `../view`. Use `--root ~/bn-packages`
on both `sync` and `status` for another parent directory. Sync creates missing
directories outside tracked source. It runs no Composer installs or scripts.

| Selection | Example |
| --- | --- |
| One or more repositories or Composer names | `bin/duct-tape sync config brightnucleus/view` |
| A [named set](catalog/sets.json) | `bin/duct-tape sync @pilot --dry-run` |
| Direct and transitive consumers | `bin/duct-tape status view --consumers` |
| All other catalog entries, including missing clones | `bin/duct-tape status` |

`@pilot` selects `exceptions`, `config`, `view` and `shortcodes`.
`--dependencies` and `--consumers` follow internal runtime requirements in
the local catalog. With both flags each direction starts from the named
packages. Sync always requires a selection.

### Refresh existing checkouts

Preview and status run offline. Ahead and behind counts use cached
`origin` branches, which may be stale. Sync checks the live default
branch against the catalog and follows its current tip. Use
`bin/duct-tape inventory --refresh` separately to update the catalog.

Existing checkouts must have their own Git root and a matching GitHub
`origin` over HTTPS or SSH. New clones use HTTPS. Sync skips work in
progress, untracked files, detached heads and other branches. On a clean
default branch it fetches that branch and only fast-forwards. Local commits
and divergence leave the checkout in place. Sync never stashes, resets or
changes branches.

Each repository gets a result. Sync and preview exit nonzero on skips or
errors and continue with the other selected repositories. Status treats
missing and skipped checkouts as information. Inspect any affected checkout
with `git status` and `git remote -v`, then retry just that name or choose
a different root.

### Check the environment

```sh
bin/duct-tape doctor @pilot
bin/duct-tape doctor view --github
```

`doctor` checks the PHP CLI, Git, Composer and loaded extensions for the
selection. Missing extensions required by a manifest fail the check. Extensions
listed only in the support catalog prompt review. Composer still needs to
resolve version constraints before testing. With `--github`, an authenticated
GitHub CLI verifies access and repository IDs, or organization access if no
names are given. Checkout needs no GitHub CLI, database or WordPress install.

Run `php tests/workspace.php` to exercise [W2](https://github.com/brightnucleus/duct-tape/issues/7)
against temporary local Git remotes with network transports disabled.

## Compare published and local dependencies

`verify` needs Composer 2.9 or later for advisory blocking. Give it one
consumer and any test command after `--`. Without a command it checks the
install only. Use the same `--root DIR` as `sync` if you keep clones elsewhere.

```sh
bin/duct-tape sync @pilot
bin/duct-tape verify config -- php vendor/bin/phpunit --no-coverage
bin/duct-tape verify view --fresh --with 'doctrine/collections:^2' \
  --local config --class 'config=BrightNucleus\Config\ConfigFactory' \
  -- php vendor/bin/phpunit --no-coverage --filter testCustomConfig tests/ViewBuilderTest.php
bin/duct-tape verify shortcodes --fresh --with 'doctrine/collections:^2' \
  --local view --class 'view=BrightNucleus\Views' \
  -- php vendor/bin/phpunit --no-coverage --filter test_shortcode_instantiation tests/Unit/ShortcodeTest.php
```

The examples use the same temporary Doctrine constraint in both installs
because [Collections 3 currently prevents view from loading](https://github.com/brightnucleus/duct-tape/issues/17).
Omit `--with` to exercise the unconstrained solve. On PHP 8.0.30 the current
`config` checkout also fails to load because the inherited
`ArrayObject::__serialize()` signature conflicts with `ConfigInterface`.

| Option | Effect |
| --- | --- |
| Default | Install published dependencies from a tracked lockfile when present. Otherwise resolve fresh. |
| `--fresh` | Resolve from the consumer manifest without the tracked lock. Repeat `--with package:constraint` to narrow the solve temporarily. |
| `--local config` | Also prepare a second copy, starting from the published lock. Update only the selected dependencies using Composer path repositories. Repeat for multiple packages. |
| `--local config=0.5.2` | Simulate a candidate version for a working change. Consumer constraints still apply. |
| `--class 'config=BrightNucleus\Config\ConfigFactory'` | Use reflection in each install to check which file PHP loads before running tests. |

For a clean dependency at the published commit, Duct Tape maps a matching
Git tag to the locked version. Otherwise Composer infers the version, often
`dev-main` or `dev-master`. If that conflicts with the consumer, select an
explicit simulated version for the experiment. Keep simulations out of
release evidence.

Each run copies tracked and non-ignored untracked consumer files into
temporary directories with separate vendor trees. It excludes existing
vendor files, untracked locks and `auth.json`. Composer setup disables
plugins and scripts. Local packages are symlinked to their working trees.
Run class checks and test commands only with trusted code, since they can
write through those links. A failed install, source check or command returns
nonzero. Temporary installs are removed on success and failure.

Run `php tests/verify.php` for offline Composer fixtures. Run
`php tests/verify.php --pilot` for the [W3](https://github.com/brightnucleus/duct-tape/issues/8)
rehearsal with GitHub and Packagist access, gettext and mbstring. It clones
the four pilot packages into a temporary workspace and introduces controlled
failures in those copies to prove only the local consumers see the changes.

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
