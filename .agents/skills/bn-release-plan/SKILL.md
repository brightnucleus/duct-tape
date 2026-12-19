---
name: bn-release-plan
description: Prepare a read-only release proposal for one or more Bright Nucleus Composer packages, including untagged work, downstream constraints, release order and checks to perform after publication.
---

# Plan independent package releases

Use the [maintenance plan](https://github.com/brightnucleus/duct-tape/issues/9)
and current package metadata. A release proposal does not authorize publishing,
editing milestones, merging PRs or changing the status of a package.

## Establish the proposed contents

From Duct Tape run the [read-only preview](../../../README.md#plan-independent-releases).

```sh
bin/duct-tape release-plan dependencies injector
bin/duct-tape triage --refresh dependencies injector
```

Replace the example names with the selected packages. Check `errors` and
the status of each package even on exit zero. The [proposals](../../../catalog/releases.json)
hold reviewed version decisions and the base and candidate commits they cover.
Read `changes.direct`, `changes.merged`, `changes.open` and `changes.files`
against those decisions. Review the diff before changing any proposal.

For each package, confirm the repository, Composer name, remote default-branch
SHA and latest applicable published tag. Compare the tag's commit with
Packagist's source reference. Check for maintained release lines, untagged
projects and tags missing from the package index. Do not invent a first version.

For a previously tagged package, compare the live `phpConstraint` and
`nextReleasePhp` with the last release's manifest and documented support.
The [next-release minimum](../../../README.md#support-policy) is PHP 8.0
or the package's higher minimum. Review complex ranges with Composer.
Dropping support requires a new minor before 1.0 or a major thereafter.
Record the last compatible line and verify that older consumers can retain
it. Update the candidate SHA and repeat checks after manifest changes.

In a clone with the relevant history and tags, set `TAG` and `TIP` to the
verified references. Check ancestry before treating this as a release range.

```sh
git merge-base --is-ancestor "${TAG:?}" "${TIP:?}"
git log --oneline "$TAG..$TIP"
git diff --stat "$TAG" "$TIP"
```

Reconcile the diff with merged PRs, direct commits, open regressions, milestones
and release notes. Separate changes that ship to users from badges and routine
tooling. Include changes outside milestones. List unmerged fixes separately
from the contents of the proposed tag.

## Order and qualify the releases

Use the preview's runtime order and inspect optional WordPress links outside
the Composer graph. Check which consumer constraints accept each version.
For example, `^0.3`
excludes `0.4.0`, while `>=0.3` can accept later incompatible versions.
Identify coordinated constraint changes, minimum PHP changes, extension
requirements and callable or interface changes. Expose cycles for a migration
decision. Run the [consumer rehearsals](../../../README.md#rehearse-the-proposals)
and record the exact class paths, versions and limitations. Require the
applicable [shared checks](https://github.com/brightnucleus/duct-tape/issues/3),
including real test counts and WordPress behavior where relevant.

Return one row per package with current tag, proposed SHA, version rationale,
included work, compatibility impact, consumer evidence and status. Distinguish
ready, blocked, no release needed and maintainer decision required. Include
the smallest next check for each blocker.

## Handoff for authorized publication

Follow [recheck and resume](../../../README.md#recheck-and-resume) for each
authorized release. Rerun the preview just before publication. Hold the
affected package and dependent releases on drift. Reuse independent evidence.
On retry check existing drafts, releases, tags and Packagist before acting.
For a published version verify the source SHA and use `verify --fresh` with
an exact `--with vendor/package:version` and no `--local`.
