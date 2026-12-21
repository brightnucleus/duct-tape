# E4 · Country Codes 0.4.0 review

**21 December 2026 · Maintained, publication blocked.** Under
[D8](decisions.md#d8--use-cldr-names-and-keep-legacy-country-codes-inputs),
maintainers review stable CLDR releases twice a year and before each
package release. Recheck fresh installs and upgrades after
[Config 0.5.2](config-release.md) is published. No tag or release was created.

| Published base | Proposed commit on `master` | Changes |
| --- | --- | --- |
| [v0.3.2 · 2b42908](https://github.com/brightnucleus/country-codes/tree/2b429082ebf94275394357f8e929b14644546fc5) | [0.4.0 · 45458f6](https://github.com/brightnucleus/country-codes/tree/45458f6f7835eb4506041b794f7c9a9123c2d4f2) | [Four direct commits](https://github.com/brightnucleus/country-codes/compare/2b429082ebf94275394357f8e929b14644546fc5...45458f6f7835eb4506041b794f7c9a9123c2d4f2) covering the offline library, data notices, verification and shared CI |

Use a [breaking minor](decisions.md#d3--preserve-compatibility-and-release-deliberately)
for PHP 8.0+, removal of `CountryPlugin` and 49 changed outputs. The
published plugin requires Composer API 1. Both download URLs still
returned HTTP 404. GitHub and Packagist agreed on v0.3.2. Neither the
catalog nor [Packagist](https://packagist.org/packages/brightnucleus/country-codes/dependents)
listed a consumer. The [L1 dispositions](https://github.com/brightnucleus/duct-tape/issues/24#upstream-review)
still apply to seven open issues, four open PRs and closed PR #21.

## Compatibility

- **F1 · Lookup API.** Across PHP 8.0–8.6 all 11 public and protected
  members declared by the five existing lookup and exception types
  matched v0.3.2. Twenty invalid calls per minor produced identical
  exception types, codes and messages. Unknown strings keep their
  fallbacks. Missing files and structurally invalid maps raise
  `CountryDataUnavailable`.
- **F2 · Stored names.** Replaying the v0.3.2 parser on its release-day
  CSV reproduced all 254 rows. The old reader missed `Asia/Pacific Region`
  and `Virgin Islands, U.S.` with default Config delimiters. It also
  rejected all 49 new labels. The candidate accepts all 303 names,
  including the old spellings. Of 249 ISO outputs, 200 are unchanged.
  `A1`, `A2`, `AP`, `EU` and `O1` keep their old labels. Upgrade every
  reader before storing new labels. Prefer codes for persistence.
- **F3 · Data check.** [CLDR JSON 49.0.0](https://github.com/unicode-org/cldr-json/releases/tag/49.0.0)
  remained current. All 249 ISO codes matched Debian `iso-codes` 4.20.1
  and all primary labels matched the pinned English data. Seven offline
  builds reproduced the same [map](https://github.com/brightnucleus/country-codes/blob/aafa7fc4e823149578ebacb5c939f7306939cf6e/data/iso3166.php).
  The GitHub ZIP included both unchanged notices and no raw inputs.
  Keep the Unicode and MaxMind notices with every distributed copy.

The original round-trip test still passed when a disposable map assigned
`Congo` to `CD` instead of `CG`. The [offline test](https://github.com/brightnucleus/country-codes/blob/aafa7fc4e823149578ebacb5c939f7306939cf6e/tests/CountryTest.php)
now checks a digest of both sorted tables. The [independent comparison](../tests/fixtures/country-lookup.php)
derives it from the pinned CSV and CLDR labels. It rejected the reassigned
alias and a misspelled `Türkiye` even with matching forward and reverse
entries. These are build and test checks. Lookups continue to accept
injected Config maps.

## Consumer upgrades

Back up the working 0.3.x installation, lock and map outside `vendor`.
PHP 7.4.33 rejected the proposal and kept the old lock and map. Preserve
that installation on older PHP. The vanished source prevents rebuilding
it with a fresh install.

The rehearsal used Composer 2.11.4 and Git ZIPs offered as 0.4.0 and
Config 0.5.2. A simulated plugin API 1 and disabled plugins seeded only
the old v0.3.2 locks. The actual updates ran with plugins enabled and
no platform override. Composer skipped the incompatible old plugin and
replaced it with a library. No data download or plugin permission was
needed. Each row tested a package-only update and a joint update from
the same starting lock.

| Starting lock → target PHP | Update only Country Codes | Include Config and Exceptions |
| --- | --- | --- |
| 7.4 → 8.0 | Passed with Config v0.4.12 | Passed |
| 7.4 → 8.6 | All lookups passed with two Config v0.4.12 deprecations | Passed |
| 8.0 → 8.0 | Config v0.5.1 failed to load | Passed |
| 8.6 → 8.6 | Passed with Config v0.5.1 | Passed |

All four joint updates used simulated Config 0.5.2 and Exceptions
v0.4.0. The PHP 7.4 locks started with Exceptions v0.3.0. Follow the
[upgrade steps](https://github.com/brightnucleus/country-codes/blob/aafa7fc4e823149578ebacb5c939f7306939cf6e/README.md#upgrading-from-03x)
after publication. To roll back, first translate saved CLDR labels to
old names by code. Restore the package, map and lock together.

## Verification

All nine jobs passed locally, on push and on manual dispatch. Every job
ran **14 tests and 1,695 assertions** with zero skips. Current jobs used
PHP 8.0–8.6 with Config v0.5.0 only on 8.0. The lowest PHP 8.0 job used
Config v0.3.1 and Exceptions v0.3.0. Coverage on PHP 8.3 reached 46 of
55 statements locally and in both uploaded Clover reports.

| Workflow at [45458f6](https://github.com/brightnucleus/country-codes/commit/45458f6f7835eb4506041b794f7c9a9123c2d4f2) | Push | Manual dispatch | Verified result per run |
| --- | --- | --- | --- |
| [Testing](https://github.com/brightnucleus/country-codes/blob/45458f6f7835eb4506041b794f7c9a9123c2d4f2/.github/workflows/testing.yml) | [Passed](https://github.com/brightnucleus/country-codes/actions/runs/50819366403) | [Passed](https://github.com/brightnucleus/country-codes/actions/runs/50819432294) | Plan, nine jobs and required gate passed |
| [Code quality](https://github.com/brightnucleus/country-codes/blob/45458f6f7835eb4506041b794f7c9a9123c2d4f2/.github/workflows/code-quality.yml) | [Passed](https://github.com/brightnucleus/country-codes/actions/runs/50819366355) | [Passed](https://github.com/brightnucleus/country-codes/actions/runs/50819440705) | Eight PHP files, 18 matched findings, none new or stale |

The [CI change](https://github.com/brightnucleus/country-codes/compare/aafa7fc4e823149578ebacb5c939f7306939cf6e...45458f6f7835eb4506041b794f7c9a9123c2d4f2)
preserved the runtime, manifest, data, builder and tests from the
upgrade rehearsal. Both workflows use read-only repository access.

- **F4 · PHP 8.0.** Without the temporary constraint, both the suite
  and a fresh application installed successfully but failed on first
  lookup. Config v0.5.1's interface conflicts with the inherited
  `ArrayObject::__serialize()` signature. Simulated 0.5.2 passed both
  checks on 8.0 and 8.6. Offline ZIP installs on compatible sets passed
  the full comparison and removal. The mirrored consumer installed,
  updated and reinstalled from cache on PHP 8.1, 8.5 and 8.6. Read-only
  lookups passed. On PHP 8.0 and 8.6, 30 missing or damaged input and
  notice cases per runtime left the working map intact. An unwritable
  destination on PHP 8.5 did too.
- **F5 · Older locks.** The extra PHP 8.6 lowest job failed four tests.
  Config v0.3.1 passed on PHP 8.0–8.3 and triggered implicit nullable
  parameter deprecations on 8.4–8.6. Every v0.4.x tag and v0.5.0
  reproduced this on 8.6. With Exceptions v0.4.0, Config v0.5.1 and
  simulated 0.5.2 both passed on 8.6. Update old locks together.
- **F6 · Tooling.** Development now requires PHPUnit `^9.6.33`.
  Lowest and current selected 9.6.33 and 9.6.39. Lint, optimized PSR-4
  autoloading, platform checks and temporary lock audits passed. There
  is no tracked lock. Strict validation warns about the two unbounded
  runtime dependency ranges. The [baseline](https://github.com/brightnucleus/country-codes/blob/45458f6f7835eb4506041b794f7c9a9123c2d4f2/tools/quality-baseline.jsonl)
  matched all 16 PHPCS and two PHPStan `new.static` findings on
  `aafa7fc` and both hosted runs. PHPCompatibility found none. The
  profile checks the library, tests and builder. PHPUnit verifies the
  generated map. Disposable new and stale entries both failed the check.

## Recheck

Run from Duct Tape with clean sibling checkouts on PHP 8.5.

```sh
bin/duct-tape release-plan config country-codes
bin/duct-tape triage --refresh country-codes
BN_MIN_TESTS=14 bin/duct-tape verify country-codes --fresh --local config=0.5.2 \
  --class 'config=BrightNucleus\Config\Config' -- php "$PWD/../.github/ci/phpunit.php"
```

Run the [full data and installation comparison](../README.md#rehearse-country-codes).
For a new CLDR cycle, review upstream terms and [rebuild from pinned
inputs](https://github.com/brightnucleus/country-codes/blob/aafa7fc4e823149578ebacb5c939f7306939cf6e/README.md#data-and-maintenance)
in a disposable copy. Keep the v0.3.2 input fixed. Compare the code
set, all changed labels and every previously accepted name before
updating the digest. Record the review even when the map stays the same.

After separate Config publication, replace `--local config=0.5.2`
with `--with brightnucleus/config:0.5.2` and verify the source reference.
Repeat without constraints on PHP 8.0. Recheck the joint upgrades
before removing the current job's Config pin. Verify the archive with
both notices before proposing publication.
