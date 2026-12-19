---
name: bn-inventory
description: Survey the Bright Nucleus GitHub organization, compare package revisions with published tags and identify direct or transitive Composer consumers for a cross-package change.
---

# Inventory Bright Nucleus

Use the [dated audit](https://github.com/brightnucleus/duct-tape/issues/1) as
a comparison point. Refresh evidence from the selected repositories. Report the
date, visibility, missing access and any source revisions that differ.

## Start with the Duct Tape catalog

Run `bin/duct-tape inventory` from the Duct Tape root for the offline list.
Use `bin/duct-tape inventory view` or a Composer name for JSON containing
source facts, direct consumers, transitive runtime paths and support policy.
Read `source.require.php` as the default branch's declaration. A missing
declaration leaves current support unknown. Compare `policy.nextReleasePhp`
for packages with stable tags. The next release requires at least PHP 8.0
and keeps higher minimums. Check the last published version separately.
Use `policy.php` for maintained package testing and keep `proposedTargets`
separate from agreed policy.

For a requested refresh, run `bin/duct-tape inventory --refresh` and review
`git diff -- catalog/repositories.json`. This replaces the local snapshot on
a complete read. Recheck the [PHP support calendar](https://www.php.net/supported-versions.php)
and keep [support choices](../../../catalog/support.json) separate.
For a read-only audit, compare live results in a disposable copy
or use the GitHub API directly. See the [catalog guide](../../../README.md#find-a-package-and-its-consumers).

## Verify the repository list

Use the organization API with pagination. Count infrastructure, templates,
plugins, test consumers and libraries separately. Include archived repositories
in the inventory and mark them explicitly.

```sh
gh api --paginate 'orgs/brightnucleus/repos?type=all&per_page=100' \
  --jq '.[] | [.full_name,.visibility,.archived,.default_branch,.pushed_at] | @tsv'
```

Inspect the default branch at a recorded SHA via the API or a clean disposable
clone. GitHub's push timestamp can reflect another branch. Verify the origin and
branch of existing checkouts and preserve local changes. Keep an empty repository
in the results even if it has no HEAD. Report incomplete reads separately.

## Cross-check local changes

Use `bin/duct-tape status view --consumers` to inspect existing checkouts
offline. The comparison uses cached refs. Add `--root DIR` for another
workspace. Preview missing clones with `bin/duct-tape sync view --consumers --dry-run`.
Run sync only when the task calls for checkout or refresh.

Read each root `composer.json` at that revision. Index by Composer name and map
back to the repository. For a directory of audited clones, this prints internal
edges as consumer, dependency, constraint and scope. Set `BN_ROOT` to that directory.

```sh
jq -r '
  .name as $consumer
  | ("require", "require-dev") as $scope
  | (.[$scope] // {} | to_entries[])
  | select(.key | startswith("brightnucleus/"))
  | [$consumer, .key, .value, $scope] | @tsv
' "${BN_ROOT:?}"/*/composer.json
```

Reconcile the glob with the organization list. Inspect `provide`, `replace`,
optional integrations and WordPress hooks where manifests miss relationships.
Walk reverse edges from the selected package, keeping a visited set. Show direct
consumers first, followed by transitives with the path that makes them relevant.
Keep development dependencies separate when ordering releases.

## Return the evidence

For each project in scope record its SHA, latest applicable tag and distance,
Packagist reference, PHP and extension constraints, test and style tools, and
workflow state. Verify actual test files and recent runs. A manifest entry,
badge or XML filename alone cannot establish that tests ran. Flag untagged
projects and distinguish documentation-only commits from unreleased code.
For selected leads, run `bin/duct-tape release-plan dependencies injector`
with the relevant names to reconcile tags, Packagist and direct commits.
Use `bin/duct-tape triage --refresh` for the upstream backlog.

Report changes since the prior inventory, unresolved constraints and the
smallest useful set of consumer checks. Keep support or retirement decisions
explicitly marked as proposals until confirmed.
