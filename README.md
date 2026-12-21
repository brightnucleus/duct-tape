# Bright Nucleus Duct Tape

**[Resume work](STATUS.md)** to see where we stopped, what is still local,
what to check next and which changes reached GitHub. The
[decision log](docs/decisions.md) explains the compatibility and release policy.

Start here for changes that span Bright Nucleus packages. Each package keeps its
own Git history, Composer dependencies, tests and releases. The existing
[organization repository](https://github.com/brightnucleus/.github) hosts
reusable GitHub Actions and community defaults.

The [roadmap and package audit](https://github.com/brightnucleus/duct-tape/issues/1)
records the tested revisions, PHP and Composer results, and rollout order.
Use Duct Tape to inspect packages, prepare checkouts, compare isolated
Composer installs, [test a WordPress consumer](docs/wordpress.md),
[compare performance](docs/benchmarks.md),
[review upstream work](#review-upstream-work) and
[plan releases](#plan-independent-releases).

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
  --local config=0.5.2 --class 'config=BrightNucleus\Config\ConfigFactory' \
  -- php vendor/bin/phpunit --no-coverage --filter testCustomConfig tests/ViewBuilderTest.php
bin/duct-tape verify shortcodes --fresh --with 'doctrine/collections:^2' \
  --local view=0.5.2 --class 'view=BrightNucleus\Views' \
  -- php vendor/bin/phpunit --no-coverage --filter test_shortcode_instantiation tests/Unit/ShortcodeTest.php
```

These comparisons simulate the proposed patches on PHP 8.1+. Both installs
use Doctrine Collections 2 because [published View v0.5.1 cannot load with 3.x](https://github.com/brightnucleus/duct-tape/issues/17).
Omit `--with` to check a fresh solve against the checkout's own constraints.
On PHP 8.0 use Doctrine 1.8 and account for the [serialization conflict in
published Config v0.5.1](https://github.com/brightnucleus/duct-tape/issues/16).
Config v0.5.0 and the proposed 0.5.2 patch both load there.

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
rehearsal with GitHub and Packagist access, gettext and mbstring. It checks
the current Config and View suites in temporary clones. Each consumer
comparison uses the dependency's v0.5.1 tag and the matching published
version. A controlled failure in the temporary checkout must affect only
the local consumer.

For the [shared PHP testing workflow](docs/testing.md), reproduce the
current and lowest dependency jobs, validate the callers and check how
to update or roll back a pinned revision.

For [shared quality checks](docs/quality.md), choose the standalone PHP
or WordPress profile. Run lint, PHPCS, PHPCompatibility and PHPStan on
the same files locally and in GitHub Actions. The locked tools run on
PHP 8.3+ independently of each package's runtime requirements.

For [real WordPress tests](docs/wordpress.md), run `tests/wordpress/run.sh`
with Docker. Add `--local view` to compare a checkout with the published
release in both plugin load orders. Add `--collection` to exercise a real
database query. The PHP unit checks run independently.

## Compare performance

Run [the benchmarks](docs/benchmarks.md) from Duct Tape with a new output
directory for each comparison. Start with the same locked releases on both
sides to estimate noise. The second command uses Docker.

```sh
php benchmarks/run.php --output benchmarks/results/php
tests/wordpress/run.sh --benchmark benchmarks/results/wordpress
```

Use `--local config` or `--local injector=0.6.0` with the PHP command and
`--local view` with WordPress to compare a checkout against the release.
The injector example simulates the proposed version of its untagged commit.
Review the source paths and correctness checks before interpreting timings.

## Check the package generator

Run the [W5](https://github.com/brightnucleus/duct-tape/issues/10) rehearsal
against a trusted checkout of `brightnucleus/boilerplate`. It needs Git,
Composer 2.9+, Packagist access and PHP with mbstring and XML support.
Use PHP 8.3+ with Bash, curl, tar and GitHub access for the full quality
checks. PHP 8.1 and 8.2 can create and test a compatible override. Both
commands accept `--root DIR`.

```sh
bin/duct-tape sync boilerplate
php tests/boilerplate.php
```

The rehearsal runs Composer project scripts in temporary copies with
plugins disabled. It verifies metadata, autoloading, lint, PHPUnit and
the pinned [Testing](docs/testing.md) and [Code quality](docs/quality.md)
callers. On PHP 8.3+ it runs `composer check` for the default and the 8.1
override, including a deliberate style violation. On PHP 8.6 it also
generates a library requiring 8.6. Invalid input, collisions and reruns
must preserve existing work. A simulated GitHub response feeds the generated
files and workflows into a temporary inventory. The rehearsal leaves GitHub
and the checked-in catalog unchanged.

### Refresh Example Library

Each push to `boilerplate/master` runs [Refresh Example Library](https://github.com/brightnucleus/boilerplate/actions/workflows/refresh-example.yml).
Edit the generator to change [the public example](https://github.com/brightnucleus/example-library).
The [workflow](.github/workflows/refresh-example.yml) runs Composer in a
fresh directory with the original project name and creation date. It uses
the current PHP default. After `composer check` passes, a separate job
applies the patch to `example-library/main`. A changed tree triggers Testing
and Code quality. Identical output creates no commit.

Sync both repositories, then preview the patch with clean, trusted
checkouts on PHP 8.6. `example-patch` writes only to a new output file
and a temporary directory.

```sh
bin/duct-tape sync boilerplate example-library
preview=$(mktemp -d)
bin/example-patch .. "$preview/example.patch"
cat "$preview/example.patch"
```

If the example moved during a run, retry from `master`. If someone edited
the example directly, review the patch artifact and move any wanted edits
into Boilerplate. To resume automation, apply the reviewed patch and record
`Boilerplate: <full generator SHA>` as a commit trailer on the reconciled
example. Run `bin/duct-tape inventory --refresh` when recording the new
revisions in Duct Tape.

The deploy key grants write access only to Example Library. Its private
key lives in Boilerplate's `EXAMPLE_LIBRARY_DEPLOY_KEY` Actions secret.
When changing the patch command, update the Duct Tape checkout pin in the
reusable workflow. Pin the reviewed workflow in Boilerplate and update
`REFRESH_SHA256` there so setup can recognize and remove its own caller.
Run `bash tests/boilerplate-refresh.sh` to rehearse changes and repeat runs.

## Find a package and its consumers

Use PHP CLI 8.0 or later. These lookups read the local catalog without
installing Composer dependencies or contacting GitHub.

```sh
bin/duct-tape inventory
bin/duct-tape inventory view
bin/duct-tape inventory brightnucleus/config
```

The list shows the default branch's PHP constraint, the minimum for a possible
next release, the highest stable tag reachable from that branch and commits
since that tag. The last column counts files named `*Test.php` under
`test/` or `tests/`. Check the suite before drawing conclusions about coverage.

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

For a package with a previous stable tag, require **PHP 8.0 or later** in
the next release. Keep higher minimums. Check the last published manifest,
documentation and dependency constraints before changing support. Treat
dropping older PHP as a breaking change. Use a new minor before 1.0 or a
new major from 1.0 onward. Leave published versions intact and document
the last compatible line. For example, Settings 0.2.0 would require PHP 8.0.
Sites on older PHP can stay on `^0.1`.

The floor applies if a package ships again. It leaves maintenance decisions
and first releases open. Boilerplate itself requires PHP 8.1. New libraries
still default to PHP 8.3 with an author override.

| Status | Treatment |
| --- | --- |
| Maintained | Test from the package minimum through PHP 8.6, including the lowest supported dependencies at the minimum. For [Country Codes](docs/country-codes-release.md), review stable CLDR twice a year and before each release. For [MIME Types](docs/mime-types-release.md), review stable Apache releases before each package release and when a mapping change is reported. |
| Experimental | Check a real consumer before committing to support or release. [D13](docs/decisions.md#d13--keep-admin-page-form-and-chainmail-experimental) keeps Admin Page, Form and Chainmail experimental. See the [caller requirements and repair plans](docs/unfinished-packages.md). |
| Legacy | [D11](docs/decisions.md#d11--php-52-family) freezes [`config-52`, `php-releases` and `phpfeature`](docs/php-52.md). [D12](docs/decisions.md#d12--freeze-jasper-client) freezes [`jasper-client`](docs/jasper-client.md) at v0.1.3. See `policy.frozenTag` for each package. No further releases are planned. |
| Review | For `geolite2-country`, [D9](docs/decisions.md#d9--separate-geolite-updates-from-composer) recommends retiring the plugin. Its published status is unchanged. |

Compare `source.require.php` with `policy.nextReleasePhp`. The latter
identifies whether to `declare`, `raise` or `keep` the minimum. For example,
`localization` has no declared minimum and `view` already declares `>=8.0`.
Both target 8.0 for their next release. Review complex constraints with
Composer before choosing a minimum. Untagged projects, archived repositories
and infrastructure have no next-release target. `policy.php` describes
current support and testing for maintained packages.

Composer 2 and WordPress 7.2 for WordPress integrations are proposed test
targets. WordPress minimums remain open. Select compatible PHPUnit and coding
standard versions using each project's development requirements.
`checkExtensions` identifies source-level dependencies to verify, including
optional and error paths. Explicit requirements remain in the manifest data.

Recheck the [PHP support calendar](https://www.php.net/supported-versions.php)
on refresh. Assess WordPress minimums and migration paths separately.

## Review upstream work

```sh
bin/duct-tape triage shortcodes
bin/duct-tape triage --refresh
bin/duct-tape triage --refresh country-codes
```

The first command reads the [reviewed backlog](catalog/triage.json) offline.
The other two read GitHub with the same authenticated CLI as inventory.
Both maintenance commands print JSON. Neither edits the catalog, issues,
PRs, tags or releases.

The 18 December 2026 audit covers 36 issues and 8 PRs. Each `original` entry
has one canonical URL. Its repository owns the item and `work` is the Duct
Tape issue number. The proposed outcome, evidence and next check stay beside
the reviewed revision. A refresh counts all states for each upstream repository,
including empty results. Duct Tape planning issues are excluded.

Compare `current` with the reviewed fields. `changed` flags a different head,
state, discussion timestamp, comment count or PR revision. `later` includes
new arrivals, even if already closed, and older items reopened since the audit.
Review them there without changing the original cohort. Before acting, read
the full conversation, inspect the current diff and reproduce the claim.
Advance a repository's `reviewedHeads` entry only after checking all its rows.
On an interrupted tracker update, look up the canonical URL and the existing
work item, including closed issues and comments, before retrying.

## Plan independent releases

```sh
bin/duct-tape release-plan dependencies injector
bin/duct-tape release-plan exceptions chainmail testbed
```

This live preview needs GitHub CLI access and PHP HTTPS streams for Packagist.
It rebuilds the runtime order from current manifests and shows consumer
constraints, changes since the highest reachable stable tag and open PRs.
Review the actual API diff and consumer behavior before recording a version
in [the proposals](catalog/releases.json). Each proposal pins its base tag,
base commit and candidate commit. The planner never assigns a first version.
Compare the live `phpConstraint` with `nextReleasePhp`. A proposal stays
blocked if the manifest omits the floor, sets a lower one or needs review.
Confirm the version against the previous release even when the current
branch already declares the new minimum.

| Result | Next check |
| --- | --- |
| `untagged`, `unlisted`, `needs review` | Decide whether to distribute the project, what should ship and whether any user-facing change needs a release. |
| `blocked`, `proposed` | Review the remaining checks, migration impact and version with the maintainer. A simulation proves only the tested combination. |
| `stale`, `conflict` | Reconcile the candidate, tags and package index. Reassess the affected proposal and hold dependent releases. |
| `tagged`, `published` | A tag exists. Wait for the matching index entry or verify the published install. Never recreate the tag. |

Both reports return nonzero for incomplete reads. Inspect `errors`, keep
independent results and rerun just the affected names. A failed organization
read needs a complete retry. A successful preview can still report blockers.

### Rehearse the proposals

The proposed `dependencies` 0.4.0 raises runtime requirements. Check
Shortcodes against the published and local packages at the reported SHAs.

```sh
bin/duct-tape sync dependencies shortcodes
bin/duct-tape verify shortcodes --fresh --with 'doctrine/collections:^2' \
  --local dependencies=0.4.0 --class 'dependencies=BrightNucleus\Dependency\DependencyManager' \
  -- php "$PWD/tests/fixtures/shortcodes.php"
```

This check uses stub WordPress functions. The [T3 consumer](docs/wordpress.md)
compares the same packages in real WordPress.

Use the [Injector review](docs/injector-release.md)
and the [Service Locator review](docs/service-locator-release.md)
to rehearse the [P7](https://github.com/brightnucleus/duct-tape/issues/21)
proposals for 0.6.0 and 0.4.0 respectively. Both declare PHP 8.0 or later.
On PHP 8.5, run the comparison with and without `--fresh` to check both
the current solve and the development lock. Verify the revisions after sync.

```sh
bin/duct-tape sync injector service-locator
bin/duct-tape verify service-locator --fresh --local injector=0.6.0 \
  --class 'injector=BrightNucleus\Injector\Injector' \
  -- php -d error_reporting=-1 "$PWD/tests/fixtures/service-locator.php"
```

Check the loaded Injector paths and diagnostics even on exit zero. The
[provider fixture](tests/fixtures/service-locator.php) registers a shared
alias, checks lazy construction and reuse, and distinguishes missing
services from failed injections. It reports the Pimple and container
interface versions. Injector v0.5.0 emits PHP deprecations. On PHP 8.0,
record the [Config v0.5.1 failure](https://github.com/brightnucleus/duct-tape/issues/16)
and repeat the fresh comparison with `--with brightnucleus/config:0.5.0`.
Recheck without the pin once the Config fix ships. Repeat with
[`tests/fixtures/injector-proxy.php`](tests/fixtures/injector-proxy.php)
to verify lazy initialization and generated `mixed` signatures with the
consumer's locked dependencies.

For [P8](https://github.com/brightnucleus/duct-tape/issues/22), run the
[Namespace Backtracer checks](docs/namespace-backtracer-release.md#recheck)
and [Static Facade upgrade](docs/static-facade-release.md#recheck).
The [consumer fixture](tests/fixtures/facade-caller.php) traces a closure
through both facade versions with zero, four and five arguments. Install
both libraries in a disposable application. Neither package requires the other.

For [P9](https://github.com/brightnucleus/duct-tape/issues/23), start with
the [Validation checks](docs/validation-release.md#recheck). Hold Keys
and Values fixed while the [consumer fixture](tests/fixtures/validation.php)
checks both exception interfaces. Run the [Keys checks](docs/keys-release.md#recheck)
with only Keys changing. The [serialization fixture](tests/fixtures/keys-serialization.php)
checks shared references when reading and rewriting v0.1.2 data.
Run the [Values checks](docs/values-release.md#recheck) with Keys locked.
The [string fixture](tests/fixtures/values.php) compares output before
and after storage and exercises Form's two text controls when installed.
Run the [Options Store checks](docs/options-store-release.md#recheck)
with Keys v0.1.2 before simulating the full set in Admin Page's
dependency graph on PHP 8.5.
Use the existing checkouts of the six dependencies below. The Exceptions
version simulates the current checkout against its published API.

```sh
bin/duct-tape verify admin-page --fresh \
  --local validation=0.2.0 --local keys=0.2.0 --local values=0.3.0 \
  --local options-store=0.2.0 --local config=0.5.2 --local exceptions=0.4.0 \
  --class 'validation=BrightNucleus\Validation\Validatable' \
  --class 'keys=BrightNucleus\Keys\Key' --class 'values=BrightNucleus\Values\Value\StringValue' \
  --class 'options-store=BrightNucleus\OptionsStore\ConfigurableOptionsStore' \
  --class 'config=BrightNucleus\Config\Config' \
  --class 'exceptions=BrightNucleus\Exception\ExceptionInterface' \
  -- php -d error_reporting=-1 "$PWD/tests/fixtures/options-store.php"
```

The [storage fixture](tests/fixtures/options-store.php) uses in-memory
WordPress stubs. With two live stores, v0.1.12 writes through the wrong
prefix. It also rejects its own stored `"42"` after reopening the store.
The candidate must keep both writes in the first store, read the old Key,
escape the label and restore integer `42` without changing the saved string.
Check both messages and the six class paths in each install. See
[D7](docs/decisions.md#d7--coordinate-upgrades-for-native-keys-serialization)
before updating Keys on a shared store. Check [real WordPress and plugin
order](docs/options-store-release.md#wordpress-and-plugin-order) separately.

### Rehearse Country Codes

Use the [Country Codes 0.4.0 review](docs/country-codes-release.md)
and the Config candidate on PHP 8.5 with Composer 2. Published
Country Codes v0.3.2 still requires Composer 1. The [lookup fixture](tests/fixtures/country-lookup.php)
checks the actual map and injected maps with both Config delimiters.
Supply the historical CSV to verify every old name and see all changed
outputs. Add the English CLDR file to verify each primary label and
reconstruct the test digest. Keep both inputs outside the package.
The [builder](https://github.com/brightnucleus/country-codes/blob/462fd690715284709dfb6f0cef6888a05181babb/tools/build.php)
reads two CLDR files and the pinned MaxMind CSV. The archive must include
both the Unicode notice and [MaxMind’s MIT notice](https://github.com/brightnucleus/country-codes/blob/462fd690715284709dfb6f0cef6888a05181babb/data/LICENSE.MaxMind).

```sh
inputs=$(mktemp -d)
curl -fsS 'https://raw.githubusercontent.com/maxmind/dev-site/5dcc831d9c104701c58a33efd6c2d4661ba43bd8/static/csv-files/codes/iso3166.csv' -o "$inputs/iso3166.csv"
curl -fsS 'https://raw.githubusercontent.com/unicode-org/cldr-json/a4b67247b446fd51b475991017a2481911210c60/cldr-json/cldr-localenames-full/main/en/territories.json' -o "$inputs/territories.json"
bin/duct-tape verify country-codes --fresh --local config=0.5.2 \
  --class 'config=BrightNucleus\Config\Config' \
  -- php -d error_reporting=-1 "$PWD/tests/fixtures/country-lookup.php" \
  "$inputs/iso3166.csv" "$inputs/territories.json"
sh ../country-codes/tests/consumer.sh
```

Both runs must accept all 254 historical names and match all 249 CLDR
labels. Expect 200 unchanged ISO labels, 49 renamed outputs and five
retained extra codes. Compare the digest with the [offline test](https://github.com/brightnucleus/country-codes/blob/aafa7fc4e823149578ebacb5c939f7306939cf6e/tests/CountryTest.php).
The consumer installs and updates a mirrored 0.4.0 simulation with Composer
plugins enabled, then reinstalls offline from cache. Check the [D8 data
terms](docs/decisions.md#d8--use-cldr-names-and-keep-legacy-country-codes-inputs)
before distributing any artifact.

### Rehearse GeoLite2 Country

The [L2 migration guide](docs/geolite2-country.md) compares updater choices
and shows how to replace `Database::getLocation()` with an external path.
The [offline rehearsal](docs/geolite2-country.md#rehearse-the-migration)
uses the official updater and PHP reader with synthetic archives. Keep
licensed data and account credentials outside Composer and the checkout.

### Rehearse MIME Types

Use the [MIME Types 0.3.0 review](docs/mime-types-release.md) with
PHP 8.0+ and Composer 2. Published v0.2.0 requires Composer 1.
The [lookup fixture](tests/fixtures/mime-lookup.php) reads two local
Apache snapshots independently of the package generator. Keep the
downloads outside the checkout.

```sh
bin/duct-tape verify mime-types -- php vendor/bin/phpunit --no-coverage
bin/duct-tape verify mime-types --fresh -- php vendor/bin/phpunit --no-coverage
sh ../mime-types/tests/consumer.sh
inputs=$(mktemp -d)
curl -fsS 'https://raw.githubusercontent.com/apache/httpd/6950b4ada7a8d2438582f536d8b83adf290b8b62/docs/conf/mime.types' -o "$inputs/legacy.types"
curl -fsS 'https://raw.githubusercontent.com/apache/httpd/bb4b9b7cce0e544989b97bb497025cfeecedd2a2/docs/conf/mime.types' -o "$inputs/mime.types"
bin/duct-tape verify mime-types --fresh -- php -d error_reporting=-1 \
  "$PWD/tests/fixtures/mime-lookup.php" "$inputs/legacy.types" "$inputs/mime.types"
```

Expect 15 tests, including all 1,000 pairs in both directions. The offline
consumer installs two simulated versions in succession, reinstalls from the
lock and tests read-only lookups. A rejected build must report failure and
preserve the map. Expect 15 added extensions and changed results for
`js`, `mts` and `audio/ogg`. Both former type keys return the fallback.
Compare an older site's saved map before upgrading. See [D10](docs/decisions.md#d10--bundle-a-versioned-apache-mime-map)
for the source and compatibility policy.

### Recheck and resume

Before each separately authorized publication, rerun `release-plan` for the
package. Compare the exact SHA, base tag and commit, proposed version,
included work, required checks and any existing GitHub release or draft with
the approved scope. After a timeout, check those records again before taking
another action. Record completed steps by package, version and SHA.

After publication, match the tag commit to Packagist's source reference.
Run a fresh consumer with the exact version, no local overrides and a class
check. For example, to rehearse with the existing `dependencies` release, use
the command below. Replace `0.3.5` with the confirmed version when it ships.

```sh
bin/duct-tape verify shortcodes --fresh --with 'brightnucleus/dependencies:0.3.5' \
  --with 'doctrine/collections:^2' --class 'dependencies=BrightNucleus\Dependency\DependencyManager' \
  -- php "$PWD/tests/fixtures/shortcodes.php"
```

Check the locked reference, loaded path and actual result before advancing
consumers. Repeat without temporary compatibility constraints when resolved.
Run `php tests/maintenance.php` for the offline W4 checks.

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
