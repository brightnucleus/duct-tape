# E3 · View 0.5.2 review

**21 December 2026 · Recommend a patch against v0.5.1.** The
[proposal](../catalog/releases.json) is unpublished. Keep PHP ≥8.0 and
the existing API. Plan [Config 0.5.2](config-release.md) first for PHP 8.0.
Keep both Shortcodes CI constraints until fresh installs pass with the
published fixes.

| Published base | Proposed commit on `master` | Changes |
| --- | --- | --- |
| [v0.5.1 · 3e5746a](https://github.com/brightnucleus/view/tree/3e5746a4c1b1550971be60747eae42ca675eb4b3) | [0.5.2 · 13c0659](https://github.com/brightnucleus/view/tree/13c0659700592ffb7065a72dacc62b6c6d29c383) | [Five direct commits](https://github.com/brightnucleus/view/compare/3e5746a4c1b1550971be60747eae42ca675eb4b3...13c0659700592ffb7065a72dacc62b6c6d29c383) covering the [P3 Doctrine bound](https://github.com/brightnucleus/duct-tape/issues/17), coverage, CI and the template and exception fixes |

GitHub and Packagist agreed on all 19 tags. No PRs, milestones or draft
releases were pending. Keep the [context API](https://github.com/brightnucleus/view/issues/2)
and [render signature](https://github.com/brightnucleus/view/issues/3)
proposals separate. Nested sections, context overrides, returned HTML and
optional echo retain their existing behavior.

## Compatibility

- **F1 · Doctrine.** Collections 3 declares `ArrayCollection::add(): void`.
  PHP rejects View's boolean override at class load. The candidate requires
  `^1.3 || ^2.0` and still returns false for duplicates without reordering
  locations. Runtime-only installs rendered with 1.3.0 and 1.8.0 on PHP 8.0
  and 2.6.0 with Finder 8.2.2 on PHP 8.6. An exact View 0.5.2 requirement
  rejected Doctrine `^3` during resolution. With View `^0.5` and Doctrine
  `^3`, Composer instead selected the broken v0.5.1 combination.
- **F2 · Paths.** Both v0.5.1 and `98b3280` returned an empty string for
  `café.php`. Character counts were used as byte offsets. The two suffix
  checks now use `str_ends_with()`, preserve their distinct dot handling
  and remain case sensitive. On PHP 8.6.1 without mbstring or gettext,
  both ASCII and UTF-8 templates rendered with the proposed Config and View
  archives. Published Config v0.5.1 fails earlier at `mb_strtolower()` in
  that environment.
- **F3 · Exceptions.** Without `_()`, the candidate preserved View exceptions
  at all five message sites. With translators, the tag and candidate matched
  in all four namespaces and with a French GNU gettext catalog using
  reordered placeholders. The new internal helper also honors a namespace
  translator registered after a global translation. A throwing template
  retained its previous exception and code and restored the caller's output
  buffer level.

Across PHP 8.0–8.6, reflection matched all 128 existing public and protected
members in 33 types, including 99 methods, 15 properties and 14 constants.
The [regression tests](https://github.com/brightnucleus/view/tree/13c0659700592ffb7065a72dacc62b6c6d29c383/tests)
bring the suite to 64 tests and 146 assertions. All nine local and
[hosted jobs](https://github.com/brightnucleus/view/actions/runs/50747739590)
passed with zero skips, including lowest dependencies on 8.0 and Xdebug
coverage on 8.3. All nine local suites also passed with `_()` disabled.
Current PHP 8.0 used the Config v0.5.0 pin and Doctrine 1.8.0. Lowest
selected Config v0.5.0 and Doctrine 1.6.8.

[Code quality](https://github.com/brightnucleus/view/actions/runs/50747739988)
and local `composer check` matched 240 PHPCS findings, one PHPCompatibility
finding and 15 PHPStan findings with none new or stale. Platform checks
and audits passed. Strict validation warned about the existing open-ended
Exceptions, Config and Finder constraints.

## Shortcodes and existing locks

Composer 2.11.4 compared the tag against a Git archive of `13c0659` offered
as 0.5.2. Reflection confirmed the loaded View, Doctrine, Config and Finder
paths. Fresh [Shortcodes `0706deb`](https://github.com/brightnucleus/shortcodes/tree/0706deb27ae20a42f12ead32b968164a645e6186)
solves used PHPUnit 9.6.39 without a Doctrine override. Each passing suite
ran 44 tests and 87 assertions.

| PHP | View v0.5.1 | Simulated 0.5.2 |
| --- | --- | --- |
| 8.0 | Config v0.5.1 failed to load | Same failure. Both passed with Config v0.5.0 or simulated 0.5.2 and Doctrine 1.8.0. |
| 8.1–8.3 | Passed with Doctrine 2.6.0 | Passed with 2.6.0 |
| 8.4–8.6 | Doctrine 3.1.1 stopped class loading | Passed with 2.6.0 |

On PHP 8.6 a View-only update succeeded but left v0.5.1 and Doctrine 3.1.1
locked. Requiring exactly 0.5.2 made the conflict explicit. Updating both
packages selected View 0.5.2 and Doctrine 2.6.0 and replaced
`symfony/polyfill-php86` with `symfony/polyfill-php84`. All other package
versions and references matched. The migrated lock matched the fresh solve.

The Shortcodes integration suite passed five tests and nine assertions
with the candidate on WordPress 6.0.19 and 7.2 and with the migrated lock
on 7.2. The tag passed on 6.0.19. On 7.2 the tag failed with Doctrine 3.1.1
and passed with 2.6.0.

## WordPress plugin order

The [shared runner](wordpress.md) passed eight cases with 57 assertions
each on PHP 8.1.34 / WordPress 6.0.19 and PHP 8.6.1 / WordPress 7.2,
with MySQL 8.0.46. Adding experimental Collection passed all eight with
66 assertions each. Both plugins lock Doctrine 2.6.0. Loading Doctrine
early in a disposable Render plugin made the new source assertion fail
only in the two Render-first cases on 7.2.

In 18 additional WordPress 7.2 cases, separate Composer installs used
Shortcodes v0.5.0 in Render and Custom Content v0.2.0 in Content. The
second plugin prepended its autoloader before `init`. Reflected paths
confirmed that it supplied `ArrayCollection`. Each cell lists the
**passing** orders. All six failures stopped at `Locations::add()`.

| Render install | Content 1.8.0 | Content 2.6.0 | Content 3.1.1 |
| --- | --- | --- | --- |
| View v0.5.1, unrestricted → 3.1.1 | Render first | Render first | Neither |
| View v0.5.1, pinned to 2.6.0 | Both | Both | Content first |
| View 0.5.2, unrestricted → 2.6.0 | Both | Both | Content first |

Align or isolate the bundled copies before deployment. Load order is
unreliable. Keep [View #4](https://github.com/brightnucleus/view/issues/4)
open. There was no separate Finder failure.

## Other consumers

All three direct constraints admit 0.5.2. [Admin Page and Chainmail](unfinished-packages.md)
both selected Doctrine 1.8.0 on PHP 8.0, 8.1 and 8.6, using simulated
Config 0.5.2 on 8.0. The direct Admin Page callback rendered ASCII with
both versions and `café.php` only with the candidate. Chainmail's offline
HTML and text still rendered blank with the compound template names.
No mail was sent. Both packages remain experimental. Composer blocked
the indirect Testbed consumer at installer 1.x and PHPUnit 4.8 in both
solves.

## Recheck

From Duct Tape with the reviewed checkouts, use the same compatible
Doctrine version for the published and local controls on PHP 8.1–8.6.

```bash
bin/duct-tape release-plan view
bin/duct-tape triage --refresh view
bin/duct-tape verify view --fresh -- php vendor/bin/phpunit --no-coverage
bin/duct-tape verify shortcodes --fresh --with 'doctrine/collections:^2' \
  --local view=0.5.2 --class 'view=BrightNucleus\View\Location\Locations' \
  -- php vendor/bin/phpunit --no-coverage
tests/wordpress/run.sh --local view=0.5.2 --collection
```

On PHP 8.4–8.6, the unrestricted published control can abort before
`verify` reaches the checkout. Rehearse the joint update and fresh solve
in separate temporary Shortcodes roots. Check that the selected View path
is the temporary archive and that both runs pass with Doctrine 2.x.

```bash
(
    set -euo pipefail
    work=$(mktemp -d)
    trap 'rm -rf "$work"' EXIT
    mkdir "$work"/{view,shortcodes}
    git -C ../view archive 13c0659 | tar -xf - -C "$work/view"
    git -C ../shortcodes archive 0706deb | tar -xf - -C "$work/shortcodes"
    cp -R "$work/shortcodes" "$work/fresh"
    cd "$work/shortcodes"
    c=(composer --no-plugins --no-scripts --no-interaction)
    "${c[@]}" update --with phpunit/phpunit:^9.6 --with brightnucleus/view:0.5.1
    "${c[@]}" show doctrine/collections
    "${c[@]}" config --json repositories.view \
        '{"type":"path","url":"../view","canonical":false,"options":{"versions":{"brightnucleus/view":"0.5.2"}}}'
    cp composer.json ../fresh/
    "${c[@]}" update brightnucleus/view doctrine/collections --with brightnucleus/view:0.5.2
    "${c[@]}" show brightnucleus/view --path
    php vendor/bin/phpunit --no-coverage
    cd ../fresh
    "${c[@]}" update --with phpunit/phpunit:^9.6
    "${c[@]}" show brightnucleus/view --path
    "${c[@]}" show doctrine/collections
    php vendor/bin/phpunit --no-coverage
)
```

Before any [separately approved publication](../README.md#recheck-and-resume),
recheck the base, head, tag, drafts and Packagist. Afterwards repeat the
Shortcodes comparison with `--with brightnucleus/view:0.5.2`, removing
`--local` and the Doctrine constraint. Verify the published source reference,
fresh PHP 8.0 with Config 0.5.2, the joint lock update and both plugin orders
before lifting CI constraints.
