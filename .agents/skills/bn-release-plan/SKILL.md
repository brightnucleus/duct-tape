---
name: bn-release-plan
description: Prepare a read-only release proposal for one or more Bright Nucleus Composer packages, including untagged work, downstream constraints, release order and checks to perform after publication.
---

# Plan independent package releases

Use the [maintenance plan](https://github.com/brightnucleus/duct-tape/issues/9)
and current package metadata. A release proposal does not authorize publishing,
editing milestones, merging PRs or changing the status of a package.

## Establish the proposed contents

For each package, confirm the repository, Composer name, remote default-branch
SHA and latest applicable published tag. Compare the tag's commit with
Packagist's source reference. Check for maintained release lines, untagged
projects and tags missing from the package index. Do not invent a first version.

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

Walk runtime dependencies from providers to consumers. For each proposed
version, check which consumer constraints accept it. For example, `^0.3`
excludes `0.4.0`, while `>=0.3` can accept later incompatible versions.
Identify coordinated constraint changes, minimum PHP changes, extension
requirements and callable or interface changes. Expose cycles for a migration
decision.

Return one row per package with current tag, proposed SHA, version rationale,
included work, compatibility impact, consumer evidence and status. Distinguish
ready, blocked, no release needed and maintainer decision required. Include
the smallest next check for each blocker.

## Handoff for authorized publication

Recheck the SHA, latest tag, required checks and approved scope before each
authorized release. Pause the affected package and its dependents on drift.
After publication, verify the tag and Packagist reference, then install the
published version in a clean consumer without local path overrides. If an
operation times out, reconcile the observed remote state before retrying.
Record completed releases so a resumed run cannot duplicate them.
