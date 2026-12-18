---
name: bn-triage
description: Reconcile Bright Nucleus issues and pull requests with the current default branch, package releases and related Duct Tape work. Use for backlog review, patch reuse and proposed dispositions.
---

# Triage issues and pull requests

Work read-only for a review. Use the [Duct Tape roadmap](https://github.com/brightnucleus/duct-tape/issues/1)
to find existing decisions and avoid a second ticket for the same work.

## Establish coverage

From Duct Tape use `bin/duct-tape triage shortcodes` to see the reviewed rows
offline. Run `bin/duct-tape triage --refresh` for the whole organization or
add repository names to narrow it. Check `counts` for every upstream repository,
including empty results. Keep Duct Tape planning issues outside those totals.
Retry any names in `errors`. A partial read cannot establish closure.

Follow the [backlog workflow](../../../README.md#review-upstream-work).
Preserve the 36 issues and 8 PRs in `original`. Reconcile each canonical URL
with its numbered Duct Tape work item. Check `later` separately. A changed
timestamp, comment count, default branch or patch SHA calls for another
review. An empty `changed` list still needs a current reproduction before action.

## Check each claim

Read the report, replies, linked changes and current implementation. For a PR,
inspect its actual diff, review threads, base, head, conflicts and checks. Compare
the behavior at the latest published version and default branch. Check direct
commits too. An old open report may already be fixed or only await a release.

Use `bin/duct-tape inventory <name>` to find affected consumers and
[compare isolated installs](../bn-verify/SKILL.md) for a reproduction.
For a conflicting patch, test its idea against current names and contracts.
For an installer, isolate resolution, plugin activation, data acquisition,
parsing and lookup. A passing parser test covers only one of those steps.

| Evidence | Recommend |
| --- | --- |
| Still fails or lacks a required example | Keep with a regression case and the next check. |
| Patch works on current code | Reuse with attribution and state the remaining coverage. |
| Intent is valid but the diff conflicts or only solves part | Refresh the useful portion and name the gap. |
| Another item covers it or a fix shipped | Consolidate under a canonical URL or propose closure with the commit and release. |
| Unsupported premise, obsolete source or optional redesign | Explain what to drop or defer and what would justify revisiting it. |
| Missing service, credentials, fixture or maintainer decision | Mark unverified and identify the specific missing evidence. |

Return the evidence, proposed outcome, owner package and next step per URL.
Retain useful closed examples as regression cases. Before an authorized
tracker change, preview it and re-read the discussion, state and patch.
Stop that action if the scope changed. After an interruption check the
existing item, work link and comments before retrying. Update a matching
record in place and skip completed actions.
