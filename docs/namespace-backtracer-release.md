# E3 · Namespace Backtracer 0.2.0 review

**21 December 2026 · No remaining verification blockers.** Propose a
[breaking minor](decisions.md#d3--preserve-compatibility-and-release-deliberately)
for the PHP 8.0 minimum. Keep `^0.1` on older PHP. The library has no
runtime package dependencies. No tag or release was created.

| Published base | Proposed commit on `master` | Changes |
| --- | --- | --- |
| [v0.1.1 · d4bca86](https://github.com/brightnucleus/namespace-backtracer/tree/d4bca86c1d0e5055a5c1ad16cc2f2c6e1819c34a) | [0.2.0 · 185eefb](https://github.com/brightnucleus/namespace-backtracer/tree/185eefb5a6d20a461858cb6fcf823aad3aebf8ca) | [Six direct commits](https://github.com/brightnucleus/namespace-backtracer/compare/d4bca86c1d0e5055a5c1ad16cc2f2c6e1819c34a...185eefb5a6d20a461858cb6fcf823aad3aebf8ca) covering the badge, [P8](https://github.com/brightnucleus/duct-tape/issues/22), formatting, CI and namespace extraction |

GitHub and Packagist agreed on both tags. Neither the catalog nor
Packagist listed a direct consumer. There were no PRs, milestones or
GitHub releases. Keep [issue #1](https://github.com/brightnucleus/namespace-backtracer/issues/1)
as a proposed closure. The [fixtures](https://github.com/brightnucleus/namespace-backtracer/tree/185eefb5a6d20a461858cb6fcf823aad3aebf8ca/tests/fixtures)
follow a real caller through a relay implementing an ignored interface
and an ignored function. Removing either filter exposed the relay or
function on PHP 8.0 and 8.6. The issue remains open.

## Compatibility

- **F1 · Caller names.** The trait and abstract class retain all 12
  public and protected methods, including parameter names, defaults and
  visibility. `getCaller()` still returns the exact class or function
  from the first visible frame. Existing ignore lists compare against
  those original names. PHP itself changes closure names between versions.
- **F2 · Closures.** On PHP 8.4–8.6, a closure inside `App\run()` can
  appear as `{closure:App\run():12}`. The tag returned `{closure:App` as
  its namespace. The candidate returns `App`, including for nested
  closures. When PHP supplies only a file and line, the namespace
  cannot be recovered. The configured global fallback applies.
- **F3 · Paths.** Backslashes in source paths could appear in the
  namespace of a file-scoped closure or anonymous class. The candidate
  excludes the file and line from closure names and the source suffix
  after the NUL in anonymous class names. A named base or interface
  prefix remains visible. Tests used Windows-style frames and a real
  Linux filename containing a backslash. No Windows host was used.

All four [new tests](https://github.com/brightnucleus/namespace-backtracer/blob/185eefb5a6d20a461858cb6fcf823aad3aebf8ca/tests/NamespaceBacktracerTraitTest.php)
failed on `7af337d` on PHP 8.4–8.6. The three supplied-frame tests also
failed on PHP 8.0 and 8.3. The real closure already worked on those two
versions. All four passed on the candidate.

## Verification

All 16 local configurations and nine [hosted test jobs](https://github.com/brightnucleus/namespace-backtracer/actions/runs/50782180237)
passed **10 tests and 18 assertions** each with zero skips. The local
matrix covered locked and fresh installs on PHP 8.0–8.6, lowest on 8.0
and Xdebug on 8.3. Coverage reached 44 of 44 executable statements.
Strict validation, platform checks and `composer check` passed. Local and
[hosted quality checks](https://github.com/brightnucleus/namespace-backtracer/actions/runs/50782180298)
reported zero PHPCS, PHPCompatibility or PHPStan findings.

GitHub marked all five development lock alerts fixed on 19 December.
The [P8 lock update](https://github.com/brightnucleus/namespace-backtracer/commit/f60d7508243da485747be6d87a157a622b6c68f7)
upgraded PHPUnit 4.8.26 to 9.6.39 (one alert) and removed Symfony YAML
3.1.1 (four). None were open or dismissed after the candidate push.
Composer 2.11.4 independently reported seven advisories for the old
lock and none for the new one. Lowest selected PHPUnit 9.6.33.
Keep the PHP 8.0-compatible development lock. A fresh solve on PHP
8.5.4 moved Doctrine Instantiator from 1.5.0 to 2.2.0, which requires
PHP 8.4+.

## Consumer upgrades

Production installs compared the tag against a Git ZIP of `185eefb`
offered as 0.2.0. On each PHP 8.0–8.6 pair, reflection confirmed both
loaded files and the method signatures. All 11 raw caller names matched
within each pair, including closures and anonymous classes. The corrected
README example ran in all 15 installs, including the PHP 7.4 control.

- **M1 · Retain 0.1.x.** A consumer allowing either line selected v0.1.1
  on PHP 7.4.33. Composer rejected `^0.2` there. PHP 7.4 resolved and ran
  the legacy checks. PHP 8.0 installed the unchanged lock because the
  7.4 image lacked ZIP extraction. On PHP 8.0–8.6, `^0.1` retained v0.1.1.
- **M2 · Upgrade.** On PHP 8.0+ allow `^0.2` and update
  `brightnucleus/namespace-backtracer`. All four application upgrades
  passed. The PHP 7.4 lock migrated on 8.0 and 8.6, and the two native
  PHP 8 locks migrated on their respective runtimes.
- **M3 · Static Facade.** A [disposable consumer](../tests/fixtures/facade-caller.php)
  ignored both the probe and the facade. Both v0.1.1 tags passed on 7.4.
  All four combinations of tags and proposals passed on 8.0. On 8.6,
  Backtracer v0.1.1 returned the wrong closure namespace with both Facade
  versions. Backtracer 0.2.0 passed with Facade v0.1.1 and simulated
  [0.2.0](https://github.com/brightnucleus/static-facade/commit/33ee1af3d34003acd6f8e3e0291ed0daca76f20a).
  No coordinated upgrade is needed.

## Recheck

From Duct Tape with the reviewed sibling checkouts, run the following.
Repeat the suite without `--fresh` for the development lock.

```bash
bin/duct-tape release-plan namespace-backtracer static-facade
bin/duct-tape triage --refresh namespace-backtracer
BN_MIN_TESTS=10 bin/duct-tape verify namespace-backtracer --fresh \
  -- php "$PWD/../.github/ci/phpunit.php"
```

Run the facade check directly on PHP 8.4+ so the only caller above the
facade is the application. Confirm Composer reports the local checkout
at `185eefb`. This comparison uses published Static Facade v0.1.1.

```bash
(
    set -eu
    fixture="$PWD/tests/fixtures/facade-caller.php"
    package=$(cd ../namespace-backtracer && pwd)
    temp=$(mktemp -d)
    trap 'rm -rf "$temp"' EXIT
    cd "$temp"
    echo '{}' > composer.json
    composer config repositories.backtracer path "$package"
    composer --no-plugins --no-scripts --no-interaction require \
        brightnucleus/namespace-backtracer:dev-master 'brightnucleus/static-facade:^0.1'
    composer show --path brightnucleus/namespace-backtracer
    php -d error_reporting=-1 "$fixture"
)
```

After a separately authorized release, verify the Packagist source
reference. Repeat without the path repository and require the exact
published 0.2.0 in place of `dev-master`.
