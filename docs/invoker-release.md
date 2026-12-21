# E3 · Invoker 0.3.1 review

**21 December 2026 · Recommend a patch against v0.3.0.** The
[proposal](../catalog/releases.json) is unpublished. Invalid calls now
throw the documented exceptions even when no translator is available.
PHP ≥8.0 and Exceptions ≥0.4 stay unchanged. No coordinated release of
Exceptions or Contracts is needed.

| Published base | Proposed commit on `master` | Changes |
| --- | --- | --- |
| [v0.3.0 · c20a8b9](https://github.com/brightnucleus/invoker/tree/c20a8b9d544fcaad78a398d0a2754891595074cc) | [0.3.1 · 371444b](https://github.com/brightnucleus/invoker/tree/371444b366d0ee130d0290663283e1315ba4aa9f) | [Four direct commits](https://github.com/brightnucleus/invoker/compare/c20a8b9d544fcaad78a398d0a2754891595074cc...371444b366d0ee130d0290663283e1315ba4aa9f) covering the [P1 fallback](https://github.com/brightnucleus/duct-tape/issues/15), two CI updates and the translator fix |

GitHub and Packagist agree on the base. There are no open issues, PRs,
milestones or draft releases. The parameter lookup from
[Invoker #1](https://github.com/brightnucleus/invoker/issues/1) remains intact.

## Compatibility

- **F1 · Late translator.** In `d110ac5`, PHP cached the global `_()` at
  the shared call site. After a function error, a newly loaded
  `BrightNucleus\Invoker\_()` was ignored on a method error. The
  [regression test](https://github.com/brightnucleus/invoker/blob/371444b366d0ee130d0290663283e1315ba4aa9f/tests/Fixtures/translation.php)
  passed on the tag, failed on `d110ac5` and passed after the fix. The
  internal helper now checks the application function first, then the
  global function, then returns the English template.
- **F2 · Dispatch.** On PHP 8.0–8.6 all four existing public and protected
  methods matched, including names, visibility, parameters and defaults.
  Functions, methods and constructors still match by name, ignore numeric
  and unknown keys, and distinguish an omitted value from explicit null.
  A thrown `TypeError` still propagates.
- **F3 · Errors.** Production-only installs with authoritative class maps
  exercised 12 failures across all six message sites on each PHP minor.
  With gettext or an application translator the exception classes and
  messages matched. Without gettext, v0.3.0 failed at `_()` in all 12
  cases. The candidate matched the English control, including
  `RuntimeException` for invalid reflection parameters and
  `InvalidArgumentException` for invocation failures. A French GNU gettext
  catalog with reordered placeholders matched at all six sites on PHP 8.5.4.
- **F4 · Mixed installs.** In 16 checks on 8.0 and 8.6 with two Composer
  autoloaders, an already loaded trait kept its original behavior. A later
  autoloader could supply a different trait. In standalone applications
  without `_()`, update every copy used by the process and restart long-lived
  workers. Use Composer autoloading for the new internal `Message` class.

## Verification

All nine local and [hosted jobs](https://github.com/brightnucleus/invoker/actions/runs/50732499190)
passed 55 tests and 75 assertions each with no skipped tests. The matrix
covered PHP 8.0–8.6, lowest dependencies on 8.0 and Xdebug coverage on 8.3.
The suite also passed with the PHP alias disabled in all nine local installs
and with the extension removed on PHP 8.5.4. The original 43 tests on the
tag had nine failures with the alias disabled.

[Code quality](https://github.com/brightnucleus/invoker/actions/runs/50732499152)
and local `composer check` matched 23 PHPCS and nine PHPStan findings with
none new or stale. Platform checks and audits passed. Strict Composer
validation warns about the open-ended Exceptions constraint on both versions.

### Consumers

All four direct constraints admit 0.3.1. Composer 2.11.4 compared the
published tag against a Git archive of `371444b` offered as 0.3.1. All 15
installable consumer pairs matched on every other dependency version and
reference. Reflection verified the selected source under
`vendor/brightnucleus/invoker/src`. These are simulations.

| Consumer | Passing tests / assertions | Without `_()` on PHP 8.0.30 and 8.6.1 |
| --- | ---: | --- |
| Dependencies `8be33e0` | 9 / 32 | Six missing-handle tests failed on v0.3.0. The candidate passed the suite and [script check](../tests/fixtures/dependencies.php). |
| Shortcodes `0706deb` | 44 / 87 | The suite passed with both versions. Only the candidate preserved the [registration exception chain](../tests/fixtures/shortcode-registration.php). |
| Settings `bf32207` | 7 / 18 | Both registered the callback. Only the candidate wrapped a rejected menu registration. |
| Admin Page `d044cba` | Focused check | Only the candidate wrapped a rejected menu registration. Both still lost the callback with the modern signature and emitted four implicit-nullability deprecations on 8.6. See [L6](unfinished-packages.md). |

With gettext, both versions passed the focused error checks. On PHP 8.0,
[Config v0.5.1](config-release.md) prevented all four fresh consumers from
loading Config. The table uses v0.5.0 there. An Invoker-only update to the
Settings lock left the same failure on 8.0 and passed on 8.6. On 8.6
Shortcodes passed with Doctrine Collections 2.6.0 after View v0.5.1 failed
with 3.1.1. Composer blocked Testbed's installer 1.x and PHPUnit 4.8 in
both solves. Form still omits Invoker. Keep the existing CI constraints.

### WordPress

The [WordPress comparison](wordpress.md#compare-a-local-package) passed
eight cases with 62 assertions each on PHP 8.1.34 / WordPress 6.0.19 and
PHP 8.6.1 / WordPress 7.2.0 with MySQL 8.0.46 and Doctrine 2.6.0. Disabling
PHP's alias exposed WordPress's own `_()` in `wp-includes/compat.php`.
Both versions preserved the script and shortcode exceptions in both plugin
orders. Only the render plugin ships Invoker. A deliberately broken message
failed both local orders on 7.2 and left both controls passing. Enabling
Collection passed eight cases with 71 assertions each.

## Recheck

Run on PHP 8.1–8.6 from Duct Tape with the reviewed checkouts. With the
alias disabled, both `verify` commands should report `published exit 255`
at the missing `_()` and `local exit 0`. Repeat without `-d disable_functions=_`
on a host with gettext and expect both sides to pass.

```bash
bin/duct-tape release-plan invoker
bin/duct-tape triage --refresh invoker
args=(--fresh --local invoker=0.3.1 --class 'invoker=BrightNucleus\Invoker\Helper')
bin/duct-tape verify dependencies "${args[@]}" \
  -- php -d disable_functions=_ "$PWD/tests/fixtures/dependencies.php"
bin/duct-tape verify shortcodes "${args[@]}" --with 'doctrine/collections:^2' \
  -- php -d disable_functions=_ "$PWD/tests/fixtures/shortcode-registration.php"
tests/wordpress/run.sh --local invoker=0.3.1
```

Before any [separately approved publication](../README.md#recheck-and-resume),
recheck the base, head, tag, drafts and Packagist. Afterwards replace
`--local invoker=0.3.1` in the PHP comparisons with
`--with brightnucleus/invoker:0.3.1`. Verify the published source reference
and require both fixtures to pass without `_()` before advancing Dependencies.
