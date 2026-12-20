# Migrating from the PHP 5.2 family

**20 December 2026** · [L4](https://github.com/brightnucleus/duct-tape/issues/27) · [D11 decision](decisions.md#d11--php-52-family)

All three packages are frozen at the versions below. No further maintenance
or releases are planned. Existing tags and Packagist listings remain available.

| Package | Last published version | Migration target |
| --- | --- | --- |
| **M1 · Config-52** | [v0.1.0](https://github.com/brightnucleus/config-52/tree/cb2dea1f5e7dd9b6a19c5c90e13b0953d340c246) | Plain arrays for literal keys. Use namespaced Config if the application needs nested settings. |
| **M2 · PHP Releases** | [v0.1.0](https://github.com/brightnucleus/php-releases/tree/e49a749e10ddfb4f0029644c918970cad5b24fd6) | A reviewed PHP.net release snapshot outside Composer, only for callers that need release history. |
| **M3 · PHPFeature** | [v0.2.7](https://github.com/brightnucleus/phpfeature/tree/9d7fb294364f799d5a6680dcc58f4904de022f4e) | Composer platform requirements and explicit runtime capability checks. |

**There is no verified PHP 5.2-compatible tag.** PHP 5.2.17 rejected
runtime files in all 11 tags. The latest three use PHP 5.3 import syntax.
Earlier PHPFeature tags use the short ternary operator and short arrays.
An autoloader cannot fix those parse errors. The [original WordPress use
case](https://github.com/brightnucleus/phpfeature/issues/4) predates the
[current WordPress requirements](https://wordpress.org/about/requirements/).

## Before changing a working installation

**A1** Save the deployed application, lock, installed dependencies, any
generated autoloader and trusted `data/php-releases.php` outside the update
directory. Record which classes are loaded and any custom feature names.
A working PHP 5.2 deployment may include local changes. Keep it intact
until the replacement has been tested on a [supported PHP version](https://www.php.net/supported-versions.php).

**A2** Check `composer show --locked brightnucleus/phpfeature` if installed.
On PHP 8.0 and 8.6, Composer 2.11.4 rejected PHP Releases `^0.1` and
PHPFeature `^0.2.7` because the plugin requires API 1. A fresh solve of
`^0.2` selected [v0.2.4](https://github.com/brightnucleus/phpfeature/tree/188a847f4bb94d613f3fa4449cc7e11c0112bcd9).
That version uses different global classes and returns `5.4.2` for
`>5.4.2`. Avoid widening a constraint to get past the install failure.

**A3** Migrate callers first, starting with PHPFeature. Check
`composer why brightnucleus/php-releases` and `composer why brightnucleus/config-52`
before removing direct requirements, plugin permissions or autoload scripts.
Test a fresh install and a locked install in separate directories. To roll
back, restore the saved deployment and data together. The old hook can
replace a working release list with an empty one.

## M1 · Preserve literal keys

Config-52 installs as a dependency in Composer 2. Its root script for
`vendor/autoload_52.php` fails with `xrstf/composer-php52` v1.0.21 and
Composer 2.11.4. Composer only runs scripts from the root project.

Convert a `BrightNucleus_Config` to an array with `getArrayCopy()`.
Replace `hasKey($key)` with `array_key_exists($key, $data)` to preserve
present nulls. Check before reading `$data[$key]`. Use `array_keys($data)`
for `getKeys()`. Review property access, mutation and interface type hints.

The [namespaced Config](https://github.com/brightnucleus/config/blob/0710ca0e6ec4a2304bad46621a024b50e744a22e/src/AbstractConfig.php)
splits dots and both slashes by default. For flat keys such as `5.4.3`,
use an array or choose a delimiter absent from every key. Missing keys can
throw. Config v0.5.1 fails to load on PHP 8.0. The proposed
[0.5.2 fix](https://github.com/brightnucleus/duct-tape/issues/16) passed the
literal-key comparison on 8.0 and 8.6 with a custom delimiter. It remains
unpublished.

## M2 · Preserve release history where needed

The [old hook](https://github.com/brightnucleus/php-releases/blob/e49a749e10ddfb4f0029644c918970cad5b24fd6/src/PHPReleases_Plugin.php)
only requests PHP 5 and 7 HTML over HTTP. Both requests returned 301.
The parser found zero versions in the redirect bodies. The plugin does
not follow redirects or check the result before writing the file.
On a clean PHPFeature v0.2.7 export, `isSupported('traits')` worked without the
generated map. Calling `getMinimumRequired('traits')` failed while loading
that missing file. Exercise both paths when reviewing an old installation.

For applications that need dates, review the PHP.net JSON feeds for
[5](https://www.php.net/releases/index.php?json&version=5&max=1000),
[7](https://www.php.net/releases/index.php?json&version=7&max=1000) and
[8](https://www.php.net/releases/index.php?json&version=8&max=1000)
outside installation. Check the release set and dates against the saved
map. On 20 December the feeds contained 186, 169 and 184 entries. The
HTTPS changelogs included an extra [5.2.7](https://www.php.net/releases/5_2_8.php)
and disagreed with the feeds on 25 shared dates. Preserve the source and
review date for answers that matter to an application.

Keep a version-to-`Y-m-d` map in ascending **version** order. Sort with
`uksort($dates, 'version_compare')` after validating the keys. PHP 7.0.0
shipped before 5.6.40. Replace `getAll()` with the sorted map and
`exists($version)` with `array_key_exists($version, $dates)`. Where callers
expect `getReleaseDate()`, return `DateTime::createFromFormat('Y-m-d', $dates[$version])`
for a known version and `false` for a missing one. Validate a staged
replacement before changing the deployed map.

## M3 · Replace feature names with requirements

Inventory both `isSupported()` and `getMinimumRequired()` callers, including
injected rules. Use Composer's `php` and `ext-*` requirements for mandatory
features. Check the actual deployment with `composer check-platform-reqs`.
For optional features, check the relevant extension, function, class or
driver before use. PHPFeature reported PDO available even on a CLI built
without it. An application that requires PDO should declare `"ext-pdo": "*"`
in Composer's `require` section. If SQLite support is optional, check
`extension_loaded('pdo') && in_array('sqlite', PDO::getAvailableDrivers(), true)`
before offering it. Put any version guard in code the oldest interpreter can parse
and load files using newer syntax only after the guard passes.

The [published list](https://github.com/brightnucleus/phpfeature/blob/9d7fb294364f799d5a6680dcc58f4904de022f4e/config/known_features.php)
has 110 names through PHP 7.3. Only [the untagged commit](https://github.com/brightnucleus/phpfeature/commit/e45f517a2326be5149ea18803c5e0795497a48ee)
adds `call-static` and `invoke`. For tools computing a minimum, check every
rule against the same ordered set of released versions. The first matching
release is the minimum. Report unknown features or an empty intersection
explicitly. Test prereleases separately. The old parser rejects `5.4.3RC1`
and accepts `5.4.3-RC1`. Build metadata can affect `version_compare()`.

## Replay the historical behavior

From Duct Tape with the three sibling clones and PHP 8+, run this offline.
The [fixture](../tests/fixtures/phpfeature.php) injects a small release list
and loads the tagged classes directly. It never runs the download plugin.

```sh
(
  set -eu
  work=$(mktemp -d)
  trap 'rm -rf "$work"' EXIT
  git -C ../config-52 archive --prefix=config-52/ v0.1.0 | tar -xf - -C "$work"
  git -C ../php-releases archive --prefix=php-releases/ v0.1.0 | tar -xf - -C "$work"
  git -C ../phpfeature archive --prefix=phpfeature/ v0.2.7 | tar -xf - -C "$work"
  php -d error_reporting=-1 tests/fixtures/phpfeature.php "$work"
)
```

Expect the strict boundary to pass. The final message confirms known errors
for conflicting rules, a mix of known and unknown features, and exclusions.
PHP 8.4–8.6 also report two implicit nullable parameter deprecations.
See [#27](https://github.com/brightnucleus/duct-tape/issues/27) for the full
release comparison and original test results.
