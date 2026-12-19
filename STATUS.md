# Bright Nucleus project status

Last checked **19 December 2026** · [Roadmap #1](https://github.com/brightnucleus/duct-tape/issues/1) · [Decision log](docs/decisions.md) · [Development workflows](README.md#development-workflows)

**[P8 · Namespace Backtracer and Static Facade](https://github.com/brightnucleus/duct-tape/issues/22)
is pushed.** Next in [E3](https://github.com/brightnucleus/duct-tape/issues/4)
is [P9 · Validation, Keys, Values and Options Store](https://github.com/brightnucleus/duct-tape/issues/23).
No tags or releases were published.

## Pick up P9

**A1** Inspect the independent checkouts before syncing. The current catalog
puts all four on `master` at stable tags. Check live revisions and confirm
the [support categories](catalog/support.json) before making changes.

```sh
git status --short --branch
bin/duct-tape status validation keys values options-store form admin-page
bin/duct-tape sync validation keys values options-store form admin-page --dry-run
bin/duct-tape triage --refresh validation keys values options-store form admin-page
bin/duct-tape release-plan validation keys values options-store
```

**A2** Start with maintained Validation and Keys. Check the concrete validation
contract, UUID versions, invalid inputs and identifiers from older releases.
Compare the existing development tools with runtime-only installs.

**A3** Keep Values and Options Store experimental. Verify old persisted
values, sanitization, escaping and repository behavior before changing
storage. Compare published and local Config and Exceptions. Check Form's
narrow constraints and Admin Page's Doctrine range separately. Record
retention decisions under [L6](https://github.com/brightnucleus/duct-tape/issues/29).

## Planned work

| Work | Next step |
| --- | --- |
| [P9 · #23](https://github.com/brightnucleus/duct-tape/issues/23) | Start with Validation, then Keys and Values, then Options Store. Confirm which experimental consumers to retain before changing persistence behavior. |
| [E1 · #2](https://github.com/brightnucleus/duct-tape/issues/2) / [W5 · #10](https://github.com/brightnucleus/duct-tape/issues/10) | The [generator](https://github.com/brightnucleus/boilerplate/commit/485219d0e00b237a32ed1b4e0c3a03400626bd66) passed creation and simulated discovery. Add the shared quality profile and pinned workflow callers. Confirm live discovery when the first generated project is published. |
| [E2 · #3](https://github.com/brightnucleus/duct-tape/issues/3) | Shared infrastructure is complete. Confirm the next real pilot PR before expanding the testing workflow beyond Exceptions and Localization. |
| [E4 · #5](https://github.com/brightnucleus/duct-tape/issues/5) | Independent backlog. Start with [L1 Country Codes](https://github.com/brightnucleus/duct-tape/issues/24). Assess [L2 GeoLite licensing](https://github.com/brightnucleus/duct-tape/issues/25) and [L3 MIME data](https://github.com/brightnucleus/duct-tape/issues/26) separately. |
| E4 support decisions | Decide whether to retain the [PHP 5.2 family (L4)](https://github.com/brightnucleus/duct-tape/issues/27), [Jasper SOAP (L5)](https://github.com/brightnucleus/duct-tape/issues/28) and [Admin Page, Form and Chainmail (L6)](https://github.com/brightnucleus/duct-tape/issues/29). |

## Release blockers

Review the [pinned proposals and remaining checks](catalog/releases.json)
and [rerun the live preview](README.md#plan-independent-releases). Tags and
releases require explicit approval.

- **B1 · PHP 8.0.** Config v0.5.1 fails to load because of its serialization signature. Recheck affected consumers without temporary pins after the proposed 0.5.2 fix. Refresh the Settings lock then. Recheck the Service Locator lock after its dependencies ship.
- **B2 · WordPress consumers.** View v0.5.1 allows incompatible Doctrine Collections 3. Shortcodes needs the View 0.5.2 and Config fixes. Check both plugin orders because another plugin can load Doctrine first.
- **B3 · Package requirements.** Dependencies needs the Config fix, Invoker 0.3.1 for errors without gettext, and Admin Page and Testbed checks. Testbed still has obsolete installers and PHPUnit. Custom Content needs its PHP requirement and migration notes before 0.3.0.
- **B4 · Service Locator.** Reconcile the GitHub dependency alerts reported at push with the updated lock. Keep Pimple 3 and Interop 1.x behavior. A PSR-11 migration is outside P7.
- **B5 · P8.** GitHub reported five dependency alerts for Namespace Backtracer and six for Static Facade at push. Reconcile them with the updated locks before either 0.2.0 proposal advances. Composer audit reported no advisories for those locks.

## Completed work

The original [18 December 2026 audit](https://github.com/brightnucleus/duct-tape/issues/1)
covered [33 repositories and 31 Composer projects](catalog/repositories.json).
The [triage record](catalog/triage.json)
maps 36 issues and eight PRs to Duct Tape work. Proposed outcomes still
need separate upstream action.

| Milestone | What reached the default branches |
| --- | --- |
| [W1](https://github.com/brightnucleus/duct-tape/issues/6) · [W2](https://github.com/brightnucleus/duct-tape/issues/7) · [W3](https://github.com/brightnucleus/duct-tape/issues/8) · [W4](https://github.com/brightnucleus/duct-tape/issues/9) | Repository inventory, safe selective checkout, environment checks, isolated Composer comparisons, triage and release planning. |
| [T1](https://github.com/brightnucleus/duct-tape/issues/11) · [T2](https://github.com/brightnucleus/duct-tape/issues/12) · [T3](https://github.com/brightnucleus/duct-tape/issues/13) · [T4](https://github.com/brightnucleus/duct-tape/issues/14) | [Shared tests](docs/testing.md), [quality profiles](docs/quality.md), [real WordPress tests](docs/wordpress.md) and [benchmarks](docs/benchmarks.md) with failure controls. |
| [P1 · #15](https://github.com/brightnucleus/duct-tape/issues/15) | Verified Exceptions and Contracts. Restored Invoker exceptions without gettext. |
| [P2 · #16](https://github.com/brightnucleus/duct-tape/issues/16) | Repaired Config on PHP 8.0, tested loading and preserved native serialization. |
| [P3 · #17](https://github.com/brightnucleus/duct-tape/issues/17) | Excluded Doctrine 3 in View and exercised Collection with real WordPress queries. Collection remains experimental. |
| [P4 · #18](https://github.com/brightnucleus/duct-tape/issues/18) | Verified Dependencies, Localization and Custom Content through asset registration, translation fallback and content registration. |
| [P5 · #19](https://github.com/brightnucleus/duct-tape/issues/19) | Fixed Shortcodes factory calls and verified rendering, theme overrides and localized assets in both plugin orders. |
| [P6 · #20](https://github.com/brightnucleus/duct-tape/issues/20) | Added a working Settings example and tested registration, rendering and saves. Pushed [Settings 31dfee8](https://github.com/brightnucleus/settings/commit/31dfee81e468b537dc12477035ef5909069dedd0) and [Duct Tape 005b6a6](https://github.com/brightnucleus/duct-tape/commit/005b6a6d5a59dcf4fdba4a673eb6d62658c24687). |
| [P7 · #21](https://github.com/brightnucleus/duct-tape/issues/21) | Repaired dispatch and resolution in [Injector 1d9cacc](https://github.com/brightnucleus/injector/commit/1d9cacc57253fe6674f7daf78c75d5085d845e8b) and restored provider coverage in [Service Locator 38ee356](https://github.com/brightnucleus/service-locator/commit/38ee3567a343f429c71b8e98c536d5ce1db917c0). All 207 public and protected members matched their tags. Only the two fresh PHP 8.0 installs failed in 38 configurations. Both passed with the Config fix. |
| [P8 · #22](https://github.com/brightnucleus/duct-tape/issues/22) | Tested real nested calls in [Namespace Backtracer f60d750](https://github.com/brightnucleus/namespace-backtracer/commit/f60d7508243da485747be6d87a157a622b6c68f7) and fixed named arguments and missing-method diagnostics in [Static Facade ab5813d](https://github.com/brightnucleus/static-facade/commit/ab5813db34d097e19bbc68134b997ae6de56b27a). All 32 configurations and nine consumer installs passed. All 17 public and protected members matched v0.1.1. Both propose 0.2.0 for PHP 8.0+. |

## Keeping this page current

Replace the opening checkpoint when work moves on. Keep one outcome per
completed milestone and link to the issue for detailed evidence. Record
changed decisions with their rationale in the [decision log](docs/decisions.md).
Use `git log -p -- STATUS.md` for earlier checkpoints.
