# Bright Nucleus Duct Tape

Start here for changes that span Bright Nucleus packages. Each package keeps its
own Git history, Composer dependencies, tests and releases. The existing
[organization repository](https://github.com/brightnucleus/.github) hosts
reusable GitHub Actions and community defaults.

The [roadmap and package audit](https://github.com/brightnucleus/duct-tape/issues/1)
records the tested revisions, PHP and Composer results, and rollout order.
The workspace installer, shared test environment and benchmarks are planned.
The skills below can already be used with independent checkouts.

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
