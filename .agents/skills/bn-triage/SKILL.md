---
name: bn-triage
description: Reconcile Bright Nucleus issues and pull requests with the current default branch, package releases and related Duct Tape work. Use for backlog review, patch reuse and proposed dispositions.
---

# Triage issues and pull requests

Work read-only for a review. Use the [Duct Tape roadmap](https://github.com/brightnucleus/duct-tape/issues/1)
to find existing decisions and avoid a second ticket for the same work.

## Establish coverage

For an organization pass, enumerate every visible repository including those
with zero items. Page through all states. GitHub's issues endpoint also returns
PRs. Split on the `pull_request` field, distinguish merged from closed unmerged,
and deduplicate by canonical URL. Keep Duct Tape planning issues separate from
the upstream counts. Reconcile totals with per-repository results and report any
inaccessible or truncated pages.

## Check each claim

Read the report, replies, linked changes and current implementation. For a PR,
inspect its actual diff, review threads, base, head, conflicts and checks. Compare
the behavior at the latest published version and default branch. Check direct
commits too. An old open report may already be fixed or only await a release.

Reproduce the smallest observable difference in a disposable copy when possible.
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

Return one row per open item with upstream URL, evidence, recommendation,
affected package and next step. Retain useful closed examples as regression
cases. Before any requested tracker change, re-read the item and stop that
action if the state, patch or scope changed. Keep other assessments moving.
